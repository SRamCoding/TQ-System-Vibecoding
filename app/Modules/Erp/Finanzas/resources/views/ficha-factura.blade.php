{{--
    Observación 26.4 (MV-243, lienzo `cobranzas/FichaFactura.dc.html`): la ficha de la factura. Cuatro cifras; a la izquierda
    de dónde sale, lo que dice la factura con su escalera, los requisitos y la gestión (lo de MV-110 se conserva); a la
    derecha su cobranza con la tira de 5 fases (25.9) y el siguiente paso, las notas y el historial.
--}}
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
    $F = app(\App\Modules\Erp\Finanzas\Services\FacturasEmitidasService::class)->ficha($c);
    $k = $F['cifras'];
    $cartera = app(\App\Modules\Erp\Finanzas\Services\CarteraClientesService::class);
    $deCartera = $cartera->deFactura($c->id);
    $nombresFases = array_values(\App\Modules\Erp\Finanzas\Services\CobranzaService::FASES);
    $hecho = $deCartera['hecho'] ?? ($c->estado === 'cobrado' ? 4 : -1);
    $urlCliente = $deCartera ? \App\Modules\Erp\Finanzas\Filament\Pages\FichaCliente::getUrl(['clave' => $deCartera['clave']]) : '/cobranzas';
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
        .tq-ff-cifras { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; padding: 16px 20px; margin-bottom: 16px; }
        @media (max-width: 800px) { .tq-ff-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .tq-ff-cifras small, .tq-ff-cifras em { display: block; font-size: 12px; font-style: normal; color: var(--gray-500); }
        .tq-ff-cifras b { display: block; font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-ff-dos { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; }
        .tq-ff-main { flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 14px; }
        .tq-ff-lado { flex: 1 1 340px; max-width: 460px; display: flex; flex-direction: column; gap: 14px; }
        @media (max-width: 1000px) { .tq-ff-lado { max-width: none; } }
        .tq-ff-esc { display: flex; flex-direction: column; gap: 4px; margin: 10px 0 0 auto; max-width: 380px; }
        .tq-ff-esc div { display: flex; justify-content: space-between; gap: 10px; font-size: 13px; padding: 3px 0; font-variant-numeric: tabular-nums; }
        .tq-ff-esc [data-t="total"], .tq-ff-esc [data-t="llega"] { font-weight: 700; border-top: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-ff-esc [data-t="llega"] { color: #0E7490; } .dark .tq-ff-esc [data-t="llega"] { color: #67E8F9; }
        .tq-ff-esc [data-t="menos"] { color: #B4352B; } .dark .tq-ff-esc [data-t="menos"] { color: #FCA5A5; }
        .tq-ff-tira { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px; }
        .tq-ff-tira .b { height: 6px; border-radius: 99px; background: #E5E7EB; }
        .dark .tq-ff-tira .b { background: rgb(255 255 255 / .12); }
        .tq-ff-tira [data-f="hecho"] .b { background: #67C5DA; }
        .tq-ff-tira [data-f="ejec"] .b { background: #0E7490; animation: tq-ff-latido 1.4s ease-in-out infinite; }
        .tq-ff-tira [data-f="ejec"] .n { color: #0E7490; font-weight: 600; }
        @keyframes tq-ff-latido { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
        @media (prefers-reduced-motion: reduce) { .tq-ff-tira [data-f="ejec"] .b { animation: none; } }
        .tq-ff-tira .n, .tq-ff-tira .d { font-size: 11px; line-height: 1.25; margin-top: 5px; } .tq-ff-tira .d { margin-top: 0; color: var(--gray-500); }
        .tq-ff-paso2 { display: flex; gap: 8px; align-items: flex-start; border-radius: 10px; padding: 9px 11px; margin-top: 12px; font-size: 13px; }
        .tq-ff-paso2[data-tono="verde"] { background: #F2FAF5; --p: #16A34A; } .tq-ff-paso2[data-tono="ambar"] { background: var(--tq-ambar-fondo, #FFF8EB); --p: #D69A1E; }
        .tq-ff-paso2[data-tono="coral"] { background: #FEF5F4; --p: #C2362B; } .tq-ff-paso2[data-tono="gris"] { background: #F5F6FA; --p: #9CA3AF; } .tq-ff-paso2[data-tono="turquesa"] { background: #F0FAFC; --p: #0891B2; }
        .dark .tq-ff-paso2 { background: color-mix(in oklab, var(--p) 16%, transparent) !important; }
        .tq-ff-paso2::before { content: ""; width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex: none; background: var(--p); }
        .tq-ff-h { display: flex; gap: 12px; padding-bottom: 12px; }
        .tq-ff-h .eje { display: flex; flex-direction: column; align-items: center; } .tq-ff-h .eje span:first-child { width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; }
        .tq-ff-h .eje span:last-child { flex: 1; width: 2px; background: var(--tq-borde, #EEF1F6); margin-top: 4px; }
        .tq-ff-btn { font-size: 13px; font-weight: 600; color: #0E7490; border: 1px solid rgb(8 145 178 / .45); border-radius: 9px; padding: 8px 12px; white-space: nowrap; }
        .tq-ff-lado .tq-ff-pasos { display: none; }
        .tq-ff-btn:hover { background: color-mix(in oklab, #0891B2 9%, transparent); }
    </style>

    <section class="tq-ff-card tq-ff-cifras" aria-label="Las cifras de la factura">
        <div><small>Total facturado</small><b>{{ $k['total'] }}</b><em>{{ $k['base'] }}</em></div>
        <div><small>Llegará a la cuenta</small><b style="color: #0E7490">{{ $k['llega'] }}</b><em>{{ $k['llegaTexto'] }}</em></div>
        <div><small>Cobrado</small><b>{{ $k['cobrado'] }}</b><em>{{ $k['cobradoTexto'] }}</em></div>
        <div><small>Vence</small><b style="{{ $k['vencida'] ? 'color: #B4352B' : '' }}">{{ $k['vence'] }}</b><em>{{ $k['venceTexto'] }}</em></div>
    </section>

    <div class="tq-ff-dos">
    <div class="tq-ff-main">
        <section class="tq-ff-card">
            <h3 style="margin-bottom: 10px">De dónde sale</h3>
            <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap">
                <span style="width: 40px; height: 40px; border-radius: 10px; background: #E0F7FB; display: grid; place-items: center; flex: none"><x-filament::icon :icon="$F['origen']['icono']" class="h-5 w-5" style="color: #0E7490" /></span>
                <div style="flex: 1 1 260px; min-width: 0"><div style="font-weight: 600">{{ $F['origen']['titulo'] }}</div>@if ($F['origen']['detalle'])<div class="tq-ff-sub">{{ $F['origen']['detalle'] }}</div>@endif</div>
                @if ($F['origen']['enlace'])<a href="{{ $F['origen']['enlace'] }}" wire:navigate class="tq-ff-btn">{{ $F['origen']['enlaceTexto'] }}</a>@endif
            </div>
        </section>

        <section class="tq-ff-card">
            <h3 style="margin-bottom: 6px">Lo que dice la factura</h3>
            @foreach ($F['lineas'] as [$concepto, $monto])
                <div class="tq-ff-fila" style="font-size: 13px"><span>{{ $concepto }}</span><span class="m" style="font-weight: 500">{{ $monto }}</span></div>
            @endforeach
            <div class="tq-ff-esc">
                @foreach ($F['escalera'] as [$concepto, $monto, $t])<div data-t="{{ $t }}"><span>{{ $concepto }}</span><span>{{ $monto }}</span></div>@endforeach
            </div>
            @if ($cesion)
                <div class="tq-ff-sub" style="margin-top: 8px">Cedida a {{ $cesion->financiera }} el {{ $fecha($cesion->fecha) }}: adelanto {{ $soles($cesion->adelanto) }}, costo financiero {{ $soles($cesion->costo) }} (cargado al proyecto) · {{ $cesion->estado === 'vigente' ? 'el banco cobra a la entidad' : 'cerrada el '.$fecha($cesion->cerrada) }}.</div>
            @endif
            <div style="margin-top: 10px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap">{{ $this->descuentosAction }}<span class="tq-ff-sub">Detracción o retención del IGV, nunca las dos.</span></div>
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

    <aside class="tq-ff-lado">
        <section class="tq-ff-card">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px"><h3 style="margin: 0; flex: 1">Su cobranza</h3>@if ($deCartera)<a href="{{ $urlCliente }}" wire:navigate style="font-size: 13px; font-weight: 600; color: #0E7490">Ver en Cobranzas ›</a>@endif</div>
            @if ($publica)
                <div class="tq-ff-tira" role="img" aria-label="Paso {{ min($hecho + 2, 5) }} de 5">
                    @foreach (\App\Modules\Erp\Finanzas\Services\CobranzaService::FASES as $clave => $nombre)
                        @php $i = $loop->index; $ff = $siaf['fases'][$clave]; $estado = $i <= $hecho ? 'hecho' : ($i === $hecho + 1 && $c->estado === 'por_cobrar' ? 'ejec' : 'falta'); @endphp
                        <div data-f="{{ $estado }}" @if ($this->puedeCobrar()) wire:click="mountAction('fase', { fase: '{{ $clave }}' })" style="cursor: pointer" title="Marcar {{ $nombre }}" @endif>
                            <div class="b"></div><div class="n">{{ $nombre }}</div><div class="d">{{ $estado === 'ejec' ? 'en curso' : ($ff ? $fecha($ff) : '') }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($deCartera)
                <div class="tq-ff-paso2" data-tono="{{ $deCartera['tono'] }}"><span>{{ $deCartera['paso'] }}{{ $c->expediente_siaf ? '. Expediente SIAF '.$c->expediente_siaf.'.' : '' }}</span></div>
            @else
                <div class="tq-ff-paso2" data-tono="{{ $c->estado === 'cobrado' ? 'verde' : 'gris' }}"><span>{{ match (true) { $c->estado === 'cobrado' => 'Cobrada: no queda nada por cobrar.', $c->estado_sunat === 'rechazada' => 'Rechazada por SUNAT: no se cobra hasta corregirla.', $c->estado_sunat === 'anulada' => 'Dada de baja: no se cobra.', $c->tipo === 'nota_credito' => 'Nota de crédito: ya se aplicó a su factura.', default => 'Sin cobranza en curso.' } }}</span></div>
            @endif
            @if ($publica && $c->estado === 'por_cobrar')
                <details style="margin-top: 10px; font-size: 13px">
                    <summary style="cursor: pointer; color: var(--gray-500)">Dónde está el pago en la entidad (SIAF)</summary>
                    <div style="margin-top: 8px">
            @if (false)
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
                    </div>
                </details>
            @endif
        </section>

        <section class="tq-ff-card">
            <h3 style="margin-bottom: 8px">Notas de crédito y débito</h3>
            @forelse ($notas as $n)
                <div class="tq-ff-fila" style="font-size: 13px"><a href="{{ \App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura::getUrl(['comprobante' => $n->id]) }}" wire:navigate style="color: #0E7490">{{ $n->tipo === 'nota_credito' ? 'Crédito' : 'Débito' }} {{ $n->serie_numero }} · {{ \App\Modules\Erp\Finanzas\Services\CobranzaService::MOTIVOS_NOTA[$n->motivo_nota] ?? '' }}</a><span class="m">{{ (float) $n->total < 0 ? '− '.$soles(abs((float) $n->total)) : '+ '.$soles($n->total) }}</span></div>
            @empty
                <p class="tq-ff-sub">Ninguna. Si hay que corregir el monto o anularla, usa «Corregir o vender».</p>
            @endforelse
        </section>

        <section class="tq-ff-card">
            <h3 style="margin-bottom: 12px">Historial</h3>
            @foreach ($F['historial'] as $h)
                <div class="tq-ff-h"><div class="eje"><span style="background: {{ $h['punto'] }}"></span><span></span></div>
                    <div style="flex: 1; min-width: 0"><div class="tq-ff-sub" style="font-size: 12px"><b style="font-weight: 600; color: var(--tq-texto, var(--gray-950))">{{ $h['que'] }}</b> · {{ $h['cuando'] }}</div><div style="font-size: 13px; margin-top: 2px">{{ $h['texto'] }}</div></div>
                </div>
            @endforeach
        </section>
    </aside>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
