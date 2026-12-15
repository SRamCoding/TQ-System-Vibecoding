{{--
    Observación 20.4: la portada de los documentos con versiones (Cotizaciones y Presupuestos), con el patrón de la
    portada de Proyectos y el acento de la franja del módulo (`--primary-*`, observación 18.9). A la izquierda las
    casillas con su cantidad (en gris las de cero), varias a la vez; arriba, en una línea, el buscador, «Agrupar» y
    «Ordenar», y debajo la línea gris con cuántos hay; tarjetas en dos columnas, sin borde (estilo de los tableros,
    MV-171), una por documento con su versión vigente. Tocar una tarjeta abre el panel de la derecha con sus versiones
    como línea de tiempo; la ✕ o Esc lo cierran. La página pone las propiedades (`wire:model`) y los métodos `abrir`,
    `cerrar` y `quitarFiltros`; si hay «Nueva versión», su acción se llama `nuevaVersion`.

    Recibe `$portada`: solo (propiedad, etiqueta, cantidad), grupos (propiedad, titulo, opciones [valor => etiqueta,
    cantidad, punto?], limite?), buscador, agrupaciones, ordenes, resumen, secciones (titulo?, tarjetas), conFiltros,
    vacio, abierta y panel (o nulo).
--}}
@php
    $abierta = $portada['abierta'];
    $panel = $portada['panel'];
