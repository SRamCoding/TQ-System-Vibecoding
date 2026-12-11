<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

use App\Modules\Erp\Presupuestos\Filament\PresupuestoDeLaEmpresa;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;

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

        switch ($clave) {
            case 'anual':
            case 'gastado':
                $filas = array_map(fn (array $l): array => [...$fila($l, $l['presupuestado'], $l['gastado']), 'monto' => (float) ($clave === 'anual' ? $l['presupuestado'] : $l['gastado'])], $lineas);
                $d = $clave === 'anual'
                    ? Desglose::de('Presupuesto del año '.$anio, 'S/ '.Desglose::n($c['anual']))->cuenta(count($lineas).' rubros · Σ presupuestado de los 12 meses = S/ '.Desglose::n($c['anual']))
                        ->porque('Suma de lo presupuestado para el año en cada rubro y sede (con los traspasos ya hechos).')
                    : Desglose::de('Gastado a la fecha', 'S/ '.Desglose::n($c['gastado']))
                        ->cuenta('Σ gastado = S/ '.Desglose::n($c['gastado']).' · '.$pct($c['gastado'], $c['anual']).' del año · lo esperado a hoy S/ '.Desglose::n($c['esperado']).' ('.$pct($c['esperado'], $c['anual']).')')
                        ->porque('Suma de los gastos directos imputados a cada rubro en el año. Lo esperado es lo presupuestado de los meses que ya pasaron más la parte que va del mes actual; si el gasto va por encima, la cifra se pinta en ámbar.');
                $pie = ['Total', Desglose::n($c['anual']), Desglose::n($c['gastado']), $pct($c['gastado'], $c['anual'])];
                break;
            case 'mes':
                $filas = array_map(fn (array $l): array => $fila($l, $l['meses'][$c['mes'] - 1]['presupuestado'], $l['meses'][$c['mes'] - 1]['gastado']), $lineas);
                $filas = array_values(array_filter($filas, fn (array $f): bool => $f['celdas'][1] !== '0.00' || $f['celdas'][2] !== '0.00'));
                $d = Desglose::de(ucfirst($mesNombre), 'S/ '.Desglose::n($c['mesGasto']))
                    ->cuenta('Σ gastado en '.$mesNombre.' = S/ '.Desglose::n($c['mesGasto']).' de S/ '.Desglose::n($c['mesPres']).' presupuestado ('.$pct($c['mesGasto'], $c['mesPres']).')')
                    ->porque('Lo gastado en '.$mesNombre.' en cada rubro contra lo presupuestado para ese mes. Pasa a ámbar desde el 95 % y a coral sobre el 100 %.');
                $pie = ['Total', Desglose::n($c['mesPres']), Desglose::n($c['mesGasto']), $pct($c['mesGasto'], $c['mesPres'])];
                break;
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
