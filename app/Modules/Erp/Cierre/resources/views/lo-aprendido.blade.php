{{--
    Observación 16.2.5 (MV-144): Lo aprendido. Buscador grande, chips por causa con su cantidad y tarjetas en dos
    columnas: causa, «usada N veces», título en negrita, qué hacer y de dónde salió. Clic: la lección entera.
    MV-163: arriba, los chips por origen (Proyectos · Oportunidades · Licitaciones · Compras · Postventa).
--}}
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-la-buscar { position: relative; }
            .tq-la-buscar svg { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 22px; height: 22px; color: var(--g-tenue); }
            .tq-la-buscar input { width: 100%; height: 54px; border-radius: 14px; border: 1px solid var(--g-borde); background: var(--g-sup); color: inherit; font-size: 17px; padding: 0 18px 0 50px; box-shadow: var(--g-sombra); }
            .tq-la-buscar input:focus { outline: 2px solid var(--g-azul); outline-offset: -1px; }
            .tq-la-cab { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; align-items: center; }
            .tq-la-btn { border: 1px solid var(--g-texto); background: var(--g-texto); color: var(--g-sup); border-radius: 10px; padding: 8px 14px; font: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer; }
            .tq-la-tarjeta .que { font-size: 13.5px; color: var(--g-texto); }
            .tq-la-tarjeta .origen { font-size: 12px; color: var(--g-suave); }
            mark.tq-la-marca { background: color-mix(in oklab, var(--warning-300) 55%, transparent); color: inherit; border-radius: 3px; }
        </style>
        <div class="tq-la-buscar">
            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
            <input type="text" wire:model.live.debounce.250ms="buscar" placeholder="Buscar lo aprendido: cámaras, plazo, municipalidad, cable…" aria-label="Buscar lo aprendido" autocomplete="off" data-esc-borra
                x-on:keydown.escape="if ($el.value !== '') { $event.preventDefault(); $el.value = ''; $wire.set('buscar', '') }">
        </div>
        <div class="tq-g-chips" role="group" aria-label="Origen">
            <button type="button" class="tq-g-chip" wire:click="elegirOrigen('')" aria-pressed="{{ $origen === '' ? 'true' : 'false' }}">Todo el ciclo <em>· {{ array_sum($porOrigen) }}</em></button>
            @foreach ($origenes as $k => $o)
                <button type="button" class="tq-g-chip" wire:click="elegirOrigen('{{ $k }}')" aria-pressed="{{ $origen === $k ? 'true' : 'false' }}">{{ $o['chip'] }} <em>· {{ $porOrigen[$k] ?? 0 }}</em></button>
            @endforeach
        </div>
        <div class="tq-la-cab">
            <div class="tq-g-chips" role="group" aria-label="Causa">
                <button type="button" class="tq-g-chip" wire:click="$set('causa', '')" aria-pressed="{{ $causa === '' ? 'true' : 'false' }}">Todas <em>· {{ array_sum($cuentas) }}</em></button>
                @foreach ($causas as $k => $n)
                    @if (($cuentas[$k] ?? 0) > 0 || $causa === $k)
                        <button type="button" class="tq-g-chip" wire:click="elegirCausa('{{ $k }}')" aria-pressed="{{ $causa === $k ? 'true' : 'false' }}">{{ $n }} <em>· {{ $cuentas[$k] ?? 0 }}</em></button>
                    @endif
                @endforeach
            </div>
            <button type="button" class="tq-la-btn" wire:click="mountAction('nueva')">+ Anotar una lección</button>
        </div>
        @if ($lecciones === [])
            <div class="tq-g-vacio">{{ $buscar !== '' ? 'No hay lecciones con «'.$buscar.'».' : 'Todavía no hay lecciones con esa causa.' }}</div>
        @endif
        <div class="tq-g-tarjetas">
            @foreach ($lecciones as $l)
                <button type="button" class="tq-g-tarjeta tq-la-tarjeta" wire:key="l-{{ $l['id'] }}" wire:click="mountAction('ver', { id: {{ $l['id'] }} })">
                    <span class="tq-g-tarjeta-cab"><span class="tq-g-etiqueta">{{ $l['causa_nombre'] }}</span><small style="color: var(--g-suave)">usada {{ $l['usada'] }} {{ $l['usada'] === 1 ? 'vez' : 'veces' }}</small></span>
                    <b style="font-size: 15px">{{ \App\Modules\Nucleo\Buscador\Resaltar::en($l['titulo'], $buscar, 'tq-la-marca') }}</b>
                    <span class="que">{{ \App\Modules\Nucleo\Buscador\Resaltar::en($l['que_hacer'], $buscar, 'tq-la-marca') }}</span>
                    <span class="origen">{{ $l['origen_nombre'] }} · {{ $l['codigo'] }} · {{ \Illuminate\Support\Str::limit($l['proyecto'], 50) }}{{ $l['linea'] ? ' · '.$l['linea'] : '' }}{{ $l['entidad'] ? ' · '.$l['entidad'] : '' }}</span>
                </button>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
