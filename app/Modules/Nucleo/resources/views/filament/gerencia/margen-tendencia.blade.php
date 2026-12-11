{{--
    Observación 20.3 (MV-176): una cifra que puede dar negativo (el margen hoy → al cierre), sin barra: el número de hoy
    grande y con color (coral si es negativo, ámbar si es positivo bajo la meta, verde si la cumple; sin meta, verde si
    es positivo), una flecha de tendencia dibujada (abajo en coral si el proyectado es peor que hoy, arriba en verde si es
    mejor, raya gris si es igual) y el proyectado chico y siempre gris, a la derecha. Reemplaza la barra que parte del
    centro (MV-157, MV-170) en estas tarjetas. Una sola pieza para todas.
    Recibe `$hoy` y `$final` (porcentajes; null = sin dato), `$meta` (o null) y `$tamano` ('grande' | 'chico').
    Sin `$hoy`, muestra solo el proyectado como número principal (con el mismo color por la meta).
    Observación 21.4 (MV-181): el «bajo la meta» lee `--tq-falta-meta` y el proyectado `--tq-proyectado`: fuera de
    Techquk siguen ámbar y gris; dentro de las cajas del proceso Techquk, los dos en el azul de la franja.
--}}
@php
    $tamano ??= 'grande';
    $fmt = fn (?string $v): string => $v === null ? '—' : ((float) $v < 0 ? '−' : '').number_format(abs((float) $v), 1).' %';
    $principal = $hoy ?? $final;
    $m = ($meta ?? null) === null ? null : (float) $meta;
    $tonoMt = $principal === null ? '' : ((float) $principal < 0 ? 'coral' : ($m !== null && (float) $principal < $m ? 'ambar' : 'verde'));
    $hayDos = $hoy !== null && $final !== null;
    $dif = $hayDos ? round((float) $final - (float) $hoy, 1) : 0.0;
    $tendencia = ! $hayDos ? null : ($dif < 0 ? 'baja' : ($dif > 0 ? 'sube' : 'igual'));
@endphp
@once
    <style>
        .tq-mt { --mt-coral: #C2532F; --mt-verde: #2F7D4F; --mt-gris: var(--tq-texto-suave, #716B62);
            display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .dark .tq-mt { --mt-coral: #F87171; --mt-verde: #8FD3A5; }
        .tq-mt > b { font-weight: 600; line-height: 1.05; }
        .tq-mt[data-tamano="grande"] > b { font-size: 26px; }
        .tq-mt[data-tamano="chico"] > b { font-size: 17px; }
        .tq-mt > b[data-tono="coral"] { color: var(--mt-coral); }
        .tq-mt > b[data-tono="ambar"] { color: var(--tq-falta-meta, var(--tq-ambar)); }
        .tq-mt > b[data-tono="verde"] { color: var(--mt-verde); }
        .tq-mt > small { font-size: 14px; color: var(--tq-proyectado, var(--mt-gris)); font-weight: 500; }
        .tq-mt[data-tamano="chico"] > small { font-size: 12.5px; }
        .tq-mt > svg { flex: none; width: var(--mt-flecha, 18px) !important; height: var(--mt-flecha, 18px) !important; display: inline-block !important; }
        .tq-mt[data-tamano="chico"] { --mt-flecha: 14px; }
        .tq-mt > svg[data-tendencia="baja"] { color: var(--mt-coral); }
        .tq-mt > svg[data-tendencia="sube"] { color: var(--mt-verde); }
        .tq-mt > svg[data-tendencia="igual"] { color: var(--mt-gris); }
    </style>
@endonce
<span class="tq-mt" data-tamano="{{ $tamano }}" aria-label="{{ $hayDos ? 'Hoy '.$fmt($hoy).', al cierre '.$fmt($final) : $fmt($principal) }}">
    <b data-tono="{{ $tonoMt }}">{{ $fmt($principal) }}</b>
    @if ($tendencia !== null)
        @php($t = $tamano === 'grande' ? 18 : 14)
        <svg width="{{ $t }}" height="{{ $t }}" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-tendencia="{{ $tendencia }}" aria-hidden="true">
            @if ($tendencia === 'baja')<path d="M8 2.5v11M3.5 9 8 13.5 12.5 9"/>@elseif ($tendencia === 'sube')<path d="M8 13.5v-11M3.5 7 8 2.5 12.5 7"/>@else<path d="M3 8h10"/>@endif
        </svg>
        <small>{{ $fmt($final) }}</small>
    @endif
</span>
