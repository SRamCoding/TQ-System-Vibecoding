{{-- Observación 10.1 (lienzo `almacen/Series.dc.html`, MV-108): la historia de cada equipo por su serie. --}}
@php
    $d = $this->datos();
    $estados = ['en_almacen' => 'En almacén', 'danada' => 'Dañada', 'despachada' => 'Despachada', 'instalada' => 'Instalada', 'en_reparacion' => 'En reparación', 'baja' => 'De baja'];
    $eventos = ['comprada' => 'Comprada', 'recibida' => 'Recibida', 'despachada' => 'Despachada', 'instalada' => 'Instalada', 'transferida' => 'Transferida', 'devuelta' => 'Devuelta de obra',
        'devuelta_proveedor' => 'Devuelta al proveedor', 'vendida' => 'Vendida', 'ticket' => 'Ticket de ayuda', 'reemplazada' => 'Reemplazada'];
    $verde = 'color-mix(in oklch, #2F7D4F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F7D4F))';
@endphp
<x-filament-panels::page>
    <style>
        .tq-se-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 14px 16px; }
        .dark .tq-se-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-se-linea { display: grid; grid-template-columns: 6rem 9rem 1fr; gap: 10px; padding: 8px 0; border-top: 1px solid var(--tq-borde, var(--gray-100)); font-size: 13px; }
    </style>
    <div style="display: flex; flex-direction: column; gap: 14px">
        <div><a href="{{ \App\Modules\Erp\Almacen\Filament\Pages\PortadaAlmacen::getUrl() }}" wire:navigate style="font-size: 13px; color: var(--primary-600)">← Volver al almacén</a></div>
        <section class="tq-se-card" style="display: flex; flex-direction: column; gap: 8px">
            <strong style="font-size: 16px">{{ $d['proyectoNombre'] ? 'Series instaladas en '.$d['proyectoNombre'] : 'Buscar una serie' }}</strong>
            <x-filament::input.wrapper prefix-icon="heroicon-o-qr-code" style="max-width: 26rem">
                <x-filament::input type="search" wire:model.live.debounce.400ms="buscar" placeholder="Escribe o escanea la serie…" autofocus />
            </x-filament::input.wrapper>
            <div style="font-size: 12px; color: var(--gray-500)">Desde cualquier lado: Almacén, Postventa (al abrir un ticket) y la ficha del proyecto («qué series se instalaron aquí»).</div>
        </section>

        @if ($d['una'])
            @php $s = $d['una']; $vigente = $s['garantia'] !== null && $s['garantia'] >= \App\Modules\Nucleo\Tiempo\Calendario::hoy(); @endphp
            <section class="tq-se-card">
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap">
                    <span style="font-family: ui-monospace, monospace; font-size: 20px; font-weight: 700">{{ $s['serie'] }}</span>
                    <span style="font-size: 12px; font-weight: 600; border-radius: 999px; padding: 2px 10px; background: color-mix(in oklab, {{ $vigente ? '#2F7D4F' : '#D9534A' }} 14%, transparent); color: {{ $vigente ? $verde : 'var(--danger-600)' }}">
                        {{ $s['garantia'] === null ? 'Sin garantía registrada' : ($vigente ? 'En garantía hasta '.\Carbon\CarbonImmutable::parse($s['garantia'])->locale('es')->translatedFormat('d M Y') : 'Garantía vencida el '.\Carbon\CarbonImmutable::parse($s['garantia'])->format('d/m/Y')) }}
                    </span>
                    <span style="font-size: 12px; color: var(--gray-500)">{{ $estados[$s['estado']] ?? $s['estado'] }}</span>
                </div>
                <div style="font-size: 14px; margin-top: 4px">{{ $s['descripcion'] }}{{ $s['marca'] ? ' · '.$s['marca'].' '.$s['modelo'] : '' }}</div>
                <div style="font-size: 13px; color: var(--gray-500)">
                    @if ($s['proyecto'])Proyecto {{ $s['proyecto'] }} · {{ $s['proyecto_nombre'] }}@endif
                    @if ($s['instalada_en']) · instalada en {{ $s['instalada_en'] }}@endif
                    @if ($s['instalada_por']) · por {{ $s['instalada_por'] }}@endif
                    @if ($s['almacen']) · en {{ $s['almacen'] }}@endif
                </div>
                <div style="margin-top: 12px"><strong style="font-size: 14px">Su historia</strong>
                    @forelse ($d['historia'] as $h)
                        <div class="tq-se-linea"><span style="color: var(--gray-500)">{{ \Carbon\CarbonImmutable::parse($h['fecha'])->format('d/m/Y') }}</span><strong>{{ $eventos[$h['evento']] ?? ucfirst($h['evento']) }}</strong><span>{{ $h['detalle'] }}{{ $h['documento'] ? ' · '.$h['documento'] : '' }}</span></div>
                    @empty
                        <div style="font-size: 13px; color: var(--gray-500)">Sin historia anotada.</div>
                    @endforelse
                </div>
            </section>
        @endif

        @if (! $d['una'] || count($d['lista']) > 1)
            <section class="tq-se-card">
                @forelse ($d['lista'] as $s)
                    <div class="tq-se-linea" style="grid-template-columns: 12rem 1fr 10rem">
                        <button type="button" wire:click="$set('buscar', @js($s['serie']))" style="font-family: ui-monospace, monospace; text-align: start; color: var(--primary-600)">{{ $s['serie'] }}</button>
                        <span>{{ $s['descripcion'] }}{{ $s['proyecto'] ? ' · '.$s['proyecto'] : '' }}{{ $s['almacen'] ? ' · '.$s['almacen'] : '' }}</span>
                        <span style="color: var(--gray-500)">{{ $estados[$s['estado']] ?? $s['estado'] }}</span>
                    </div>
                @empty
                    <div style="font-size: 13px; color: var(--gray-500)">{{ $this->buscar === '' && ! $this->proyecto ? 'Escribe una serie.' : 'Ninguna serie con eso.' }}</div>
                @endforelse
            </section>
        @endif
    </div>
</x-filament-panels::page>
