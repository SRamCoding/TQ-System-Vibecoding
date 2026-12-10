{{-- Observación 18.2 (MV-156): el mes de Pagos del mes, con flechas para cambiarlo y su estado. Recibe `$periodo` (AAAA-MM) y `$estado`. --}}
@php
    $mes = \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $periodo.'-01')->locale('es');
    $texto = $estado === null ? 'Sin calcular' : ($estado === 'cerrada' ? 'Cerrada' : 'Abierta');
@endphp
<div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap">
    <x-filament::icon-button icon="heroicon-m-chevron-left" color="gray" label="Mes anterior" wire:click="moverMes(-1)" />
    <span style="font-size: 1.05rem; font-weight: 600; min-width: 9.5rem; text-align: center">{{ ucfirst($mes->translatedFormat('F Y')) }}</span>
    <x-filament::icon-button icon="heroicon-m-chevron-right" color="gray" label="Mes siguiente" wire:click="moverMes(1)" />
    <x-filament::badge :color="$estado === 'cerrada' ? 'gray' : ($estado === null ? 'gray' : 'info')">{{ $texto }}</x-filament::badge>
</div>
