<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Concerns;

use App\Modules\Nucleo\Filament\Paginacion;
use Livewire\Attributes\Url;

/**
 * Observación 21.14 (MV-191): toda lista de tarjetas del sistema se pagina igual. La página va en la dirección
 * (`?pagina=`), cualquier filtro o búsqueda que cambie vuelve a la página 1, y el pie es uno solo
 * (`nucleo::filament.paginacion-tarjetas`): «Mostrando 1–9 de 14» a la izquierda y «‹ Anterior · 1 · 2 · Siguiente ›»
 * a la derecha. El largo es fijo (MV-221, `Paginacion`): 9 tarjetas o 20 filas.
 *
 * Uso: `use PaginaDeTarjetas;` en la página Livewire; en `getViewData()`, `$this->paginarTarjetas($lista, 'lecciones')`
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
    public function paginarTarjetas(array $items, string $nombre = ''): array
    {
        return $this->cortar($items, Paginacion::TARJETAS, $nombre);
    }

    /**
     * Lo mismo para una lista en filas: 20 por página.
     *
     * @template T
     *
     * @param  array<int, T>  $items
     * @return array{items: list<T>, pie: array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string}}
     */
    public function paginarFilas(array $items, string $nombre = ''): array
    {
        return $this->cortar($items, Paginacion::FILAS, $nombre);
    }

    /** @return array{items: list<mixed>, pie: array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string}} */
    private function cortar(array $items, int $porPagina, string $nombre): array
    {
        $items = array_values($items);
        $total = count($items);
        $ultima = max(1, (int) ceil($total / $porPagina));
        $this->pagina = min(max(1, $this->pagina), $ultima);

        return ['items' => array_slice($items, ($this->pagina - 1) * $porPagina, $porPagina), 'pie' => Paginacion::pie($this->pagina, $total, $porPagina, $nombre)];
    }

    /**
     * Lo mismo para una lista agrupada en secciones (`[{titulo, tarjetas}]`): la página corta la lista en su orden, a
     * través de las secciones, y cada sección muestra solo sus tarjetas de esta página (las vacías no salen).
     *
     * @param  list<array{titulo: ?string, tarjetas: list<mixed>}>  $secciones
     * @return array{secciones: list<array{titulo: ?string, tarjetas: list<mixed>}>, pie: array{pagina: int, ultima: int, desde: int, hasta: int, total: int, nombre: string}}
     */
    public function paginarSecciones(array $secciones, string $nombre = '', bool $enFilas = false): array
    {
        $planas = [];
        foreach ($secciones as $n => $s) {
            foreach ($s['tarjetas'] as $t) {
                $planas[] = [$n, $t];
            }
        }
        ['items' => $pagina, 'pie' => $pie] = $this->cortar($planas, $enFilas ? Paginacion::FILAS : Paginacion::TARJETAS, $nombre);
        $salida = [];
        foreach ($pagina as [$n, $t]) {
            $salida[$n] ??= [...$secciones[$n], 'total' => count($secciones[$n]['tarjetas']), 'tarjetas' => []];
            $salida[$n]['tarjetas'][] = $t;
        }

        return ['secciones' => array_values($salida), 'pie' => $pie];
    }
}
