{{--
    Observación 21.8 (MV-185): la tarjeta de saldo, centrada y sin barra: el ícono en su cuadrito azul suave, el nombre
    (con su código chico, si tiene) y debajo el lugar en gris, una línea fina, el % usado grande (rojo si se pasó) con
    «usado» y «Quedan S/ … · de S/ …» (azul) o «Se pasó por S/ …» (rojo) o «Llegó al tope». La usan el presupuesto de la
    empresa y las partidas de control de un proyecto (21.10). Datos: $t = [icono, titulo, codigo?, subtitulo, presupuestado,
    gastado, clic (expresión de Livewire), clave].
--}}
@php($e = \App\Modules\Nucleo\Cifras\SaldoEnTarjeta::estado($t['presupuestado'], $t['gastado']))
<button type="button" class="tq-sd-tarjeta" data-estado="{{ $e['estado'] }}" wire:key="sd-{{ $t['clave'] }}" wire:click="{{ $t['clic'] }}">
    <span class="tq-sd-ico">@include('nucleo::iconos.rubro', ['icono' => $t['icono'], 'tam' => 22])</span>
    <span class="tq-sd-nombre">@if (! empty($t['codigo']))<small>{{ $t['codigo'] }} · </small>@endif{{ $t['titulo'] }}</span>
    <span class="tq-sd-sub">{{ $t['subtitulo'] }}</span>
    <span class="tq-sd-pct">{{ number_format($e['pct'], 0) }} %<small>usado</small></span>
    <span class="tq-sd-linea"><b>{{ $e['linea'] }}</b> <span>· de {{ \App\Modules\Nucleo\Cifras\SaldoEnTarjeta::n($t['presupuestado']) }}</span></span>
</button>
