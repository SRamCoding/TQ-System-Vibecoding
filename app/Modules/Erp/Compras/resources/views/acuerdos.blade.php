{{-- Observación 10.2 (lienzo `abastecer/Entregas.dc.html`, MV-109): los acuerdos de precio con cuántas veces se usaron. --}}
@php
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $acuerdos = $this->acuerdos();
@endphp
<x-filament-panels::page>
    <style>
        .tq-acu { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; overflow: hidden; }
        .dark .tq-acu { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-acu table { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-acu th { text-align: start; font-size: 12px; font-weight: 600; color: var(--gray-500); padding: 10px 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); white-space: nowrap; }
        .tq-acu td { padding: 11px 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); vertical-align: top; }
        .tq-acu tr:last-child td { border-bottom: 0; }
        .tq-acu .num { text-align: end; }
        .tq-acu-tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 6px; padding: 1px 7px; margin-inline-start: 6px; }
    </style>
    <div class="tq-acu" style="overflow-x: auto">
        <table>
            <thead><tr><th>Ítem</th><th>Proveedor</th><th class="num">Precio</th><th>Vigencia</th><th class="num">Usado</th><th class="num">Comprado con el acuerdo</th><th></th></tr></thead>
            <tbody>
                @forelse ($acuerdos as $a)
                    <tr style="{{ $a['vigente'] ? '' : 'opacity: .55' }}">
                        <td><span style="font-family: ui-monospace, monospace; font-size: 12px; color: var(--gray-500)">{{ $a['producto_codigo'] }}</span><br>{{ $a['producto'] }}</td>
                        <td>{{ $a['proveedor'] }}@if ($a['nota'])<br><span style="font-size: 12px; color: var(--gray-500)">{{ $a['nota'] }}</span>@endif</td>
                        <td class="num" style="font-weight: 700">{{ $soles($a['precio']) }}</td>
                        <td style="white-space: nowrap">hasta {{ str_replace('.', '', \Carbon\CarbonImmutable::parse($a['vigente_hasta'])->locale('es')->translatedFormat('M Y')) }}
                            @if ($a['vence_pronto'])<span class="tq-acu-tag" style="background: color-mix(in oklab, #E7B416 22%, transparent); color: {{ $tono('#8A6100') }}">vence pronto</span>@endif
                            @if (! $a['vigente'])<span class="tq-acu-tag" style="background: var(--gray-100); color: var(--gray-600)">{{ $a['activo'] ? 'vencido' : 'terminado' }}</span>@endif
                        </td>
                        <td class="num">{{ $a['usos'] }} {{ $a['usos'] === 1 ? 'vez' : 'veces' }}</td>
                        <td class="num">{{ $soles($a['monto']) }}</td>
                        <td class="num">@if ($a['vigente']){{ ($this->terminarAction)(['acuerdo' => $a['id']]) }}@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color: var(--gray-500); padding: 18px">Todavía no hay acuerdos de precio.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
