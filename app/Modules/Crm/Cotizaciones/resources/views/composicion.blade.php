{{--
    Observación 23.1 (MV-200, D4): la composición de la cotización por línea de producto: una barra con cuánto de su
    subtotal sin IGV es de cada línea (la foto de cada renglón). La de la oportunidad va primero y en el color de acento;
    mezclar líneas no se bloquea, solo se ve. Claro y oscuro.
--}}
@php
    $colores = ['#0e7490', '#7c6fd6', '#b7894a', '#5b8c5a', '#8a8f98', '#c26d9a'];
    $lineas = app(\App\Modules\Nucleo\Services\LineasSolucionService::class);
    $i = 0;
    $tramos = array_map(function (array $c) use ($propia, $colores, &$i): array {
        return [...$c, 'color' => $c['linea_id'] === $propia ? 'var(--primary-600)' : $colores[$i++ % count($colores)]];
    }, $composicion);
    usort($tramos, fn (array $a, array $b): int => ($b['linea_id'] === $propia) <=> ($a['linea_id'] === $propia));
@endphp
<div class="tq-cot-comp">
    <style>
        .tq-cot-comp { display: flex; flex-direction: column; gap: 10px; }
        .tq-cot-comp-barra { display: flex; height: 14px; border-radius: 999px; overflow: hidden; background: var(--gray-100); gap: 2px; }
        .dark .tq-cot-comp-barra { background: rgb(255 255 255 / .06); }
        .tq-cot-comp-barra > span { display: block; height: 100%; min-width: 3px; }
        .tq-cot-comp-leyenda { display: flex; flex-wrap: wrap; gap: 6px 22px; font-size: 13px; }
        .tq-cot-comp-leyenda > span { display: inline-flex; align-items: center; gap: 7px; }
        .tq-cot-comp-leyenda i { width: 10px; height: 10px; border-radius: 3px; flex: none; }
        .tq-cot-comp-leyenda .ico { color: var(--gray-500); display: inline-flex; }
        .tq-cot-comp-leyenda b { font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-cot-comp-leyenda small { color: var(--gray-500); font-variant-numeric: tabular-nums; }
        .tq-cot-comp-nota { font-size: 12px; color: var(--gray-500); }
        .dark .tq-cot-comp-barra > span[data-propia] { background: var(--primary-400) !important; }
    </style>
    <div class="tq-cot-comp-barra" role="img" aria-label="{{ implode(', ', array_map(fn (array $t): string => $t['linea'].' '.$t['pct'].' %', $tramos)) }}">
        @foreach ($tramos as $t)
            <span style="width: {{ max(0.5, (float) $t['pct']) }}%; background: {{ $t['color'] }}" @if ($t['linea_id'] === $propia) data-propia @endif title="{{ $t['linea'] }} · {{ $t['pct'] }} %"></span>
        @endforeach
    </div>
    <div class="tq-cot-comp-leyenda">
        @foreach ($tramos as $t)
            <span><i style="background: {{ $t['color'] }}"></i><span class="ico">{!! $lineas->icono($t['linea_id'], 15) !!}</span>{{ $t['linea'] }} <b>{{ number_format((float) $t['pct'], 0) }} %</b> <small>{{ $moneda }} {{ number_format((float) $t['monto'], 2) }}</small></span>
        @endforeach
    </div>
    @if (count($tramos) > 1)
        <div class="tq-cot-comp-nota">La oportunidad es de {{ collect($tramos)->firstWhere('linea_id', $propia)['linea'] ?? 'otra línea' }}: lo demás es de otras líneas de producto. Cada renglón guarda su línea; si después el producto cambia de rama, lo cotizado no se mueve.</div>
    @endif
</div>
