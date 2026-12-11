{{--
    Observación 9.5 (lienzos `oportunidades-mejoras/Perdidas.dc.html` y `Pronostico.dc.html`): la vista «Resultados»,
    con ¿por qué perdemos? y contra quién, el pronóstico de cierres y las metas por ejecutivo.
    Observación 19.4 (MV-171, maqueta validada por Sebastián): con el estilo de los tableros (`nucleo::filament.tablero.estilos`):
    tarjetas sin borde, el periodo como control segmentado, la dona de anillo delgado en tonos de la franja con el total
    al centro, la tabla sin rayas entre filas y «Precio frente al nuestro» en palabras, las metas con barra delgada y la
    meta como marca (escala hasta 120 %) y el resumen del equipo al pie, y el pronóstico con barras angostas: lo
    ponderado relleno y «si se ganara todo» en contorno. Todos los montos, `MontoCorto` («S/ 6.40 M», «S/ 685k»).
--}}
@php
    $corto = fn ($m) => \App\Modules\Crm\Oportunidades\Filament\MontoCorto::de((string) $m, 'S/');
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $maxPron = max(1, ...array_map(fn ($m) => (float) $m['total'], $pronostico));
    $metaEquipo = array_reduce($metas, fn (string $t, array $m): string => bcadd($t, (string) $m['meta'], 2), '0');
    $ganadoEquipo = array_reduce($metas, fn (string $t, array $m): string => bcadd($t, (string) $m['ganado'], 2), '0');
    $pctEquipo = (float) $metaEquipo > 0 ? round((float) $ganadoEquipo / (float) $metaEquipo * 100) : 0;
    $nMotivos = count($perdemos['motivos']);
    // Del más intenso al más suave según el peso (los motivos ya vienen de mayor a menor).
    $tonoMotivo = fn (int $i) => 'color-mix(in oklab, var(--tb-acento) '.max(28, 100 - $i * (72 / max(1, $nMotivos - 1))).'%, var(--tb-sup))';
