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
    public function importar(string $ruta, string $nombre, string $banco, string $cuenta): array
    {
        $filas = str_ends_with(mb_strtolower($nombre), '.xlsx') ? $this->leerXlsx($ruta) : $this->leerCsv($ruta);
        $movs = $this->interpretar($filas);

        if ($movs === []) {
            throw new RuntimeException('No encontré abonos en el archivo: revisa que tenga encabezados de fecha, descripción y monto (o abono).');
        }

        return DB::transaction(function () use ($movs, $nombre, $banco, $cuenta): array {
            $id = (int) DB::table('extractos_bancarios')->insertGetId(['banco' => $banco, 'cuenta' => $cuenta, 'archivo' => mb_substr($nombre, 0, 200),
                'formato' => str_ends_with(mb_strtolower($nombre), '.xlsx') ? 'excel' : 'csv', 'created_by' => auth()->id(), 'created_at' => now()]);
            $nuevas = 0;

            foreach ($movs as $m) {
                $huella = hash('sha256', $m['fecha'].'|'.$m['monto'].'|'.mb_strtoupper($m['descripcion']).'|'.$cuenta);

                // Lo ya conciliado (o ya cargado y por revisar) no se vuelve a proponer.
                if (DB::table('extracto_lineas')->where('huella', $huella)->whereIn('estado', ['conciliada', 'por_revisar'])->exists()) {
                    continue;
                }

                $p = $this->proponer($m);
                DB::table('extracto_lineas')->insert(['extracto_id' => $id, 'fecha' => $m['fecha'], 'descripcion' => mb_substr($m['descripcion'], 0, 200), 'referencia' => $m['referencia'],
                    'monto' => $m['monto'], 'huella' => $huella, 'propuesta' => $p['propuesta'], 'como' => $p['como'], 'destino' => $p['destino'], 'comprobante_id' => $p['comprobante_id']]);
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

            if ($buscar(['fecha']) !== null && ($buscar(['monto', 'importe', 'abono']) !== null)) {
                $cab = $n;
                $col = ['fecha' => $buscar(['fecha']), 'desc' => $buscar(['descrip', 'concepto', 'glosa', 'detalle']), 'ref' => $buscar(['referencia', 'operaci', 'nro']),
                    'abono' => $buscar(['abono', 'ingreso', 'crédito', 'credito']), 'monto' => $buscar(['monto', 'importe'])];
                break;
            }
        }

        if ($cab === null) {
            return [];
        }

        $movs = [];

        foreach (array_slice($filas, $cab + 1) as $f) {
            $monto = $this->numero((string) ($f[$col['abono'] ?? $col['monto']] ?? ''));
            $fecha = $this->fecha((string) ($f[$col['fecha']] ?? ''));

            if ($monto === null || $fecha === null || bccomp($monto, '0', 2) <= 0) {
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

        return ['propuesta' => 'sin_factura', 'como' => 'Sin factura que coincida', 'destino' => 'cobro', 'comprobante_id' => null];
    }

    public function lineas(?int $extractoId = null): array
    {
        return DB::table('extracto_lineas as l')->join('extractos_bancarios as e', 'e.id', '=', 'l.extracto_id')->leftJoin('comprobantes as c', 'c.id', '=', 'l.comprobante_id')
            ->when($extractoId !== null, fn ($q) => $q->where('l.extracto_id', $extractoId))->where('l.estado', 'por_revisar')
            ->orderByRaw("case l.propuesta when 'coincide' then 0 when 'probable' then 1 else 2 end")->orderByDesc('l.fecha')
            ->get(['l.*', 'e.cuenta', 'c.serie_numero', 'c.razon_social'])->map(fn (object $l): array => (array) $l)->all();
    }

    public function asignar(int $lineaId, ?int $comprobanteId, string $destino = 'cobro'): void
    {
        DB::table('extracto_lineas')->where('id', $lineaId)->update(['comprobante_id' => $comprobanteId, 'destino' => $destino, 'propuesta' => $comprobanteId === null ? 'sin_factura' : 'probable', 'como' => 'Asignada a mano']);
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

                if ($l === null || $l->estado !== 'por_revisar' || $l->comprobante_id === null) {
                    return;
                }

                $c = Comprobante::query()->findOrFail($l->comprobante_id);
                $fecha = CarbonImmutable::parse($l->fecha);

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
                DB::table('extracto_lineas')->where('id', $id)->update(['estado' => 'conciliada']);
                $hechas++;
            });
        }

        return $hechas;
    }
}
