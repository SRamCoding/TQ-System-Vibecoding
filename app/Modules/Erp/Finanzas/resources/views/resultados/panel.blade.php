{{--
    MV-140: «Del margen presupuestado al real». Tres cifras (presupuestado, real o al terminar, diferencia), «Dónde se fue
    el margen» causa por causa con su barra (lo que se llevó en ámbar, o en coral si el proyecto pierde: observación 18.4; lo que sumó en verde), la cuenta completa al pie
    y los botones «Abrir el proyecto» y «Anotar lo aprendido» (con el proyecto y la causa más grande ya puestos).
--}}
@php
    $s = fn ($v) => ((float) $v < 0 ? '− ' : '').'S/ '.number_format(abs((float) $v), 2);
    $pc = fn (?string $v) => $v === null ? '—' : ((float) $v < 0 ? '−' : '').number_format(abs((float) $v), 1).' %';
    $max = max(1, ...array_map(fn ($f) => abs((float) $f['monto']), $c['filas'] ?: [['monto' => 1]]));
    $terminado = $p['margen']['estado'] === 'terminado';
    $malo = $p['margen']['tono'] === 'coral' ? 'coral' : 'ambar';
    $mayor = collect($c['filas'])->filter(fn ($f) => (float) $f['monto'] > 0)->first();
    $causaLeccion = match ($mayor['tipo'] ?? null) { 'penalidad' => 'plazo', 'partida' => 'metrado', default => 'otro' };
@endphp
<div class="tq-g" style="gap: 16px">
    @include('nucleo::filament.gerencia.estilos')
    <style>
        .tq-rp-tres { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .tq-rp-tres > div { border: 1px solid var(--g-borde); border-radius: 12px; padding: 10px 12px; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .tq-rp-tres span { font-size: 12px; color: var(--g-suave); }
        .tq-rp-tres b { font-size: 17px; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-rp-tres small { font-size: 12px; color: var(--g-suave); font-variant-numeric: tabular-nums; }
        .tq-rp-causa { display: grid; grid-template-columns: minmax(0, 1fr) 120px; gap: 4px 12px; padding: 8px 0; border-top: 1px solid var(--g-borde); }
        .tq-rp-causa:first-of-type { border-top: 0; }
        .tq-rp-causa .tq-g-barra { grid-column: 1 / -1; height: 6px; }
        .tq-rp-causa .tq-g-num { text-align: right; }
        .tq-rp-pie { font-size: 12.5px; color: var(--g-suave); font-variant-numeric: tabular-nums; border-top: 1px dashed var(--g-borde); padding-top: 10px; }
        .tq-rp-botones { display: flex; gap: 10px; flex-wrap: wrap; }
        .tq-rp-botones a { display: inline-flex; align-items: center; gap: 6px; border-radius: 10px; padding: 8px 14px; font-weight: 600; font-size: 13.5px; text-decoration: none; border: 1px solid var(--g-borde); color: inherit; }
        .tq-rp-botones a.prim { background: var(--g-texto); color: var(--g-sup); border-color: var(--g-texto); }
    </style>
    <div class="tq-rp-tres">
        <div><span>Presupuestado</span><b>{{ $pc($c['presupuestado_pct']) }}</b><small>{{ $s($c['presupuestado']) }}</small></div>
        <div><span>{{ $terminado ? 'Real final' : 'Al terminar (proyectado)' }}</span><b class="tq-g-num" data-tono="{{ $p['margen']['tono'] }}">{{ $pc($c['final_pct']) }}</b><small>{{ $s($c['final']) }}@unless ($terminado) · hoy {{ $pc($p['margen']['hoy']) }}@endunless</small></div>
        <div><span>Diferencia</span><b class="tq-g-num" data-tono="{{ (float) $c['diferencia'] < 0 ? $malo : 'verde' }}">{{ $s($c['diferencia']) }}</b><small>{{ (float) $c['diferencia'] < 0 ? 'se fue del margen' : 'sumó al margen' }}</small></div>
    </div>
    <section style="display: flex; flex-direction: column">
        <span class="tq-g-et" style="margin-bottom: 4px">Dónde se fue el margen</span>
        @forelse ($c['filas'] as $f)
            @php($sale = (float) $f['monto'] > 0)
            <div class="tq-rp-causa">
                <span>{{ $f['nombre'] }}@if ($f['tipo'] === 'penalidad' && ! $terminado) <span class="tq-g-etiqueta">proyectado</span>@endif</span>
                <b class="tq-g-num n" data-tono="{{ $sale ? $malo : 'verde' }}">{{ $sale ? '− ' : '+ ' }}{{ $s(abs((float) $f['monto'])) }}</b>
                <span class="tq-g-barra" data-tono="{{ $sale ? $malo : 'verde' }}"><span style="width: {{ max(2, abs((float) $f['monto']) / $max * 100) }}%"></span></span>
            </div>
        @empty
            <p class="tq-g-vacio">El margen va como se presupuestó.</p>
        @endforelse
    </section>
    <p class="tq-rp-pie">Margen presupuestado {{ $s($c['presupuestado']) }} (venta {{ $s($c['venta_pres']) }} − costo presupuestado {{ $s($c['costo_pres']) }})
        @foreach ($c['filas'] as $f) {{ (float) $f['monto'] > 0 ? '−' : '+' }} {{ number_format(abs((float) $f['monto']), 2) }}@endforeach = {{ $terminado ? 'real' : 'al terminar' }} {{ $s($c['final']) }}</p>
    <div class="tq-rp-botones">
        <a class="prim" href="/proyectos/{{ $p['id'] }}" target="_blank">Abrir el proyecto ↗</a>
        <a href="/lo-aprendido?anotar={{ $p['id'] }}&causa={{ $causaLeccion }}&sobre={{ urlencode((string) ($mayor['nombre'] ?? '')) }}" target="_blank">Anotar lo aprendido ↗</a>
    </div>
</div>
