<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

use App\Modules\Erp\Presupuestos\Filament\PresupuestoDeLaEmpresa;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;
use Illuminate\Support\Str;

/**
 * Las cuatro cifras de arriba del presupuesto de la empresa (presupuesto del año, gastado a la fecha contra lo
 * esperado, el mes actual y los rubros pasados) y, Observación 19.3 (MV-173), de dónde sale cada una: el mismo cálculo
 * (`cifras()`) sobre las mismas líneas (`PresupuestoEmpresaService::porLinea()`), los rubros que la forman (cada uno
 * abre su panel) y, para los pasados, «Ver en la lista» con el chip «Pasados».
 */
final readonly class DesgloseCifrasPresupuestoEmpresa
{
    public const array MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];

    public function __construct(private PresupuestoEmpresaService $servicio) {}

    /**
     * @param  list<array<string, mixed>>  $lineas
     * @return array{mes: int, anual: string, gastado: string, esperado: string, mesPres: string, mesGasto: string, pasados: int}
     */
    public function cifras(array $lineas, int $anio): array
    {
        $ahora = Calendario::ahora();
        $esteAnio = (int) $ahora->format('Y');
        $mes = $anio < $esteAnio ? 12 : (int) $ahora->format('n');
        $suma = fn (array $ls, string $k, ?int $hasta = null, ?int $solo = null): string => array_reduce($ls, fn (string $a, array $l): string => bcadd($a, $solo !== null ? $l['meses'][$solo - 1][$k]
            : ($hasta === null ? $l[$k] : array_reduce(array_slice($l['meses'], 0, $hasta), fn (string $b, array $m): string => bcadd($b, $m[$k], 2), '0')), 2), '0');

        return ['mes' => $mes, 'anual' => $suma($lineas, 'presupuestado'), 'gastado' => $suma($lineas, 'gastado'),
            // Lo esperado a hoy: los meses que pasaron y la parte del mes actual que va.
            'esperado' => $anio > $esteAnio ? '0' : bcadd($suma($lineas, 'presupuestado', $mes - 1), bcmul($suma($lineas, 'presupuestado', null, $mes), (string) round($anio < $esteAnio ? 1 : $ahora->day / $ahora->daysInMonth, 4), 2), 2),
            'mesPres' => $suma($lineas, 'presupuestado', null, $mes), 'mesGasto' => $suma($lineas, 'gastado', null, $mes),
            'pasados' => count(array_filter($lineas, fn (array $l): bool => $l['pct'] > 100))];
    }

    /** @return array<string, mixed>|null */
    public function de(string $clave, int $anio): ?array
    {
        $lineas = $this->servicio->porLinea($anio);
        $c = $this->cifras($lineas, $anio);
        $mesNombre = self::MESES[$c['mes'] - 1];
        $pct = fn (string $a, string $b): string => (float) $b > 0 ? number_format((float) $a / (float) $b * 100, 0).' %' : '—';
        $fila = fn (array $l, string $pres, string $gasto): array => ['monto' => (float) $gasto, 'url' => PresupuestoDeLaEmpresa::getUrl(['anio' => $anio, 'linea' => $l['id']]), 'accion' => 'Ver rubro',
            'tono' => (float) $pres > 0 && (float) $gasto > (float) $pres ? 'coral' : '',
            'celdas' => [$l['rubro'].' · '.$l['sede'], Desglose::n($pres), Desglose::n($gasto), $pct($gasto, $pres)]];

        // Observación 21.6.1 (MV-183): lo gastado y el mes listan los gastos (con su origen y su documento), no solo los
        // rubros; cada fila lleva a su documento (o, si no tiene, al panel de su rubro).
        $gastosDe = function (?int $mes) use ($lineas, $anio): array {
            $deLinea = collect($lineas)->mapWithKeys(fn (array $l): array => [$l['rubro_id'].'-'.($l['sede_id'] ?? 'e') => $l]);
            $todos = $this->servicio->gastos($anio, ['mes' => $mes]);
            $dentro = array_values(array_filter($todos, fn (array $g): bool => isset($deLinea[$g['rubro_id'].'-'.($g['sede_id'] ?? 'e')])));
            $fuera = array_values(array_filter($todos, fn (array $g): bool => ! isset($deLinea[$g['rubro_id'].'-'.($g['sede_id'] ?? 'e')])));
            $filas = array_map(function (array $g) use ($deLinea, $anio): array {
                $l = $deLinea[$g['rubro_id'].'-'.($g['sede_id'] ?? 'e')];

                return ['monto' => (float) $g['monto'], 'url' => $g['url'] ?? PresupuestoDeLaEmpresa::getUrl(['anio' => $anio, 'linea' => $l['id']]), 'accion' => $g['url'] ? 'Ver documento' : 'Ver rubro',
                    'tono' => $g['exceso'] ? 'coral' : '', 'celdas' => [$g['dia'].' · '.Str::limit($g['descripcion'], 44).' — '.$l['rubro'].' · '.$l['ciudad'], $g['origen_nombre'], Desglose::n($g['monto']), Desglose::n($g['ejecutado'])]];
            }, $dentro);
            $suma = fn (array $gs, string $k): string => array_reduce($gs, fn (string $t, array $g): string => bcadd($t, $g[$k], 2), '0');

            return ['filas' => $filas, 'comprometido' => $suma($dentro, 'monto'), 'ejecutado' => $suma($dentro, 'ejecutado'), 'fuera' => count($fuera), 'fueraMonto' => $suma($fuera, 'monto')];
        };
        $cabGastos = ['Gasto (rubro y sede)', 'Origen', 'Comprometido', 'Pagado'];

        switch ($clave) {
            case 'anual':
                $filas = array_map(fn (array $l): array => [...$fila($l, $l['presupuestado'], $l['gastado']), 'monto' => (float) $l['presupuestado']], $lineas);
                $d = Desglose::de('Presupuesto del año '.$anio, 'S/ '.Desglose::n($c['anual']))->cuenta(count($lineas).' rubros · Σ presupuestado de los 12 meses = S/ '.Desglose::n($c['anual']))
                    ->porque('Suma de lo presupuestado para el año en cada rubro y sede (con los traspasos ya hechos). Cada rubro abre su panel con sus gastos.');
                $pie = ['Total', Desglose::n($c['anual']), Desglose::n($c['gastado']), $pct($c['gastado'], $c['anual'])];
                break;
            case 'gastado':
            case 'mes':
                $g = $gastosDe($clave === 'mes' ? $c['mes'] : null);
                $filas = $g['filas'];
                $total = $clave === 'mes' ? $c['mesGasto'] : $c['gastado'];
                $d = ($clave === 'mes' ? Desglose::de(ucfirst($mesNombre), 'S/ '.Desglose::n($c['mesGasto'])) : Desglose::de('Gastado a la fecha', 'S/ '.Desglose::n($c['gastado'])))
                    ->cuenta(count($filas).' gastos · Σ comprometido = S/ '.Desglose::n($g['comprometido']).' · pagado (ejecutado) S/ '.Desglose::n($g['ejecutado'])
                        .($clave === 'mes' ? ' · de S/ '.Desglose::n($c['mesPres']).' presupuestado ('.$pct($c['mesGasto'], $c['mesPres']).')'
                            : ' · '.$pct($c['gastado'], $c['anual']).' del año · lo esperado a hoy S/ '.Desglose::n($c['esperado']).' ('.$pct($c['esperado'], $c['anual']).')'))
                    ->termino('Comprometido', 'S/ '.Desglose::n($g['comprometido']), 'la orden aprobada, el gasto registrado o aprobado')
                    ->termino('Ejecutado', 'S/ '.Desglose::n($g['ejecutado']), 'lo pagado por Tesorería, el fondo o en el acto')
                    ->porque('Cada gasto directo del '.($clave === 'mes' ? 'mes' : 'año').' que cae en un rubro y sede presupuestados, con su origen (Compra, Fondo, Campaña, Postventa, Finanzas, Almacén); presiónalo para ir a su documento.'
                        .($g['fuera'] > 0 ? ' Quedan fuera '.$g['fuera'].' gastos (S/ '.Desglose::n($g['fueraMonto']).') de rubros o sedes sin línea en el presupuesto.' : '')
                        .($clave === 'gastado' ? ' Lo esperado es lo presupuestado de los meses que ya pasaron más la parte que va del mes actual; si el gasto va por encima, la cifra se pinta en ámbar.' : ''));
                $pie = ['Total', '', Desglose::n($total), Desglose::n($g['ejecutado'])];
                usort($filas, fn (array $a, array $b): int => $b['monto'] <=> $a['monto']);

                return $d->filas($cabGastos, array_map(fn (array $f): array => array_diff_key($f, ['monto' => 0]), $filas), $pie)
                    ->alcance('año '.$anio, $clave === 'mes' ? $mesNombre : 'enero a hoy', 'gastos directos de la empresa', 'montos en soles')->arreglo();
            case 'pasados':
                $pasados = array_values(array_filter($lineas, fn (array $l): bool => $l['pct'] > 100));
                $filas = array_map(fn (array $l): array => [...$fila($l, $l['presupuestado'], $l['gastado']), 'monto' => (float) bcsub($l['gastado'], $l['presupuestado'], 2)], $pasados);
                $exceso = array_reduce($pasados, fn (string $s, array $l): string => bcadd($s, bcsub($l['gastado'], $l['presupuestado'], 2), 2), '0');
                $d = Desglose::de('Rubros pasados', (string) $c['pasados'])
                    ->cuenta($c['pasados'].' rubros gastaron más que su presupuesto del año · se pasaron en S/ '.Desglose::n($exceso))
                    ->porque('Se cuentan los rubros cuyo gasto del año ya supera el 100 % de lo presupuestado.')
                    ->enLista(PresupuestoDeLaEmpresa::getUrl(['anio' => $anio, 'chip' => 'pasados']));
                $pie = null;
                break;
            default:
                return null;
        }

        usort($filas, fn (array $a, array $b): int => $b['monto'] <=> $a['monto']);

        return $d->filas(['Rubro y sede', 'Presupuestado', 'Gastado', 'Usado'], array_map(fn (array $f): array => array_diff_key($f, ['monto' => 0]), $filas), $pie)
            ->alcance('año '.$anio, 'gastos directos de la empresa', 'montos en soles')->arreglo();
    }
}
