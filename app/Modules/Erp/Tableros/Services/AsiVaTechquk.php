<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\MargenDelProyecto;
use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 16.2.1 (MV-138): la portada del proceso Techquk, «Así va Techquk · <año>». La empresa entera en una
 * pantalla: cuatro cifras del año (vendido, facturado, cobrado, margen real), la caja de los próximos 6 meses contra el
 * colchón y lo que viene. Cada cifra trae su «De dónde sale» (el mismo formato que Mien).
 *
 * Los proyectos del año son los no internos que estuvieron en ejecución en el año: en ejecución hoy, o que empezaron
 * en el año (los cerrados del año entran por su inicio). Sus cifras salen de FinanzasService::resultado(), el mismo
 * cálculo de «¿Cuánto se ganó?».
 */
final class AsiVaTechquk
{
    public static function anio(): int
    {
        return (int) CarbonImmutable::parse(Calendario::hoy())->year;
    }

    /** @return list<array{id: int, codigo: string, nombre: string, estado: string, r: array<string, mixed>}> */
    public function proyectosDelAnio(int $anio): array
    {
        return DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('p.es_interno', false)
            ->where(fn ($q) => $q->where('e.codigo', 'en_ejecucion')->orWhereYear('p.fecha_inicio', $anio))
            ->orderBy('p.codigo')->get(['p.id', 'p.codigo', 'p.nombre', 'e.nombre as estado'])
            ->map(fn ($p): array => ['id' => (int) $p->id, 'codigo' => (string) $p->codigo, 'nombre' => (string) $p->nombre, 'estado' => (string) $p->estado, 'r' => app(FinanzasService::class)->resultado((int) $p->id)])
            ->filter(fn (array $p): bool => $p['r']['vendido'] !== null)->values()->all();
    }

    private static function s(string|float|int|null $v, int $dec = 2): string
    {
        $n = (float) ($v ?? 0);

        return ($n < 0 ? '− ' : '').'S/ '.number_format(abs($n), $dec);
    }

    private static function corto(float $v): string
    {
        $a = abs($v);

        return ($v < 0 ? '− ' : '').'S/ '.($a >= 1_000_000 ? number_format($a / 1_000_000, 2).' M' : ($a >= 1000 ? number_format($a / 1000, 0).' k' : number_format($a, 0)));
    }

    private static function pct(string|float $v): string
    {
        return number_format((float) $v, 1).' %';
    }

