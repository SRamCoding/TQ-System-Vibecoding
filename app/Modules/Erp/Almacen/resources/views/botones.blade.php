{{-- MV-214: los botones de Almacén, arriba a la derecha de Stock y Movimientos. --}}
<div style="display: flex; gap: 8px; flex-wrap: wrap">
    <x-filament-actions::group button color="gray" label="Más acciones" icon="heroicon-m-chevron-down" icon-position="after" dropdown-placement="bottom-end"
        :actions="[$this->devolucionObraAction, $this->transferirAction, $this->consumirAction, $this->contarAction, $this->kitAction, $this->devolverProveedorAction, $this->venderAction, $this->serieAction]" />
    <x-filament::button color="gray" icon="heroicon-o-truck" tag="a" href="/requerimientos" wire:navigate>Despachar a obra</x-filament::button>
    {{-- Nunca hay ingreso sin orden (decisión de Sebastián): «Recibir» va a las órdenes. --}}
    <x-filament::button icon="heroicon-o-inbox-arrow-down" tag="a" href="/ordenes" wire:navigate>Recibir</x-filament::button>
</div>
