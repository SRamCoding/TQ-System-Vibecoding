{{--
    Observación 15.5 (MV-135): Mien anclado, la lista del día al costado. Arriba el anillo dorado y «3 de 7 hechos»;
    debajo los pendientes de hoy uno debajo del otro, en el orden y los grupos de «Para hoy», en páginas de 5 por grupo
    (MV-132), cada uno con su casilla, el ícono de su módulo y su frase. Se marca solo (se resolvió en su módulo: la
    línea se tacha y baja a «Hechos hoy») o a mano (la manito: «marcado por ti»). Clic en uno: abre su pantalla en el
    lado grande y queda resaltado («estás aquí»). Lo nuevo entra arriba de su grupo con un destello. Se pliega a una tira.
--}}
<div class="tq-cm-raiz" wire:poll.45s.visible
    x-data="{
        abierta: false,
        estrecho: window.innerWidth < 1200,
        aqui: location.pathname + location.search,
        // «Estás aquí»: el pendiente que la persona abrió desde la columna, mientras siga en su pantalla.
        activo: sessionStorage.getItem('tq-cm-activo'),
        arrastrando: false,
        refrescar: null,
        init() {
            // MV-137: al montarse (y al volver a dibujarse), la reserva del espacio según lo guardado.
            window.tqColumnaMien?.aplicar($wire.anclado, $wire.plegado, $wire.ancho)
            window.addEventListener('resize', () => { this.estrecho = window.innerWidth < 1200 })
            document.addEventListener('livewire:navigated', () => { this.aqui = location.pathname + location.search; if ($wire.anclado) $wire.$refresh() })
            // Lo que se resuelve en otra parte de la pantalla (aprobar, programar, cerrar el tareo) se ve aquí al instante.
            window.Livewire?.hook('commit', ({ component, succeed }) => {
                if (component.id === $wire.$id) return
                succeed(() => { clearTimeout(this.refrescar); this.refrescar = setTimeout(() => $wire.anclado && $wire.$refresh(), 700) })
            })
        },
        abrirDesde(id) { this.activo = id; try { sessionStorage.setItem('tq-cm-activo', id) } catch (e) {} },
        esAqui(url) { try { const u = new URL(url, location.origin); return u.pathname === location.pathname && (u.search === '' || u.search === location.search) } catch (e) { return false } },
        arrastrar(e) {
            if (this.estrecho) return
            this.arrastrando = true
            document.documentElement.classList.add('tq-cm-arrastrando')
            let w = $wire.ancho
            const mover = (ev) => { w = Math.max(280, Math.min(560, Math.round(window.innerWidth - ev.clientX))); window.tqColumnaMien.aplicar(true, false, w) }
            const soltar = () => {
                this.arrastrando = false
                document.documentElement.classList.remove('tq-cm-arrastrando')
                window.removeEventListener('pointermove', mover); window.removeEventListener('pointerup', soltar)
                $wire.guardarAncho(w)
            }
            window.addEventListener('pointermove', mover); window.addEventListener('pointerup', soltar)
        },
    }"
    x-on:tq-columna-mien-alternar.window="abierta = ! abierta; document.documentElement.classList.toggle('tq-cm-abierta', abierta)"
    x-effect="document.documentElement.classList.toggle('tq-cm-abierta', abierta && estrecho)">
    @if ($anclado && $hoy !== null)
        <style>
            .tq-cm { --c-sup: var(--tq-superficie-elevada, #fff); --c-sup2: color-mix(in oklab, var(--c-sup) 70%, var(--tq-fondo, #F7F5F0)); --c-borde: var(--tq-borde, #E8E3D9); --c-texto: var(--tq-texto, #24221E); --c-suave: var(--tq-texto-suave, #716B62);
                --c-oro: #E3A920; --c-gris: #F0EDE7; --c-coral: #C2532F; --c-ambar: var(--tq-ambar); --c-azul: var(--primary-600, #2F5BD3);
                position: fixed; z-index: 35; top: 0; right: 0; bottom: 0; width: var(--tq-cm, 320px); display: flex; flex-direction: column; background: var(--c-sup); color: var(--c-texto);
                border-left: 1px solid var(--c-borde); box-shadow: -6px 0 24px rgb(60 40 0 / .05); font-size: 13px; line-height: 1.4; }
            .dark .tq-cm { --c-sup: var(--tq-superficie-elevada, #2E2B26); --c-sup2: #34312B; --c-borde: var(--tq-borde, #46413A); --c-texto: var(--tq-texto, #EEEAE2); --c-suave: var(--tq-texto-suave, #ABA59B);
                --c-oro: #F2C14E; --c-gris: #38342E; --c-coral: #F87171; --c-ambar: var(--tq-ambar); --c-azul: var(--primary-400, #9DB5FF); box-shadow: -6px 0 24px rgb(0 0 0 / .3); }
            @media (max-width: 1199px) {
                .tq-cm { top: 64px; width: min(340px, 92vw); transform: translateX(105%); transition: transform .22s ease; z-index: 39; box-shadow: -10px 0 40px rgb(0 0 0 / .2); }
                html.tq-cm-abierta .tq-cm { transform: none; }
                .tq-cm-borde, .tq-cm-tira { display: none !important; }
            }
            .tq-cm-borde { position: absolute; left: -4px; top: 0; bottom: 0; width: 8px; cursor: col-resize; z-index: 2; }
            .tq-cm-borde:hover, .tq-cm-borde[data-activo] { background: color-mix(in oklab, var(--c-azul) 25%, transparent); }
            .tq-cm-cab { display: flex; align-items: center; gap: 12px; padding: 14px 14px 12px; border-bottom: 1px solid var(--c-borde); }
            .tq-cm-anillo { position: relative; width: 46px; height: 46px; flex: none; }
            .tq-cm-anillo svg { width: 100%; height: 100%; transform: rotate(-90deg); }
            .tq-cm-anillo circle:last-child { transition: stroke-dashoffset .8s cubic-bezier(.3,.7,.3,1); }
            .tq-cm-cab-texto { flex: 1; min-width: 0; }
            .tq-cm-cab-texto b { display: block; font-size: 15px; }
            .tq-cm-cab-texto span { color: var(--c-suave); font-size: 12px; }
            .tq-cm-btn { width: 28px; height: 28px; border-radius: 8px; border: 1px solid var(--c-borde); background: var(--c-sup); color: var(--c-suave); display: grid; place-items: center; cursor: pointer; flex: none; }
            .tq-cm-btn:hover { color: var(--c-texto); }
            .tq-cm-btn svg { width: 15px; height: 15px; }
            .tq-cm-cuerpo { flex: 1; overflow-y: auto; padding: 8px 10px 16px; scrollbar-width: thin; }
            .tq-cm-grupo { margin-top: 10px; }
            .tq-cm-etiqueta { font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--c-suave); padding: 0 4px 4px; display: flex; justify-content: space-between; }
            .tq-cm-etiqueta[data-u="urgente"] { color: var(--c-coral); }
            .tq-cm-item { display: flex; align-items: flex-start; gap: 8px; padding: 7px 6px; border-radius: 9px; position: relative; }
            .tq-cm-item:hover { background: var(--c-sup2); }
            .tq-cm-item[data-aqui] { background: color-mix(in oklab, var(--c-azul) 10%, transparent); box-shadow: inset 3px 0 0 var(--c-azul); }
            .tq-cm-item[data-nuevo] { animation: tq-cm-destello 1.6s ease; }
            @keyframes tq-cm-destello { 0% { background: color-mix(in oklab, var(--c-oro) 40%, transparent); } 100% { background: transparent; } }
            .tq-cm-casilla { flex: none; width: 18px; height: 18px; margin-top: 1px; border-radius: 5px; border: 1.6px solid color-mix(in oklab, var(--c-suave) 70%, transparent); background: var(--c-sup); display: grid; place-items: center; cursor: pointer; color: white; padding: 0; }
            .tq-cm-casilla:hover { border-color: var(--c-oro); }
            .tq-cm-casilla[aria-checked="true"] { background: var(--c-oro); border-color: var(--c-oro); color: #3B2A00; }
            .tq-cm-casilla svg { width: 12px; height: 12px; }
            .tq-cm-ico { flex: none; width: 18px; height: 18px; color: var(--c-suave); margin-top: 1px; }
            .tq-cm-item[data-u="urgente"] .tq-cm-ico { color: var(--c-coral); }
            .tq-cm-que { flex: 1; min-width: 0; color: inherit; text-decoration: none; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            .tq-cm-que small { display: block; color: var(--c-suave); font-size: 11.5px; }
            .tq-cm-que small.sigue { color: var(--c-ambar); }
            .tq-cm-item[data-marcado] .tq-cm-que, .tq-cm-hecho .tq-cm-que { text-decoration: line-through; color: var(--c-suave); }
            .tq-cm-mano { font-size: 11px; color: var(--c-suave); white-space: nowrap; }
            .tq-cm-accion { flex: none; border: 1px solid var(--c-borde); background: var(--c-sup); color: inherit; border-radius: 7px; font-size: 11.5px; font-weight: 600; padding: 2px 8px; cursor: pointer; }
            .tq-cm-item[data-u="urgente"] .tq-cm-accion { background: #F2C14E; border-color: #F2C14E; color: #3B2A00; }
            .tq-cm-hecho { display: flex; gap: 8px; align-items: flex-start; padding: 5px 6px; }
            .tq-cm-hecho[data-recien] .tq-cm-que { animation: tq-cm-tacha .6s ease both; }
            @keyframes tq-cm-tacha { from { text-decoration-color: transparent; color: var(--c-texto); background: color-mix(in oklab, var(--c-oro) 25%, transparent); } }
            .tq-cm-pag { display: flex; justify-content: flex-end; align-items: center; gap: 5px; font-size: 11.5px; color: var(--c-suave); padding: 2px 4px; font-variant-numeric: tabular-nums; }
            .tq-cm-pag button { border: 1px solid var(--c-borde); background: var(--c-sup); color: inherit; border-radius: 6px; width: 22px; height: 20px; cursor: pointer; line-height: 1; }
            .tq-cm-pag button:disabled { opacity: .4; cursor: default; }
            .tq-cm-vacio { text-align: center; color: var(--c-suave); padding: 30px 10px; }
            .tq-cm-tira { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 12px 0; border: 0; background: none; color: inherit; cursor: pointer; }
            .tq-cm-tira b { font-size: 15px; }
            .tq-cm-tira .tq-cm-anillo { width: 30px; height: 30px; }
            html.tq-sin-animaciones .tq-cm * { animation: none !important; transition: none !important; }
            @media (prefers-reduced-motion: reduce) { .tq-cm * { animation: none !important; transition: none !important; } }
        </style>
        @php
            $pct = $todos > 0 ? $hechos / $todos : 1;
            $anillo = fn (int $grosor) => '<svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="50" fill="none" stroke-width="'.$grosor.'" style="stroke: var(--c-gris)"/><circle cx="60" cy="60" r="50" fill="none" stroke-width="'.$grosor.'" stroke-linecap="round" style="stroke: var(--c-oro)" stroke-dasharray="314.16" stroke-dashoffset="'.round(314.16 * (1 - $pct), 2).'"/></svg>';
            $pendientesN = count($hoy['pendientes']) - count($hoy['marcados']);
            $pinSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4h6l-1 5 3 3v2H7v-2l3-3-1-5Z"/><path d="M12 14v6"/><path d="M4 4l16 16"/></svg>';
        @endphp
        <aside class="tq-cm" aria-label="Mien anclado: lo de hoy" x-bind:data-tq-capa="estrecho && abierta ? '' : null" x-on:tq-cerrar="abierta = false">
            @if ($plegado)
                <button type="button" class="tq-cm-tira" wire:click="plegar(false)" title="Desplegar Mien" aria-label="Desplegar Mien: {{ $pendientesN }} pendientes">
                    <span class="tq-cm-anillo">{!! $anillo(16) !!}</span><b>{{ $pendientesN }}</b>
                    <svg viewBox="0 0 20 20" fill="currentColor" style="width: 16px; height: 16px; opacity: .6" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 0 1-.02 1.06L8.83 10l3.94 3.71a.75.75 0 1 1-1.04 1.08l-4.5-4.25a.75.75 0 0 1 0-1.08l4.5-4.25a.75.75 0 0 1 1.06.02Z" clip-rule="evenodd"/></svg>
                </button>
            @else
                <div class="tq-cm-borde" x-on:pointerdown.prevent="arrastrar($event)" x-bind:data-activo="arrastrando ? '' : null" title="Arrastra para ensanchar"></div>
                <div class="tq-cm-cab">
                    <span class="tq-cm-anillo" role="img" aria-label="{{ $hechos }} de {{ $todos }} hechos hoy">{!! $anillo(12) !!}</span>
                    <div class="tq-cm-cab-texto"><b>{{ $hechos }} de {{ $todos }} hechos</b><span>Mien · lo de hoy</span></div>
                    <a href="/mien" wire:navigate class="tq-cm-btn" title="Abrir Mien" aria-label="Abrir Mien"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.87 1.97a1 1 0 0 0-1.74 0L6.9 6.32l-4.82.7a1 1 0 0 0-.55 1.7l3.49 3.4-.82 4.8a1 1 0 0 0 1.45 1.05L10 15.7l4.31 2.27a1 1 0 0 0 1.45-1.05l-.82-4.8 3.49-3.4a1 1 0 0 0-.55-1.7l-4.82-.7-2.19-4.35Z"/></svg></a>
                    <button type="button" class="tq-cm-btn" wire:click="plegar(true)" title="Plegar" aria-label="Plegar" x-show="! estrecho"><svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.17 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd"/></svg></button>
                    <button type="button" class="tq-cm-btn" wire:click="desanclar" title="Desanclar" aria-label="Desanclar">{!! $pinSvg !!}</button>
                </div>
                <div class="tq-cm-cuerpo">
                    @if ($grupos === [])
                        <div class="tq-cm-vacio"><b style="display: block; color: var(--c-texto); font-size: 14px">Nada pendiente para hoy</b>Todo lo tuyo está al día.</div>
                    @endif
                    @foreach ($grupos as $g)
                        <div class="tq-cm-grupo" wire:key="cg-{{ $g['clave'] }}-{{ count($g['items']) }}"
                            x-data="{ por: 5, n: {{ count($g['items']) }}, pag: Math.min((window.tqCmPag ?? {})[@js($g['clave'])] ?? 0, Math.max(0, Math.ceil({{ count($g['items']) }} / 5) - 1)),
                                get paginas() { return Math.ceil(this.n / this.por) }, ver(i) { return Math.floor(i / this.por) === this.pag },
                                ir(p) { if (p < 0 || p >= this.paginas) return; this.pag = p; (window.tqCmPag ??= {})[@js($g['clave'])] = p } }">
                            <div class="tq-cm-etiqueta" data-u="{{ $g['clave'] }}"><span>{{ $g['titulo'] }} · {{ count($g['items']) }}</span></div>
                            @foreach ($g['items'] as $i)
                                @php($marcado = in_array($i['id'], $hoy['marcados'], true))
                                <div class="tq-cm-item" data-u="{{ $g['clave'] }}" wire:key="ci-{{ $i['id'] }}" x-show="ver({{ $loop->index }})"
                                    @if ($marcado) data-marcado @endif @if (in_array($i['id'], $nuevos, true)) data-nuevo @endif
                                    x-bind:data-aqui="activo === @js($i['id']) && aqui && esAqui(@js($i['url'])) ? '' : null">
                                    <button type="button" class="tq-cm-casilla" role="checkbox" aria-checked="{{ $marcado ? 'true' : 'false' }}" aria-label="{{ $marcado ? 'Desmarcar' : 'Marcar como hecho' }}: {{ $i['que'] }}"
                                        wire:click="marcar(@js($i['id']), {{ $marcado ? 'false' : 'true' }})">@if ($marcado)<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.58l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>@endif</button>
                                    <x-filament::icon :icon="$i['icono']" class="tq-cm-ico" />
                                    <a class="tq-cm-que" href="{{ $i['url'] }}" wire:navigate x-on:click="abrirDesde(@js($i['id']))" title="{{ $i['que'] }} · {{ $i['detalle'] }}">{{ $i['que'] }}
                                        @if ($marcado)<small><span class="tq-cm-mano">✋ marcado por ti</span></small>
                                        @elseif (in_array($i['id'], $hoy['siguen'], true))<small class="sigue">Lo marcaste, pero sigue pendiente en {{ $i['modulo'] }}</small>@endif
                                    </a>
                                    @if ($i['mien'] && ! $marcado)
                                        <button type="button" class="tq-cm-accion" wire:click="resolverYa(@js($i['id']))">{{ $i['accion'] }}</button>
                                    @endif
                                </div>
                            @endforeach
                            @if (count($g['items']) > 5)
                                <div class="tq-cm-pag"><span x-text="`${pag * por + 1}–${Math.min(n, (pag + 1) * por)} de ${n}`"></span>
                                    <button type="button" x-on:click="ir(pag - 1)" x-bind:disabled="pag === 0" aria-label="Anteriores">‹</button><button type="button" x-on:click="ir(pag + 1)" x-bind:disabled="pag >= paginas - 1" aria-label="Siguientes">›</button></div>
                            @endif
                        </div>
                    @endforeach
                    @if ($hoy['hechos'] !== [])
                        <div class="tq-cm-grupo">
                            <div class="tq-cm-etiqueta"><span>Hechos hoy · {{ count($hoy['hechos']) }}</span></div>
                            @foreach (array_reverse($hoy['hechos']) as $h)
                                <div class="tq-cm-hecho" wire:key="ch-{{ $h['id'] }}" @if (in_array($h['id'], $recien, true)) data-recien @endif>
                                    <span class="tq-cm-casilla" aria-hidden="true" style="background: var(--c-oro); border-color: var(--c-oro); color: #3B2A00; cursor: default"><svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.58l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg></span>
                                    <x-filament::icon :icon="$h['icono']" class="tq-cm-ico" />
                                    <span class="tq-cm-que">{{ $h['que'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </aside>
    @endif
    <x-filament-actions::modals />
</div>
