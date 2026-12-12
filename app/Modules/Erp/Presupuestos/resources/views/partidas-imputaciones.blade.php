{{-- Observación 21.10 (MV-187): todas las imputaciones de una partida de control (y sus hijas), con su origen y documento. --}}
@use('App\Modules\Nucleo\Cifras\SaldoEnTarjeta', 'S')
<div class="tq-g" style="gap: 10px">
    @include('nucleo::filament.gerencia.estilos')
    @include('nucleo::filament.saldo.estilos')
    <span class="tq-g-et">{{ count($gastos) }} imputaciones · {{ S::n(array_reduce($gastos, fn ($t, $g) => bcadd($t, $g['monto'], 2), '0')) }}</span>
    <div>
        @forelse ($gastos as $g)
            <div class="tq-sd-fila"><span>{{ $g['descripcion'] }}<span class="tq-sd-origen">{{ $g['origen_nombre'] }}</span>
                <small>{{ $g['dia'] }} · @if (! empty($g['url']))<a href="{{ $g['url'] }}">{{ $g['documento'] }}</a>@else{{ $g['documento'] }}@endif</small></span>
                <b>{{ S::n($g['monto']) }}</b></div>
        @empty
            <p class="tq-sd-nota">Sin imputaciones todavía.</p>
        @endforelse
    </div>
</div>
