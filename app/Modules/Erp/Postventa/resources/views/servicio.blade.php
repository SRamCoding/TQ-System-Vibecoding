{{-- Observación 10.4 (lienzo `postventa/Main.dc.html`, MV-111): costo e indicadores de la postventa. Colores del ambiente. --}}
@php
    $svc = app(\App\Modules\Erp\Postventa\Services\ServicioService::class);
    $i = $svc->indicadores();
    $m = $svc->costoPorProyecto();
    $s = $svc->satisfaccion();
    $soles = fn ($v) => 'S/ '.number_format((float) $v, 2);
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $coral = $tono('#D9534A');
    $ambar = 'var(--tq-ambar)'; // observación 18.4: bajo la meta o con problemas sin pérdida, ámbar (MV-169: el ámbar común)
@endphp
<x-filament-panels::page>
    <style>
        .tq-sv-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; }
        .dark .tq-sv-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-sv-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(11.5rem, 1fr)); gap: 12px; }
        .tq-sv-cifra { padding: 12px 16px; text-align: start; font: inherit; color: inherit; cursor: pointer; transition: box-shadow .15s ease; } .tq-sv-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-500) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); } .tq-sv-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; } .tq-sv-cifra .t { font-size: 12px; color: var(--gray-500); } .tq-sv-cifra .v { font-size: 21px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; } .tq-sv-cifra .d { font-size: 12px; color: var(--gray-500); }
        .tq-sv-tabla { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-sv-tabla th { text-align: start; font-size: 12px; color: var(--gray-500); font-weight: 600; padding: 9px 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-sv-tabla td { padding: 9px 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); } .tq-sv-tabla .n { text-align: end; }
        .tq-sv-dos { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; } @media (max-width: 1000px) { .tq-sv-dos { grid-template-columns: 1fr; } }
    </style>
    <div style="display: flex; flex-direction: column; gap: 16px">
        <section class="tq-sv-cifras">
            <button type="button" class="tq-sv-card tq-sv-cifra" wire:click="mountAction('deDondeSale', { clave: 'abiertos' })"><div class="t">Tickets abiertos</div><div class="v">{{ $i['abiertos'] }}</div><div class="d">{{ $i['por_vencer'] }} por vencer el plazo</div></button>
            <button type="button" class="tq-sv-card tq-sv-cifra" wire:click="mountAction('deDondeSale', { clave: 'cumplido' })"><div class="t">Plazo cumplido</div><div class="v" style="color: {{ $i['cumplido'] !== null && $i['cumplido'] < $i['meta'] ? $ambar : $tono('#17785A') }}">{{ $i['cumplido'] === null ? '—' : $i['cumplido'].' %' }}</div><div class="d">meta {{ $i['meta'] }} % · 6 meses</div></button>
            <button type="button" class="tq-sv-card tq-sv-cifra" wire:click="mountAction('deDondeSale', { clave: 'respuesta' })"><div class="t">Respuesta promedio</div><div class="v">{{ $i['respuesta_h'] === null ? '—' : $i['respuesta_h'].' h' }}</div><div class="d">solución: {{ $i['solucion_d'] === null ? '—' : $i['solucion_d'].' días' }}</div></button>
            <button type="button" class="tq-sv-card tq-sv-cifra" wire:click="mountAction('deDondeSale', { clave: 'repetidos' })"><div class="t">Equipos que fallan seguido</div><div class="v" style="color: {{ count($i['repetidos']) > 0 ? $ambar : 'inherit' }}">{{ count($i['repetidos']) }}</div><div class="d">{{ app(\App\Modules\Nucleo\Services\ParametrosService::class)->entero('postventa.fallas_repetidas') }} o más fallas en {{ app(\App\Modules\Nucleo\Services\ParametrosService::class)->entero('postventa.meses_fallas') }} meses</div></button>
            <button type="button" class="tq-sv-card tq-sv-cifra" wire:click="mountAction('deDondeSale', { clave: 'costo' })"><div class="t">Costo de postventa del año</div><div class="v">{{ $soles($i['costo_anio']) }}</div><div class="d">en garantía, no cobrado</div></button>
        </section>

        <section class="tq-sv-card" style="overflow-x: auto">
            <div style="padding: 12px 14px 4px; font-weight: 700">El margen real, con la postventa adentro</div>
            <table class="tq-sv-tabla">
                <thead><tr><th>Proyecto</th><th class="n">Margen al entregar</th><th class="n">Visitas</th><th class="n">Costo en garantía</th><th class="n">Margen con postventa</th></tr></thead>
                <tbody>
                    @forelse ($m as $r)
                        <tr><td><span style="font-family: ui-monospace, monospace; font-size: 12px">{{ $r['codigo'] }}</span> {{ \Illuminate\Support\Str::limit($r['nombre'], 60) }}</td>
                            <td class="n">{{ number_format($r['al_entregar'], 1) }} %</td><td class="n">{{ $r['visitas'] }}</td><td class="n">{{ $soles($r['costo']) }}</td>
                            <td class="n" style="font-weight: 700; color: {{ $r['con_postventa'] < 0 ? $coral : ($r['baja'] ? $ambar : 'inherit') }}">{{ number_format($r['con_postventa'], 1) }} %{{ $r['baja'] ? ' ↓' : '' }}</td></tr>
                    @empty
                        <tr><td colspan="5" style="color: var(--gray-500)">Todavía no hay visitas en garantía cargadas a un proyecto.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div style="padding: 8px 14px 12px; font-size: 12px; color: var(--gray-500)">En ámbar, los que bajaron más de 2 puntos; en coral, los que quedan en pérdida. Lo que se cobra fuera de garantía es ingreso, no costo.</div>
        </section>

        <div class="tq-sv-dos">
            <section class="tq-sv-card" style="padding: 14px 16px">
                <div style="font-weight: 700; margin-bottom: 8px">Equipos que fallan una y otra vez</div>
                @forelse ($i['repetidos'] as $r)
                    <div style="display: flex; gap: 10px; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); font-size: 13px">
                        <span style="flex: 1"><b style="font-family: ui-monospace, monospace">{{ $r['serie'] }}</b> · {{ \Illuminate\Support\Str::limit($r['descripcion'], 34) }} · {{ $r['instalada_en'] ?? $r['razon_social'] }}<br>
                            <span style="color: {{ $ambar }}; font-weight: 600">{{ $r['fallas'] }} fallas</span>@if ($r['accion'])<span style="color: var(--gray-500)"> · decidido: {{ $r['accion'] === 'cambiar' ? 'cambiar el equipo' : 'reclamar al fabricante' }}</span>@endif</span>
                        @unless ($r['accion'])
                            {{ ($this->decidirAction)(['serie' => $r['id'], 'accion' => 'reclamar']) }}
                            {{ ($this->decidirAction)(['serie' => $r['id'], 'accion' => 'cambiar']) }}
                        @endunless
                    </div>
                @empty
                    <p style="font-size: 13px; color: var(--gray-500)">Ningún equipo pasa el límite.</p>
                @endforelse
            </section>
            <section class="tq-sv-card" style="padding: 14px 16px; font-size: 13px">
                <div style="font-weight: 700; margin-bottom: 8px">Satisfacción del trimestre</div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px">
                    <div><div style="color: var(--gray-500)">Promedio</div><div style="font-size: 20px; font-weight: 700">{{ $s['promedio'] ?? '—' }} <span style="font-size: 13px; color: var(--gray-500)">de 5</span></div></div>
                    <div><div style="color: var(--gray-500)">Respondieron</div><div style="font-size: 20px; font-weight: 700">{{ $s['respondieron'] }} <span style="font-size: 13px; color: var(--gray-500)">de {{ $s['enviadas'] }}</span></div></div>
                    <div><div style="color: var(--gray-500)">Mejor técnico</div><div style="font-size: 15px; font-weight: 700">{{ $s['tecnicos'][0]['tecnico'] ?? '—' }} {{ isset($s['tecnicos'][0]) ? '· '.$s['tecnicos'][0]['promedio'] : '' }}</div></div>
                </div>
                @foreach ($s['tecnicos'] as $tc)<div style="display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px solid var(--tq-borde, var(--gray-100))"><span>{{ $tc['tecnico'] }}</span><span>{{ $tc['promedio'] }} · {{ $tc['n'] }} {{ $tc['n'] === 1 ? 'respuesta' : 'respuestas' }}</span></div>@endforeach
                <div style="margin-top: 10px; color: {{ count($s['bajas']) > 0 ? $ambar : 'var(--gray-500)' }}">Clientes con nota baja (≤ 2): {{ count($s['bajas']) }}{{ count($s['bajas']) > 0 ? ' · avisados a Gerencia' : '' }}</div>
                @foreach ($s['bajas'] as $b)<div style="color: var(--gray-500)"><a href="{{ \App\Modules\Erp\Postventa\Filament\Pages\FichaTicket::getUrl(['ticket' => $b['id']]) }}" wire:navigate>{{ $b['codigo'] }}</a> · {{ $b['razon_social'] }} · {{ $b['encuesta_nota'] }}/5 {{ $b['encuesta_comentario'] ? '«'.$b['encuesta_comentario'].'»' : '' }}</div>@endforeach
            </section>
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
