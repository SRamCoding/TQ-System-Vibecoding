<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Observación 10.3 (lienzo `cobranza/Conciliacion.dc.html`, MV-110): se sube el estado de cuenta del banco (CSV o Excel)
 * y cada abono se une con su factura: «coincide» (monto y RUC o nombre), «probable» (revisar) o «sin factura» (asignar
 * a mano); también los abonos de detracción. «Confirmar» registra los cobros. Lo ya conciliado no se vuelve a proponer.
 *
 * Formatos leídos: una hoja con encabezados que digan la fecha («Fecha», «F. Operación»), la descripción («Descripción»,
 * «Concepto», «Glosa», «Detalle»), la referencia («Referencia», «Nro. Operación») y el monto («Monto», «Importe», o
 * «Abono»/«Cargo» por separado). Así exportan los bancos más comunes; los cargos se ignoran.
 */
final class ConciliacionService
{
    /** @return array{extracto: int, lineas: int, nuevas: int} */
    public function importar(string $ruta, string $nombre, string $banco, string $cuenta, ?string $saldo = null, ?string $saldoFecha = null): array
    {
        $filas = str_ends_with(mb_strtolower($nombre), '.xlsx') ? $this->leerXlsx($ruta) : $this->leerCsv($ruta);
        $movs = $this->interpretar($filas);

        if ($movs === []) {
            throw new RuntimeException('No encontré movimientos en el archivo: revisa que tenga encabezados de fecha, descripción y monto (o abono y cargo).');
        }

        return DB::transaction(function () use ($movs, $nombre, $banco, $cuenta, $saldo, $saldoFecha): array {
            $id = (int) DB::table('extractos_bancarios')->insertGetId(['banco' => $banco, 'cuenta' => $cuenta, 'archivo' => mb_substr($nombre, 0, 200),
                'formato' => str_ends_with(mb_strtolower($nombre), '.xlsx') ? 'excel' : 'csv', 'created_by' => auth()->id(), 'created_at' => now(),
                'saldo' => $saldo !== null && $saldo !== '' ? $saldo : null, 'saldo_fecha' => $saldoFecha ?: null]);
            $nuevas = 0;

            foreach ($movs as $m) {
                $huella = hash('sha256', $m['fecha'].'|'.$m['monto'].'|'.mb_strtoupper($m['descripcion']).'|'.$cuenta);

                // Lo ya conciliado (o ya cargado y por revisar) no se vuelve a proponer.
                if (DB::table('extracto_lineas')->where('huella', $huella)->whereIn('estado', ['conciliada', 'por_revisar'])->exists()) {
                    continue;
                }

                $p = $this->proponer($m);
                DB::table('extracto_lineas')->insert(['extracto_id' => $id, 'fecha' => $m['fecha'], 'descripcion' => mb_substr($m['descripcion'], 0, 200), 'referencia' => $m['referencia'],
                    'monto' => $m['monto'], 'huella' => $huella, 'propuesta' => $p['propuesta'], 'como' => $p['como'], 'destino' => $p['destino'], 'comprobante_id' => $p['comprobante_id'],
                    'planilla_id' => $p['planilla_id'] ?? null, 'pareja' => $p['pareja'] ?? null, 'porque' => $p['porque'] ?? null]);
                $nuevas++;
            }

            return ['extracto' => $id, 'lineas' => count($movs), 'nuevas' => $nuevas];
        });
    }

    /** @return list<list<string>> */
    private function leerCsv(string $ruta): array
    {
        $texto = (string) file_get_contents($ruta);
        $texto = mb_check_encoding($texto, 'UTF-8') ? $texto : mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1');
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto) ?? $texto;
        $lineas = preg_split('/\R/', trim($texto)) ?: [];
        $sep = substr_count($lineas[0] ?? '', ';') > substr_count($lineas[0] ?? '', ',') ? ';' : (substr_count($lineas[0] ?? '', "\t") > 0 ? "\t" : ',');

