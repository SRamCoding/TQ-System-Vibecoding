{{--
    Observación 22.7 (MV-199): Personal en proyectos mirado desde el proyecto (reemplaza las tarjetas por persona de
    MV-067 y las pestañas Asignación · Tareo). Arriba el cambio de vista «Personas · Tareo»; a la izquierda la columna de
    filtros (regla: los filtros verticales van siempre a la izquierda); a la derecha la cabecera del proyecto elegido con
    sus cuatro cifras (cada una con su «De dónde sale») y, debajo, las tarjetas de su gente (dos columnas, páginas de
    MV-191) o la cuadrícula del tareo de esa semana. Todo en la dirección: un enlace abre la misma vista filtrada.
--}}
@php
    $d = $this->datos();
    $c = $d['cabecera'];
    $S = \App\Modules\Erp\Personal\Services\PersonalEnProyectosService::class;
    $soles = fn ($m): string => 'S/ '.number_format((float) $m, 2);
    $tareo = $this->vista === 'tareo';
    ['items' => $tarjetas, 'pie' => $pie] = $this->paginarTarjetas($d['tarjetas'], 'personas');
    $semanas = $d['semanas'];
    if ($tareo) {
        array_unshift($semanas, $semanas[0]->subWeek());
    }
    $hayFiltros = $this->proyecto !== null || $this->avisos !== [] || $this->categorias !== [] || $this->estados !== [] || $this->buscar !== '' || ! $d['lunes']->equalTo($d['semanas'][0]);
