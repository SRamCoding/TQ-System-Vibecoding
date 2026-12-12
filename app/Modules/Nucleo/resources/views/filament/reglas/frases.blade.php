{{--
    Observación 16.2.6 (MV-145): las reglas del negocio en frases, con sus valores en azul.
    Observación 21.15 (MV-192): una sola vista centrada. Arriba, un aviso chico solo si falta fijar algo del año; el
    buscador; los chips por tema y, discreto, «Ver como tabla» (solo quien administra el sistema). Cada regla en su
    tarjeta: el tema chico, la frase grande con sus valores en el azul de la franja, a cuántas cosas afecta hoy (gris si a
    ninguna) y al pie, tras una línea fina, el último cambio con «Historial · N» y «Cambiar». Cuatro por página.
--}}
<x-filament-panels::page>
    <div class="tq-g tq-rg-vista">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-rg-vista { max-width: 880px; width: 100%; margin: 0 auto; }
            .tq-rg-aviso { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 10px 14px; border-radius: 12px; background: color-mix(in oklab, var(--g-azul) 9%, var(--g-sup)); font-size: 13px; color: var(--g-texto); }
            .tq-rg-aviso svg { flex: none; width: 18px; height: 18px; color: var(--g-azul); }
            .tq-rg-aviso a { color: var(--g-azul); font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
            .tq-rg-aviso .ok { margin-left: auto; color: var(--g-suave); }
            .tq-rg-buscar { position: relative; }
            .tq-rg-buscar svg { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); width: 19px; height: 19px; color: var(--g-tenue); }
            .tq-rg-buscar input { width: 100%; height: 46px; border-radius: 12px; border: 1px solid var(--g-borde); background: var(--g-sup); color: inherit; font-size: 15px; padding: 0 16px 0 44px; box-shadow: var(--g-sombra); }
            .tq-rg-buscar input:focus { outline: 2px solid var(--g-azul); outline-offset: -1px; }
            .tq-rg-temas { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
            .tq-rg-tabla { position: relative; font-size: 12.5px; color: var(--g-suave); }
            .tq-rg-tabla > button { background: none; border: 0; color: inherit; font: inherit; cursor: pointer; padding: 4px 2px; }
            .tq-rg-tabla > button:hover { color: var(--g-texto); text-decoration: underline; }
            .tq-rg-tabla div { position: absolute; right: 0; top: 100%; z-index: 20; min-width: 210px; display: flex; flex-direction: column; padding: 6px; border-radius: 10px; background: var(--g-sup); box-shadow: var(--g-sombra), 0 0 0 1px var(--g-borde); }
            .tq-rg-tabla a { padding: 7px 10px; border-radius: 7px; color: var(--g-texto); font-size: 13px; }
            .tq-rg-tabla a:hover { background: color-mix(in oklab, var(--g-azul) 9%, transparent); }
            .tq-rg { display: flex; flex-direction: column; gap: 14px; }
            .tq-rg-regla { background: var(--g-sup); border: 0; border-radius: 16px; padding: 20px 24px 14px; display: flex; flex-direction: column; gap: 8px; box-shadow: var(--g-sombra); }
            .tq-rg-frase { margin: 0; font-size: 18px; line-height: 1.5; color: var(--g-texto); }
            .tq-rg-frase b { color: var(--g-azul); font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
            .tq-rg-afecta { margin: 0; font-size: 13.5px; color: var(--g-texto); }
            .tq-rg-afecta[data-nada] { color: var(--g-suave); }
            .tq-rg-pie { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 6px; padding-top: 10px; border-top: 1px solid color-mix(in oklab, var(--g-texto) 12%, transparent); font-size: 12.5px; color: var(--g-suave); }
            .tq-rg-pie { flex-wrap: nowrap; }
            .tq-rg-pie > span:first-child { flex: 1; min-width: 0; }
            .tq-rg-pie > span:last-child { flex: none; display: inline-flex; gap: 4px; }
            .tq-rg-btn { border: 0; background: transparent; color: var(--g-azul); border-radius: 8px; padding: 5px 10px; font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; }
            .tq-rg-btn:hover { background: color-mix(in oklab, var(--g-azul) 10%, transparent); }
            .tq-rg-btn[data-gris] { color: var(--g-suave); }
        </style>

        @if ($aviso)
            <div class="tq-rg-aviso" role="status">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd"/></svg>
                <span>
                    @foreach ($aviso['faltan'] as $anio => $cosas)
                        Falta fijar para {{ $anio }}:
                        @foreach ($cosas as $c)<a href="{{ $c['url'] }}">{{ $c['nombre'] }}</a>{{ $loop->last ? '' : ($loop->remaining === 1 ? ' y ' : ', ') }}@endforeach{{ $loop->last ? '' : '. ' }}
                    @endforeach
                </span>
                @foreach ($aviso['completos'] as $anio)
                    <span class="ok">{{ $anio }}: todo fijado</span>
                @endforeach
            </div>
        @endif

        <div class="tq-rg-buscar">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
            <input type="text" wire:model.live.debounce.250ms="buscar" placeholder="Buscar una regla: margen, orden de compra, saldo, SCTR…" aria-label="Buscar una regla" autocomplete="off" data-esc-borra
                x-on:keydown.escape="if ($el.value !== '') { $event.preventDefault(); $el.value = ''; $wire.set('buscar', '') }">
        </div>

        <div class="tq-rg-temas">
            <div class="tq-g-chips" role="group" aria-label="Tema">
                <button type="button" class="tq-g-chip" wire:click="elegirTema('')" aria-pressed="{{ $tema === '' ? 'true' : 'false' }}">Todas <em>· {{ $total }}</em></button>
                @foreach ($temas as $t)
                    @if (($cuentas[$t] ?? 0) > 0 || $tema === $t)
                        <button type="button" class="tq-g-chip" wire:click="elegirTema(@js($t))" aria-pressed="{{ $tema === $t ? 'true' : 'false' }}">{{ $t }} <em>· {{ $cuentas[$t] ?? 0 }}</em></button>
                    @endif
                @endforeach
            </div>
            @if ($tablas !== [])
                <span class="tq-rg-tabla" x-data="{ abierto: false }" x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">
                    <button type="button" x-on:click="abierto = ! abierto" x-bind:aria-expanded="abierto">Ver como tabla</button>
                    <div x-show="abierto" x-cloak x-transition.opacity>
                        @foreach ($tablas as $nombre => $url)<a href="{{ $url }}" wire:navigate>{{ $nombre }}</a>@endforeach
                    </div>
                </span>
            @endif
        </div>

        @if ($reglas === [])
            <div class="tq-g-vacio">{{ $buscar !== '' ? 'Ninguna regla habla de «'.$buscar.'».' : 'No hay reglas con ese tema.' }}</div>
        @endif
        <div class="tq-rg">
            @foreach ($reglas as $r)
                <article class="tq-rg-regla" wire:key="r-{{ $r['clave'] }}">
                    <span class="tq-g-et">{{ $r['tema'] }}</span>
                    <p class="tq-rg-frase">{!! $r['frase'] !!}</p>
                    @if ($r['afecta'])<p class="tq-rg-afecta" @if ($r['afecta_nada']) data-nada @endif>{{ $r['afecta'] }}</p>@endif
                    <div class="tq-rg-pie">
                        <span>@if ($r['ultimo'])Cambió {{ $r['ultimo']['quien'] }} el {{ $r['ultimo']['cuando'] }} · antes {{ $r['ultimo']['antes_fmt'] }}@if ($r['ultimo']['motivo']) · «{{ $r['ultimo']['motivo'] }}»@endif @else Sin cambios desde que se creó @endif</span>
                        <span>
                            @if ($r['cambios'] > 0)<button type="button" class="tq-rg-btn" data-gris wire:click="mountAction('historial', { clave: '{{ $r['clave'] }}' })">Historial · {{ $r['cambios'] }}</button>@endif
                            @if ($puede)<button type="button" class="tq-rg-btn" wire:click="mountAction('cambiar', { clave: '{{ $r['clave'] }}' })">Cambiar</button>@endif
                        </span>
                    </div>
                </article>
            @endforeach
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pie])
        </div>
    </div>
</x-filament-panels::page>
