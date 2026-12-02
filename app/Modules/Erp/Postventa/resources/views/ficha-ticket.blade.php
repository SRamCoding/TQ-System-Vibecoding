{{-- Observación 10.4 (lienzo `postventa/Ticket.dc.html`, MV-111): la ficha del ticket. Colores del ambiente. --}}
@php
    $svc = app(\App\Modules\Erp\Postventa\Services\ServicioService::class);
    $t = $this->t();
    $previas = $svc->solucionesAnteriores($t->id);
    $rma = $svc->rmaDe($t->id);
    $visitas = \Illuminate\Support\Facades\DB::table('visitas_tecnicas')->where('ticket_id', $t->id)->orderByDesc('fecha')->get();
    $respaldo = $rma?->respaldo_serie_id ? \Illuminate\Support\Facades\DB::table('series')->where('id', $rma->respaldo_serie_id)->value('serie') : null;
    $nueva = $rma?->serie_nueva_id ? \Illuminate\Support\Facades\DB::table('series')->where('id', $rma->serie_nueva_id)->value('serie') : null;
    $fecha = fn ($f) => $f ? str_replace('.', '', \Carbon\CarbonImmutable::parse($f)->locale('es')->translatedFormat('j M')) : '—';
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $cerrado = in_array($t->estado, ['resuelto', 'cerrado'], true);
    $pasos = ['enviado' => $rma?->enviado, 'en_reparacion' => $rma?->en_reparacion, 'devuelto' => $rma?->devuelto, 'instalado' => $rma?->instalado];
    $siguiente = $rma ? array_key_first(array_filter($pasos, fn ($f) => $f === null)) : null;
