{{-- Observación 13.7 (MV-125): Para el contador: una tarjeta por mes con lo que lleva, su estado y sus tres archivos; aviso de lo que conviene revisar antes. --}}
@php($s = fn ($m) => 'S/ '.number_format((float) $m, 2))
<x-filament-panels::page>
    @include('finanzas::tesoreria.estilos')
    <div class="tq-fz">
        <style>
            .tq-fz-libros { display: grid; grid-template-columns: 1fr auto auto; gap: 0.25rem 0.9rem; font-size: 0.84rem; align-items: baseline; }
        </style>
        <p class="tq-fz-sub" style="margin: 0">Archivos CSV que abren en Excel (separados por punto y coma, con tildes); cada fila lleva su cuenta contable: ventas 12121 / 40111 / 70321, compras 60xx-63xx / 40111 / 42121, caja y bancos 10411 / 1013.</p>
        <div class="tq-fz-rejilla" data-col="3">
            @foreach ($meses as $m)
                <article class="tq-fz-tarjeta" data-tono="{{ $m['exportado'] ? 'verde' : 'ambar' }}" wire:key="mes-{{ $m['mes'] }}">
                    <div class="tq-fz-fila"><span class="tq-fz-titulo">{{ $m['nombre'] }}</span><span class="tq-fz-insignia">{{ $m['exportado'] ? 'Exportado' : 'Pendiente' }}</span></div>
                    <div class="tq-fz-libros">
                        <span class="tq-fz-sub">Ventas</span><span class="n">{{ $m['ventas']['n'] }}</span><span class="n tq-fz-monto">{{ $s($m['ventas']['total']) }}</span>
                        <span class="tq-fz-sub">Compras</span><span class="n">{{ $m['compras']['n'] }}</span><span class="n tq-fz-monto">{{ $s($m['compras']['total']) }}</span>
                        <span class="tq-fz-sub">Movimientos</span><span class="n">{{ $m['movimientos']['n'] }}</span><span></span>
                    </div>
                    @if ($m['exportado'])
                        <div class="tq-fz-sub tq-fz-verde">Exportado el {{ $m['exportado_el'] }} por {{ $m['exportado_por'] }}</div>
                    @elseif ($m['libros'] !== [])
                        <div class="tq-fz-sub">Bajado: {{ implode(', ', $m['libros']) }}; faltan los demás.</div>
                    @endif
                    @if ($m['avisos'] !== [] && ! $m['exportado'])
                        <div class="tq-fz-aviso" data-tono="ambar">Antes de exportar: {{ implode(' · ', $m['avisos']) }}.</div>
                    @endif
                    <div style="display: flex; flex-wrap: wrap; gap: 0.4rem">
                        @foreach (['ventas' => 'Ventas', 'compras' => 'Compras', 'caja' => 'Movimientos'] as $libro => $nombre)
                            <button type="button" class="tq-fz-boton" @if (in_array($libro, $m['libros'], true)) data-tono="verde" @endif wire:click="exportar('{{ $m['mes'] }}', '{{ $libro }}')" title="Bajar el registro de {{ mb_strtolower($nombre) }} de {{ $m['nombre'] }}">↓ {{ $nombre }}</button>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
