{{--
    Observación 23.7 (MV-206): la portada de Órdenes (lienzo `abastecer-herramientas-ordenes/Ordenes.dc.html`): «qué le
    pedimos a cada proveedor y en qué va». Filtros a la izquierda; al centro el buscador y la lista: orden y versión
    (con la que está por aprobar), proveedor y requerimiento, estado, total, entrega (vencida en ámbar) y lo recibido.
--}}
@php
    $d = $this->datos();
    $soles = fn ($m): string => 'S/ '.number_format((float) $m, 2);
@endphp
<x-filament-panels::page>
    @include('compras::abastecer.estilos')
    <div class="tq-ab">
        <div class="tq-ab-cuerpo">
            <aside class="tq-ab-caja tq-ab-filtros" aria-label="Filtros">
                @include('compras::abastecer.proyectos', ['proyectos' => $d['op']['proyectos']])
                <div>
                    <h3>Estado</h3>
                    @foreach ($d['op']['estados'] as $e)
                        <label @class(['tq-ab-op', 'tq-cero' => $e['cantidad'] === 0])>
                            <x-filament::input.checkbox wire:model.live="estados" value="{{ $e['clave'] }}" />
                            <span class="tq-ab-punto" data-tono="{{ $e['tono'] }}"></span>{{ $e['etiqueta'] }}<span class="tq-n">{{ $e['cantidad'] }}</span>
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
                            @if ($a['tono'])<span class="tq-ab-punto" data-tono="{{ $a['tono'] === 'coral' ? 'ambar' : $a['tono'] }}"></span>@endif
                            {{ $a['etiqueta'] }}<span class="tq-n">{{ $a['cantidad'] }}</span>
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
                    <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por número, proveedor, requerimiento o producto" aria-label="Buscar orden" />
                </x-filament::input.wrapper>
                </div>
                <p class="tq-ab-suave" style="font-size: 0.85rem">
                    {{ $d['cuantas'] }} {{ $d['cuantas'] === 1 ? 'orden' : 'órdenes' }} · {{ $soles($d['total']) }} sin IGV
                </p>
                <div class="tq-ab-caja tq-ab-envoltura">
                    <table class="tq-ab-tabla">
                        <thead>
                            <tr>
                                <th>Orden</th>
                                <th>Proveedor · requerimiento</th>
                                <th>Estado</th>
                                <th class="tq-ab-num">Total</th>
                                <th>Entrega</th>
                                <th style="min-width: 9rem">Recibido</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($d['filas'] as $f)
                                <tr class="tq-ab-fila" wire:key="o-{{ $f['id'] }}" data-tq-enlace="{{ \App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages\VerOrden::getUrl(['record' => $f['id']]) }}">
                                    <td>
                                        <a href="{{ \App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages\VerOrden::getUrl(['record' => $f['id']]) }}" wire:navigate class="tq-ab-mono" style="font-weight: 600; white-space: nowrap">{{ $f['codigo'] }}</a>
                                        <span class="tq-ab-nota tq-ab-suave">versión {{ $f['version'] }}</span>
                                    </td>
                                    <td>
                                        <span style="font-weight: 500">{{ $f['proveedor'] ?? '—' }}</span>
                                        <span class="tq-ab-nota tq-ab-suave">{{ $f['req'] ? $f['req']->codigo.' · '.\Illuminate\Support\Str::limit($f['req']->descripcion, 50) : 'Sin requerimiento (orden directa)' }}</span>
                                    </td>
                                    <td>
                                        <span class="tq-ab-etiqueta" data-tono="{{ $f['tono'] }}">{{ $f['etiqueta'] }}</span>
                                        @if ($f['nota'])<span class="tq-ab-nota tq-ab-ambar">{{ ucfirst($f['nota']) }}</span>@endif
                                    </td>
                                    <td class="tq-ab-num tq-ab-mono">{{ number_format((float) $f['total'], 2) }}</td>
                                    <td>
                                        {{ $f['pactada']?->format('d/m/Y') ?? '—' }}
                                        @if ($f['vencida'])
                                            <span class="tq-ab-nota tq-ab-ambar">Vencida · {{ $f['entrega']['texto'] }}</span>
                                        @elseif ($f['entrega']['estado'] === 'por_vencer')
                                            <span class="tq-ab-nota tq-ab-suave">{{ ucfirst($f['entrega']['texto']) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem">
                                            <div class="tq-ab-barra" style="flex: 1"><span class="tq-ab-rec" style="width: {{ $f['pct'] }}%"></span></div>
                                            <span class="tq-ab-suave" style="font-size: 0.78rem; font-variant-numeric: tabular-nums">{{ $f['pct'] }} %</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="tq-ab-vacio">No hay órdenes con ese filtro.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pie']])
            </section>
        </div>
    </div>

    {{-- Sin tabla en la página, los paneles de las acciones se dibujan aquí (Filament los deja a la tabla). --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
