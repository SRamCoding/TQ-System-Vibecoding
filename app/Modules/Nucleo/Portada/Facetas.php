<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Portada;

use App\Modules\Nucleo\Tiempo\Periodo;
use Closure;
use Illuminate\Support\Str;

/**
 * Observación 20.4: los filtros de casillas de una portada de tarjetas, en memoria. Cada grupo es un predicado sobre la
 * ficha; dentro de un grupo vale cualquiera de las marcadas, entre grupos todas. La cantidad de cada opción cuenta lo
 * que dejan los demás grupos (no el propio), como en la portada de Proyectos.
 *
 * MVP rápido: se filtra en PHP sobre la versión vigente de cada documento (cientos, no miles); en el repo original va en
 * la base.
 */
final class Facetas
{
    /**
     * @template T of array
     *
     * @param  list<T>  $fichas
     * @param  array<string, Closure(T): bool>  $predicados  por grupo
     * @return list<T>
     */
    public static function filtrar(array $fichas, array $predicados, ?string $menos = null): array
    {
        return array_values(array_filter($fichas, function (array $ficha) use ($predicados, $menos): bool {
            foreach ($predicados as $grupo => $pasa) {
                if ($grupo !== $menos && ! $pasa($ficha)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Cuántas fichas tiene cada valor del grupo, con los demás grupos aplicados.
     *
     * @template T of array
     *
     * @param  list<T>  $fichas
     * @param  array<string, Closure(T): bool>  $predicados
     * @param  Closure(T): list<int|string>  $valores  los valores del grupo que tiene una ficha
     * @return array<int|string, int>
     */
    public static function contar(array $fichas, array $predicados, string $grupo, Closure $valores): array
    {
        $cuentas = [];

        foreach (self::filtrar($fichas, $predicados, $grupo) as $ficha) {
            foreach ($valores($ficha) as $valor) {
                $cuentas[$valor] = ($cuentas[$valor] ?? 0) + 1;
            }
        }

        return $cuentas;
    }

    /** Un predicado de casillas: sin marcadas, pasa todo; si no, alguno de los valores de la ficha está marcado. */
    public static function marcadas(array $marcadas, Closure $valores): Closure
    {
        $marcadas = array_map(strval(...), $marcadas);

        return fn (array $ficha): bool => $marcadas === [] || array_intersect(array_map(strval(...), $valores($ficha)), $marcadas) !== [];
    }

    /**
     * Observación 21.2 (MV-179): las opciones del grupo «Periodo» de una portada, los años que tienen fichas (del más
     * reciente al más viejo), con su cantidad con los demás grupos aplicados. El predicado es `marcadas()` con el mismo
     * `$anioDe`.
     *
     * @template T of array
     *
     * @param  list<T>  $fichas
     * @param  array<string, Closure(T): bool>  $predicados
     * @param  Closure(T): int  $anioDe
     * @return array<int, array{etiqueta: string, cantidad: int}>
     */
    public static function periodos(array $fichas, array $predicados, Closure $anioDe, string $grupo = 'periodos'): array
    {
        $cuentas = self::contar($fichas, $predicados, $grupo, fn (array $f): array => [$anioDe($f)]);
        $opciones = [];

        foreach (Periodo::opciones(array_map($anioDe, $fichas)) as $anio => $etiqueta) {
            $opciones[$anio] = ['etiqueta' => $etiqueta, 'cantidad' => $cuentas[$anio] ?? 0];
        }

        return $opciones;
    }

    /** El texto del buscador contra varios textos de la ficha, sin mayúsculas ni acentos. */
    public static function contiene(string $texto, string ...$campos): bool
    {
        $texto = trim($texto);

        if ($texto === '') {
            return true;
        }

        $buscado = mb_strtolower(Str::ascii($texto));

        foreach ($campos as $campo) {
            if (str_contains(mb_strtolower(Str::ascii($campo)), $buscado)) {
                return true;
            }
        }

        return false;
    }
}
