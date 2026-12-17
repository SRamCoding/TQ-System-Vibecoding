{{--
    Almacén › Productos (observación 25.8, MV-229; armazón de MV-214): todos los productos, con stock o sin él, y los servicios.
    Filtros a la izquierda (el almacén primero, con «Todos»), una franja de resumen y una fila por producto con su stock, su
    barra de libre y reservado, su precio de venta y su valor en el almacén.
--}}
@php
    $C = \App\Modules\Erp\Almacen\Filament\Pages\PortadaAlmacen::class;
    $d = $this->datos();
    $c = $d['cifras'];
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $puntos = ['' => 'var(--pf-acento)', 'minimo' => '#D97706', 'contar' => '#6B8DE3', 'danado' => '#E0614F', 'sin_precio' => '#E0614F', 'viejo' => '#D97706', 'sin_cubso' => '#D97706', 'descontinuado' => '#94A3B8'];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-stk { overflow-x: auto; }
        .tq-pf-resumen .tq-stk-chicas { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); }
        .tq-stk-fila { display: grid; grid-template-columns: 40px minmax(12rem, 1fr) 5.5rem 9.5rem 7rem 7.5rem; gap: 12px; align-items: center; min-width: 47rem; padding: 10px 16px; border-bottom: 1px solid var(--pf-borde); font-size: 14px; font-variant-numeric: tabular-nums; }
        a.tq-stk-fila:hover { background: color-mix(in oklab, var(--pf-acento) 6%, transparent); }
        a.tq-stk-fila:focus-visible { outline: 2px solid var(--pf-acento); outline-offset: -2px; }
        .tq-stk-fila:last-child { border-bottom: 0; }
        .tq-stk-cab { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pf-suave); }
        .tq-stk-num { text-align: end; }
        .tq-stk-sigla { display: grid; place-items: center; width: 40px; height: 40px; border-radius: 9px; overflow: hidden; font-size: 11px; font-weight: 700; background: color-mix(in oklab, var(--pf-turquesa) 13%, transparent); color: var(--pf-turquesa); }
        .tq-stk-sigla img { width: 100%; height: 100%; object-fit: cover; }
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
    @include('almacen::pestanas', ['actual' => 'productos'])

    <div class="tq-pf">
        <aside class="tq-pf-lado" aria-label="Filtros">
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Almacén</h3>
                    <button type="button" class="tq-pf-op" aria-pressed="{{ $this->almacen === null ? 'true' : 'false' }}" wire:click="elegir(null)" data-almacen="todos">
                        <span class="t">Todos<small>{{ $soles($d['valorTotal']) }}</small></span><span class="n">{{ $d['total'] }}</span>
                    </button>
                    @foreach ($d['almacenes'] as $a)
                        <button type="button" class="tq-pf-op" aria-pressed="{{ $a['id'] === $this->almacen ? 'true' : 'false' }}" wire:click="elegir({{ $a['id'] }})" title="{{ $a['nombre'] }}" data-almacen="{{ $a['id'] }}">
                            <span class="t">{{ \Illuminate\Support\Str::limit($a['nombre'], 46) }}<small>{{ $soles($a['valor']) }}</small></span><span class="n">{{ $a['items'] }}</span>
                        </button>
                    @endforeach
                    <div style="padding: 6px 8px 0; font-size: 12px">@foreach ([$this->nuevoAlmacenAction] as $boton)@if ($boton->isVisible()){{ $boton }}@endif @endforeach</div>
                </div>
                <div>
                    <h3>Existencias</h3>
                    @foreach ($d['existencias'] as $clave => $op)
                        <button type="button" @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0 && $this->existencias !== $clave]) aria-pressed="{{ $this->existencias === $clave ? 'true' : 'false' }}" wire:click="$set('existencias', '{{ $clave }}')"><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></button>
                    @endforeach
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
                    @if ($prop === 'lineas')
                        <div>
                            <h3>Familia</h3>
                            <x-filament::input.wrapper><x-filament::input.select wire:model.live="familia" aria-label="Familia">
                                <option value="">Todas las familias</option>
                                @foreach ($d['familias'] as $linea => $opciones)
                                    <optgroup label="{{ $linea }}">@foreach ($opciones as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach</optgroup>
                                @endforeach
                            </x-filament::input.select></x-filament::input.wrapper>
                        </div>
                    @endif
                @endforeach
                @if ($d['conFiltros'])<x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>@endif
            </div>
        </aside>

        <div class="tq-pf-centro">
            <div class="tq-pf-barra tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por código, producto o serie" aria-label="Buscar producto" /></x-filament::input.wrapper>
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="orden" aria-label="Ordenar">
                    @foreach ($C::ORDENES as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper>
                @include('almacen::botones', ['nuevo' => $this->nuevoProductoAction])
            </div>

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

            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap">
                <p class="tq-stk-chico" style="flex: 1">{{ $d['cuantos'] }} {{ $d['cuantos'] === 1 ? 'producto' : 'productos' }} {{ $d['actual'] === null ? '' : 'en '.$d['actual']['nombre'] }}</p>
                @foreach ([$this->cargaAction, $this->familiasAction] as $boton)@if ($boton->isVisible()){{ $boton }}@endif @endforeach
            </div>

            @if ($d['pagina']['items'] === [])
                <div class="tq-pf-caja tq-pf-vacio">{{ $d['conFiltros'] ? 'Ningún producto con estos filtros.' : 'Este almacén no tiene productos.' }}</div>
            @else
                <section class="tq-pf-caja tq-stk">
                    <div class="tq-stk-fila tq-stk-cab"><span></span><span>Producto</span><span class="tq-stk-num">Stock</span><span>Libre · reservado</span><span class="tq-stk-num">Precio</span><span class="tq-stk-num">En almacén</span></div>
                    @foreach ($d['pagina']['items'] as $i)
                        @php
                            $total = (float) $i['stock'];
                            $libre = max(0, (float) $i['disponible']);
                        @endphp
                        <a class="tq-stk-fila" wire:key="it-{{ $i['id'] }}" href="{{ \App\Modules\Erp\Almacen\Filament\Pages\FichaItem::getUrl(array_filter(['producto' => $i['id'], 'a' => $this->almacen])) }}" wire:navigate data-item="{{ $i['codigo'] }}">
                            <span class="tq-stk-sigla" aria-hidden="true">@if ($i['foto'])<img src="{{ $i['foto'] }}" alt="" loading="lazy">@else{{ mb_substr(\Illuminate\Support\Str::before($i['codigo'], '-'), 0, 3) }}@endif</span>
                            <span style="min-width: 0">
                                <span class="tq-stk-item">{{ $i['descripcion'] }}</span>
                                <span class="tq-stk-etq">
                                    <span class="tq-stk-chico">{{ $i['codigo'] }} · {{ $i['ruta'] }}</span>
                                    @if ($i['es_servicio'])<span class="tq-pf-pastilla" data-tono="azul">Servicio</span>@endif
                                    @if (! $i['es_activo'])<span class="tq-pf-pastilla">Descontinuado</span>@endif
                                    @if ($i['bajoMinimo'])<span class="tq-pf-pastilla" data-tono="ambar" title="Mínimo: {{ $n($i['minimo']) }}">Bajo el mínimo</span>@endif
                                    @if ($i['contarEsteMes'])<span class="tq-pf-pastilla" data-tono="azul">Contar este mes</span>@endif
                                    @if ((float) $i['danado'] > 0)<span class="tq-pf-pastilla" data-tono="coral">{{ $n($i['danado']) }} {{ (float) $i['danado'] === 1.0 ? 'dañado' : 'dañados' }}</span>@endif
                                    @if ($i['con_serie'])<span class="tq-pf-pastilla">Con serie</span>@endif
                                    @if ($i['es_kit'])<span class="tq-pf-pastilla">Kit</span>@endif
                                </span>
                            </span>
                            @if ($i['es_servicio'])
                                <span class="tq-stk-num tq-stk-chico">{{ $i['und'] }}</span><span></span>
                            @else
                                <span class="tq-stk-num"><b style="font-weight: 600">{{ $n($i['stock']) }}</b> <span class="tq-stk-chico">{{ $i['und'] }}</span></span>
                                <span>
                                    @if ($total > 0)
                                        <span class="tq-stk-barra" aria-hidden="true"><span class="tq-stk-libre" style="width: {{ round($libre / $total * 100) }}%"></span><span class="tq-stk-res" style="width: {{ round((float) $i['reservado'] / $total * 100) }}%"></span></span>
                                        <span class="tq-stk-chico" style="display: block; margin-top: 3px">{{ $n($libre) }} {{ $libre === 1.0 ? 'libre' : 'libres' }} · {{ $n($i['reservado']) }} {{ (float) $i['reservado'] === 1.0 ? 'reservado' : 'reservados' }}</span>
                                    @else
                                        <span class="tq-stk-chico">Sin stock</span>
                                    @endif
                                </span>
                            @endif
                            <span class="tq-stk-num" style="font-size: 13px">
                                @if ($i['sin_precio'])
                                    <span style="color: var(--pf-coral, #C2532F); font-weight: 500">Sin precio</span>
                                @else
                                    {{ $soles($i['precio']) }}<span class="tq-stk-chico" style="display: block; {{ $i['viejo'] ? 'color: var(--pf-ambar)' : '' }}">{{ \App\Modules\Crm\Catalogo\Services\TableroCatalogo::hace($i['dias']) }}</span>
                                @endif
                            </span>
                            <span class="tq-stk-num">@if ($total > 0)<b style="font-weight: 600">{{ $soles($i['valor']) }}</b><span class="tq-stk-chico" style="display: block" title="Costo promedio">a {{ $soles($i['promedio']) }}</span>@else<span class="tq-stk-chico">—</span>@endif</span>
                        </a>
                    @endforeach
                </section>
                <div class="tq-stk-leyenda"><span><i class="tq-stk-libre"></i>Libre</span><span><i class="tq-stk-res"></i>Reservado para una obra</span><span>Precio de venta sin IGV, y desde cuándo rige</span><span>En almacén: el valor del stock a su costo promedio</span></div>
            @endif
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pagina']['pie']])
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
