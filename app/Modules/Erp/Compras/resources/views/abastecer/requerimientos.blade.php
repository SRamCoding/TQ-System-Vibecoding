{{--
    Observación 23.7 (MV-206): la portada de Requerimientos (lienzo `abastecer-herramientas-ordenes/Requerimientos.dc.html`):
    «qué pidió la obra y cuánto falta». Filtros a la izquierda (Proyecto, estado, avance, proveedor, avisos); al centro
    cada requerimiento como una carpeta: cabecera con su avance, sus órdenes en chips (número, versión, proveedor,
    estado; abren la orden) y el resumen por producto sumando todas ellas, con sus avisos por línea.
--}}
@php
    $d = $this->datos();
    $num = fn ($n): string => \App\Modules\Erp\Compras\Services\VersionesOrdenService::numero((string) $n);
    $tonosReq = ['borrador' => 'gris', 'por_aprobar' => 'ambar', 'aprobado' => 'acento', 'atendido' => 'verde', 'rechazado' => 'gris'];
    $verReq = fn (int $id): string => \App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages\VerRequerimiento::getUrl(['record' => $id]);
    $verOrden = fn (int $id): string => \App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages\VerOrden::getUrl(['record' => $id]);
@endphp
<x-filament-panels::page>
    @include('compras::abastecer.estilos')
    <div class="tq-ab">
        <div class="tq-ab-cuerpo">
            <aside class="tq-ab-caja tq-ab-filtros" aria-label="Filtros">
                @include('compras::abastecer.proyectos', ['proyectos' => $d['op']['proyectos']])
                <div>
                    <h3>Estado del requerimiento</h3>
                    @foreach ($d['op']['estados'] as $e)
                        <label @class(['tq-ab-op', 'tq-cero' => $e['cantidad'] === 0])>
                            <x-filament::input.checkbox wire:model.live="estados" value="{{ $e['clave'] }}" />
                            <span class="tq-ab-punto" data-tono="{{ $e['tono'] }}"></span>{{ $e['etiqueta'] }}<span class="tq-n">{{ $e['cantidad'] }}</span>
                        </label>
                    @endforeach
                </div>
                <div>
                    <h3>Avance</h3>
                    @foreach ($d['op']['avance'] as $a)
                        <label @class(['tq-ab-op', 'tq-cero' => $a['cantidad'] === 0])>
                            <x-filament::input.checkbox wire:model.live="avance" value="{{ $a['clave'] }}" />
                            {{ $a['etiqueta'] }}<span class="tq-n">{{ $a['cantidad'] }}</span>
                        </label>
                    @endforeach
                </div>
                <div>
                    <h3>Proveedor</h3>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="proveedor" aria-label="Proveedor">
                            <option value="">Todos</option>
                            @foreach ($d['op']['proveedores'] as $id => $nombre)
                                <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div>
                    <h3>Avisos</h3>
                    @foreach ($d['op']['avisos'] as $a)
                        <label @class(['tq-ab-op', 'tq-cero' => $a['cantidad'] === 0])>
                            <x-filament::input.checkbox wire:model.live="avisos" value="{{ $a['clave'] }}" />
                            <span class="tq-ab-punto" data-tono="ambar"></span>{{ $a['etiqueta'] }}<span class="tq-n">{{ $a['cantidad'] }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($d['conFiltros'])
                    <x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>
                @endif
            </aside>

            <section class="tq-ab-col">
                <div class="tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                    <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar requerimiento, producto u orden" aria-label="Buscar requerimiento" />
                </x-filament::input.wrapper>
                    @include('nucleo::filament.arranque.botones')
                </div>
                <div style="display: flex; align-items: baseline; gap: 0.75rem; flex-wrap: wrap">
                    <h2 style="font-size: 1.15rem; font-weight: 600">{{ $d['titulo'] }}</h2>
                    <span class="tq-ab-suave" style="font-size: 0.85rem">{{ $d['cuantos'] }} {{ $d['cuantos'] === 1 ? 'requerimiento' : 'requerimientos' }}@if ($d['porOrdenar'] > 0) · <span class="tq-ab-ambar">{{ $d['porOrdenar'] }} {{ $d['porOrdenar'] === 1 ? 'producto' : 'productos' }} sin ordenar del todo</span>@endif</span>
                </div>

                @include('compras::abastecer.sugeridos', ['g' => $this->sugerido()])

                @forelse ($d['lista'] as $x)
                    @php($r = $x['r'])
                    <article class="tq-ab-caja" wire:key="r-{{ $r->id }}" data-requerimiento="{{ $r->codigo }}" data-tq-enlace="{{ $verReq($r->id) }}">
                        <div class="tq-ab-carpeta-cabeza">
                            <div style="display: flex; gap: 0.6rem; min-width: 0">
                                <x-filament::icon icon="heroicon-o-folder" class="h-5 w-5" style="color: var(--ab-acento); flex: none; margin-top: 0.1rem" />
                                <div style="min-width: 0">
                                    <a href="{{ $verReq($r->id) }}" wire:navigate><span class="tq-ab-mono">{{ $r->codigo }}</span> · {{ $r->descripcion }}</a>
                                    <span class="tq-ab-etiqueta" data-tono="{{ $tonosReq[$r->estado] ?? 'gris' }}" style="margin-inline-start: 0.4rem">{{ \App\Modules\Erp\Compras\Services\ComprasService::ESTADOS_REQ[$r->estado] ?? $r->estado }}</span>
                                    <span class="tq-ab-nota tq-ab-suave">
                                        {{-- MV-212: en la carpeta de un proyecto, solo lo suyo; y para quién más es. --}}
                                        @if ($x['tambien'] !== [])
                                            <span title="{{ $x['donde']['largo'] }}">Aquí, solo lo de este proyecto · <b style="color: var(--ab-acento); font-weight: 600">también para {{ implode(' y ', $x['tambien']) }}</b></span>
                                        @else
                                            <span title="{{ $x['donde']['largo'] }}">{{ $x['donde']['corto'] }}</span>
                                        @endif
                                        @if ($r->solicitante) · pidió {{ $r->solicitante->name }}@endif
                                        @if ($r->fecha_necesidad) · se necesita el {{ $r->fecha_necesidad->format('d/m/Y') }}@endif
                                    </span>
                                </div>
                            </div>
                            <div style="display: flex; gap: 1rem; font-size: 0.82rem; white-space: nowrap">
                                <span class="tq-ab-suave">Ordenado <b class="tq-ab-fuerte">{{ $x['pctOrdenado'] }} %</b></span>
                                <span class="tq-ab-suave">Recibido <b class="tq-ab-fuerte">{{ $x['pctRecibido'] }} %</b></span>
                            </div>
                        </div>
                        <div class="tq-ab-ordenes">
                            <span class="tq-ab-suave">Sus órdenes:</span>
                            @forelse ($x['ordenes'] as $o)
                                <a class="tq-ab-chip" href="{{ $verOrden($o['id']) }}" title="Abrir la orden">
                                    <span class="tq-ab-punto" data-tono="{{ $o['curso'] !== null ? 'ambar' : $o['tono'] }}"></span>
                                    <b class="tq-ab-mono">{{ $o['codigo'] }}</b>
                                    <span class="tq-ab-suave">v{{ $o['curso']['numero'] ?? $o['version'] }} · {{ \Illuminate\Support\Str::limit($o['proveedor'], 28) }} · {{ $o['curso'] !== null ? 'versión '.$o['curso']['numero'].' por aprobar' : mb_strtolower($o['etiqueta']) }}</span>
                                </a>
                            @empty
                                <span class="tq-ab-suave">ninguna todavía</span>
                            @endforelse
                        </div>
                        @if ($x['lineas'] !== [])
                            <div class="tq-ab-envoltura">
                                <table class="tq-ab-tabla">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th class="tq-ab-num">Pedido</th>
                                            <th class="tq-ab-num">Ordenado</th>
                                            <th class="tq-ab-num">Recibido</th>
                                            <th class="tq-ab-num">Falta</th>
                                            <th style="min-width: 8rem">Avance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($x['lineas'] as $l)
                                            <tr>
                                                <td>
                                                    {{ $l['descripcion'] }}
                                                    @if ($l['despacho'])<span class="tq-ab-nota tq-ab-suave">Del Almacén Central</span>@endif
                                                    @foreach ($l['avisos'] as $a)
                                                        <span @class(['tq-ab-nota', 'tq-ab-ambar' => in_array($a['tono'], ['ambar', 'coral'], true)]) @style(['color: var(--ab-acento)' => $a['tono'] === 'acento'])>{{ $a['texto'] }}</span>
                                                    @endforeach
                                                </td>
                                                <td class="tq-ab-num">{{ $num($l['pedido']) }} <span class="tq-ab-suave" style="font-size: 0.75rem">{{ $l['unidad'] }}</span></td>
                                                <td class="tq-ab-num">{{ $num($l['ordenado']) }}</td>
                                                <td class="tq-ab-num">{{ $num($l['recibido']) }}</td>
                                                <td class="tq-ab-num" style="font-weight: 600">{{ $num($l['falta']) }}</td>
                                                <td>
                                                    <div class="tq-ab-barra" title="Ordenado {{ $l['pOrd'] }} % · recibido {{ $l['pRec'] }} %">
                                                        <span class="tq-ab-ord" style="width: {{ $l['pOrd'] }}%"></span>
                                                        <span class="tq-ab-rec" style="width: {{ $l['pRec'] }}%"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="tq-ab-caja tq-ab-vacio">No hay requerimientos con ese filtro.</div>
                @endforelse

                <div class="tq-ab-leyenda">
                    <span><i style="background: var(--ab-ordenado)"></i>Ordenado</span>
                    <span><i style="background: var(--ab-acento)"></i>Recibido</span>
                </div>
                @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pie']])
            </section>
        </div>
    </div>

    {{-- Sin tabla en la página, los paneles de las acciones se dibujan aquí (Filament los deja a la tabla). --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
