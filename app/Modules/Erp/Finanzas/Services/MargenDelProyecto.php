<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Presupuestos\Services\DineroDelProyecto;
use Illuminate\Support\Facades\DB;

/**
 * Observación 16.5 (MV-141): el margen de un proyecto en dos tiempos, para que un proyecto sano no salga en rojo por
 * tener costo adelantado a su facturación.
 *
 * - **En marcha:** «hoy → al terminar».
 *   - Hoy = (valorizado a la fecha − costo real − penalidades) ÷ valorizado a la fecha. Valorizado a la fecha: lo
 *     valorizado aprobado o facturado del contrato, o lo facturado si es mayor (sin IGV).
 *   - Al terminar (proyectado) = (venta vigente − costo real − costo por gastar − penalidades proyectadas) ÷ venta
 *     vigente. Venta vigente: el monto vigente del contrato sin IGV (o la venta del presupuesto si no hay contrato).
 *     Costo por gastar: en cada partida, lo presupuestado que falta ejecutar o lo comprometido si ya lo supera.
 *     Penalidades proyectadas: las ya descontadas más la penalidad en riesgo del contrato.
 * - **Terminado:** un solo número, el margen real final sobre lo facturado (`FinanzasService::resultado()`).
 *
 * El color va por el valor al terminar: coral si es negativo, ámbar si está bajo la meta de margen, verde si la alcanza.
 */
final class MargenDelProyecto
{
    /**
     * @return array{estado: string, hoy: ?string, final: ?string, tono: string, mejora: ?bool, terminos: array<string, string>, partidas: list<array{codigo: string, nombre: string, presupuestado: string, comprometido: string, ejecutado: string, por_gastar: string, exceso: string}>}
     */
    public function de(int $proyectoId, ?string $meta = null): array
    {
        $p = DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('p.id', $proyectoId)->first(['p.id', 'e.codigo']);
        $r = app(FinanzasService::class)->resultado($proyectoId);
        $d = app(DineroDelProyecto::class)->de($proyectoId);
        $partidas = array_map(function (array $pt): array {
            $pres = (string) $pt['saldo']->presupuestado;
            $comp = (string) $pt['saldo']->comprometido;
            $ejec = (string) $pt['saldo']->ejecutado;
            $tope = bccomp($comp, $pres, 2) > 0 ? $comp : $pres;
            $falta = bcsub($tope, $ejec, 2);

            return ['codigo' => (string) $pt['codigo'], 'nombre' => (string) $pt['nombre'], 'presupuestado' => $pres, 'comprometido' => $comp, 'ejecutado' => $ejec,
                'por_gastar' => bccomp($falta, '0', 2) > 0 ? $falta : '0.00', 'exceso' => bcsub(bcadd($ejec, bccomp($falta, '0', 2) > 0 ? $falta : '0', 2), $pres, 2)];
        }, $d['partidas'] ?? []);

        if (($p->codigo ?? '') === 'cerrado') {
            $final = $r['margen_pct'] === null ? null : (string) $r['margen_pct'];

            return ['estado' => 'terminado', 'hoy' => $final, 'final' => $final, 'tono' => self::tono($final, $meta), 'mejora' => null, 'partidas' => $partidas,
                'terminos' => ['facturado' => $r['facturado'], 'costo' => (string) $r['costo'], 'penalidades' => $r['penalidades'], 'margen' => $r['margen_real']]];
        }
        if ($r['vendido'] === null) {
            return ['estado' => 'sin_datos', 'hoy' => null, 'final' => null, 'tono' => '', 'mejora' => null, 'terminos' => [], 'partidas' => $partidas];
        }

        $ct = app(ContratosService::class);
        $contrato = Contrato::query()->where('proyecto_id', $proyectoId)->whereNotIn('estado', ['anulado'])->orderByDesc('id')->first();
        $sinIgv = fn (string $monto): string => $contrato === null ? $monto : bcdiv($monto, bcadd('1', bcdiv((string) $contrato->igv_pct, '100', 6), 6), 2);
        $valorizado = $contrato === null ? '0' : (string) $ct->valorizado($contrato);
        $valorizado = bccomp($r['facturado'], $valorizado, 2) > 0 ? $r['facturado'] : bcadd($valorizado, '0', 2);
        $venta = $contrato === null ? (string) $d['venta'] : $sinIgv((string) $ct->montoVigente($contrato));
        $costo = (string) ($d['ejecutado'] ?? '0');
        $porGastar = array_reduce($partidas, fn (string $a, array $x): string => bcadd($a, $x['por_gastar'], 2), '0');
        $penalidades = (string) $r['penalidades'];
        $penProy = bcadd($penalidades, $contrato === null ? '0' : (string) $ct->penalidadEnRiesgo($contrato), 2);
        $margenHoy = bcsub(bcsub($valorizado, $costo, 2), $penalidades, 2);
        $margenFinal = bcsub(bcsub(bcsub($venta, $costo, 2), $porGastar, 2), $penProy, 2);
        $hoy = bccomp($valorizado, '0', 2) > 0 ? bcmul(bcdiv($margenHoy, $valorizado, 6), '100', 1) : null;
        $final = bccomp($venta, '0', 2) > 0 ? bcmul(bcdiv($margenFinal, $venta, 6), '100', 1) : null;

        return ['estado' => 'en_marcha', 'hoy' => $hoy, 'final' => $final, 'tono' => self::tono($final, $meta),
            'mejora' => $hoy === null || $final === null ? null : bccomp($final, $hoy, 1) >= 0, 'partidas' => $partidas,
            'terminos' => ['valorizado' => $valorizado, 'costo' => $costo, 'penalidades' => $penalidades, 'margen_hoy' => $margenHoy,
                'venta' => $venta, 'por_gastar' => $porGastar, 'penalidades_proyectadas' => $penProy, 'margen_final' => $margenFinal, 'facturado' => $r['facturado']]];
    }

    public static function tono(?string $pct, ?string $meta): string
    {
        if ($pct === null) {
            return '';
        }

        return (float) $pct < 0 ? 'coral' : ($meta !== null && (float) $pct < (float) $meta ? 'ambar' : 'verde');
    }
}
