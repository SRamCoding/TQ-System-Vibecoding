<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 26.3 (MV-242, lienzos `cobranzas/FacturasEmitidas.dc.html` y `cobranzas/SubirXml.dc.html`): Facturas
 * emitidas. El flujo: nace algo facturable → se emite en el facturador → se sube el XML → al confirmar pasa a Cobranzas
 * y el origen queda facturado → si algo salió mal, nota de crédito o baja con motivo.
 *
 * - «Listo para facturar»: lo ya ganado que todavía no tiene factura (valorizaciones aprobadas, ventas de material
 *   entregadas, hitos con acta de conformidad, adicionales y adelantos), y los servicios mensuales «Programada».
 * - La lista: cada factura (o nota) con de dónde sale, su estado en SUNAT y en cobranza.
 * - Subir XML: lee uno o varios XML, sugiere de dónde sale cada uno por regla (mismo RUC, mismo monto, origen listo
 *   para facturar; no IA) y la persona confirma.
 */
final readonly class FacturasEmitidasService
{
    /** Estado en SUNAT: nombre, tono de la etiqueta y color del punto. */
    public const array SUNAT = [
        'aceptada' => ['Aceptada', 'verde', '#16A34A'],
        'observada' => ['Con observaciones', 'ambar', '#D97706'],
        'rechazada' => ['Rechazada', 'coral', '#C2362B'],
        'anulada' => ['Anulada', 'gris', '#9CA3AF'],
    ];

    public const array ORIGENES = ['valorizacion' => 'Valorización', 'hito' => 'Hito con conformidad', 'servicio' => 'Servicio mensual',
        'venta_directa' => 'Venta directa', 'adicional' => 'Adicional', 'adelanto' => 'Adelanto'];

    public const array COBRANZA = ['por_cobrar' => 'Por cobrar', 'cobrada' => 'Cobrada'];

    public const array EMITIDA = ['mes' => 'Este mes', 'tres' => 'Últimos 3 meses', 'anio' => 'Este año'];

    private const array MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'set', 'oct', 'nov', 'dic'];

    private const array MESES_LARGOS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];

    public function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    public static function fechaCorta(CarbonImmutable|string $d): string
    {
        $d = CarbonImmutable::parse($d);

        return $d->day.' '.self::MESES[$d->month - 1];
    }

    public static function fechaLarga(CarbonImmutable|string $d): string
    {
        $d = CarbonImmutable::parse($d);

        return $d->day.' de '.self::MESES_LARGOS[$d->month - 1];
    }

    public static function mes(CarbonImmutable $d): string
    {
        return self::MESES_LARGOS[$d->month - 1];
    }

    public static function dinero(string|float $m, string $moneda = 'PEN'): string
    {
        $neg = (float) $m < 0;

        return ($neg ? '− ' : '').($moneda === 'PEN' ? 'S/ ' : 'US$ ').number_format(abs((float) $m), 2);
    }

    // ── La lista ────────────────────────────────────────────────────────────────────────────────────────────────

    /** Todas las facturas y notas de venta, con lo que la lista necesita. @return list<object> */
    private function ventas(): array
    {
        return DB::table('comprobantes as c')
            ->leftJoin('contratos as k', 'k.id', '=', 'c.contrato_id')
            ->leftJoin('valorizaciones as v', 'v.id', '=', 'c.valorizacion_id')
            ->leftJoin('comprobantes as r', 'r.id', '=', 'c.referencia_id')
            ->leftJoin('proyectos as p', 'p.id', '=', 'c.proyecto_id')
            ->where('c.clase', 'venta')
            ->orderByDesc('c.emision')->orderByDesc('c.id')
            ->get(['c.*', 'k.codigo as contrato_codigo', 'v.numero as val_numero', 'r.serie_numero as ref_serie', 'p.codigo as proyecto_codigo', 'p.nombre as proyecto_nombre'])
            ->all();
    }

    /** De dónde sale una factura (o nota). @return array{tipo: ?string, texto: string} */
    public function origen(object $c): array
    {
        return match (true) {
            $c->tipo === 'nota_credito' => ['tipo' => null, 'texto' => 'Nota de crédito a la '.($c->ref_serie ?? '—')],
            $c->tipo === 'nota_debito' => ['tipo' => null, 'texto' => 'Nota de débito a la '.($c->ref_serie ?? '—')],
            $c->origen_tipo !== null => ['tipo' => $c->origen_tipo, 'texto' => (string) ($c->origen_detalle ?? self::ORIGENES[$c->origen_tipo] ?? '—')],
            $c->valorizacion_id !== null => ['tipo' => 'valorizacion', 'texto' => 'Valorización '.$c->val_numero.' · '.$c->contrato_codigo],
            $c->contrato_id !== null => ['tipo' => 'hito', 'texto' => 'Entrega con conformidad · '.$c->contrato_codigo],
            default => ['tipo' => 'venta_directa', 'texto' => 'Venta directa'],
        };
    }

    /** Cómo va en cobranza. @return array{0: string, 1: string} clave y texto */
    public function cobranza(object $c): array
    {
        return match (true) {
            $c->estado_sunat === 'rechazada' => ['no_se_cobra', 'No se cobra'],
            $c->estado_sunat === 'anulada' || $c->estado === 'anulado' => ['anulada', 'Anulada'],
            $c->tipo === 'nota_credito' => ['aplicada', 'Aplicada'],
            $c->estado === 'cobrado' => ['cobrada', 'Cobrada'],
            default => ['por_cobrar', 'Por cobrar'],
        };
    }

    /**
     * La portada: filas filtradas, las cantidades de cada filtro, el aviso de las rechazadas, las cuatro cifras y lo
     * listo para facturar.
     *
     * @param  array{sunat?: ?string, origenes?: list<string>, cobranza?: list<string>, emitida?: string, buscar?: string}  $f
     * @return array<string, mixed>
     */
    public function portada(array $f = []): array
    {
        $hoy = $this->hoy();
        $desde = match ($f['emitida'] ?? 'tres') {
            'mes' => $hoy->startOfMonth(),
            'anio' => $hoy->startOfYear(),
            default => $hoy->subMonths(2)->startOfMonth(),
        };
        $buscar = mb_strtolower(trim((string) ($f['buscar'] ?? '')));
        $todas = $this->ventas();
        $filas = [];

        foreach ($todas as $c) {
            if (CarbonImmutable::parse($c->emision)->lt($desde)) {
                continue;
            }

            $o = $this->origen($c);
            [$cobro, $cobroTexto] = $this->cobranza($c);
            $fila = ['id' => $c->id, 'num' => $c->serie_numero, 'cliente' => $c->razon_social, 'origenTipo' => $o['tipo'], 'origen' => $o['texto'],
                'fecha' => self::fechaCorta($c->emision), 'total' => self::dinero((string) $c->total, $c->moneda), 'negativo' => (float) $c->total < 0,
                'sunat' => $c->estado_sunat, 'cobro' => $cobro, 'cobroTexto' => $cobroTexto, 'nota' => $c->tipo !== 'factura'];

            if ($buscar !== '' && ! str_contains(mb_strtolower(implode(' ', [$c->serie_numero, $c->razon_social, $o['texto'], $c->proyecto_codigo, $c->proyecto_nombre, $c->contrato_codigo])), $buscar)) {
                continue;
            }

            $filas[] = $fila;
        }

        $cuenta = fn (callable $si): int => count(array_filter($filas, $si));
        $sunat = ['' => count($filas)] + array_map(fn (string $k): int => $cuenta(fn (array $r): bool => $r['sunat'] === $k), array_combine(array_keys(self::SUNAT), array_keys(self::SUNAT)));
        $origenes = array_map(fn (string $k): int => $cuenta(fn (array $r): bool => $r['origenTipo'] === $k), array_combine(array_keys(self::ORIGENES), array_keys(self::ORIGENES)));
        $cobranza = array_map(fn (string $k): int => $cuenta(fn (array $r): bool => $r['cobro'] === $k), array_combine(array_keys(self::COBRANZA), array_keys(self::COBRANZA)));

        $vis = array_values(array_filter($filas, fn (array $r): bool => (($f['sunat'] ?? null) === null || $r['sunat'] === $f['sunat'])
            && (($f['origenes'] ?? []) === [] || in_array($r['origenTipo'], $f['origenes'], true))
            && (($f['cobranza'] ?? []) === [] || in_array($r['cobro'], $f['cobranza'], true))));

        $rechazadas = array_values(array_map(fn (object $c): array => ['id' => $c->id, 'num' => $c->serie_numero, 'cliente' => $c->razon_social,
            'motivo' => (string) ($c->sunat_motivo ?? 'SUNAT no dio el motivo')], array_filter($todas, fn (object $c): bool => $c->estado_sunat === 'rechazada')));

        return ['filas' => $vis, 'cuentas' => ['sunat' => $sunat, 'origenes' => $origenes, 'cobranza' => $cobranza],
            'rechazadas' => $rechazadas, 'cifras' => $this->cifras($todas), 'listos' => $this->listos()];
    }

    /**
     * Las cuatro cifras del mes: lo facturado (solo aceptadas; las de dólares al tipo de cambio del día de emisión), las
     * notas de crédito, la detracción por llegar (al Banco de la Nación) y las que tienen problemas en SUNAT.
     *
     * @param  list<object>  $todas
     * @return array<string, mixed>
     */
    private function cifras(array $todas): array
    {
        $hoy = $this->hoy();
        $mes = $hoy->format('Y-m');
        $antes = $hoy->subMonthNoOverflow()->format('Y-m');
        $soles = fn (object $c): string => $c->moneda === 'PEN' ? (string) $c->total : bcmul((string) $c->total, (string) $c->tipo_cambio, 2);
        $delMes = fn (object $c, string $m): bool => substr((string) $c->emision, 0, 7) === $m;
        $facturas = array_filter($todas, fn (object $c): bool => $c->tipo === 'factura' && $c->estado_sunat === 'aceptada' && $delMes($c, $mes));
        $notas = array_filter($todas, fn (object $c): bool => $c->tipo === 'nota_credito' && $delMes($c, $mes));
        $notasAntes = array_filter($todas, fn (object $c): bool => $c->tipo === 'nota_credito' && $delMes($c, $antes));
        $detraccion = array_filter($todas, fn (object $c): bool => $c->estado === 'por_cobrar' && $c->estado_sunat !== 'rechazada' && (float) $c->detraccion > 0);
        $rech = count(array_filter($todas, fn (object $c): bool => $c->estado_sunat === 'rechazada'));
        $obs = count(array_filter($todas, fn (object $c): bool => $c->estado_sunat === 'observada'));
        $suma = fn (array $xs, callable $m): string => array_reduce($xs, fn (string $s, object $c): string => bcadd($s, $m($c), 2), '0.00');

        return [
            'mes' => self::mes($hoy),
            'facturado' => $suma($facturas, $soles), 'facturas' => count($facturas),
            'notas' => bcmul($suma($notas, $soles), '-1', 2), 'notasAntes' => count($notasAntes), 'mesAntes' => self::mes($hoy->subMonthNoOverflow()),
            'detraccion' => $suma($detraccion, fn (object $c): string => (string) $c->detraccion), 'detracciones' => count($detraccion),
            'problemas' => $rech + $obs, 'rechazadas' => $rech, 'observadas' => $obs,
        ];
    }

    // ── Listo para facturar ─────────────────────────────────────────────────────────────────────────────────────

    /**
     * Lo ya ganado que todavía no tiene factura, y los servicios mensuales programados.
     *
     * @return list<array{clave: string, tipo: string, nombre: string, cliente: string, ruc: ?string, monto: string, desde: string, programada: bool, contrato_id: ?int, proyecto_id: ?int, valorizacion_id: ?int, venta_id: ?int, facturable_id: ?int, codigo: ?string, fecha: string}>
     */
    public function listos(): array
    {
        $hoy = $this->hoy();
        $fin = app(FinanzasService::class);
        $lista = [];

        foreach (DB::table('valorizaciones as v')->join('contratos as k', 'k.id', '=', 'v.contrato_id')->leftJoin('parties as p', 'p.id', '=', 'k.cliente_party_id')
            ->where('v.estado', 'aprobada')->orderBy('v.aprobada_at')->get(['v.id', 'v.numero', 'v.neto', 'v.aprobada_at', 'v.contrato_id', 'k.codigo', 'k.proyecto_id', 'p.razon_social', 'p.numero_documento']) as $v) {
            $dias = $v->aprobada_at === null ? null : (int) CarbonImmutable::parse($v->aprobada_at)->startOfDay()->diffInDays($hoy);
            $lista[] = ['clave' => 'val-'.$v->id, 'tipo' => 'valorizacion', 'nombre' => 'Valorización '.$v->numero, 'cliente' => (string) $v->razon_social, 'ruc' => $v->numero_documento,
                'monto' => bcadd((string) $v->neto, $fin->igv((string) $v->neto), 2), 'desde' => $dias === null ? 'Aprobada' : ($dias === 0 ? 'Aprobada hoy' : 'Aprobada hace '.$dias.($dias === 1 ? ' día' : ' días')),
                'programada' => false, 'contrato_id' => $v->contrato_id, 'proyecto_id' => $v->proyecto_id, 'valorizacion_id' => $v->id, 'venta_id' => null, 'facturable_id' => null,
                'codigo' => $v->codigo, 'fecha' => (string) $v->aprobada_at];
        }

        foreach (DB::table('ventas_material')->where('estado', 'por_facturar')->orderBy('fecha')->get() as $m) {
            $sub = bcmul((string) $m->cantidad, (string) $m->precio_unitario, 2);
            $lista[] = ['clave' => 'vta-'.$m->id, 'tipo' => 'venta_directa', 'nombre' => 'Venta directa', 'cliente' => (string) $m->cliente,
                'ruc' => DB::table('parties')->where('razon_social', $m->cliente)->value('numero_documento'), 'monto' => bcadd($sub, $fin->igv($sub), 2),
                'desde' => 'Entregado el '.self::fechaLarga($m->fecha).' · '.$m->codigo, 'programada' => false, 'contrato_id' => null, 'proyecto_id' => null,
                'valorizacion_id' => null, 'venta_id' => $m->id, 'facturable_id' => null, 'codigo' => $m->codigo, 'fecha' => (string) $m->fecha];
        }

        foreach (DB::table('facturables as f')->leftJoin('contratos as k', 'k.id', '=', 'f.contrato_id')->whereIn('f.estado', ['listo', 'programada'])
            ->orderBy('f.desde')->get(['f.*', 'k.codigo']) as $x) {
            $lista[] = ['clave' => 'fac-'.$x->id, 'tipo' => $x->tipo, 'nombre' => $x->nombre, 'cliente' => $x->cliente, 'ruc' => $x->ruc,
                'monto' => bcsub((string) $x->total, (string) $x->facturado, 2), 'desde' => $x->desde_texto, 'programada' => $x->estado === 'programada',
                'contrato_id' => $x->contrato_id, 'proyecto_id' => $x->proyecto_id, 'valorizacion_id' => null, 'venta_id' => null, 'facturable_id' => $x->id,
                'codigo' => $x->codigo, 'fecha' => (string) ($x->programada_para ?? $x->desde)];
        }

        usort($lista, fn (array $a, array $b): int => [$a['programada'], $a['fecha']] <=> [$b['programada'], $b['fecha']]);

        return $lista;
    }

    /** @return array{n: int, total: string} lo listo (sin lo programado) */
    public function resumenListos(array $listos): array
    {
        $ya = array_filter($listos, fn (array $l): bool => ! $l['programada']);

        return ['n' => count($ya), 'total' => array_reduce($ya, fn (string $s, array $l): string => bcadd($s, $l['monto'], 2), '0.00')];
    }

    // ── Subir XML ───────────────────────────────────────────────────────────────────────────────────────────────

    /**
     * Lee un XML: lo que dice, su estado en SUNAT, de dónde sale (sugerido por regla) y cuánto llega a la cuenta.
     *
     * @return array<string, mixed>
     */
    public function leer(string $contenido, string $archivo): array
    {
        $x = app(LectorXmlFactura::class)->leer($contenido);

        if ($x['cliente_ruc'] === null) {
            throw new RuntimeException("{$archivo}: el XML no dice quién es el cliente.");
        }

        if (Comprobante::query()->where('clase', 'venta')->where('serie_numero', $x['serie_numero'])->exists()) {
            throw new RuntimeException("{$archivo}: la {$x['serie_numero']} ya está registrada.");
        }

        $v = app(ValidadorSunat::class)->validar($x['ruc'], 'factura', $x['serie_numero'], $x['emision'], $x['total']);
        $listos = array_values(array_filter($this->listos(), fn (array $l): bool => ! $l['programada'] && $l['ruc'] !== null && $l['ruc'] === $x['cliente_ruc']));
        $igual = array_values(array_filter($listos, fn (array $l): bool => bccomp($l['monto'], $x['total'], 2) === 0));
        $sug = $igual[0] ?? $listos[0] ?? null;
        $diferencia = $sug === null ? '0.00' : bcsub($sug['monto'], $x['total'], 2);

        return ['archivo' => $archivo, 'xml' => $x, 'sunat' => $v['estado'] === 'valido' ? 'aceptada' : 'observada', 'sunatDetalle' => $v['detalle'],
            'sugerido' => $sug['clave'] ?? null, 'diferencia' => $diferencia,
            'eleccion' => $sug === null ? 'otro' : (bccomp($diferencia, '0', 2) === 0 ? 'exacto' : ($sug['facturable_id'] !== null ? 'parte' : 'descuento')),
            'motivo' => '', 'otro' => ''];
    }

    /** La frase de la sugerencia y su tono. @return array{tono: string, origen: string, porque: string, tres: bool} */
    public function sugerencia(array $b): array
    {
        $l = $this->listo($b['sugerido']);

        if ($l === null) {
            return ['tono' => 'gris', 'origen' => 'Sin origen sugerido', 'porque' => 'Nada listo para facturar a este cliente con ese RUC: elige de dónde sale o déjala sin origen.', 'tres' => false];
        }

        $origen = $l['nombre'].($l['codigo'] ? ' · '.$l['codigo'] : '').($b['diferencia'] !== '0.00' ? ' · '.self::dinero($l['monto']) : '');

        if (bccomp($b['diferencia'], '0', 2) === 0) {
            $dias = CarbonImmutable::parse($l['fecha'])->startOfDay()->diffInDays($this->hoy());
            $cuando = $l['tipo'] === 'valorizacion' ? ' aprobada '.($dias < 1 ? 'hoy' : 'hace '.(int) $dias.((int) $dias === 1 ? ' día' : ' días')) : '';

            return ['tono' => 'verde', 'origen' => $origen, 'porque' => 'Mismo cliente y mismo monto que '.($l['tipo'] === 'valorizacion' ? 'la valorización' : 'lo listo para facturar').$cuando.'.', 'tres' => false];
        }

        $falta = bccomp($b['diferencia'], '0', 2) > 0;

        return ['tono' => 'ambar', 'origen' => $origen,
            'porque' => 'Mismo cliente, pero el monto no coincide: '.($falta ? 'faltan ' : 'sobran ').self::dinero(ltrim($b['diferencia'], '-')).'. ¿Qué es?',
            'tres' => $falta];
    }

    /** Cuánto llega a la cuenta: la retención (3 %) o la detracción (al Banco de la Nación), con las reglas de siempre. */
    public function llega(array $b): string
    {
        $x = $b['xml'];
        $l = $this->listo($b['eleccion'] === 'otro' ? ($b['otro'] ?: null) : $b['sugerido']);
        $publico = $l !== null && $l['contrato_id'] !== null && (bool) DB::table('contratos')->where('id', $l['contrato_id'])->value('es_publico');

        if ($publico && $x['moneda'] === 'PEN') {
            $d = bcadd(bcmul($x['total'], FinanzasService::DETRACCION, 4), '0.005', 2);

            return 'Detracción: S/ '.number_format((float) $d, 2).' (4 %) va a la cuenta del Banco de la Nación. A la cuenta llegan S/ '.number_format((float) bcsub($x['total'], $d, 2), 2).'.';
        }

        if ((bool) DB::table('parties')->where('numero_documento', $x['cliente_ruc'])->value('es_agente_retencion')) {
            $r = bcadd(bcmul($x['total'], CobranzaService::RETENCION_IGV, 4), '0.005', 2);

            return 'Agente de retención: retiene S/ '.number_format((float) $r, 2).' (3 %). A la cuenta llegan S/ '.number_format((float) bcsub($x['total'], $r, 2), 2).'.';
        }

        return 'Sin retención ni detracción: a la cuenta llega todo, '.self::dinero($x['total'], $x['moneda']).'.';
    }

    public function listo(?string $clave): ?array
    {
        if ($clave === null) {
            return null;
        }

        foreach ($this->listos() as $l) {
            if ($l['clave'] === $clave) {
                return $l;
            }
        }

        return null;
    }

    /**
     * Confirma lo leído: cada XML queda como factura por cobrar (pasa a Cobranzas) y su origen como facturado.
     *
     * @param  list<array<string, mixed>>  $bloques
     */
    public function confirmar(array $bloques): int
    {
        return DB::transaction(function () use ($bloques): int {
            foreach ($bloques as $b) {
                $clave = match ($b['eleccion']) {
                    'otro' => $b['otro'] ?: null,
                    default => $b['sugerido'],
                };
                $l = $this->listo($clave);

                if ($b['eleccion'] === 'descuento' && trim((string) $b['motivo']) === '') {
                    throw new RuntimeException("{$b['xml']['serie_numero']}: escribe el motivo del descuento.");
                }

                $detalle = $l === null ? null : $l['nombre'].($l['codigo'] ? ' · '.$l['codigo'] : '');
                $detalle = match (true) {
                    $detalle === null => null,
                    $b['eleccion'] === 'parte' => $detalle.' · una parte',
                    $b['eleccion'] === 'descuento' => mb_substr($detalle.' · con descuento: '.trim((string) $b['motivo']), 0, 200),
                    default => $detalle,
                };
                app(FinanzasService::class)->registrarVentaXml($b['xml'], $l['contrato_id'] ?? null, $l['proyecto_id'] ?? null, $l['valorizacion_id'] ?? null, [
                    'estado_sunat' => $b['sunat'], 'sunat_detalle' => $b['sunatDetalle'], 'origen_tipo' => $l['tipo'] ?? null, 'origen_detalle' => $detalle,
                    'facturable_id' => $l['facturable_id'] ?? null,
                ]);

                match (true) {
                    $l === null => null,
                    $l['valorizacion_id'] !== null => DB::table('valorizaciones')->where('id', $l['valorizacion_id'])->update(['estado' => 'facturada']),
                    $l['venta_id'] !== null => DB::table('ventas_material')->where('id', $l['venta_id'])->update(['estado' => 'facturada']),
                    $b['eleccion'] === 'parte' => DB::table('facturables')->where('id', $l['facturable_id'])->increment('facturado', (float) $b['xml']['total']),
                    default => DB::table('facturables')->where('id', $l['facturable_id'])->update(['estado' => 'facturado', 'facturado' => DB::raw('total')]),
                };
            }

            return count($bloques);
        });
    }

    /**
     * Observación 26.4 (MV-243, lienzo `cobranzas/FichaFactura.dc.html`): lo que muestra la ficha de una factura: sus
     * cuatro cifras, de dónde sale, sus líneas, la escalera de lo facturado a lo que llega y el historial.
     *
     * @return array<string, mixed>
     */
    public function ficha(Comprobante $c): array
    {
        $cob = app(CobranzaService::class);
        $d = $cob->desglose($c);
        $hoy = $this->hoy();
        $mon = fn ($m): string => self::dinero((string) $m, $c->moneda);
        $row = DB::table('comprobantes as c')->leftJoin('contratos as k', 'k.id', '=', 'c.contrato_id')->leftJoin('valorizaciones as v', 'v.id', '=', 'c.valorizacion_id')
            ->leftJoin('comprobantes as r', 'r.id', '=', 'c.referencia_id')->leftJoin('proyectos as p', 'p.id', '=', 'c.proyecto_id')->where('c.id', $c->id)
            ->first(['c.*', 'k.codigo as contrato_codigo', 'k.monto as contrato_monto', 'v.numero as val_numero', 'v.periodo as val_periodo', 'v.aprobada_at as val_aprobada', 'r.serie_numero as ref_serie', 'p.codigo as proyecto_codigo', 'p.nombre as proyecto_nombre']);
        $o = $this->origen($row);
        $cobrado = $c->tipo === 'nota_credito' ? '0.00' : bcsub((string) $c->total, (string) $c->saldo, 2);
        $vence = CarbonImmutable::parse($c->vencimiento);
        $dias = (int) $hoy->diffInDays($vence, false);

        // Lo que llega: qué se descontó, en palabras.
        $sin = array_values(array_filter([(float) $d['retencion'] > 0 ? 'la retención del 3 %' : null, (float) $d['detraccion'] > 0 ? 'la detracción del 4 %' : null,
            (float) $d['penalidad'] > 0 ? 'la penalidad' : null, (float) $d['garantia'] > 0 ? 'la garantía retenida' : null]));

        // De dónde sale.
        $origen = ['titulo' => $o['texto'], 'detalle' => null, 'enlace' => null, 'enlaceTexto' => null, 'icono' => 'heroicon-o-document-text'];
        $lineas = [];

        if ($row->valorizacion_id !== null) {
            $periodo = CarbonImmutable::parse($row->val_periodo.'-01');
            $acumulado = (string) DB::table('valorizaciones')->where('contrato_id', $row->contrato_id)->where('numero', '<=', $row->val_numero)->sum('avance');
            $pct = (float) $row->contrato_monto > 0 ? (int) round((float) $acumulado / (float) $row->contrato_monto * 100) : null;
            $origen = ['titulo' => 'Valorización '.$row->val_numero.' · '.self::mes($periodo).($row->val_aprobada ? ' · aprobada el '.self::fechaLarga($row->val_aprobada) : ''),
                'detalle' => 'Contrato '.$row->contrato_codigo.($row->proyecto_codigo ? ' · proyecto '.$row->proyecto_nombre : '').($pct !== null ? ' · avance acumulado '.$pct.' %' : ''),
                'enlace' => '/valorizaciones?contrato='.$row->contrato_id, 'enlaceTexto' => 'Ver la valorización', 'icono' => 'heroicon-o-chart-bar'];

            foreach (DB::table('valorizacion_lineas')->where('valorizacion_id', $row->valorizacion_id)->orderBy('codigo')->get() as $l) {
                $lineas[] = ['Partida '.$l->codigo.' · '.$l->descripcion.' (avance de '.self::mes($periodo).')', $mon($l->monto)];
            }

            $v = DB::table('valorizaciones')->find($row->valorizacion_id);

            foreach ([['reajuste', 'Reajuste (K)', 1], ['amortizacion_directo', 'Amortización del adelanto directo', -1], ['amortizacion_materiales', 'Amortización del adelanto de materiales', -1], ['retencion', 'Retención', -1], ['penalidad', 'Penalidad', -1]] as [$campo, $nombre, $signo]) {
                if ((float) $v->{$campo} > 0) {
                    $lineas[] = [$nombre, ($signo < 0 ? '− ' : '').$mon($v->{$campo})];
                }
            }
        } elseif ($c->tipo !== 'factura') {
            $origen += [];
            $origen['enlace'] = $c->referencia_id ? '/factura/'.$c->referencia_id : null;
            $origen['enlaceTexto'] = 'Ver la factura';
            $lineas[] = [(string) ($c->sunat_detalle ?? 'Nota'), $mon($c->subtotal)];
        } else {
            $origen['detalle'] = implode(' · ', array_filter([$row->contrato_codigo ? 'Contrato '.$row->contrato_codigo : null, $row->proyecto_codigo ? 'proyecto '.$row->proyecto_nombre : null]));
            $origen['enlace'] = $row->contrato_id ? '/contratos/'.$row->contrato_id : null;
            $origen['enlaceTexto'] = $row->contrato_id ? 'Ver el contrato' : null;
            $origen['icono'] = ['hito' => 'heroicon-o-flag', 'servicio' => 'heroicon-o-arrow-path', 'venta_directa' => 'heroicon-o-shopping-bag', 'adicional' => 'heroicon-o-plus-circle', 'adelanto' => 'heroicon-o-banknotes'][$o['tipo']] ?? 'heroicon-o-document-text';
            $lineas[] = [$o['texto'], $mon($c->subtotal)];
        }

        // La escalera: base · IGV · total · lo que se descuenta · llega.
        $escalera = [['Base', $mon($c->subtotal), ''], ['IGV (18 %)', $mon($c->igv), ''], ['Total facturado', $mon($c->total), 'total']];

        foreach ([['nota', 'Notas de crédito'], ['detraccion', 'Detracción (4 %, al Banco de la Nación)'], ['retencion', 'Retención del IGV (3 %)'], ['penalidad', $d['penalidad_detalle'] ?: 'Penalidad'], ['garantia', 'Garantía retenida (10 %)']] as [$k, $nombre]) {
            if (bccomp(ltrim((string) $d[$k], '-'), '0', 2) > 0) {
                $escalera[] = [$nombre, '− '.$mon(ltrim((string) $d[$k], '-')), 'menos'];
            }
        }

        $escalera[] = ['Llega a la cuenta', $mon($d['llega']), 'llega'];

        // El historial, lo más reciente arriba.
        $h = [];
        $h[] = [CarbonImmutable::parse($c->created_at ?? $c->emision), $c->origen === 'xml' ? 'XML subido' : 'Emitida', $c->origen === 'xml' ? 'Se subió su XML'.($o['tipo'] ? ' y se confirmó que sale de '.mb_lcfirst($o['texto']) : '').'.' : 'Se emitió desde el sistema por '.$mon($c->total).'.', '#0891B2'];
        $h[] = [CarbonImmutable::parse($c->emision)->setTime(23, 0), ['aceptada' => 'Aceptada por SUNAT', 'observada' => 'SUNAT la observó', 'rechazada' => 'SUNAT la rechazó', 'anulada' => 'Dada de baja'][$c->estado_sunat] ?? 'SUNAT',
            ['aceptada' => 'Llegó su constancia (CDR) sin observaciones.', 'observada' => 'Con observaciones: '.($c->sunat_motivo ?? '—').'.', 'rechazada' => 'Motivo: '.($c->sunat_motivo ?? '—').'.', 'anulada' => 'Motivo: '.($c->sunat_motivo ?? '—').'.'][$c->estado_sunat] ?? '',
            ['aceptada' => '#16A34A', 'observada' => '#D97706', 'rechazada' => '#C2362B', 'anulada' => '#9CA3AF'][$c->estado_sunat] ?? '#9CA3AF'];

        foreach (DB::table('siaf_fases')->where('comprobante_id', $c->id)->get() as $f) {
            $h[] = [CarbonImmutable::parse($f->fecha)->setTime(12, 0), CobranzaService::FASES[$f->fase] ?? $f->fase, match ($f->fase) {
                'conformidad' => 'El área usuaria dio la conformidad.', 'entregada' => 'Se dejó en mesa de partes, con sus requisitos.', 'devengado' => 'La entidad registró el devengado en el SIAF.',
                'girado' => 'La consulta al MEF muestra el expediente '.($c->expediente_siaf ?? '').' girado.', 'pagado' => 'La entidad pagó.', default => '',
            }, in_array($f->fase, ['girado', 'pagado'], true) ? '#16A34A' : '#0891B2'];
        }

        foreach (DB::table('cobranza_gestiones')->where('comprobante_id', $c->id)->where('tipo', '!=', 'recordatorio')->get() as $g) {
            $h[] = [CarbonImmutable::parse($g->fecha)->setTime(11, 0), 'Gestión: '.mb_strtolower($cob->tiposDeGestion()[$g->tipo] ?? $g->tipo), (string) $g->nota, '#9CA3AF'];
        }

        foreach (DB::table('movimientos_caja')->where('comprobante_id', $c->id)->where('tipo', 'ingreso')->get() as $m) {
            $h[] = [CarbonImmutable::parse($m->fecha)->setTime(18, 0), 'Cobro', $mon($m->monto).' a '.$m->cuenta.'.', '#16A34A'];
        }

        foreach (DB::table('comprobantes')->where('referencia_id', $c->id)->get() as $n) {
            $h[] = [CarbonImmutable::parse($n->emision)->setTime(10, 0), $n->tipo === 'nota_credito' ? 'Nota de crédito' : 'Nota de débito', $n->serie_numero.' por '.$mon(ltrim((string) $n->total, '-')).'.', '#D97706'];
        }

        usort($h, fn (array $a, array $b): int => $b[0] <=> $a[0]);

        return [
            'cifras' => [
                'total' => $mon($c->total), 'base' => 'base '.$mon($c->subtotal).' + IGV',
                'llega' => $mon($d['llega']), 'llegaTexto' => $sin === [] ? 'sin retención ni detracción' : 'ya sin '.implode(' ni ', $sin),
                'cobrado' => $mon($cobrado), 'cobradoTexto' => (float) $cobrado > 0 ? ($c->estado === 'cobrado' ? 'cobrada completa' : 'cobro parcial') : 'sin cobros todavía',
                'vence' => self::fechaLarga($vence), 'venceTexto' => $c->estado !== 'por_cobrar' ? '—' : ($dias > 0 ? 'en '.$dias.($dias === 1 ? ' día' : ' días') : ($dias === 0 ? 'vence hoy' : 'venció hace '.abs($dias).(abs($dias) === 1 ? ' día' : ' días'))),
                'vencida' => $c->estado === 'por_cobrar' && $dias < 0,
            ],
            'origen' => $origen, 'lineas' => $lineas, 'escalera' => $escalera,
            'historial' => array_map(fn (array $x): array => ['cuando' => self::fechaLarga($x[0]), 'que' => $x[1], 'texto' => $x[2], 'punto' => $x[3]], $h),
        ];
    }

    /**
     * Observación 26.4 (MV-243): «Dar de baja» anula la factura ante SUNAT con su motivo. Solo si no se cobró nada. Deja
     * de cobrarse y su origen vuelve a «Listo para facturar».
     */
    public function darDeBaja(int $id, string $motivo): void
    {
        DB::transaction(function () use ($id, $motivo): void {
            $c = Comprobante::query()->lockForUpdate()->findOrFail($id);

            if ($c->tipo !== 'factura' || $c->estado_sunat === 'anulada') {
                throw new RuntimeException('Solo se da de baja una factura que no esté anulada.');
            }

            if ($c->estado === 'cobrado' || ($c->estado === 'por_cobrar' && bccomp((string) $c->saldo, (string) $c->total, 2) !== 0)) {
                throw new RuntimeException('Ya tiene cobros o notas: corrígela con una nota de crédito.');
            }

            $c->update(['estado_sunat' => 'anulada', 'estado' => 'anulado', 'saldo' => 0, 'sunat_motivo' => mb_substr(trim($motivo), 0, 300)]);

            match (true) {
                $c->valorizacion_id !== null => DB::table('valorizaciones')->where('id', $c->valorizacion_id)->update(['estado' => 'aprobada']),
                $c->facturable_id !== null => DB::table('facturables')->where('id', $c->facturable_id)->update(['estado' => 'listo',
                    'facturado' => DB::raw('greatest(0, facturado - '.(float) $c->total.')')]),
                default => null,
            };
        });
    }

    /**
     * Dos XML de ejemplo para probar «Subir XML» sin el facturador: uno que coincide con lo primero listo para facturar
     * y otro, de un hito, con S/ 950.00 menos. No se guardan: se leen como si se hubieran subido.
     *
     * @return list<array{0: string, 1: string}> nombre del archivo y contenido
     */
    public function xmlDeEjemplo(): array
    {
        $listos = array_values(array_filter($this->listos(), fn (array $l): bool => ! $l['programada'] && $l['ruc'] !== null));
        $exacto = array_values(array_filter($listos, fn (array $l): bool => $l['tipo'] !== 'hito'))[0] ?? null;
        $hito = array_values(array_filter($listos, fn (array $l): bool => $l['tipo'] === 'hito'))[0] ?? null;
        $n = (int) collect(DB::table('comprobantes')->where('clase', 'venta')->where('serie_numero', 'like', 'F001-%')->pluck('serie_numero'))->map(fn (string $s): int => (int) substr($s, 5))->max();
        $xs = [];

        foreach (array_filter([[$exacto, '0'], [$hito, '950']], fn (array $p): bool => $p[0] !== null) as [$l, $menos]) {
            $n++;
            $num = 'F001-'.str_pad((string) $n, 8, '0', STR_PAD_LEFT);
            $xs[] = [$num.'.xml', $this->armarXml($num, $l['ruc'], $l['cliente'], bcsub($l['monto'], $menos, 2))];
        }

        return $xs;
    }

    /** Observación 26.4: el XML de una factura registrada, para descargarlo desde su ficha (armado con sus datos). */
    public function xmlDe(Comprobante $c): string
    {
        return $this->armarXml($c->serie_numero, (string) $c->ruc, (string) $c->razon_social, bcadd((string) $c->total, '0', 2), $c->emision->toDateString(), $c->moneda);
    }

    private function armarXml(string $num, string $ruc, string $cliente, string $total, ?string $emision = null, string $moneda = 'PEN'): string
    {
        $base = bcdiv($total, '1.18', 2);
        $igv = bcsub($total, $base, 2);
        $empresa = app(EmpresaService::class)->datos();
        $e = fn (?string $t): string => htmlspecialchars((string) $t, ENT_XML1);

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            .'<cbc:ID>'.$num.'</cbc:ID><cbc:IssueDate>'.($emision ?? $this->hoy()->toDateString()).'</cbc:IssueDate><cbc:DocumentCurrencyCode>'.$moneda.'</cbc:DocumentCurrencyCode>'
            .'<cac:AccountingSupplierParty><cac:Party><cac:PartyIdentification><cbc:ID>'.$e($empresa->ruc ?? '20600000001').'</cbc:ID></cac:PartyIdentification>'
            .'<cac:PartyLegalEntity><cbc:RegistrationName>'.$e($empresa->razonSocial ?? 'Techquk S.A.C.').'</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingSupplierParty>'
            .'<cac:AccountingCustomerParty><cac:Party><cac:PartyIdentification><cbc:ID>'.$e($ruc).'</cbc:ID></cac:PartyIdentification>'
            .'<cac:PartyLegalEntity><cbc:RegistrationName>'.$e($cliente).'</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingCustomerParty>'
            .'<cac:TaxTotal><cbc:TaxAmount currencyID="'.$moneda.'">'.$igv.'</cbc:TaxAmount></cac:TaxTotal>'
            .'<cac:LegalMonetaryTotal><cbc:LineExtensionAmount currencyID="'.$moneda.'">'.$base.'</cbc:LineExtensionAmount><cbc:PayableAmount currencyID="'.$moneda.'">'.$total.'</cbc:PayableAmount></cac:LegalMonetaryTotal>'
            .'</Invoice>';
    }
}
