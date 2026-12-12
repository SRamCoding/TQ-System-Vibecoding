{{-- MV-143: un rubro de una sede: sus doce meses (barra de presupuesto contra gasto), sus gastos directos y sus traspasos. --}}
@php
    $s = fn ($v) => 'S/ '.number_format((float) $v, 2);
    $max = max(1, ...array_map(fn ($m) => max((float) $m['presupuestado'], (float) $m['gastado']), $l['meses']));
    $nombres = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
@endphp
<div class="tq-g" style="gap: 16px">
    @include('nucleo::filament.gerencia.estilos')
    <style>
        .tq-pl-mes { display: grid; grid-template-columns: 38px minmax(0, 1fr) 150px; gap: 10px; align-items: center; font-size: 12.5px; }
        .tq-pl-mes .dos { display: flex; flex-direction: column; gap: 3px; }
        .tq-pl-mes .dos span { display: block; height: 7px; border-radius: 999px; }
        .tq-pl-mes .p { background: var(--g-gris); }
        .tq-pl-mes .g { background: var(--g-acento); } /* MV-161 */
        .tq-pl-mes .g.pasa { background: var(--g-coral); }
        .tq-pl-mes .n { text-align: right; color: var(--g-suave); }
        .tq-pl-fila { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-top: 1px solid var(--g-borde); font-size: 13px; }
        .tq-pl-fila small { display: block; color: var(--g-suave); font-size: 12px; }
    </style>
    <div class="tq-g-tarjeta-cab" style="cursor: default"><span><b>{{ $s($l['gastado']) }} de {{ $s($l['presupuestado']) }}</b><small>gastado en el año</small></span><span class="tq-g-etiqueta" data-tono="{{ $l['tono'] }}">{{ number_format($l['pct'], 1) }} %</span></div>
    <section style="display: flex; flex-direction: column; gap: 6px">
        <span class="tq-g-et">Mes a mes · presupuesto (gris) contra gasto</span>
        @foreach ($l['meses'] as $m)
            @php($pasa = (float) $m['gastado'] > (float) $m['presupuestado'])
            <div class="tq-pl-mes"><span>{{ $nombres[$m['mes'] - 1] }}</span>
                <span class="dos"><span class="p" style="width: {{ (float) $m['presupuestado'] / $max * 100 }}%"></span><span class="g {{ $pasa ? 'pasa' : '' }}" style="width: {{ max(0.5, (float) $m['gastado'] / $max * 100) }}%"></span></span>
                <span class="n" @if ($pasa) style="color: var(--g-coral)" @endif>{{ number_format((float) $m['gastado'], 0) }} / {{ number_format((float) $m['presupuestado'], 0) }}</span></div>
        @endforeach
    </section>
    <section>
        <span class="tq-g-et">Gastos directos · {{ count($gastos) }}</span>
        @forelse ($gastos as $g)
            <div class="tq-pl-fila"><span>{{ $g['descripcion'] }} <span class="tq-g-etiqueta">{{ $g['origen_nombre'] }}</span><small>{{ $g['fecha'] }} · @if ($g['url'])<a href="{{ $g['url'] }}" style="text-decoration: underline">{{ $g['documento'] ?? $g['numero'] }}</a>@else{{ $g['documento'] ?? $g['numero'] }}@endif · {{ $g['proveedor'] }}@if ($g['exceso']) · <span style="color: var(--g-coral)">pasó el saldo: «{{ $g['exceso'] }}»</span>@endif</small></span><b class="n">{{ $s($g['monto']) }}</b></div>
        @empty
            <p class="tq-g-vacio">Sin gastos este año.</p>
        @endforelse
    </section>
    <section>
        <span class="tq-g-et">Traspasos · {{ count($traspasos) }}</span>
        @forelse ($traspasos as $t)
            <div class="tq-pl-fila"><span>{{ $t['sentido'] === 'sale' ? 'Salió hacia' : 'Entró desde' }} {{ $t['otra'] }}<small>{{ $t['fecha'] }} · {{ $nombres[$t['mes'] - 1] }} · «{{ $t['motivo'] }}»</small></span><b class="tq-g-num n" data-tono="{{ $t['sentido'] === 'sale' ? 'coral' : 'verde' }}">{{ $t['sentido'] === 'sale' ? '−' : '+' }} {{ $s($t['monto']) }}</b></div>
        @empty
            <p class="tq-g-vacio">Sin traspasos.</p>
        @endforelse
    </section>
</div>
