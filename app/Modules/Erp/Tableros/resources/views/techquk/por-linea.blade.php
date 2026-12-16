{{--
    Observación 23.1 (MV-200, D4): «Por línea de producto», en «Así va Techquk» antes de «Margen por proyecto». A la
    izquierda, el margen por línea de producto (de los renglones de las cotizaciones aceptadas del año); a la derecha, la
    mezcla de lo vendido: por línea de la oportunidad, de cada S/ 100 cuánto fue de cada línea de producto. Cada cifra abre
    su «De dónde sale». Recibe `$d` (PorLineaDeProducto::datos()) y `$anio`.
--}}
@php
    $corto = fn ($v) => ((float) $v < 0 ? '− ' : '').'S/ '.(abs((float) $v) >= 1e6 ? number_format(abs((float) $v) / 1e6, 2).' M' : (abs((float) $v) >= 1000 ? number_format(abs((float) $v) / 1000, 0).' k' : number_format(abs((float) $v), 0)));
    $max = max(1.0, ...array_map(fn ($m) => (float) $m['venta'], $d['margen'] ?: [['venta' => 1]]));
    $lineas = app(\App\Modules\Nucleo\Services\LineasSolucionService::class);
    // Los tonos de la franja: la línea propia, el acento lleno; las demás, cada vez más claras.
    $tonos = [100, 62, 40, 26, 16, 10];
    $nube = fn (string $clave) => "mountAction('deDondeSale', { clave: '{$clave}' })";
