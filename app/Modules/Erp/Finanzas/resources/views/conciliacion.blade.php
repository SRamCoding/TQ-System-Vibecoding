{{-- Observación 10.3 (lienzo `cobranza/Conciliacion.dc.html`, MV-110): los abonos del banco y su factura. --}}
@php
    $lineas = $this->lineas();
    $e = $this->ultimo();
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $color = ['coincide' => '#17785A', 'probable' => '#9A6A0E', 'sin_factura' => '#B0423A'];
@endphp
<x-filament-panels::page>
    <style>
        .tq-con { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; overflow: hidden; }
        .dark .tq-con { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-con table { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-con th { text-align: start; font-size: 12px; font-weight: 600; color: var(--gray-500); padding: 10px 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-con td { padding: 10px 14px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); vertical-align: middle; }
    </style>
    <div class="tq-arranque">
        <p style="font-size: 14px">@if ($e)<b>Estado de cuenta · {{ $e->cuenta }}</b> <span style="color: var(--gray-500)">· subido {{ \Carbon\CarbonImmutable::parse($e->created_at)->setTimezone('America/Lima')->format('d/m H:i') }} · {{ $e->total }} abonos · {{ $e->solas }} unidos solos</span>@endif</p>
        @include('nucleo::filament.arranque.botones')
    </div>
    <div class="tq-con" style="overflow-x: auto">
        <table>
            <thead><tr><th>Fecha</th><th>Movimiento del banco</th><th style="text-align: end">Monto</th><th>Se une con</th><th>Cómo</th><th></th></tr></thead>
            <tbody>
                @forelse ($lineas as $l)
                    <tr>
                        <td style="white-space: nowrap">{{ str_replace('.', '', \Carbon\CarbonImmutable::parse($l['fecha'])->locale('es')->translatedFormat('j M')) }}</td>
                        <td style="font-family: ui-monospace, monospace; font-size: 12px">{{ $l['descripcion'] }}@if ($l['referencia'])<br><span style="color: var(--gray-500)">op. {{ $l['referencia'] }}</span>@endif</td>
                        <td style="text-align: end; font-weight: 600; white-space: nowrap">{{ $soles($l['monto']) }}</td>
                        <td>@if ($l['comprobante_id'])<a href="{{ \App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura::getUrl(['comprobante' => $l['comprobante_id']]) }}" wire:navigate>{{ $l['destino'] === 'detraccion' ? 'Cuenta de detracciones · ' : '' }}{{ $l['serie_numero'] }} · {{ \Illuminate\Support\Str::limit($l['razon_social'], 30) }}</a>@else — @endif</td>
                        <td><span style="font-size: 12px; font-weight: 600; color: {{ $tono($color[$l['propuesta']] ?? '#5F5B53') }}">{{ $l['como'] }}</span></td>
                        <td style="text-align: end; white-space: nowrap">
                            @if ($l['comprobante_id']){{ ($this->confirmarAction)(['linea' => $l['id']]) }}@endif
                            {{ ($this->asignarAction)(['linea' => $l['id']]) }}
                            {{ ($this->ignorarAction)(['linea' => $l['id']]) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color: var(--gray-500); padding: 18px">No hay abonos por revisar. Sube el estado de cuenta del banco (Excel o CSV).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
