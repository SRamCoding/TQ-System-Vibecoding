<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use Illuminate\Support\Facades\DB;

/**
 * Observación 21.3 (MV-180): «Año contra año» en «Así va Techquk». Por cada año con datos (hasta el año en curso, «a la
 * fecha»): vendido, facturado, cobrado, margen al cierre y el cumplimiento de las metas de ventas y de margen. Cada
 * número sale del mismo cálculo que las cifras de arriba (`AsiVaTechquk::cifras()` y `ResultadosGerencia::delAnio()`)
 * para ese año, y su «De dónde sale» es el de esa cifra en ese año.
 */
final class AnioContraAnio
{
    /** Los años con datos: contratos firmados, facturas de venta o proyectos que empezaron, hasta el año en curso. */
    public function anios(): array
    {
        $hoy = AsiVaTechquk::anio();
        $anios = DB::query()->fromSub(
            DB::table('contratos')->whereNotNull('fecha_firma')->selectRaw('EXTRACT(YEAR FROM fecha_firma)::int AS a')
                ->union(DB::table('comprobantes')->where('clase', 'venta')->selectRaw('EXTRACT(YEAR FROM emision)::int AS a'))
                ->union(DB::table('proyectos')->where('es_interno', false)->whereNotNull('fecha_inicio')->selectRaw('EXTRACT(YEAR FROM fecha_inicio)::int AS a')),
            'x')->where('a', '<=', $hoy)->orderBy('a')->pluck('a')->map(fn ($a): int => (int) $a)->all();

        return in_array($hoy, $anios, true) ? $anios : [...$anios, $hoy];
    }

    /**
     * Una fila por año, del más viejo al en curso: {anio, a_la_fecha, vendido, facturado, cobrado, margen (al cierre, %),
     * meta_ventas, meta_margen, pct_ventas, pct_margen, cobertura (%, MV-188), cubre} (montos sin IGV, strings decimales; null = sin dato).
     *
     * @return list<array<string, mixed>>
     */
    public function filas(): array
    {
        $rg = app(ResultadosGerencia::class);
        $todos = $rg->proyectos();
        $metas = app(MetasEmpresa::class);
        $tv = app(AsiVaTechquk::class);
        $hoy = AsiVaTechquk::anio();
        $filas = [];
        foreach ($this->anios() as $anio) {
            $ps = $tv->proyectosDelAnio($anio);
            $sum = fn (string $k): string => array_reduce($ps, fn (string $a, array $p): string => bcadd($a, (string) ($p['r'][$k] ?? '0'), 2), '0');
            $a = $rg->delAnio($anio, $todos);
            $mv = $metas->valor($anio, 'ventas');
            $mm = $metas->valor($anio, 'margen');
            $vendido = (string) $a['vendido'];
            // Un año sin venta, facturación, cobro ni margen no tiene datos que comparar (salvo el año en curso).
            if ($anio !== $hoy && $a['final'] === null && bccomp($vendido, '0', 2) === 0 && bccomp($sum('facturado'), '0', 2) === 0) {
                continue;
            }
            $cob = app(CoberturaEmpresa::class)->de($anio); // MV-188
            $filas[] = ['anio' => $anio, 'cobertura' => $cob['pct'], 'cubre' => $cob['cubre'], 'a_la_fecha' => $anio === $hoy, 'vendido' => $vendido, 'facturado' => $sum('facturado'), 'cobrado' => $sum('cobrado'),
                'margen' => $a['final'], 'meta_ventas' => $mv, 'meta_margen' => $mm,
                'pct_ventas' => $mv === null || bccomp($mv, '0', 2) <= 0 ? null : bcmul(bcdiv($vendido, $mv, 6), '100', 1),
                'pct_margen' => $mm === null || $a['final'] === null || bccomp($mm, '0', 2) <= 0 ? null : bcmul(bcdiv((string) $a['final'], $mm, 6), '100', 1)];
        }

        return $filas;
    }
}
