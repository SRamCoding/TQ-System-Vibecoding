{{-- Observación 18.2 (MV-156): las tres cifras de Pagos del mes. Recibe `$r` de `PersonasService::resumenPagosDelMes()`. --}}
@php
    $h = fn (string $n): string => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
    $dif = (float) $r['diferencia'];
@endphp
<div class="tq-pm-cifras">
    <style>
        .tq-pm-cifras { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; }
        @media (max-width: 760px) { .tq-pm-cifras { grid-template-columns: minmax(0, 1fr); } }
        .tq-pm-cifra { background: var(--tq-superficie-elevada, #fff); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 0.75rem; padding: 0.8rem 1rem; }
        .dark .tq-pm-cifra { background: var(--tq-superficie-elevada, #3A3731); border-color: var(--tq-borde, #45413A); }
        .tq-pm-cifra span, .tq-pm-cifra small { display: block; font-size: 0.8rem; color: var(--tq-texto-suave, var(--gray-500)); }
        .tq-pm-cifra b { display: block; font-size: 1.5rem; font-weight: 600; font-variant-numeric: tabular-nums; margin: 0.15rem 0; }
    </style>
    <div class="tq-pm-cifra"><span>Neto a pagar</span><b>S/ {{ number_format((float) $r['neto'], 2) }}</b><small>{{ $r['trabajadores'] }} {{ $r['trabajadores'] === 1 ? 'trabajador' : 'trabajadores' }}</small></div>
    <div class="tq-pm-cifra"><span>Costo empresa</span><b>S/ {{ number_format((float) $r['costo'], 2) }}</b><small>Remuneraciones más EsSalud</small></div>
    <div class="tq-pm-cifra"><span>Horas contra el estándar</span><b>{{ $h($r['horas']) }} h de {{ $h($r['estandar']) }} h</b>
        <small>{{ $r['trabajadores'] === 0 ? 'Sin trabajadores este mes' : ($dif === 0.0 ? 'Justo el estándar' : $h((string) abs($dif)).' h '.($dif < 0 ? 'menos' : 'más').' que el estándar (192 h por trabajador)') }}</small></div>
</div>
