{{-- MV-214: los botones de Almacén, en la fila del buscador de Stock y Movimientos (MV-219). --}}
<div class="tq-arranque-botones">
    @if (\App\Modules\Erp\Compras\Filament\Compras::puede(\App\Modules\Erp\Almacen\Services\AlmacenService::PERMISO_VER))
    <x-filament-actions::group button color="gray" label="Más acciones" icon="heroicon-m-chevron-down" icon-position="after" dropdown-placement="bottom-end"
        :actions="[$this->devolucionObraAction, $this->transferirAction, $this->consumirAction, $this->contarAction, $this->kitAction, $this->devolverProveedorAction, $this->venderAction, $this->serieAction]" />
    <x-filament::button color="gray" icon="heroicon-o-truck" tag="a" href="/requerimientos" wire:navigate>Despachar a obra</x-filament::button>
    {{-- Nunca hay ingreso sin orden (decisión de Sebastián): «Recibir» va a las órdenes. --}}
    <x-filament::button icon="heroicon-o-inbox-arrow-down" tag="a" href="/ordenes" wire:navigate>Recibir</x-filament::button>
    @endif
    @if (($nuevo ?? null)?->isVisible()){{ $nuevo }}@endif
</div>
