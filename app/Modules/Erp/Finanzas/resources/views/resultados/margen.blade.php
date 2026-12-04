{{--
    MV-141: el margen de un proyecto en dos tiempos. En marcha: «hoy → al terminar», con una flecha que sube si al
    terminar queda mejor que hoy y baja si queda peor; el color va por el valor al terminar. Terminado: un solo número.
    Recibe `$m` (MargenDelProyecto::de()) y opcional `$grande`.
--}}
@php
    $f = fn (?string $v) => $v === null ? '—' : ((float) $v < 0 ? '−' : '').number_format(abs((float) $v), 1).' %';
@endphp
<span class="tq-mg {{ ($grande ?? false) ? 'grande' : '' }}" title="{{ $m['estado'] === 'terminado' ? 'Margen real final, sobre lo facturado' : 'Hoy (sobre lo valorizado) → al terminar (proyectado)' }}">
    @if ($m['estado'] === 'en_marcha')
        <small class="n">{{ $f($m['hoy']) }}</small>
        <i aria-hidden="true" data-mejora="{{ $m['mejora'] === null ? '' : ($m['mejora'] ? 'si' : 'no') }}">{{ $m['mejora'] === false ? '↘' : '↗' }}</i>
        <span class="sr-solo">hoy, al terminar</span>
    @endif
    <b class="tq-g-num n" data-tono="{{ $m['tono'] }}">{{ $f($m['final']) }}</b>
</span>