@endphp
<section class="tq-g-bloque" id="por-linea-de-producto" aria-label="Por línea de producto">
    <style>
        .tq-plp { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 28px; }
        @media (max-width: 1000px) { .tq-plp { grid-template-columns: minmax(0, 1fr); } }
        .tq-plp h3 { margin: 0 0 4px; font-size: 13px; font-weight: 600; }
        .tq-plp h3 + p { margin: 0 0 10px; font-size: 12px; color: var(--g-suave); }
        .tq-plp-fila { display: grid; grid-template-columns: minmax(0, 1fr) 84px 76px; align-items: center; gap: 12px; padding: 8px 4px; border-top: 1px solid var(--g-borde); }
        .tq-plp-fila:first-of-type { border-top: 0; }
        .tq-plp-nom { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
        .tq-plp-nom b { font-weight: 600; display: flex; align-items: center; gap: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tq-plp-nom b .tq-linea-icono { color: var(--g-acento); flex: none; }
        .tq-plp-num { text-align: end; font-variant-numeric: tabular-nums; font-size: 13px; color: var(--g-suave); }
        .tq-plp button.cifra { all: unset; cursor: pointer; text-align: end; font-weight: 600; font-variant-numeric: tabular-nums; border-radius: 6px; padding: 2px 4px; white-space: nowrap; }
        .tq-plp button.cifra:hover { background: var(--g-sup2); text-decoration: underline dotted; text-underline-offset: 3px; }
        .tq-plp button.cifra:focus-visible { outline: 2px solid var(--g-acento); }
        .tq-plp button.cifra[data-tono="coral"] { color: var(--g-coral); }
        .tq-plp-mez { padding: 10px 4px 12px; border-top: 1px solid var(--g-borde); display: flex; flex-direction: column; gap: 8px; }
        .tq-plp-mez:first-of-type { border-top: 0; }
        .tq-plp-mez .cab { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; }
        .tq-plp-mez .cab b { font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .tq-plp-mez .cab b .tq-linea-icono { color: var(--g-acento); }
        .tq-plp-mez .cab span { color: var(--g-suave); font-size: 12.5px; font-variant-numeric: tabular-nums; }
        .tq-plp-barra { display: flex; height: 12px; border-radius: 999px; overflow: hidden; background: var(--g-gris); gap: 2px; }
        .tq-plp-barra button { all: unset; cursor: pointer; height: 100%; min-width: 3px; }
        .tq-plp-barra button:hover { filter: brightness(1.08); }
        .tq-plp-barra button:focus-visible { outline: 2px solid var(--g-texto); outline-offset: -2px; }
        .tq-plp-frase { margin: 0; font-size: 13px; color: var(--g-texto); line-height: 1.6; }
        .tq-plp-frase button { all: unset; cursor: pointer; font-weight: 600; border-radius: 4px; }
        .tq-plp-frase button:hover { background: var(--g-sup2); text-decoration: underline dotted; text-underline-offset: 3px; }
        .tq-plp-frase i { display: inline-block; width: 9px; height: 9px; border-radius: 3px; margin-right: 4px; vertical-align: 0; }
        .tq-plp-vacio { color: var(--g-suave); font-size: 13px; margin: 0; }
    </style>
    <div class="tq-g-bloque-cab"><h2>Por línea de producto</h2><span class="n">{{ $anio }} · renglones de {{ $d['cotizaciones'] === 1 ? '1 cotización aceptada' : $d['cotizaciones'].' cotizaciones aceptadas' }} · {{ $corto($d['total']) }} sin IGV</span></div>

    @if ($d['margen'] === [])
        <p class="tq-plp-vacio">Sin cotizaciones aceptadas en {{ $anio }}.</p>
    @else
        <div class="tq-plp">
            <div>
                <h3>Margen por línea de producto</h3>
                <p>De lo vendido de cada línea, se haya vendido en la oportunidad que sea.</p>
                @foreach ($d['margen'] as $m)
                    <div class="tq-plp-fila">
                        <span class="tq-plp-nom">
                            <b>{{ $lineas->icono($m['linea_id'], 16) }} {{ $m['linea'] }}</b>
                            <span class="tq-g-fina" aria-hidden="true"><span style="width: {{ max(1, round((float) $m['venta'] / $max * 100)) }}%"></span></span>
                        </span>
                        <span class="tq-plp-num" title="Venta sin IGV">{{ $corto($m['venta']) }}</span>
                        <button type="button" class="cifra" data-tono="{{ (float) $m['margen'] < 0 ? 'coral' : '' }}" wire:click="{{ $nube('plp-m-'.$m['linea_id']) }}"
                            title="Margen {{ $corto($m['margen']) }} · de dónde sale">{{ number_format((float) $m['pct'], 1) }} %</button>
                    </div>
                @endforeach
            </div>
            <div>
                <h3>La mezcla de lo vendido</h3>
                <p>Por línea de la oportunidad: de cada S/ 100 vendidos, cuánto fue de cada línea de producto.</p>
                @foreach ($d['mezcla'] as $x)
                    @php($otras = array_values(array_filter($x['partes'], fn ($p) => ! $p['propia'])))
                    <div class="tq-plp-mez">
                        <div class="cab"><b>{{ $lineas->icono($x['linea_id'], 16) }} {{ $x['linea'] }}</b><span>{{ $corto($x['venta']) }}</span></div>
                        <div class="tq-plp-barra" role="group" aria-label="Mezcla de {{ $x['linea'] }}">
                            @foreach ($x['partes'] as $i => $p)
                                <button type="button" style="width: {{ max(0.5, (float) $p['venta'] / max(1, (float) $x['venta']) * 100) }}%; background: color-mix(in oklab, var(--g-acento) {{ $tonos[min($i, 5)] }}%, var(--g-gris))"
                                    title="{{ $p['linea'] }}: S/ {{ $p['por100'] }} de cada S/ 100" wire:click="{{ $nube('plp-x-'.$x['linea_id'].'-'.$p['linea_id']) }}"></button>
                            @endforeach
                        </div>
                        <p class="tq-plp-frase">
                            @if ($otras === [])
                                Todo lo vendido en {{ $x['linea'] }} fue de su misma línea.
                            @else
                                De cada S/ 100 vendidos en {{ $x['linea'] }},
                                @foreach ($otras as $j => $p)
                                    @php($i = array_search($p, $x['partes'], true))
                                    <button type="button" wire:click="{{ $nube('plp-x-'.$x['linea_id'].'-'.$p['linea_id']) }}"><i style="background: color-mix(in oklab, var(--g-acento) {{ $tonos[min($i, 5)] }}%, var(--g-gris))"></i>S/ {{ $p['por100'] }} {{ $j === 0 ? 'fueron' : '' }} de {{ $p['linea'] }}</button>{{ $j === count($otras) - 1 ? '.' : ($j === count($otras) - 2 ? ' y' : ',') }}
                                @endforeach
                            @endif
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
