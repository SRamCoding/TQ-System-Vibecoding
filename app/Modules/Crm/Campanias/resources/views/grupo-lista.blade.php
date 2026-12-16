{{--
    Observación 23.3 (MV-202): «Ver los N ›» de un grupo de Volver a vender, en la ventana al medio. Cada cliente con su
    motivo y su monto estimado, marcado para la campaña (se puede desmarcar antes de «Crear campaña con estos»).
    Recibe `$grupo` (un grupo de CampaniasService::grupos).
--}}
@if ($grupo !== null)
    <div style="display: flex; flex-direction: column; font-size: 14px">
        <div style="color: var(--tq-texto-suave, #716B62); font-size: 13px; padding-bottom: 8px">{{ count($grupo['clientes']) }} clientes · podrían ser <b>S/ {{ number_format((float) $grupo['estimado'], 2) }}</b> (estimado de hoy)</div>
        @foreach ($grupo['clientes'] as $cl)
            <label wire:key="gl-{{ $cl['cuenta'] }}" style="display: flex; align-items: center; gap: 12px; padding: 10px 0; border-top: 1px solid var(--tq-borde, #E5E0D6)">
                <x-filament::input.checkbox wire:model.live="incluidos.{{ $cl['cuenta'] }}" />
                <span style="flex: 1; min-width: 0"><b style="font-weight: 600">{{ $cl['cliente'] }}</b><span style="display: block; font-size: 12px; color: var(--tq-texto-suave, #716B62)">{{ $cl['motivo'] }} · {{ $cl['proyecto'] }}</span></span>
                <span style="font-variant-numeric: tabular-nums; font-size: 13px; white-space: nowrap">S/ {{ number_format((float) $cl['estimado'], 2) }}</span>
            </label>
        @endforeach
    </div>
@endif
