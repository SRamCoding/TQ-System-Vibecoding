<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;

/**
 * Observación 21.14 (MV-191): toda lista de tarjetas del sistema se pagina igual. La página va en la dirección
 * (`?pagina=`), cualquier filtro o búsqueda que cambie vuelve a la página 1, y el pie es uno solo
 * (`nucleo::filament.paginacion-tarjetas`): «Mostrando 1–8 de 14» a la izquierda y «‹ Anterior · 1 · 2 · Siguiente ›»
 * a la derecha. Tamaño de página: el que llene la pantalla sin pasar de unas cuatro filas.
 *
 * Uso: `use PaginaDeTarjetas;` en la página Livewire; en `getViewData()`, `$this->paginarTarjetas($lista, 8, 'lecciones')`
 * da `['items' => …, 'pie' => …]`; la vista pinta los items y debajo `@include('nucleo::filament.paginacion-tarjetas', ['pie' => $pie])`.
 * Los métodos propios que cambian un filtro sin pasar por `wire:model` llaman a `$this->volverAPagina1()`.
 */
trait PaginaDeTarjetas
{
    #[Url(as: 'pagina', except: 1)]
    public int $pagina = 1;

    public function irAPagina(int $n): void
    {
        $this->pagina = max(1, $n);
    }

    public function volverAPagina1(): void
    {
        $this->pagina = 1;
    }

    /** Hook de Livewire para el trait: cualquier otra propiedad que cambie (filtro, búsqueda) vuelve a la página 1. */
    public function updatedPaginaDeTarjetas(string $propiedad): void
    {
        if ($propiedad !== 'pagina') {
            $this->pagina = 1;
        }
    }

    /**
     * Corta la lista en la página actual (si la página ya no existe, la última).
     *
     * @template T
     *
     * @param  array<int, T>  $items
     * @return array{items: list<T>, pie: array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string}}
     */
    public function paginarTarjetas(array $items, int $porPagina, string $nombre = ''): array
    {
        $items = array_values($items);
        $total = count($items);
        $ultima = max(1, (int) ceil($total / $porPagina));
        $this->pagina = min(max(1, $this->pagina), $ultima);

        return ['items' => array_slice($items, ($this->pagina - 1) * $porPagina, $porPagina), 'pie' => self::pie($this->pagina, $ultima, $porPagina, $total, $nombre)];
    }

    /**
     * Lo mismo para una lista agrupada en secciones (`[{titulo, tarjetas}]`): la página corta la lista en su orden, a
     * través de las secciones, y cada sección muestra solo sus tarjetas de esta página (las vacías no salen).
     *
     * @param  list<array{titulo: ?string, tarjetas: list<mixed>}>  $secciones
     * @return array{secciones: list<array{titulo: ?string, tarjetas: list<mixed>}>, pie: array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string}}
     */
    public function paginarSecciones(array $secciones, int $porPagina, string $nombre = ''): array
    {
        $planas = [];
        foreach ($secciones as $n => $s) {
            foreach ($s['tarjetas'] as $t) {
                $planas[] = [$n, $t];
            }
        }
        ['items' => $pagina, 'pie' => $pie] = $this->paginarTarjetas($planas, $porPagina, $nombre);
        $salida = [];
        foreach ($pagina as [$n, $t]) {
            $salida[$n] ??= [...$secciones[$n], 'total' => count($secciones[$n]['tarjetas']), 'tarjetas' => []];
            $salida[$n]['tarjetas'][] = $t;
        }

        return ['secciones' => array_values($salida), 'pie' => $pie];
    }

    /**
     * El mismo pie para una lista ya paginada en la base (un paginador de Laravel).
     *
     * @return array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string}
     */
    public static function pieDe(LengthAwarePaginator $p, string $nombre = ''): array
    {
        return self::pie($p->currentPage(), max(1, $p->lastPage()), $p->perPage(), $p->total(), $nombre);
    }

    /** @return array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string} */
    private static function pie(int $pagina, int $ultima, int $porPagina, int $total, string $nombre): array
    {
        return ['pagina' => $pagina, 'ultima' => $ultima, 'desde' => $total === 0 ? 0 : ($pagina - 1) * $porPagina + 1,
            'hasta' => min($total, $pagina * $porPagina), 'total' => $total, 'nombre' => $nombre];
    }
}