    /**
     * Las cuatro cifras del año. Cada una: {clave, titulo, valor, nota, tono (''|ambar|coral|verde), barra (0..100), panel}.
     *
     * @return list<array<string, mixed>>
     */
    public function cifras(int $anio): array
    {
        $ps = $this->proyectosDelAnio($anio);
        $sum = fn (string $k): string => array_reduce($ps, fn (string $a, array $p): string => bcadd($a, (string) ($p['r'][$k] ?? '0'), 2), '0');
        $vendido = $sum('vendido');
        $facturado = $sum('facturado');
        $cobrado = $sum('cobrado');
        $margen = $sum('margen_real');
        $metas = app(MetasEmpresa::class);
        $metaVentas = $metas->valor($anio, 'ventas');
        $metaMargen = $metas->valor($anio, 'margen');
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $viejas = DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('emision', '<', $hoy->subDays(60)->toDateString())->orderBy('emision')->get(['id', 'serie_numero', 'razon_social', 'emision', 'saldo']);
        $sumViejas = (string) $viejas->sum('saldo');
        $margenPct = bccomp($facturado, '0', 2) > 0 ? bcmul(bcdiv($margen, $facturado, 6), '100', 1) : '0';
        $pctDe = fn (string $a, ?string $b): float => $b === null || bccomp($b, '0', 2) <= 0 ? 0.0 : round((float) $a / (float) $b * 100, 1);
        $esperado = round($hoy->dayOfYear / ($hoy->isLeapYear() ? 366 : 365) * 100, 0);
        $filas = fn (string $k, ?string $k2 = null): array => array_map(fn (array $p): array => ['celdas' => array_values(array_filter(["{$p['codigo']} · ".Str::limit($p['nombre'], 34), mb_strtolower($p['estado']), self::s($p['r'][$k]), $k2 === null ? null : self::s($p['r'][$k2])], fn ($x) => $x !== null)),
            'url' => "/proyectos/{$p['id']}", 'tono' => $k === 'margen_real' && (float) $p['r']['margen_real'] < 0 ? 'coral' : ''], $ps);
        $n = count($ps);
        $tonoMargen = (float) $margenPct < 0 ? 'coral' : ($metaMargen !== null && (float) $margenPct < (float) $metaMargen ? 'ambar' : 'verde');

        // MV-141: el vendido y el margen del año salen del mismo cálculo que «¿Cuánto se ganó?».
        $rg = app(ResultadosGerencia::class);
        $delAnio = $rg->delAnio($anio, $rg->proyectos());
        $vendidoAnio = (string) $delAnio['vendido'];
        $ctS = app(ContratosService::class);
        $faltaCobrar = bcsub($facturado, $cobrado, 2);
        $hoyM = $delAnio['hoy'];
        $finM = $delAnio['final'];
        $tonoFin = MargenDelProyecto::tono($finM, $metaMargen);

        return [
            ['clave' => 'vendido', 'titulo' => 'Vendido', 'valor' => self::corto((float) $vendidoAnio), 'barra' => min(100, $pctDe($vendidoAnio, $metaVentas)), 'tono' => '',
                'nota' => $metaVentas === null ? $delAnio['contratos']->count().' contratos del año' : number_format($pctDe($vendidoAnio, $metaVentas), 0).' % de la meta',
                'panel' => ['titulo' => 'Vendido', 'sub' => "Techquk · contratos de {$anio}", 'formula' => 'El monto vigente sin IGV de los contratos firmados en el año (o, si todavía no se firman, con buena pro en el año). Un contrato del año pasado no suma aunque siga en ejecución. Meta: «Metas del año»; lo esperado a hoy, '.$esperado.' %.',
                    'cuenta' => 'Σ contratos <em>'.self::s($vendidoAnio).'</em>'.($metaVentas === null ? '' : ' ÷ meta <em>'.self::s($metaVentas).'</em> = <em>'.number_format($pctDe($vendidoAnio, $metaVentas), 1).' %</em> · lo esperado a hoy <em>'.$esperado.' %</em>'),
                    'cab' => ['Contrato', 'Firma o buena pro', 'Sin IGV'],
                    'filas' => $delAnio['contratos']->map(fn ($c): array => ['celdas' => [$c->codigo.' · '.Str::limit((string) $c->objeto, 34), $c->fecha_firma ? CarbonImmutable::parse($c->fecha_firma)->format('d/m/Y') : 'buena pro', self::s(bcdiv((string) $ctS->montoVigente($c), bcadd('1', bcdiv((string) $c->igv_pct, '100', 6), 6), 2))], 'url' => "/contratos/{$c->id}"])->all(),
                    'pie' => ['Total', '', self::s($vendidoAnio)]]],
            ['clave' => 'facturado', 'titulo' => 'Facturado', 'valor' => self::corto((float) $facturado), 'barra' => min(100, $pctDe($facturado, $vendido)), 'tono' => '',
                'nota' => number_format($pctDe($facturado, $vendido), 0).' % de lo vendido',
                'panel' => ['titulo' => 'Facturado', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'Lo facturado sin IGV (facturas de venta no anuladas; las notas de crédito ya restan) de los proyectos del año, entre su venta.',
                    'cuenta' => 'Σ facturado <em>'.self::s($facturado).'</em> ÷ venta <em>'.self::s($vendido).'</em> = <em>'.number_format($pctDe($facturado, $vendido), 1).' %</em>',
                    'cab' => ['Proyecto', 'Estado', 'Facturado', 'Venta'], 'filas' => $filas('facturado', 'vendido'), 'pie' => ['Total', '', self::s($facturado), self::s($vendido)]]],
            ['clave' => 'cobrado', 'titulo' => 'Cobrado', 'valor' => self::corto((float) $cobrado), 'barra' => min(100, $pctDe($cobrado, $facturado)), 'tono' => '',
                'nota' => 'Falta cobrar '.self::corto((float) $faltaCobrar),
                'panel' => ['titulo' => 'Cobrado', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'Lo cobrado en la misma base que lo facturado (sin IGV: de cada factura, la parte cobrada de su subtotal). Falta cobrar = facturado − cobrado. Aparte, las facturas con más de 60 días por cobrar: '.self::s($sumViejas).'.',
                    'cuenta' => 'Facturado <em>'.self::s($facturado).'</em> − cobrado <em>'.self::s($cobrado).'</em> = falta cobrar <em>'.self::s($faltaCobrar).'</em>',
                    'cuenta2' => 'Con IGV: cobrado '.self::s($sum('cobrado_igv')),
                    'cab' => ['Proyecto', 'Estado', 'Cobrado', 'Facturado'], 'filas' => $filas('cobrado', 'facturado'), 'pie' => ['Total', '', self::s($cobrado), self::s($facturado)]]],
            ['clave' => 'margen', 'titulo' => 'Margen hoy → al cierre', 'valor' => self::pct($finM ?? '0'), 'hoy' => $hoyM === null ? null : self::pct($hoyM), 'mejora' => (float) $finM >= (float) $hoyM,
                'barra' => max(0, min(100, (float) $finM * ($metaMargen === null ? 4 : 100 / max(1, (float) $metaMargen)))), 'tono' => $tonoFin,
                'nota' => $metaMargen === null ? 'al cierre, proyectado' : 'meta '.self::pct($metaMargen),
                'panel' => ['titulo' => 'Margen hoy → al cierre del año', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'Hoy: lo ganado a la fecha (en marcha: valorizado − costo − penalidades; terminados: facturado − costo − penalidades) entre lo valorizado o facturado. Al cierre: lo que se proyecta al terminar cada uno (venta vigente − costo real − costo por gastar − penalidades proyectadas) entre la venta. Proyectado.',
                    'cuenta' => 'Hoy <em>'.self::s($delAnio['hoy_margen']).'</em> ÷ <em>'.self::s($delAnio['hoy_base']).'</em> = <em>'.self::pct($hoyM ?? '0').'</em>',
                    'cuenta2' => 'Al cierre (proyectado) <em>'.self::s($delAnio['final_margen']).'</em> ÷ <em>'.self::s($delAnio['final_base']).'</em> = <em>'.self::pct($finM ?? '0').'</em>',
                    'cab' => ['Proyecto', 'Estado', 'Hoy', 'Al terminar'],
                    'filas' => array_map(fn (array $p): array => ['celdas' => ["{$p['codigo']} · ".Str::limit($p['nombre'], 30), $p['estado'] === 'terminado' ? 'terminado (real)' : 'en marcha', self::pct($p['margen']['hoy'] ?? '0'), self::pct($p['margen']['final'] ?? '0')],
                        'url' => "/proyectos/{$p['id']}", 'tono' => $p['margen']['tono'] === 'coral' ? 'coral' : ''], $delAnio['proyectos'])]],
        ];
    }

