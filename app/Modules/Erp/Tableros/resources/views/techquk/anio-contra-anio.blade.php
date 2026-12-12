{{--
    Observación 21.3 (MV-180): «Año contra año», en «Así va Techquk» antes de «Margen por proyecto». Arriba, un gráfico
    simple con el estilo de los tableros (19.4): por año, dos barras (vendido y cobrado) en tonos de la franja y, en su
    propia banda encima (sin segundo eje), el margen al cierre como línea con su valor. Debajo, los años uno al lado del
    otro: vendido, facturado, cobrado, margen al cierre y el cumplimiento de las metas; el año en curso, «a la fecha».
    Cada número abre su «De dónde sale» (19.3). Más de cinco años: los últimos cinco y «Ver todos».
    Recibe `$filas` (AnioContraAnio::filas()) y `$todos` (bool).
--}}
@php
    $corto = fn ($v) => $v === null ? '—' : (((float) $v < 0 ? '− ' : '').'S/ '.(abs((float) $v) >= 1e6 ? number_format(abs((float) $v) / 1e6, 2).' M' : (abs((float) $v) >= 1000 ? number_format(abs((float) $v) / 1000, 0).' k' : number_format(abs((float) $v), 0))));
    $pc = fn ($v) => $v === null ? '—' : ((float) $v < 0 ? '−' : '').number_format(abs((float) $v), 1).' %';
    $hay = count($filas);
    $vistas = $todos || $hay <= 5 ? $filas : array_slice($filas, -5);
    $n = count($vistas);
    // El gráfico: 1100 × 236; banda del margen arriba (0–58), barras abajo (78–206), años al pie.
    $W = 1100; $izq = 8; $der = 8; $ancho = ($W - $izq - $der) / max(1, $n);
    $max = max(1.0, ...array_map(fn ($f) => max((float) $f['vendido'], (float) $f['cobrado']), $vistas ?: [['vendido' => 1, 'cobrado' => 1]]));
    $yBase = 206; $alto = 120;
    $margenes = array_map(fn ($f) => $f['margen'] === null ? null : (float) $f['margen'], $vistas);
    $mMax = max(1.0, ...array_map(fn ($m) => abs((float) $m), array_filter($margenes, fn ($m) => $m !== null) ?: [1]));
    $yM = fn (float $m): float => 30 - $m / $mMax * 18;
    $cx = fn (int $i): float => $izq + $ancho * ($i + 0.5);
    $tonoPct = fn ($pct, $negativo = false) => $pct === null ? '' : ($negativo || (float) $pct < 0 ? 'coral' : ((float) $pct >= 100 ? 'verde' : 'ambar'));
    $celda = fn (int $anio, string $clave) => "mountAction('deDondeSale', { clave: 'aca-{$anio}-{$clave}' })";
