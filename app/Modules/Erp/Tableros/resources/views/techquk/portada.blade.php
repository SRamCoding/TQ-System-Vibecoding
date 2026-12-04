{{--
    Observación 16.2.1 (MV-138): «Así va Techquk». Debajo de la barra del proceso (sus cinco cajas, gancho PAGE_START):
    las cuatro cifras del año, la caja de los próximos 6 meses contra el colchón y lo que viene.
--}}
@php
    $meses = $caja['meses'];
    $W = 640; $H = 230; $izq = 52; $der = 14; $arr = 14; $abj = 30;
    $vals = array_merge([0.0, $caja['colchon']], ...array_map(fn ($m) => [$m['ingresos'], $m['egresos'], $m['saldo']], $meses));
    // Escala con marcas redondas (50 k, 100 k, 250 k, 500 k, 1 M…), de un valor redondo bajo el mínimo a uno sobre el máximo.
    $crudo = (max($vals) - min(0, min($vals))) / 4 ?: 1; $pot = 10 ** floor(log10($crudo)); $f = $crudo / $pot;
    $paso10 = ($f <= 1 ? 1 : ($f <= 2 ? 2 : ($f <= 2.5 ? 2.5 : ($f <= 5 ? 5 : 10)))) * $pot;
    $min = floor(min(0, min($vals)) / $paso10) * $paso10; $max = ceil(max($vals) / $paso10) * $paso10;
    $y = fn (float $v) => round($arr + ($max - $v) / ($max - $min) * ($H - $arr - $abj), 1);
    $n = max(1, count($meses)); $paso = ($W - $izq - $der) / $n; $ancho = min(26, $paso * 0.28);
    $x = fn (int $i) => $izq + $paso * $i + $paso / 2;
    $corto = fn (float $v) => ($v < 0 ? '−' : '').(abs($v) >= 1_000_000 ? rtrim(rtrim(number_format(abs($v) / 1_000_000, 2), '0'), '.').' M' : number_format(abs($v) / 1000, 0).' k');
    $marcas = []; for ($v = $min; $v <= $max + 0.5; $v += $paso10) { $marcas[] = $v; }
