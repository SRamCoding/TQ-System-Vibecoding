{{--
    Observación 18.3 (MV-157): la barra del margen que parte del centro. El punto medio es el 0 %: negativo crece hacia
    la izquierda en coral; positivo hacia la derecha, en verde (ámbar si está bajo la meta, MV-158). La meta, una marca
    fina en la mitad derecha. Escala simétrica: cada extremo es el mayor entre el doble de la meta y el margen (sin meta,
    ±30 %); lo que se pase llega al tope sin salirse. Recibe `$valor` (porcentaje, texto o número) y `$meta` (o null).
--}}
@php
    $v = (float) ($valor ?? 0);
    $m = $meta === null ? null : (float) $meta;
    $extremo = max($m !== null && $m > 0 ? 2 * $m : 30.0, abs($v), 0.1);
    $ancho = min(50, abs($v) / $extremo * 50);
    $tonoBm = $v < 0 ? 'coral' : ($m !== null && $v < $m ? 'ambar' : 'verde');
    $marca = $m === null ? null : 50 + max(-50, min(50, $m / $extremo * 50));
@endphp
@once
    <style>
        .tq-bm { --bm-pista: #EEEAE2; --bm-cero: #A39C91; --bm-coral: #C2532F; --bm-ambar: var(--tq-ambar-barra, var(--tq-ambar)); --bm-verde: #2F7D4F; --bm-meta: #24221E;
            position: relative; display: block; width: 100%; align-self: stretch; height: 6px; border-radius: 999px; background: var(--bm-pista); }
        .dark .tq-bm { --bm-pista: #3E3A33; --bm-cero: #847D72; --bm-coral: #F87171; --bm-ambar: var(--tq-ambar-barra, var(--tq-ambar)); --bm-verde: #8FD3A5; --bm-meta: #EEEAE2; }
        .tq-bm > i { position: absolute; top: 0; bottom: 0; border-radius: 999px; }
        .tq-bm > i[data-tono="coral"] { background: var(--bm-coral); }
        .tq-bm > i[data-tono="ambar"] { background: var(--tq-ambar-barra, var(--bm-ambar)); }
        .tq-bm > i[data-tono="verde"] { background: var(--bm-verde); }
        .tq-bm > em { position: absolute; top: -3px; bottom: -3px; width: 1px; background: var(--bm-cero); left: 50%; }
        .tq-bm > em.meta { width: 2px; margin-left: -1px; background: var(--bm-meta); opacity: .75; }
    </style>
@endonce
<span class="tq-bm" role="img" aria-label="Margen {{ number_format($v, 1) }} %{{ $m === null ? '' : ', meta '.number_format($m, 1).' %' }}">
    <i data-tono="{{ $tonoBm }}" style="{{ $v < 0 ? 'right: 50%' : 'left: 50%' }}; width: {{ $ancho }}%"></i>
    <em aria-hidden="true"></em>
    @if ($marca !== null)<em class="meta" aria-hidden="true" style="left: {{ $marca }}%" title="Meta {{ number_format($m, 1) }} %"></em>@endif
</span>
