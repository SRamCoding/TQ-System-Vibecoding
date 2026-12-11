{{--
    Observación 13.7 (MV-125): Caja y bancos. Arriba una tarjeta por cuenta (saldo de hoy y lo que falta conciliar);
    el gráfico del flujo por mes con zoom (botones, rueda, pellizco; arrastrar para moverse); los movimientos de la
    cuenta elegida con chips «Por conciliar» y «Conciliados»: un clic en la fila concilia.
--}}
@php($s = fn ($m) => ((float) $m < 0 ? '− ' : '').'S/ '.number_format(abs((float) $m), 2))
<x-filament-panels::page>
    @include('finanzas::tesoreria.estilos')
    <div class="tq-fz">
        <style>
            .tq-fz-cuenta { display: flex; flex-direction: column; gap: 0.25rem; padding: 0.85rem 1rem; border-radius: 0.6rem; border: 1px solid var(--fz-borde); background: var(--fz-elev); text-align: left; cursor: pointer; min-width: 0; }
            .tq-fz-cuenta:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); } /* Observación 19.3: abre el «De dónde sale» de su saldo. */
            .tq-fz-cuenta[aria-pressed="true"] { border-color: var(--tq-franja-apoyo, #8A3FA8); box-shadow: 0 0 0 1px var(--tq-franja-apoyo, #8A3FA8); }
            .tq-fz-cuenta b { font-size: 1.3rem; font-variant-numeric: tabular-nums; }
            .tq-fz-grafico { background: var(--fz-elev); border: 1px solid var(--fz-borde); border-radius: 0.6rem; padding: 0.9rem 1rem; display: flex; flex-direction: column; gap: 0.6rem; }
            .tq-fz-lienzo { touch-action: none; cursor: grab; user-select: none; }
            .tq-fz-lienzo:active { cursor: grabbing; }
            .tq-fz-lienzo svg { display: block; width: 100%; height: auto; }
            .tq-fz-zoom { display: inline-flex; border: 1px solid var(--fz-borde); border-radius: 0.45rem; overflow: hidden; }
            .tq-fz-zoom button { padding: 0.15rem 0.6rem; font-size: 0.85rem; background: var(--fz-elev); color: inherit; border: 0; border-right: 1px solid var(--fz-borde); cursor: pointer; }
            .tq-fz-zoom button:last-child { border-right: 0; }
            .tq-fz-zoom button:disabled { color: var(--fz-suave); cursor: default; }
            .tq-fz-leyenda { display: flex; flex-wrap: wrap; gap: 0.9rem; font-size: 0.75rem; color: var(--fz-suave); }
            .tq-fz-leyenda i { display: inline-block; width: 0.65rem; height: 0.65rem; border-radius: 2px; margin-right: 0.3rem; vertical-align: -1px; }
            .tq-fz-tabla tr[data-clic] { cursor: pointer; }
            .tq-fz-tabla tr[data-clic]:hover td { background: color-mix(in oklab, var(--fz-verde) 7%, transparent); }
        </style>

        <div class="tq-fz-rejilla" data-col="3" style="grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr))">
            @foreach ($cuentas as $c)
                <button type="button" class="tq-fz-cuenta" aria-pressed="{{ $c['cuenta'] === $this->cuenta ? 'true' : 'false' }}" wire:click="elegirCuenta(@js($c['cuenta']))">
                    <span class="tq-fz-sub">{{ $c['nombre'] }}{{ $c['detalle'] ? ' · '.$c['detalle'] : '' }}</span>
                    <b class="{{ (float) $c['saldo'] < 0 ? 'tq-fz-coral' : '' }}">{{ $s($c['saldo']) }}</b>
                    <span class="tq-fz-sub {{ $c['por_conciliar'] > 0 ? 'tq-fz-ambar' : 'tq-fz-verde' }}">{{ $c['por_conciliar'] > 0 ? $c['por_conciliar'].($c['por_conciliar'] === 1 ? ' movimiento por conciliar' : ' movimientos por conciliar') : 'Todo conciliado' }}</span>
                </button>
            @endforeach
        </div>

        {{-- MV-154: la misma curva de la portada Techquk (real, esperado y proyectado; el mes actual al centro). --}}
        <div class="tq-fz-grafico">
            <div class="tq-fz-fila"><span class="tq-fz-titulo">La caja mes a mes</span><span class="tq-fz-sub">hoy en el banco S/ {{ number_format($curva['banco'], 2) }} · colchón S/ {{ number_format($curva['colchon'], 0) }}</span></div>
            @include('finanzas::caja.curva', ['curva' => $curva])
        </div>

        <div class="tq-fz-filtros">
            <span class="tq-fz-titulo" style="margin-right: 0.25rem">{{ $this->cuenta }}</span>
            <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->conciliados ? 'false' : 'true' }}" wire:click="$set('conciliados', false)">Por conciliar {{ $porConciliar }}</button>
            <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->conciliados ? 'true' : 'false' }}" wire:click="$set('conciliados', true)">Conciliados {{ $conciliadosN }}</button>
        </div>
        <div class="tq-fz-tabla-caja">
            <table class="tq-fz-tabla">
                <thead><tr><th>Fecha</th><th>Movimiento</th><th>Con qué cuadra</th><th class="d">Monto</th><th></th></tr></thead>
                <tbody>
                    @forelse ($movimientos as $m)
                        <tr wire:key="m-{{ $m['id'] }}" @if ($puede) data-clic wire:click="alternar({{ $m['id'] }})" title="{{ $m['conciliado'] ? 'Clic: devolver a por conciliar' : 'Clic: conciliar' }}" @endif>
                            <td class="n">{{ $m['fecha'] }}</td>
                            <td>{{ $m['concepto'] }}</td>
                            <td><span class="tq-fz-sub {{ $m['conciliado'] ? '' : 'tq-fz-verde' }}">{{ $m['con'] }}</span></td>
                            <td class="d n tq-fz-monto {{ $m['egreso'] ? '' : 'tq-fz-verde' }}">{{ $m['egreso'] ? '− ' : '+ ' }}{{ $s($m['monto']) }}</td>
                            <td class="d">@if ($m['conciliado'])<span class="tq-fz-sub tq-fz-verde">Conciliado</span>@elseif ($puede)<span class="tq-fz-boton">Conciliar</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tq-fz-vacio">{{ $this->conciliados ? 'Nada conciliado en esta cuenta.' : 'Todo conciliado en esta cuenta.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>


</x-filament-panels::page>
