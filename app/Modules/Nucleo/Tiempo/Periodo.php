<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Tiempo;

use Illuminate\Support\Facades\DB;

/**
 * Observación 21.2 (MV-179): el patrón de periodo de todo el sistema. Las pantallas que se miran por año usan los chips
 * «anterior · actual · siguiente» (el actual, elegido al entrar) y un selector «Años anteriores» con los años más
 * viejos que tienen datos en esa pantalla (`nucleo::filament.periodo`). Las listas suman un filtro «Periodo» por año.
 * Un año ya pasado se ve pero no se edita (`cerrado()`).
 */
final class Periodo
{
    public static function actual(): int
    {
        return (int) Calendario::ahora()->format('Y');
    }

    /** Un año ya pasado: se ve, pero sus metas y su presupuesto de la empresa no se editan. */
    public static function cerrado(int $anio): bool
    {
        return $anio < self::actual();
    }

    /** @return list<int> anterior, actual y siguiente */
    public static function chips(): array
    {
        $hoy = self::actual();

        return [$hoy - 1, $hoy, $hoy + 1];
    }

    /**
     * Los años del selector «Años anteriores»: los que tienen datos y quedan antes de los chips, del más reciente al más
     * viejo (y el elegido, si vino por la dirección y no tiene datos).
     *
     * @param  iterable<int>  $conDatos
     * @return list<int>
     */
    public static function anteriores(iterable $conDatos, ?int $elegido = null): array
    {
        $tope = self::actual() - 1;
        $anios = [];

        foreach ([...$conDatos, ...($elegido === null ? [] : [$elegido])] as $a) {
            if ((int) $a < $tope && (int) $a > 1900) {
                $anios[(int) $a] = (int) $a;
            }
        }

        krsort($anios);

        return array_values($anios);
    }

    /**
     * Los años en que una tabla tiene registros, por una columna de fecha (o de año), del más reciente al más viejo.
     * Ayuda genérica para los servicios de cada módulo: cada uno dice qué tabla y qué fecha cuentan en su pantalla.
     *
     * @return list<int>
     */
    public static function aniosDe(string $tabla, string $columna, bool $esAnio = false): array
    {
        $expresion = $esAnio ? $columna : "extract(year from {$columna})";

        return DB::table($tabla)->whereNotNull($columna)->selectRaw("distinct ({$expresion})::int as anio")
            ->orderByDesc('anio')->pluck('anio')->map(fn ($a): int => (int) $a)->all();
    }

    /**
     * Las opciones del filtro «Periodo» de una lista: año => etiqueta, del más reciente al más viejo.
     *
     * @param  iterable<int>  $anios
     * @return array<int, string>
     */
    public static function opciones(iterable $anios): array
    {
        $opciones = [];

        foreach ($anios as $a) {
            $opciones[(int) $a] = (string) $a;
        }

        krsort($opciones);

        return $opciones;
    }
}
