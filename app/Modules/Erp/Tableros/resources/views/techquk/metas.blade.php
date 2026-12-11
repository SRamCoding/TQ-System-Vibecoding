{{--
    Observación 16.2.3 (MV-142): «Metas del año». Chips de año; una tarjeta por meta con su avance contra lo esperado a
    la fecha (la rayita marca lo esperado), su nota y, para Gerencia, «Cambiar». Debajo, las metas por tipo de negocio o
    sede. «Historial de cambios» arriba a la derecha.
--}}
@php
    $fmt = fn (array $m, ?string $v) => $v === null ? '—' : match ($m['clave']) { 'margen' => number_format((float) $v, 1).' %', 'cobranza' => number_format((float) $v, 0).' días', default => 'S/ '.((float) $v >= 1e6 ? number_format((float) $v / 1e6, 2).' M' : ((float) $v >= 1000 ? number_format((float) $v / 1000, 0).' k' : number_format((float) $v, 0))) };
    $generales = array_values(array_filter($metas, fn ($m) => $m['general']));
    $otras = array_values(array_filter($metas, fn ($m) => ! $m['general']));
    // Observación 21.4 (MV-181): «faltan N puntos» del margen va en el color de lo que falta (el azul de la franja en
    // Techquk, por `--tq-falta-meta`); «meta alcanzada», en verde.
    $tonoNota = fn (array $m): string => $m['clave'] !== 'margen' ? $m['tono'] : (! $m['medible'] || $m['actual'] === null || $m['meta'] === null ? '' : ((float) $m['actual'] < (float) $m['meta'] ? 'ambar' : 'verde'));
