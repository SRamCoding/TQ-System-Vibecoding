<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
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

        return [
            ['clave' => 'vendido', 'titulo' => 'Vendido', 'valor' => self::corto((float) $vendido), 'barra' => min(100, $pctDe($vendido, $metaVentas)), 'tono' => '',
                'nota' => $metaVentas === null ? "{$n} proyectos del año" : number_format($pctDe($vendido, $metaVentas), 0).' % de la meta de '.self::corto((float) $metaVentas).' · lo esperado a hoy '.$esperado.' %',
                'panel' => ['titulo' => 'Vendido', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'La venta presupuestada (sin IGV) de los proyectos que estuvieron en ejecución en el año: los que están en ejecución hoy y los que empezaron en el año. La meta la fija Gerencia en «Metas del año».',
                    'cuenta' => 'Σ vendido <em>'.self::s($vendido).'</em>'.($metaVentas === null ? '' : ' ÷ meta <em>'.self::s($metaVentas).'</em> = <em>'.number_format($pctDe($vendido, $metaVentas), 1).' %</em>'),
                    'cab' => ['Proyecto', 'Estado', 'Vendido'], 'filas' => $filas('vendido'), 'pie' => ['Total', '', self::s($vendido)]]],
            ['clave' => 'facturado', 'titulo' => 'Facturado', 'valor' => self::corto((float) $facturado), 'barra' => min(100, $pctDe($facturado, $vendido)), 'tono' => '',
                'nota' => number_format($pctDe($facturado, $vendido), 0).' % de lo vendido',
                'panel' => ['titulo' => 'Facturado', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'Lo facturado sin IGV (facturas de venta no anuladas; las notas de crédito ya restan) de los mismos proyectos, entre lo vendido.',
                    'cuenta' => 'Σ facturado <em>'.self::s($facturado).'</em> ÷ vendido <em>'.self::s($vendido).'</em> = <em>'.number_format($pctDe($facturado, $vendido), 1).' %</em>',
                    'cab' => ['Proyecto', 'Estado', 'Facturado', 'Vendido'], 'filas' => $filas('facturado', 'vendido'), 'pie' => ['Total', '', self::s($facturado), self::s($vendido)]]],
            ['clave' => 'cobrado', 'titulo' => 'Cobrado', 'valor' => self::corto((float) $cobrado), 'barra' => min(100, $pctDe($cobrado, $facturado)), 'tono' => $viejas->isNotEmpty() ? 'ambar' : '',
                'nota' => $viejas->isNotEmpty() ? self::corto((float) $sumViejas).' lleva más de 60 días por cobrar' : number_format($pctDe($cobrado, $facturado), 0).' % de lo facturado',
                'panel' => ['titulo' => 'Cobrado', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'Lo cobrado (con IGV) de las facturas de venta de esos proyectos. Aparte, en ámbar, el saldo de toda factura emitida hace más de 60 días que sigue por cobrar.',
                    'cuenta' => 'Σ cobrado <em>'.self::s($cobrado).'</em> · más de 60 días por cobrar <em>'.self::s($sumViejas).'</em>',
                    'cab' => ['Factura', 'Cliente', 'Emisión', 'Saldo'], 'filas' => $viejas->map(fn ($c): array => ['celdas' => [$c->serie_numero, Str::limit((string) $c->razon_social, 30), CarbonImmutable::parse($c->emision)->format('d/m/Y'), self::s($c->saldo)], 'url' => "/factura/{$c->id}", 'tono' => 'ambar'])->all()]],
            ['clave' => 'margen', 'titulo' => 'Margen real', 'valor' => self::pct($margenPct), 'barra' => max(0, min(100, (float) $margenPct * ($metaMargen === null ? 4 : 100 / max(1, (float) $metaMargen)))), 'tono' => $tonoMargen,
                'nota' => ((float) $margenPct < 0 ? 'perdiendo '.self::corto(-(float) $margen) : 'ganando '.self::corto((float) $margen)).($metaMargen === null ? '' : ' · meta '.self::pct($metaMargen)),
                'panel' => ['titulo' => 'Margen real', 'sub' => "Techquk · proyectos del año {$anio}", 'formula' => 'Lo facturado menos las penalidades y el costo real, entre lo facturado: pesa más el proyecto más grande. Coral si es negativo, ámbar si está bajo la meta, verde si la alcanza.',
                    'cuenta' => 'Σ margen <em>'.self::s($margen).'</em> ÷ Σ facturado <em>'.self::s($facturado).'</em> = <em>'.self::pct($margenPct).'</em>',
                    'cab' => ['Proyecto', 'Estado', 'Margen real', 'Facturado'], 'filas' => $filas('margen_real', 'facturado'), 'pie' => ['Total', '', self::s($margen), self::s($facturado)]]],
        ];
    }

    /**
     * La caja de los próximos 6 meses (este y los 5 que siguen): ingresos, egresos, saldo, lo proyectado y el primer mes
     * en que el saldo queda bajo el colchón (regla del negocio `finanzas.colchon_caja`).
     *
     * @return array{meses: list<array<string, mixed>>, colchon: float, bajo: ?array<string, mixed>}
     */
    public function caja(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy())->format('Y-m');
        $meses = array_values(array_slice(array_values(array_filter(app(TesoreriaService::class)->grafico(), fn (array $m): bool => $m['mes'] >= $hoy)), 0, 6));
        $colchon = (float) app(ParametrosService::class)->decimal('finanzas.colchon_caja');
        $bajo = collect($meses)->first(fn (array $m): bool => $m['saldo'] < $colchon);
        $nombre = fn (string $mes): string => CarbonImmutable::parse($mes.'-01')->locale('es')->isoFormat('MMMM');

        return ['meses' => array_map(fn (array $m): array => [...$m, 'nombre' => ucfirst(CarbonImmutable::parse($m['mes'].'-01')->locale('es')->isoFormat('MMM')), 'bajo' => $bajo !== null && $m['mes'] === $bajo['mes']], $meses),
            'colchon' => $colchon, 'bajo' => $bajo === null ? null : ['mes' => $bajo['mes'], 'frase' => 'En '.$nombre($bajo['mes']).' el saldo queda bajo el colchón de '.self::corto($colchon).' ('.self::corto($bajo['saldo']).')']];
    }

    /**
     * Lo que viene: oportunidades ponderadas, licitaciones en evaluación, contratos por firmar y cartas fianza por vencer.
     *
     * @return list<array{titulo: string, valor: string, nota: string, url: string, tono: string, icono: string}>
     */
    public function loQueViene(): array
    {
        $abiertas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->whereIn('e.codigo', ['prospecto', 'calificada', 'propuesta_enviada', 'negociacion'])->get(['o.monto_estimado', 'e.codigo']);
        $ponderado = $abiertas->reduce(function (float $a, $o): float {
            $e = EtapaAbierta::tryFrom((string) $o->codigo);

            return $a + (float) $o->monto_estimado * ($e === null ? 0 : app(PortadaOportunidades::class)->probabilidad($e)) / 100;
        }, 0.0);
        $lic = DB::table('licitaciones')->where('estado', 'presentada')->get(['monto_ofertado']);
        $firmar = DB::table('contratos')->where('estado', 'borrador')->get(['monto']);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $fianzas = DB::table('contrato_garantias')->where('estado', 'vigente')->whereBetween('vencimiento', [$hoy->toDateString(), $hoy->addDays(30)->toDateString()])->get(['monto', 'vencimiento']);

        return [
            ['titulo' => 'Oportunidades ponderadas', 'valor' => self::corto($ponderado), 'nota' => $abiertas->count().' abiertas · monto por su probabilidad', 'url' => '/oportunidades', 'tono' => '', 'icono' => 'heroicon-o-light-bulb'],
            ['titulo' => 'Licitaciones en evaluación', 'valor' => (string) $lic->count(), 'nota' => self::corto((float) $lic->sum('monto_ofertado')).' ofertado', 'url' => '/licitaciones', 'tono' => '', 'icono' => 'heroicon-o-trophy'],
            ['titulo' => 'Contratos por firmar', 'valor' => (string) $firmar->count(), 'nota' => self::corto((float) $firmar->sum('monto')), 'url' => '/contratos', 'tono' => '', 'icono' => 'heroicon-o-document-check'],
            ['titulo' => 'Cartas fianza por vencer', 'valor' => (string) $fianzas->count(), 'nota' => $fianzas->isEmpty() ? 'ninguna en los próximos 30 días' : self::corto((float) $fianzas->sum('monto')).' en los próximos 30 días', 'url' => '/contratos', 'tono' => $fianzas->isEmpty() ? '' : 'ambar', 'icono' => 'heroicon-o-shield-check'],
        ];
    }
}