@endphp
<x-filament-panels::page>
    <style>
        .tq-ft { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        @media (max-width: 1000px) { .tq-ft { grid-template-columns: 1fr; } }
        .tq-ft-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 16px 18px; font-size: 14px; }
        .dark .tq-ft-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-ft-card h3 { font-weight: 700; font-size: 15px; margin: 0 0 8px; }
        .tq-ft-sub { font-size: 13px; color: var(--gray-500); }
        .tq-ft-pasos { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin: 6px 0 10px; }
        .tq-ft-paso { padding: 6px 10px; border-radius: 10px; font-size: 13px; border: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-ft-paso.hecho { background: color-mix(in oklab, var(--primary-500) 12%, transparent); border-color: transparent; font-weight: 600; }
    </style>
    <div class="tq-ft">
        <section class="tq-ft-card">
            <h3>Fallas parecidas en este modelo ({{ count($previas) }})</h3>
            <div class="tq-ft-sub" style="margin-bottom: 8px">{{ $t->reclamo }}</div>
            @forelse (array_slice($previas, 0, 6) as $p)
                <div style="padding: 6px 0; border-bottom: 1px solid var(--tq-borde, var(--gray-100))"><b style="font-family: ui-monospace, monospace; font-size: 12px">{{ $p['codigo'] }}</b> · {{ \Illuminate\Support\Str::limit($p['reclamo'], 70) }}<br><span style="color: {{ $tono('#17785A') }}">→ {{ $p['solucion'] }}</span></div>
            @empty
                <p class="tq-ft-sub">No hay tickets cerrados de este modelo con su solución.</p>
            @endforelse
            <div style="margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: color-mix(in oklab, #7B61C9 9%, transparent)">
                @if ($t->sugerencia_ia)
                    <b>La IA sugiere:</b> {{ $t->sugerencia_ia }} <span class="tq-ft-sub">· sugerido, lo decides tú</span>
                @else
                    <span class="tq-ft-sub">Sin sugerencia todavía.</span> {{ $this->sugerirAction }}
                @endif
            </div>
            @if ($t->solucion)
                <div style="margin-top: 12px"><b>Solución de este ticket:</b> {{ $t->solucion }}</div>
            @endif
        </section>

        <section class="tq-ft-card">
            <h3>Garantía con el fabricante (RMA)</h3>
            @if (! $rma)
                <p class="tq-ft-sub">{{ $t->serie_id ? 'El equipo no se ha enviado al fabricante. Si hace falta, «Enviar al fabricante (RMA)» arriba.' : 'El ticket no tiene serie: no hay RMA.' }}</p>
            @else
                <div class="tq-ft-sub">{{ $rma->fabricante }}{{ $rma->guia ? ' · guía '.$rma->guia : '' }}</div>
                <div class="tq-ft-pasos">
                    @foreach (\App\Modules\Erp\Postventa\Services\ServicioService::RMA_PASOS as $clave => $nombre)
                        <span @class(['tq-ft-paso', 'hecho' => $pasos[$clave] !== null])>{{ $clave === 'devuelto' && $rma->resultado ? ucfirst($rma->resultado) : $nombre }} · {{ $fecha($pasos[$clave]) }}</span>@if (! $loop->last)<span class="tq-ft-sub">→</span>@endif
                    @endforeach
                </div>
                @if ($nueva)<div style="margin-bottom: 8px">Serie nueva <b>{{ $nueva }}</b>: toma el lugar de {{ $t->serie }} en la instalación.</div>@endif
                @if ($siguiente)<div>{{ ($this->pasoRmaAction)(['paso' => $siguiente])->label('Marcar: '.\App\Modules\Erp\Postventa\Services\ServicioService::RMA_PASOS[$siguiente]) }}</div>@endif
                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--tq-borde, var(--gray-100))">
                    @if ($respaldo)
                        <b>Equipo de respaldo prestado:</b> {{ $respaldo }} <span class="tq-ft-sub">(del stock de respaldo · desde el {{ $fecha($rma->respaldo_prestado) }} · {{ $rma->respaldo_devuelto ? 'devuelto el '.$fecha($rma->respaldo_devuelto) : 'vuelve cuando regrese el original' }})</span>
                        @if (! $rma->respaldo_devuelto){{ $this->devolverRespaldoAction }}@endif
                    @elseif (! $rma->instalado)
                        <span class="tq-ft-sub">Sin equipo de respaldo prestado.</span> {{ $this->respaldoAction }}
                    @endif
                </div>
            @endif
        </section>

        <section class="tq-ft-card">
            <h3>Visitas</h3>
            @forelse ($visitas as $v)
                <div style="padding: 6px 0; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); display: flex; gap: 10px">
                    <span style="width: 4rem; color: var(--gray-500)">{{ $fecha($v->fecha) }}</span>
                    <span style="flex: 1">{{ $v->tecnico }} · {{ $v->estado === 'cerrada' ? rtrim(rtrim((string) $v->horas, '0'), '.').' h' : ($v->estado === 'en_curso' ? 'en curso' : 'programada '.\Carbon\CarbonImmutable::parse($v->programada_at)->setTimezone('America/Lima')->format('H:i')) }}{{ $v->nota ? ' · '.$v->nota : '' }}
                        @if ($v->estado === 'cerrada' && (float) $v->costo > 0)<span class="tq-ft-sub">· costo {{ $soles($v->costo) }} {{ $v->en_garantia ? '(al proyecto, en garantía)' : '(gasto de Operaciones)' }}</span>@endif</span>
                    @if ($v->estado !== 'cerrada')<a href="{{ \App\Modules\Erp\Postventa\Filament\Pages\VisitaCampo::getUrl(['visita' => $v->id]) }}" style="color: var(--primary-600)" wire:navigate>Abrir</a>@endif
                </div>
            @empty
                <p class="tq-ft-sub">Sin visitas.</p>
            @endforelse
        </section>

        <section class="tq-ft-card" x-data="{ copiado: false }">
            <h3>¿Cómo te atendimos?</h3>
            @if (! $cerrado)
                <p class="tq-ft-sub">La encuesta nace al resolver el ticket: nota del 1 al 5 y comentario.</p>
            @elseif ($t->encuesta_nota)
                <div style="font-size: 22px; color: #D9A21B; letter-spacing: 2px">{{ str_repeat('★', $t->encuesta_nota) }}{{ str_repeat('☆', 5 - $t->encuesta_nota) }}</div>
                <div>{{ $t->encuesta_comentario ? '«'.$t->encuesta_comentario.'»' : 'Sin comentario.' }}</div>
                <div class="tq-ft-sub">{{ $t->cerrado_por ? 'cerrado por '.$t->cerrado_por.' · ' : '' }}respondió el {{ $fecha($t->encuesta_at) }}@if ($t->encuesta_nota <= 2) · <span style="color: {{ $tono('#D9534A') }}">avisado a Gerencia</span>@endif</div>
            @else
                <p class="tq-ft-sub">Esperando respuesta. Copia el enlace y mándalo por WhatsApp o correo.</p>
                <x-filament::button size="sm" color="gray" icon="heroicon-o-link" x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from(url('/encuesta/'.$t->encuesta_token)) }}); copiado = true; setTimeout(() => copiado = false, 2000)">
                    <span x-text="copiado ? 'Copiado' : 'Copiar enlace de la encuesta'"></span>
                </x-filament::button>
            @endif
        </section>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
