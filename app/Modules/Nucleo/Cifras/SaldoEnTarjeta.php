<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Cifras;

/**
 * Observación 21.8 (MV-185): lo que dicen la tarjeta de saldo y su panel (presupuesto contra gasto de una línea del
 * presupuesto de la empresa o de una partida de control de un proyecto, 21.10): el % usado, «Quedan / Se pasó por /
 * Llegó al tope», la frase que explica qué pasó y la nota de los meses. Un solo cálculo para las dos pantallas; las
 * vistas son `nucleo::filament.saldo.tarjeta` y `nucleo::filament.saldo.panel`.
 */
final class SaldoEnTarjeta
{
    public const array MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];

    public static function n(string|float $v): string
    {
        return 'S/ '.number_format((float) $v, 2);
    }

    /** «3.5k», «940», «12k»: el monto chico encima de una columna. */
    public static function corto(string|float $v): string
    {
        $v = (float) $v;

        return $v >= 1000 ? rtrim(rtrim(number_format($v / 1000, $v >= 10000 ? 0 : 1), '0'), '.').'k' : number_format($v, 0);
    }

    /**
     * @return array{pct: float, estado: string, saldo: string, linea: string}
     *                                                                         estado: queda | tope | paso
     */
    public static function estado(string $presupuestado, string $gastado): array
    {
        $cmp = bccomp($gastado, $presupuestado, 2);
        $pct = (float) $presupuestado > 0 ? round((float) $gastado / (float) $presupuestado * 100, 1) : ((float) $gastado > 0 ? 100.0 : 0.0);
        $estado = $cmp > 0 ? 'paso' : ($cmp === 0 && (float) $presupuestado > 0 ? 'tope' : 'queda');
        $saldo = $cmp > 0 ? bcsub($gastado, $presupuestado, 2) : bcsub($presupuestado, $gastado, 2);

        return ['pct' => $pct, 'estado' => $estado, 'saldo' => $saldo,
            'linea' => match ($estado) {
                'paso' => 'Se pasó por '.self::n($saldo), 'tope' => 'Llegó al tope', default => 'Quedan '.self::n($saldo)
            }];
    }

    /**
     * La frase de arriba del panel. Se pasó: desde qué mes el gasto acumulado supera al presupuesto acumulado sin volver
     * a bajar. No se pasó: en qué % va y cuánto queda, según cuánto del año pasó.
     *
     * @param  list<array{mes: int, presupuestado: string, gastado: string}>  $meses
     * @param  int  $hasta  el último mes con dato (el actual, o 12 en un año cerrado)
     */
    public static function frase(string $presupuestado, string $gastado, array $meses, int $hasta, bool $anioCerrado): string
    {
        $e = self::estado($presupuestado, $gastado);
        $pct = number_format($e['pct'], 0).' %';

        if ($e['estado'] === 'paso') {
            $desde = null;
            $ap = '0';
            $ag = '0';
            foreach (array_slice($meses, 0, $hasta) as $m) {
                $ap = bcadd($ap, $m['presupuestado'], 2);
                $ag = bcadd($ag, $m['gastado'], 2);
                $desde = bccomp($ag, $ap, 2) > 0 ? ($desde ?? $m['mes']) : null;
            }

            return 'Se pasó por '.self::n($e['saldo'])." ({$pct})."
                .($desde !== null && $desde < $hasta ? ' Desde '.self::MESES[$desde - 1].' va por encima de lo previsto y no volvió a bajar.' : ($desde !== null ? ' Se pasó en '.self::MESES[$desde - 1].'.' : ''));
        }

        if ($e['estado'] === 'tope') {
            return 'Llegó al tope: gastó todo lo presupuestado ('.self::n($presupuestado).').';
        }

        $momento = match (true) {
            $anioCerrado => 'con el año cerrado', $hasta >= 11 => 'con el año casi cerrado', $hasta >= 7 => 'con el año avanzado', $hasta >= 4 => 'a mitad de año', default => 'empezando el año',
        };

        return "Va en {$pct} {$momento}: quedan ".self::n($e['saldo']).'.';
    }

    /**
     * La nota debajo de «Mes a mes»: cuántos meses cerrados gastaron más que su mes, el mayor, y cómo va el mes en curso.
     *
     * @param  list<array{mes: int, presupuestado: string, gastado: string}>  $meses
     * @param  ?int  $enCurso  el mes que sigue abierto (null en un año cerrado)
     */
    public static function notaDeMeses(array $meses, int $hasta, ?int $enCurso): string
    {
        // Los meses sin presupuesto ni gasto (fuera del plazo de un proyecto) no cuentan.
        $cerrados = array_values(array_filter(array_slice($meses, 0, $hasta), fn (array $m): bool => $m['mes'] !== $enCurso && ((float) $m['presupuestado'] > 0 || (float) $m['gastado'] > 0)));
        $pasados = array_values(array_filter($cerrados, fn (array $m): bool => bccomp($m['gastado'], $m['presupuestado'], 2) > 0));
        $n = count($cerrados);
        $texto = $pasados === [] ? ($n === 0 ? 'Aún no cierra ningún mes.' : ($n === 1 ? 'El mes cerrado no gastó más que su mes.' : "Ninguno de los {$n} meses gastó más que su mes."))
            : count($pasados).' de '.$n.($n === 1 ? ' mes' : ' meses').(count($pasados) === 1 ? ' gastó' : ' gastaron').' más que su mes.';

        if ($pasados !== []) {
            usort($pasados, fn (array $a, array $b): int => bccomp(bcsub($b['gastado'], $b['presupuestado'], 2), bcsub($a['gastado'], $a['presupuestado'], 2), 2));
            $m = $pasados[0];
            $texto .= ' El mayor fue '.self::MESES[$m['mes'] - 1].': '.self::n($m['gastado']).' contra '.self::n($m['presupuestado']).'.';
        }

        if ($enCurso !== null && isset($meses[$enCurso - 1])) {
            $texto .= ' '.ucfirst(self::MESES[$enCurso - 1]).' va en '.self::n($meses[$enCurso - 1]['gastado']).' y el mes sigue.';
        }

        return $texto;
    }
}
