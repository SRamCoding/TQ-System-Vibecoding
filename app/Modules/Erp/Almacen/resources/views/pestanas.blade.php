{{--
    Observación 23.4 (MV-203): las pestañas de Almacén, arriba de cada una de sus portadas: «Productos» (todos, con o sin
    stock; MV-229) y «Herramientas» (las que salen a obra y vuelven), cada una con su cantidad. MV-215: «Movimientos», la bitácora.
    MV-219: solo las pestañas; los botones van en la fila del buscador. Recibe `$actual`: productos | herramientas | movimientos.
--}}
@php
    $pestanas = [
        'productos' => ['Productos', '/almacen', app(\App\Modules\Erp\Almacen\Services\AlmacenService::class)->cuantosProductos(), 'heroicon-o-archive-box'],
        'herramientas' => ['Herramientas', '/almacen/herramientas', app(\App\Modules\Erp\Compras\Services\HerramientasService::class)->cuantas(), 'heroicon-o-wrench-screwdriver'],
        'movimientos' => ['Movimientos', '/almacen/movimientos', null, 'heroicon-o-arrows-up-down'],
    ];
    // Quien solo ve el catálogo, solo los productos.
    if (! \App\Modules\Erp\Compras\Filament\Compras::puede(\App\Modules\Erp\Almacen\Services\AlmacenService::PERMISO_VER)) {
        $pestanas = ['productos' => $pestanas['productos']];
    }
@endphp
<div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap">
    <x-filament::tabs label="Almacén" contained>
        @foreach ($pestanas as $clave => [$etiqueta, $url, $n, $icono])
            <x-filament::tabs.item :active="$actual === $clave" tag="a" :href="$url" wire:navigate :badge="$n" :icon="$icono">{{ $etiqueta }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>
</div>
