{{-- Observación 10.4 (lienzo `postventa/Campo.dc.html`, MV-111): el día del técnico en el celular. --}}
@php
    $svc = app(\App\Modules\Erp\Postventa\Services\CampoService::class);
    $visitas = $this->tecnico ? $svc->dia($this->tecnico, $this->fecha()) : [];
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $hoy = \Carbon\CarbonImmutable::parse(\App\Modules\Nucleo\Tiempo\Calendario::hoy());
@endphp
<x-filament-panels::page>
    <style>
        .tq-cp { max-width: 30rem; margin: 0 auto; width: 100%; display: flex; flex-direction: column; gap: 12px; }
        .tq-cp-v { display: flex; gap: 12px; padding: 14px; border-radius: 14px; background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); color: inherit; }
        .dark .tq-cp-v { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-cp-h { font-size: 17px; font-weight: 700; font-variant-numeric: tabular-nums; width: 3.4rem; flex: none; }
        .tq-cp-tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 6px; padding: 1px 7px; }
    </style>
    <div class="tq-cp">
        <div style="display: flex; gap: 8px; align-items: center">
            <select wire:model.live="tecnico" style="flex: 1; border-radius: 10px; border: 1px solid var(--tq-borde, var(--gray-300)); padding: 8px; background: transparent">
                @foreach ($svc->tecnicos() as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
            </select>
            <x-filament::icon-button icon="heroicon-o-chevron-left" wire:click="mover(-1)" label="Día anterior" />
            <x-filament::icon-button icon="heroicon-o-chevron-right" wire:click="mover(1)" label="Día siguiente" />
        </div>
        <div style="font-weight: 700; font-size: 16px">{{ ucfirst($this->fecha()->locale('es')->translatedFormat('l j \d\e F')) }} · {{ count($visitas) }} {{ count($visitas) === 1 ? 'visita' : 'visitas' }}</div>
        @forelse ($visitas as $v)
            @php
                $vencida = \Carbon\CarbonImmutable::parse($v['fecha'])->lt($this->fecha());
                $estado = $vencida ? ['vencida', '#D9534A'] : ['programada' => ['programada', '#5F6B7A'], 'en_curso' => ['en curso', '#2C5F92'], 'cerrada' => ['cerrada', '#17785A']][$v['estado']];
            @endphp
            <a class="tq-cp-v" href="{{ \App\Modules\Erp\Postventa\Filament\Pages\VisitaCampo::getUrl(['visita' => $v['id']]) }}" wire:navigate>
                <div class="tq-cp-h">{{ $v['programada_at'] ? \Carbon\CarbonImmutable::parse($v['programada_at'])->setTimezone('America/Lima')->format('H:i') : '—' }}</div>
                <div style="flex: 1; min-width: 0">
                    <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 4px">
                        <span class="tq-cp-tag" style="background: color-mix(in oklab, {{ $estado[1] }} 14%, transparent); color: {{ $tono($estado[1]) }}">{{ $estado[0] }}</span>
                        @if ($v['prioridad'])<span class="tq-cp-tag" style="background: color-mix(in oklab, #D9534A 12%, transparent); color: {{ $tono('#B0423A') }}">{{ $v['prioridad'] }}{{ $v['vence_at'] ? ' · '.max(0, (int) \App\Modules\Nucleo\Tiempo\Calendario::ahora()->diffInHours(\Carbon\CarbonImmutable::parse($v['vence_at']), false)).' h' : '' }}</span>@endif
                        <span class="tq-cp-tag" style="background: var(--gray-100); color: var(--gray-600)">{{ $v['tipo'] }}</span>
                    </div>
                    <div style="font-weight: 600">{{ $v['titulo'] }}</div>
                    <div style="font-size: 13px; color: var(--gray-500)">{{ $v['cliente'] }}{{ $v['lugar'] ? ' · '.$v['lugar'] : '' }}</div>
                </div>
            </a>
        @empty
            <p style="color: var(--gray-500)">Sin visitas este día.</p>
        @endforelse
    </div>
</x-filament-panels::page>