@endphp
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-mt-cab { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
            .tq-mt-btn { display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--g-borde); background: var(--g-sup); color: inherit; border-radius: 10px; padding: 7px 13px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
            .tq-mt-btn.prim { background: var(--g-texto); color: var(--g-sup); border-color: var(--g-texto); }
            .tq-mt-meta { cursor: default; }
            .tq-mt-meta[role="button"] { cursor: pointer; }
            .tq-mt-meta[role="button"]:focus-visible { outline: 2px solid var(--g-acento); outline-offset: 2px; }
            .tq-mt-sug { all: unset; cursor: pointer; display: flex; align-items: baseline; gap: 8px; } .tq-mt-sug:hover span { text-decoration: underline; }
            .tq-mt-meta .grande { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
            .tq-mt-meta .grande b { font-size: 24px; font-weight: 700; font-variant-numeric: tabular-nums; }
            .tq-mt-meta .grande span { color: var(--g-suave); font-size: 13px; }
            .tq-mt-barra { position: relative; }
            .tq-mt-barra i { position: absolute; top: -4px; bottom: -4px; width: 2px; background: var(--g-texto); opacity: .55; border-radius: 2px; }
            .tq-mt-pie { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
            .tq-mt-pie small { font-size: 12.5px; color: var(--g-suave); }
            .tq-mt-pie small[data-tono="coral"] { color: var(--g-coral); } .tq-mt-pie small[data-tono="ambar"] { color: var(--g-ambar); } .tq-mt-pie small[data-tono="verde"] { color: var(--g-verde); }
        </style>
        <div class="tq-mt-cab">
            <div class="tq-g-chips" role="group" aria-label="Año">
                @foreach ($anios as $a)<button type="button" class="tq-g-chip" wire:click="$set('anio', {{ $a }})" aria-pressed="{{ $anio === $a ? 'true' : 'false' }}">{{ $a }}</button>@endforeach
            </div>
            <span style="display: inline-flex; gap: 8px">
                <button type="button" class="tq-mt-btn" wire:click="mountAction('historial')">Historial de cambios</button>
                @if ($puede)<button type="button" class="tq-mt-btn prim" wire:click="mountAction('cambiar')">+ Meta por tipo de negocio o sede</button>@endif
            </span>
        </div>

        @if ($generales === [] && $otras === [])
            <div class="tq-g-bloque tq-g-vacio">Todavía no hay metas para {{ $anio }}.@if ($puede && $sugeridas !== []) Cada una viene con su sugerencia: acéptala o cámbiala.@endif</div>
        @endif
        <div class="tq-g-tarjetas tres">
            @foreach ($generales as $m)
                {{-- Observación 19.3 (MV-173): la meta general se presiona y abre «De dónde sale» de su cifra (la misma de «Así va Techquk»). --}}
                <div class="tq-g-tarjeta tq-mt-meta" data-tono="{{ $m['tono'] === 'coral' ? 'coral' : '' }}" wire:key="m-{{ $m['id'] }}" role="button" tabindex="0"
                    wire:click="mountAction('deDondeSale', { clave: 'meta-{{ $m['clave'] }}' })" x-on:keydown.enter="$wire.mountAction('deDondeSale', { clave: 'meta-{{ $m['clave'] }}' })">
                    <span class="tq-g-tarjeta-cab"><span><b>{{ $m['titulo'] }}</b><small>{{ $m['ambito'] }} · meta {{ $fmt($m, $m['meta']) }}</small></span></span>
                    @if ($m['clave'] === 'margen' && $m['medible'])
                        {{-- MV-176: hoy grande con su color, la flecha de tendencia y el proyectado chico y gris; sin barra. --}}
                        <span class="grande">@include('nucleo::filament.gerencia.margen-tendencia', ['hoy' => $m['hoy'] ?? null, 'final' => $m['actual'], 'meta' => $m['meta']])<span>hoy → al cierre</span></span>
                    @else
                    {{-- MV-181: el monto de la meta general, neutro (color del texto) salvo pérdida o meta cumplida. --}}
                    <span class="grande"><b class="tq-g-num" data-tono="{{ $m['tono'] === 'ambar' ? '' : $m['tono'] }}">{{ $fmt($m, $m['actual']) }}</b><span>{{ $m['clave'] === 'cobranza' ? 'promedio real' : ($m['clave'] === 'margen' ? 'al cierre, proyectado' : 'vendido a hoy') }}</span></span>
                    @endif
                    {{-- MV-176: la meta de margen ya no lleva barra (ni la del centro de MV-170). --}}
                    @if ($m['clave'] === 'margen' && $m['medible'])
                    @else
                        <span class="tq-g-barra tq-mt-barra" data-tono="{{ $m['tono'] }}" style="overflow: visible"><span style="width: {{ max(1, $m['barra']) }}%"></span>@if ($m['marca'] !== null && $m['marca'] < 100)<i style="left: {{ $m['marca'] }}%" title="Lo esperado a hoy"></i>@endif</span>
                    @endif
                    <span class="tq-mt-pie"><small data-tono="{{ $tonoNota($m) }}">{{ $m['nota'] }}</small>@if ($puede)<button type="button" class="tq-mt-btn" wire:click.stop="mountAction('cambiar', { id: {{ $m['id'] }} })">Cambiar</button>@endif</span>
                </div>
            @endforeach
            @if ($puede)
                @foreach ($faltan as $f)
                    @php $sug = $sugeridas[$f] ?? null; $fm = ['clave' => $f]; @endphp
                    <div class="tq-g-tarjeta tq-mt-meta" style="border-style: dashed" wire:key="f-{{ $f }}">
                        <span class="tq-g-tarjeta-cab"><span><b>{{ \App\Modules\Erp\Tableros\Services\MetasEmpresa::CLAVES[$f] }}</b><small>Sin meta para {{ $anio }}</small></span></span>
                        @if ($sug !== null)
                            <button type="button" class="grande tq-mt-sug" wire:click="mountAction('deDondeSale', { clave: '{{ $f }}' })" title="De dónde sale"><b>{{ $fmt($fm, $sug) }}</b><span>sugerida · de dónde sale</span></button>
                        @endif
                        <span class="tq-mt-pie"><small>{{ $sug === null ? '' : match ($f) { 'ventas' => 'lo vendido en '.($anio - 1).' y lo que hay en camino', 'margen' => 'el margen real de '.($anio - 1).' y su meta', default => 'el promedio real de cobro' } }}</small>
                            <span style="display: inline-flex; gap: 6px">
                                @if ($sug !== null)<button type="button" class="tq-mt-btn prim" wire:click="aceptar('{{ $f }}')">Aceptar</button>@endif
                                <button type="button" class="tq-mt-btn" wire:click="mountAction('cambiar', { clave: '{{ $f }}', sugerida: @js($sug) })">{{ $sug === null ? 'Fijar' : 'Cambiar' }}</button>
                            </span></span>
                    </div>
                @endforeach
            @endif
        </div>
        @if ($puede && count(array_filter($sugeridas)) > 1)
            <div style="display: flex; justify-content: flex-end"><button type="button" class="tq-mt-btn prim" wire:click="aceptar">Aceptar las {{ count(array_filter($sugeridas)) }} sugeridas</button></div>
        @endif

        @if ($otras !== [])
            <section class="tq-g-bloque">
                <div class="tq-g-bloque-cab"><h2>Por tipo de negocio o sede</h2></div>
                <div class="tq-g-tarjetas tres">
                    @foreach ($otras as $m)
                        <div class="tq-g-tarjeta tq-mt-meta" wire:key="m-{{ $m['id'] }}">
                            <span class="tq-g-tarjeta-cab"><span><b>{{ $m['ambito'] }}</b><small>{{ $m['titulo'] }} · meta {{ $fmt($m, $m['meta']) }}</small></span><span class="tq-g-num" data-tono="{{ $m['tono'] }}">{{ $fmt($m, $m['actual']) }}</span></span>
                            @if ($m['clave'] === 'margen' && $m['medible'])
                                {{-- MV-176: sin barra; el número de arriba lleva su color. --}}
                            @else
                                <span class="tq-g-barra tq-mt-barra" data-tono="{{ $m['tono'] }}" style="overflow: visible"><span style="width: {{ max(1, $m['barra']) }}%"></span>@if ($m['marca'] !== null && $m['marca'] < 100)<i style="left: {{ $m['marca'] }}%"></i>@endif</span>
                            @endif
                            <span class="tq-mt-pie"><small data-tono="{{ $tonoNota($m) }}">{{ $m['nota'] }}</small>@if ($puede)<button type="button" class="tq-mt-btn" wire:click="mountAction('cambiar', { id: {{ $m['id'] }} })">Cambiar</button>@endif</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
        <p class="tq-g-toca">Las metas alimentan las cifras de «Así va Techquk» y los chips «Bajo / Sobre la meta» de «Margen por proyecto». La rayita marca lo esperado a hoy.</p>
    </div>
</x-filament-panels::page>
