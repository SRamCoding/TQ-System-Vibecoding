{{--
    Observación 11.4.3 (MV-117, maqueta `lienzos/personas/demanda-seleccion.html`): Demanda y selección en una sola
    pantalla de tarjetas. Arriba cuatro cifras; chips por estado con su cantidad y buscador; tarjetas en dos columnas por
    urgencia, cada una una necesidad de gente con su vacante adentro y el borde del color de su estado (coral sin
    vacante, ámbar buscando, gris probable, verde cubierta). Clic: panel con la necesidad y los candidatos; doble clic:
    la ficha de la vacante.
--}}
@php
    $n = $this->necesidades();
    // MV-191: seis tarjetas por página (tres filas de dos: son altas), con el pie común.
    ['items' => $n['tarjetas'], 'pie' => $pie] = $this->paginarTarjetas($n['tarjetas'], 6, 'necesidades');
    $puede = auth()->user()?->can(\App\Modules\Erp\Personal\Services\PersonasService::PERMISO_PLANILLA) ?? false;
    $insignia = ['sin_vacante' => 'Sin pedido', 'buscando' => 'Buscando', 'probable' => 'Probable', 'cubierta' => 'Cubierta'];
@endphp
<x-filament-panels::page>
    <div class="tq-ds">
        <style>
            .tq-ds { --ds-elev: var(--tq-superficie-elevada, #fff); --ds-borde: var(--tq-borde, var(--gray-200)); --ds-suave: var(--tq-texto-suave, var(--gray-500)); --ds-neutro: color-mix(in oklab, var(--ds-suave) 14%, transparent);
                --ds-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --ds-ambar: var(--tq-ambar);
                --ds-verde: color-mix(in oklch, #2F7D4F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F7D4F)); --ds-gris: #8A8F98; display: flex; flex-direction: column; gap: 1.1rem; font-size: 0.875rem; }
            .dark .tq-ds { --ds-elev: var(--tq-superficie-elevada, #3A3731); --ds-borde: var(--tq-borde, #45413A); --ds-suave: var(--tq-texto-suave, #A8ADB4);
                --ds-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --ds-ambar: var(--tq-ambar);
                --ds-verde: color-mix(in oklch, #8FD3A5 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #8FD3A5)); --ds-gris: #A8ADB4; }
            .tq-ds-cifras { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
            @media (max-width: 900px) { .tq-ds-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
            .tq-ds-cifra-caja { background: var(--ds-neutro); border-radius: 0.6rem; padding: 0.7rem 0.9rem; }
            .tq-ds-cifra-caja span { font-size: 0.78rem; color: var(--ds-suave); }
            .tq-ds-cifra-caja b { display: block; font-size: 1.5rem; font-weight: 600; font-variant-numeric: tabular-nums; }
            .tq-ds-cifra-caja b[data-mal] { color: var(--ds-coral); }
            .tq-ds-barra-filtros { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
            .tq-ds-chip { font-size: 0.8rem; padding: 0.2rem 0.75rem; border-radius: 9999px; border: 1px solid var(--ds-borde); background: transparent; color: var(--ds-suave); cursor: pointer; white-space: nowrap; }
            .tq-ds-chip[data-activo] { color: inherit; border-color: color-mix(in oklab, currentColor 55%, transparent); font-weight: 600; }
            .tq-ds-chip:focus-visible, .tq-ds-tarjeta:focus-visible, .tq-ds-boton:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
            .tq-ds-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
            @media (max-width: 900px) { .tq-ds-rejilla { grid-template-columns: minmax(0, 1fr); } }
            .tq-ds-tarjeta { --c: var(--ds-gris); display: flex; flex-direction: column; gap: 0.65rem; padding: 0.9rem 1rem; background: var(--ds-elev); border: 1px solid var(--ds-borde);
                border-left: 3px solid var(--c); border-radius: 0.5rem; cursor: pointer; text-align: left; transition: box-shadow .15s ease; user-select: none; }
            .tq-ds-tarjeta:hover { box-shadow: 0 6px 18px rgb(0 0 0 / .08); }
            .tq-ds-tarjeta[data-estado="sin_vacante"] { --c: var(--ds-coral); }
            .tq-ds-tarjeta[data-estado="buscando"] { --c: var(--ds-ambar); }
            .tq-ds-tarjeta[data-estado="cubierta"] { --c: var(--ds-verde); }
            .tq-ds-cabeza { display: flex; gap: 0.65rem; align-items: flex-start; }
            .tq-ds-icono { width: 2.25rem; height: 2.25rem; flex: none; border-radius: 9999px; display: flex; align-items: center; justify-content: center; color: var(--c); background: color-mix(in oklab, var(--c) 14%, transparent); }
            .tq-ds-titulo { font-weight: 600; font-size: 0.95rem; }
            .tq-ds-sub { font-size: 0.78rem; color: var(--ds-suave); }
            .tq-ds-insignia { margin-left: auto; font-size: 0.75rem; padding: 0.1rem 0.6rem; border-radius: 9999px; border: 1px solid color-mix(in oklab, var(--c) 55%, transparent); color: var(--c); white-space: nowrap; }
            .tq-ds-tarjeta[data-estado="probable"] .tq-ds-insignia { color: var(--ds-suave); border-color: var(--ds-borde); }
            .tq-ds-barra { display: flex; height: 0.5rem; border-radius: 9999px; overflow: hidden; background: var(--ds-neutro); }
            .tq-ds-barra span { display: block; height: 100%; background: var(--ds-verde); transition: width .3s ease; }
            .tq-ds-fila { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; }
            .tq-ds-coral { color: var(--ds-coral); }
            .tq-ds-ambar { color: var(--ds-ambar); }
            .tq-ds-embudo { display: flex; gap: 0.35rem; flex-wrap: wrap; }
            .tq-ds-embudo span { font-size: 0.75rem; padding: 0.1rem 0.5rem; border-radius: 0.4rem; background: var(--ds-neutro); color: var(--ds-suave); }
            .tq-ds-embudo span[data-verde] { background: color-mix(in oklab, var(--ds-verde) 14%, transparent); color: var(--ds-verde); }
            .tq-ds-boton { font-size: 0.8rem; padding: 0.2rem 0.65rem; border-radius: 0.45rem; border: 1px solid var(--ds-borde); background: var(--ds-elev); color: inherit; cursor: pointer; white-space: nowrap; }
            .tq-ds-boton:hover { border-color: var(--ds-coral); color: var(--ds-coral); }
            .tq-ds-vacio { padding: 2rem; text-align: center; color: var(--ds-suave); }
            @media (prefers-reduced-motion: reduce) { .tq-ds-tarjeta, .tq-ds-barra span { transition: none; } }
        </style>

        {{-- MV-171: las cifras con el estilo de los tableros. MV-173: cada una abre su «De dónde sale». --}}
        @include('nucleo::filament.tablero.estilos')
        <div class="tq-tb" style="gap: 0"><div class="tq-tb-fila">
            <button type="button" class="tq-tb-tarjeta tq-tb-cifra" data-cifra="faltan" wire:click="mountAction('deDondeSale', { clave: 'faltan' })" @if ($n['cifras']['faltan'] > 0) data-mal @endif><span class="t">Faltan este mes</span><span class="n">{{ $n['cifras']['faltan'] }}</span></button>
            <button type="button" class="tq-tb-tarjeta tq-tb-cifra" data-cifra="faltan_90" wire:click="mountAction('deDondeSale', { clave: 'faltan_90' })"><span class="t">Faltan en 90 días</span><span class="n">{{ $n['cifras']['faltan_90'] }}</span></button>
            <button type="button" class="tq-tb-tarjeta tq-tb-cifra" data-cifra="vacantes" wire:click="mountAction('deDondeSale', { clave: 'vacantes' })"><span class="t">Pedidos abiertos</span><span class="n">{{ $n['cifras']['vacantes'] }}</span></button>
            <button type="button" class="tq-tb-tarjeta tq-tb-cifra" data-cifra="libres" wire:click="mountAction('deDondeSale', { clave: 'libres' })"><span class="t">Libres hoy</span><span class="n">{{ $n['cifras']['libres'] }}</span></button>
        </div></div>

        <div class="tq-arranque">
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar categoría o proyecto" aria-label="Buscar por categoría o proyecto" />
            </x-filament::input.wrapper>
            @include('nucleo::filament.arranque.botones')
        </div>
        <div class="tq-ds-barra-filtros">
            @foreach (\App\Modules\Erp\Personal\Services\NecesidadesService::ESTADOS as $clave => $nombre)
                <button type="button" class="tq-ds-chip" @if ($this->filtro === $clave) data-activo aria-pressed="true" @else aria-pressed="false" @endif wire:click="filtrar('{{ $clave }}')">{{ $nombre }} {{ $n['cuentas'][$clave] }}</button>
            @endforeach
        </div>

        @foreach ($n['avisos'] as $aviso)<div class="tq-ds-sub tq-ds-coral">{{ $aviso }}</div>@endforeach

        @if ($n['tarjetas'] === [])
            <div class="tq-ds-vacio">No hay necesidades con ese filtro.</div>
        @endif

        <div class="tq-ds-rejilla">
            @foreach ($n['tarjetas'] as $t)
                @php
                    $pct = $t['necesarias'] > 0 ? min(100, round($t['cubiertos'] * 100 / $t['necesarias'])) : 0;
                    $urgente = in_array($t['estado'], ['sin_vacante', 'buscando'], true) && $t['dias_para'] < 30;
                    $cuando = $t['dias_para'] < 0 ? 'desde '.$t['desde_texto'] : ($t['dias_para'] === 0 ? 'arranca hoy' : 'arranca '.$t['desde_texto'].' · en '.$t['dias_para'].' días');
                    $abrir = "mountAction('vacante', { categoria: {$t['categoria_id']}, proyecto: ".($t['proyecto_id'] ?? 'null').", cantidad: %d, desde: '%s' })";
                @endphp
                <article class="tq-ds-tarjeta" data-estado="{{ $t['estado'] }}" data-tq-fila="{{ $t['clave'] }}" wire:key="nec-{{ $t['clave'] }}" role="button" tabindex="0" aria-label="{{ $t['titulo'] }}, {{ $insignia[$t['estado']] }}"
                    x-data="{ espera: null }"
                    x-on:click="clearTimeout(espera); espera = setTimeout(() => $wire.mountAction('verNecesidad', { clave: @js($t['clave']) }), 240)"
                    x-on:dblclick="clearTimeout(espera); {{ $t['vacante_id'] && $puede ? "\$wire.mountAction('fichaVacante', { vacante: {$t['vacante_id']} })" : "\$wire.mountAction('verNecesidad', { clave: '{$t['clave']}' })" }}"
                    x-on:keydown.enter.prevent="$wire.mountAction('verNecesidad', { clave: @js($t['clave']) })">
                    <div class="tq-ds-cabeza">
                        <div class="tq-ds-icono"><x-filament::icon :icon="$t['icono']" style="width: 1.1rem; height: 1.1rem" /></div>
                        <div style="flex: 1; min-width: 0">
                            <div class="tq-ds-titulo">{{ $t['titulo'] }}</div>
                            <div class="tq-ds-sub">{{ $t['origen'] }}</div>
                        </div>
                        <span class="tq-ds-insignia">{{ $insignia[$t['estado']] }}{{ $t['estado'] === 'buscando' ? ' · '.$t['dias_abierta'].' '.($t['dias_abierta'] === 1 ? 'día' : 'días') : '' }}</span>
                    </div>
                    <div class="tq-ds-barra" aria-hidden="true"><span style="width: {{ $pct }}%"></span></div>
                    <div class="tq-ds-fila tq-ds-sub">
                        @if ($t['estado'] === 'probable')
                            <span>Si se gana</span><span>{{ $t['mes'] }}</span>
                        @else
                            <span>{{ $t['cubiertos'] }} de {{ $t['necesarias'] }} {{ $t['estado'] === 'sin_vacante' ? 'cubierto' : ($t['necesarias'] === 1 ? 'contratado' : 'contratados') }}</span>
                            <span @class(['tq-ds-coral' => $urgente && $t['estado'] === 'sin_vacante'])>{{ $t['estado'] === 'cubierta' ? 'desde '.$t['desde_texto'] : $cuando }}</span>
                        @endif
                    </div>
                    @if ($t['estado'] === 'sin_vacante')
                        <div class="tq-ds-fila">
                            <span class="tq-ds-sub">{{ $t['motivo'] }}</span>
                            @if ($puede && $t['categoria_id'])<button type="button" class="tq-ds-boton" x-on:click.stop="$wire.{{ sprintf($abrir, $t['cantidad'], $t['desde']) }}" x-on:dblclick.stop>Pedir personal</button>@endif
                        </div>
                    @elseif ($t['estado'] === 'buscando')
                        {{-- MV-121: el candidato se agrega aquí, al pedido de esta tarjeta. --}}
                        <div class="tq-ds-fila" style="align-items: center">
                        <div class="tq-ds-embudo">
                            <span>{{ $t['embudo']['postulantes'] }} {{ $t['embudo']['postulantes'] === 1 ? 'postulante' : 'postulantes' }}</span>
                            <span>{{ $t['embudo']['entrevistados'] }} {{ $t['embudo']['entrevistados'] === 1 ? 'entrevistado' : 'entrevistados' }}</span>
                            <span data-verde>{{ $t['embudo']['contratados'] }} {{ $t['embudo']['contratados'] === 1 ? 'contratado' : 'contratados' }}</span>
                        </div>
                            @if ($puede && $t['vacante_id'])<button type="button" class="tq-ds-boton" x-on:click.stop="$wire.mountAction('candidato', { vacante: {{ $t['vacante_id'] }} })" x-on:dblclick.stop>Agregar candidato</button>@endif
                        </div>
                        @if ($t['extra'] > 0)
                            <div class="tq-ds-fila">
                                <span class="tq-ds-sub tq-ds-coral">{{ $t['extra'] === 1 ? 'Falta 1 más' : 'Faltan '.$t['extra'].' más' }} sin pedir</span>
                                @if ($puede)<button type="button" class="tq-ds-boton" x-on:click.stop="$wire.{{ sprintf($abrir, $t['extra'], $t['desde_brecha'] ?? $t['desde']) }}" x-on:dblclick.stop>Pedir personal</button>@endif
                            </div>
                        @endif
                    @elseif ($t['estado'] === 'cubierta')
                        @foreach ($t['cubierta_por'] as $c)
                            <div class="tq-ds-fila tq-ds-sub">
                                <span>{{ $c['nombre'] }}{{ $c['faltan'] !== [] ? ' · habilitación incompleta' : ' · habilitado' }}</span>
                                @if ($c['faltan'] !== [])<span class="tq-ds-ambar">falta {{ implode(', ', $c['faltan']) }}</span>@endif
                            </div>
                        @endforeach
                    @endif
                </article>
            @endforeach
        </div>
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pie])
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
