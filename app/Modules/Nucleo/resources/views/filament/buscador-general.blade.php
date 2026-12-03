{{--
    Observación 15.7 (MV-134): el buscador de arriba. El disparador parece un campo («Buscar… Ctrl K»); clic, Ctrl + K
    (Cmd + K) o «/» abren la ventana centrada. Resultados agrupados por tipo con su ícono, lo encontrado resaltado y un
    dato de contexto; máximo 5 por grupo con «Ver todos». Vacío: búsquedas y registros recientes. Flechas para moverse,
    Enter abre, Ctrl + Enter en otra pestaña (MV-131), Esc cierra (MV-130: es una capa). Cada resultado es un enlace de
    verdad, así que Ctrl + clic y la rueda también abren en otra pestaña.
--}}
<div class="tq-bg"
    x-data="{
        abierto: false,
        activo: 0,
        mac: navigator.platform.toUpperCase().includes('MAC'),
        abrir() { this.abierto = true; this.activo = 0; this.$nextTick(() => { this.$refs.campo.focus(); this.$refs.campo.select() }) },
        cerrar() { this.abierto = false },
        items() { return [...this.$refs.lista?.querySelectorAll('[data-res]') ?? []] },
        mover(paso) {
            const lista = this.items(); if (! lista.length) return
            this.activo = (this.activo + paso + lista.length) % lista.length
            lista[this.activo].scrollIntoView({ block: 'nearest' })
        },
        ir(el, aparte) {
            if (! el) return
            $wire.recordar({ titulo: el.dataset.titulo, contexto: el.dataset.contexto, url: el.getAttribute('href'), icono: el.dataset.icono })
            if (aparte) { window.open(el.getAttribute('href'), '_blank'); return }
            this.cerrar()
            window.Livewire.navigate(el.getAttribute('href'))
        },
        usar(texto) { $wire.set('q', texto); this.$refs.campo.focus() },
    }"
    x-on:keydown.window="
        if ((($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') || ($event.key === '/' && ! $event.target.closest('input, textarea, select, [contenteditable]'))) { $event.preventDefault(); abierto ? $refs.campo.focus() : abrir() }
    "
    x-on:livewire:navigated.window="cerrar()"
>
    <style>
        .tq-bg-disparador { display: inline-flex; align-items: center; gap: 8px; height: 36px; min-width: 15rem; padding: 0 8px 0 10px; border-radius: 10px; border: 1px solid var(--gray-200); background: white; color: var(--gray-500); font-size: 14px; cursor: text; margin-inline-end: 8px; }
        .dark .tq-bg-disparador { background: var(--gray-900); border-color: var(--gray-700); color: var(--gray-400); }
        .tq-bg-disparador:hover { border-color: var(--primary-400); }
        .tq-bg-disparador svg { width: 18px; height: 18px; flex: none; }
        .tq-bg-disparador span { flex: 1; text-align: left; }
        .tq-bg kbd { font: 600 11px/1 ui-sans-serif, system-ui, sans-serif; padding: 3px 6px; border-radius: 5px; border: 1px solid var(--gray-200); color: var(--gray-500); background: var(--gray-50); }
        .dark .tq-bg kbd { border-color: var(--gray-700); background: var(--gray-800); color: var(--gray-400); }
        @media (max-width: 800px) { .tq-bg-disparador { min-width: 0; } .tq-bg-disparador span, .tq-bg-disparador kbd { display: none; } }
        .tq-bg-fondo { position: fixed; inset: 0; z-index: 70; background: rgb(20 18 14 / .28); -webkit-backdrop-filter: blur(3px); backdrop-filter: blur(3px); display: flex; justify-content: center; align-items: flex-start; padding: 9vh 16px 16px; }
        .tq-bg-ventana { width: min(680px, 100%); max-height: min(640px, 82vh); display: flex; flex-direction: column; border-radius: 16px; background: white; color: var(--gray-950); box-shadow: 0 30px 80px rgb(0 0 0 / .3), 0 0 0 1px var(--gray-200); overflow: hidden; }
        .dark .tq-bg-ventana { background: var(--gray-900); color: var(--gray-100); box-shadow: 0 30px 80px rgb(0 0 0 / .6), 0 0 0 1px var(--gray-700); }
        .tq-bg-campo { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid var(--gray-200); }
        .dark .tq-bg-campo { border-color: var(--gray-700); }
        .tq-bg-campo svg { width: 22px; height: 22px; color: var(--gray-400); flex: none; }
        .tq-bg-campo input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 19px; color: inherit; padding: 4px 0; box-shadow: none; }
        .tq-bg-campo input:focus { box-shadow: none; outline: 0; }
        .tq-bg-lista { overflow-y: auto; padding: 6px 8px 10px; }
        .tq-bg-grupo { padding: 8px 10px 4px; display: flex; justify-content: space-between; align-items: center; font-size: 11px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: var(--gray-500); }
        .tq-bg-grupo button { font-size: 12px; font-weight: 600; letter-spacing: 0; text-transform: none; color: var(--primary-600); background: none; border: 0; cursor: pointer; }
        .dark .tq-bg-grupo button { color: var(--primary-400); }
        .tq-bg-res { display: flex; align-items: center; gap: 12px; padding: 8px 10px; border-radius: 10px; color: inherit; text-decoration: none; }
        .tq-bg-res[data-activo] { background: color-mix(in oklab, var(--primary-600) 10%, transparent); }
        .tq-bg-ico { width: 32px; height: 32px; flex: none; border-radius: 8px; display: grid; place-items: center; background: var(--gray-100); color: var(--gray-600); }
        .dark .tq-bg-ico { background: var(--gray-800); color: var(--gray-300); }
        .tq-bg-ico svg { width: 17px; height: 17px; }
        .tq-bg-texto { min-width: 0; flex: 1; }
        .tq-bg-texto b { display: block; font-weight: 600; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tq-bg-texto small { display: block; font-size: 12.5px; color: var(--gray-500); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tq-bg-res kbd { visibility: hidden; }
        .tq-bg-res[data-activo] kbd { visibility: visible; }
        mark.tq-bg-marca { background: color-mix(in oklab, var(--warning-300) 60%, transparent); color: inherit; border-radius: 3px; padding: 0 1px; }
        .tq-bg-nada { padding: 26px 18px; text-align: center; color: var(--gray-500); font-size: 14px; }
        .tq-bg-chips { display: flex; flex-wrap: wrap; gap: 6px; padding: 4px 10px 8px; }
        .tq-bg-chips button { border: 1px solid var(--gray-200); background: none; color: inherit; border-radius: 999px; padding: 3px 11px; font-size: 13px; cursor: pointer; }
        .dark .tq-bg-chips button { border-color: var(--gray-700); }
        .tq-bg-pie { display: flex; gap: 16px; flex-wrap: wrap; padding: 9px 18px; border-top: 1px solid var(--gray-200); font-size: 12px; color: var(--gray-500); }
        .dark .tq-bg-pie { border-color: var(--gray-700); }
        .tq-bg-cargando { width: 16px; height: 16px; border-radius: 50%; border: 2px solid var(--gray-300); border-top-color: var(--primary-600); animation: tq-bg-gira .7s linear infinite; }
        @keyframes tq-bg-gira { to { transform: rotate(360deg); } }
    </style>

    <button type="button" class="tq-bg-disparador" x-on:click="abrir()" aria-label="Buscar en todo el sistema">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
        <span>Buscar…</span><kbd x-text="mac ? '⌘ K' : 'Ctrl K'">Ctrl K</kbd>
    </button>

    @teleport('body')
        <div class="tq-bg-fondo" x-show="abierto" x-cloak x-on:click.self="cerrar()" x-transition.opacity.duration.120ms>
            <div class="tq-bg-ventana" role="dialog" aria-modal="true" aria-label="Buscar" data-tq-capa x-on:tq-cerrar="cerrar()">
                <div class="tq-bg-campo">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                    <input x-ref="campo" type="text" wire:model.live.debounce.200ms="q" placeholder="Buscar proyectos, facturas, personas, pantallas…" aria-label="Buscar" autocomplete="off" spellcheck="false"
                        x-on:input="activo = 0"
                        x-on:keydown.arrow-down.prevent="mover(1)" x-on:keydown.arrow-up.prevent="mover(-1)"
                        x-on:keydown.enter.prevent="ir(items()[activo], $event.ctrlKey || $event.metaKey)">
                    <span class="tq-bg-cargando" wire:loading.delay wire:target="q, verTodos"></span>
                    <kbd>Esc</kbd>
                </div>
                <div class="tq-bg-lista" x-ref="lista" x-effect="$wire.q; $nextTick(() => items().forEach((el, n) => n === activo ? el.setAttribute('data-activo', '') : el.removeAttribute('data-activo')))"
                    x-init="$watch('activo', () => items().forEach((el, n) => n === activo ? el.setAttribute('data-activo', '') : el.removeAttribute('data-activo')))">
                    @if ($recientes !== null)
                        @if ($recientes['busquedas'] === [] && $recientes['abiertos'] === [])
                            <div class="tq-bg-nada">Escribe para buscar en todo el sistema: un proyecto, una factura, un RUC, una persona o una pantalla.</div>
                        @endif
                        @if ($recientes['busquedas'] !== [])
                            <div class="tq-bg-grupo"><span>Búsquedas recientes</span></div>
                            <div class="tq-bg-chips">@foreach ($recientes['busquedas'] as $b)<button type="button" x-on:click="usar(@js($b))">{{ $b }}</button>@endforeach</div>
                        @endif
                        @if ($recientes['abiertos'] !== [])
                            <div class="tq-bg-grupo"><span>Abiertos hace poco</span></div>
                            @foreach ($recientes['abiertos'] as $i)
                                <a href="{{ $i['url'] }}" class="tq-bg-res" data-res data-titulo="{{ $i['titulo'] }}" data-contexto="{{ $i['contexto'] }}" data-icono="{{ $i['icono'] }}"
                                    x-on:click="if (! ($event.ctrlKey || $event.metaKey || $event.shiftKey || $event.button === 1)) { $event.preventDefault(); ir($el, false) }">
                                    <span class="tq-bg-ico"><x-filament::icon :icon="$i['icono']" /></span>
                                    <span class="tq-bg-texto"><b>{{ $i['titulo'] }}</b><small>{{ $i['contexto'] }}</small></span><kbd>↵</kbd>
                                </a>
                            @endforeach
                        @endif
                    @elseif ($grupos === [])
                        <div class="tq-bg-nada">No se encontró nada con «{{ trim($q) }}».</div>
                    @else
                        @foreach ($grupos as $g)
                            <div class="tq-bg-grupo" wire:key="g-{{ $g['clave'] }}">
                                <span>{{ $g['nombre'] }}</span>
                                @if ($tipo === $g['clave'])
                                    <button type="button" wire:click="verTodos(null)">Volver</button>
                                @elseif ($g['mas'])
                                    <button type="button" wire:click="verTodos('{{ $g['clave'] }}')">Ver todos</button>
                                @endif
                            </div>
                            @foreach ($g['items'] as $i)
                                <a href="{{ $i['url'] }}" class="tq-bg-res" data-res data-titulo="{{ $i['titulo'] }}" data-contexto="{{ $i['contexto'] }}" data-icono="{{ $i['icono'] }}" wire:key="r-{{ $g['clave'] }}-{{ $loop->index }}-{{ md5($i['url']) }}"
                                    x-on:click="if (! ($event.ctrlKey || $event.metaKey || $event.shiftKey || $event.button === 1)) { $event.preventDefault(); ir($el, false) } else { $wire.recordar({ titulo: $el.dataset.titulo, contexto: $el.dataset.contexto, url: $el.getAttribute('href'), icono: $el.dataset.icono }) }"
                                    x-on:mousemove="activo = items().indexOf($el)">
                                    <span class="tq-bg-ico"><x-filament::icon :icon="$i['icono']" /></span>
                                    <span class="tq-bg-texto"><b>{{ $i['tituloHtml'] }}</b><small>{{ $i['contextoHtml'] }}</small></span><kbd>↵</kbd>
                                </a>
                            @endforeach
                        @endforeach
                    @endif
                </div>
                <div class="tq-bg-pie"><span><kbd>↑</kbd> <kbd>↓</kbd> moverse</span><span><kbd>↵</kbd> abrir</span><span><kbd x-text="mac ? '⌘ ↵' : 'Ctrl ↵'">Ctrl ↵</kbd> en otra pestaña</span><span><kbd>Esc</kbd> cerrar</span></div>
            </div>
        </div>
    @endteleport
</div>