    /**
     * Observación 16.4 (MV-146): de dónde sale cada cifra del año, con números: la cuenta, cada término con su origen y
     * su enlace, lo que la forma y el alcance. Sale del mismo cálculo que `cifras()`.
     *
     * @return array<string, mixed>|null
     */
    public function desglose(int $anio, string $clave): ?array
    {
        $rg = app(ResultadosGerencia::class);
        $todos = $rg->proyectos();
        $a = $rg->delAnio($anio, $todos);
        $ps = $this->proyectosDelAnio($anio);
        $ct = app(ContratosService::class);
        $sum = fn (string $k): string => array_reduce($ps, fn (string $x, array $p): string => bcadd($x, (string) ($p['r'][$k] ?? '0'), 2), '0');
        $n = fn ($v): string => Desglose::n($v, 0);
        $metas = app(MetasEmpresa::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $esperado = round($hoy->dayOfYear / ($hoy->isLeapYear() ? 366 : 365) * 100, 0);
        $facturas = DB::table('comprobantes')->where('clase', 'venta')->where('estado', '!=', 'anulado')->whereIn('proyecto_id', array_column($ps, 'id'));
        $D = fn (string $t, string $v) => Desglose::de($t, $v);
        $meta = $metas->valor($anio, 'ventas');

        return match ($clave) {
            'vendido' => $D('Vendido', self::corto((float) $a['vendido']))
                ->cuenta('Σ '.$a['contratos']->count().' contratos = '.$n($a['vendido']).($meta === null ? '' : ' ÷ meta '.$n($meta).' = '.number_format((float) $a['vendido'] / (float) $meta * 100, 1).' %'))
                ->termino('Contratos de '.$anio, 'S/ '.$n($a['vendido']), 'Contratos · '.$a['contratos']->count().' firmados o con buena pro en '.$anio, '/contratos')
                ->termino('Meta de ventas', $meta === null ? '—' : 'S/ '.$n($meta), 'Metas del año · fijada por Gerencia', '/metas', signo: '÷')
                ->porque($meta === null ? 'Sin meta de ventas fijada: no hay contra qué comparar.' : 'Llevas el '.number_format((float) $a['vendido'] / (float) $meta * 100, 0).' % de la meta y a hoy se esperaba el '.$esperado.' %: '.((float) $a['vendido'] / (float) $meta * 100 >= $esperado ? 'vas adelante.' : 'te faltan '.Desglose::corto((float) $meta * $esperado / 100 - (float) $a['vendido']).' para ir al día.'),
                    Desglose::quePesaMas($a['contratos']->mapWithKeys(fn ($c) => [$c->codigo => (float) $ct->montoVigente($c)])->all(), 'de lo vendido'))
                ->filas(['Contrato', 'Firma', 'Sin IGV'], $a['contratos']->sortByDesc(fn ($c) => (float) $ct->montoVigente($c))->map(fn ($c): array => ['celdas' => [$c->codigo.' · '.Str::limit((string) $c->objeto, 34),
                    $c->fecha_firma ? CarbonImmutable::parse($c->fecha_firma)->format('d/m/Y') : 'buena pro', $n(bcdiv((string) $ct->montoVigente($c), bcadd('1', bcdiv((string) $c->igv_pct, '100', 6), 6), 2))], 'url' => "/contratos/{$c->id}"])->values()->all(), ['Total', '', $n($a['vendido'])])
                ->alcance('Sin IGV', 'monto vigente con adendas', "contratos firmados (o con buena pro) en {$anio}; los de años anteriores no suman", "lo esperado a hoy {$esperado} %")->arreglo(),
            'facturado' => $D('Facturado', self::corto((float) $sum('facturado')))
                ->cuenta($n($sum('facturado')).' ÷ '.$n($sum('vendido')).' = '.number_format((float) $sum('facturado') / max(1, (float) $sum('vendido')) * 100, 1).' %')
                ->termino('Facturado', 'S/ '.$n($sum('facturado')), 'Facturación · '.(clone $facturas)->count().' facturas de '.count($ps).' proyectos', '/facturas-emitidas')
                ->termino('Venta de esos proyectos', 'S/ '.$n($sum('vendido')), 'Presupuestos · venta sin IGV de '.count($ps).' proyectos', '/resultados?filtro=marcha', signo: '÷')
                ->porque('Falta facturar '.Desglose::corto(bcsub($sum('vendido'), $sum('facturado'), 2)).' de lo que se vendió en estos proyectos.', Desglose::quePesaMas(collect($ps)->mapWithKeys(fn ($p) => [$p['codigo'] => (float) $p['r']['facturado']])->all(), 'de lo facturado'))
                ->filas(['Proyecto', 'Facturado', 'Venta'], collect($ps)->sortByDesc(fn ($p) => (float) $p['r']['facturado'])->map(fn ($p): array => ['celdas' => ["{$p['codigo']} · ".Str::limit($p['nombre'], 32), $n($p['r']['facturado']), $n($p['r']['vendido'])], 'url' => "/proyectos/{$p['id']}"])->values()->all(),
                    ['Total', $n($sum('facturado')), $n($sum('vendido'))])
                ->alcance('Sin IGV', 'facturas de venta no anuladas (las notas de crédito restan)', "proyectos en ejecución o que empezaron en {$anio}", 'sin proyectos internos')->arreglo(),
            'cobrado' => $D('Cobrado', self::corto((float) $sum('cobrado')))
                ->cuenta($n($sum('facturado')).' − '.$n($sum('cobrado')).' = '.$n(bcsub($sum('facturado'), $sum('cobrado'), 2)).' por cobrar')
                ->termino('Facturado', 'S/ '.$n($sum('facturado')), 'Facturación · '.(clone $facturas)->count().' facturas', '/facturas-emitidas')
                ->termino('Cobrado', 'S/ '.$n($sum('cobrado')), 'Cobranzas · '.(clone $facturas)->where('estado', 'cobrado')->count().' cobradas del todo y '.(clone $facturas)->where('estado', 'por_cobrar')->whereColumn('saldo', '<', 'total')->count().' en parte', '/cobranzas', signo: '−')
                ->termino('Con IGV, cobrado', 'S/ '.$n($sum('cobrado_igv')), 'Lo que entró al banco, con IGV (aparte de la cuenta)')
                ->termino('Más de 60 días por cobrar', 'S/ '.$n(DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('emision', '<', $hoy->subDays(60)->toDateString())->sum('saldo')), 'Cobranzas · facturas emitidas hace más de 60 días (con IGV, toda la empresa)', '/cobranzas?tramo=mas60')
                ->porque('Falta cobrar '.Desglose::corto(bcsub($sum('facturado'), $sum('cobrado'), 2)).' de lo facturado.', Desglose::quePesaMas(collect($ps)->mapWithKeys(fn ($p) => [$p['codigo'] => (float) $p['r']['facturado'] - (float) $p['r']['cobrado']])->all(), 'de lo que falta cobrar'))
                ->filas(['Proyecto', 'Cobrado', 'Facturado'], collect($ps)->sortByDesc(fn ($p) => (float) $p['r']['facturado'] - (float) $p['r']['cobrado'])->map(fn ($p): array => ['celdas' => ["{$p['codigo']} · ".Str::limit($p['nombre'], 32), $n($p['r']['cobrado']), $n($p['r']['facturado'])], 'url' => "/proyectos/{$p['id']}"])->values()->all(),
                    ['Total', $n($sum('cobrado')), $n($sum('facturado'))])
                ->alcance('Sin IGV: de cada factura, la parte cobrada de su subtotal', "proyectos del año {$anio}", 'ordenado por lo que falta cobrar')->arreglo(),
            'margen' => $this->desgloseMargen($anio, $a),
            default => null,
        };
    }

    /** @param  array<string, mixed>  $a  ResultadosGerencia::delAnio() */
    private function desgloseMargen(int $anio, array $a): array
    {
        $n = fn ($v): string => Desglose::n($v, 0);
        $sumar = function (array $ps, string $k): string {
            return array_reduce($ps, fn (string $x, array $p): string => bcadd($x, (string) ($p['margen']['terminos'][$k] ?? '0'), 2), '0');
        };
        $term = array_values(array_filter($a['proyectos'], fn ($p) => $p['estado'] === 'terminado'));
        $marcha = array_values(array_filter($a['proyectos'], fn ($p) => $p['estado'] === 'en_marcha'));
        $tM = $sumar($term, 'margen');
        $tF = $sumar($term, 'facturado');
        $v = $sumar($marcha, 'valorizado');
        $c = $sumar($marcha, 'costo');
        $pe = $sumar($marcha, 'penalidades');
        $mh = $sumar($marcha, 'margen_hoy');
        $ve = $sumar($marcha, 'venta');
        $pg = $sumar($marcha, 'por_gastar');
        $pp = $sumar($marcha, 'penalidades_proyectadas');
        $mf = $sumar($marcha, 'margen_final');
        $meta = app(MetasEmpresa::class)->valor($anio, 'margen');

        // MV-153: dos boletas (hoy y al terminar), sin lo que vale cero, y el porqué.
        $tP = $sumar($term, 'penalidades');
        $tC = bcsub(bcsub($tF, $tM, 2), $tP, 2);
        $totHoy = bcadd($tM, $mh, 2);
        $totFin = bcadd($tM, $mf, 2);
        $baseHoy = bcadd($tF, $v, 2);
        $baseFin = bcadd($tF, $ve, 2);
        $pct = fn (string $x, string $base): string => $n(abs((float) $x)).' ÷ '.$n($base).' = '.(bccomp($base, '0', 2) === 0 ? '—' : Desglose::n((float) $x / (float) $base * 100, 1)).' %';
        $sinTerm = count($term) === 0 ? 'Ningún proyecto terminado este año.' : null;
        $faltaCobrar = bcsub($ve, $v, 2);
        $faltaGastar = bcadd($pg, bcsub($pp, $pe, 2), 2);
        $mejora = bccomp($totFin, $totHoy, 2) > 0;
        $que = $mejora ? ((float) $totHoy < 0 ? 'la pérdida se va a achicar' : 'el margen va a mejorar') : ((float) $totHoy < 0 || (float) $totFin < 0 ? 'la pérdida va a crecer' : 'el margen va a bajar');
        $porProyecto = [];
        foreach ($a['proyectos'] as $p) {
            $porProyecto[$p['codigo'].' · '.Str::limit($p['nombre'], 40)] = (float) ($p['margen']['terminos'][$p['estado'] === 'terminado' ? 'margen' : 'margen_final'] ?? 0);
        }
        // Lo que más pesa, del lado del resultado (en pérdidas, las pérdidas; en ganancias, las ganancias).
        $mismoLado = array_filter($porProyecto, fn (float $x): bool => (float) $totFin < 0 ? $x < 0 : $x > 0);
        arsort($mismoLado);
        if ((float) $totFin < 0) {
            asort($mismoLado);
        }
        $peso = $mismoLado === [] ? '' : (abs(reset($mismoLado)) > abs((float) $totFin) / 2 ? 'Casi todo viene de '.array_key_first($mismoLado).' ('.((float) $totFin < 0 ? 'pierde ' : 'gana ').Desglose::corto(reset($mismoLado)).' al terminar).' : '');

        return Desglose::de('Margen hoy → al cierre', ($a['hoy'] === null ? '—' : Desglose::n($a['hoy'], 1)).' % → '.($a['final'] === null ? '—' : Desglose::n($a['final'], 1)).' %')
            ->boleta('Hoy · lo hecho hasta ahora', [
                ['nombre' => 'Valorizado', 'monto' => $v, 'origen' => count($marcha).' proyectos en marcha · lo valorizado a hoy, sin IGV', 'url' => '/valorizaciones'],
                ['nombre' => 'Facturado de los terminados', 'monto' => $tF, 'signo' => '+', 'origen' => count($term).' proyectos terminados', 'url' => '/resultados?filtro=cerrados', 'siCero' => $sinTerm],
                ['nombre' => 'Gastado', 'monto' => bcadd($c, $tC, 2), 'signo' => '−', 'origen' => 'el costo real: compras recibidas, tareo, subcontratos, gastos', 'url' => '/resultados?filtro=marcha'],
                ['nombre' => 'Penalidades', 'monto' => bcadd($pe, $tP, 2), 'signo' => '−', 'origen' => 'aplicadas por las entidades', 'url' => '/contratos'],
            ], Desglose::resultado($totHoy), $pct($totHoy, $baseHoy))
            ->boleta('Al terminar · cuando se acaben', [
                ['nombre' => 'Venta total', 'monto' => $baseFin, 'origen' => 'la venta vigente sin IGV de los mismos proyectos (con adendas)', 'url' => '/contratos'],
                ['nombre' => 'Gastado ya', 'monto' => bcadd($c, $tC, 2), 'signo' => '−', 'origen' => 'lo mismo de arriba', 'url' => '/resultados?filtro=marcha'],
                ['nombre' => 'Falta gastar', 'monto' => $pg, 'signo' => '−', 'origen' => 'lo que falta de cada partida según su presupuesto vigente', 'url' => '/resultados?filtro=marcha', 'proyectado' => true],
                ['nombre' => 'Penalidades', 'monto' => bcadd($pp, $tP, 2), 'signo' => '−', 'origen' => 'las aplicadas y las que vienen por atraso', 'url' => '/contratos', 'proyectado' => true],
            ], Desglose::resultado($totFin), $pct($totFin, $baseFin))
            ->porque('Te falta cobrar '.Desglose::corto($faltaCobrar).' y te falta gastar '.Desglose::corto($faltaGastar).': '.$que.'.', $peso)
            ->filas(['Proyecto', 'Hoy', 'Al terminar'], collect($a['proyectos'])->sortBy(fn ($p) => (float) ($p['margen']['terminos'][$p['estado'] === 'terminado' ? 'margen' : 'margen_final'] ?? 0))->map(fn ($p): array => ['celdas' => ["{$p['codigo']} · ".Str::limit($p['nombre'], 30).($p['estado'] === 'terminado' ? ' (terminado)' : ''),
                $n($p['margen']['terminos'][$p['estado'] === 'terminado' ? 'margen' : 'margen_hoy'] ?? 0).' · '.($p['margen']['hoy'] === null ? '—' : Desglose::n($p['margen']['hoy'], 1)).' %', $n($p['margen']['terminos'][$p['estado'] === 'terminado' ? 'margen' : 'margen_final'] ?? 0).' · '.($p['margen']['final'] === null ? '—' : Desglose::n($p['margen']['final'], 1)).' %'],
                'url' => '/resultados?grupo='.urlencode('tipo:'.$p['tipo']), 'tono' => in_array($p['margen']['tono'], ['coral', 'ambar'], true) ? $p['margen']['tono'] : '', 'proyectado' => $p['estado'] === 'en_marcha'])->values()->all())
            ->alcance('Sin IGV', "proyectos del año {$anio}: los terminados con inicio en el año y todos los que están en marcha", $meta === null ? 'sin meta de margen' : "meta {$meta} % (Metas del año)")->arreglo();
    }

    /**
     * Observación 16.6 (MV-150): la caja de los próximos 6 meses como una cuenta. Por mes: lo que hay al empezar, lo
     * que entra, lo que sale y lo que queda (inicio + entra − sale), con el mes bajo el colchón (regla del negocio
     * `finanzas.colchon_caja`) en coral y el que queda a menos del doble del colchón en ámbar. Arriba, lo que hay hoy en
     * el banco.
     *
     * @return array{meses: list<array<string, mixed>>, colchon: float, banco: float, bajo: ?array<string, mixed>}
     */
    public function caja(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy())->format('Y-m');
        $todos = array_values(app(TesoreriaService::class)->grafico());
        $i0 = (int) array_key_first(array_filter($todos, fn (array $m): bool => $m['mes'] >= $hoy));
        $meses = array_slice($todos, $i0, 6);
        $colchon = (float) app(ParametrosService::class)->decimal('finanzas.colchon_caja');
        $banco = array_sum(array_map(fn (array $c): float => (float) $c['saldo'], app(TesoreriaService::class)->cuentas()));
        $nombre = fn (string $mes): string => CarbonImmutable::parse($mes.'-01')->locale('es')->isoFormat('MMMM');
        $lista = [];
        foreach ($meses as $k => $m) {
            $inicio = $i0 + $k > 0 ? (float) $todos[$i0 + $k - 1]['saldo'] : 0.0;
            $lista[] = [...$m, 'nombre' => ucfirst(CarbonImmutable::parse($m['mes'].'-01')->locale('es')->isoFormat('MMMM')), 'corto' => ucfirst(CarbonImmutable::parse($m['mes'].'-01')->locale('es')->isoFormat('MMM')),
                'inicio' => $inicio, 'queda' => (float) $m['saldo'], 'tono' => $m['saldo'] < $colchon ? 'coral' : ($m['saldo'] < 2 * $colchon ? 'ambar' : '')];
        }
        $bajo = collect($lista)->first(fn (array $m): bool => $m['queda'] < $colchon);

        return ['meses' => $lista, 'colchon' => $colchon, 'banco' => $banco,
            'bajo' => $bajo === null ? null : ['mes' => $bajo['mes'], 'frase' => 'En '.$nombre($bajo['mes']).' te quedarías con '.self::corto($bajo['queda']).': '.self::corto($colchon - $bajo['queda']).' menos que el colchón']];
    }

