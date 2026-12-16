{{--
    Observación 23.4 (MV-203): las pestañas de Almacén, arriba de cada una de sus portadas: «Stock» (lo que hay en cada
    almacén) y «Herramientas» (las que salen a obra y vuelven), cada una con su cantidad. A la derecha, el botón propio
    de la pestaña (`$boton`, opcional) o los de las operaciones (`$botones`). MV-215: «Movimientos», la bitácora. Recibe
    `$actual`: stock | herramientas | movimientos.
--}}
@php
    $pestanas = [
        'stock' => ['Stock', '/almacen', app(\App\Modules\Erp\Almacen\Services\AlmacenService::class)->itemsConStock(), 'heroicon-o-archive-box'],
        'herramientas' => ['Herramientas', '/almacen/herramientas', app(\App\Modules\Erp\Compras\Services\HerramientasService::class)->cuantas(), 'heroicon-o-wrench-screwdriver'],
        'movimientos' => ['Movimientos', '/almacen/movimientos', null, 'heroicon-o-arrows-up-down'],
    ];
@endphp
<div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap">
    <x-filament::tabs label="Almacén" contained>
        @foreach ($pestanas as $clave => [$etiqueta, $url, $n, $icono])
            <x-filament::tabs.item :active="$actual === $clave" tag="a" :href="$url" wire:navigate :badge="$n" :icon="$icono">{{ $etiqueta }}</x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>
    <span style="flex: 1"></span>
    @if ($botones ?? false)@include('almacen::botones')@else{{ $boton ?? '' }}@endif
</div>
