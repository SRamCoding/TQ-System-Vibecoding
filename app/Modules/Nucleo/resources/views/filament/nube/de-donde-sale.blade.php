{{--
    Observación 16.4 (MV-146): la nube «De dónde sale», una sola para toda la app. Recibe `$d` (Desglose::arreglo()).
    1. La cuenta en una línea. 2. Cada término con su monto, de dónde viene y su enlace (otra pestaña, MV-148);
    «proyectado» si es estimado. 3. El desglose, los más grandes primero, 8 a la vista y «+ N más». 4. El alcance y la hora.
    MV-153: la cuenta hacia abajo, como una boleta (una o dos, cada una con su título), sin nada que valga cero, y la
    frase del porqué. Sin boletas, los términos se muestran igual, hacia abajo, y la cuenta corta debajo.
--}}
@php
    $mostrar = 8;
    $esCero = function (string $monto): bool {
        $x = preg_replace('/[^0-9.]/', '', str_replace(',', '', $monto));

        return $x !== '' && is_numeric($x) && (float) $x == 0.0;
    };
    $terminos = array_values(array_filter($d['terminos'] ?? [], fn (array $t): bool => ! $esCero((string) $t['monto'])));
    if ($terminos !== [] && $terminos[0]['signo'] === '+') { $terminos[0]['signo'] = ''; }
