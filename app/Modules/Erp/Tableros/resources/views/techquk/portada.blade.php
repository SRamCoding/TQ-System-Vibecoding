{{--
    Observación 16.2.1 (MV-138): «Así va Techquk». Debajo de la barra del proceso (sus cinco cajas, gancho PAGE_START):
    las cuatro cifras del año, la caja de los próximos 6 meses contra el colchón y lo que viene.
--}}
@php
    $meses = $caja['meses'];
    // La línea de apoyo: lo que queda cada mes, a lo ancho de las seis columnas, contra el colchón.
    $W = 600; $H = 70; $n = max(1, count($meses));
    $vals = array_merge([$caja['colchon']], array_column($meses, 'queda'));
    $max = max($vals); $min = min($vals); $rango = ($max - $min) ?: 1;
    $y = fn (float $v) => round(8 + ($max - $v) / $rango * ($H - 16), 1);
    $x = fn (int $i) => round(($i + 0.5) * $W / $n, 1);
    $k = fn (float $v, bool $sol = true) => ($v < 0 ? '− ' : '').($sol ? 'S/ ' : '').(abs($v) >= 1e6 ? number_format(abs($v) / 1e6, 2).' M' : (abs($v) >= 1000 ? number_format(abs($v) / 1000, 0).' k' : number_format(abs($v), 0)));
@endphp
<x-filament-panels::page>
    <div class="tq-g">
        @include('nucleo::filament.gerencia.estilos')
        <style>
            .tq-vt-cuerpo { display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px; align-items: start; }
            @media (max-width: 1100px) { .tq-vt-cuerpo { grid-template-columns: minmax(0, 1fr); } }
            .tq-vt-meses { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 8px; }
            @media (max-width: 760px) { .tq-vt-meses { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
            .tq-vt-mes { font: inherit; color: inherit; text-align: left; border: 1px solid var(--g-borde); border-radius: 12px; background: var(--g-sup); padding: 10px 10px 8px; display: flex; flex-direction: column; gap: 3px; cursor: pointer; min-width: 0; transition: border-color .15s; }
            .tq-vt-mes:hover { border-color: color-mix(in oklab, var(--g-texto) 35%, transparent); }
            .tq-vt-mes[data-tono="coral"] { background: var(--g-coral-fondo); border-color: color-mix(in oklab, var(--g-coral) 50%, transparent); }
            .tq-vt-mes .mes { font-weight: 700; font-size: 13px; display: flex; justify-content: space-between; gap: 4px; }
            .tq-vt-mes .mes i { font-style: normal; font-weight: 600; font-size: 10px; color: var(--g-suave); }
            .tq-vt-mes .linea, .tq-vt-mes .mes, .tq-vt-mes .raya { width: 100%; align-self: stretch; }
            .tq-vt-mes .linea { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; font-size: 12px; }
            .tq-vt-mes .linea > span { color: var(--g-suave); }
            .tq-vt-mes .linea b { font-weight: 600; white-space: nowrap; }
            .tq-vt-mes .entra b { color: var(--g-verde); }
            .tq-vt-mes .sale b { color: var(--g-coral); }
            .tq-vt-mes .raya { height: 1px; background: var(--g-borde); margin: 2px 0; }
            .tq-vt-mes .queda b { font-size: 16px; font-weight: 700; }
            .tq-vt-mes[data-tono="coral"] .queda b { color: var(--g-coral); }
            .tq-vt-mes[data-tono="ambar"] .queda b { color: var(--g-ambar); }
            .tq-vt-apoyo { width: 100%; height: 64px; display: block; }
            .tq-vt-apoyo-pie { display: flex; justify-content: space-between; font-size: 11.5px; color: var(--g-suave); margin-top: -6px; }
            .tq-vt-apoyo-pie span:first-child { color: var(--g-coral); }
            .tq-vt-aviso { display: flex; gap: 8px; align-items: center; font-size: 13.5px; font-weight: 600; color: var(--g-coral); }
            .tq-vt-aviso::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: var(--g-coral); flex: none; }
            .tq-vt-viene { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 24px; }
            @media (max-width: 900px) { .tq-vt-viene { grid-template-columns: minmax(0, 1fr); } }
            .tq-vt-viene a { display: flex; align-items: center; gap: 12px; padding: 12px 6px; border-top: 1px solid var(--g-borde); color: inherit; text-decoration: none; border-radius: 8px; }
            .tq-vt-viene a:nth-child(-n+2) { border-top: 0; }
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
            {{-- MV-150: la caja de los próximos 6 meses como una cuenta por mes; debajo, una línea de apoyo contra el colchón. --}}
            <section class="tq-g-bloque tq-vt-caja" aria-label="La caja de los próximos 6 meses">
                <div class="tq-g-bloque-cab"><h2>La caja de los próximos 6 meses</h2><span class="n">hoy en el banco {{ $k($caja['banco']) }} · colchón {{ $k($caja['colchon']) }}</span></div>
                @if ($caja['bajo'] !== null)
                    <div class="tq-vt-aviso">{{ $caja['bajo']['frase'] }}</div>
                @endif
                <div class="tq-vt-meses">
                    @foreach ($meses as $m)
                        <button type="button" class="tq-vt-mes" data-tono="{{ $m['tono'] }}" wire:click="mountAction('deDondeSale', { clave: 'mes-{{ $m['mes'] }}' })" title="Ver qué entra y qué sale en {{ mb_strtolower($m['nombre']) }}">
                            <span class="mes">{{ $m['nombre'] }}</span>
                            <span class="linea entra"><span>Entra</span><b class="n">+ {{ $k($m['ingresos'], false) }}</b></span>
                            <span class="linea sale"><span>Sale</span><b class="n">− {{ $k($m['egresos'], false) }}</b></span>
                            <span class="raya" aria-hidden="true"></span>
                            <span class="linea queda"><span>Queda</span><b class="n">{{ $k($m['queda'], false) }}</b></span>
                        </button>
                    @endforeach
                </div>
                <svg class="tq-vt-apoyo" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Lo que queda cada mes contra el colchón" preserveAspectRatio="none">
                    <line x1="0" x2="{{ $W }}" y1="{{ $y($caja['colchon']) }}" y2="{{ $y($caja['colchon']) }}" stroke="var(--g-coral)" stroke-width="1" stroke-dasharray="5 4" vector-effect="non-scaling-stroke" opacity=".85" />
                    <polyline points="{{ collect($meses)->map(fn ($m, $i) => $x($i).','.$y($m['queda']))->implode(' ') }}" fill="none" stroke="var(--g-texto)" stroke-width="1.6" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    @foreach ($meses as $i => $m)
                        <circle cx="{{ $x($i) }}" cy="{{ $y($m['queda']) }}" r="{{ $m['mes'] === ($caja['bajo']['mes'] ?? null) ? 5 : 2.6 }}" fill="{{ $m['mes'] === ($caja['bajo']['mes'] ?? null) ? 'var(--g-coral)' : 'var(--g-texto)' }}" />
                    @endforeach
                </svg>
                <div class="tq-vt-apoyo-pie"><span>colchón {{ $k($caja['colchon'], false) }}</span><span>Toca un mes para ver qué entra y qué sale</span></div>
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
