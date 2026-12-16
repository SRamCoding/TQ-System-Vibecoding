{{--
    Observación 16.2.1 (MV-138): «Así va Techquk». Debajo de la barra del proceso (sus cinco cajas, gancho PAGE_START):
    las cuatro cifras del año, la caja mes a mes como una curva (MV-154), lo que viene y (MV-162) «Margen por proyecto».
    Tocar la cifra del margen baja a esa sección; su «De dónde sale» se abre con el enlace de la tarjeta.
--}}
@php
    $k = fn (float $v, bool $sol = true) => ($v < 0 ? '− ' : '').($sol ? 'S/ ' : '').(abs($v) >= 1e6 ? number_format(abs($v) / 1e6, 2).' M' : (abs($v) >= 1000 ? number_format(abs($v) / 1000, 0).' k' : number_format(abs($v), 0)));
@endphp
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-vt-cuerpo { display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px; align-items: start; }
            @media (max-width: 1100px) { .tq-vt-cuerpo { grid-template-columns: minmax(0, 1fr); } }
            .tq-vt-viene { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 24px; }
            @media (max-width: 900px) { .tq-vt-viene { grid-template-columns: minmax(0, 1fr); } }
            .tq-vt-viene a { display: flex; align-items: center; gap: 12px; padding: 12px 6px; border-top: 1px solid var(--g-borde); color: inherit; text-decoration: none; border-radius: 8px; }
            .tq-vt-viene a:nth-child(-n+2) { border-top: 0; }
            .tq-vt-viene a:hover { background: var(--g-sup2); }
            .tq-vt-viene .ico { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: var(--g-gris); color: var(--g-suave); flex: none; }
            .tq-vt-viene .ico svg { width: 18px; height: 18px; }
            .tq-vt-viene[data-x] {}
            .tq-vt-viene .que { flex: 1; min-width: 0; }
            .tq-vt-viene .que b { display: block; font-weight: 600; }
            .tq-vt-viene .que small { color: var(--g-suave); font-size: 12px; }
            .tq-vt-viene a[data-tono="ambar"] .ico { background: var(--g-ambar-fondo); color: var(--g-ambar); }
            .tq-vt-viene a[data-tono="ambar"] .que small, .tq-vt-viene a[data-tono="ambar"] .tq-g-num { color: var(--g-ambar); }
            .tq-vt-viene .flecha { color: var(--g-tenue); }
        </style>

        {{-- MV-179: el selector de periodo de todo el sistema; el año elegido mueve las cifras y «Margen por proyecto». --}}
        @include('nucleo::filament.periodo', ['anio' => $anioElegido, 'conDatos' => $conDatos])
        <div class="tq-g-bloque-cab" style="margin-bottom: -8px"><span class="tq-g-et">Año {{ $anioElegido }} · los proyectos en ejecución o que empezaron en el año</span></div>
        {{-- Cuatro cifras del año --}}
        <div class="tq-g-cifras">
            @foreach ($cifras as $c)
                {{-- MV-162: el margen baja a «Margen por proyecto»; su «De dónde sale», con el enlace de abajo. --}}
                <button type="button" class="tq-g-cifra" data-tono="{{ $c['tono'] }}"
                    @if ($c['clave'] === 'margen') x-on:click="document.getElementById('margen-por-proyecto')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                    @else wire:click="mountAction('deDondeSale', { clave: '{{ $c['clave'] }}' })" @endif>
                    <span>{{ $c['titulo'] }}</span>
                    @if (isset($c['tendencia']))
                        {{-- MV-176: hoy → al cierre con su flecha, sin barra. --}}
                        @include('nucleo::filament.gerencia.margen-tendencia', $c['tendencia'])
                    @else
                        <b>{{ $c['valor'] }}</b>
                        <span class="tq-g-fina" aria-hidden="true"><span style="width: {{ max(1, $c['barra']) }}%"></span></span>
                    @endif
                    <small @style(['color: var(--tq-falta-meta)' => $c['nota_falta'] ?? false])>{{ $c['nota'] }}@if ($c['clave'] === 'margen') · <span role="link" tabindex="0" style="text-decoration: underline; text-underline-offset: 3px; color: var(--g-suave)" wire:click.stop="mountAction('deDondeSale', { clave: 'margen' })" x-on:keydown.enter.stop.prevent="$wire.mountAction('deDondeSale', { clave: 'margen' })">de dónde sale</span>@endif</small>
                </button>
            @endforeach
        </div>
        <p class="tq-g-toca">Toca una cifra para ver de dónde sale.</p>

        <div class="tq-vt-cuerpo">
            {{-- MV-154: la caja como una curva: real, esperado y proyectado, con el mes actual al centro (reemplaza las columnas de MV-150). --}}
            <section class="tq-g-bloque" aria-label="La caja mes a mes">
                <div class="tq-g-bloque-cab"><h2>La caja mes a mes</h2><span class="n">hoy en el banco {{ $k($curva['banco']) }} · colchón {{ $k($curva['colchon']) }}</span></div>
                @include('finanzas::caja.curva', ['curva' => $curva])
            </section>

            <section class="tq-g-bloque" aria-label="Lo que viene">
                <div class="tq-g-bloque-cab"><h2>Lo que viene</h2></div>
                <div class="tq-vt-viene">
                    @foreach ($viene as $l)
                        @if ($l['nube'])
                            <a href="#" role="button" data-tono="{{ $l['tono'] }}" x-on:click.prevent="$wire.mountAction('deDondeSale', { clave: '{{ $l['nube'] }}' })">
                        @else
                            {{-- MV-147 y MV-148: lleva a lo que nombra, ya filtrado, en otra pestaña. --}}
                            <a href="{{ $l['url'] }}" target="_blank" data-aparte data-tono="{{ $l['tono'] }}">
                        @endif
                            <span class="ico"><x-filament::icon :icon="$l['icono']" /></span>
                            <span class="que"><b>{{ $l['titulo'] }}</b><small>{{ $l['nota'] }}</small></span>
                            <span class="tq-g-num">{{ $l['valor'] }}</span><span class="flecha" aria-hidden="true">›</span>
                        </a>
                    @endforeach
                </div>
            </section>

            {{-- MV-180: «Año contra año», antes de «Margen por proyecto». --}}
            @include('tableros::techquk.anio-contra-anio', ['filas' => $anioContraAnio, 'todos' => $this->todosLosAnios])

            {{-- MV-200 (D4): «Por línea de producto»: margen por línea y mezcla de lo vendido. --}}
            @include('tableros::techquk.por-linea', ['d' => $porLinea, 'anio' => $anioElegido])

            {{-- MV-162: lo que era «¿Cuánto se ganó?». --}}
            @include('finanzas::resultados.seccion', $margen)
        </div>
    </div>
</x-filament-panels::page>
