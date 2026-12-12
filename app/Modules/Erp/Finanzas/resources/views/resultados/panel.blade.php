{{--
    Observación 21.13 (MV-190; reemplaza el panel de MV-140): el detalle de un proyecto en «Margen por proyecto».
    Arriba, el estado, la línea de solución y el cliente; el margen de hoy grande con su flecha y el proyectado al cierre
    (pieza de tendencia, en azul dentro de Techquk) y una frase que explica. Tres cifras en recuadros: vendido, costo a
    hoy con su avance y costo al cierre (en azul). «Del margen presupuestado al real» en puntos de margen: todas las
    barras del mismo alto y la misma escala; lo que resta en rojo, de derecha a izquierda; lo que suma y los dos totales
    en azul, de izquierda a derecha. «Lo aprendido» de casos parecidos, con «Ver». El pie (Abrir proyecto, Anotar lo
    aprendido) lo pone la acción. Recibe `$p` (ResultadosGerencia::proyectos()), `$d` (::detalle()), `$meta` y `$lecciones`.
--}}
@php
    $s = fn ($v) => ((float) $v < 0 ? '− ' : '').'S/ '.number_format(abs((float) $v), 0);
    $pc = fn (?float $v) => $v === null ? '—' : ($v < 0 ? '−' : '').number_format(abs($v), 1).' %';
    $terminado = $d['terminado'];
    $max = max(1.0, abs((float) $d['presupuestado']), abs((float) $d['final']), ...array_map(fn ($f) => abs($f['puntos']), $d['filas'] ?: [['puntos' => 0]]));
    $ancho = fn (float $v) => max(1.5, abs($v) / $max * 100);