@endphp
<x-filament-panels::page>
    <div class="tq-pe">
        <style>
            .tq-pe { --tq-pe-sup: var(--tq-superficie, #fff); --tq-pe-elev: var(--tq-superficie-elevada, #fff); --tq-pe-borde: var(--tq-borde, var(--gray-200)); --tq-pe-suave: var(--tq-texto-suave, var(--gray-500));
                --tq-pe-acento: var(--primary-600); --tq-pe-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --tq-pe-ambar: var(--tq-ambar, #B7791F); --tq-pe-verde: var(--success-600);
                display: flex; flex-direction: column; gap: 1rem; }
            .dark .tq-pe { --tq-pe-sup: var(--tq-superficie, #33302B); --tq-pe-elev: var(--tq-superficie-elevada, #3A3731); --tq-pe-borde: var(--tq-borde, #45413A); --tq-pe-suave: var(--tq-texto-suave, #A8ADB4);
                --tq-pe-acento: var(--primary-400); --tq-pe-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --tq-pe-verde: var(--success-400); }
            .tq-pe-vista { display: inline-flex; align-self: flex-start; padding: 3px; border-radius: 0.7rem; background: var(--tq-pe-sup); border: 1px solid var(--tq-pe-borde); }
            .tq-pe-vista button { padding: 0.35rem 0.9rem; border-radius: 0.55rem; font-size: 0.82rem; font-weight: 500; color: var(--tq-pe-suave); }
            .tq-pe-vista button[aria-selected="true"] { background: color-mix(in oklab, var(--tq-pe-acento) 14%, transparent); color: var(--tq-pe-acento); font-weight: 650; }
            .tq-pe-cuerpo { display: grid; grid-template-columns: 16.5rem minmax(0, 1fr); gap: 1.25rem; align-items: start; }
            @media (max-width: 1023px) { .tq-pe-cuerpo { grid-template-columns: minmax(0, 1fr); } }
            .tq-pe-filtros { position: sticky; top: var(--tq-techo, 5rem); display: flex; flex-direction: column; gap: 1.1rem; padding: 1rem; border-radius: 0.9rem; background: var(--tq-pe-sup); border: 1px solid var(--tq-pe-borde); }
            .tq-pe-filtros-cab { display: flex; justify-content: space-between; align-items: baseline; font-size: 0.85rem; font-weight: 600; }
            .tq-pe-limpiar { font-size: 0.75rem; font-weight: 500; color: var(--tq-pe-acento); }
            .tq-pe-limpiar:disabled { color: var(--tq-pe-suave); opacity: .6; cursor: default; }
            .tq-pe-grupo { display: flex; flex-direction: column; gap: 0.15rem; }
            .tq-pe-grupo h3 { margin-bottom: 0.3rem; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--tq-pe-suave); }
            .tq-pe-proy { display: flex; gap: 0.55rem; align-items: flex-start; width: 100%; padding: 0.4rem 0.5rem; border-radius: 0.5rem; text-align: left; }
            .tq-pe-proy:hover { background: color-mix(in oklab, var(--tq-pe-acento) 6%, transparent); }
            .tq-pe-proy[aria-checked="true"] { background: color-mix(in oklab, var(--tq-pe-acento) 12%, transparent); }
            .tq-pe-radio { flex: none; margin-top: 0.2rem; width: 0.8rem; height: 0.8rem; border-radius: 9999px; border: 2px solid var(--gray-400); }
            .tq-pe-proy[aria-checked="true"] .tq-pe-radio, .tq-pe-op[aria-checked="true"] .tq-pe-radio { border-color: var(--tq-pe-acento); background: var(--tq-pe-acento); box-shadow: inset 0 0 0 2px var(--tq-pe-sup); }
            .tq-pe-proy-t { flex: 1; min-width: 0; font-size: 0.8rem; line-height: 1.3; }
            .tq-pe-proy-t small { display: block; font-size: 0.68rem; margin-top: 0.1rem; color: var(--tq-pe-suave); }
            .tq-pe-proy-t small[data-tono="coral"] { color: var(--tq-pe-coral); }
            .tq-pe-proy-t small[data-tono="ambar"] { color: var(--tq-pe-ambar); }
            .tq-pe-proy-t small[data-tono="acento"] { color: var(--tq-pe-acento); }
            .tq-pe-n { margin-inline-start: auto; font-size: 0.72rem; font-variant-numeric: tabular-nums; color: var(--tq-pe-suave); }
            .tq-pe-op { display: flex; align-items: center; gap: 0.5rem; width: 100%; padding: 0.2rem 0; font-size: 0.8rem; text-align: left; }
            .tq-pe-op.tq-cero { color: var(--tq-pe-suave); }
            .tq-pe-check { flex: none; width: 0.85rem; height: 0.85rem; border-radius: 0.25rem; border: 1.5px solid var(--gray-400); display: inline-flex; align-items: center; justify-content: center; }
            .tq-pe-op[aria-checked="true"] .tq-pe-check { border-color: var(--tq-pe-acento); background: var(--tq-pe-acento); }
            .tq-pe-op[aria-checked="true"] .tq-pe-check::after { content: ''; width: 0.35rem; height: 0.2rem; border: solid white; border-width: 0 0 2px 2px; transform: rotate(-45deg) translate(1px, -1px); }
            .tq-pe-punto { flex: none; width: 0.45rem; height: 0.45rem; border-radius: 9999px; }
            /* La cabecera del proyecto: raya del acento arriba, cuatro cifras que se presionan. */
            .tq-pe-cab { display: flex; flex-direction: column; gap: 0.9rem; padding: 1.1rem 1.25rem; border-radius: 1rem; background: var(--tq-pe-sup); border: 1px solid var(--tq-pe-borde); border-top: 3px solid var(--tq-pe-acento); }
            .tq-pe-cab-fila { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.75rem; align-items: flex-start; }
            .tq-pe-cab-sup { font-size: 0.72rem; color: var(--tq-pe-suave); }
            .tq-pe-cab-sup code { font-family: ui-monospace, monospace; color: inherit; font-weight: 600; }
            .tq-pe-cab-sup a { color: var(--tq-pe-acento); font-weight: 500; }
            .tq-pe-cab h2 { margin-top: 0.2rem; font-size: 1.3rem; font-weight: 600; line-height: 1.25; }
            .tq-pe-cab-sub { margin-top: 0.2rem; font-size: 0.78rem; color: var(--tq-pe-suave); }
            .tq-pe-verde { color: var(--tq-pe-verde); }
            .tq-pe-semana { text-align: right; font-size: 0.78rem; color: var(--tq-pe-suave); font-variant-numeric: tabular-nums; }
            .tq-pe-plazo { margin-top: 0.4rem; display: flex; align-items: center; gap: 0.5rem; justify-content: flex-end; }
            .tq-pe-plazo i { display: inline-block; width: 7.5rem; height: 0.3rem; border-radius: 9999px; background: color-mix(in oklab, var(--tq-pe-suave) 25%, transparent); overflow: hidden; }
            .tq-pe-plazo i b { display: block; height: 100%; background: var(--tq-pe-acento); }
            .tq-pe-cifras { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.6rem; }
            @media (max-width: 900px) { .tq-pe-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
            .tq-pe-cifra { display: flex; flex-direction: column; gap: 0.15rem; padding: 0.7rem 0.85rem; border-radius: 0.75rem; text-align: left; background: var(--tq-pe-elev); border: 1px solid var(--tq-pe-borde); transition: box-shadow .15s ease; }
            .tq-pe-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--tq-pe-acento) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); }
            .tq-pe-cifra:focus-visible { outline: 2px solid var(--tq-pe-acento); outline-offset: 2px; }
            .tq-pe-cifra span { font-size: 0.72rem; color: var(--tq-pe-suave); }
            .tq-pe-cifra b { font-size: 1.3rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
            .tq-pe-cifra small { font-size: 0.68rem; color: var(--tq-pe-suave); font-variant-numeric: tabular-nums; }
            .tq-pe-coral { color: var(--tq-pe-coral) !important; }
            /* Las tarjetas de las personas. */
            .tq-pe-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.9rem; }
            @media (max-width: 900px) { .tq-pe-rejilla { grid-template-columns: minmax(0, 1fr); } }
            .tq-pe-tarjeta { display: flex; flex-direction: column; gap: 0.75rem; padding: 1rem 1.1rem; border-radius: 1rem; background: var(--tq-pe-sup); border: 1px solid var(--tq-pe-borde); text-align: left; cursor: pointer; transition: box-shadow .15s ease, transform .15s ease; }
            .tq-pe-tarjeta:hover { box-shadow: 0 8px 20px -6px color-mix(in oklab, var(--tq-pe-acento) 35%, transparent); transform: translateY(-1px); }
            .tq-pe-tarjeta:focus-visible { outline: 2px solid var(--tq-pe-acento); outline-offset: 2px; }
            .tq-pe-t-cab { display: flex; gap: 0.75rem; align-items: center; }
            .tq-pe-t-nom { font-size: 0.9rem; font-weight: 600; line-height: 1.25; }
            .tq-pe-t-sub { font-size: 0.72rem; color: var(--tq-pe-suave); margin-top: 0.1rem; }
            .tq-pe-t-hab { font-size: 0.72rem; margin-top: 0.1rem; }
            .tq-pe-t-hab[data-tono="verde"] { color: var(--tq-pe-verde); }
            .tq-pe-t-hab[data-tono="ambar"] { color: var(--tq-pe-ambar); }
            .tq-pe-t-hab[data-tono="coral"] { color: var(--tq-pe-coral); }
            .tq-pe-t-pct { margin-inline-start: auto; text-align: right; line-height: 1; }
            .tq-pe-t-pct b { display: block; font-size: 1.4rem; font-weight: 650; color: var(--tq-pe-acento); font-variant-numeric: tabular-nums; }
            .tq-pe-t-pct b[data-cero] { color: var(--tq-pe-suave); }
            .tq-pe-t-pct span { display: block; margin-top: 0.2rem; font-size: 0.66rem; color: var(--tq-pe-suave); white-space: nowrap; }
            .tq-pe-sems { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.4rem; }
            .tq-pe-sem { display: flex; flex-direction: column; gap: 0.2rem; font-size: 0.66rem; color: var(--tq-pe-suave); font-variant-numeric: tabular-nums; }
            .tq-pe-sem i { display: block; height: 0.3rem; border-radius: 9999px; background: color-mix(in oklab, var(--tq-pe-suave) 22%, transparent); overflow: hidden; }
            .tq-pe-sem i b { display: block; height: 100%; background: var(--tq-pe-acento); }
            .tq-pe-sem[data-tono="libre"] i b { background: var(--gray-400); }
            .tq-pe-sem[data-tono="sobre"] i b { background: var(--tq-pe-coral); }
            .tq-pe-sem[data-tono="sobre"] em { color: var(--tq-pe-coral); font-weight: 600; }
            .tq-pe-sem em { font-style: normal; }
            .tq-pe-t-pie { display: flex; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap; padding-top: 0.55rem; border-top: 1px solid var(--tq-pe-borde); font-size: 0.72rem; color: var(--tq-pe-suave); }
            .tq-pe-t-pie span:first-child { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 55%; }
            .tq-pe-vacio { padding: 2rem; text-align: center; color: var(--tq-pe-suave); border-radius: 1rem; border: 1px dashed var(--tq-pe-borde); }
            .tq-pe-verpor { display: flex; align-items: center; gap: 0.6rem; font-size: 0.82rem; color: var(--tq-pe-suave); }
            .tq-pe-seg { display: inline-flex; padding: 3px; border-radius: 0.6rem; background: var(--tq-pe-sup); border: 1px solid var(--tq-pe-borde); }
            .tq-pe-seg button { padding: 0.25rem 0.75rem; border-radius: 0.45rem; font-size: 0.8rem; color: var(--tq-pe-suave); }
            .tq-pe-seg button[aria-pressed="true"] { background: color-mix(in oklab, var(--tq-pe-acento) 14%, transparent); color: var(--tq-pe-acento); font-weight: 600; }
            .tq-pe-celular { display: none; }
            @media (max-width: 640px) { .tq-pe-celular { display: inline-block; } }
            @media (prefers-reduced-motion: reduce) { .tq-pe-tarjeta, .tq-pe-cifra { transition: none; transform: none !important; } }
        </style>

        <div class="tq-pe-vista" role="tablist" aria-label="Vista">
            <button type="button" role="tab" aria-selected="{{ $tareo ? 'false' : 'true' }}" wire:click="cambiarVista('personas')">Personas</button>
            <button type="button" role="tab" aria-selected="{{ $tareo ? 'true' : 'false' }}" wire:click="cambiarVista('tareo')">Tareo</button>
        </div>

        <div class="tq-pe-cuerpo">
            <aside class="tq-pe-filtros" aria-label="Filtros">
                <div class="tq-pe-filtros-cab"><span>Filtros</span><button type="button" class="tq-pe-limpiar" wire:click="limpiar" @disabled(! $hayFiltros)>Limpiar</button></div>
                <div class="tq-pe-grupo" role="radiogroup" aria-label="Proyecto">
                    <h3>Proyecto</h3>
                    <button type="button" class="tq-pe-proy" role="radio" aria-checked="{{ $this->proyecto === null ? 'true' : 'false' }}" wire:click="elegirProyecto(null)">
                        <span class="tq-pe-radio"></span>
                        <span class="tq-pe-proy-t">Todos los proyectos<small>{{ collect(\App\Modules\Erp\Personal\Services\PersonalEnProyectosService::ESTADOS)->only($d['estados'])->map(fn ($e) => mb_strtolower($e))->join(', ', ' y ') }}</small></span>
                        <span class="tq-pe-n">{{ $d['todos'] }}</span>
                    </button>
                    @foreach ($d['proyectos'] as $p)
                        <button type="button" class="tq-pe-proy" role="radio" aria-checked="{{ $this->proyecto === $p['id'] ? 'true' : 'false' }}" wire:click="elegirProyecto({{ $p['id'] }})" wire:key="fp-{{ $p['id'] }}" title="{{ $p['completo'] }}">
                            <span class="tq-pe-radio"></span>
                            <span class="tq-pe-proy-t">{{ $p['nombre'] }}<small @if ($p['tono']) data-tono="{{ $p['tono'] }}" @endif>{{ $p['codigo'] }}@if ($p['nota']) · {{ $p['nota'] }}@endif</small></span>
                            <span class="tq-pe-n">{{ $p['n'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="tq-pe-grupo" role="radiogroup" aria-label="Semana">
                    <h3>Semana</h3>
                    @foreach ($semanas as $i => $l)
                        @php $esta = $l->equalTo($d['semanas'][0]); @endphp
                        <button type="button" class="tq-pe-op" role="radio" aria-checked="{{ $l->equalTo($d['lunes']) ? 'true' : 'false' }}" wire:click="elegirSemana('{{ $l->toDateString() }}')">
                            <span class="tq-pe-radio" style="margin-top: 0"></span>Sem {{ str_pad((string) $l->isoWeek(), 2, '0', STR_PAD_LEFT) }} · {{ $esta ? 'esta semana' : ($l->lt($d['semanas'][0]) ? 'la pasada' : $l->format('d/m')) }}
                        </button>
                    @endforeach
                </div>

                @if (! $tareo)
                    <div class="tq-pe-grupo">
                        <h3>Avisos</h3>
                        @foreach ($S::AVISOS as $k => [$t, $tono])
                            <button type="button" @class(['tq-pe-op', 'tq-cero' => $d['cuentaAvisos'][$k] === 0]) role="checkbox" aria-checked="{{ in_array($k, $this->avisos, true) ? 'true' : 'false' }}" wire:click="alternar('avisos', '{{ $k }}')">
                                <span class="tq-pe-check"></span><span class="tq-pe-punto" style="background: var(--tq-pe-{{ $tono }})"></span>{{ $t }}<span class="tq-pe-n">{{ $d['cuentaAvisos'][$k] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="tq-pe-grupo">
                        <h3>Categoría</h3>
                        @forelse ($d['categorias'] as $id => $k)
                            <button type="button" class="tq-pe-op" role="checkbox" aria-checked="{{ in_array((string) $id, $this->categorias, true) ? 'true' : 'false' }}" wire:click="alternar('categorias', '{{ $id }}')" wire:key="fc-{{ $id }}">
                                <span class="tq-pe-check"></span>{{ $k['nombre'] }}<span class="tq-pe-n">{{ $k['n'] }}</span>
                            </button>
                        @empty
                            <span class="tq-pe-op tq-cero">Nadie en este proyecto</span>
                        @endforelse
                    </div>
                @endif

                <div class="tq-pe-grupo">
                    <h3>Estado del proyecto</h3>
                    @foreach ($S::ESTADOS as $k => $t)
                        <button type="button" @class(['tq-pe-op', 'tq-cero' => $d['cuentaEstados'][$k] === 0]) role="checkbox" aria-checked="{{ in_array($k, $d['estados'], true) ? 'true' : 'false' }}" wire:click="alternar('estados', '{{ $k }}')">
                            <span class="tq-pe-check"></span>{{ $t }}<span class="tq-pe-n">{{ $d['cuentaEstados'][$k] }}</span>
                        </button>
                    @endforeach
                </div>
            </aside>

            <section style="display: flex; flex-direction: column; gap: 1rem; min-width: 0">
                {{-- MV-219: el buscador y los botones, al mismo techo que los filtros. --}}
                <div class="tq-arranque">
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar persona" aria-label="Buscar persona" />
                    </x-filament::input.wrapper>
                    @include('nucleo::filament.arranque.botones')
                </div>
                {{-- La cabecera: el proyecto elegido o el resumen de todos; se queda en las dos vistas. --}}
                <div class="tq-pe-cab">
                    <div class="tq-pe-cab-fila">
                        <div style="min-width: 0; flex: 1 1 28rem">
                            @if ($c['todos'])
                                <div class="tq-pe-cab-sup">{{ $c['sub'] }}</div>
                                <h2>{{ $c['titulo'] }}</h2>
                            @else
                                <div class="tq-pe-cab-sup">
                                    <code>{{ $c['codigo'] }}</code> · {{ $c['cliente'] }}
                                    @if ($c['contrato'])· <a href="{{ \App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages\VerContrato::getUrl(['record' => $c['contrato']['id']]) }}" wire:navigate>{{ $c['contrato']['codigo'] }} ›</a>@endif
                                </div>
                                <h2>{{ $c['titulo'] }}</h2>
                                <div class="tq-pe-cab-sub">Jefe de proyecto: {{ $c['jefe'] }} · <span @class(['tq-pe-verde' => $c['estado_codigo'] === 'en_ejecucion'])>{{ $c['estado'] }}</span>@if ($c['linea']) · {{ $c['linea'] }}@endif</div>
                            @endif
                        </div>
                        <div class="tq-pe-semana">
                            {{ $c['semana'] }}
                            @unless ($c['todos'])
                                <div class="tq-pe-plazo"><i><b style="width: {{ $c['plazo'] }}%"></b></i>plazo {{ $c['plazo'] }} %</div>
                            @endunless
                        </div>
                    </div>
                    <div class="tq-pe-cifras">
                        <button type="button" class="tq-pe-cifra" wire:click="mountAction('deDondeSale', { clave: 'personas' })"><span>Personas esta semana</span><b>{{ $c['personas'] }}</b></button>
                        <button type="button" class="tq-pe-cifra" wire:click="mountAction('deDondeSale', { clave: 'horas' })"><span>Horas asignadas</span><b>{{ $c['horas'] }} h</b></button>
                        <button type="button" class="tq-pe-cifra" wire:click="mountAction('deDondeSale', { clave: 'tareado' })">
                            <span>Tareado la semana pasada</span>
                            <b @class(['tq-pe-coral' => $c['pasada_mal']])>{{ $c['pasada_pct'] === null ? '—' : $c['pasada_pct'].' %' }}</b>
                            <small>{{ $c['pasada_texto'] }}</small>
                        </button>
                        <button type="button" class="tq-pe-cifra" wire:click="mountAction('deDondeSale', { clave: 'mano' })">
                            <span>Mano de obra</span>
                            <b>{{ $soles($c['gastado']) }}</b>
                            <small>de {{ $soles($c['presupuestado']) }} presupuestado · {{ $soles($c['mes']) }} este mes</small>
                        </button>
                    </div>
                </div>

                @if (! $tareo)
                    @if ($tarjetas === [])
                        <div class="tq-pe-vacio">{{ $d['personasBase'] === [] ? ($this->buscar !== '' ? 'Nadie con ese nombre.' : 'Nadie asignado a este proyecto en estas cuatro semanas.') : 'Nadie cumple los filtros.' }}</div>
                    @else
                        <div class="tq-pe-rejilla">
                            @foreach ($tarjetas as $t)
                                <article class="tq-pe-tarjeta" data-tq-fila="persona-{{ $t['id'] }}" wire:key="persona-{{ $t['id'] }}" role="button" tabindex="0" aria-label="{{ $t['nombres'] }}: abrir su ficha"
                                    wire:click="mountAction('ficha', { id: {{ $t['id'] }} })" x-on:keydown.enter.prevent="$wire.mountAction('ficha', { id: {{ $t['id'] }} })">
                                    <div class="tq-pe-t-cab">
                                        @include('personal::avatar', ['a' => $t['avatar'], 'tam' => 44])
                                        <div style="min-width: 0">
                                            <div class="tq-pe-t-nom">{{ $t['nombres'] }}</div>
                                            <div class="tq-pe-t-sub">{{ $t['categoria'] }} · {{ $t['vinculo'] }}</div>
                                            <div class="tq-pe-t-hab" data-tono="{{ $t['hab_tono'] }}">{{ $t['hab'] }}</div>
                                        </div>
                                        <div class="tq-pe-t-pct"><b @if ($t['pct'] === 0) data-cero @endif>{{ $t['pct'] }} %</b><span>{{ $c['todos'] ? 'asignado esta semana' : 'aquí esta semana' }}</span></div>
                                    </div>
                                    <div class="tq-pe-sems">
                                        @foreach ($t['semanas'] as $s)
                                            <span class="tq-pe-sem" data-tono="{{ $s['tono'] }}"><span>{{ $s['etiqueta'] }}</span><i><b style="width: {{ min(100, $s['total']) }}%"></b></i><em>{{ $s['total'] }} %</em></span>
                                        @endforeach
                                    </div>
                                    <div class="tq-pe-t-pie">
                                        <span title="{{ $t['pie'] }}">{{ $t['pie'] }}</span>
                                        <span @class(['tq-pe-coral' => $t['pasada_tono'] === 'coral'])>{{ $t['pasada'] }}</span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                    @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pie])
                @else
                    <div class="tq-pe-verpor">
                        Ver por
                        <span class="tq-pe-seg" role="group" aria-label="Ver por">
                            <button type="button" aria-pressed="{{ $this->agrupar === 'persona' ? 'true' : 'false' }}" wire:click="poner('agrupar', 'persona')">Persona</button>
                            <button type="button" aria-pressed="{{ $this->agrupar === 'partida' ? 'true' : 'false' }}" wire:click="poner('agrupar', 'partida')">Partida</button>
                            <button type="button" class="tq-pe-celular" aria-pressed="{{ $this->agrupar === 'hoy' ? 'true' : 'false' }}" wire:click="poner('agrupar', 'hoy')">Hoy</button>
                        </span>
                    </div>
                    @php $grillas = $this->tareos(); @endphp
                    @forelse ($grillas as $g)
                        @include('personal::tareo.cuadricula', ['g' => $g, 'multi' => $this->proyecto === null])
                    @empty
                        <div class="tq-pe-vacio">Ningún proyecto tiene gente asignada esa semana.</div>
                    @endforelse
                @endif
            </section>
        </div>
    </div>
</x-filament-panels::page>
