{{-- Observación 10.4 (lienzo `postventa/Preventivo.dc.html`, MV-111): planes de mantenimiento e informes. Colores del ambiente. --}}
@php
    $planes = app(\App\Modules\Erp\Postventa\Services\CampoService::class)->planes();
    $informes = $this->informes();
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $fecha = fn ($f) => str_replace('.', '', \Carbon\CarbonImmutable::parse($f)->locale('es')->translatedFormat('d M Y'));
@endphp
<x-filament-panels::page>
    <style>
        .tq-mp-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; }
        .dark .tq-mp-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-mp-plan { display: grid; grid-template-columns: minmax(0, 2fr) 1fr 1fr 1fr; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); font-size: 14px; align-items: center; }
        @media (max-width: 760px) { .tq-mp-plan { grid-template-columns: 1fr 1fr; } }
        .tq-mp-plan:last-child { border-bottom: 0; }
        .tq-mp-sub { font-size: 12px; color: var(--gray-500); }
    </style>
    <div style="display: flex; flex-direction: column; gap: 16px">
        <section class="tq-mp-card">
            <div style="padding: 12px 16px 2px; font-weight: 700">Planes de mantenimiento</div>
            @forelse ($planes as $p)
                <div class="tq-mp-plan">
                    <div><b>{{ $p['cliente'] }}</b><div class="tq-mp-sub">{{ $p['codigo'] }} · {{ $p['alcance'] }} · {{ $p['lugar'] }}</div></div>
                    <div>cada {{ $p['frecuencia_meses'] }} {{ $p['frecuencia_meses'] == 1 ? 'mes' : 'meses' }}<div class="tq-mp-sub">{{ $p['tecnico'] }}</div></div>
                    <div style="font-weight: 600; color: {{ $p['vencida'] ? $tono('#D9534A') : 'inherit' }}">{{ $p['vencida'] ? 'vencida hace '.abs($p['dias']).' d' : ($p['dias'] === 0 ? 'hoy' : 'próxima '.str_replace('.', '', \Carbon\CarbonImmutable::parse($p['proxima'])->locale('es')->translatedFormat('d M'))) }}</div>
                    <div>{{ \App\Modules\Erp\Postventa\Services\CampoService::MODALIDADES[$p['modalidad']] }}{{ $p['modalidad'] === 'por_visita' ? ' · S/ '.number_format((float) $p['precio'], 2) : '' }}</div>
                </div>
            @empty
                <p style="padding: 12px 16px; color: var(--gray-500)">Sin planes. «+ Plan» crea uno y programa su primera visita.</p>
            @endforelse
        </section>
        <section class="tq-mp-card">
            <div style="padding: 12px 16px 2px; font-weight: 700">Informes de mantenimiento</div>
            @forelse ($informes as $i)
                <div class="tq-mp-plan">
                    <div><b style="font-family: ui-monospace, monospace">{{ $i['informe'] }}</b> · {{ $i['razon_social'] }}<div class="tq-mp-sub">{{ $i['alcance'] }}</div></div>
                    <div>{{ $fecha($i['fecha']) }}<div class="tq-mp-sub">técnico: {{ $i['tecnico'] }}</div></div>
                    <div class="tq-mp-sub">{{ $i['hallazgos'] ? \Illuminate\Support\Str::limit($i['hallazgos'], 60) : 'sin hallazgos' }}</div>
                    <div><a href="{{ route('postventa.informe', ['visita' => $i['id']]) }}" target="_blank" style="color: var(--primary-600)">Informe PDF ↓</a></div>
                </div>
            @empty
                <p style="padding: 12px 16px; color: var(--gray-500)">Todavía no hay informes: salen al cerrar una visita preventiva.</p>
            @endforelse
        </section>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