@endphp
<div class="tq-nb" x-data="{ todas: false }">
    <style>
        .tq-nb { --nb-borde: var(--tq-borde, #E8E3D9); --nb-suave: var(--tq-texto-suave, #716B62); --nb-sup2: color-mix(in oklab, var(--nb-borde) 30%, transparent); --nb-azul: var(--primary-600, #2F4FC9); --nb-coral: #C2532F; --nb-ambar: var(--tq-ambar); --nb-verde: #2F7D4F;
            display: flex; flex-direction: column; gap: 16px; font-size: 14px; }
        .dark .tq-nb { --nb-borde: var(--tq-borde, #46413A); --nb-suave: var(--tq-texto-suave, #ABA59B); --nb-azul: var(--primary-400, #9DB5FF); --nb-coral: #F87171; --nb-ambar: var(--tq-ambar); --nb-verde: #8FD3A5; }
        .tq-nb-cab span { font-size: 11px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--nb-suave); }
        .tq-nb-cab h3 { margin: 2px 0 0; font-size: 20px; font-weight: 700; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .tq-nb-cab h3 b { font-variant-numeric: tabular-nums; }
        .tq-nb-cuenta { background: var(--nb-sup2); border: 1px solid var(--nb-borde); border-radius: 12px; padding: 12px 14px; font-size: 15.5px; font-weight: 600; font-variant-numeric: tabular-nums; line-height: 1.5; overflow-x: auto; }
        .tq-nb-et { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--nb-suave); margin-bottom: 4px; }
        .tq-nb-term { display: grid; grid-template-columns: 18px minmax(0, 1fr) auto; gap: 2px 10px; padding: 8px 0; border-top: 1px solid var(--nb-borde); align-items: baseline; }
        .tq-nb-term:first-of-type { border-top: 0; }
        .tq-nb-term .signo { color: var(--nb-suave); font-weight: 700; text-align: center; }
        .tq-nb-term .monto { font-weight: 700; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
        .tq-nb-term small { grid-column: 2 / -1; color: var(--nb-suave); font-size: 12.5px; }
        .tq-nb a { color: var(--nb-azul); font-weight: 600; text-decoration: none; white-space: nowrap; }
        .tq-nb-proy { font-size: 10.5px; font-weight: 700; padding: 1px 7px; border-radius: 999px; background: color-mix(in oklab, var(--nb-ambar) 16%, transparent); color: var(--nb-ambar); margin-left: 6px; }
        .tq-nb-caja { overflow-x: auto; border: 1px solid var(--nb-borde); border-radius: 12px; }
        .tq-nb table { width: 100%; border-collapse: collapse; font-size: 12.8px; }
        .tq-nb th { text-align: left; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: var(--nb-suave); font-weight: 700; padding: 7px 9px; border-bottom: 1px solid var(--nb-borde); }
        .tq-nb td { padding: 8px 9px; border-bottom: 1px solid var(--nb-borde); vertical-align: top; }
        .tq-nb th:not(:first-child), .tq-nb td:not(:first-child) { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-nb tr[data-tono="coral"] td:first-child { box-shadow: inset 3px 0 0 var(--nb-coral); }
        .tq-nb tr[data-tono="ambar"] td:first-child { box-shadow: inset 3px 0 0 var(--nb-ambar); }
        .tq-nb tfoot td { font-weight: 700; border-bottom: 0; }
        .tq-nb-mas { border: 0; background: none; color: var(--nb-azul); font-weight: 600; cursor: pointer; padding: 8px 9px; font-size: 13px; }
        .tq-nb-boleta { border: 1px solid var(--nb-borde); border-radius: 12px; padding: 12px 14px 10px; }
        .tq-nb-boleta + .tq-nb-boleta { margin-top: 12px; }
        .tq-nb-boleta h4 { margin: 0 0 6px; font-size: 13px; font-weight: 700; }
        .tq-nb-boleta h4 span { font-weight: 500; color: var(--nb-suave); }
        .tq-nb-boleta .tq-nb-term { padding: 6px 0; }
        .tq-nb-raya { border-top: 1.5px solid currentColor; opacity: .55; margin: 4px 0 6px; }
        .tq-nb-total { display: grid; grid-template-columns: 18px minmax(0, 1fr) auto; gap: 10px; font-weight: 800; font-size: 15.5px; align-items: baseline; }
        .tq-nb-total .monto { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-nb-total[data-tono="coral"] .monto { color: var(--nb-coral); } .tq-nb-total[data-tono="verde"] .monto { color: var(--nb-verde); }
        .tq-nb-pct { margin: 4px 0 0 28px; font-size: 12.5px; color: var(--nb-suave); font-variant-numeric: tabular-nums; }
        .tq-nb-nota { margin: 6px 0 0 28px; font-size: 12px; color: var(--nb-suave); font-style: italic; }
        .tq-nb-corta { font-size: 13px; color: var(--nb-suave); font-variant-numeric: tabular-nums; padding: 6px 0 0 28px; }
        .tq-nb-porque { background: color-mix(in oklab, var(--nb-azul) 8%, transparent); border-left: 3px solid var(--nb-azul); border-radius: 8px; padding: 10px 12px; font-size: 14px; line-height: 1.45; }
        .tq-nb-porque p { margin: 0; } .tq-nb-porque p + p { margin-top: 4px; }
        .tq-nb-enlista { align-self: flex-start; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none;
            color: var(--primary-600); background: color-mix(in oklab, var(--primary-600) 10%, transparent); }
        .dark .tq-nb-enlista { color: var(--primary-400); background: color-mix(in oklab, var(--primary-400) 14%, transparent); }
        .tq-nb-alcance { font-size: 12px; color: var(--nb-suave); border-top: 1px dashed var(--nb-borde); padding-top: 10px; }
    </style>
    <div class="tq-nb-cab"><h3><span>{{ $d['titulo'] }}</span>@if ($d['valor'] !== '')<b>{{ $d['valor'] }}</b>@endif</h3></div>
    @foreach ($d['boletas'] ?? [] as $b)
        @php($k = mb_strpos($b['resultado'], 'S/ '))
        @php([$palabra, $cifra] = $k === false ? [$b['resultado'], ''] : [trim(mb_substr($b['resultado'], 0, $k)), mb_substr($b['resultado'], $k)])
        <section class="tq-nb-boleta">
            @php([$t1, $t2] = array_pad(explode(' · ', $b['titulo'], 2), 2, null))
            <h4>{{ $t1 }}@if ($t2)<span> · {{ $t2 }}</span>@endif</h4>
            @foreach ($b['lineas'] as $t)
                <div class="tq-nb-term"><span class="signo">{{ $t['signo'] }}</span><span>{{ $t['nombre'] }}@if ($t['proyectado'])<span class="tq-nb-proy">proyectado</span>@endif</span><span class="monto">{{ $t['monto'] }}</span>
                    @if ($t['origen'] !== '' || $t['url'])<small>{{ $t['origen'] }}@if ($t['url']) · <a href="{{ $t['url'] }}" target="_blank" data-aparte>Ver</a>@endif</small>@endif</div>
            @endforeach
            <div class="tq-nb-raya"></div>
            <div class="tq-nb-total" data-tono="{{ $b['tono'] ?? '' }}"><span>=</span><span>{{ $cifra === '' ? '' : $palabra }}</span><span class="monto">{{ $cifra === '' ? $palabra : $cifra }}</span></div>
            @if ($b['porcentaje'])<p class="tq-nb-pct">{{ $b['porcentaje'] }}</p>@endif
            @foreach ($b['notas'] as $nota)<p class="tq-nb-nota">{{ $nota }}</p>@endforeach
        </section>
    @endforeach
    @if (($d['boletas'] ?? []) === [] && $terminos !== [])
        <section class="tq-nb-boleta">
            <h4>La cuenta</h4>
            @foreach ($terminos as $t)
                <div class="tq-nb-term"><span class="signo">{{ $t['signo'] }}</span><span>{{ $t['nombre'] }}@if ($t['proyectado'])<span class="tq-nb-proy">proyectado</span>@endif</span><span class="monto">{{ $t['monto'] }}</span>
                    <small>{{ $t['origen'] }}@if ($t['url']) · <a href="{{ $t['url'] }}" target="_blank" data-aparte>Ver</a>@endif</small></div>
            @endforeach
            @if ($d['cuenta'] !== '')<div class="tq-nb-raya"></div><p class="tq-nb-corta" aria-label="La cuenta">{{ $d['cuenta'] }}</p>@endif
        </section>
    @elseif (($d['boletas'] ?? []) === [] && $d['cuenta'] !== '')
        <div class="tq-nb-cuenta" aria-label="La cuenta">{{ $d['cuenta'] }}</div>
    @endif
    @if (($d['porque'] ?? []) !== [])
        <div class="tq-nb-porque">@foreach ($d['porque'] as $f)<p>{{ $f }}</p>@endforeach</div>
    @endif
    @if ($d['filas'] !== [])
        <section>
            <div class="tq-nb-et">Lo que lo forma · {{ count($d['filas']) }}</div>
            <div class="tq-nb-caja">
                <table>
                    <thead><tr>@foreach ($d['cab'] as $h)<th>{{ $h }}</th>@endforeach<th></th></tr></thead>
                    <tbody>
                        @foreach ($d['filas'] as $i => $f)
                            <tr data-tono="{{ $f['tono'] ?? '' }}" @if ($i >= $mostrar) x-show="todas" x-cloak @endif>
                                @foreach ($f['celdas'] as $j => $celda)<td>{{ $celda }}@if ($j === 0 && ! empty($f['proyectado']))<span class="tq-nb-proy">proyectado</span>@endif</td>@endforeach
                                <td>@if (! empty($f['url']))<a href="{{ $f['url'] }}" target="_blank" data-aparte>{{ $f['accion'] ?? 'Abrir' }}</a>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if (! empty($d['pie']))<tfoot><tr>@foreach ($d['pie'] as $x)<td>{{ $x }}</td>@endforeach<td></td></tr></tfoot>@endif
                </table>
                @if (count($d['filas']) > $mostrar)
                    <button type="button" class="tq-nb-mas" x-on:click="todas = ! todas" x-text="todas ? 'Ver menos' : '+ {{ count($d['filas']) - $mostrar }} más'">+ {{ count($d['filas']) - $mostrar }} más</button>
                @endif
            </div>
        </section>
    @endif
    @if (! empty($d['enLista']))
        {{-- MV-173: «Ver en la lista»: la lista de la pantalla con el filtro equivalente; al ir, el panel se cierra. --}}
        <a href="{{ $d['enLista']['url'] }}" wire:navigate class="tq-nb-enlista">{{ $d['enLista']['texto'] }} →</a>
    @endif
    <p class="tq-nb-alcance">{{ implode(' · ', $d['alcance']) }}{{ $d['alcance'] === [] ? '' : ' · ' }}calculado a las {{ $d['hora'] }}</p>
</div>
