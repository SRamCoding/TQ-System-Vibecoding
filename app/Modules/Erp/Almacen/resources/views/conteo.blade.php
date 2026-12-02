{{-- Observación 10.1 (lienzo `almacen/Conteo.dc.html`, MV-108): el conteo físico. --}}
@php
    $c = app(\App\Modules\Erp\Almacen\Services\AlmacenService::class)->conteo($this->conteo);
    $soles = fn ($m) => ($m !== null && (float) $m > 0 ? '+' : '').'S/ '.number_format((float) $m, 2);
    $n = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $abierto = $c['estado'] === 'en_curso';
    $estados = ['en_curso' => 'en curso', 'por_aprobar' => 'espera aprobación', 'cerrado' => 'cerrado'];
    $coral = 'color-mix(in oklch, #C2453C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2453C))';
@endphp
<x-filament-panels::page>
    <style>
        .tq-ct-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 14px 16px; }
        .dark .tq-ct-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-ct-tabla { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-ct-tabla th { text-align: start; font-size: 12px; font-weight: 600; color: var(--gray-500); padding: 6px 8px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-ct-tabla td { padding: 6px 8px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); vertical-align: middle; }
        .tq-ct-in { width: 100%; border: 1px solid var(--tq-borde, var(--gray-300)); border-radius: 8px; padding: 4px 8px; background: transparent; color: inherit; font-size: 13px; }
    </style>
    <div style="display: flex; flex-direction: column; gap: 14px">
        <div><a href="{{ \App\Modules\Erp\Almacen\Filament\Pages\PortadaAlmacen::getUrl(['a' => $c['almacenId']]) }}" wire:navigate style="font-size: 13px; color: var(--primary-600)">← Volver al almacén</a></div>
        <section class="tq-ct-card" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap">
            <div style="flex: 1"><h1 style="font-size: 20px; font-weight: 700">Conteo {{ $c['codigo'] }} · {{ $c['almacen'] }}</h1>
                <div style="font-size: 13px; color: var(--gray-500)">{{ $estados[$c['estado']] }} · {{ $c['contadas'] }} de {{ count($c['lineas']) }} ítems contados · {{ $c['fecha']->format('d/m/Y') }}</div></div>
        </section>
        <section class="tq-ct-card" style="overflow-x: auto">
            <table class="tq-ct-tabla">
                <thead><tr><th>Ítem</th><th style="text-align: end">Sistema</th><th style="width: 8rem">Contado</th><th style="text-align: end">Diferencia</th><th style="width: 30%">Motivo</th></tr></thead>
                <tbody>
                    @foreach ($c['lineas'] as $l)
                        <tr wire:key="cl-{{ $l['id'] }}">
                            <td>{{ $l['descripcion'] }} <span style="font-size: 11px; color: var(--gray-500)">{{ $l['codigo'] }}</span></td>
                            <td style="text-align: end">{{ $n($l['sistema']) }} {{ $l['und'] }}</td>
                            <td>@if ($abierto)<input class="tq-ct-in" type="number" step="any" min="0" wire:model.blur="filas.{{ $l['id'] }}.contado" wire:change="guardar(false)">@else{{ $n($l['contado']) }}@endif</td>
                            <td style="text-align: end; color: {{ $l['diferencia'] !== null && (float) $l['diferencia'] < 0 ? $coral : 'inherit' }}">
                                @if ($l['diferencia'] !== null && (float) $l['diferencia'] != 0){{ (float) $l['diferencia'] > 0 ? '+' : '' }}{{ $n($l['diferencia']) }} · {{ $soles($l['soles']) }}@elseif ($l['diferencia'] !== null) 0 @endif
                            </td>
                            <td>@if ($abierto)<input class="tq-ct-in" type="text" maxlength="200" wire:model.blur="filas.{{ $l['id'] }}.motivo" wire:change="guardar(false)" placeholder="{{ $l['diferencia'] !== null && (float) $l['diferencia'] != 0 ? 'Motivo (obligatorio)' : '' }}">@else{{ $l['motivo'] }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        <section class="tq-ct-card" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap">
            <div style="flex: 1; font-size: 14px">Ajuste total: <strong style="color: {{ (float) $c['total'] < 0 ? $coral : 'inherit' }}">{{ $soles($c['total']) }}</strong>
                <span style="color: var(--gray-500)">· lo aprueba quien tiene el permiso si pasa de S/ {{ number_format((float) $c['limite'], 2) }}</span></div>
            @if ($abierto)
                <x-filament::button color="gray" wire:click="guardar">Guardar avance</x-filament::button>
                <x-filament::button wire:click="cerrar" wire:confirm="¿Cerrar el conteo y ajustar el stock?">Cerrar y ajustar</x-filament::button>
            @elseif ($c['estado'] === 'por_aprobar' && \App\Modules\Erp\Compras\Filament\Compras::puede('almacen.aprobar-ajuste'))
                <x-filament::button color="success" wire:click="aprobar">Aprobar el ajuste</x-filament::button>
            @endif
        </section>
    </div>
</x-filament-panels::page>
