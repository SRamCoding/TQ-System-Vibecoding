{{--
    El globo de Mien (MV-052; observación 15.4, MV-129), pegado a la estrella de la barra lateral, a su derecha, con una
    puntita que la señala. Clic en la estrella lo abre; clic afuera, Esc u otro clic en la estrella lo cierran. Solo los
    números: pendientes de hoy con el anillo del día y las cuatro cifras del rol. Todo es un enlace de verdad: clic
    lleva a Mien en ese bloque (o al «De dónde sale» de la cifra); Ctrl + clic o la rueda, en otra pestaña.
--}}
<div
    x-data="{
        abierto: false,
        x: 0, y: 0, punta: 24,
        abrir(rect) {
            const alto = Math.min(window.innerHeight - 24, 520)
            this.x = rect.right + 12
            this.y = Math.max(12, Math.min(rect.top + rect.height / 2 - 32, window.innerHeight - alto - 12))
            this.punta = rect.top + rect.height / 2 - this.y
            this.abierto = true
            document.documentElement.classList.add('tq-globo-mien-abierto')
            $wire.cargar().then(() => $wire.$refresh())
        },
        cerrar() { this.abierto = false; document.documentElement.classList.remove('tq-globo-mien-abierto') },
    }"
    x-on:tq-globo-mien.window="abierto ? cerrar() : abrir($event.detail.rect)"
    x-on:tq-globo-mien-cerrar.window="abierto && cerrar()"
    x-on:livewire:navigate.window="abierto && cerrar()"
