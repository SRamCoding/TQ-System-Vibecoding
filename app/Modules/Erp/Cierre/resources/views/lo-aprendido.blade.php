{{--
    Observación 16.2.5 (MV-144): Lo aprendido. Tarjetas en dos columnas: causa, «usada N veces», título en negrita, qué
    hacer y de dónde salió. Clic: la lección entera. MV-163: el origen (todo el ciclo de la empresa).
    Observación 21.14 (MV-191): arriba el buscador y «Anotar una lección»; el origen como control segmentado (el filtro
    que manda); debajo, discretas, solo las causas de ese origen (con «Todo el ciclo», por tipo); la cuenta en una línea
    gris; ocho tarjetas por página con el pie común.
--}}
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-la-arriba { display: flex; gap: 12px; align-items: stretch; }
            .tq-la-buscar { position: relative; flex: 1; min-width: 0; }
            .tq-la-buscar svg { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; color: var(--g-tenue); }
            .tq-la-buscar input { width: 100%; height: 48px; border-radius: 12px; border: 1px solid var(--g-borde); background: var(--g-sup); color: inherit; font-size: 15px; padding: 0 18px 0 46px; box-shadow: var(--g-sombra); }
            .tq-la-buscar input:focus { outline: 2px solid var(--g-azul); outline-offset: -1px; }
            .tq-la-btn { flex: none; display: inline-flex; align-items: center; gap: 6px; border: 0; background: var(--primary-600); color: #fff; border-radius: 12px; padding: 0 18px; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; box-shadow: var(--g-sombra); }
            .tq-la-btn:hover { background: var(--primary-700); }
            .dark .tq-la-btn { background: var(--primary-500); }
            .dark .tq-la-btn:hover { background: var(--primary-600); }
            .tq-la-seg { display: flex; background: var(--g-sup); border-radius: 12px; padding: 4px; gap: 2px; box-shadow: var(--g-sombra); }
            .tq-la-seg button { flex: 1; min-width: 0; height: 38px; border: 0; border-radius: 9px; background: transparent; color: var(--g-texto); font: inherit; font-size: 13.5px; font-weight: 500; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 0 8px; }
            .tq-la-seg button em { font-style: normal; color: var(--g-suave); margin-left: 4px; font-variant-numeric: tabular-nums; }
            .tq-la-seg button:hover:not([aria-pressed="true"]) { background: color-mix(in oklab, var(--g-azul) 8%, transparent); }
            .tq-la-seg button[aria-pressed="true"] { background: var(--primary-600); color: #fff; font-weight: 600; }
            .dark .tq-la-seg button[aria-pressed="true"] { background: var(--primary-500); }
            .tq-la-seg button[aria-pressed="true"] em { color: rgb(255 255 255 / .8); }
            .tq-la-causas { display: flex; flex-direction: column; gap: 6px; }
            .tq-la-fila { display: flex; gap: 10px; align-items: baseline; }
            .tq-la-fila > .tq-g-et { flex: none; width: 92px; font-size: 10.5px; color: var(--g-tenue); }
            .tq-la-fila > div { display: flex; flex-wrap: wrap; gap: 6px; }
            .tq-la-causa { height: 26px; padding: 0 10px; border-radius: 999px; border: 1px solid var(--g-borde); background: transparent; color: var(--g-suave); font: inherit; font-size: 12.5px; cursor: pointer; white-space: nowrap; }
            .tq-la-causa em { font-style: normal; color: var(--g-tenue); margin-left: 3px; font-variant-numeric: tabular-nums; }
            .tq-la-causa:hover { border-color: color-mix(in oklab, var(--g-azul) 45%, transparent); color: var(--g-texto); }
            .tq-la-causa[aria-pressed="true"] { background: color-mix(in oklab, var(--g-azul) 14%, transparent); border-color: color-mix(in oklab, var(--g-azul) 40%, transparent); color: var(--g-azul); font-weight: 600; }
            .tq-la-causa[aria-pressed="true"] em { color: var(--g-azul); }
            .tq-la-cuenta { margin: 0; font-size: 12.5px; color: var(--g-suave); }
            .tq-la-tarjeta { gap: 6px; align-items: stretch; }
            .tq-la-tarjeta > * { min-width: 0; }
            .tq-la-tarjeta .tq-g-tarjeta-cab { align-items: center; }
            .tq-la-tarjeta .que { font-size: 13.5px; color: var(--g-texto); line-height: 1.45; }
            .tq-la-tarjeta .origen { margin-top: 6px; padding-top: 10px; border-top: 1px solid color-mix(in oklab, var(--g-texto) 12%, transparent); font-size: 12px; color: var(--g-suave); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            mark.tq-la-marca { background: color-mix(in oklab, var(--warning-300) 55%, transparent); color: inherit; border-radius: 3px; }
            @media (max-width: 900px) { .tq-la-seg { overflow-x: auto; } .tq-la-seg button { flex: none; } .tq-la-fila { flex-direction: column; gap: 4px; } }
        </style>

        <div class="tq-la-arriba">
            <div class="tq-la-buscar">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                <input type="text" wire:model.live.debounce.250ms="buscar" placeholder="Buscar lo aprendido: cámaras, plazo, municipalidad, cable…" aria-label="Buscar lo aprendido" autocomplete="off" data-esc-borra
                    x-on:keydown.escape="if ($el.value !== '') { $event.preventDefault(); $el.value = ''; $wire.set('buscar', '') }">
            </div>
            <button type="button" class="tq-la-btn" wire:click="mountAction('nueva')">
                <svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z"/></svg>
                Anotar una lección
            </button>
        </div>

        <div class="tq-la-seg" role="group" aria-label="Origen">
            <button type="button" wire:click="elegirOrigen('')" aria-pressed="{{ $origen === '' ? 'true' : 'false' }}">Todo el ciclo<em>{{ array_sum($porOrigen) }}</em></button>
            @foreach ($origenes as $k => $o)
                <button type="button" wire:click="elegirOrigen('{{ $k }}')" aria-pressed="{{ $origen === $k ? 'true' : 'false' }}">{{ $o['chip'] }}<em>{{ $porOrigen[$k] ?? 0 }}</em></button>
            @endforeach
        </div>

        @if ($filas !== [])
            <div class="tq-la-causas" role="group" aria-label="Causa">
                @foreach ($filas as $f)
                    <div class="tq-la-fila">
                        @if ($f['etiqueta'] !== '')<span class="tq-g-et">{{ $f['etiqueta'] }}</span>@endif
                        <div>
                            @foreach ($f['chips'] as $c)
                                <button type="button" class="tq-la-causa" wire:click="elegirCausa(@js($c['clave']))" aria-pressed="{{ $causa === $c['clave'] ? 'true' : 'false' }}">{{ $c['nombre'] }}<em>{{ $c['n'] }}</em></button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <p class="tq-la-cuenta">{{ $pie['total'] }} {{ $pie['total'] === 1 ? 'lección' : 'lecciones' }} · {{ $causaNombre !== '' ? 'causa: '.$causaNombre : 'las más usadas primero' }}</p>

        @if ($lecciones === [])
            <div class="tq-g-vacio">{{ $buscar !== '' ? 'No hay lecciones con «'.$buscar.'».' : 'Todavía no hay lecciones con esa causa.' }}</div>
        @endif
        <div style="display: flex; flex-direction: column; gap: 14px">
            <div class="tq-g-tarjetas">
                @foreach ($lecciones as $l)
                    <button type="button" class="tq-g-tarjeta tq-la-tarjeta" wire:key="l-{{ $l['id'] }}" wire:click="mountAction('ver', { id: {{ $l['id'] }} })">
                        <span class="tq-g-tarjeta-cab"><span class="tq-g-etiqueta">{{ $l['causa_nombre'] }}</span><small style="color: var(--g-suave)">usada {{ $l['usada'] }} {{ $l['usada'] === 1 ? 'vez' : 'veces' }}</small></span>
                        <b style="font-size: 15px">{{ \App\Modules\Nucleo\Buscador\Resaltar::en($l['titulo'], $buscar, 'tq-la-marca') }}</b>
                        <span class="que">{{ \App\Modules\Nucleo\Buscador\Resaltar::en($l['que_hacer'], $buscar, 'tq-la-marca') }}</span>
                        <span class="origen">{{ $l['origen_nombre'] }} · {{ $l['codigo'] }} · {{ $l['proyecto'] }}</span>
                    </button>
                @endforeach
            </div>
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pie])
        </div>
    </div>
</x-filament-panels::page>
