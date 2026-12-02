{{-- Observación 10.2 (lienzo `abastecer/Plan.dc.html`, MV-109): el plan de compras por semana. Colores del ambiente. --}}
@php
    $p = $this->plan();
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 0);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $porSemana = collect($p['filas'])->filter(fn ($f) => bccomp($f['falta'], '0', 3) > 0)->groupBy(fn ($f) => $f['semana']->toDateString());
    $estados = ['comprar' => ['comprar', '#C2453C'], 'parte' => ['parte en almacén', '#9A6A0E'], 'almacen' => ['hay en almacén', '#2C5F92'], 'pedido' => ['ya pedido', '#17785A']];
@endphp
<x-filament-panels::page>
    <style>
        .tq-plan-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; }
        .dark .tq-plan-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-plan-chip { padding: 6px 14px; border-radius: 12px; border: 1px solid var(--tq-borde, var(--gray-200)); background: var(--tq-superficie, white); font-size: 13px; }
        .tq-plan-chip[aria-pressed="true"] { border-color: var(--primary-500); box-shadow: inset 0 0 0 1px var(--primary-500); font-weight: 600; }
        .tq-plan table { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-plan th { font-size: 12px; font-weight: 600; color: var(--gray-500); padding: 10px 8px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); white-space: nowrap; text-align: center; }
        .tq-plan th:first-child, .tq-plan td:first-child { text-align: start; padding-inline-start: 14px; }
        .tq-plan td { padding: 9px 6px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); vertical-align: middle; text-align: center; }
        .tq-plan .hoy { background: color-mix(in oklab, var(--primary-500) 6%, transparent); }
        .tq-plan-barra { display: inline-block; border-radius: 8px; padding: 3px 8px; font-size: 11px; font-weight: 600; white-space: nowrap; }
    </style>
    <div style="display: flex; flex-direction: column; gap: 16px">
        <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center">
            @foreach ($this->proyectos() as $id => $nombre)
                <button type="button" class="tq-plan-chip" aria-pressed="{{ $id === $this->proyecto ? 'true' : 'false' }}" wire:click="elegir({{ $id }})">{{ \Illuminate\Support\Str::limit($nombre, 60) }}</button>
            @endforeach
        </div>

        @if ($p['proyecto'] === null)
            <p style="color: var(--gray-500)">No hay proyectos en preparación o en ejecución con presupuesto vigente.</p>
        @elseif ($p['sinApu'])
            <div class="tq-plan-card" style="padding: 16px; color: var(--gray-500)">El presupuesto vigente de {{ $p['proyecto']->codigo }} no tiene análisis de precios con materiales del catálogo: no hay de dónde sacar qué comprar.</div>
        @else
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center">
                @foreach ($porSemana as $lunes => $filas)
                    @if (\App\Modules\Erp\Compras\Filament\Compras::puede(\App\Modules\Erp\Compras\Services\ComprasService::PERMISO_REQUERIR))
                        <x-filament::button size="sm" :color="$loop->first ? 'primary' : 'gray'" icon="heroicon-o-document-plus" wire:click="crearSemana('{{ $lunes }}')">Crear requerimientos de S{{ \Carbon\CarbonImmutable::parse($lunes)->isoWeek() }} ({{ $filas->count() }})</x-filament::button>
                    @endif
                    @break($loop->iteration === 3)
                @endforeach
                <span style="flex: 1"></span>
                {{ $this->iniciosAction }}
            </div>

            <section class="tq-plan-card tq-plan" style="overflow-x: auto">
                <table>
                    <thead>
                        <tr><th>Ítem · partida</th>
                            @foreach ($p['semanas'] as $s)<th @class(['hoy' => $loop->first])>S{{ $s->isoWeek() }}<br><span style="font-weight: 400">{{ $s->format('d/m') }}</span></th>@endforeach
                            <th style="text-align: end; padding-inline-end: 14px">Monto</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($p['filas'] as $f)
                            @php [$etiqueta, $color] = $estados[$f['estado']]; @endphp
                            <tr>
                                <td style="min-width: 16rem">
                                    <div style="font-weight: 600">{{ $f['descripcion'] }} ({{ $n($f['necesita']) }} {{ $f['und'] }})</div>
                                    <div style="font-size: 12px; color: var(--gray-500)">{{ $f['partida'] }} {{ $f['partida_nombre'] }} · empieza {{ $f['inicio']->format('d/m') }}{{ $f['con_fecha_propia'] ? '' : ' (inicio del proyecto)' }} · entrega {{ $f['plazo'] }} d</div>
                                    @if (bccomp($f['pedido'], '0', 3) > 0 || bccomp($f['almacen'], '0', 3) > 0)
                                        <div style="font-size: 12px; color: var(--gray-500)">pedido {{ $n($f['pedido']) }} · en almacén {{ $n($f['almacen']) }}</div>
                                    @endif
                                </td>
                                @foreach ($p['semanas'] as $s)
                                    <td @class(['hoy' => $loop->first])>
                                        @if ($f['semana']->isSameDay($s))
                                            <span class="tq-plan-barra" style="background: color-mix(in oklab, {{ $color }} 15%, transparent); color: {{ $tono($color) }}" title="{{ $f['tarde'] ? 'Ya debió pedirse: el plazo no alcanza' : '' }}">{{ $etiqueta }}{{ $f['tarde'] && $f['estado'] !== 'pedido' ? ' · tarde' : '' }}</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td style="text-align: end; padding-inline-end: 14px; font-weight: 600; white-space: nowrap">{{ bccomp($f['falta'], '0', 3) > 0 ? $soles($f['monto']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
            <p style="font-size: 12px; color: var(--gray-500)">Sale del presupuesto (partidas y cantidades) y de cuándo empieza cada partida, restando lo ya pedido; lo que hay en almacén se reserva al aprobar el requerimiento. La semana de compra es el inicio menos el plazo de entrega habitual del ítem.</p>
        @endif
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