    /** @return array<string, mixed>|null MV-150: qué entra y qué sale en un mes, con la cuenta del mes. */
    public function desgloseMes(string $mes): ?array
    {
        $m = collect($this->caja()['meses'])->firstWhere('mes', $mes);
        if ($m === null) {
            return null;
        }
        $d = app(FinanzasService::class)->detalleDelMes($mes);
        $n = fn ($v): string => Desglose::n($v, 0);
        $filas = [...array_map(fn (array $x): array => ['celdas' => ['Entra · '.$x['quien'], $x['que'], $x['fecha'], '+ '.$n($x['monto'])], 'proyectado' => $x['proyectado']], $d['entra']),
            ...array_map(fn (array $x): array => ['celdas' => ['Sale · '.$x['quien'], $x['que'], $x['fecha'], '− '.$n($x['monto'])], 'tono' => '', 'proyectado' => $x['proyectado']], $d['sale'])];

        return Desglose::de('La caja de '.mb_strtolower($m['nombre']), 'Queda '.self::corto($m['queda']))
            ->cuenta($n($m['inicio']).' + '.$n($m['ingresos']).' − '.$n($m['egresos']).' = '.$n($m['queda']))
            ->termino('Al empezar el mes', 'S/ '.$n($m['inicio']), 'Lo que queda del mes anterior (bancos y caja)', '/caja-bancos')
            ->termino('Entra', 'S/ '.$n($m['ingresos']), count($d['entra']).' cobros: facturas de venta que vencen en el mes'.($m['mes'] === CarbonImmutable::parse(Calendario::hoy())->format('Y-m') ? ' (y las vencidas)' : '').' y lo ya cobrado', '/cobranzas', signo: '+')
            ->termino('Sale', 'S/ '.$n($m['egresos']), count($d['sale']).' pagos: proveedores, servicios y planilla', '/por-pagar', proyectado: collect($d['sale'])->contains('proyectado', true), signo: '−')
            ->filas(['Quién', 'Qué', 'Fecha', 'Monto'], $filas, ['Queda', '', '', $n($m['queda'])])
            ->alcance('Con IGV, como entra y sale del banco', 'colchón S/ '.$n($this->caja()['colchon']).' (regla del negocio)', '«proyectado»: todavía no tiene factura')->arreglo();
    }

