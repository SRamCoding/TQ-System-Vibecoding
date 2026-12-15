{{-- Observación 10.1 (lienzo `almacen/Main.dc.html`, MV-108): la portada del Almacén. Colores del ambiente (MV-094). --}}
@php
    $d = $this->datos();
    $c = $d['cifras'];
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
@endphp
<x-filament-panels::page>
    <style>
        .tq-alm { display: flex; flex-direction: column; gap: 16px; }
        .tq-alm-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; }
        .dark .tq-alm-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-alm-chips { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .tq-alm-chip { display: inline-flex; flex-direction: column; align-items: flex-start; padding: 6px 14px; border-radius: 12px; border: 1px solid var(--tq-borde, var(--gray-200)); background: var(--tq-superficie, white); font-size: 13px; text-align: start; }
        .tq-alm-chip small { font-size: 11px; color: var(--gray-500); font-variant-numeric: tabular-nums; }
        .tq-alm-chip[aria-pressed="true"] { border-color: var(--primary-500); box-shadow: inset 0 0 0 1px var(--primary-500); background: color-mix(in oklab, var(--primary-500) 8%, var(--tq-superficie, white)); font-weight: 600; }
        .tq-alm-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(10.5rem, 1fr)); gap: 12px; }
        .tq-alm-cifra { padding: 12px 16px; text-align: start; font: inherit; color: inherit; cursor: pointer; transition: box-shadow .15s ease; }
        .tq-alm-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-500) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); }
        .tq-alm-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-alm-cifra .t { font-size: 12px; color: var(--gray-500); }
        .tq-alm-cifra .v { font-size: 21px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-alm-cifra .d { font-size: 12px; color: var(--gray-500); }
        .tq-alm-botones { display: flex; gap: 8px; flex-wrap: wrap; }
        .tq-alm-tabla { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-alm-tabla th { text-align: start; font-size: 12px; font-weight: 600; color: var(--gray-500); padding: 10px 12px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); white-space: nowrap; }
        .tq-alm-tabla td { padding: 10px 12px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); vertical-align: top; }
        .tq-alm-tabla tbody tr { cursor: pointer; }
        .tq-alm-tabla tbody tr:hover { background: color-mix(in oklab, var(--primary-500) 5%, transparent); }
        .tq-alm-num { text-align: end; }
        .tq-alm-tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 6px; padding: 1px 7px; margin-inline-start: 6px; white-space: nowrap; }
    </style>
    <div class="tq-alm">
        {{-- Observación 23.4 (MV-203): Stock y Herramientas, las dos pestañas de Almacén. --}}
        @include('almacen::pestanas', ['actual' => 'stock'])
        <div class="tq-alm-chips">
            @foreach ($d['almacenes'] as $a)
                <button type="button" class="tq-alm-chip" aria-pressed="{{ $a['id'] === (int) $this->almacen ? 'true' : 'false' }}" wire:click="elegir({{ $a['id'] }})">
                    {{ $a['tipo'] === 'central' ? $a['nombre'] : $a['nombre'] }}<small>{{ $soles($a['valor']) }}</small>
                </button>
            @endforeach
            {{ $this->nuevoAlmacenAction }}
            <span style="flex: 1"></span>
            <x-filament::link :href="\App\Modules\Erp\Almacen\Filament\Pages\SeriesAlmacen::getUrl()" icon="heroicon-o-qr-code" wire:navigate>Buscar una serie</x-filament::link>
        </div>

        <section class="tq-alm-cifras">
            <button type="button" class="tq-alm-card tq-alm-cifra" wire:click="mountAction('deDondeSale', { clave: 'valor' })"><div class="t">Valor del stock</div><div class="v">{{ $soles($c['valor']) }}</div><div class="d">{{ $d['actual']['nombre'] ?? '' }} · costo promedio</div></button>
            <button type="button" class="tq-alm-card tq-alm-cifra" wire:click="mountAction('deDondeSale', { clave: 'reservado' })"><div class="t">Reservado para obras</div><div class="v">{{ $soles($c['reservado']) }}</div><div class="d">{{ $c['requerimientos'] }} {{ $c['requerimientos'] === 1 ? 'requerimiento aprobado' : 'requerimientos aprobados' }}</div></button>
            <button type="button" class="tq-alm-card tq-alm-cifra" wire:click="mountAction('deDondeSale', { clave: 'bajo-minimo' })"><div class="t">Bajo el mínimo</div><div class="v" style="color: {{ $c['bajoMinimo'] > 0 ? $tono('#C2453C') : 'inherit' }}">{{ $c['bajoMinimo'] }} {{ $c['bajoMinimo'] === 1 ? 'ítem' : 'ítems' }}</div><div class="d">pedir antes de que falten</div></button>
            <button type="button" class="tq-alm-card tq-alm-cifra" wire:click="mountAction('deDondeSale', { clave: 'devoluciones' })"><div class="t">Devoluciones de obra este mes</div><div class="v">{{ $soles($c['devoluciones']) }}</div><div class="d">bajaron el costo de {{ $c['devolucionesProyectos'] }} {{ $c['devolucionesProyectos'] === 1 ? 'proyecto' : 'proyectos' }}</div></button>
            <button type="button" class="tq-alm-card tq-alm-cifra" wire:click="mountAction('deDondeSale', { clave: 'conteo' })"><div class="t">Último conteo</div>
                @if ($c['ultimoConteo'])
                    <div class="v">{{ str_replace('.', '', $c['ultimoConteo']['fecha']->locale('es')->translatedFormat('d M')) }}</div><div class="d">diferencia {{ $soles($c['ultimoConteo']['diferencia']) }}</div>
                @else
                    <div class="v">—</div><div class="d">sin conteos cerrados</div>
                @endif
            </button>
        </section>

        <div class="tq-alm-botones">
            {{-- Nunca hay ingreso sin orden (decisión de Sebastián): «Recibir» va a las órdenes. --}}
            <x-filament::button size="sm" color="gray" icon="heroicon-o-inbox-arrow-down" tag="a" href="/ordenes" wire:navigate>Recibir</x-filament::button>
            <x-filament::button size="sm" color="gray" icon="heroicon-o-truck" tag="a" href="/requerimientos" wire:navigate>Despachar a obra</x-filament::button>
            {{ $this->devolucionObraAction }}
            {{ $this->transferirAction }}
            {{ $this->consumirAction }}
            @if (\App\Modules\Erp\Compras\Filament\Compras::puede('almacen.contar'))
                <x-filament::button size="sm" color="gray" icon="heroicon-o-clipboard-document-check" wire:click="contar">Contar inventario</x-filament::button>
            @endif
            {{ $this->kitAction }}
            {{ $this->devolverProveedorAction }}
            {{ $this->venderAction }}
        </div>

        <section class="tq-alm-card" style="overflow: hidden">
            <div style="padding: 10px 12px; border-bottom: 1px solid var(--tq-borde, var(--gray-200))">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass" style="max-width: 24rem">
                    <x-filament::input type="search" wire:model.live.debounce.400ms="buscar" placeholder="Buscar por código o ítem…" />
                </x-filament::input.wrapper>
            </div>
            <div style="overflow-x: auto">
                <table class="tq-alm-tabla">
                    <thead><tr><th>Código</th><th>Ítem</th><th>Und.</th><th class="tq-alm-num">Stock</th><th class="tq-alm-num">Reservado</th><th class="tq-alm-num">Disponible</th><th class="tq-alm-num">Costo prom.</th><th>Series / kit</th></tr></thead>
                    <tbody>
                        @forelse ($d['items'] as $i)
                            <tr wire:key="it-{{ $i['id'] }}" data-tq-enlace="{{ \App\Modules\Erp\Almacen\Filament\Pages\FichaItem::getUrl(['producto' => $i['id'], 'a' => $this->almacen]) }}">
                                <td style="font-family: ui-monospace, monospace; font-size: 12px">{{ $i['codigo'] }}</td>
                                <td>
                                    {{ $i['descripcion'] }}
                                    @if ($i['bajoMinimo'])<span class="tq-alm-tag" style="background: color-mix(in oklab, #D9534A 14%, transparent); color: {{ $tono('#B0423A') }}">bajo el mínimo ({{ $n($i['minimo']) }})</span>@endif
                                    @if ($i['contarEsteMes'])<span class="tq-alm-tag" style="background: color-mix(in oklab, #E7B416 22%, transparent); color: {{ $tono('#8A6100') }}">contar este mes</span>@endif
                                    @if ((float) $i['danado'] > 0)<span class="tq-alm-tag" style="background: var(--gray-100); color: var(--gray-600)">{{ $n($i['danado']) }} dañado</span>@endif
                                </td>
                                <td>{{ $i['und'] }}</td>
                                <td class="tq-alm-num">{{ $n($i['stock']) }}</td>
                                <td class="tq-alm-num" style="color: {{ (float) $i['reservado'] > 0 ? $tono('#9A6A0E') : 'inherit' }}">{{ $n($i['reservado']) }}</td>
                                <td class="tq-alm-num" style="font-weight: 700">{{ $n($i['disponible']) }}</td>
                                <td class="tq-alm-num">{{ $soles($i['promedio']) }}</td>
                                <td style="font-size: 12px; color: var(--gray-500)">@if ($i['esKit'])Kit · {{ $i['componentes'] }} componentes @elseif ($i['conSerie'])Con serie · {{ $i['series'] }} @else — @endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="color: var(--gray-500); padding: 18px">Este almacén no tiene ítems{{ $this->buscar !== '' ? ' con esa búsqueda' : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
