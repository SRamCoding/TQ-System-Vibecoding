<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages;

use App\Modules\Erp\Compras\Filament\Resources\Ordenes\OrdenResource;
use App\Modules\Erp\Compras\Services\TableroAbastecerService;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Livewire\Attributes\Url;

/**
 * MVP rápido (t3-compras): las órdenes nacen al adjudicar un cuadro (o directas, como la comisión de una fianza).
 *
 * Observación 23.7 (MV-206, lienzo `abastecer-herramientas-ordenes/Ordenes.dc.html`): «qué le pedimos a cada proveedor y
 * en qué va». Filtros a la izquierda (Proyecto con «Gasto directo», Estado con su cantidad, Proveedor, avisos y «Solo
 * mías»), buscador y la lista: orden y versión, proveedor y requerimiento, estado, total, entrega y cuánto se recibió.
 */
final class ListarOrdenes extends ListRecords
{
    use PaginaDeTarjetas;

    protected static string $resource = OrdenResource::class;

    protected string $view = 'compras::abastecer.ordenes';

    #[Url(except: 'todos')]
    public string $proyecto = 'todos';

    /** @var list<string> */
    #[Url]
    public array $estados = TableroAbastecerService::ESTADOS_ORDEN_POR_DEFECTO;

    #[Url(except: '')]
    public string $proveedor = '';

    /** @var list<string> */
    #[Url]
    public array $avisos = [];

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    public function getTitle(): string
    {
        return 'Órdenes de compra';
    }

    public function getSubheading(): string
    {
        return 'Qué le pedimos a cada proveedor y en qué va';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function elegirProyecto(string $clave): void
    {
        $this->proyecto = $clave;
        $this->volverAPagina1();
    }

    public function limpiar(): void
    {
        $this->proyecto = 'todos';
        $this->estados = TableroAbastecerService::ESTADOS_ORDEN_POR_DEFECTO;
        $this->proveedor = $this->buscar = '';
        $this->avisos = [];
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(TableroAbastecerService::class);
        $filas = $s->ordenes();
        $f = ['proyecto' => $this->proyecto, 'estados' => array_values($this->estados), 'proveedor' => $this->proveedor === '' ? null : (int) $this->proveedor, 'avisos' => array_values($this->avisos), 'anio' => null];
        $lista = $s->filtrarOrdenes($filas, $f, $this->buscar);
        ['items' => $pagina, 'pie' => $pie] = $this->paginarTarjetas($lista, 20, 'órdenes');
        $total = array_reduce($lista, fn (string $t, array $r): string => bcadd($t, $r['total'], 2), '0.00');

        return ['filas' => $pagina, 'pie' => $pie, 'op' => $s->opcionesOrdenes($filas, $f, $this->buscar), 'cuantas' => count($lista), 'total' => $total,
            'conFiltros' => $this->proyecto !== 'todos' || $this->estados !== TableroAbastecerService::ESTADOS_ORDEN_POR_DEFECTO || $this->proveedor !== '' || $this->avisos !== [] || $this->buscar !== ''];
    }
}
