{{-- Observación 25.9 (lienzo `cobranzas/FichaCliente.dc.html`): la ficha del cliente en Cobranzas. --}}
@php
    $c = $this->datos();
    $S = \App\Modules\Erp\Finanzas\Services\CarteraClientesService::class;
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $fases = \App\Modules\Erp\Finanzas\Services\CobranzaService::FASES;
    $tipoTono = ['publico' => 'azul', 'privado' => '', 'consorcio' => 'consorcio'];
    $puntos = ['verde' => '#16A34A', 'ambar' => 'var(--tq-ambar-barra, #D69A1E)', 'coral' => '#C2362B', 'gris' => '#9CA3AF', 'turquesa' => '#0891B2', 'azul' => '#1E3A8A'];
    $puede = \App\Modules\Erp\Finanzas\Filament\Pages\Base::puede(\App\Modules\Erp\Finanzas\Services\FinanzasService::PERMISO_FACTURAR);
    $cob = app(\App\Modules\Erp\Finanzas\Services\CobranzaService::class);
    $tipos = $cob->tiposDeGestion(soloActivos: true);
    $motivos = $cob->motivosDeNoPago();
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-fc { --cb-hecho: #67C5DA; --cb-ejec: #0E7490; --cb-falta: #E5E7EB; display: flex !important; flex-direction: column; align-items: stretch; gap: 16px; }
        .dark .tq-fc { --cb-hecho: #2E7F93; --cb-ejec: #67E8F9; --cb-falta: rgb(255 255 255 / .12); }
        .tq-fc-chico { font-size: 12px; color: var(--pf-suave); }
        .tq-fc-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 20px; padding: 16px 20px; border-radius: 14px; }
        .tq-fc-cifras b { display: block; font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-fc-dos { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; }
        .tq-fc-titulo { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--pf-suave); }
        .tq-fc-fac { border-radius: 14px; }
        .tq-fc-fac[data-abierta="true"] { border-color: rgb(8 145 178 / .45); }
        .tq-fc-fac > button { all: unset; box-sizing: border-box; display: flex; width: 100%; align-items: center; gap: 14px; padding: 14px 16px; cursor: pointer; flex-wrap: wrap; border-radius: 14px; }
        .tq-fc-fac > button:focus-visible { outline: 2px solid var(--pf-acento); }
        .tq-fc-punto { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-inline-end: 6px; flex: none; }
        .tq-fc-cuerpo { border-top: 1px solid var(--pf-borde); padding: 14px 16px 16px; display: flex; flex-wrap: wrap; gap: 24px; }
        .tq-fc-fases { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px; }
        .tq-fc-fases .b { height: 6px; border-radius: 99px; background: var(--cb-falta); }
        .tq-fc-fases [data-f="hecho"] .b { background: var(--cb-hecho); }
        .tq-fc-fases [data-f="ejec"] .b { background: var(--cb-ejec); animation: tq-cb-latido 1.4s ease-in-out infinite; }
        .tq-fc-fases [data-f="ejec"] .n { color: #0E7490; font-weight: 600; }
        .dark .tq-fc-fases [data-f="ejec"] .n { color: #67E8F9; }
        .tq-fc-fases .n { font-size: 11px; margin-top: 5px; line-height: 1.25; }
        @keyframes tq-cb-latido { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
        @media (prefers-reduced-motion: reduce) { .tq-fc-fases [data-f="ejec"] .b { animation: none; } }
        .tq-fc-req { font-size: 12px; padding: 3px 9px; border-radius: 99px; background: var(--pf-verde-fondo); color: var(--pf-verde); }
        .tq-fc-req[data-falta] { background: var(--pf-coral-fondo); color: var(--pf-coral); }
        .tq-fc-esc { display: flex; justify-content: space-between; gap: 10px; padding: 5px 0; font-size: 13px; }
        .tq-fc-esc span:last-child { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-fc-esc[data-t="menos"] { color: var(--pf-coral); }
        .tq-fc-esc[data-t="llega"] { border-top: 1px solid var(--pf-borde); font-weight: 700; color: #0E7490; }
        .dark .tq-fc-esc[data-t="llega"] { color: #67E8F9; }
        .tq-fc-btn2 { display: inline-flex; align-items: center; font-size: 13px; font-weight: 600; color: #0E7490; border: 1px solid rgb(8 145 178 / .45); border-radius: 9px; padding: 0 12px; min-height: 36px; }
        .tq-fc-btn2:hover { background: color-mix(in oklab, #0891B2 9%, transparent); }
        .dark .tq-fc-btn2 { color: #67E8F9; }
        .tq-fc-chip { all: unset; box-sizing: border-box; font-size: 13px; border-radius: 99px; padding: 0 12px; min-height: 34px; display: inline-flex; align-items: center; cursor: pointer; border: 1px solid var(--pf-borde); }
        .tq-fc-chip.chico { font-size: 12px; padding: 0 10px; min-height: 30px; }
        .tq-fc-chip[aria-pressed="true"] { border-color: #0891B2; background: color-mix(in oklab, #0891B2 12%, transparent); color: #0E7490; font-weight: 600; }
        .dark .tq-fc-chip[aria-pressed="true"] { color: #67E8F9; }
        .tq-fc-chip.otra { border: 1px dashed #0891B2; color: #0E7490; font-weight: 600; }
        .tq-fc-chip:focus-visible { outline: 2px solid #0891B2; outline-offset: 1px; }
        .tq-fc-campo { display: block; width: 100%; box-sizing: border-box; margin-top: 4px; font: inherit; font-size: 13px; border: 1px solid var(--pf-borde); border-radius: 9px; padding: 8px 10px; background: transparent; color: inherit; }
        .tq-fc-guardar { font-weight: 600; background: #01006F; color: #fff; border-radius: 9px; padding: 0 16px; min-height: 40px; }
        .dark .tq-fc-guardar { background: var(--primary-500); }
        .tq-fc-linea { display: flex; gap: 12px; padding-bottom: 14px; }
        .tq-fc-linea .eje { display: flex; flex-direction: column; align-items: center; }
        .tq-fc-linea .eje i { width: 10px; height: 10px; border-radius: 50%; margin-top: 4px; }
        .tq-fc-linea .eje u { flex: 1; width: 2px; background: var(--pf-fondo); margin-top: 4px; }
        .tq-pf-pastilla[data-tono="consorcio"] { background: #FDF3E1; color: #8A4B0F; }
        .dark .tq-pf-pastilla[data-tono="consorcio"] { background: rgb(138 75 15 / .3); color: #FCD9A8; }
    </style>

    <div class="tq-pf tq-fc">
        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap">
            <div class="tq-fc-chico"><a href="{{ \App\Modules\Erp\Finanzas\Filament\Pages\Cobranzas::getUrl() }}" data-tq-volver="{{ parse_url(\App\Modules\Erp\Finanzas\Filament\Pages\Cobranzas::getUrl(), PHP_URL_PATH) }}" wire:navigate style="color: var(--pf-acento-texto)">Cobranzas</a> › <span style="color: inherit">{{ $c['nombre'] }}</span></div>
        </div>

        <div style="display: flex; align-items: flex-start; gap: 16px; flex-wrap: wrap">
            <div style="flex: 1 1 420px; min-width: 0">
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap"><h1 style="margin: 0; font-size: 22px; font-weight: 700">{{ $c['nombre'] }}</h1><span class="tq-pf-pastilla" data-tono="{{ $tipoTono[$c['tipo']] }}">{{ $S::TIPOS[$c['tipo']] }}</span></div>
                <div class="tq-fc-chico" style="font-size: 13px; margin-top: 4px">{{ implode(' · ', array_filter(['RUC '.$c['ruc'], $c['agente'] ? 'Agente de retención' : null, $c['tipo'] === 'consorcio' ? $c['sub'] : null, $c['contacto'] ? 'Contacto: '.$c['contacto'] : null])) }}</div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap">
                <x-filament::button color="gray" outlined icon="heroicon-o-paper-airplane" tag="a" :href="route('finanzas.estado-cuenta', ['ruc' => $c['ruc'] ?? '0'])" target="_blank">Enviar estado de cuenta</x-filament::button>
                @if ($this->cobroAction->isVisible()){{ $this->cobroAction }}@endif
            </div>
        </div>

        <section class="tq-pf-caja tq-fc-cifras" aria-label="Cifras del cliente">
            <div><span class="tq-fc-chico">Nos debe</span><b>{{ $soles($c['debe']) }}</b><span class="tq-fc-chico">{{ $c['n'] }} {{ $c['n'] === 1 ? 'factura' : 'facturas' }}</span></div>
            <div><span class="tq-fc-chico">Llegará a la cuenta</span><b style="color: #0E7490">{{ $soles($c['llega']) }}</b><span class="tq-fc-chico">ya sin detracción, retención ni penalidad</span></div>
            <div><span class="tq-fc-chico">Cobrado este año</span><b>{{ $soles($c['cobradoAnio']) }}</b><span class="tq-fc-chico">en {{ $c['cobradasAnio'] }} {{ $c['cobradasAnio'] === 1 ? 'factura' : 'facturas' }}</span></div>
            <div><span class="tq-fc-chico">Paga, en promedio, en</span><b>{{ $c['promedio'] === null ? '—' : $c['promedio'].' días' }}</b><span class="tq-fc-chico">desde la emisión</span></div>
        </section>

        <div class="tq-fc-dos">
            <main style="flex: 999 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 12px">
                <div class="tq-fc-titulo">Facturas por cobrar</div>
                @foreach ($c['facturas'] as $f)
                    @php $ab = $this->abierta === $f['id']; @endphp
                    <div class="tq-pf-caja tq-fc-fac" data-abierta="{{ $ab ? 'true' : 'false' }}" wire:key="fac-{{ $f['id'] }}">
                        <button type="button" wire:click="abrir({{ $f['id'] }})" aria-expanded="{{ $ab ? 'true' : 'false' }}">
                            <div style="flex: 1 1 220px; min-width: 0"><div style="font-weight: 650">{{ $f['serie'] }}</div><div class="tq-fc-chico">{{ $f['detalle'] }}</div></div>
                            <div style="flex: 0 1 280px; font-size: 13px"><span class="tq-fc-punto" style="background: {{ $puntos[$f['tono']] }}"></span>{{ $f['paso'] }}</div>
                            <div style="flex: 0 0 auto; text-align: end"><div style="font-weight: 700; font-variant-numeric: tabular-nums">{{ $f['moneda'] === 'PEN' ? $soles($f['saldo']) : 'US$ '.number_format((float) $f['saldo'], 2) }}</div><div class="tq-fc-chico" @if ($f['vencida']) style="color: var(--pf-coral)" @endif>{{ $f['edad'] }} días{{ $f['vencida'] ? ' · vencida' : '' }}</div></div>
                        </button>
                        @if ($ab)
                            <div class="tq-fc-cuerpo">
                                <div style="flex: 1 1 320px; min-width: 0">
                                    @if ($f['publico'])
                                        <div class="tq-fc-chico" style="font-weight: 600; margin-bottom: 10px">Dónde está el pago en la entidad</div>
                                        <div class="tq-fc-fases">
                                            @foreach (array_keys($fases) as $i => $clave)
                                                <div data-f="{{ $i <= $f['hecho'] ? 'hecho' : ($i === $f['hecho'] + 1 ? 'ejec' : 'falta') }}"><div class="b"></div><div class="n">{{ $fases[$clave] }}</div>
                                                    <div class="tq-fc-chico" style="font-size: 11px">{{ $i === $f['hecho'] + 1 ? 'en curso' : (isset($f['fechas'][$clave]) ? $f['fechas'][$clave]->locale('es')->translatedFormat('j M') : '—') }}</div></div>
                                            @endforeach
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 10px; margin-top: 14px; flex-wrap: wrap">
                                            <span style="font-size: 13px">Expediente SIAF <b style="font-weight: 600">{{ $f['expediente'] ?? 'sin anotar' }}</b> · año {{ $f['mef']['anio'] }}@if ($f['mef']['unidad']) · unidad ejecutora {{ $f['mef']['unidad'] }}@endif</span>
                                            <a class="tq-fc-btn2" href="{{ \App\Modules\Erp\Finanzas\Services\CobranzaService::URL_CONSULTA_MEF }}" target="_blank" rel="noopener">Consultar en el MEF</a>
                                        </div>
                                    @else
                                        <div style="font-size: 13px">Crédito a {{ $f['credito'] }} días · {{ $f['vencida'] ? 'venció' : 'vence' }} el {{ $f['vence']->locale('es')->translatedFormat('j \d\e F') }}</div>
                                    @endif
                                    @if ($f['requisitos'] !== [])
                                        <div class="tq-fc-chico" style="font-weight: 600; margin: 16px 0 6px">Requisitos entregados</div>
                                        <div style="display: flex; flex-wrap: wrap; gap: 6px">
                                            @foreach ($f['requisitos'] as $r)<span class="tq-fc-req" @if ($r['estado'] === 'falta') data-falta @endif title="{{ $r['nota'] }}">{{ $r['estado'] === 'falta' ? 'Falta: ' : '✓ ' }}{{ $r['nombre'] }}</span>@endforeach
                                        </div>
                                    @endif
                                    <a href="{{ \App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura::getUrl(['comprobante' => $f['id']]) }}" wire:navigate style="display: inline-block; margin-top: 14px; font-size: 13px; color: var(--pf-acento-texto)">Abrir la factura: marcar fase, requisitos, notas y factoring →</a>
                                </div>
                                <div style="flex: 1 1 260px; min-width: 0">
                                    <div class="tq-fc-chico" style="font-weight: 600; margin-bottom: 8px">De lo facturado a lo que llega</div>
                                    @foreach ($f['escalera'] as [$concepto, $monto, $t])<div class="tq-fc-esc" data-t="{{ $t }}"><span>{{ $concepto }}</span><span>{{ $monto }}</span></div>@endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </main>

            <aside style="flex: 1 1 340px; max-width: 440px; display: flex; flex-direction: column; gap: 12px">
                @if ($puede)
                    <section id="gestion" class="tq-pf-caja" style="padding: 14px 16px; scroll-margin-top: 7rem" x-data="{ otro: null }">
                        <div style="font-weight: 650; margin-bottom: 10px">Registrar gestión</div>
                        @if (count($c['facturas']) > 1)
                            <label class="tq-fc-chico" style="display: block; margin-bottom: 10px">Factura
                                <select wire:model="gFactura" class="tq-fc-campo">@foreach ($c['facturas'] as $f)<option value="{{ $f['id'] }}">{{ $f['serie'] }} · {{ $f['paso'] }}</option>@endforeach</select></label>
                        @endif
                        <div role="group" aria-label="Tipo de gestión" style="display: flex; flex-wrap: wrap; gap: 6px">
                            @foreach ($tipos as $codigo => $nombre)
                                <button type="button" class="tq-fc-chip" aria-pressed="{{ $this->gTipo === $codigo ? 'true' : 'false' }}" wire:click="$set('gTipo', '{{ $codigo }}')">{{ $nombre }}</button>
                            @endforeach
                            <button type="button" class="tq-fc-chip otra" x-show="otro !== 'tipos'" x-on:click="otro = 'tipos'; $nextTick(() => $refs.nuevo.focus())">+ Otra</button>
                        </div>
                        <div class="tq-fc-chico" style="margin: 12px 0 6px">Por qué no ha pagado</div>
                        <div role="group" aria-label="Motivo" style="display: flex; flex-wrap: wrap; gap: 6px">
                            @foreach ($motivos as $id => $nombre)
                                <button type="button" class="tq-fc-chip chico" aria-pressed="{{ $this->gMotivo === $id ? 'true' : 'false' }}" wire:click="$set('gMotivo', {{ $this->gMotivo === $id ? 'null' : $id }})">{{ $nombre }}</button>
                            @endforeach
                            <button type="button" class="tq-fc-chip chico otra" x-show="otro !== 'motivos'" x-on:click="otro = 'motivos'; $nextTick(() => $refs.nuevo.focus())">+ Otro motivo</button>
                        </div>
                        <div x-show="otro" x-cloak style="display: flex; gap: 6px; margin-top: 10px; align-items: center">
                            <input x-ref="nuevo" type="text" wire:model="nuevo" maxlength="60" class="tq-fc-campo" style="margin: 0" x-bind:placeholder="otro === 'tipos' ? 'Nuevo tipo de gestión (p. ej. WhatsApp)' : 'Nuevo motivo (p. ej. Falta la orden de servicio)'"
                                x-bind:aria-label="otro === 'tipos' ? 'Nuevo tipo de gestión' : 'Nuevo motivo'" x-on:keydown.enter.prevent="$wire.agregar(otro).then(() => otro = null)" x-on:keydown.escape="otro = null">
                            <x-filament::button size="sm" x-on:click="$wire.agregar(otro).then(() => otro = null)">Agregar</x-filament::button>
                            <x-filament::link tag="button" size="sm" color="gray" x-on:click="otro = null">Cancelar</x-filament::link>
                        </div>
                        <label class="tq-fc-chico" style="display: block; margin-top: 12px">Qué pasó
                            <textarea rows="2" wire:model="gNota" class="tq-fc-campo" style="resize: vertical" placeholder="Ej.: Logística dice que el devengado sale el jueves"></textarea></label>
                        <div style="display: flex; gap: 10px; margin-top: 10px; align-items: flex-end; flex-wrap: wrap">
                            <label class="tq-fc-chico" style="flex: 1 1 140px">{{ $this->gTipo === 'compromiso' ? 'Prometió pagar el' : 'Próximo paso el' }}<input type="date" wire:model="gFecha" class="tq-fc-campo" style="min-height: 40px"></label>
                            <button type="button" class="tq-fc-guardar" wire:click="guardarGestion" wire:loading.attr="disabled">Guardar</button>
                        </div>
                        @if ($this->gTipo === 'compromiso')<div class="tq-fc-chico" style="margin-top: 6px">La promesa es por el saldo de la factura elegida.</div>@endif
                    </section>
                @endif

                <section class="tq-pf-caja" style="padding: 14px 16px">
                    <div style="font-weight: 650; margin-bottom: 12px">Gestiones</div>
                    @forelse ($c['linea'] as $g)
                        <div class="tq-fc-linea">
                            <div class="eje"><i style="background: {{ $puntos[$g['tono']] }}"></i><u></u></div>
                            <div style="flex: 1; min-width: 0">
                                <div class="tq-fc-chico"><b style="font-weight: 600; color: var(--tq-texto, inherit)">{{ $g['tipo'] }}</b> · {{ $g['cuando'] }}</div>
                                <div style="font-size: 13px; line-height: 1.4; margin-top: 2px">{{ $g['texto'] }}</div>
                                @if ($g['motivo'])<div style="font-size: 12px; margin-top: 4px; color: var(--tq-ambar, #B45309)">No paga por: {{ $g['motivo'] }}</div>@endif
                                @if ($g['prox'])<div style="font-size: 12px; margin-top: 4px; font-weight: 500; color: #0E7490">Próximo paso: {{ $g['prox'] }}</div>@endif
                            </div>
                        </div>
                    @empty
                        <div class="tq-fc-chico">Todavía no hay gestiones con este cliente.</div>
                    @endforelse
                </section>
            </aside>
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
