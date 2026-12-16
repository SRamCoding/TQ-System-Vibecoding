<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;

/**
 * Observación 25.2 (MV-221): el largo de toda lista del sistema, en un solo lugar. Una lista de tarjetas muestra 9 por
 * página (tres filas de tres) y una lista en filas, 20. Ninguna pantalla pone su propio número.
 */
final class Paginacion
{
    public const int TARJETAS = 9;

    public const int FILAS = 20;

    /** @return array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string} */
    public static function pie(int $pagina, int $total, int $porPagina, string $nombre = ''): array
    {
        return ['pagina' => $pagina, 'ultima' => max(1, (int) ceil($total / $porPagina)), 'desde' => $total === 0 ? 0 : ($pagina - 1) * $porPagina + 1,
            'hasta' => min($total, $pagina * $porPagina), 'total' => $total, 'nombre' => $nombre];
    }

    /** @return array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string} */
    public static function pieDe(LengthAwarePaginator $p, string $nombre = ''): array
    {
        return self::pie($p->currentPage(), $p->total(), $p->perPage(), $nombre);
    }

    /**
     * Las filas de una tabla de Filament armada con `records()`: solo las de su página.
     *
     * @param  array<int|string, array<string, mixed>>  $filas
     */
    public static function filas(array $filas, int|string|null $pagina): LengthAwarePaginator
    {
        $pagina = max(1, min((int) $pagina, (int) ceil(count($filas) / self::FILAS) ?: 1));

        return new Paginador(array_slice(array_values($filas), ($pagina - 1) * self::FILAS, self::FILAS), count($filas), self::FILAS, $pagina);
    }
}
