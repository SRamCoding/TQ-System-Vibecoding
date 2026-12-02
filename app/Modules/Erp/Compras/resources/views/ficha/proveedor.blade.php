{{-- Observación 10.2 (lienzo `abastecer/Plan.dc.html`, MV-109): la calificación del proveedor en su ficha. --}}
@php
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $estrellas = \App\Modules\Erp\Compras\Services\ProveedoresService::dibujo($c['estrellas']);
@endphp
<div style="display: flex; flex-direction: column; gap: 16px">
    @if ($c['ordenes'] === 0)
        <p style="color: var(--gray-500); font-size: 14px">No hay órdenes con esta empresa en los últimos 12 meses: todavía no tiene calificación.</p>
    @else
        <div style="display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap">
            <span style="font-size: 26px; color: #D9A21B; letter-spacing: 2px">{{ $estrellas }}</span>
            <span style="color: var(--gray-500); font-size: 13px">sale sola de las órdenes, recepciones y devoluciones de los últimos 12 meses</span>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(9.5rem, 1fr)); gap: 10px">
            @foreach ([
                ['Órdenes en 12 meses', $c['ordenes']],
                ['Entregó a tiempo', $c['a_tiempo'] === null ? '—' : $c['a_tiempo'].' %'],
                ['Atraso promedio', $c['atraso_promedio'] === null ? '—' : $c['atraso_promedio'].' días'],
                ['Devoluciones por fallas', $c['devoluciones']],
                ['Precio contra el promedio', $c['precio_vs_promedio'] === null ? '—' : ((float) $c['precio_vs_promedio'] > 0 ? '+' : '').$c['precio_vs_promedio'].' %'],
                ['Comprado en 12 meses', $soles($c['comprado'])],
            ] as [$t, $v])
                <div style="border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 12px; padding: 10px 14px; background: var(--tq-superficie, white)">
                    <div style="font-size: 12px; color: var(--gray-500)">{{ $t }}</div>
                    <div style="font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums">{{ $v }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($acuerdos->isNotEmpty())
        <div>
            <div style="font-weight: 600; font-size: 14px; margin-bottom: 6px">Acuerdos de precio vigentes</div>
            @foreach ($acuerdos as $a)
                <div style="font-size: 13px">{{ $a->descripcion }} · <span style="font-variant-numeric: tabular-nums">{{ $soles($a->precio) }}</span> · hasta {{ \Carbon\CarbonImmutable::parse($a->vigente_hasta)->format('d/m/Y') }}</div>
            @endforeach
        </div>
    @endif

    @if ($ordenes->isNotEmpty())
        <div>
            <div style="font-weight: 600; font-size: 14px; margin-bottom: 6px">Últimas órdenes</div>
            @foreach ($ordenes as $o)
                <a href="{{ \App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages\VerOrden::getUrl(['record' => $o->id]) }}" style="display: flex; gap: 10px; font-size: 13px; padding: 4px 0" wire:navigate>
                    <span style="font-family: ui-monospace, monospace">{{ $o->codigo }}</span>
                    <span>{{ \Carbon\CarbonImmutable::parse($o->fecha)->format('d/m/Y') }}</span>
                    <span style="color: var(--gray-500)">{{ \App\Modules\Erp\Compras\Services\ComprasService::ESTADOS_ORDEN[$o->estado] ?? $o->estado }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <div>
        <div style="font-weight: 600; font-size: 14px; margin-bottom: 6px">Comentarios del equipo</div>
        @forelse ($c['comentarios'] as $k)
            <div style="font-size: 13px; padding: 4px 0">«{{ $k['comentario'] }}» <span style="color: var(--gray-500)">· {{ $k['name'] }} · {{ \Carbon\CarbonImmutable::parse($k['created_at'])->format('d/m/Y') }}</span></div>
        @empty
            <div style="font-size: 13px; color: var(--gray-500)">Sin comentarios.</div>
        @endforelse
        @if ($puedeComentar)
            <form wire:submit="comentar" style="display: flex; gap: 8px; margin-top: 8px; max-width: 36rem">
                <x-filament::input.wrapper style="flex: 1"><x-filament::input type="text" wire:model="comentario" maxlength="500" placeholder="Atiende rápido el teléfono; embala bien." /></x-filament::input.wrapper>
                <x-filament::button type="submit" size="sm" color="gray">Anotar</x-filament::button>
            </form>
        @endif
    </div>
</div>
