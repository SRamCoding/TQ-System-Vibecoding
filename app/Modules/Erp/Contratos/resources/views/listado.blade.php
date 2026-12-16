{{--
    Observación 6.11 (ficha t2-contratos): los contratos en tarjetas que avisan antes. Arriba, el selector de vista
    (Contratos · Calendario de vencimientos) y las cinco cifras. Observación 22.2 (MV-194): a la izquierda, la columna de
    filtros con casillas y cantidades (Estado, Avisos, Línea de solución, Cliente, Año) y «Limpiar»; a la derecha, el
    buscador y el orden arriba de las hojas, en grupos (Por completar, En curso, Culminados, Anulados) en dos columnas.
    Un clic en una hoja abre su ficha completa en la ventana al centro (`/contratos/{id}`).
--}}
@php
    $d = $this->datos();
    $soles = fn ($m): string => 'S/ '.number_format((float) $m, 2);
    $nombresGrupo = ['por_completar' => 'Por completar', 'vigentes' => 'En curso', 'culminados' => 'Culminados', 'anulados' => 'Anulados'];
    $bloques = $d['agrupar'] ? collect($d['tarjetas'])->groupBy('grupo', preserveKeys: false)->all() : ['' => $d['tarjetas']];
    $o = $d['opciones'];
@endphp
<x-filament-panels::page>
    <div class="tq-ct">
        <style>
            .tq-ct { --tq-ct-sup: var(--tq-superficie, #fff); --tq-ct-elev: var(--tq-superficie-elevada, #fff); --tq-ct-borde: var(--tq-borde, var(--gray-200)); --tq-ct-suave: var(--tq-texto-suave, var(--gray-500));
                --tq-ct-acento: var(--tq-franja-misionales, #0790A8); --tq-ct-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --tq-ct-ambar: var(--tq-ambar); --tq-ct-verde: var(--success-500);
                display: flex; flex-direction: column; gap: 1rem; }
            .dark .tq-ct { --tq-ct-sup: var(--tq-superficie, #33302B); --tq-ct-elev: var(--tq-superficie-elevada, #3A3731); --tq-ct-borde: var(--tq-borde, #45413A); --tq-ct-suave: var(--tq-texto-suave, #A8ADB4);
                --tq-ct-acento: var(--tq-franja-misionales, #7FE9FF); --tq-ct-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); }
            .tq-ct-coral { color: var(--tq-ct-coral); font-weight: 600; }
            .tq-ct-ambar { color: var(--tq-ct-ambar); font-weight: 600; }
            .tq-ct-suave { color: var(--tq-ct-suave); }
            .tq-ct-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 0.75rem; }
            .tq-ct-cifra { padding: 0.75rem 1rem; border-radius: 0.75rem; background: var(--tq-ct-sup); border: 1px solid var(--tq-ct-borde); }
            button.tq-ct-cifra { display: flex; flex-direction: column; text-align: left; font: inherit; color: inherit; cursor: pointer; transition: box-shadow .15s ease; }
            button.tq-ct-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); }
            button.tq-ct-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
            .tq-ct-cifra-titulo { font-size: 0.8rem; font-weight: 600; color: var(--tq-ct-suave); }
            .tq-ct-cifra-valor { font-size: 1.375rem; font-weight: 600; line-height: 1.875rem; font-variant-numeric: tabular-nums; }
            .tq-ct-codigo { font-family: ui-monospace, monospace; font-size: 0.8rem; }
            .tq-ct-monto { font-family: ui-monospace, monospace; font-size: 16px; font-weight: 600; white-space: nowrap; }
            .tq-ct-objeto { font-size: 14px; margin-top: 2px; }
            .tq-ct-penalidad { font-family: ui-monospace, monospace; font-size: 11px; }
            .tq-ct-hoja .tq-ct-hito { background: var(--tq-hoja-papel); }
            .tq-ct-hoja .tq-ct-barra-fila { font-size: 11px; grid-template-columns: 3rem minmax(0, 1fr); }
            .tq-ct-cuerpo { display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.5rem; align-items: start; }
            @media (max-width: 1023px) { .tq-ct-cuerpo { grid-template-columns: minmax(0, 1fr); } }
            .tq-ct-filtros { position: sticky; top: var(--tq-techo, 5rem); display: flex; flex-direction: column; gap: 1.25rem; }
            .tq-ct-filtros-cabeza { display: flex; justify-content: space-between; align-items: center; font-weight: 600; }
            .tq-ct-filtros h3 { margin-bottom: 0.4rem; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--gray-500); }
            .tq-ct-op { display: flex; align-items: center; gap: 0.5rem; padding: 0.2rem 0; font-size: 0.875rem; cursor: pointer; }
            .tq-ct-op.tq-cero { color: var(--gray-400); }
            .tq-ct-op .tq-n { margin-inline-start: auto; font-size: 0.75rem; font-variant-numeric: tabular-nums; color: var(--gray-500); }
            .tq-ct-punto { width: 0.5rem; height: 0.5rem; flex: none; border-radius: 9999px; }
            .tq-ct-punto[data-tono="coral"] { background: var(--tq-ct-coral); }
            .tq-ct-punto[data-tono="ambar"] { background: var(--tq-ct-ambar); }
            .tq-ct-barra-arriba { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; margin-bottom: 1rem; }
            .tq-ct-barra-arriba .tq-ct-buscar { flex: 1 1 16rem; }
            .tq-ct-grupo { font-size: 0.85rem; font-weight: 700; letter-spacing: .02em; color: var(--tq-ct-suave); margin-top: 0.25rem; }
            .tq-ct-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 0.75rem; }
            @media (max-width: 900px) { .tq-ct-rejilla { grid-template-columns: minmax(0, 1fr); } }
            .tq-ct-objeto { font-weight: 600; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            .tq-ct-barras { display: flex; flex-direction: column; gap: 0.4rem; }
            .tq-ct-barra-fila { display: grid; grid-template-columns: 3.6rem minmax(0, 1fr); column-gap: 0.6rem; row-gap: 0.1rem; align-items: center; font-size: 0.78rem; }
            .tq-ct-barra-nombre { color: var(--tq-ct-suave); font-weight: 600; grid-row: span 2; }
            .tq-ct-barra { position: relative; height: 0.45rem; border-radius: 9999px; background: color-mix(in oklab, var(--tq-ct-suave) 22%, transparent); overflow: hidden; }
            .tq-ct-barra-lleno { position: absolute; inset: 0 auto 0 0; border-radius: 9999px; transition: width .3s ease; }
            .tq-ct-barra-lleno[data-tono="plazo"] { background: var(--tq-ct-acento); }
            .tq-ct-barra-lleno[data-tono="avance"] { background: var(--tq-ct-verde); }
            .tq-ct-barra-lleno[data-tono="coral"] { background: var(--tq-ct-coral); }
            .tq-ct-barra-lleno[data-tono="ambar"] { background: var(--tq-ct-ambar); }
            .tq-ct-barra-lleno[data-tono="gris"] { background: var(--gray-400); }
            .tq-ct-barra-texto { font-variant-numeric: tabular-nums; }
            .tq-ct-hitos { position: relative; height: 1.6rem; margin: 0.9rem 0.4rem 0; }
            .tq-ct-hitos-linea { position: absolute; left: 0; right: 0; top: 0.8rem; height: 2px; background: var(--tq-ct-borde); }
            .tq-ct-hito { position: absolute; top: 0.5rem; width: 0.65rem; height: 0.65rem; margin-left: -0.325rem; border-radius: 9999px; border: 2px solid var(--tq-ct-acento); background: var(--tq-ct-elev); }
            .tq-ct-hito[data-estado="cumplido"] { background: var(--tq-ct-acento); }
            .tq-ct-hito[data-estado="vencido"] { border-color: var(--tq-ct-coral); background: var(--tq-ct-coral); }
            .tq-ct-hoy { position: absolute; top: 0; bottom: 0; width: 0; border-left: 2px dashed var(--tq-ct-suave); }
            .tq-ct-hoy span { position: absolute; top: -0.95rem; left: 0; transform: translateX(-50%); font-size: 0.65rem; font-weight: 700; color: var(--tq-ct-suave); }
            .tq-ct-hitos-pie { display: flex; justify-content: space-between; gap: 0.5rem; font-size: 0.68rem; color: var(--tq-ct-suave); }
            .tq-ct-hecho { color: inherit; }
            .tq-ct-semaforo { display: inline-flex; align-items: center; gap: 0.4rem; }
            .tq-ct-luz { width: 0.6rem; height: 0.6rem; border-radius: 9999px; background: var(--gray-400); }
            .tq-ct-luz[data-tono="verde"] { background: var(--tq-ct-verde); }
            .tq-ct-luz[data-tono="ambar"] { background: var(--tq-ct-ambar); }
            .tq-ct-luz[data-tono="coral"] { background: var(--tq-ct-coral); }
            .tq-ct-vacio { padding: 2.5rem 1rem; text-align: center; color: var(--tq-ct-suave); border: 1px dashed var(--tq-ct-borde); border-radius: 0.9rem; }
            .tq-ct-calendario { display: flex; gap: 0.75rem; overflow-x: auto; padding-bottom: 0.5rem; }
            .tq-ct-columna { flex: 0 0 15rem; display: flex; flex-direction: column; gap: 0.5rem; padding: 0.75rem; border-radius: 0.9rem; background: var(--tq-ct-sup); border: 1px solid var(--tq-ct-borde); }
            .tq-ct-columna[data-columna="vencidos"] { border-color: color-mix(in oklab, var(--tq-ct-coral) 55%, var(--tq-ct-borde)); }
            .tq-ct-columna-titulo { display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: 700; }
            .tq-ct-evento { display: flex; gap: 0.5rem; align-items: flex-start; width: 100%; padding: 0.5rem 0.6rem; border-radius: 0.6rem; background: var(--tq-ct-elev); border: 1px solid var(--tq-ct-borde); text-align: left; font-size: 0.78rem; }
            .tq-ct-evento:hover, .tq-ct-evento:focus-visible { border-color: var(--primary-600); }
            .tq-ct-evento[data-tipo="fianza"] svg { color: var(--tq-ct-ambar); }
            .tq-ct-evento[data-tipo="fin"] svg { color: var(--tq-ct-acento); }
            .tq-ct-columna[data-columna="vencidos"] .tq-ct-evento svg { color: var(--tq-ct-coral); }
            @media (prefers-reduced-motion: reduce) { .tq-ct-barra-lleno { transition: none; } }
            html.tq-sin-animaciones .tq-ct-barra-lleno { transition: none; }
        </style>
        @include('nucleo::filament.hoja.estilos')
        @include('nucleo::filament.hoja.ventana', $this->ventanaDeHoja())

        <x-filament::tabs label="Vistas de Contratos" contained>
            <x-filament::tabs.item :active="$this->vista === 'contratos'" wire:click="poner('vista', 'contratos')" icon="heroicon-o-squares-2x2">Contratos</x-filament::tabs.item>
            <x-filament::tabs.item :active="$this->vista === 'calendario'" wire:click="poner('vista', 'calendario')" icon="heroicon-o-calendar-days">Calendario de vencimientos</x-filament::tabs.item>
        </x-filament::tabs>

        {{-- MV-173: toda cifra se presiona y abre su «De dónde sale». --}}
        <section class="tq-ct-cifras" aria-label="Resumen de contratos">
            <button type="button" class="tq-ct-cifra" data-cifra="vigentes" wire:click="mountAction('deDondeSale', { clave: 'vigentes' })"><span class="tq-ct-cifra-titulo">Contratos vigentes</span><span class="tq-ct-cifra-valor">{{ $d['cifras']['vigentes'] }}</span></button>
            <button type="button" class="tq-ct-cifra" data-cifra="monto" wire:click="mountAction('deDondeSale', { clave: 'monto' })"><span class="tq-ct-cifra-titulo">Monto vigente</span><span class="tq-ct-cifra-valor">{{ $soles($d['cifras']['monto']) }}</span></button>
            <button type="button" class="tq-ct-cifra" data-cifra="riesgo" wire:click="mountAction('deDondeSale', { clave: 'riesgo' })"><span class="tq-ct-cifra-titulo">Penalidad en riesgo</span><span @class(['tq-ct-cifra-valor', 'tq-ct-coral' => bccomp($d['cifras']['riesgo'], '0', 2) > 0])>{{ $soles($d['cifras']['riesgo']) }}</span></button>
            <button type="button" class="tq-ct-cifra" data-cifra="fianzas" wire:click="mountAction('deDondeSale', { clave: 'fianzas' })"><span class="tq-ct-cifra-titulo">Cartas fianza a 30 días</span><span @class(['tq-ct-cifra-valor', 'tq-ct-ambar' => (int) $d['cifras']['fianzas'] > 0])>{{ $d['cifras']['fianzas'] }}</span></button>
            <button type="button" class="tq-ct-cifra" data-cifra="garantizado" wire:click="mountAction('deDondeSale', { clave: 'garantizado' })"><span class="tq-ct-cifra-titulo">Garantizado con bancos</span><span class="tq-ct-cifra-valor">{{ $soles($d['cifras']['garantizado']) }}</span></button>
        </section>

        @if ($this->vista === 'calendario')
            <div class="tq-ct-calendario" aria-label="Calendario de vencimientos">
                @foreach ($d['calendario'] as $col)
                    <section class="tq-ct-columna" data-columna="{{ $col['clave'] }}" aria-label="{{ $col['titulo'] }}">
                        <div class="tq-ct-columna-titulo"><span>{{ $col['titulo'] }}</span><span class="tq-ct-suave">{{ count($col['items']) }}</span></div>
                        @forelse ($col['items'] as $e)
                            <button type="button" class="tq-ct-evento" data-tipo="{{ $e['tipo'] }}" wire:key="evento-{{ $e['tipo'] }}-{{ $e['contrato_id'] }}-{{ $loop->index }}"
                                x-on:click="$dispatch('tq-abrir-hoja', { id: {{ $e['contrato_id'] }} })">
                                <x-filament::icon :icon="$e['tipo'] === 'fianza' ? 'heroicon-o-shield-check' : 'heroicon-o-flag'" class="h-4 w-4 shrink-0" style="margin-top: 0.1rem" />
                                <span style="display: flex; flex-direction: column; gap: 0.1rem; min-width: 0">
                                    <span><span class="tq-ct-codigo">{{ $e['codigo'] }}</span> · {{ $e['texto'] }}</span>
                                    <span class="tq-ct-suave">{{ $e['cuando'] }} · <span style="font-family: ui-monospace, monospace">{{ $soles($e['monto']) }}</span></span>
                                </span>
                            </button>
                        @empty
                            <span class="tq-ct-suave" style="font-size: 0.78rem">Nada vence</span>
                        @endforelse
                    </section>
                @endforeach
            </div>
        @else
            <div class="tq-ct-cuerpo">
                <aside class="tq-ct-filtros" aria-label="Filtros">
                    <div class="tq-ct-filtros-cabeza"><span>Filtros</span>
                        @if ($d['hayFiltros'])
                            <x-filament::link tag="button" wire:click="limpiar" size="sm">Limpiar</x-filament::link>
                        @endif
                    </div>
                    <div>
                        <h3>Estado</h3>
                        @foreach ($o['estados'] as $clave => $op)
                            <label @class(['tq-ct-op', 'tq-cero' => $op['cantidad'] === 0]) data-filtro="estado-{{ $clave }}">
                                <x-filament::input.checkbox wire:model.live="estados" value="{{ $clave }}" />{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div>
                        <h3>Avisos</h3>
                        @foreach ($o['avisos'] as $clave => $op)
                            <label @class(['tq-ct-op', 'tq-cero' => $op['cantidad'] === 0]) data-filtro="aviso-{{ $clave }}">
                                <x-filament::input.checkbox wire:model.live="avisos" value="{{ $clave }}" /><span class="tq-ct-punto" data-tono="{{ $op['tono'] }}" aria-hidden="true"></span>{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($o['lineas'] !== [])
                        <div>
                            <h3>Línea de solución</h3>
                            @foreach ($o['lineas'] as $id => $op)
                                <label @class(['tq-ct-op', 'tq-cero' => $op['cantidad'] === 0])>
                                    <x-filament::input.checkbox wire:model.live="lineas" value="{{ $id }}" />{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    <div x-data="{ todos: false }">
                        <h3>Cliente</h3>
                        @foreach ($o['clientes'] as $id => $op)
                            <label @class(['tq-ct-op', 'tq-cero' => $op['cantidad'] === 0]) @if ($loop->index >= 4 && ! in_array((string) $id, array_map('strval', $this->clientes), true)) x-show="todos" x-cloak @endif>
                                <x-filament::input.checkbox wire:model.live="clientes" value="{{ $id }}" />{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                            </label>
                        @endforeach
                        @if (count($o['clientes']) > 4)
                            <x-filament::link tag="button" size="sm" x-on:click="todos = ! todos" x-text="todos ? 'Ver menos' : 'Ver los {{ count($o['clientes']) }} clientes'">Ver los {{ count($o['clientes']) }} clientes</x-filament::link>
                        @endif
                    </div>
                    {{-- MV-179: el año de la firma. --}}
                    <div>
                        <h3>Año</h3>
                        @foreach ($o['anios'] as $anio => $op)
                            <label @class(['tq-ct-op', 'tq-cero' => $op['cantidad'] === 0])>
                                <x-filament::input.checkbox wire:model.live="anios" value="{{ $anio }}" />{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </aside>

                <section>
                    <div class="tq-ct-barra-arriba">
                        <div class="tq-ct-buscar">
                            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                                <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Código, n.° de la entidad, objeto o cliente" aria-label="Buscar contratos" />
                            </x-filament::input.wrapper>
                        </div>
                        <x-filament::input.wrapper prefix="Orden">
                            <x-filament::input.select wire:change="poner('orden', $event.target.value)" aria-label="Orden">
                                @foreach (\App\Modules\Erp\Contratos\Services\TableroContratos::ORDENES as $clave => $nombre)
                                    <option value="{{ $clave }}" @selected($this->orden === $clave)>{{ $nombre }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    @if ($d['tarjetas'] === [])
                        <div class="tq-ct-vacio">Ningún contrato con estos filtros.</div>
                    @endif

                    @foreach ($bloques as $grupo => $hojas)
                        @if ($grupo !== '')
                            <div class="tq-ct-grupo" data-grupo="{{ $grupo }}">{{ $nombresGrupo[$grupo] }} · {{ $d['grupos'][$grupo] ?? 0 }}</div>
                        @endif
                        <div class="tq-ct-rejilla">
                            @foreach ($hojas as $t)
                                @include('contratos::tarjeta', ['t' => $t, 'gestiona' => $d['gestiona']])
                            @endforeach
                        </div>
                    @endforeach
                    {{-- MV-191: el pie común de las listas de tarjetas. --}}
                    @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pie']])
                </section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
