{{--
    Observación 16.4 (MV-146): la nube «De dónde sale», una sola para toda la app. Recibe `$d` (Desglose::arreglo()).
    1. La cuenta en una línea. 2. Cada término con su monto, de dónde viene y su enlace (otra pestaña, MV-148);
    «proyectado» si es estimado. 3. El desglose, los más grandes primero, 8 a la vista y «+ N más». 4. El alcance y la hora.
--}}
@php($mostrar = 8)
<div class="tq-nb" x-data="{ todas: false }">
    <style>
        .tq-nb { --nb-borde: var(--tq-borde, #E8E3D9); --nb-suave: var(--tq-texto-suave, #716B62); --nb-sup2: color-mix(in oklab, var(--nb-borde) 30%, transparent); --nb-azul: var(--primary-600, #2F4FC9); --nb-coral: #C2532F; --nb-ambar: #B45309; --nb-verde: #2F7D4F;
            display: flex; flex-direction: column; gap: 16px; font-size: 14px; }
        .dark .tq-nb { --nb-borde: var(--tq-borde, #46413A); --nb-suave: var(--tq-texto-suave, #ABA59B); --nb-azul: var(--primary-400, #9DB5FF); --nb-coral: #F87171; --nb-ambar: #FDBA74; --nb-verde: #8FD3A5; }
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
        .tq-nb-alcance { font-size: 12px; color: var(--nb-suave); border-top: 1px dashed var(--nb-borde); padding-top: 10px; }
    </style>
    <div class="tq-nb-cab"><h3><span>{{ $d['titulo'] }}</span>@if ($d['valor'] !== '')<b>{{ $d['valor'] }}</b>@endif</h3></div>
    @if ($d['cuenta'] !== '')
        <div class="tq-nb-cuenta" aria-label="La cuenta">{{ $d['cuenta'] }}</div>
    @endif
    @if ($d['terminos'] !== [])
        <section>
            <div class="tq-nb-et">Cada término</div>
            @foreach ($d['terminos'] as $t)
                <div class="tq-nb-term"><span class="signo">{{ $t['signo'] }}</span><span>{{ $t['nombre'] }}@if ($t['proyectado'])<span class="tq-nb-proy">proyectado</span>@endif</span><span class="monto">{{ $t['monto'] }}</span>
                    <small>{{ $t['origen'] }}@if ($t['url']) · <a href="{{ $t['url'] }}" target="_blank" data-aparte>Ver</a>@endif</small></div>
            @endforeach
        </section>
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
    <p class="tq-nb-alcance">{{ implode(' · ', $d['alcance']) }}{{ $d['alcance'] === [] ? '' : ' · ' }}calculado a las {{ $d['hora'] }}</p>
</div>
