{{-- MV-229: la ficha única de un producto: lo que es (con su foto, su ficha técnica y su precio), cuánto hay en cada almacén, su kardex y sus series (MV-108). --}}
@php
    $d = $this->datos();
    $p = $d['p'];
    $soles = fn ($m) => $m === null ? '—' : 'S/ '.number_format((float) $m, 2);
    $n = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $estados = ['en_almacen' => 'En almacén', 'danada' => 'Dañada', 'despachada' => 'Despachada', 'instalada' => 'Instalada', 'en_reparacion' => 'En reparación', 'baja' => 'De baja'];
@endphp
<x-filament-panels::page>
    <style>
        .tq-it-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 14px 16px; }
        .dark .tq-it-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-it-tabla { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-it-tabla th { text-align: start; font-size: 12px; font-weight: 600; color: var(--gray-500); padding: 6px 8px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); white-space: nowrap; }
        .tq-it-tabla td { padding: 7px 8px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); vertical-align: top; }
        .tq-it-num { text-align: end; }
        .tq-it-chip { font-size: 12px; padding: 3px 10px; border-radius: 999px; border: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-it-chip[aria-pressed="true"] { border-color: var(--primary-500); color: var(--primary-700); font-weight: 600; }
        .tq-it-foto { width: 112px; height: 112px; border-radius: 12px; overflow: hidden; display: grid; place-items: center; font-weight: 700; font-size: 20px; background: color-mix(in oklab, var(--primary-500) 12%, transparent); color: var(--primary-700); }
        .dark .tq-it-foto { color: var(--primary-300); }
        .tq-it-foto img { width: 100%; height: 100%; object-fit: cover; }
        .tq-it-dos { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 24rem), 1fr)); gap: 14px; }
        .tq-it-datos { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 10px 16px; margin-top: 8px; font-size: 13px; }
        .tq-it-datos dt { font-size: 12px; color: var(--gray-500); }
    </style>
    <div style="display: flex; flex-direction: column; gap: 14px">
        <div><a href="{{ \App\Modules\Erp\Almacen\Filament\Pages\PortadaAlmacen::getUrl(array_filter(['a' => $this->almacen, 'existencias' => $this->almacen ? 'con' : null])) }}" wire:navigate style="font-size: 13px; color: var(--primary-600)">← Volver a Productos</a></div>
        <section class="tq-it-card" style="display: flex; gap: 16px; align-items: flex-start; flex-wrap: wrap">
            <div class="tq-it-foto">@if ($p['foto'])<img src="{{ $p['foto'] }}" alt="Foto de {{ $p['descripcion'] }}">@else<span>{{ mb_substr(\Illuminate\Support\Str::before($p['codigo'], '-'), 0, 3) }}</span>@endif</div>
            <div style="flex: 1; min-width: 16rem">
                <div style="font-family: ui-monospace, monospace; font-size: 12px; color: var(--gray-500)">{{ $p['codigo'] }}</div>
                <h1 style="font-size: 20px; font-weight: 700">{{ $p['descripcion'] }}</h1>
                <div style="font-size: 13px; color: var(--gray-500)">{{ $p['linea'] }} › {{ $p['familia'] }}</div>
                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px">
                    @foreach (array_filter([$p['es_servicio'] ? 'Servicio' : ($d['kit'] ? 'Kit' : null), $p['requiere_serie'] ? 'Con serie' : null, $p['es_activo'] ? null : 'Descontinuado']) as $etq)<span class="tq-it-chip">{{ $etq }}</span>@endforeach
                </div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap">@foreach ([$this->descontinuarAction, $this->recetaAction, $this->limitesAction, $this->precioAction, $this->editarAction] as $boton)@if ($boton->isVisible()){{ $boton }}@endif @endforeach</div>
        </section>

        <div class="tq-it-dos">
            <section class="tq-it-card">
                <strong style="font-size: 14px">Qué es</strong>
                <dl class="tq-it-datos">
                    @foreach (['Unidad' => $p['unidad'].' ('.$p['und'].')', 'Marca y modelo' => $p['marca'] ?: '—', 'Nombre corto' => $p['corta'] ?? '—'] + ($p['es_servicio'] ? [] : ['Código del Estado' => $p['cubso'] ?? 'Falta']) as $t => $v)
                        <div><dt>{{ $t }}</dt><dd>{{ $v }}</dd></div>
                    @endforeach
                </dl>
                <div style="margin-top: 12px; font-size: 12px; color: var(--gray-500)">Ficha técnica</div>
                <div style="font-size: 13px; white-space: pre-line">{{ $p['ficha_tecnica'] ?? ($p['pdf'] ? '' : 'Todavía no tiene: se escribe con «Editar».') }}</div>
                @if ($p['pdf'])<a href="{{ $p['pdf'] }}" target="_blank" style="font-size: 13px; color: var(--primary-600)">Ver el PDF del fabricante</a>@endif
            </section>
            <section class="tq-it-card">
                <strong style="font-size: 14px">Precio de referencia</strong>
                @if ($p['precio'])
                    <div style="font-size: 24px; font-weight: 700; margin-top: 6px; font-variant-numeric: tabular-nums">{{ $soles($p['precio']['precio']) }}</div>
                    <div style="font-size: 13px; color: var(--gray-500)">sin IGV, desde el {{ $p['precio']['desde']->format('d/m/Y') }} · costo {{ $soles($p['precio']['costo']) }} · margen objetivo {{ $p['precio']['margen'] === null ? '—' : $n($p['precio']['margen']).' %' }}</div>
                @else
                    <div style="font-size: 14px; margin-top: 6px; color: #C2532F; font-weight: 600">Sin precio: todavía no se puede cotizar con su precio.</div>
                @endif
                @if (count($p['historia']) > 1)
                    <table class="tq-it-tabla" style="margin-top: 10px">
                        <thead><tr><th>Desde</th><th>Hasta</th><th class="tq-it-num">Precio</th><th class="tq-it-num">Costo</th><th class="tq-it-num">Margen</th><th>Origen</th></tr></thead>
                        <tbody>@foreach ($p['historia'] as $h)<tr style="{{ $h['vigente'] ? 'font-weight: 600' : '' }}"><td>{{ $h['desde'] }}</td><td>{{ $h['hasta'] ?? 'vigente' }}</td><td class="tq-it-num">{{ $soles($h['precio']) }}</td><td class="tq-it-num">{{ $soles($h['costo']) }}</td><td class="tq-it-num">{{ $h['margen'] === null ? '—' : $n($h['margen']).' %' }}</td><td>{{ $h['origen'] }}</td></tr>@endforeach</tbody>
                    </table>
                @endif
            </section>
        </div>

        @unless ($p['es_servicio'])
        <section class="tq-it-card">
            <strong style="font-size: 14px">Stock por almacén</strong>
            <table class="tq-it-tabla" style="margin-top: 6px">
                <thead><tr><th>Almacén</th><th class="tq-it-num">Stock</th><th class="tq-it-num">Reservado</th><th class="tq-it-num">Dañado</th><th class="tq-it-num">Costo prom.</th><th class="tq-it-num">Mínimo</th><th class="tq-it-num">Máximo</th></tr></thead>
                <tbody>
                    @forelse ($d['stock'] as $s)
                        <tr><td>{{ $s['nombre'] }}</td><td class="tq-it-num">{{ $n($s['cantidad']) }}</td><td class="tq-it-num">{{ $n($s['reservado']) }}</td><td class="tq-it-num">{{ $n($s['danado']) }}</td>
                            <td class="tq-it-num">{{ $soles($s['costo_promedio']) }}</td><td class="tq-it-num">{{ $n($s['stock_minimo']) ?: '—' }}</td><td class="tq-it-num">{{ $n($s['stock_maximo']) ?: '—' }}</td></tr>
                    @empty
                        <tr><td colspan="7" style="color: var(--gray-500)">Sin stock en ningún almacén.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @if ($d['receta'] !== [])
            <section class="tq-it-card">
                <strong style="font-size: 14px">Receta del kit</strong>
                <div style="font-size: 13px; margin-top: 6px">@foreach ($d['receta'] as $c){{ $c['descripcion'] }} × {{ $n($c['cantidad']) }} {{ $c['und'] }}@if (! $loop->last) · @endif @endforeach</div>
            </section>
        @endif

        <section class="tq-it-card">
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 6px">
                <strong style="font-size: 14px; flex: 1">Kardex</strong>
                <button type="button" class="tq-it-chip" aria-pressed="{{ $this->almacen === null ? 'true' : 'false' }}" wire:click="$set('almacen', null)">Todos</button>
                @foreach ($d['almacenes'] as $id => $nombre)
                    <button type="button" class="tq-it-chip" aria-pressed="{{ (int) $this->almacen === (int) $id ? 'true' : 'false' }}" wire:click="$set('almacen', {{ $id }})">{{ $nombre }}</button>
                @endforeach
            </div>
            <div style="overflow-x: auto">
                <table class="tq-it-tabla">
                    <thead><tr><th>Fecha</th><th>Tipo</th><th>Documento</th>@if ($this->almacen === null)<th>Almacén</th>@endif<th class="tq-it-num">Entrada</th><th class="tq-it-num">Salida</th><th class="tq-it-num">Saldo</th><th class="tq-it-num">Costo</th><th class="tq-it-num">Costo prom.</th></tr></thead>
                    <tbody>
                        @forelse ($d['kardex'] as $k)
                            <tr>
                                <td style="white-space: nowrap">{{ $k['fecha'] }}</td>
                                <td>{{ $k['tipo'] }}@if ($k['motivo'])<div style="font-size: 11px; color: var(--gray-500)">{{ $k['motivo'] }}</div>@endif @if ($k['series'] !== [])<div style="font-size: 11px; color: var(--gray-500)">{{ implode(', ', $k['series']) }}</div>@endif</td>
                                <td style="font-size: 12px">{{ $k['documento'] }}@if ($k['referencia'])<div style="color: var(--gray-500)">{{ $k['referencia'] }}</div>@endif</td>
                                @if ($this->almacen === null)<td style="font-size: 12px">{{ $k['almacen'] }}</td>@endif
                                <td class="tq-it-num">{{ $n($k['entrada']) }}</td><td class="tq-it-num">{{ $n($k['salida']) }}</td>
                                <td class="tq-it-num" style="font-weight: 600">{{ $this->almacen === null ? '' : $n($k['saldo']) }}</td>
                                <td class="tq-it-num">{{ $soles($k['costo']) }}</td><td class="tq-it-num">{{ $this->almacen === null ? '' : $soles($k['promedio']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" style="color: var(--gray-500)">Sin movimientos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($this->almacen === null)<div style="font-size: 12px; color: var(--gray-500); margin-top: 6px">El saldo y el costo promedio se leen por almacén: elige uno.</div>@endif
        </section>

        @if ($p['requiere_serie'])
            <section class="tq-it-card">
                <strong style="font-size: 14px">Series ({{ count($d['series']) }})</strong>
                <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px">
                    @foreach ($d['series'] as $s)
                        <a href="{{ \App\Modules\Erp\Almacen\Filament\Pages\SeriesAlmacen::getUrl(['s' => $s['serie']]) }}" wire:navigate class="tq-it-chip" style="font-family: ui-monospace, monospace" title="{{ $estados[$s['estado']] ?? $s['estado'] }}{{ $s['almacen'] ? ' · '.$s['almacen'] : '' }}{{ $s['proyecto'] ? ' · '.$s['proyecto'] : '' }}">{{ $s['serie'] }} · {{ $estados[$s['estado']] ?? $s['estado'] }}</a>
                    @endforeach
                </div>
            </section>
        @endif
        @endunless
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