    /**
     * Lo que viene (MV-138; MV-147: cada línea lleva a lo que nombra, ya filtrado). Una línea con `url` va directo (si es
     * un solo registro, a su ficha); una con `nube` abre su «De dónde sale» con cada registro.
     *
     * @return list<array{titulo: string, valor: string, nota: string, url: ?string, nube: ?string, tono: string, icono: string}>
     */
    public function loQueViene(): array
    {
        $abiertas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->whereIn('e.codigo', ['prospecto', 'calificada', 'propuesta_enviada', 'negociacion'])->get(['o.id', 'o.monto_estimado', 'e.codigo']);
        $ponderado = $abiertas->reduce(function (float $a, $o): float {
            $e = EtapaAbierta::tryFrom((string) $o->codigo);

            return $a + (float) $o->monto_estimado * ($e === null ? 0 : app(PortadaOportunidades::class)->probabilidad($e)) / 100;
        }, 0.0);
        $lic = $this->licitacionesEnEvaluacion();
        $firmar = DB::table('contratos')->where('estado', 'borrador')->get(['id', 'monto']);
        $fianzas = $this->fianzasPorVencer();
        $etapas = implode('&', array_map(fn (string $e): string => 'etapa[]='.$e, ['prospecto', 'calificada', 'propuesta_enviada', 'negociacion']));

        return [
            ['titulo' => 'Oportunidades ponderadas', 'valor' => self::corto($ponderado), 'nota' => $abiertas->count().' abiertas · monto por su probabilidad', 'url' => '/oportunidades?'.$etapas, 'nube' => null, 'tono' => '', 'icono' => 'heroicon-o-light-bulb'],
            ['titulo' => 'Licitaciones en evaluación', 'valor' => (string) $lic->count(), 'nota' => self::corto((float) $lic->sum('monto_ofertado')).' ofertado',
                'url' => $lic->count() === 1 ? '/licitaciones/'.$lic->first()->id : null, 'nube' => $lic->count() > 1 ? 'viene-licitaciones' : null, 'tono' => '', 'icono' => 'heroicon-o-trophy'],
            ['titulo' => 'Contratos por firmar', 'valor' => (string) $firmar->count(), 'nota' => self::corto((float) $firmar->sum('monto')),
                'url' => $firmar->count() === 1 ? '/contratos/'.$firmar->first()->id : '/contratos?filtro=por_completar', 'nube' => null, 'tono' => '', 'icono' => 'heroicon-o-document-check'],
            ['titulo' => 'Cartas fianza por vencer', 'valor' => (string) $fianzas->count(), 'nota' => $fianzas->isEmpty() ? 'ninguna en los próximos 30 días' : self::corto((float) $fianzas->sum('monto')).' en los próximos 30 días',
                'url' => $fianzas->count() === 1 ? self::urlCarta($fianzas->first()) : null, 'nube' => $fianzas->count() > 1 ? 'viene-fianzas' : null, 'tono' => $fianzas->isEmpty() ? '' : 'ambar', 'icono' => 'heroicon-o-shield-check'],
        ];
    }

