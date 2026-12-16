{{-- Observación 10.3 (lienzo `cobranza/Main.dc.html`, MV-110): la ficha de una factura por cobrar. Colores del ambiente. --}}
@php
    $svc = app(\App\Modules\Erp\Finanzas\Services\CobranzaService::class);
    $c = $this->c();
    $publica = $svc->esPublica($c);
    $siaf = $svc->siaf($c);
    $requisitos = $svc->requisitos($c->id);
    $d = $svc->desglose($c);
    $gestiones = $svc->gestiones($c->id);
    $tiposGestion = $svc->tiposDeGestion();
    $notas = \Illuminate\Support\Facades\DB::table('comprobantes')->where('referencia_id', $c->id)->orderBy('emision')->get();
    $cesion = \Illuminate\Support\Facades\DB::table('factorings')->where('comprobante_id', $c->id)->first();
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $fecha = fn ($f) => str_replace('.', '', \Carbon\CarbonImmutable::parse($f)->locale('es')->translatedFormat('j M'));
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $coral = $tono('#D9534A');
    $faltan = count(array_filter($requisitos, fn ($r) => $r['estado'] === 'falta'));
@endphp
<x-filament-panels::page>
    <style>
        .tq-ff { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        @media (max-width: 1000px) { .tq-ff { grid-template-columns: 1fr; } }
        .tq-ff-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 16px 18px; }
        .dark .tq-ff-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-ff-card h3 { font-weight: 700; font-size: 15px; margin: 0 0 4px; display: flex; align-items: center; gap: 8px; }
        .tq-ff-sub { font-size: 13px; color: var(--gray-500); }
        .tq-ff-pasos { display: grid; grid-template-columns: repeat(5, 1fr); gap: 4px; margin: 14px 0 10px; }
        .tq-ff-paso { text-align: center; font-size: 12px; position: relative; }
        .tq-ff-paso .p { width: 26px; height: 26px; border-radius: 999px; margin: 0 auto 6px; display: grid; place-items: center; font-size: 13px; font-weight: 700; border: 2px solid var(--tq-borde, var(--gray-300)); color: var(--gray-400); background: var(--tq-superficie, white); position: relative; z-index: 1; cursor: pointer; }
        .tq-ff-paso.hecho .p { background: var(--primary-600); border-color: var(--primary-600); color: white; }
        .tq-ff-paso::before { content: ''; position: absolute; top: 13px; left: -50%; width: 100%; height: 2px; background: var(--tq-borde, var(--gray-200)); }
        .tq-ff-paso:first-child::before { display: none; }
        .tq-ff-paso.hecho::before { background: var(--primary-600); }
        .tq-ff-fila { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; font-size: 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); }
        .tq-ff-fila:last-child { border-bottom: 0; }
        .tq-ff-fila .m { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-ff-req { display: flex; gap: 10px; align-items: center; padding: 7px 0; font-size: 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); }
        .tq-ff-req .ok { width: 22px; height: 22px; border-radius: 999px; display: grid; place-items: center; font-size: 12px; flex: none; }
        .tq-ff-g { display: flex; gap: 12px; font-size: 13px; padding: 6px 0; }
        .tq-ff-g .f { color: var(--gray-500); width: 3.6rem; flex: none; }
    </style>

    <div class="tq-ff">
        {{-- 1. Dónde está el pago en la entidad (SIAF) --}}
        <section class="tq-ff-card">
            <h3>Dónde está el pago en la entidad</h3>
            @if (! $publica)
                <p class="tq-ff-sub">El cliente no es una entidad pública: no hay SIAF. Se sigue por su vencimiento y las gestiones.</p>
            @else
                <div style="font-weight: 600; font-size: 14px">{{ $siaf['texto'] }}</div>
                <div class="tq-ff-sub">Expediente SIAF {{ $c->expediente_siaf ?? 'sin registrar' }}{{ $siaf['consultado'] ? ' · anotado '.$fecha($siaf['consultado']).' '.$siaf['consultado']->setTimezone('America/Lima')->format('H:i') : '' }}</div>
                <div class="tq-ff-pasos">
                    @foreach (\App\Modules\Erp\Finanzas\Services\CobranzaService::FASES as $clave => $nombre)
                        @php $f = $siaf['fases'][$clave]; @endphp
                        <div @class(['tq-ff-paso', 'hecho' => $f !== null])>
                            <div class="p" wire:click="mountAction('fase', { fase: '{{ $clave }}' })" title="Marcar {{ $nombre }}">{{ $f !== null ? '✓' : $loop->iteration }}</div>
                            <div style="font-weight: 600">{{ $nombre }}</div>
                            <div style="color: var(--gray-500)">{{ $f ? $fecha($f) : '—' }}</div>
                        </div>
                    @endforeach
                </div>
                {{-- MV-112: la consulta oficial del MEF en otra pestaña, con los tres datos que pide para copiarlos. --}}
                @php $q = $svc->datosConsulta($c); @endphp
                <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-bottom: 10px; font-size: 13px">
                    <x-filament::button size="sm" icon="heroicon-o-arrow-top-right-on-square" tag="a" :href="\App\Modules\Erp\Finanzas\Services\CobranzaService::URL_CONSULTA_MEF" target="_blank" rel="noopener">Consultar en el MEF</x-filament::button>
                    @foreach (['Año' => $q['anio'], 'Unidad ejecutora' => $q['unidad'], 'Expediente' => $q['expediente']] as $etiqueta => $valor)
                        @if ($valor)
                            <button type="button" x-data="{ ok: false }" x-on:click="navigator.clipboard.writeText(@js($valor)); ok = true; setTimeout(() => ok = false, 1500)"
                                style="border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 8px; padding: 3px 8px; background: transparent; cursor: pointer" title="Copiar">
                                <span style="color: var(--gray-500)">{{ $etiqueta }}</span> <b style="font-family: ui-monospace, monospace">{{ $valor }}</b> <span x-text="ok ? '✓' : '⧉'"></span>
                            </button>
                        @else
                            <span style="color: {{ $coral }}">falta {{ mb_strtolower($etiqueta) }}</span>
                        @endif
                    @endforeach
                </div>
                <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap">
                    {{ $this->faseAction }}
                    <span class="tq-ff-sub">La consulta del MEF pide un captcha: la resuelves tú, copias los datos y anotas aquí la fase con su fecha. Al marcar «Girado», avisa en Mien.</span>
                </div>
            @endif
        </section>

        {{-- 2. Requisitos para cobrar --}}
        <section class="tq-ff-card">
            <h3>Requisitos para cobrar @if ($faltan > 0)<span style="font-size: 12px; color: {{ $coral }}; font-weight: 600">falta {{ $faltan }}</span>@endif</h3>
            @forelse ($requisitos as $r)
                <div class="tq-ff-req">
                    <span class="ok" style="{{ $r['estado'] === 'entregado' ? 'background: color-mix(in oklab, #1F9D6B 16%, transparent); color: '.$tono('#17785A') : 'background: color-mix(in oklab, #D9534A 14%, transparent); color: '.$coral }}">{{ $r['estado'] === 'entregado' ? '✓' : '!' }}</span>
                    <span style="flex: 1; {{ $r['estado'] === 'falta' ? 'color: '.$coral : '' }}">{{ $r['nombre'] }}
                        <span class="tq-ff-sub" style="display: block">{{ $r['estado'] === 'entregado' ? ($r['nota'] ?? 'entregado'.($r['entregado'] ? ' '.$fecha($r['entregado']) : '')) : 'falta'.($r['nota'] ? ' · '.$r['nota'] : '') }}{{ $r['archivo_ruta'] ? ' · con archivo' : '' }}</span></span>
                    {{ ($this->requisitoAction)(['requisito' => $r['id']]) }}
                </div>
            @empty
                <p class="tq-ff-sub">Sin requisitos registrados.</p>
            @endforelse
            <div style="display: flex; gap: 8px; margin-top: 10px; align-items: center">{{ $this->nuevoRequisitoAction }} {{ $this->plantillaAction }}</div>
        </section>

        {{-- 3. De lo facturado a lo que llega --}}
        <section class="tq-ff-card">
            <h3>De lo facturado a lo que llega</h3>
            <div class="tq-ff-fila"><span>Factura {{ $c->serie_numero }} (con IGV)</span><span class="m">{{ $soles($d['total']) }}</span></div>
            @foreach ($notas as $n)
                <div class="tq-ff-fila"><span>{{ $n->tipo === 'nota_credito' ? 'Nota de crédito' : 'Nota de débito' }} {{ $n->serie_numero }} · {{ \App\Modules\Erp\Finanzas\Services\CobranzaService::MOTIVOS_NOTA[$n->motivo_nota] ?? '' }}</span><span class="m">{{ (float) $n->total < 0 ? '− '.$soles(abs((float) $n->total)) : '+ '.$soles($n->total).' (aparte)' }}</span></div>
            @endforeach
            @if ((float) $d['detraccion'] > 0)<div class="tq-ff-fila"><span>Detracción 4 % → Banco de la Nación</span><span class="m">− {{ $soles($d['detraccion']) }}</span></div>@endif
            @if ((float) $d['retencion'] > 0)<div class="tq-ff-fila"><span>Retención del IGV 3 % (la entidad es agente de retención)</span><span class="m">− {{ $soles($d['retencion']) }}</span></div>@endif
            @if ((float) $d['penalidad'] > 0)<div class="tq-ff-fila"><span>{{ $d['penalidad_detalle'] ?? 'Penalidad' }}</span><span class="m" style="color: {{ $coral }}">− {{ $soles($d['penalidad']) }}</span></div>@endif
            @if ((float) $d['garantia'] > 0)<div class="tq-ff-fila"><span>Retención de garantía 10 % ({{ $c->garantia_estado === 'cobrada' ? 'ya se devolvió' : 'se devuelve al final del contrato' }})</span><span class="m">− {{ $soles($d['garantia']) }}</span></div>@endif
            <div class="tq-ff-fila" style="font-weight: 700; font-size: 15px"><span>Llega a la cuenta corriente</span><span class="m">{{ $soles($d['llega']) }}</span></div>
            @if ($cesion)
                <div class="tq-ff-sub" style="margin-top: 6px">Cedida a {{ $cesion->financiera }} el {{ $fecha($cesion->fecha) }}: adelanto {{ $soles($cesion->adelanto) }}, costo financiero {{ $soles($cesion->costo) }} (cargado al proyecto) · {{ $cesion->estado === 'vigente' ? 'el banco cobra a la entidad' : 'cerrada el '.$fecha($cesion->cerrada) }}.</div>
            @endif
            <div style="margin-top: 10px">{{ $this->descuentosAction }}</div>
            <p class="tq-ff-sub" style="margin-top: 8px">Detracción o retención del IGV, nunca las dos. La garantía retenida queda «por cobrar al final del contrato», con aviso para reclamarla.</p>
        </section>

        {{-- 4. Gestión de cobranza --}}
        <section class="tq-ff-card">
            <h3>Gestión de cobranza</h3>
            @forelse ($gestiones as $g)
                <div class="tq-ff-g">
                    <span class="f">{{ $fecha($g['fecha']) }}</span>
                    <span style="flex: 1">
                        @if ($g['tipo'] === 'compromiso')
                            <b>Compromiso de pago:</b> {{ $soles($g['compromiso_monto']) }} el {{ $fecha($g['compromiso_fecha']) }}
                            <span style="font-size: 12px; font-weight: 600; color: {{ ['pendiente' => \Carbon\CarbonImmutable::parse($g['compromiso_fecha'])->lt(\Carbon\CarbonImmutable::parse(\App\Modules\Nucleo\Tiempo\Calendario::hoy())) ? $coral : $tono('#9A6A0E'), 'cumplido' => $tono('#17785A'), 'incumplido' => $coral][$g['compromiso_estado']] ?? 'inherit' }}">
                                · {{ $g['compromiso_estado'] === 'pendiente' && \Carbon\CarbonImmutable::parse($g['compromiso_fecha'])->lt(\Carbon\CarbonImmutable::parse(\App\Modules\Nucleo\Tiempo\Calendario::hoy())) ? 'venció sin pago' : $g['compromiso_estado'] }}</span>
                            <span class="tq-ff-sub" style="display: block">{{ $g['nota'] }}{{ $g['motivo'] ? ' · No paga por: '.mb_lcfirst($g['motivo']) : '' }}</span>
                        @else
                            <b>{{ $tiposGestion[$g['tipo']] ?? ucfirst($g['tipo']) }}:</b> {{ $g['nota'] }}@if ($g['motivo']) <span class="tq-ff-sub">· No paga por: {{ mb_lcfirst($g['motivo']) }}</span>@endif <span class="tq-ff-sub">· {{ $g['name'] }}</span>
                        @endif
                    </span>
                </div>
            @empty
                <p class="tq-ff-sub">Sin gestiones todavía.</p>
            @endforelse
            <div style="display: flex; gap: 8px; margin-top: 10px">
                {{ $this->gestionAction }}
                <x-filament::button size="sm" color="gray" icon="heroicon-o-calendar" wire:click="mountAction('gestion', { tipo: 'compromiso' })">Compromiso</x-filament::button>
            </div>
            <p class="tq-ff-sub" style="margin-top: 8px">Si llega la fecha del compromiso sin cobro, avisa en Mien. {{ app(\App\Modules\Nucleo\Services\ParametrosService::class)->entero('cobranza.recordatorio_dias') }} días antes del vencimiento, Mien recuerda gestionarla.</p>
        </section>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
