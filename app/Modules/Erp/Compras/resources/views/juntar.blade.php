{{-- Observación 10.2 (lienzo `abastecer/Requerimiento.dc.html`, MV-109): otras obras piden lo mismo este mes. --}}
@php $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.'); @endphp
<div style="display: flex; flex-direction: column; gap: 12px; font-size: 14px">
    @foreach ($grupos as $g)
        <div>
            <div>Otros {{ count($g['partes']) - 1 }} {{ count($g['partes']) - 1 === 1 ? 'requerimiento aprobado pide' : 'requerimientos aprobados piden' }} <strong>{{ $g['producto'] }}</strong> este mes:</div>
            <div style="display: flex; flex-direction: column; gap: 2px; margin: 6px 0 4px">
                @foreach ($g['partes'] as $p)
                    <div style="display: flex; gap: 12px; {{ $p['propia'] ? 'font-weight: 600' : '' }}">
                        <a href="{{ \App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages\VerRequerimiento::getUrl(['record' => $p['requerimiento_id']]) }}" style="font-family: ui-monospace, monospace; min-width: 8.5rem" wire:navigate>{{ $p['requerimiento'] }}</a>
                        <span style="flex: 1">{{ $p['proyecto'] }}</span>
                        <span style="font-variant-numeric: tabular-nums">{{ $n($p['cantidad']) }} {{ $g['unidad'] }}</span>
                    </div>
                @endforeach
            </div>
            <div style="color: var(--gray-500)">Una sola orden de <strong style="color: inherit">{{ $n($g['total']) }} {{ $g['unidad'] }}</strong>: precio por volumen. Cada parte sigue cargada a su proyecto y partida.</div>
        </div>
    @endforeach
    @if (\App\Modules\Erp\Compras\Filament\Compras::puede(\App\Modules\Erp\Compras\Services\ComprasService::PERMISO_COMPRAR))
        <div><x-filament::button size="sm" icon="heroicon-o-squares-plus" wire:click="mountAction('juntar')">Juntar en un cuadro</x-filament::button></div>
    @endif
</div>