>
    <style>
        .tq-globo { --g-texto: var(--gray-950); --g-suave: var(--gray-500); --g-borde: var(--gray-200); --g-sup2: color-mix(in oklab, var(--gray-100) 60%, white); --g-oro: #E3A920; --g-gris: #F0EDE7; --g-coral: #C2532F; --g-ambar: var(--tq-ambar); --g-azul: var(--primary-600);
            position: fixed; z-index: 45; width: 21rem; display: flex; flex-direction: column; border-radius: 0.9rem; background: white; color: var(--g-texto); box-shadow: 0 16px 40px rgb(0 0 0 / 0.18), 0 0 0 1px var(--g-borde); }
        .dark .tq-globo { --g-texto: var(--gray-100); --g-suave: var(--gray-400); --g-borde: var(--gray-700); --g-sup2: var(--gray-800); --g-oro: #F2C14E; --g-gris: #38342E; --g-coral: #F87171; --g-ambar: var(--tq-ambar); --g-azul: var(--primary-400);
            background: var(--gray-900); box-shadow: 0 16px 40px rgb(0 0 0 / 0.5), 0 0 0 1px var(--g-borde); }
        .tq-globo-punta { position: absolute; left: -7px; width: 14px; height: 14px; transform: rotate(45deg); background: inherit; box-shadow: -1px 1px 0 var(--g-borde); }
        .tq-globo a { color: inherit; text-decoration: none; }
        .tq-globo-hoy { display: flex; align-items: center; gap: 14px; padding: 16px 16px 12px; border-radius: 0.9rem 0.9rem 0 0; }
        .tq-globo-hoy:hover { background: var(--g-sup2); }
        .tq-globo-anillo { position: relative; width: 64px; height: 64px; flex: none; }
        .tq-globo-anillo svg { width: 100%; height: 100%; transform: rotate(-90deg); }
        .tq-globo-anillo span { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-globo-num { display: flex; flex-direction: column; min-width: 0; }
        .tq-globo-num b { font-size: 30px; line-height: 1; font-weight: 800; color: var(--g-azul); font-variant-numeric: tabular-nums; }
        .tq-globo-num span { font-size: 13px; color: var(--g-suave); margin-top: 4px; }
        .tq-globo-num em { font-style: normal; font-weight: 600; color: var(--g-coral); }
        .tq-globo-vacio { display: flex; align-items: center; gap: 12px; }
        .tq-globo-vacio svg { width: 44px; height: 44px; flex: none; }
        .tq-globo-cifras { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 0 16px 12px; }
        .tq-globo-cifra { display: flex; flex-direction: column; gap: 2px; padding: 8px 10px; border: 1px solid var(--g-borde); border-radius: 10px; min-width: 0; transition: border-color .15s; }
        .tq-globo-cifra:hover { border-color: color-mix(in oklab, var(--g-texto) 35%, transparent); }
        .tq-globo-cifra small { font-size: 11px; color: var(--g-suave); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tq-globo-cifra b { font-size: 15px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tq-globo-cifra[data-tono="coral"] { border-color: color-mix(in oklab, var(--g-coral) 45%, transparent); }
        .tq-globo-cifra[data-tono="coral"] b { color: var(--g-coral); }
        .tq-globo-cifra[data-tono="ambar"] b { color: var(--g-ambar); }
        .tq-globo-rol { padding: 0 16px 6px; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--g-suave); }
        .tq-globo-pie { display: flex; justify-content: space-between; align-items: center; gap: 8px; border-top: 1px solid var(--g-borde); padding: 8px 16px; font-size: 13px; }
        .tq-globo-pie a { color: var(--g-azul); font-weight: 600; }
        html.tq-globo-mien-abierto .fi-main-sidebar [data-modulo="mien"] .fi-sidebar-item-btn { background: color-mix(in oklab, var(--dorado-400) 22%, transparent); }
    </style>
    <div class="tq-globo" data-tq-capa x-on:tq-cerrar="cerrar()" x-show="abierto" x-cloak x-on:click.outside="if (! $event.target.closest('[data-modulo=mien]')) cerrar()"
        x-bind:style="`left: ${x}px; top: ${y}px`" role="dialog" aria-label="Mien"
        x-transition:enter="transition ease-out duration-150 motion-reduce:transition-none" x-transition:enter-start="opacity-0 -translate-x-1" x-transition:leave="transition ease-in duration-100 motion-reduce:transition-none" x-transition:leave-end="opacity-0">
        <span class="tq-globo-punta" x-bind:style="`top: ${punta - 7}px`" aria-hidden="true"></span>
        <div x-on:click="if ($event.target.closest('a') && ! ($event.ctrlKey || $event.metaKey || $event.shiftKey)) cerrar()">
            @if ($hoy === null)
                <div class="tq-globo-hoy" style="color: var(--g-suave)">Cargando…</div>
            @else
                @php($todos = $hoy['total'] + $hoy['resueltos'])
                <a href="/mien#para-hoy" wire:navigate class="tq-globo-hoy">
                    @if ($hoy['total'] === 0)
                        <span class="tq-globo-vacio"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="64" r="44" fill="#F5C842"/><path d="M42 62 Q48 54 54 62 M66 62 Q72 54 78 62" stroke="#3B2A00" stroke-width="3.6" fill="none" stroke-linecap="round"/><path d="M47 76 Q60 90 73 76" stroke="#3B2A00" stroke-width="3.4" fill="none" stroke-linecap="round"/></svg>
                            <span class="tq-globo-num"><b style="font-size: 17px; color: var(--g-texto)">Nada pendiente para hoy</b><span>Todo lo tuyo está al día.</span></span></span>
                    @else
                        <span class="tq-globo-anillo" role="img" aria-label="{{ $hoy['resueltos'] }} de {{ $todos }} resueltos hoy">
                            <svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="50" fill="none" stroke-width="12" style="stroke: var(--g-gris)"/><circle cx="60" cy="60" r="50" fill="none" stroke-width="12" stroke-linecap="round" style="stroke: var(--g-oro)" stroke-dasharray="314.16" stroke-dashoffset="{{ 314.16 * (1 - ($todos ? $hoy['resueltos'] / $todos : 1)) }}"/></svg>
                            <span>{{ $hoy['resueltos'] }}/{{ $todos }}</span>
                        </span>
                        <span class="tq-globo-num"><b>{{ $hoy['total'] }}</b>
                            <span>{{ $hoy['total'] === 1 ? 'pendiente' : 'pendientes' }} para hoy @if ($hoy['urgentes'] > 0)· <em>{{ $hoy['urgentes'] }} {{ $hoy['urgentes'] === 1 ? 'urgente' : 'urgentes' }}</em>@endif</span></span>
                    @endif
                </a>
                @if ($cifras !== [])
                    <div class="tq-globo-rol">Cómo va lo tuyo · {{ $rol }}</div>
                    <div class="tq-globo-cifras">
                        @foreach ($cifras as $c)
                            <a href="/mien?cifra={{ urlencode($c['clave']) }}" class="tq-globo-cifra" data-tono="{{ $c['tono'] }}" title="{{ $c['nota'] }}"><small>{{ $c['titulo'] }}</small><b>{{ $c['valor'] }}</b></a>
                        @endforeach
                    </div>
                @endif
            @endif
            <div class="tq-globo-pie">
                <span style="color: var(--g-suave); font-size: 12px">Toca un número para verlo</span>
                <span style="display: inline-flex; gap: 12px; align-items: center">
                    <button type="button" x-on:click="Livewire.dispatch('tq-mien-anclar'); cerrar()" style="display: inline-flex; gap: 4px; align-items: center; color: var(--g-suave); font-weight: 600; background: none; border: 0; cursor: pointer; font-size: 13px" title="Anclar la lista de hoy al costado"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width: 15px; height: 15px"><path d="M9 4h6l-1 5 3 3v2H7v-2l3-3-1-5Z"/><path d="M12 14v6"/></svg> Anclar</button>
                    <a href="/mien" wire:navigate>Abrir Mien</a>
                </span>
            </div>
        </div>
    </div>
</div>