        return array_map(fn (string $l): array => array_map('trim', str_getcsv($l, $sep, '"', '\\')), array_filter($lineas, fn (string $l): bool => trim($l) !== ''));
    }

    /** Un Excel simple: la primera hoja, con sus textos compartidos. @return list<list<string>> */
    private function leerXlsx(string $ruta): array
    {
        $zip = new ZipArchive;

        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No pude abrir el Excel.');
        }

        $compartidos = [];
        $ss = $zip->getFromName('xl/sharedStrings.xml');

        if ($ss !== false) {
            $x = simplexml_load_string($ss, \SimpleXMLElement::class, LIBXML_NONET);

            foreach ($x->si ?? [] as $si) {
                $compartidos[] = isset($si->t) ? (string) $si->t : implode('', array_map(fn ($r) => (string) $r->t, iterator_to_array($si->r ?? [], false)));
            }
        }

        $hoja = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'), \SimpleXMLElement::class, LIBXML_NONET);
        $zip->close();
        $filas = [];

        foreach ($hoja->sheetData->row ?? [] as $row) {
            $fila = [];

            foreach ($row->c as $celda) {
                preg_match('/^([A-Z]+)/', (string) $celda['r'], $col);
                $i = array_reduce(str_split($col[1] ?? 'A'), fn (int $n, string $ch): int => $n * 26 + ord($ch) - 64, 0) - 1;
                $v = (string) ($celda->v ?? '');
                $fila[$i] = match ((string) $celda['t']) {
                    's' => $compartidos[(int) $v] ?? '', 'inlineStr' => (string) ($celda->is->t ?? ''), default => $v
                };
            }

            if ($fila !== []) {
                $filas[] = array_map(fn ($k) => trim((string) ($fila[$k] ?? '')), range(0, max(array_keys($fila))));
            }
        }

        return $filas;
    }

    /** @return list<array{fecha: string, descripcion: string, referencia: ?string, monto: string}> */
    private function interpretar(array $filas): array
    {
        $cab = null;
        $col = [];

        foreach ($filas as $n => $f) {
            $norm = array_map(fn ($c) => mb_strtolower(trim((string) $c)), $f);
            $buscar = fn (array $claves): ?int => array_key_first(array_filter($norm, fn ($c) => array_filter($claves, fn ($k) => str_contains($c, $k)) !== [])) ?? null;

            if ($buscar(['fecha']) !== null && ($buscar(['monto', 'importe', 'abono', 'cargo']) !== null)) {
                $cab = $n;
                $col = ['fecha' => $buscar(['fecha']), 'desc' => $buscar(['descrip', 'concepto', 'glosa', 'detalle']), 'ref' => $buscar(['referencia', 'operaci', 'nro']),
                    'abono' => $buscar(['abono', 'ingreso', 'crédito', 'credito']), 'cargo' => $buscar(['cargo', 'egreso', 'débito', 'debito']), 'monto' => $buscar(['monto', 'importe'])];
                break;
            }
        }

        if ($cab === null) {
            return [];
        }

        $movs = [];

        foreach (array_slice($filas, $cab + 1) as $f) {
            // Observación 26.6: también los cargos (salidas), con signo negativo.
            if ($col['abono'] !== null || $col['cargo'] !== null) {
                $abono = $col['abono'] === null ? null : $this->numero((string) ($f[$col['abono']] ?? ''));
                $cargo = $col['cargo'] === null ? null : $this->numero((string) ($f[$col['cargo']] ?? ''));
                $monto = $abono !== null && bccomp($abono, '0', 2) !== 0 ? $abono : ($cargo !== null && bccomp($cargo, '0', 2) !== 0 ? bcmul(ltrim($cargo, '-'), '-1', 2) : null);
            } else {
                $monto = $this->numero((string) ($f[$col['monto']] ?? ''));
            }

            $fecha = $this->fecha((string) ($f[$col['fecha']] ?? ''));

            if ($monto === null || $fecha === null || bccomp($monto, '0', 2) === 0) {
                continue;
            }

            $movs[] = ['fecha' => $fecha, 'descripcion' => (string) ($f[$col['desc'] ?? -1] ?? ''), 'referencia' => $col['ref'] === null ? null : (($f[$col['ref']] ?? '') ?: null), 'monto' => $monto];
        }

        return $movs;
    }

    private function numero(string $t): ?string
    {
        $t = str_replace(['S/', ' ', "\u{00A0}"], '', trim($t));

        if ($t === '') {
            return null;
        }

        // «1.234,56» (coma decimal) o «1,234.56» (punto decimal).
        $t = preg_match('/,\d{1,2}$/', $t) === 1 ? str_replace(['.', ','], ['', '.'], $t) : str_replace(',', '', $t);

        return is_numeric($t) ? bcadd($t, '0', 2) : null;
    }

    private function fecha(string $t): ?string
    {
        $t = trim($t);

        if (is_numeric($t) && (float) $t > 20000) {
            return CarbonImmutable::create(1899, 12, 30)->addDays((int) $t)->toDateString(); // número de serie de Excel
        }

        foreach (['d/m/Y', 'd/m/y', 'Y-m-d', 'd-m-Y', 'd.m.Y'] as $f) {
            $d = CarbonImmutable::createFromFormat('!'.$f, $t);

            if ($d !== false && $d->format($f) === $t) {
                return $d->toDateString();
            }
        }

        return null;
    }

    /** @return array{propuesta: string, como: string, destino: ?string, comprobante_id: ?int} */
    public function proponer(array $m): array
    {
        $desc = mb_strtoupper(Str::ascii($m['descripcion']));

        if (bccomp($m['monto'], '0', 2) < 0) {
            return $this->proponerCargo($m, $desc);
        }

        $cobranza = app(CobranzaService::class);
        $abiertas = Comprobante::query()->where('clase', 'venta')->where('estado', 'por_cobrar')->where('tipo', '!=', 'nota_credito')->where('cedida', false)->get();

        // Abonos de detracción: van a la cuenta del Banco de la Nación, por el monto de la detracción de una factura.
        if (str_contains($desc, 'DETRAC')) {
            $f = Comprobante::query()->where('clase', 'venta')->where('detraccion', $m['monto'])->whereIn('estado', ['por_cobrar', 'cobrado'])->orderByRaw("estado = 'por_cobrar' desc")->orderByDesc('emision')->first();

            return $f === null ? ['propuesta' => 'sin_factura', 'como' => 'Detracción sin factura que coincida', 'destino' => 'detraccion', 'comprobante_id' => null]
                : ['propuesta' => 'coincide', 'como' => 'Coincide: detracción de '.$f->serie_numero, 'destino' => 'detraccion', 'comprobante_id' => $f->id];
        }

        $nombre = function (Comprobante $c) use ($desc): bool {
            $palabras = array_filter(preg_split('/[\s.,]+/', mb_strtoupper(Str::ascii($c->razon_social))) ?: [], fn ($p) => mb_strlen($p) > 3 && ! in_array($p, ['S.A.C', 'SAC', 'E.I.R.L', 'EIRL', 'S.A.A', 'DEL', 'LOS', 'LAS'], true));
            $hay = count(array_filter($palabras, fn ($p) => str_contains($desc, $p)));

            return $hay >= min(2, count($palabras)) && $hay > 0;
        };
        $ruc = fn (Comprobante $c): bool => $c->ruc !== null && str_contains(preg_replace('/\D/', ' ', $desc) ?? '', $c->ruc);
        $llega = fn (Comprobante $c): string => $cobranza->desglose($c)['llega'];

        foreach ($abiertas as $c) {
            if (bccomp($llega($c), $m['monto'], 2) === 0 && ($ruc($c) || $nombre($c))) {
                return ['propuesta' => 'coincide', 'como' => 'Coincide: monto y '.($ruc($c) ? 'RUC' : 'nombre'), 'destino' => 'cobro', 'comprobante_id' => $c->id];
            }
        }

        foreach ($abiertas as $c) {
            if (bccomp($llega($c), $m['monto'], 2) === 0) {
                return ['propuesta' => 'probable', 'como' => 'Probable: el monto coincide, el nombre no · revisar', 'destino' => 'cobro', 'comprobante_id' => $c->id];
            }

            if (($ruc($c) || $nombre($c)) && bccomp($m['monto'], $llega($c), 2) < 0) {
                return ['propuesta' => 'probable', 'como' => 'Probable: cobro parcial · revisar', 'destino' => 'cobro', 'comprobante_id' => $c->id];
            }
        }

        // Observación 26.6: si la glosa trae el RUC de un cliente, se dice quién es.
        preg_match_all('/\b(10|20)\d{9}\b/', $desc, $rucs);
        $quien = $rucs[0] === [] ? null : DB::table('parties')->whereIn('numero_documento', $rucs[0])->value('razon_social');
        $rechazada = $rucs[0] === [] ? null : DB::table('comprobantes')->where('clase', 'venta')->whereIn('ruc', $rucs[0])->where('estado_sunat', 'rechazada')->where('total', $m['monto'])->value('serie_numero');

        if ($rechazada !== null) {
            return ['propuesta' => 'sin_factura', 'como' => 'Sin factura que coincida', 'destino' => 'cobro', 'comprobante_id' => null,
                'pareja' => 'No hay ninguna factura válida de ese RUC por ese monto', 'porque' => "RUC de {$quien}: su factura {$rechazada} fue rechazada por SUNAT"];
        }

        return ['propuesta' => 'sin_factura', 'como' => 'Sin factura que coincida', 'destino' => 'cobro', 'comprobante_id' => null,
            'pareja' => 'No hay ninguna factura por cobrar por ese monto', 'porque' => $quien ? "RUC de {$quien}: no tiene una factura por cobrar que coincida" : 'Ni el monto ni la glosa coinciden con una factura por cobrar'];
    }

    /**
     * Observación 26.6 (MV-244): la pareja de un cargo. Un pago a proveedor programado en Por pagar (mismo monto), la
     * planilla (glosa de haberes, mismo neto) o, si no hay nada, un gasto directo: el ITF y las comisiones del banco van
     * por defecto a Administración.
     *
     * @return array<string, mixed>
     */
    private function proponerCargo(array $m, string $desc): array
    {
        $abs = ltrim($m['monto'], '-');
        $fecha = CarbonImmutable::parse($m['fecha']);

        if (preg_match('/HABER|PLANILLA|REMUNERA|SUELDO/', $desc)) {
            foreach (DB::table('planillas')->orderByDesc('periodo')->get() as $p) {
                $neto = bcadd((string) DB::table('planilla_lineas')->where('planilla_id', $p->id)->sum('neto'), '0', 2);

                if (bccomp($neto, $abs, 2) === 0) {
                    return ['propuesta' => 'coincide', 'como' => 'Coincide: planilla', 'destino' => 'planilla', 'comprobante_id' => null, 'planilla_id' => $p->id,
                        'pareja' => 'Planilla de '.FacturasEmitidasService::mes(CarbonImmutable::parse($p->periodo.'-01')), 'porque' => 'Mismo monto que el neto de la planilla'];
                }
            }
        }

        $porPagar = Comprobante::query()->where('clase', 'compra')->whereIn('estado', ['por_programar', 'programado'])->where('moneda', 'PEN')->get();
        $nombre = function (Comprobante $c) use ($desc): bool {
            $palabras = array_filter(preg_split('/[\s.,]+/', mb_strtoupper(Str::ascii($c->razon_social))) ?: [], fn ($p) => mb_strlen($p) > 3 && ! in_array($p, ['S.A.C', 'SAC', 'E.I.R.L', 'EIRL', 'S.A.A', 'DEL', 'LOS', 'LAS'], true));

            return count(array_filter($palabras, fn ($p) => str_contains($desc, $p))) >= min(2, max(1, count($palabras)));
        };

        foreach ($porPagar as $c) {
            if (bccomp((string) $c->saldo, $abs, 2) === 0 && ($c->estado === 'programado' || $nombre($c))) {
                $prog = $c->pago_programado ? CarbonImmutable::parse($c->pago_programado) : null;

                return ['propuesta' => 'coincide', 'como' => 'Coincide: pago a proveedor', 'destino' => 'pago', 'comprobante_id' => $c->id,
                    'pareja' => 'Pago a '.$c->razon_social.' · factura '.$c->serie_numero,
                    'porque' => $prog ? 'Estaba programado para el '.FacturasEmitidasService::fechaLarga($prog).' en Por pagar, mismo monto' : 'Mismo monto y el proveedor en la glosa'];
            }
        }

        foreach ($porPagar as $c) {
            if (bccomp((string) $c->saldo, $abs, 2) === 0 || ($nombre($c) && bccomp($abs, (string) $c->saldo, 2) < 0)) {
                return ['propuesta' => 'probable', 'como' => 'Probable: pago a proveedor · revisar', 'destino' => 'pago', 'comprobante_id' => $c->id,
                    'pareja' => 'Pago a '.$c->razon_social.' · factura '.$c->serie_numero, 'porque' => bccomp((string) $c->saldo, $abs, 2) === 0 ? 'El monto coincide, la glosa no' : 'Debe S/ '.number_format((float) $c->saldo, 2).': sería un pago parcial'];
            }
        }

        $que = match (true) {
            str_contains($desc, 'ITF') => 'Impuesto a las transacciones (ITF)',
            (bool) preg_match('/COMISION|MANTEN|PORTE|CARGO/', $desc) => 'Comisión bancaria',
            default => null,
        };

        return ['propuesta' => 'sin_factura', 'como' => 'Sin pareja: '.($que ?? 'cargo sin identificar'), 'destino' => 'gasto', 'comprobante_id' => null,
            'pareja' => 'Gasto · '.($que ?? 'sin identificar'), 'porque' => 'Centro de costo: Administración'];
    }

    public function lineas(?int $extractoId = null): array
    {
        return DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->leftJoin('comprobantes as c', 'c.id', '=', 'l.comprobante_id')
            ->when($extractoId !== null, fn ($q) => $q->where('l.extracto_id', $extractoId))->where('l.estado', 'por_revisar')
            ->orderByRaw("case l.propuesta when 'coincide' then 0 when 'probable' then 1 else 2 end")->orderByDesc('l.fecha')
            ->get(['l.*', 'e.cuenta', 'c.serie_numero', 'c.razon_social'])->map(fn (object $l): array => (array) $l)->all();
    }

    /**
     * Observación 26.6 (MV-244, lienzo `cobranzas/Conciliacion.dc.html`): la pantalla de una cuenta. Las cuentas con
     * cuántos movimientos quedan por conciliar, el saldo según el banco y según el sistema con su diferencia, y cada
     * movimiento con su pareja en tres bloques (Coinciden, Para revisar, Sin pareja). Los conciliados del último estado de
     * cuenta se siguen viendo («✓ Conciliado»).
     *
     * @param  array{grupos?: list<string>, tipos?: list<string>, buscar?: string}  $f
     * @return array<string, mixed>
     */
    public function portada(string $cuenta, array $f = []): array
    {
        $cuentas = [];

        foreach (FinanzasService::CUENTAS as $c) {
            if ($c === 'Caja') {
                continue;
            }

            $n = DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->where('e.cuenta', $c)->where('l.estado', 'por_revisar')->count();
            $cuentas[] = ['nombre' => $c, 'n' => $n];
        }

        $ultimo = DB::table('extractos_bancarios')->where('cuenta', $cuenta)->orderByDesc('id')->first();
        $conSaldo = DB::table('extractos_bancarios')->where('cuenta', $cuenta)->whereNotNull('saldo')->orderByDesc('id')->first();
        $filas = DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')
            ->leftJoin('comprobantes as c', 'c.id', '=', 'l.comprobante_id')->where('e.cuenta', $cuenta)
            ->where(fn ($q) => $q->where('l.estado', 'por_revisar')->orWhere(fn ($q) => $q->where('l.estado', 'conciliada')->where('l.extracto_id', $ultimo->id ?? 0)))
            ->orderByDesc('l.fecha')->orderBy('l.id')
            ->get(['l.*', 'c.serie_numero', 'c.razon_social', 'c.saldo as c_saldo', 'c.clase as c_clase'])->all();
        $cob = app(CobranzaService::class);
        $buscar = mb_strtolower(trim((string) ($f['buscar'] ?? '')));
        $movs = [];

        foreach ($filas as $l) {
            $grupo = ['coincide' => 'coinciden', 'probable' => 'revisar'][$l->propuesta] ?? 'sin';
            $entrada = (float) $l->monto > 0;
            [$par, $porque, $titulo] = match (true) {
                $l->pareja !== null && $l->comprobante_id === null => [$l->pareja, (string) $l->porque, $grupo === 'sin' ? ($entrada ? 'Sin pareja' : 'Registrar como') : ($entrada ? 'Cobro sugerido' : 'Pago sugerido')],
                $l->comprobante_id !== null && $l->c_clase === 'compra' => [(string) ($l->pareja ?? 'Pago de la '.$l->serie_numero), (string) $l->porque, $grupo === 'revisar' ? 'Se parece a' : 'Pago sugerido'],
                $l->comprobante_id !== null && $l->destino === 'detraccion' => ['Detracción de la '.$l->serie_numero.' · '.$l->razon_social, 'Monto exacto de su detracción', 'Cobro sugerido'],
                $l->comprobante_id !== null && $grupo === 'revisar' => [(bccomp((string) $l->monto, (string) $l->c_saldo, 2) < 0 ? 'Cobro parcial · ' : 'Cobro de la '.$l->serie_numero.' · ').$l->razon_social,
                    bccomp((string) $l->monto, (string) $l->c_saldo, 2) < 0 ? 'Debe S/ '.number_format((float) $l->c_saldo, 2).': quedarían S/ '.number_format((float) bcsub((string) $l->c_saldo, (string) $l->monto, 2), 2).' por cobrar' : 'El monto coincide, la glosa no', 'Se parece a'],
                $l->comprobante_id !== null => ['Cobro de la '.$l->serie_numero.' · '.$l->razon_social, str_contains((string) $l->como, 'RUC') ? 'Monto exacto de lo que llega y su RUC en la glosa' : 'Mismo monto y el nombre en la glosa', 'Cobro sugerido'],
                default => ['No hay ninguna factura por cobrar por ese monto', (string) ($l->porque ?? ''), 'Sin pareja'],
            };
            $m = ['id' => $l->id, 'grupo' => $grupo, 'entrada' => $entrada, 'fecha' => FacturasEmitidasService::fechaCorta($l->fecha), 'glosa' => (string) $l->descripcion,
                'monto' => (string) $l->monto, 'par' => $par, 'porque' => $porque, 'titulo' => $titulo, 'hecho' => $l->estado === 'conciliada', 'destino' => $l->destino,
                'conPareja' => $l->comprobante_id !== null || $l->planilla_id !== null];

            if ($buscar !== '' && ! str_contains(mb_strtolower($m['glosa'].' '.$m['par'].' '.$m['monto'].' '.number_format(abs((float) $m['monto']), 2)), $buscar)) {
                continue;
            }

            $movs[] = $m;
        }

        $pend = array_filter($movs, fn (array $m): bool => ! $m['hecho']);
        $grupos = ['coinciden' => 0, 'revisar' => 0, 'sin' => 0];

        foreach ($pend as $m) {
            $grupos[$m['grupo']]++;
        }

        $tipos = ['entradas' => count(array_filter($pend, fn ($m) => $m['entrada'])), 'salidas' => count(array_filter($pend, fn ($m) => ! $m['entrada']))];
        $vis = array_values(array_filter($movs, fn (array $m): bool => (($f['grupos'] ?? []) === [] || in_array($m['grupo'], $f['grupos'], true))
            && (($f['tipos'] ?? []) === [] || in_array($m['entrada'] ? 'entradas' : 'salidas', $f['tipos'], true))));

        // La diferencia: lo que el banco ya movió y el sistema todavía no (los movimientos por conciliar de esta cuenta).
        $diferencia = (string) (DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->where('e.cuenta', $cuenta)->where('l.estado', 'por_revisar')->sum('l.monto') ?: '0');
        $diferencia = bcadd($diferencia, '0', 2);
        $banco = $conSaldo?->saldo;
        $porConciliar = DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->where('e.cuenta', $cuenta)->where('l.estado', 'por_revisar')->count();

        return [
            'cuentas' => $cuentas, 'movs' => $vis, 'grupos' => $grupos, 'tipos' => $tipos,
            'banco' => $banco === null ? null : (string) $banco, 'bancoFecha' => $conSaldo?->saldo_fecha ? FacturasEmitidasService::fechaCorta($conSaldo->saldo_fecha) : null,
            'sistema' => $banco === null ? null : bcsub((string) $banco, $diferencia, 2), 'diferencia' => $diferencia, 'porConciliar' => $porConciliar,
            'ultimo' => $ultimo === null ? null : ['cuando' => CarbonImmutable::parse($ultimo->created_at)->setTimezone('America/Lima'), 'archivo' => $ultimo->archivo,
                'n' => DB::table('extracto_lineas')->where('extracto_id', $ultimo->id)->count(),
                'dias' => DB::table('extracto_lineas')->where('extracto_id', $ultimo->id)->distinct()->orderBy('fecha')->pluck('fecha')->map(fn ($d) => CarbonImmutable::parse($d))->all()],
            'cobranza' => $cob,
        ];
    }

    /**
     * Observación 26.6: un cargo sin pareja se registra como gasto directo de la empresa con su centro de costo (toda
     * línea de costo tiene destino) y queda pagado y conciliado.
     */
    public function registrarGasto(int $lineaId, int $centroCostoId, int $rubroId, string $descripcion): void
    {
        DB::transaction(function () use ($lineaId, $centroCostoId, $rubroId, $descripcion): void {
            $l = DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->where('l.id', $lineaId)->lockForUpdate()->first(['l.*', 'e.cuenta', 'e.banco']);

            if ($l === null || $l->estado !== 'por_revisar' || (float) $l->monto >= 0) {
                throw new RuntimeException('Solo un cargo por conciliar se registra como gasto.');
            }

            $fecha = CarbonImmutable::parse($l->fecha);
            $fin = app(FinanzasService::class);
            // Si pasa el saldo de la sede en el mes, el motivo es que el banco ya lo cobró.
            $c = $fin->registrarGastoEmpresa(null, $rubroId, $centroCostoId, $l->banco, null, 'factura', 'BCO-'.$lineaId, $descripcion, $fecha, ltrim((string) $l->monto, '-'),
                motivoExceso: 'Cargo del banco: ya salió de la cuenta');
            $fin->pagar($c->id, $fecha, $l->cuenta);
            DB::table('movimientos_caja')->where('comprobante_id', $c->id)->update(['conciliado' => true]);
            DB::table('extracto_lineas')->where('id', $lineaId)->update(['estado' => 'conciliada', 'comprobante_id' => $c->id, 'destino' => 'gasto', 'conciliada_at' => now(),
                'pareja' => 'Gasto · '.$descripcion]);
        });
    }

    /** Observación 26.6: un abono sin factura queda como saldo a favor del cliente (entra a la cuenta y se concilia). */
    public function saldoAFavor(int $lineaId, ?string $cliente): void
    {
        DB::transaction(function () use ($lineaId, $cliente): void {
            $l = DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->where('l.id', $lineaId)->lockForUpdate()->first(['l.*', 'e.cuenta']);

            if ($l === null || $l->estado !== 'por_revisar' || (float) $l->monto <= 0) {
                throw new RuntimeException('Solo un abono por conciliar queda como saldo a favor.');
            }

            $quien = $cliente ?: 'cliente sin identificar';
            DB::table('movimientos_caja')->insert(['fecha' => $l->fecha, 'tipo' => 'ingreso', 'cuenta' => $l->cuenta, 'monto' => $l->monto, 'concepto' => "Saldo a favor de {$quien} · {$l->descripcion}",
                'conciliado' => true, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('extracto_lineas')->where('id', $lineaId)->update(['estado' => 'conciliada', 'destino' => 'saldo_favor', 'conciliada_at' => now(), 'pareja' => "Saldo a favor de {$quien}"]);
        });
    }

    public function asignar(int $lineaId, ?int $comprobanteId, string $destino = 'cobro'): void
    {
        DB::table('extracto_lineas')->where('id', $lineaId)->update(['comprobante_id' => $comprobanteId, 'destino' => $destino, 'propuesta' => $comprobanteId === null ? 'sin_factura' : 'coincide',
            'como' => 'Asignada a mano', 'planilla_id' => null, 'pareja' => null, 'porque' => 'Elegida a mano: falta confirmarla']);
    }

    public function ignorar(int $lineaId): void
    {
        DB::table('extracto_lineas')->where('id', $lineaId)->update(['estado' => 'ignorada']);
    }

    /**
     * Registra los cobros de las líneas: el monto completo cobra la factura (FinanzasService::cobrar); uno menor es un
     * cobro parcial que baja su saldo. La detracción se marca conciliada (su ingreso lo registra el cobro de la factura).
     *
     * @param  list<int>  $ids
     */
    public function confirmar(array $ids): int
    {
        $hechas = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$hechas): void {
                $l = DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->where('l.id', $id)->lockForUpdate()->first(['l.*', 'e.cuenta']);

                if ($l === null || $l->estado !== 'por_revisar' || ($l->comprobante_id === null && $l->planilla_id === null)) {
                    return;
                }

                $fecha = CarbonImmutable::parse($l->fecha);

                // Observación 26.6: la planilla sale del banco por su neto.
                if ($l->destino === 'planilla') {
                    $p = DB::table('planillas')->find($l->planilla_id);
                    DB::table('movimientos_caja')->insert(['fecha' => $fecha->toDateString(), 'tipo' => 'egreso', 'cuenta' => $l->cuenta, 'monto' => ltrim((string) $l->monto, '-'),
                        'concepto' => 'Pago de la planilla '.($p->periodo ?? ''), 'conciliado' => true, 'created_at' => now(), 'updated_at' => now()]);
                    DB::table('extracto_lineas')->where('id', $id)->update(['estado' => 'conciliada', 'conciliada_at' => now()]);
                    $hechas++;

                    return;
                }

                $c = Comprobante::query()->findOrFail($l->comprobante_id);

                // Observación 26.6: un pago a proveedor de Por pagar queda pagado.
                if ($l->destino === 'pago') {
                    if (in_array($c->estado, ['por_programar', 'programado'], true)) {
                        app(FinanzasService::class)->pagar($c->id, $fecha, $l->cuenta);
                    }

                    DB::table('movimientos_caja')->where('comprobante_id', $c->id)->where('fecha', $fecha->toDateString())->update(['conciliado' => true]);
                    DB::table('extracto_lineas')->where('id', $id)->update(['estado' => 'conciliada', 'conciliada_at' => now()]);
                    $hechas++;

                    return;
                }

                if ($l->destino === 'cobro' && $c->estado === 'por_cobrar') {
                    $llega = app(CobranzaService::class)->desglose($c)['llega'];

                    if (bccomp($l->monto, $llega, 2) >= 0) {
                        app(FinanzasService::class)->cobrar($c->id, $fecha, $l->cuenta);
                    } else {
                        DB::table('movimientos_caja')->insert(['fecha' => $fecha->toDateString(), 'tipo' => 'ingreso', 'cuenta' => $l->cuenta, 'monto' => $l->monto,
                            'concepto' => "Cobro parcial {$c->serie_numero} · {$c->razon_social}", 'comprobante_id' => $c->id, 'proyecto_id' => $c->proyecto_id, 'conciliado' => true, 'created_at' => now(), 'updated_at' => now()]);
                        $c->update(['saldo' => bcsub((string) $c->saldo, (string) $l->monto, 2)]);
                    }
                }

                DB::table('movimientos_caja')->where('comprobante_id', $c->id)->where('fecha', $fecha->toDateString())->update(['conciliado' => true]);
                DB::table('extracto_lineas')->where('id', $id)->update(['estado' => 'conciliada', 'conciliada_at' => now()]);
                $hechas++;
            });
        }

        return $hechas;
    }
}
