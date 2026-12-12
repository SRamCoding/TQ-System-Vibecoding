{{--
    Observación 21.8 (MV-185): el panel de una tarjeta de saldo (lateral derecho). Arriba el ícono, el lugar chico, el
    nombre grande y una frase que explica qué pasó (roja si se pasó, azul si no); tres cifras (Presupuestado, Gastado y
    Quedan o Se pasó por); «Mes a mes» en columnas (presupuesto en contorno, gasto relleno en azul, rojo con su monto
    encima si se pasó, el mes en curso más suave) con su nota; los últimos gastos con su origen y documento; y, si
    vienen, los traspasos o las hijas. Lo usan el presupuesto de la empresa y las partidas de control (21.10).
    Datos: $p (ver PresupuestoDeLaEmpresa::panelDeLinea y PartidasDeControlDeProyecto).
--}}
@use('App\Modules\Nucleo\Cifras\SaldoEnTarjeta', 'S')
@php
    $e = S::estado($p['presupuestado'], $p['gastado']);
    $max = max(1, ...array_map(fn ($m) => max((float) $m['presupuestado'], (float) $m['gastado']), $p['meses']));
    $nombres = ['E', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
@endphp
<div class="tq-g" style="gap: 20px">
    @include('nucleo::filament.gerencia.estilos')
    @include('nucleo::filament.saldo.estilos')
    <div class="tq-sd-cab">
        <span class="tq-sd-ico">@include('nucleo::iconos.rubro', ['icono' => $p['icono'], 'tam' => 26])</span>
        <div style="min-width: 0">
            <small>{{ $p['lugar'] }}</small>
            <h3>{{ $p['titulo'] }}</h3>
            <p class="tq-sd-frase" data-estado="{{ $e['estado'] }}">{{ S::frase($p['presupuestado'], $p['gastado'], $p['meses'], $p['hasta'], $p['anio_cerrado']) }}</p>
        </div>
    </div>
    <div class="tq-sd-cifras">
        <div class="tq-sd-cifra"><span>Presupuestado</span><b>{{ S::n($p['presupuestado']) }}</b><small>{{ $p['mensual'] ?? '' }}</small></div>
        <div class="tq-sd-cifra"><span>Gastado</span><b>{{ S::n($p['gastado']) }}</b><small>{{ $p['ngastos'] }} {{ $p['ngastos'] === 1 ? ($p['unidad'][0] ?? 'gasto') : ($p['unidad'][1] ?? 'gastos') }}</small></div>
        <div class="tq-sd-cifra" data-estado="{{ $e['estado'] }}"><span>{{ $e['estado'] === 'paso' ? 'Se pasó por' : ($e['estado'] === 'tope' ? 'Llegó al tope' : 'Quedan') }}</span>
            <b>{{ S::n($e['saldo']) }}</b><small>{{ number_format($e['pct'], 0) }} % usado</small></div>
    </div>
    <section class="tq-sd-sec">
        <div class="tq-sd-sec-cab"><span class="tq-g-et">Mes a mes</span>
            <span class="tq-sd-leyenda"><span><i style="border: 1.5px solid var(--g-suave)"></i>Presupuesto</span><span><i style="background: var(--g-acento)"></i>Gasto</span><span><i style="background: var(--g-coral)"></i>Se pasó</span></span></div>
        <div class="tq-sd-cols">
            @foreach ($p['meses'] as $m)
                @php($pasa = (float) $m['gastado'] > (float) $m['presupuestado'])
                @php($futuro = $m['mes'] > $p['hasta'])
                <div class="tq-sd-col" @if ($pasa) data-pasa @endif @if ($m['mes'] === $p['en_curso']) data-curso @endif title="{{ ucfirst(S::MESES[$m['mes'] - 1]) }}: {{ S::n($m['gastado']) }} de {{ S::n($m['presupuestado']) }}">
                    <span class="p" style="height: calc({{ (float) $m['presupuestado'] / $max }} * (100% - 34px))"></span>
                    @unless ($futuro)
                        <span class="g" style="height: calc({{ (float) $m['gastado'] / $max }} * (100% - 34px))"></span>
                        @if ($pasa)<span class="k" style="bottom: calc({{ (float) $m['gastado'] / $max }} * (100% - 34px) + 18px)">{{ S::corto($m['gastado']) }}</span>@endif
                    @endunless
                    <span class="m">{{ $nombres[$m['mes'] - 1] }}</span>
                </div>
            @endforeach
        </div>
        <p class="tq-sd-nota">{{ S::notaDeMeses($p['meses'], $p['hasta'], $p['en_curso']) }}</p>
    </section>
    @if (isset($p['hijas']))
        <section class="tq-sd-sec">
            <span class="tq-g-et">{{ $p['titulo_hijas'] ?? 'Partidas' }} · {{ count($p['hijas']) }}</span>
            <div>
                @forelse ($p['hijas'] as $h)
                    @php($eh = S::estado($h['presupuestado'], $h['gastado']))
                    <div class="tq-sd-fila"><span>{{ $h['codigo'] }} · {{ $h['nombre'] }}<small>{{ number_format($eh['pct'], 0) }} % usado · {{ S::n($h['gastado']) }} de {{ S::n($h['presupuestado']) }}</small></span>
                        <b @if ($eh['estado'] === 'paso') style="color: var(--g-coral)" @else style="color: var(--g-acento)" @endif>{{ $eh['linea'] }}</b></div>
                @empty
                    <p class="tq-sd-nota">Sin partidas debajo.</p>
                @endforelse
            </div>
        </section>
    @endif
    <section class="tq-sd-sec">
        <div class="tq-sd-sec-cab"><span class="tq-g-et">{{ $p['titulo_gastos'] ?? 'Últimos gastos' }}</span>
            @if ($p['total_gastos'] > count($p['gastos']) && ! empty($p['ver_todos']))<button type="button" wire:click="{{ $p['ver_todos'] }}">Ver los {{ $p['total_gastos'] }}</button>@endif</div>
        <div>
            @forelse ($p['gastos'] as $g)
                <div class="tq-sd-fila"><span>{{ $g['descripcion'] }}<span class="tq-sd-origen">{{ $g['origen_nombre'] }}</span>
                    <small>{{ $g['dia'] }}@if (! empty($g['documento'])) · @if (! empty($g['url']))<a href="{{ $g['url'] }}">{{ $g['documento'] }}</a>@else{{ $g['documento'] }}@endif @endif
                        @if (! empty($g['exceso'])) · <span style="color: var(--g-coral)">pasó el saldo: «{{ $g['exceso'] }}»</span>@endif</small></span>
                    <b>{{ S::n($g['monto']) }}</b></div>
            @empty
                <p class="tq-sd-nota">{{ $p['vacio_gastos'] ?? 'Sin gastos este año.' }}</p>
            @endforelse
        </div>
    </section>
    @if (isset($p['traspasos']))
        <section class="tq-sd-sec">
            <span class="tq-g-et">Traspasos</span>
            <div>
                @forelse ($p['traspasos'] as $t)
                    <div class="tq-sd-fila"><span>{{ $t['sentido'] === 'sale' ? 'Salió hacia' : 'Entró desde' }} {{ $t['otra'] }}<small>{{ ucfirst(S::MESES[$t['mes'] - 1]) }} · {{ $t['fecha'] }} · «{{ $t['motivo'] }}»</small></span>
                        <b @if ($t['sentido'] === 'sale') style="color: var(--g-suave)" @else style="color: var(--g-acento)" @endif>{{ $t['sentido'] === 'sale' ? '−' : '+' }} {{ S::n($t['monto']) }}</b></div>
                @empty
                    <p class="tq-sd-nota">{{ $p['vacio_traspasos'] ?? 'Sin traspasos este año.' }}</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
