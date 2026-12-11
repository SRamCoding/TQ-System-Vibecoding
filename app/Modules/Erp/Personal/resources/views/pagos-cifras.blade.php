{{-- Observación 18.2 (MV-156): las tres cifras de Remuneraciones; MV-171: con el estilo de los tableros. Recibe `$r` de `PersonasService::resumenPagosDelMes()`. --}}
@php
    $h = fn (string $n): string => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
    $dif = (float) $r['diferencia'];
@endphp
<div class="tq-tb">
    @include('nucleo::filament.tablero.estilos')
    <div class="tq-tb-fila">
        <div class="tq-tb-tarjeta tq-tb-cifra"><span class="t">Neto a pagar</span><span class="n">S/ {{ number_format((float) $r['neto'], 2) }}</span><span class="d">{{ $r['trabajadores'] }} {{ $r['trabajadores'] === 1 ? 'trabajador' : 'trabajadores' }}</span></div>
        <div class="tq-tb-tarjeta tq-tb-cifra"><span class="t">Costo empresa</span><span class="n">S/ {{ number_format((float) $r['costo'], 2) }}</span><span class="d">Remuneraciones más EsSalud</span></div>
        <div class="tq-tb-tarjeta tq-tb-cifra"><span class="t">Horas contra el estándar</span><span class="n">{{ $h($r['horas']) }} h de {{ $h($r['estandar']) }} h</span>
            <span class="d">{{ $r['trabajadores'] === 0 ? 'Sin trabajadores este mes' : ($dif === 0.0 ? 'Justo el estándar' : $h((string) abs($dif)).' h '.($dif < 0 ? 'menos' : 'más').' que el estándar (192 h por trabajador)') }}</span></div>
    </div>
</div>
