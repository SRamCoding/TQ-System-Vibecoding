{{--
    Directorio › Listas (plan 1.4j; MV-226, lienzo `listas/Listas.dc.html`): una sola pantalla, sin columna izquierda. El
    buscador al centro y las cajas agrupadas por tema, cada una con su cantidad; el buscador encuentra cualquier lista sin
    acentos ni mayúsculas y esconde los grupos vacíos. Presionar una abre su tabla en un panel que se desliza desde la
    derecha encima de las cajas (sin recargar; la X o Esc lo cierran), salvo las de tarjetas con ícono (líneas de solución,
    categorías de herramienta), que abren su pantalla. Con Ctrl o el botón del medio, otra pestaña. Recibe `$grupos` y
    `$abierto` de `Catalogos`.
--}}
@php
    $normalizar = fn (string $texto): string => \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($texto));
@endphp
<div class="tq-catalogos tq-listas">
    @include('nucleo::filament.partials.cajas-con-panel')
    <style>
        .tq-listas .tq-catalogos-buscar { max-width: 35rem; margin-inline: auto; margin-bottom: 1.5rem; }
        .tq-listas .tq-catalogos-cajas { grid-template-columns: repeat(auto-fill, minmax(9.5rem, 1fr)); grid-auto-rows: 8.25rem; }
        .tq-listas .tq-caja-catalogo { gap: 0.3rem; padding: 0.6rem; }
        .tq-listas .tq-caja-catalogo-icono { width: 1.75rem; height: 1.75rem; margin-bottom: 0.15rem; }
        .tq-listas .tq-caja-catalogo-nombre { line-height: 1.1rem; -webkit-line-clamp: 3; line-clamp: 3; }
        .tq-listas-detalle { font-size: 0.75rem; line-height: 1rem; }
        .tq-listas-n { font-size: 0.75rem; line-height: 1rem; color: var(--tq-texto-suave, var(--gray-500)); font-variant-numeric: tabular-nums; }
    </style>

    <div @class(['tq-catalogos-detras' => $abierto !== null]) x-data="{ q: '', normalizar: (t) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim() }">
        <x-filament::input.wrapper class="tq-catalogos-buscar" prefix-icon="heroicon-o-magnifying-glass">
            <x-filament::input type="search" x-model="q" placeholder="Buscar una lista…" aria-label="Buscar una lista" />
        </x-filament::input.wrapper>

        @foreach ($grupos as $grupo)
            <section class="tq-catalogos-grupo" data-tq-grupo="{{ $grupo['clave'] }}" x-show="[...$el.querySelectorAll('[data-buscar]')].some((c) => c.dataset.buscar.includes(normalizar(q)))">
                <h2 class="tq-catalogos-grupo-titulo">{{ $grupo['nombre'] }}</h2>
                <div class="tq-catalogos-cajas">
                    @foreach ($grupo['cajas'] as $c)
                        <a
                            href="{{ $c['url'] }}"
                            class="fi-section tq-caja-catalogo tq-caja-sub"
                            data-catalogo="{{ $c['clave'] }}"
                            data-buscar="{{ $normalizar($c['titulo'].' '.$c['detalle'].' '.$c['descripcion'].' '.$grupo['nombre']) }}"
                            x-show="$el.dataset.buscar.includes(normalizar(q))"
                            @if ($c['abre'] !== null)
                                data-tq-abre-aqui
                                {{-- Un clic normal abre el panel sin recargar; con Ctrl, Shift o el botón del medio, el enlace. --}}
                                x-on:click="if ($event.button === 0 && ! ($event.ctrlKey || $event.metaKey || $event.shiftKey || $event.altKey)) { $event.preventDefault(); $wire.{{ $c['abre'] }} }"
                            @else
                                wire:navigate
                            @endif
                            x-tooltip="{ content: @js($c['descripcion']), theme: $store.theme }"
                            aria-description="{{ $c['descripcion'] }}"
                        >
                            <x-filament::icon :icon="$c['icono']" class="tq-caja-catalogo-icono tq-caja-sub-icono" />
                            <span class="tq-caja-catalogo-nombre">{{ $c['titulo'] }}</span>
                            @if ($c['detalle'] !== null)<span class="tq-listas-detalle">{{ $c['detalle'] }}</span>@endif
                            <span class="tq-listas-n">{{ $c['cantidad'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        <p class="tq-catalogos-nada" role="status" x-cloak x-show="! [...$root.querySelectorAll('[data-buscar]')].some((c) => c.dataset.buscar.includes(normalizar(q)))">
            Ninguna lista se llama así.
        </p>
    </div>

    @if ($abierto !== null)
        <section
            class="tq-catalogo-panel"
            wire:key="panel-{{ $abierto['clave'] }}"
            aria-labelledby="tq-catalogo-panel-titulo"
            data-catalogo-abierto="{{ $abierto['clave'] }}"
            x-data="{
                saliendo: false,
                {{-- Primero se desliza afuera; recién entonces Livewire lo quita. Sin animaciones, de inmediato. --}}
                cerrar() {
                    if (this.saliendo) return
                    this.saliendo = true
                    const quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('tq-sin-animaciones')
                    setTimeout(() => $wire.cerrar(), quieto ? 0 : 190)
                },
            }"
            x-bind:class="{ 'tq-saliendo': saliendo }"
            x-init="$nextTick(() => $el.querySelector('#tq-catalogo-panel-titulo')?.focus())"
            {{-- Esc lo cierra el manejador de capas (MV-130): una capa por vez, lo de encima primero. --}}
            data-tq-capa x-on:tq-cerrar="cerrar()"
        >
            <header class="tq-catalogo-panel-encabezado">
                <h2 id="tq-catalogo-panel-titulo" class="tq-catalogo-panel-titulo" tabindex="-1">
                    <x-filament::icon :icon="$abierto['icono']" class="h-6 w-6" />
                    {{ $abierto['titulo'] }}
                </h2>
                <x-filament::icon-button icon="heroicon-o-x-mark" color="gray" label="Cerrar y volver a las listas" x-on:click="cerrar()" />
            </header>
            {{ $this->table }}
        </section>
    @endif
</div>
