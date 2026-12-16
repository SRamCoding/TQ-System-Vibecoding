{{--
    Observación 24.8 (MV-214, lienzo `abastecer-herramientas-ordenes/AlmacenStock.dc.html`): Almacén › Stock con el armazón
    de las portadas. Filtros a la izquierda (el almacén primero), una franja de resumen, y una fila por ítem con su barra de
    libre y reservado. Reemplaza las fichas de almacén, los nueve botones y la tabla de MV-108.
--}}
@php
    $C = \App\Modules\Erp\Almacen\Filament\Pages\PortadaAlmacen::class;
    $d = $this->datos();
    $c = $d['cifras'];
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $puntos = ['' => 'var(--pf-acento)', 'minimo' => '#D97706', 'contar' => '#6B8DE3', 'danado' => '#E0614F'];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-stk { overflow-x: auto; }
        .tq-pf-resumen .tq-stk-chicas { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); }
        .tq-stk-fila { display: grid; grid-template-columns: 36px minmax(12rem, 1fr) 5.5rem 10.5rem 6.5rem 7.5rem; gap: 12px; align-items: center; min-width: 47rem; padding: 10px 16px; border-bottom: 1px solid var(--pf-borde); font-size: 14px; font-variant-numeric: tabular-nums; }
        a.tq-stk-fila:hover { background: color-mix(in oklab, var(--pf-acento) 6%, transparent); }
        a.tq-stk-fila:focus-visible { outline: 2px solid var(--pf-acento); outline-offset: -2px; }
        .tq-stk-fila:last-child { border-bottom: 0; }
        .tq-stk-cab { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pf-suave); }
        .tq-stk-num { text-align: end; }
        .tq-stk-sigla { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 9px; font-size: 11px; font-weight: 700; background: color-mix(in oklab, var(--pf-turquesa) 13%, transparent); color: var(--pf-turquesa); }
        .tq-stk-item { font-weight: 500; line-height: 1.3; }
        .tq-stk-chico { font-size: 12px; color: var(--pf-suave); }
        .tq-stk-etq { display: flex; flex-wrap: wrap; gap: 4px 6px; align-items: center; margin-top: 3px; }
        .tq-stk-etq .tq-pf-pastilla { padding: 1px 7px; }
        .tq-stk-barra { display: flex; height: 8px; border-radius: 99px; overflow: hidden; background: var(--pf-fondo); }
        .tq-stk-libre { background: #0891B2; }
        .tq-stk-res { background: color-mix(in oklab, #0891B2 35%, transparent); }
        .tq-stk-leyenda { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 12px; color: var(--pf-suave); }
        .tq-stk-leyenda i { display: inline-block; width: 18px; height: 8px; margin-inline-end: 6px; border-radius: 99px; }
    </style>
    @capture($botones)
        <div style="display: flex; gap: 8px; flex-wrap: wrap">
            <x-filament-actions::group button color="gray" label="Más acciones" icon="heroicon-m-chevron-down" icon-position="after" dropdown-placement="bottom-end"
                :actions="[$this->devolucionObraAction, $this->transferirAction, $this->consumirAction, $this->contarAction, $this->kitAction, $this->devolverProveedorAction, $this->venderAction, $this->serieAction]" />
            <x-filament::button color="gray" icon="heroicon-o-truck" tag="a" href="/requerimientos" wire:navigate>Despachar a obra</x-filament::button>
            {{-- Nunca hay ingreso sin orden (decisión de Sebastián): «Recibir» va a las órdenes. --}}
            <x-filament::button icon="heroicon-o-inbox-arrow-down" tag="a" href="/ordenes" wire:navigate>Recibir</x-filament::button>
        </div>
    @endcapture
    @include('almacen::pestanas', ['actual' => 'stock', 'boton' => $botones()])

    <div class="tq-pf">
        <aside class="tq-pf-lado" aria-label="Filtros">
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Almacén</h3>
                    @foreach ($d['almacenes'] as $a)
                        <button type="button" class="tq-pf-op" aria-pressed="{{ $a['id'] === (int) $this->almacen ? 'true' : 'false' }}" wire:click="elegir({{ $a['id'] }})" title="{{ $a['nombre'] }}" data-almacen="{{ $a['id'] }}">
                            <span class="t">{{ \Illuminate\Support\Str::limit($a['nombre'], 46) }}<small>{{ $soles($a['valor']) }}</small></span><span class="n">{{ $a['items'] }}</span>
                        </button>
                    @endforeach
                    <div style="padding: 6px 8px 0; font-size: 12px">{{ $this->nuevoAlmacenAction }}</div>
                </div>
                <div>
                    <h3>Avisos</h3>
                    @foreach ($d['avisos'] as $clave => $op)
                        <button type="button" @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0 && $this->aviso !== $clave]) aria-pressed="{{ $this->aviso === $clave ? 'true' : 'false' }}" wire:click="$set('aviso', '{{ $clave }}')"><span class="p" style="background: {{ $puntos[$clave] }}"></span><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></button>
                    @endforeach
                </div>
                @foreach ([['Línea de solución', 'lineas'], ['Tipo', 'tipos']] as [$titulo, $prop])
                    @continue($d[$prop] === [])
                    <div>
                        <h3>{{ $titulo }}</h3>
                        @foreach ($d[$prop] as $clave => $op)
                            <label @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0])><x-filament::input.checkbox wire:model.live="{{ $prop }}" value="{{ $clave }}" /><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></label>
                        @endforeach
                    </div>
                @endforeach
                @if ($d['conFiltros'])<x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>@endif
            </div>
        </aside>

        <div class="tq-pf-centro">
            <section class="tq-pf-caja tq-pf-resumen" aria-label="Resumen del almacén">
                <button type="button" class="grande" style="flex-basis: 260px" wire:click="mountAction('deDondeSale', { clave: 'valor' })">
                    <span class="v largo">{{ $soles($c['valor']) }}</span>
                    <span class="f">Valor del stock<small style="font-weight: 400; text-transform: none; letter-spacing: 0">al costo promedio</small></span>
                </button>
                <div class="chicas tq-stk-chicas">
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'reservado' })"><small>Reservado para obras</small><b>{{ $soles($c['reservado']) }}</b><em>en {{ $c['requerimientos'] }} {{ $c['requerimientos'] === 1 ? 'requerimiento' : 'requerimientos' }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'bajo-minimo' })"><small>Bajo el mínimo</small><b @if ($c['bajoMinimo'] > 0) style="color: var(--pf-ambar)" @endif>{{ $c['bajoMinimo'] }} {{ $c['bajoMinimo'] === 1 ? 'ítem' : 'ítems' }}</b><em>{{ $c['bajoMinimo'] === 0 ? 'todo en su nivel' : $c['enCamino'].' con reposición en camino' }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'devoluciones' })"><small>Devoluciones de obra del mes</small><b @if ((float) $c['devoluciones'] > 0) style="color: var(--pf-verde)" @endif>{{ $soles($c['devoluciones']) }}</b><em>{{ $c['devolucionesProyectos'] === 0 ? 'ninguna este mes' : 'bajaron el costo de '.$c['devolucionesProyectos'].' '.($c['devolucionesProyectos'] === 1 ? 'proyecto' : 'proyectos') }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'conteo' })"><small>Último conteo</small><b>{{ $c['ultimoConteo'] ? $c['ultimoConteo']['fecha']->format('d/m/Y') : '—' }}</b><em>{{ $c['ultimoConteo'] ? 'diferencia '.((float) $c['ultimoConteo']['diferencia'] < 0 ? '− ' : '').$soles(abs((float) $c['ultimoConteo']['diferencia'])) : 'sin conteos cerrados' }}</em></button>
                </div>
            </section>

            <div class="tq-pf-barra">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por código, ítem o serie" aria-label="Buscar ítem" /></x-filament::input.wrapper>
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="orden" aria-label="Ordenar">
                    @foreach ($C::ORDENES as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper>
            </div>
            <p class="tq-stk-chico">{{ $d['cuantos'] }} {{ $d['cuantos'] === 1 ? 'ítem' : 'ítems' }} en {{ $d['actual']['nombre'] ?? 'el almacén' }}</p>

            @if ($d['pagina']['items'] === [])
                <div class="tq-pf-caja tq-pf-vacio">{{ $d['conFiltros'] ? 'Ningún ítem con estos filtros.' : 'Este almacén no tiene ítems.' }}</div>
            @else
                <section class="tq-pf-caja tq-stk">
                    <div class="tq-stk-fila tq-stk-cab"><span></span><span>Ítem</span><span class="tq-stk-num">Stock</span><span>Libre · reservado</span><span class="tq-stk-num">Costo prom.</span><span class="tq-stk-num">Valor</span></div>
                    @foreach ($d['pagina']['items'] as $i)
                        @php
                            $total = (float) $i['stock'];
                            $libre = max(0, (float) $i['disponible']);
                        @endphp
                        <a class="tq-stk-fila" wire:key="it-{{ $i['id'] }}" href="{{ \App\Modules\Erp\Almacen\Filament\Pages\FichaItem::getUrl(['producto' => $i['id'], 'a' => $this->almacen]) }}" wire:navigate data-item="{{ $i['codigo'] }}">
                            <span class="tq-stk-sigla" aria-hidden="true">{{ mb_substr(\Illuminate\Support\Str::before($i['codigo'], '-'), 0, 3) }}</span>
                            <span style="min-width: 0">
                                <span class="tq-stk-item">{{ $i['descripcion'] }}</span>
                                <span class="tq-stk-etq">
                                    <span class="tq-stk-chico">{{ $i['codigo'] }} · {{ $i['linea'] }}</span>
                                    @if ($i['bajoMinimo'])<span class="tq-pf-pastilla" data-tono="ambar" title="Mínimo: {{ $n($i['minimo']) }}">Bajo el mínimo</span>@endif
                                    @if ($i['contarEsteMes'])<span class="tq-pf-pastilla" data-tono="azul">Contar este mes</span>@endif
                                    @if ((float) $i['danado'] > 0)<span class="tq-pf-pastilla" data-tono="coral">{{ $n($i['danado']) }} {{ (float) $i['danado'] === 1.0 ? 'dañado' : 'dañados' }}</span>@endif
                                    @if ($i['conSerie'])<span class="tq-pf-pastilla">Con serie</span>@endif
                                    @if ($i['esKit'])<span class="tq-pf-pastilla" title="{{ $i['componentes'] }} componentes">Kit</span>@endif
                                </span>
                            </span>
                            <span class="tq-stk-num"><b style="font-weight: 600">{{ $n($i['stock']) }}</b> <span class="tq-stk-chico">{{ $i['und'] }}</span></span>
                            <span>
                                <span class="tq-stk-barra" aria-hidden="true">@if ($total > 0)<span class="tq-stk-libre" style="width: {{ round($libre / $total * 100) }}%"></span><span class="tq-stk-res" style="width: {{ round((float) $i['reservado'] / $total * 100) }}%"></span>@endif</span>
                                <span class="tq-stk-chico" style="display: block; margin-top: 3px">{{ $n($libre) }} {{ $libre === 1.0 ? 'libre' : 'libres' }} · {{ $n($i['reservado']) }} {{ (float) $i['reservado'] === 1.0 ? 'reservado' : 'reservados' }}</span>
                            </span>
                            <span class="tq-stk-num" style="font-size: 13px">{{ $soles($i['promedio']) }}</span>
                            <span class="tq-stk-num" style="font-weight: 600">{{ $soles(bcmul($i['stock'], $i['promedio'], 4)) }}</span>
                        </a>
                    @endforeach
                </section>
                <div class="tq-stk-leyenda"><span><i class="tq-stk-libre"></i>Libre</span><span><i class="tq-stk-res"></i>Reservado para una obra</span><span>Clic en una fila: la ficha del ítem con su kardex</span></div>
            @endif
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pagina']['pie']])
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