@endphp
<section class="tq-g-bloque" id="anio-contra-anio" aria-label="Año contra año">
    @include('nucleo::filament.tablero.estilos')
    <style>
        .tq-aca-graf { width: 100%; height: auto; display: block; overflow: visible; }
        .tq-aca-graf .vend { fill: var(--g-acento); }
        .tq-aca-graf .cobr { fill: color-mix(in oklab, var(--g-acento) 38%, var(--g-sup)); }
        .tq-aca-graf .linea { stroke: var(--g-acento); stroke-width: 2; fill: none; }
        .tq-aca-graf .punto { fill: var(--g-sup); stroke: var(--g-acento); stroke-width: 2; }
        .tq-aca-graf .cero { stroke: var(--g-borde); stroke-width: 1; stroke-dasharray: 3 3; }
        .tq-aca-graf .base { stroke: var(--g-borde); stroke-width: 1; }
        .tq-aca-graf text { font-size: 12px; fill: var(--g-suave); font-variant-numeric: tabular-nums; }
        .tq-aca-graf text.m { fill: var(--g-texto); font-weight: 600; }
        .tq-aca-graf text.m[data-tono="coral"] { fill: var(--g-coral); }
        .tq-aca-graf text.anio { fill: var(--g-texto); font-weight: 600; }
        .tq-aca-graf g.col:hover rect { opacity: .85; }
        .tq-aca-ley { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: var(--g-suave); }
        .tq-aca-ley i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
        .tq-aca-ley i.l { height: 2px; border-radius: 1px; vertical-align: 3px; width: 14px; }
        .tq-aca-tabla { overflow-x: auto; }
        .tq-aca-tabla table { width: 100%; }
        .tq-aca-tabla th[scope="row"] { color: var(--g-suave); font-weight: 500; font-size: 12.5px; padding: 9px 12px 0 4px; vertical-align: top; width: 160px; white-space: nowrap; border-bottom: 0; text-align: start; }
        .tq-aca-tabla thead th { text-align: end; }
        .tq-aca-tabla thead th small { display: block; font-weight: 400; font-size: 11px; color: var(--g-acento); }
        .tq-aca-tabla td { text-align: end; padding-bottom: 6px; vertical-align: top; }
        .tq-aca-tabla td button { all: unset; cursor: pointer; font-weight: 600; font-variant-numeric: tabular-nums; border-radius: 6px; padding: 2px 4px; white-space: nowrap; }
        .tq-aca-tabla td button:hover { background: var(--g-sup2); text-decoration: underline dotted; text-underline-offset: 3px; }
        .tq-aca-tabla td button:focus-visible { outline: 2px solid var(--g-acento); }
        .tq-aca-tabla td button[data-tono="coral"] { color: var(--g-coral); }
        .tq-aca-tabla td button[data-tono="ambar"] { color: var(--g-ambar); }
        .tq-aca-tabla td button[data-tono="verde"] { color: var(--g-verde); }
        .tq-aca-tabla td.hoy, .tq-aca-tabla th.hoy { background: color-mix(in oklab, var(--g-acento) 6%, transparent); }
        .tq-aca-tabla tr.sep td, .tq-aca-tabla tr.sep th { padding-top: 12px; }
        .tq-aca-tabla td small { color: var(--g-suave); font-size: 11.5px; display: block; }
        .tq-aca-ver { border: 0; background: none; color: var(--g-azul); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    </style>
    <div class="tq-g-bloque-cab"><h2>Año contra año</h2>
        <span class="n">{{ $hay }} {{ $hay === 1 ? 'año' : 'años' }} con datos @if ($hay > 5) · <button type="button" class="tq-aca-ver" wire:click="$toggle('todosLosAnios')">{{ $todos ? 'Ver los últimos cinco' : 'Ver todos' }}</button>@endif</span></div>

    <div class="tq-aca-ley" aria-hidden="true"><span><i style="background: var(--g-acento)"></i>Vendido</span><span><i style="background: color-mix(in oklab, var(--g-acento) 38%, var(--g-sup))"></i>Cobrado</span><span><i class="l" style="background: var(--g-acento)"></i>Margen al cierre</span></div>
    <svg class="tq-aca-graf" viewBox="0 0 {{ $W }} 236" role="img" aria-label="Vendido y cobrado por año, con el margen al cierre">
        <line class="cero" x1="{{ $izq }}" x2="{{ $W - $der }}" y1="{{ $yM(0) }}" y2="{{ $yM(0) }}" />
        @php($puntos = collect($vistas)->map(fn ($f, $i) => $f['margen'] === null ? null : round($cx($i), 1).','.round($yM((float) $f['margen']), 1))->filter()->implode(' '))
        @if (substr_count($puntos, ',') > 1)<polyline class="linea" points="{{ $puntos }}" /> @endif
        <line class="base" x1="{{ $izq }}" x2="{{ $W - $der }}" y1="{{ $yBase }}" y2="{{ $yBase }}" />
        @foreach ($vistas as $i => $f)
            @php($b = min(34, $ancho * 0.22))
            @php($hv = (float) $f['vendido'] / $max * $alto)
            @php($hc = (float) $f['cobrado'] / $max * $alto)
            <g class="col">
                <title>{{ $f['anio'] }}{{ $f['a_la_fecha'] ? ' (a la fecha)' : '' }} · vendido {{ $corto($f['vendido']) }} · cobrado {{ $corto($f['cobrado']) }} · margen al cierre {{ $pc($f['margen']) }}</title>
                <rect class="vend" x="{{ $cx($i) - $b - 1 }}" y="{{ $yBase - max(1, $hv) }}" width="{{ $b }}" height="{{ max(1, $hv) }}" rx="4" />
                <rect class="cobr" x="{{ $cx($i) + 1 }}" y="{{ $yBase - max(1, $hc) }}" width="{{ $b }}" height="{{ max(1, $hc) }}" rx="4" />
                <text x="{{ $cx($i) - $b / 2 - 1 }}" y="{{ $yBase - max(1, $hv) - 5 }}" text-anchor="middle">{{ $corto($f['vendido']) }}</text>
                <text class="anio" x="{{ $cx($i) }}" y="{{ $yBase + 20 }}" text-anchor="middle">{{ $f['anio'] }}{{ $f['a_la_fecha'] ? ' · a la fecha' : '' }}</text>
                @if ($f['margen'] !== null)
                    <circle class="punto" cx="{{ $cx($i) }}" cy="{{ $yM((float) $f['margen']) }}" r="4.5" />
                    <text class="m" data-tono="{{ (float) $f['margen'] < 0 ? 'coral' : '' }}" x="{{ $cx($i) + 9 }}" y="{{ $yM((float) $f['margen']) - 7 }}">{{ $pc($f['margen']) }}</text>
                @endif
            </g>
        @endforeach
    </svg>

    <div class="tq-aca-tabla">
        <table class="tq-tb-tabla">
            <thead><tr><th scope="col"><span class="sr-solo">Cifra</span></th>
                @foreach ($vistas as $f)<th scope="col" class="{{ $f['a_la_fecha'] ? 'hoy' : '' }}">{{ $f['anio'] }}@if ($f['a_la_fecha'])<small>a la fecha</small>@endif</th>@endforeach
            </tr></thead>
            <tbody>
                @foreach (['vendido' => 'Vendido', 'facturado' => 'Facturado', 'cobrado' => 'Cobrado'] as $k => $t)
                    <tr><th scope="row">{{ $t }}</th>
                        @foreach ($vistas as $f)<td class="{{ $f['a_la_fecha'] ? 'hoy' : '' }}"><button type="button" wire:click="{{ $celda($f['anio'], $k) }}">{{ $corto($f[$k]) }}</button></td>@endforeach
                    </tr>
                @endforeach
                <tr><th scope="row">Margen al cierre</th>
                    @foreach ($vistas as $f)<td class="{{ $f['a_la_fecha'] ? 'hoy' : '' }}"><button type="button" data-tono="{{ $f['margen'] !== null && (float) $f['margen'] < 0 ? 'coral' : '' }}" wire:click="{{ $celda($f['anio'], 'margen') }}">{{ $pc($f['margen']) }}</button></td>@endforeach
                </tr>
                <tr class="sep"><th scope="row">Meta de ventas</th>
                    @foreach ($vistas as $f)<td class="{{ $f['a_la_fecha'] ? 'hoy' : '' }}">@if ($f['pct_ventas'] === null)<small>sin meta</small>@else<button type="button" data-tono="{{ $tonoPct($f['pct_ventas']) }}" wire:click="{{ $celda($f['anio'], 'meta_ventas') }}">{{ number_format((float) $f['pct_ventas'], 0) }} %</button><small>de {{ $corto($f['meta_ventas']) }}</small>@endif</td>@endforeach
                </tr>
                <tr><th scope="row">Meta de margen</th>
                    @foreach ($vistas as $f)<td class="{{ $f['a_la_fecha'] ? 'hoy' : '' }}">@if ($f['pct_margen'] === null)<small>sin meta</small>@else<button type="button" data-tono="{{ $tonoPct($f['pct_margen'], (float) $f['margen'] < 0) }}" wire:click="{{ $celda($f['anio'], 'meta_margen') }}">{{ ((float) $f['pct_margen'] < 0 ? '−' : '').number_format(abs((float) $f['pct_margen']), 0) }} %</button><small>de {{ $pc($f['meta_margen']) }}</small>@endif</td>@endforeach
                </tr>
                {{-- MV-188: los gastos generales de los proyectos contra lo que cuesta la empresa. --}}
                <tr class="sep"><th scope="row">Cobertura de la empresa</th>
                    @foreach ($vistas as $f)<td class="{{ $f['a_la_fecha'] ? 'hoy' : '' }}">@if ($f['cobertura'] === null)<small>sin gasto de la empresa</small>@else<button type="button" data-tono="{{ $f['cubre'] ? 'verde' : 'coral' }}" wire:click="{{ $celda($f['anio'], 'cobertura') }}">{{ number_format((float) $f['cobertura'], 0) }} %</button>@endif</td>@endforeach
                </tr>
            </tbody>
        </table>
    </div>
    <p class="tq-g-toca">Toca un número para ver de dónde sale. Cada año junta los proyectos que empezaron en él; el año en curso, también los que siguen en ejecución.</p>
</section>