@endphp
<div class="tq-pv">
    <style>
        .tq-pv { --pv-sup: var(--tq-superficie-elevada, #fff); --pv-suave: var(--tq-texto-suave, var(--gray-500)); --pv-acento: var(--primary-600);
            --pv-sombra: 0 1px 2px rgb(40 30 10 / .04), 0 6px 18px rgb(40 30 10 / .05); --pv-verde: #2F7D4F; --pv-coral: #C2532F;
            display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.5rem; align-items: start; }
        .dark .tq-pv { --pv-sup: var(--tq-superficie-elevada, #3A3731); --pv-acento: var(--primary-400); --pv-sombra: 0 1px 2px rgb(0 0 0 / .25), 0 8px 22px rgb(0 0 0 / .22); --pv-verde: #8FD3A5; --pv-coral: #F87171; }
        @media (max-width: 1023px) { .tq-pv { grid-template-columns: minmax(0, 1fr); } }
        .tq-pv-filtros { position: sticky; top: 5rem; display: flex; flex-direction: column; gap: 1.1rem; max-height: calc(100vh - 6rem); overflow-y: auto; padding-inline-end: 0.35rem; scrollbar-width: thin; }
        @media (max-width: 1023px) { .tq-pv-filtros { position: static; max-height: none; } }
        .tq-pv-grupo h3 { display: flex; gap: 0.35rem; margin-bottom: 0.35rem; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--gray-500); }
        .tq-pv-grupo h3 .tq-activos { text-transform: none; letter-spacing: 0; color: var(--pv-acento); }
        .tq-pv-op { display: flex; align-items: center; gap: 0.5rem; padding: 0.2rem 0; font-size: 0.875rem; cursor: pointer; }
        .tq-pv-op.tq-cero { color: var(--gray-400); }
        .tq-pv-op .tq-n { margin-inline-start: auto; font-size: 0.75rem; font-variant-numeric: tabular-nums; color: var(--gray-500); }
        .tq-pv-op.tq-cero .tq-n { color: var(--gray-400); }
        .tq-pv-solo { font-weight: 600; }
        .tq-pv-punto { width: 0.5rem; height: 0.5rem; flex: none; border-radius: 9999px; }
        .tq-pv-punto[data-punto="ambar"] { background: var(--tq-ambar, #B7791F); }
        .tq-pv-punto[data-punto="coral"] { background: var(--pv-coral); }
        .tq-pv-mas { margin-top: 0.15rem; font-size: 0.8125rem; font-weight: 500; color: var(--pv-acento); }
        .tq-pv-barra { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; }
        .tq-pv-barra .tq-pv-buscar { flex: 1 1 16rem; }
        .tq-pv-control { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.8125rem; color: var(--gray-500); }
        .tq-pv-resumen { margin: 0.6rem 0 1rem; font-size: 0.8125rem; color: var(--pv-suave); }
        .tq-pv-seccion + .tq-pv-seccion { margin-top: 1.4rem; }
        .tq-pv-seccion h2 { display: flex; gap: 0.5rem; align-items: baseline; margin: 0 0 0.6rem; font-size: 0.875rem; font-weight: 600; }
        .tq-pv-seccion h2 small { font-size: 0.75rem; font-weight: 500; color: var(--pv-suave); }
        .tq-pv-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 767px) { .tq-pv-grid { grid-template-columns: minmax(0, 1fr); } }
        .tq-pv-card { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 0.25rem 1rem; padding: 18px 20px; border: 0; border-radius: 16px; background: var(--pv-sup); box-shadow: var(--pv-sombra); text-align: start; font: inherit; color: inherit; cursor: pointer; transition: box-shadow .15s ease, transform .15s ease; }
        .tq-pv-card:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--pv-acento) 45%, transparent), var(--pv-sombra); }
        .tq-pv-card:focus-visible { outline: 2px solid var(--pv-acento); outline-offset: 2px; }
        .tq-pv-card[aria-current="true"] { box-shadow: 0 0 0 2px var(--pv-acento), var(--pv-sombra); }
        @media (prefers-reduced-motion: reduce) { .tq-pv-card { transition: none; } }
        .tq-pv-izq, .tq-pv-der { display: flex; flex-direction: column; min-width: 0; }
        .tq-pv-der { align-items: flex-end; gap: 0.4rem; text-align: end; }
        .tq-pv-cod { font-size: 0.75rem; color: var(--pv-suave); font-variant-numeric: tabular-nums; }
        .tq-pv-nom { margin-top: 0.15rem; font-size: 0.9375rem; font-weight: 600; line-height: 1.3; }
        .tq-pv-cli { font-size: 0.8125rem; color: var(--pv-suave); }
        .tq-pv-monto { margin-top: 0.6rem; font-size: 1.375rem; font-weight: 600; line-height: 1.1; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-pv-chip { display: inline-flex; align-items: center; padding: 0.15rem 0.6rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; white-space: nowrap; }
        .tq-pv-chip[data-tono="acento"] { background: color-mix(in oklab, var(--pv-acento) 13%, transparent); color: var(--pv-acento); }
        .tq-pv-chip[data-tono="verde"] { background: color-mix(in oklab, var(--pv-verde) 14%, transparent); color: var(--pv-verde); }
        .tq-pv-chip[data-tono="coral"] { background: color-mix(in oklab, var(--pv-coral) 13%, transparent); color: var(--pv-coral); }
        .tq-pv-chip[data-tono="ambar"] { background: var(--tq-ambar-fondo, #FDF3E1); color: var(--tq-ambar, #B7791F); }
        .tq-pv-chip[data-tono="gris"] { background: color-mix(in oklab, var(--gray-400) 16%, transparent); color: var(--gray-600); }
        .dark .tq-pv-chip[data-tono="gris"] { color: var(--gray-300); }
        .tq-pv-nota { font-size: 0.75rem; color: var(--pv-suave); white-space: nowrap; }
        .tq-pv-nota[data-tono="ambar"] { color: var(--tq-ambar, #B7791F); font-weight: 600; }
        .tq-pv-nota[data-tono="coral"] { color: var(--pv-coral); font-weight: 600; }
        .tq-pv-nota[data-tono="verde"] { color: var(--pv-verde); font-weight: 600; }

        /* El panel de la derecha, como la ficha de Oportunidades: encima de la vista, que sigue usable. */
        .tq-pv-panel { position: fixed; z-index: 30; top: 4rem; right: 0; bottom: 0; width: min(100%, 28rem); overflow-y: auto; display: flex; flex-direction: column; gap: 1.1rem; padding: 1.25rem 1.4rem calc(1.25rem + env(safe-area-inset-bottom, 0px)); background: var(--pv-sup); box-shadow: -8px 0 28px rgb(0 0 0 / 0.14), -1px 0 0 rgb(9 9 11 / 0.06); animation: tq-pv-entra 200ms ease-out both; }
        .dark .tq-pv-panel { background: var(--gray-900); box-shadow: -8px 0 28px rgb(0 0 0 / 0.5), -1px 0 0 rgb(255 255 255 / 0.1); }
        .tq-pv-panel.tq-saliendo { animation: tq-pv-sale 200ms ease-in both; }
        @keyframes tq-pv-entra { from { opacity: 0; transform: translateX(3rem); } to { opacity: 1; transform: none; } }
        @keyframes tq-pv-sale { from { opacity: 1; transform: none; } to { opacity: 0; transform: translateX(3rem); } }
        @media (prefers-reduced-motion: reduce) { .tq-pv-panel, .tq-pv-panel.tq-saliendo { animation: none; } }
        html.tq-sin-animaciones .tq-pv-panel, html.tq-sin-animaciones .tq-pv-panel.tq-saliendo { animation: none; }
        .tq-pv-p-cabeza { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
        .tq-pv-p-titulo { margin: 0.15rem 0 0.2rem; font-size: 1.125rem; font-weight: 700; line-height: 1.25; outline: none; }
        .tq-pv-p-monto { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.9rem 1rem; border-radius: 12px; background: color-mix(in oklab, var(--gray-400) 9%, transparent); }
        .tq-pv-p-monto b { font-size: 1.5rem; font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-pv-p-sec h3 { margin: 0 0 0.5rem; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--gray-500); }
        .tq-pv-desglose { margin: 0; font-size: 0.8125rem; font-variant-numeric: tabular-nums; }
        .tq-pv-desglose div { display: flex; justify-content: space-between; gap: 0.75rem; padding: 0.3rem 0; }
        .tq-pv-desglose dt { color: var(--pv-suave); }
        .tq-pv-desglose dd { margin: 0; }
        .tq-pv-desglose .tq-total { margin-top: 0.25rem; padding-top: 0.5rem; border-top: 1px solid var(--tq-borde, var(--gray-200)); font-weight: 600; }
        .tq-pv-desglose .tq-total dt { color: inherit; }
        .tq-pv-linea { list-style: none; margin: 0; padding: 0; }
        .tq-pv-linea li { position: relative; padding: 0 0 0.9rem 1.4rem; }
        .tq-pv-linea li::before { content: ''; position: absolute; left: 0.3rem; top: 0.9rem; bottom: -0.2rem; width: 2px; background: color-mix(in oklab, var(--gray-400) 30%, transparent); }
        .tq-pv-linea li:last-child::before { display: none; }
        .tq-pv-linea .tq-punto { position: absolute; left: 0; top: 0.3rem; width: 0.75rem; height: 0.75rem; border-radius: 9999px; border: 2px solid var(--gray-400); background: var(--pv-sup); }
        .tq-pv-linea li[data-vigente] .tq-punto { border-color: var(--pv-acento); background: var(--pv-acento); }
        .tq-pv-linea .tq-fila { display: flex; justify-content: space-between; gap: 0.75rem; font-size: 0.875rem; }
        .tq-pv-linea a { font-weight: 600; }
        .tq-pv-linea a:hover { color: var(--pv-acento); text-decoration: underline; }
        .tq-pv-linea .tq-vig { margin-inline-start: 0.4rem; font-size: 0.6875rem; font-weight: 600; color: var(--pv-acento); }
        .tq-pv-linea .tq-det { display: flex; justify-content: space-between; gap: 0.75rem; font-size: 0.75rem; color: var(--pv-suave); font-variant-numeric: tabular-nums; }
        .tq-pv-linea .tq-motivo { font-size: 0.75rem; font-style: italic; color: var(--pv-suave); }
        .tq-pv-vinculo { display: flex; align-items: center; gap: 0.6rem; padding: 0.75rem 0.9rem; border-radius: 12px; font-size: 0.875rem; background: color-mix(in oklab, var(--pv-acento) 8%, transparent); }
        .tq-pv-vinculo .fi-icon { flex: none; color: var(--pv-acento); }
        .tq-pv-vinculo a { font-weight: 600; color: var(--pv-acento); text-decoration: underline; text-underline-offset: 2px; }
        .tq-pv-botones { display: flex; flex-direction: column; gap: 0.5rem; }
        .tq-pv-botones .fi-btn { width: 100%; }
    </style>

    <aside class="tq-pv-filtros" aria-label="Filtros">
        @if ($portada['conFiltros'])
            <div><x-filament::link tag="button" wire:click="quitarFiltros" icon="heroicon-o-x-mark">Quitar filtros</x-filament::link></div>
        @endif
        <label @class(['tq-pv-op', 'tq-pv-solo', 'tq-cero' => $portada['solo']['cantidad'] === 0])>
            <x-filament::input.checkbox wire:model.live="{{ $portada['solo']['propiedad'] }}" />{{ $portada['solo']['etiqueta'] }}<span class="tq-n">{{ $portada['solo']['cantidad'] }}</span>
        </label>
        @foreach ($portada['grupos'] as $grupo)
            @php
                $marcadas = array_map('strval', (array) $this->{$grupo['propiedad']});
                $limite = $grupo['limite'] ?? null;
                $total = count($grupo['opciones']);
            @endphp
            @if ($total > 0)
                <div class="tq-pv-grupo" wire:key="grupo-{{ $grupo['propiedad'] }}" x-data="{ todos: false }">
                    <h3>{{ $grupo['titulo'] }}@if ($marcadas !== [])<span class="tq-activos">· {{ count($marcadas) }}</span>@endif</h3>
                    @foreach ($grupo['opciones'] as $valor => $op)
                        <label @class(['tq-pv-op', 'tq-cero' => $op['cantidad'] === 0])
                            @if ($limite !== null && $loop->index >= $limite && ! in_array((string) $valor, $marcadas, true)) x-show="todos" x-cloak @endif>
                            <x-filament::input.checkbox wire:model.live="{{ $grupo['propiedad'] }}" value="{{ $valor }}" />
                            @if (isset($op['punto']))<span class="tq-pv-punto" data-punto="{{ $op['punto'] }}"></span>@endif{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                        </label>
                    @endforeach
                    @if ($limite !== null && $total > $limite)
                        <button type="button" class="tq-pv-mas" x-on:click="todos = ! todos" x-text="todos ? 'Ver menos' : 'Ver los {{ $total }}'">Ver los {{ $total }}</button>
                    @endif
                </div>
            @endif
        @endforeach
    </aside>

    <section>
        <div class="tq-pv-barra">
            <div class="tq-pv-buscar">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                    <x-filament::input type="search" wire:model.live.debounce.400ms="buscar" :placeholder="$portada['buscador']" :aria-label="$portada['buscador']" />
                </x-filament::input.wrapper>
            </div>
            <label class="tq-pv-control">Agrupar
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="agrupar" aria-label="Agrupar">
                        @foreach ($portada['agrupaciones'] as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label class="tq-pv-control">Ordenar
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="orden" aria-label="Ordenar">
                        @foreach ($portada['ordenes'] as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
        </div>
        <p class="tq-pv-resumen" data-resumen>{{ $portada['resumen'] }}</p>

        @php $hay = array_sum(array_map(fn (array $s): int => count($s['tarjetas']), $portada['secciones'])) > 0; @endphp
        @if (! $hay)
            <x-filament::empty-state :heading="$portada['vacio']" icon="heroicon-o-funnel" />
        @else
            @foreach ($portada['secciones'] as $seccion)
                <div class="tq-pv-seccion" wire:key="seccion-{{ md5((string) $seccion['titulo']) }}">
                    @if ($seccion['titulo'] !== null)
                        <h2>{{ $seccion['titulo'] }}<small>{{ $seccion['total'] ?? count($seccion['tarjetas']) }}</small></h2>
                    @endif
                    <div class="tq-pv-grid">
                        @foreach ($seccion['tarjetas'] as $t)
                            <button type="button" class="tq-pv-card" wire:key="tarjeta-{{ $t['id'] }}" data-tarjeta="{{ $t['id'] }}" wire:click="abrir({{ $t['id'] }})" aria-current="{{ $abierta === $t['id'] ? 'true' : 'false' }}">
                                <span class="tq-pv-izq">
                                    <span class="tq-pv-cod">{{ $t['arriba'] }}</span>
                                    <span class="tq-pv-nom">{{ $t['nombre'] }}</span>
                                    <span class="tq-pv-cli">{{ $t['cliente'] }}</span>
                                    <span class="tq-pv-monto">{{ $t['monto'] }}</span>
                                </span>
                                <span class="tq-pv-der">
                                    <span class="tq-pv-chip" data-tono="{{ $t['chip']['tono'] }}">{{ $t['chip']['texto'] }}</span>
                                    <span class="tq-pv-nota" data-tono="{{ $t['nota']['tono'] }}">{{ $t['nota']['texto'] }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
            {{-- MV-191: el pie único de las listas de tarjetas, si la página las pagina. --}}
            @isset($portada['pie'])
                @include('nucleo::filament.paginacion-tarjetas', ['pie' => $portada['pie']])
            @endisset
        @endif
    </section>

    @if ($panel !== null)
        <aside
            class="tq-pv-panel"
            wire:key="panel-{{ $panel['id'] }}"
            data-panel="{{ $panel['id'] }}"
            aria-labelledby="tq-pv-panel-titulo"
            x-data="{
                saliendo: false,
                cerrar() {
                    if (this.saliendo) return
                    this.saliendo = true
                    const quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('tq-sin-animaciones')
                    setTimeout(() => $wire.cerrar(), quieto ? 0 : 190)
                },
            }"
            x-bind:class="{ 'tq-saliendo': saliendo }"
            x-init="$nextTick(() => $el.querySelector('#tq-pv-panel-titulo')?.focus())"
            data-tq-capa x-on:tq-cerrar="cerrar()"
        >
            <header class="tq-pv-p-cabeza">
                <div>
                    <div class="tq-pv-cod">{{ $panel['arriba'] }}</div>
                    <h2 id="tq-pv-panel-titulo" class="tq-pv-p-titulo" tabindex="-1">{{ $panel['nombre'] }}</h2>
                    <div class="tq-pv-cli">{{ $panel['cliente'] }}</div>
                    <div class="tq-pv-cli">{{ $panel['responsable'] }}</div>
                </div>
                <x-filament::icon-button icon="heroicon-o-x-mark" color="gray" label="Cerrar" x-on:click="cerrar()" />
            </header>

            <div class="tq-pv-p-monto">
                <b>{{ $panel['monto'] }}</b>
                <span class="tq-pv-der">
                    <span class="tq-pv-chip" data-tono="{{ $panel['chip']['tono'] }}">{{ $panel['chip']['texto'] }}</span>
                    <span class="tq-pv-nota" data-tono="{{ $panel['nota']['tono'] }}">{{ $panel['nota']['texto'] }}</span>
                </span>
            </div>

            @if ($panel['desglose'] !== [])
                <div class="tq-pv-p-sec">
                    <h3>Cómo se forma el total</h3>
                    <dl class="tq-pv-desglose">
                        @foreach ($panel['desglose'] as $fila)
                            <div @class(['tq-total' => $fila['total'] ?? false])><dt>{{ $fila['etiqueta'] }}</dt><dd>{{ $fila['monto'] }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            @endif

            <div class="tq-pv-p-sec">
                <h3>Versiones</h3>
                <ol class="tq-pv-linea">
                    @foreach ($panel['versiones'] as $v)
                        <li @if ($v['vigente']) data-vigente @endif>
                            <span class="tq-punto" aria-hidden="true"></span>
                            <div class="tq-fila">
                                <span><a href="{{ $v['url'] }}" wire:navigate>{{ $v['etiqueta'] }}</a>@if ($v['vigente'])<span class="tq-vig">vigente</span>@endif</span>
                                <span style="font-variant-numeric: tabular-nums">{{ $v['monto'] }}</span>
                            </div>
                            <div class="tq-det"><span>{{ $v['fecha'] }}</span></div>
                            @if (filled($v['motivo']))
                                <div class="tq-motivo">«{{ $v['motivo'] }}»</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="tq-pv-vinculo" data-vinculo>
                <x-filament::icon icon="heroicon-o-link" class="h-5 w-5" />
                <span>{{ $panel['vinculo']['texto'] }}@if ($panel['vinculo']['enlace'] !== null) <a href="{{ $panel['vinculo']['enlace']['url'] }}" wire:navigate>{{ $panel['vinculo']['enlace']['texto'] }}</a>@endif</span>
            </div>

            <div class="tq-pv-botones">
                <x-filament::button tag="a" :href="$panel['abrir']['url']" icon="heroicon-o-arrow-top-right-on-square" wire:navigate>{{ $panel['abrir']['texto'] }}</x-filament::button>
                @if ($panel['nuevaVersion'])
                    <x-filament::button color="gray" icon="heroicon-o-document-duplicate" wire:click="mountAction('nuevaVersion')">Nueva versión</x-filament::button>
                @endif
            </div>
        </aside>
    @endif
</div>