@endphp
<div class="tq-tb tq-res">
    @include('nucleo::filament.tablero.estilos')
    <style>
        .tq-res-cab { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .tq-res-dona { position: relative; flex: none; width: 9.5rem; height: 9.5rem; }
        .tq-res-dona > .anillo { position: absolute; inset: 0; border-radius: 50%; -webkit-mask: radial-gradient(circle, transparent 66%, #000 67%); mask: radial-gradient(circle, transparent 66%, #000 67%); }
        .tq-res-dona > .centro { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .tq-res-dona > .centro b { font-size: 26px; font-weight: 600; line-height: 1; font-variant-numeric: tabular-nums; }
        .tq-res-ley { display: grid; grid-template-columns: 10px 1fr auto; gap: 10px; align-items: center; font-size: 13px; }
        .tq-res-ley > i { width: 10px; height: 10px; border-radius: 50%; }
        .tq-res-ley > b { font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-res-persona { display: flex; gap: 12px; align-items: center; }
        .tq-res-iniciales { flex: none; width: 34px; height: 34px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 600; font-size: 12px;
            background: color-mix(in oklab, var(--tb-acento) 14%, var(--tb-sup)); color: var(--tb-acento); }
        .tq-res-pista { position: relative; height: 6px; border-radius: 99px; background: color-mix(in oklab, var(--gray-400) 22%, transparent); }
        .tq-res-pista > span { position: absolute; inset: 0 auto 0 0; border-radius: 99px; }
        .tq-res-pista > span[data-tono="ambar"] { background: var(--tq-ambar-barra); }
        .tq-res-pista > span[data-tono="verde"] { background: #2F7D4F; }
        .dark .tq-res-pista > span[data-tono="verde"] { background: #8FD3A5; }
        .tq-res-pista > i { position: absolute; top: -3px; bottom: -3px; width: 2px; margin-left: -1px; background: currentColor; opacity: .55; border-radius: 1px; }
        .tq-res-equipo { margin-top: auto; padding-top: 14px; border-top: 1px solid var(--tb-linea); display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13px; }
        .tq-res-barras { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; align-items: end; height: 13rem; border-bottom: 1px solid var(--tb-linea); }
        .tq-res-mes { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 6px; }
        .tq-res-mes > b { font-size: 12px; font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-res-col { position: relative; width: 34px; border-radius: 8px 8px 0 0; border: 1.5px solid color-mix(in oklab, var(--tb-acento) 40%, transparent); border-bottom: 0; }
        .tq-res-col > span { position: absolute; inset: auto -1.5px 0 -1.5px; border-radius: 8px 8px 0 0; background: var(--tb-acento); }
        .tq-res-meses { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; text-align: center; font-size: 12px; }
        .tq-res-cuadro { display: inline-block; width: 11px; height: 11px; border-radius: 3px; vertical-align: -1px; margin-right: 5px; }
    </style>

    <div class="tq-res-cab">
        <div class="tq-tb-seg" role="group" aria-label="Periodo">
            @foreach ($periodos as $clave => $etiqueta)
                <button type="button" aria-pressed="{{ $this->periodo === $clave ? 'true' : 'false' }}" wire:click="$set('periodo', '{{ $clave }}')">{{ $etiqueta }}</button>
            @endforeach
        </div>
        <span class="tq-tb-sub">{{ $rango }}</span>
        <span style="flex: 1"></span>
        {{ $this->metasAction }}
    </div>

    <div class="tq-tb-dos">
        {{-- ¿Por qué perdemos? --}}
        <section class="tq-tb-tarjeta" style="display: flex; flex-direction: column; gap: 18px">
            <div><h3 class="tq-tb-titulo">¿Por qué perdemos?</h3><span class="tq-tb-sub">{{ $perdemos['total'] }} {{ $perdemos['total'] === 1 ? 'perdida' : 'perdidas' }} en el periodo</span></div>
            @if ($perdemos['motivos'] === [])
                <div class="tq-tb-sub">Ninguna perdida en este periodo.</div>
            @else
                @php
                    $acumulado = 0.0;
                    $porciones = [];
                    foreach ($perdemos['motivos'] as $i => $m) {
                        $fin = $acumulado + $m['cantidad'] * 360 / max(1, $perdemos['total']);
                        $porciones[] = $tonoMotivo($i).' '.round($acumulado, 2).'deg '.round($fin - ($nMotivos > 1 ? 1.2 : 0), 2).'deg, transparent '.round($fin - ($nMotivos > 1 ? 1.2 : 0), 2).'deg '.round($fin, 2).'deg';
                        $acumulado = $fin;
                    }
                @endphp
                <div style="display: flex; gap: 22px; align-items: center; flex-wrap: wrap">
                    <div class="tq-res-dona" role="img" aria-label="Motivos de pérdida: {{ collect($perdemos['motivos'])->map(fn ($m) => $m['nombre'].' '.$m['porcentaje'].' %')->implode(', ') }}">
                        <div class="anillo" style="background: conic-gradient({{ implode(', ', $porciones) }})"></div>
                        <div class="centro"><b>{{ $perdemos['total'] }}</b><span class="tq-tb-sub">{{ $corto($perdemos['monto']) }}</span></div>
                    </div>
                    <div style="flex: 1; min-width: 12rem; display: flex; flex-direction: column; gap: 9px">
                        @foreach ($perdemos['motivos'] as $i => $m)
                            <div class="tq-res-ley" title="{{ $m['cantidad'] }} · {{ $soles($m['monto']) }}">
                                <i style="background: {{ $tonoMotivo($i) }}"></i>
                                <span>{{ $m['nombre'] }} <span class="tq-tb-sub">· {{ $m['cantidad'] }} · {{ $corto($m['monto']) }}</span></span>
                                <b>{{ $m['porcentaje'] }} %</b>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <div>
                <h3 class="tq-tb-titulo" style="font-size: 14px; margin-bottom: 10px">Contra quién perdemos</h3>
                @if ($perdemos['contra'] === [])
                    <div class="tq-tb-sub">Sin ganadores registrados al marcar perdida.</div>
                @else
                    <table class="tq-tb-tabla">
                        <thead><tr><th>Competidor</th><th style="text-align: end">Veces</th><th style="text-align: end">Precio frente al nuestro</th></tr></thead>
                        <tbody>
                            @foreach ($perdemos['contra'] as $c)
                                @php($d = $c['masBarato'] === null ? null : (float) $c['masBarato'])
                                <tr><td>{{ $c['nombre'] }}</td><td style="text-align: end">{{ $c['veces'] }}</td>
                                    <td style="text-align: end; {{ $d !== null && $d < 0 ? 'color: var(--tq-ambar); font-weight: 600' : 'color: var(--tb-suave)' }}">{{ $d === null ? 'sin dato' : ($d < 0 ? number_format(abs($d), 1).' % más barato' : ($d > 0 ? number_format($d, 1).' % más caro' : 'el mismo precio')) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>

        {{-- Metas por ejecutivo --}}
        <section class="tq-tb-tarjeta" style="display: flex; flex-direction: column; gap: 18px">
            <div><h3 class="tq-tb-titulo">Metas {{ $this->periodo === 'anio' ? 'del año' : ($this->periodo === 'mes' ? 'del mes' : 'del trimestre') }}</h3><span class="tq-tb-sub">Ganado contra meta · la marca es la meta</span></div>
            @forelse ($metas as $m)
                @php($ancho = min(100, (float) $m['porcentaje'] / 120 * 100))
                <div class="tq-res-persona">
                    <span class="tq-res-iniciales">{{ $m['iniciales'] }}</span>
                    <div style="flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px">
                        <div style="display: flex; justify-content: space-between; font-size: 13px; gap: 8px"><span style="font-weight: 600">{{ $m['nombre'] }}</span><span class="tq-tb-sub" style="font-variant-numeric: tabular-nums">{{ $corto($m['ganado']) }} de {{ $corto($m['meta']) }}</span></div>
                        <span class="tq-res-pista" role="img" aria-label="{{ $m['porcentaje'] }} % de la meta"><span data-tono="{{ $m['tono'] }}" style="width: {{ max(1.5, $ancho) }}%"></span><i style="left: {{ round(100 / 1.2, 2) }}%"></i></span>
                        <div class="tq-tb-sub">{{ $m['porcentaje'] }} % · {{ $m['porcentaje'] >= 100 ? 'meta cumplida' : 'faltan '.$corto($m['falta']) }}</div>
                    </div>
                </div>
            @empty
                <div class="tq-tb-sub">Sin metas cargadas: ponlas en «Metas», arriba.</div>
            @endforelse
            @if ($metas !== [])
                <div class="tq-res-equipo"><span style="font-weight: 600">Equipo comercial</span><span class="tq-tb-sub" style="font-variant-numeric: tabular-nums">{{ $corto($ganadoEquipo) }} de {{ $corto($metaEquipo) }} · <b style="color: {{ $pctEquipo >= 100 ? 'inherit' : 'var(--tq-ambar)' }}">{{ $pctEquipo }} % de la meta</b></span></div>
            @endif
        </section>
    </div>

    {{-- Pronóstico de cierres --}}
    <section class="tq-tb-tarjeta" style="display: flex; flex-direction: column; gap: 16px">
        <div class="tq-res-cab">
            <div><h3 class="tq-tb-titulo">Pronóstico de cierres</h3><span class="tq-tb-sub">por fecha de cierre esperada · las abiertas</span></div>
            <span style="flex: 1"></span>
            <span class="tq-tb-sub"><span class="tq-res-cuadro" style="background: var(--tb-acento)"></span>Ponderado (monto × probabilidad)</span>
            <span class="tq-tb-sub"><span class="tq-res-cuadro" style="border: 1.5px solid color-mix(in oklab, var(--tb-acento) 40%, transparent)"></span>Si se ganara todo</span>
        </div>
        <div class="tq-res-barras">
            @foreach ($pronostico as $m)
                <div class="tq-res-mes" title="{{ $m['cantidad'] }} {{ $m['cantidad'] === 1 ? 'oportunidad' : 'oportunidades' }} · ponderado {{ $soles($m['ponderado']) }} · todo {{ $soles($m['total']) }}">
                    @if ((float) $m['total'] > 0)
                        <b>{{ $corto($m['ponderado']) }}</b>
                        <div class="tq-res-col" style="height: {{ max(3, round((float) $m['total'] * 82 / $maxPron)) }}%">
                            <span style="height: {{ round((float) $m['ponderado'] * 100 / (float) $m['total']) }}%"></span>
                        </div>
                    @else
                        <span class="tq-tb-sub" style="margin-bottom: 6px">sin cierres</span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="tq-res-meses">
            @foreach ($pronostico as $m)
                <span><span style="display: block; font-weight: 500">{{ $m['mes'] }}</span>@if ((float) $m['total'] > 0)<span class="tq-tb-sub">de {{ $corto($m['total']) }}</span>@endif</span>
            @endforeach
        </div>
    </section>
</div>