    private function licitacionesEnEvaluacion()
    {
        return DB::table('licitaciones as l')->leftJoin('cuentas as c', 'c.id', '=', 'l.cuenta_id')->leftJoin('parties as p', 'p.id', '=', 'c.party_id')
            ->where('l.estado', 'presentada')->orderBy('l.fecha_presentacion')->get(['l.id', 'l.codigo', 'l.nomenclatura', 'l.objeto', 'l.monto_ofertado', 'l.fecha_presentacion', 'p.razon_social']);
    }

    private function fianzasPorVencer()
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        return DB::table('contrato_garantias as g')->join('contratos as c', 'c.id', '=', 'g.contrato_id')->leftJoin('parties as p', 'p.id', '=', 'c.cliente_party_id')
            ->where('g.estado', 'vigente')->whereBetween('g.vencimiento', [$hoy->toDateString(), $hoy->addDays(30)->toDateString()])->orderBy('g.vencimiento')
            ->get(['g.id', 'g.contrato_id', 'g.tipo', 'g.banco', 'g.numero', 'g.monto', 'g.vencimiento', 'c.codigo', 'p.razon_social']);
    }

    /** El contrato abierto en su pestaña de garantías, con esa carta resaltada. */
    private static function urlCarta(object $g): string
    {
        return "/contratos/{$g->contrato_id}?relation=1&carta={$g->id}";
    }

    /** @return array<string, mixed>|null La nube de una línea de «Lo que viene»: cada registro con su acción. */
    public function desgloseViene(string $clave): ?array
    {
        $n = fn ($v): string => Desglose::n($v, 0);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        if ($clave === 'viene-fianzas') {
            $f = $this->fianzasPorVencer();

            return Desglose::de('Cartas fianza por vencer', (string) $f->count())->cuenta($f->count().' cartas · S/ '.$n($f->sum('monto')).' garantizados')
                ->porque(($u = $f->filter(fn ($g) => $hoy->diffInDays(CarbonImmutable::parse($g->vencimiento), false) <= 7)->count()) > 0 ? "{$u} ".($u === 1 ? 'vence' : 'vencen').' en 7 días o menos: '.($u === 1 ? 'renuévala' : 'renuévalas').' primero.' : 'Ninguna vence esta semana.')
                ->filas(['Contrato y entidad', 'Tipo · banco', 'Monto', 'Vence'], $f->map(function ($g) use ($n, $hoy): array {
                    $dias = (int) $hoy->diffInDays(CarbonImmutable::parse($g->vencimiento), false);

                    return ['celdas' => [$g->codigo.' · '.Str::limit((string) $g->razon_social, 30), (ContratosService::TIPOS_GARANTIA[$g->tipo] ?? $g->tipo).' · '.$g->banco, $n($g->monto),
                        $dias === 0 ? 'hoy' : "en {$dias} ".($dias === 1 ? 'día' : 'días')], 'url' => self::urlCarta($g), 'tono' => $dias <= 7 ? 'coral' : 'ambar', 'accion' => $dias <= 15 ? 'Renovar' : 'Ver'];
                })->all())
                ->alcance('Cartas fianza vigentes que vencen en los próximos 30 días', 'coral si faltan 7 días o menos', 'cada fila abre el contrato en su pestaña de garantías')->arreglo();
        }
        if ($clave === 'viene-licitaciones') {
            $l = $this->licitacionesEnEvaluacion();

            return Desglose::de('Licitaciones en evaluación', (string) $l->count())->cuenta($l->count().' presentadas · S/ '.$n($l->sum('monto_ofertado')).' ofertado')
                ->porque(Desglose::quePesaMas($l->mapWithKeys(fn ($x) => [$x->codigo => (float) $x->monto_ofertado])->all(), 'de lo ofertado'))
                ->filas(['Licitación', 'Entidad', 'Ofertado', 'Presentada'], $l->map(fn ($x): array => ['celdas' => [$x->codigo.' · '.Str::limit((string) $x->objeto, 34), Str::limit((string) $x->razon_social, 26), $n($x->monto_ofertado),
                    $x->fecha_presentacion ? CarbonImmutable::parse($x->fecha_presentacion)->format('d/m/Y') : '—'], 'url' => "/licitaciones/{$x->id}", 'accion' => 'Ver'])->all())
                ->alcance('Licitaciones presentadas que esperan resultado')->arreglo();
        }

        return null;
    }
}