@endphp
<div class="tq-g tq-mp" style="gap: 18px">
    @include('nucleo::filament.gerencia.estilos')
    <style>
        .tq-mp { --mp-azul: var(--tq-proyectado, var(--g-acento)); }
        .tq-mp-cab { display: flex; flex-direction: column; gap: 8px; }
        .tq-mp-cab .l { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; font-size: 13px; color: var(--g-suave); }
        .tq-mp-chip { font-size: 12px; font-weight: 600; border-radius: 999px; padding: 2px 10px; background: var(--g-gris); color: var(--g-suave); }
        .tq-mp-chip[data-estado="en_marcha"] { background: color-mix(in oklab, var(--g-acento) 13%, transparent); color: var(--g-acento); }
        .tq-mp-margen { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
        .tq-mp-margen .al { font-size: 13px; color: var(--mp-azul); }
        .tq-mp-frase { margin: 0; font-size: 14px; line-height: 1.5; color: var(--mp-azul); }
        .tq-mp-frase[data-tono="coral"] { color: var(--g-coral); }
        .tq-mp-tres { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .tq-mp-tres > div { background: var(--g-sup2); border-radius: 12px; padding: 10px 12px; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .tq-mp-tres span { font-size: 12px; color: var(--g-suave); }
        .tq-mp-tres b { font-size: 17px; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-mp-tres small { font-size: 12px; color: var(--g-suave); }
        .tq-mp-tres .proy b, .tq-mp-tres .proy small { color: var(--mp-azul); }
        .tq-mp-cas { display: flex; flex-direction: column; gap: 10px; }
        .tq-mp-paso { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) 62px; gap: 12px; align-items: center; }
        .tq-mp-paso .n b { display: block; font-weight: 600; font-size: 13.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .tq-mp-paso .n small { display: block; font-size: 12px; color: var(--g-suave); font-variant-numeric: tabular-nums; }
        .tq-mp-pista { height: 10px; border-radius: 999px; background: var(--g-gris); position: relative; overflow: hidden; }
        .tq-mp-pista > i { position: absolute; top: 0; bottom: 0; border-radius: 999px; background: var(--mp-azul); left: 0; }
        .tq-mp-pista[data-lado="resta"] > i { left: auto; right: 0; background: var(--g-coral); }
        .tq-mp-paso .v { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--mp-azul); white-space: nowrap; }
        .tq-mp-paso[data-lado="resta"] .v { color: var(--g-coral); }
        .tq-mp-paso.total .n b { font-weight: 700; }
        .tq-mp-enlace { font-size: 13px; color: var(--g-azul); font-weight: 600; text-decoration: none; }
        .tq-mp-enlace:hover { text-decoration: underline; }
        .tq-mp-lec { display: flex; gap: 12px; align-items: flex-start; padding: 10px 0; border-top: 1px solid var(--g-borde); }
        .tq-mp-lec:first-of-type { border-top: 0; }
        .tq-mp-lec > div { flex: 1; min-width: 0; }
        .tq-mp-lec b { display: block; font-weight: 600; font-size: 13.5px; }
        .tq-mp-lec small { display: block; color: var(--g-suave); font-size: 12px; }
    </style>

    <div class="tq-mp-cab">
        <span class="l"><span class="tq-mp-chip" data-estado="{{ $p['margen']['estado'] }}">{{ $terminado ? 'Cerrado' : 'En ejecución' }}</span>{{ $p['tipo'] }} · {{ $p['cliente'] }}</span>
        <span class="tq-mp-margen">
            @include('nucleo::filament.gerencia.margen-tendencia', ['hoy' => $terminado ? null : $p['margen']['hoy'], 'final' => $p['margen']['final'], 'meta' => $meta, 'tamano' => 'grande'])
            <span class="al">{{ $terminado ? 'margen real final' : 'hoy → al cierre' }}</span>
        </span>
        <p class="tq-mp-frase" data-tono="{{ $d['frase_tono'] }}">{{ $d['frase'] }}</p>
    </div>

    <div class="tq-mp-tres">
        <div><span>Vendido (sin IGV)</span><b>{{ $s($d['vendido']) }}</b></div>
        <div><span>Costo a hoy</span><b>{{ $s($d['costo_hoy']) }}</b><small>{{ $d['avance'] === null ? '' : number_format($d['avance'], 0).' % de avance' }}</small></div>
        <div class="{{ $terminado ? '' : 'proy' }}"><span>Costo al cierre</span><b>{{ $s($d['costo_cierre']) }}</b><small>{{ $terminado ? 'real' : 'proyectado' }}</small></div>
    </div>

    <section class="tq-mp-cas" aria-label="Del margen presupuestado al real">
        <span class="tq-g-et">Del margen presupuestado al {{ $terminado ? 'real' : 'cierre' }} · en puntos de margen</span>
        <div class="tq-mp-paso total">
            <span class="n"><b>Margen presupuestado</b><small>lo que se esperaba ganar</small></span>
            <span class="tq-mp-pista"><i style="width: {{ $ancho((float) $d['presupuestado']) }}%"></i></span>
            <span class="v">{{ $pc($d['presupuestado']) }}</span>
        </div>
        @forelse ($d['filas'] as $f)
            @php($lado = bccomp((string) $f['monto'], '0', 2) !== 0 ? ((float) $f['monto'] > 0 ? 'resta' : 'suma') : ($f['puntos'] < 0 ? 'resta' : 'suma'))
            <div class="tq-mp-paso" data-lado="{{ $lado }}">
                <span class="n"><b title="{{ $f['nombre'] }}">{{ $f['nombre'] }}</b><small>{{ $f['motivo'] }}@if (bccomp((string) $f['monto'], '0', 2) !== 0) · {{ (float) $f['monto'] > 0 ? '−' : '+' }}S/ {{ number_format(abs((float) $f['monto']), 0) }}@endif</small></span>
                <span class="tq-mp-pista" data-lado="{{ $lado }}"><i style="width: {{ $ancho($f['puntos']) }}%"></i></span>
                <span class="v">{{ ($lado === 'resta' ? '−' : '+').number_format(abs($f['puntos']), 1) }}</span>
            </div>
        @empty
            <p class="tq-g-vacio" style="margin: 0">El margen va como se presupuestó.</p>
        @endforelse
        <div class="tq-mp-paso total" data-lado="{{ $d['final'] !== null && $d['final'] < 0 ? 'resta' : 'suma' }}">
            <span class="n"><b>Margen al {{ $terminado ? 'cierre (real)' : 'cierre' }}</b><small>{{ $terminado ? 'lo que se ganó' : 'proyectado' }}</small></span>
            <span class="tq-mp-pista"><i style="width: {{ $ancho((float) $d['final']) }}%"></i></span>
            <span class="v">{{ $pc($d['final']) }}</span>
        </div>
        <a class="tq-mp-enlace" href="/proyectos/{{ $p['id'] }}?pestana=partidas-de-control::tab" target="_blank">Ver todas las partidas de control ↗</a>
    </section>

    <section aria-label="Lo aprendido">
        <span class="tq-g-et">Lo aprendido · de casos parecidos</span>
        @forelse ($lecciones as $l)
            <div class="tq-mp-lec">
                <div><b>{{ $l['titulo'] }}</b><small>{{ $l['causa_nombre'] }}@if ($l['motivo'] ?? null) · {{ mb_strtolower($l['motivo']) }}@endif</small></div>
                <a class="tq-mp-enlace" href="/lo-aprendido?buscar={{ urlencode($l['titulo']) }}" target="_blank">Ver</a>
            </div>
        @empty
            <p class="tq-g-vacio" style="margin: 6px 0 0">Todavía no hay lecciones de casos parecidos.</p>
        @endforelse
    </section>
</div>