@endphp
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-vt-cuerpo { display: grid; grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr); gap: 18px; align-items: start; }
            @media (max-width: 1100px) { .tq-vt-cuerpo { grid-template-columns: minmax(0, 1fr); } }
            .tq-vt-grafico svg { width: 100%; height: auto; display: block; }
            .tq-vt-grafico text { font-size: 11px; fill: var(--g-suave); font-variant-numeric: tabular-nums; }
            .tq-vt-leyenda { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: var(--g-suave); }
            .tq-vt-leyenda i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
            .tq-vt-aviso { display: flex; gap: 8px; align-items: center; font-size: 13.5px; font-weight: 600; color: var(--g-coral); }
            .tq-vt-aviso::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: var(--g-coral); flex: none; }
            .tq-vt-viene { display: flex; flex-direction: column; }
            .tq-vt-viene a { display: flex; align-items: center; gap: 12px; padding: 12px 6px; border-top: 1px solid var(--g-borde); color: inherit; text-decoration: none; border-radius: 8px; }
            .tq-vt-viene a:first-child { border-top: 0; }
            .tq-vt-viene a:hover { background: var(--g-sup2); }
            .tq-vt-viene .ico { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: var(--g-gris); color: var(--g-suave); flex: none; }
            .tq-vt-viene .ico svg { width: 18px; height: 18px; }
            .tq-vt-viene[data-x] {}
            .tq-vt-viene .que { flex: 1; min-width: 0; }
            .tq-vt-viene .que b { display: block; font-weight: 600; }
            .tq-vt-viene .que small { color: var(--g-suave); font-size: 12px; }
            .tq-vt-viene a[data-tono="ambar"] .ico { background: var(--g-ambar-fondo); color: var(--g-ambar); }
            .tq-vt-viene a[data-tono="ambar"] .que small, .tq-vt-viene a[data-tono="ambar"] .tq-g-num { color: var(--g-ambar); }
            .tq-vt-viene .flecha { color: var(--g-tenue); }
        </style>

        <div class="tq-g-bloque-cab" style="margin-bottom: -8px"><span class="tq-g-et">Año {{ \App\Modules\Erp\Tableros\Services\AsiVaTechquk::anio() }} · los proyectos en ejecución o que empezaron en el año</span></div>
        {{-- Cuatro cifras del año --}}
        <div class="tq-g-cifras">
            @foreach ($cifras as $c)
                <button type="button" class="tq-g-cifra" data-tono="{{ $c['tono'] }}" wire:click="mountAction('deDondeSale', { clave: '{{ $c['clave'] }}' })">
                    <span>{{ $c['titulo'] }}</span>
                    @if (isset($c['hoy']))
                        <span style="display: inline-flex; align-items: baseline; gap: 6px; white-space: nowrap"><small style="font-size: 15px">{{ $c['hoy'] }}</small><span aria-hidden="true" style="font-weight: 700; color: {{ $c['mejora'] ? 'var(--g-verde)' : 'var(--g-coral)' }}">{{ $c['mejora'] ? '↗' : '↘' }}</span><b>{{ $c['valor'] }}</b></span>
                    @else
                        <b>{{ $c['valor'] }}</b>
                    @endif
                    <span class="tq-g-fina" aria-hidden="true"><span style="width: {{ max(1, $c['barra']) }}%"></span></span>
                    <small>{{ $c['nota'] }}</small>
                </button>
            @endforeach
        </div>
        <p class="tq-g-toca">Toca una cifra para ver de dónde sale.</p>

        <div class="tq-vt-cuerpo">
            <section class="tq-g-bloque tq-vt-grafico" aria-label="La caja de los próximos 6 meses">
                <div class="tq-g-bloque-cab"><h2>La caja de los próximos 6 meses</h2><span>Colchón: S/ {{ number_format($caja['colchon'], 0) }} · regla del negocio</span></div>
                @if ($caja['bajo'] !== null)
                    <div class="tq-vt-aviso">{{ $caja['bajo']['frase'] }}</div>
                @endif
                <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Ingresos, egresos y saldo de los próximos 6 meses">
                    @foreach ($marcas as $v)
                        <line x1="{{ $izq }}" x2="{{ $W - $der }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="var(--g-borde)" stroke-width="1" />
                        <text x="{{ $izq - 8 }}" y="{{ $y($v) + 4 }}" text-anchor="end">{{ $corto($v) }}</text>
                    @endforeach
                    <line x1="{{ $izq }}" x2="{{ $W - $der }}" y1="{{ $y(0) }}" y2="{{ $y(0) }}" stroke="var(--g-suave)" stroke-width="1" />
                    <line x1="{{ $izq }}" x2="{{ $W - $der }}" y1="{{ $y($caja['colchon']) }}" y2="{{ $y($caja['colchon']) }}" stroke="var(--g-coral)" stroke-width="1.2" stroke-dasharray="5 4" opacity=".8" />
                    <text x="{{ $W - $der }}" y="{{ $y($caja['colchon']) - 5 }}" text-anchor="end" style="fill: var(--g-coral)">colchón</text>
                    @foreach ($meses as $i => $m)
                        @php($op = $m['proyectado'] ? .5 : 1)
                        <rect x="{{ $x($i) - $ancho - 1 }}" y="{{ $y(max(0, $m['ingresos'])) }}" width="{{ $ancho }}" height="{{ max(0.5, $y(0) - $y(max(0, $m['ingresos']))) }}" rx="3" fill="var(--g-agua)" opacity="{{ $op }}"><title>{{ $m['nombre'] }} · ingresos S/ {{ number_format($m['ingresos'], 2) }}{{ $m['proyectado'] ? ' (proyectado)' : '' }}</title></rect>
                        <rect x="{{ $x($i) + 1 }}" y="{{ $y(max(0, $m['egresos'])) }}" width="{{ $ancho }}" height="{{ max(0.5, $y(0) - $y(max(0, $m['egresos']))) }}" rx="3" fill="var(--g-coral-suave)" opacity="{{ $op }}"><title>{{ $m['nombre'] }} · egresos S/ {{ number_format($m['egresos'], 2) }}{{ $m['proyectado'] ? ' (proyectado)' : '' }}</title></rect>
                        <text x="{{ $x($i) }}" y="{{ $H - 10 }}" text-anchor="middle">{{ $m['nombre'] }}</text>
                    @endforeach
                    <polyline points="{{ collect($meses)->map(fn ($m, $i) => $x($i).','.$y($m['saldo']))->implode(' ') }}" fill="none" stroke="var(--g-texto)" stroke-width="2" stroke-linejoin="round" />
                    @foreach ($meses as $i => $m)
                        <circle cx="{{ $x($i) }}" cy="{{ $y($m['saldo']) }}" r="{{ $m['bajo'] ? 6 : 3.2 }}" fill="{{ $m['bajo'] ? 'var(--g-coral)' : 'var(--g-texto)' }}" stroke="var(--g-sup)" stroke-width="{{ $m['bajo'] ? 2 : 0 }}"><title>{{ $m['nombre'] }} · saldo S/ {{ number_format($m['saldo'], 2) }}</title></circle>
                    @endforeach
                </svg>
                <div class="tq-vt-leyenda"><span><i style="background: var(--g-agua)"></i>Ingresos</span><span><i style="background: var(--g-coral-suave)"></i>Egresos</span><span><i style="background: var(--g-texto); height: 3px; vertical-align: 3px"></i>Saldo</span><span>Lo proyectado, más tenue</span></div>
            </section>

            <section class="tq-g-bloque" aria-label="Lo que viene">
                <div class="tq-g-bloque-cab"><h2>Lo que viene</h2></div>
                <div class="tq-vt-viene">
                    @foreach ($viene as $l)
                        @if ($l['nube'])
                            <a href="#" role="button" data-tono="{{ $l['tono'] }}" x-on:click.prevent="$wire.mountAction('deDondeSale', { clave: '{{ $l['nube'] }}' })">
                        @else
                            {{-- MV-147 y MV-148: lleva a lo que nombra, ya filtrado, en otra pestaña. --}}
                            <a href="{{ $l['url'] }}" target="_blank" data-aparte data-tono="{{ $l['tono'] }}">
                        @endif
                            <span class="ico"><x-filament::icon :icon="$l['icono']" /></span>
                            <span class="que"><b>{{ $l['titulo'] }}</b><small>{{ $l['nota'] }}</small></span>
                            <span class="tq-g-num">{{ $l['valor'] }}</span><span class="flecha" aria-hidden="true">›</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
