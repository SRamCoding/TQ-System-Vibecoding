{{-- Observación 21.8 (MV-185): todos los gastos de una línea del presupuesto de la empresa en el año, con su origen y documento. --}}
@use('App\Modules\Nucleo\Cifras\SaldoEnTarjeta', 'S')
<div class="tq-g" style="gap: 10px">
    @include('nucleo::filament.gerencia.estilos')
    @include('nucleo::filament.saldo.estilos')
    <span class="tq-g-et">{{ count($gastos) }} gastos · {{ S::n(array_reduce($gastos, fn ($t, $g) => bcadd($t, $g['monto'], 2), '0')) }}</span>
    <div>
        @forelse ($gastos as $g)
            <div class="tq-sd-fila"><span>{{ $g['descripcion'] }}<span class="tq-sd-origen">{{ $g['origen_nombre'] }}</span>
                <small>{{ $g['fecha'] }} · {{ $g['numero'] }}@if (! empty($g['documento'])) · @if (! empty($g['url']))<a href="{{ $g['url'] }}">{{ $g['documento'] }}</a>@else{{ $g['documento'] }}@endif @endif · {{ $g['proveedor'] }}
                    @if (bccomp($g['ejecutado'], $g['monto'], 2) < 0) · pagado {{ S::n($g['ejecutado']) }}@endif
                    @if (! empty($g['exceso'])) · <span style="color: var(--g-coral)">pasó el saldo: «{{ $g['exceso'] }}»</span>@endif</small></span>
                <b>{{ S::n($g['monto']) }}</b></div>
        @empty
            <p class="tq-sd-nota">Sin gastos este año.</p>
        @endforelse
    </div>
</div>
