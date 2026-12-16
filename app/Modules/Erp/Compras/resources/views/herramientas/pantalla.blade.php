{{--
    Observación 23.4 (MV-203): Almacén › Herramientas (lienzo `abastecer-herramientas-ordenes/Herramientas.dc.html`).
    Las pestañas de Almacén; los filtros en una columna a la izquierda (Estado con su cantidad,
    Dónde está, Categoría, Avisos) y, a la derecha, el buscador, el orden y las tarjetas de alto libre con su pie de páginas.
--}}
@php
    $C = \App\Modules\Erp\Compras\Filament\Pages\Herramientas::class;
    $d = $this->datos();
    $puedeMover = \App\Modules\Erp\Compras\Filament\Compras::puede(\App\Modules\Erp\Compras\Services\ComprasService::PERMISO_COMPRAR);
    $grupos = [['Dónde está', 'donde', $d['lugares']], ['Categoría', 'categorias', $d['categorias']]];
@endphp
<x-filament-panels::page>
    {!! \App\Modules\Nucleo\Services\LineasSolucionService::estilos() !!}
    @include('compras::herramientas.estilos')
    <div class="tq-hr">
        @include('almacen::pestanas', ['actual' => 'herramientas'])

        <div class="tq-hr-cuerpo">
            <aside class="tq-hr-filtros" aria-label="Filtros">
                <div class="tq-hr-grupo">
                    <h3>Estado</h3>
                    @foreach ($d['estados'] as $clave => $op)
                        <button type="button" class="tq-hr-estado" aria-pressed="{{ $this->estado === $clave ? 'true' : 'false' }}" wire:click="elegirEstado('{{ $clave }}')">
                            <span class="tq-hr-punto" data-estado="{{ $clave }}"></span>{{ $op['etiqueta'] }}<span class="tq-n">{{ $op['cantidad'] }}</span>
                        </button>
                    @endforeach
                </div>
                @foreach ($grupos as [$titulo, $prop, $ops])
                    @continue($ops === [])
                    <div class="tq-hr-grupo">
                        <h3>{{ $titulo }}</h3>
                        @foreach ($ops as $clave => $op)
                            <label @class(['tq-hr-op', 'tq-cero' => $op['cantidad'] === 0]) title="{{ $op['etiqueta'] }}">
                                <x-filament::input.checkbox wire:model.live="{{ $prop }}" value="{{ $clave }}" />
                                <span class="tq-hr-corta">{{ $op['etiqueta'] }}</span><span class="tq-n">{{ $op['cantidad'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
                <div class="tq-hr-grupo">
                    <h3>Avisos</h3>
                    @foreach ($d['avisos'] as $clave => $op)
                        <label @class(['tq-hr-op', 'tq-cero' => $op['cantidad'] === 0])>
                            <x-filament::input.checkbox wire:model.live="avisos" value="{{ $clave }}" />
                            <span class="tq-p" style="background: var(--tq-hr-ambar)"></span>
                            <span class="tq-hr-corta">{{ $op['etiqueta'] }}</span><span class="tq-n">{{ $op['cantidad'] }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($d['conFiltros'])
                    <x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>
                @endif
            </aside>

            <section style="min-width: 0">
                <div class="tq-hr-barra-arriba tq-arranque">
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por nombre, código, marca o serie" aria-label="Buscar herramienta" />
                    </x-filament::input.wrapper>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="orden" aria-label="Ordenar">
                            @foreach ($C::ORDENES as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @if ($this->nuevaAction->isVisible())<div class="tq-arranque-botones">{{ $this->nuevaAction }}</div>@endif
                </div>
                <p class="tq-hr-suave" style="font-size: 12px; margin-bottom: 10px">{{ $d['total'] }} {{ $d['total'] === 1 ? 'herramienta' : 'herramientas' }} · {{ $d['conFoto'] }} con foto</p>
                <div class="tq-hr-marco"><div class="tq-hr-grilla">
                    @forelse ($d['tarjetas'] as $h)
                        @include('compras::herramientas.tarjeta', ['h' => $h, 'puedeMover' => $puedeMover])
                    @empty
                        <p class="tq-hr-suave" style="font-size: 14px">Ninguna herramienta con estos filtros.</p>
                    @endforelse
                </div></div>
                <div style="margin-top: 18px">@include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pie']])</div>
            </section>
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
