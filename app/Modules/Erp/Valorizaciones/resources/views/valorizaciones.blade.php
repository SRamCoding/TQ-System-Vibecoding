{{--
    Observación 26.7 (MV-245, lienzos `cobranzas/Valorizaciones.dc.html` y `cobranzas/FichaContratoVal.dc.html`).
    Sin contrato: filtros, fila de arranque, cuatro cifras y una tarjeta por contrato (2 por fila; toda la tarjeta abre su
    ficha). Con contrato: cuatro cifras, la curva «Avance frente al plazo» y las valorizaciones mes a mes desplegables.
--}}
@php
    $V = \App\Modules\Erp\Valorizaciones\Services\ValorizacionesService::class;
    $F = \App\Modules\Erp\Finanzas\Services\FacturasEmitidasService::class;
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $pct = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
    $tonos = ['ok' => ['#F2FAF5', '#16A34A'], 'warn' => ['#FFF8EB', '#D97706'], 'mal' => ['#FEF5F4', '#C2362B'], 'tq' => ['#F0FAFC', '#0891B2']];
    $puede = $this->puede();
    $ficha = $this->ficha();
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-vz { --vz-hecho: #67C5DA; --vz-ejec: #0E7490; --vz-falta: #E5E7EB; }
        .dark .tq-vz { --vz-hecho: #2E7F93; --vz-ejec: #67E8F9; --vz-falta: rgb(255 255 255 / .12); }
        .tq-vz-cifras { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; }
        @media (min-width: 1100px) { .tq-vz-cifras { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .tq-vz-cifras > * { padding: 12px 14px; }
        .tq-vz-cifras small, .tq-vz-cifras em { display: block; font-size: 12px; font-style: normal; color: var(--pf-suave); }
        .tq-vz-cifras b { display: block; font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-vz-cifras em b { display: inline; font-size: inherit; color: var(--pf-texto); }
        .tq-vz-tarjetas { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; align-items: start; }
        @media (max-width: 900px) { .tq-vz-tarjetas { grid-template-columns: 1fr; } }
        .tq-vz-t { padding: 16px; display: flex; flex-direction: column; gap: 12px; cursor: pointer; transition: box-shadow .15s, transform .15s, border-color .15s; }
        .tq-vz-t:hover { box-shadow: 0 8px 24px rgb(1 0 111 / .10); border-color: rgb(8 145 178 / .45); transform: translateY(-1px); }
        .tq-vz-t .cab { display: flex; gap: 10px; align-items: flex-start; }
        .tq-vz-t .cab small { display: block; font-size: 12px; color: var(--pf-suave); }
        .tq-vz-t .obra { font-weight: 650; font-size: 15px; line-height: 1.3; }
        .tq-vz-barra { position: relative; height: 10px; border-radius: 99px; background: var(--vz-falta); }
        .tq-vz-barra .r { position: absolute; inset: 0 auto 0 0; border-radius: 99px; background: #0891B2; }
        .tq-vz-barra .p { position: absolute; top: -3px; bottom: -3px; width: 2px; background: var(--pf-texto); }
        .tq-vz-tira { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 3px; }
        .tq-vz-tira span { height: 5px; border-radius: 99px; background: var(--vz-falta); }
        .tq-vz-tira span[data-f="hecho"] { background: var(--vz-hecho); }
        .tq-vz-tira span[data-f="ejec"] { background: var(--vz-ejec); animation: tq-vz-latido 1.4s ease-in-out infinite; }
        @keyframes tq-vz-latido { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
        @media (prefers-reduced-motion: reduce) { .tq-vz-tira span[data-f="ejec"] { animation: none; } }
        .tq-vz-paso { display: flex; gap: 8px; align-items: flex-start; border-radius: 10px; padding: 9px 11px; font-size: 13px; line-height: 1.35; background: var(--pb); }
        .dark .tq-vz-paso { background: color-mix(in oklab, var(--pd) 16%, transparent); }
        .tq-vz-paso::before { content: ""; width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex: none; background: var(--pd); }
        .tq-vz-curva { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); gap: 12px; align-items: end; height: 140px; }
        .tq-vz-curva .col { display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; justify-content: flex-end; }
        .tq-vz-curva .bs { display: flex; gap: 3px; align-items: flex-end; height: 100%; width: 100%; justify-content: center; }
        .tq-vz-curva .bs span { width: 40%; max-width: 22px; border-radius: 4px 4px 0 0; }
        .tq-vz-curva small { font-size: 11px; color: var(--pf-suave); }
        .tq-vz-val { overflow: hidden; }
        .tq-vz-val[open] { border-color: rgb(8 145 178 / .45); }
        .tq-vz-val > summary { list-style: none; display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1.4fr) auto; gap: 18px; align-items: center; padding: 14px 16px; cursor: pointer; }
        .tq-vz-val > summary::-webkit-details-marker { display: none; }
        @media (max-width: 900px) { .tq-vz-val > summary { grid-template-columns: 1fr; } }
        .tq-vz-val .dentro { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 20px; padding: 4px 16px 16px; border-top: 1px solid var(--pf-borde); }
        @media (max-width: 1000px) { .tq-vz-val .dentro { grid-template-columns: 1fr; } }
        .tq-vz-h { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pf-suave); margin: 12px 0 6px; }
        .tq-vz-p { display: grid; grid-template-columns: minmax(0, 1.6fr) 110px 70px 80px 110px; gap: 10px; font-size: 13px; padding: 6px 0; border-bottom: 1px solid var(--pf-borde); align-items: center; }
        .tq-vz-p.cab { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--pf-suave); }
        .tq-vz-p > :nth-child(n+2) { text-align: right; font-variant-numeric: tabular-nums; }
        .tq-vz-e { display: flex; justify-content: space-between; gap: 12px; font-size: 13px; padding: 4px 0; font-variant-numeric: tabular-nums; }
        .tq-vz-e.total { font-weight: 700; border-top: 1px solid var(--pf-borde); padding-top: 8px; margin-top: 4px; color: #0E7490; }
        .dark .tq-vz-e.total { color: #67E8F9; }
        .tq-vz-acc { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
        .tq-vz-acc a, .tq-vz-acc button { all: unset; box-sizing: border-box; cursor: pointer; font-size: 13px; font-weight: 600; border-radius: 9px; padding: 0 14px; min-height: 38px; display: inline-flex; align-items: center; }
        .tq-vz-acc .si { background: #01006F; color: #fff; }
        .tq-vz-acc .si:hover { background: #0E7490; }
        .tq-vz-acc .no { border: 1px solid var(--pf-borde); color: var(--pf-texto); }
    </style>

    @if ($ficha === null)
        @php $d = $this->tablero(); $c = $d['cifras']; @endphp
        <div class="tq-pf tq-vz">
            <aside class="tq-pf-lado" aria-label="Filtros">
                <div class="tq-pf-caja tq-pf-filtros">
                    <div>
                        <h3>Valorización del mes</h3>
                        <button type="button" class="tq-pf-op" aria-pressed="{{ $this->estado === null ? 'true' : 'false' }}" wire:click="elegirEstado(null)"><span class="t">Todas</span><span class="n">{{ array_sum($d['cuentas']['estado']) }}</span></button>
                        @foreach (['borrador', 'presentada', 'aprobada', 'facturada'] as $e)
                            @php $n = $d['cuentas']['estado'][$e] ?? 0; @endphp
                            <button type="button" @class(['tq-pf-op', 'tq-cero' => $n === 0]) aria-pressed="{{ $this->estado === $e ? 'true' : 'false' }}" wire:click="elegirEstado('{{ $e }}')"><span class="t">{{ $V::ESTADOS[$e] }}</span><span class="n">{{ $n }}</span></button>
                        @endforeach
                    </div>
                    <div>
                        <h3>Avance frente al plazo</h3>
                        @foreach ($V::RITMOS as $clave => [$nombre, $punto])
                            @php $n = $d['cuentas']['ritmo'][$clave] ?? 0; @endphp
                            <label @class(['tq-pf-op', 'tq-cero' => $n === 0]) title="{{ $clave === 'a_tiempo' ? 'A 2 puntos o menos de lo programado' : 'Más de 2 puntos '.($clave === 'adelantada' ? 'por encima' : 'por debajo').' de lo programado' }}"><x-filament::input.checkbox wire:model.live="ritmos" value="{{ $clave }}" /><span class="p" style="background: {{ $punto }}"></span><span class="t">{{ $nombre }}</span><span class="n">{{ $n }}</span></label>
                        @endforeach
                    </div>
                    @if ($d['lineas'] !== [])
                        <div>
                            <h3>Línea de solución</h3>
                            @foreach ($d['lineas'] as $id => $nombre)
                                @php $n = $d['cuentas']['linea'][$id] ?? 0; @endphp
                                <label @class(['tq-pf-op', 'tq-cero' => $n === 0])><x-filament::input.checkbox wire:model.live="lineas" value="{{ $id }}" /><span class="t">{{ $nombre }}</span><span class="n">{{ $n }}</span></label>
                            @endforeach
                        </div>
                    @endif
                </div>
            </aside>

            <div class="tq-pf-centro">
                <div class="tq-pf-barra tq-arranque">
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar contrato, entidad u obra" aria-label="Buscar contrato, entidad u obra" /></x-filament::input.wrapper>
                    @include('nucleo::filament.arranque.botones')
                </div>

                <section class="tq-vz-cifras" aria-label="Resumen">
                    <div class="tq-pf-caja"><small>Aprobadas por facturar</small><b style="color: #0E7490">{{ $soles($c['aprobadas']) }}</b><em>{{ $c['nAprobadas'] }} {{ $c['nAprobadas'] === 1 ? 'valorización' : 'valorizaciones' }} · <a href="{{ url('/facturas-emitidas') }}" style="color: #0E7490; font-weight: 600">facturar</a></em></div>
                    <div class="tq-pf-caja"><small>Presentadas, esperando a la entidad</small><b>{{ $soles($c['presentadas']) }}</b><em>{{ $c['nPresentadas'] }}{{ $c['vence'] ? ' · vence su plazo el '.$c['vence']->day : '' }}</em></div>
                    <div class="tq-pf-caja"><small>Borradores del mes</small><b>{{ $c['borradores'] }}</b><em>se presentan hasta el {{ $F::fechaLarga($c['hasta']) }}</em></div>
                    <div class="tq-pf-caja"><small>Adelantos por amortizar</small><b>{{ $soles($c['porAmortizar']) }}</b><em>en {{ $c['conAdelanto'] }} {{ $c['conAdelanto'] === 1 ? 'contrato' : 'contratos' }}</em></div>
                </section>

                @if ($d['tarjetas'] === [])
                    <div class="tq-pf-caja" style="padding: 28px; text-align: center; color: var(--pf-suave)">{{ $d['total'] === 0 ? 'Todavía no hay contratos con valorizaciones.' : 'Ningún contrato con esos filtros.' }}</div>
                @endif

                <div class="tq-vz-tarjetas">
                    @foreach ($d['tarjetas'] as $t)
                        @php
                            [$ritmoNombre, $ritmoColor] = $V::RITMOS[$t['ritmo']];
                            [$pb, $pd] = $tonos[$t['tono']];
                        @endphp
                        <article class="tq-pf-caja tq-vz-t" wire:key="vz-{{ $t['id'] }}" data-tq-enlace="{{ url('/valorizaciones?contrato='.$t['id']) }}" aria-label="Abrir el contrato {{ $t['codigo'] }}">
                            <div class="cab">
                                <div style="flex: 1; min-width: 0"><small>{{ $t['codigo'] }} · {{ $t['entidad'] }}</small><div class="obra">{{ $t['obra'] }}</div></div>
                                <div style="text-align: right"><small style="font-size: 12px; color: var(--pf-suave)">Contrato</small><div style="font-weight: 650; font-variant-numeric: tabular-nums">{{ $soles($t['monto']) }}</div></div>
                            </div>
                            <div>
                                <div style="display: flex; justify-content: space-between; gap: 8px; font-size: 12px; margin-bottom: 5px">
                                    <span>Avance <b style="font-weight: 650">{{ $pct($t['avance']) }} %</b> · debería ir en {{ $pct($t['plazo']) }} %</span>
                                    <span style="font-weight: 600; color: {{ $ritmoColor }}">{{ $t['ritmo'] === 'a_tiempo' ? 'A tiempo' : $ritmoNombre.' '.$pct($t['puntos']).' puntos' }}</span>
                                </div>
                                <div class="tq-vz-barra"><div class="r" style="width: {{ min(100, $t['avance']) }}%"></div><div class="p" title="Lo que debería llevar a hoy" style="left: calc({{ min(100, $t['plazo']) }}% - 1px)"></div></div>
                            </div>
                            <div>
                                <div style="font-size: 12px; margin-bottom: 5px">{{ $t['val'] }}</div>
                                <div class="tq-vz-tira">@foreach ($V::FASES as $i => $nombre)<span title="{{ $nombre }}" data-f="{{ $i <= $t['hechas'] ? 'hecho' : ($i === $t['hechas'] + 1 ? 'ejec' : 'falta') }}"></span>@endforeach</div>
                                <div style="display: flex; justify-content: space-between; gap: 8px; margin-top: 5px; font-size: 12px">
                                    <span style="color: #0E7490; font-weight: 600">{{ $t['hechas'] >= 4 ? 'Cobrada' : 'En curso: '.$V::FASES[$t['hechas'] + 1] }}</span>
                                    <span style="color: var(--pf-suave)">paso {{ min(5, $t['hechas'] + 2) }} de 5</span>
                                </div>
                            </div>
                            <div class="tq-vz-paso" style="--pb: {{ $pb }}; --pd: {{ $pd }}">{{ $t['paso'] }}</div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        @php $r = $ficha['r']; [$ritmoNombre, $ritmoColor] = $V::RITMOS[$r['ritmo']]; @endphp
        <div class="tq-vz" style="display: flex; flex-direction: column; gap: 16px">
            <div style="display: flex; flex-wrap: wrap; gap: 16px">
                <section class="tq-pf-caja" style="flex: 1 1 520px; padding: 16px 20px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 20px">
                    <div class="tq-vz-cifras" style="display: contents">
                        <div style="padding: 0"><small>Monto del contrato</small><b>{{ $soles($ficha['monto']) }}</b><em>con IGV</em></div>
                        <div style="padding: 0"><small>Valorizado</small><b>{{ $soles($ficha['valorizado']) }}</b><em>{{ $pct($r['avance']) }} % · faltan {{ $soles($ficha['faltan']) }}</em></div>
                        <div style="padding: 0"><small>Adelanto directo</small><b>{{ $soles($ficha['adelanto']) }}</b><em>@if (bccomp($ficha['adelanto'], '0', 2) > 0)por amortizar <b>{{ $soles($ficha['porAmortizar']) }}</b>{{ $ficha['fianza'] ? ' · carta fianza vence el '.$F::fechaCorta($ficha['fianza']) : '' }}@else sin adelanto @endif</em></div>
                        <div style="padding: 0"><small>Cobrado</small><b>{{ $soles($ficha['cobrado']) }}</b><em>{{ $ficha['nCobradas'] }} de {{ $ficha['nVals'] }} {{ $ficha['nVals'] === 1 ? 'valorización' : 'valorizaciones' }}</em></div>
                    </div>
                </section>
                <section class="tq-pf-caja" style="flex: 1 1 420px; padding: 16px 20px">
                    <div style="display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 4px">
                        <h2 style="margin: 0; font-size: 15px; font-weight: 600">Avance frente al plazo</h2>
                        <span style="font-size: 13px; font-weight: 600; color: {{ $ritmoColor }}">{{ $r['ritmo'] === 'a_tiempo' ? 'A tiempo' : $ritmoNombre.' '.$pct($r['puntos']).' puntos' }}</span>
                    </div>
                    <div style="display: flex; gap: 14px; font-size: 12px; color: var(--pf-suave); margin-bottom: 10px">
                        <span style="display: inline-flex; align-items: center; gap: 6px"><span style="width: 10px; height: 10px; border-radius: 3px; background: var(--vz-falta); border: 1px solid var(--pf-borde)"></span>Debería llevar</span>
                        <span style="display: inline-flex; align-items: center; gap: 6px"><span style="width: 10px; height: 10px; border-radius: 3px; background: #0891B2"></span>Lleva</span>
                    </div>
                    <div class="tq-vz-curva">
                        @foreach ($ficha['curva'] as $k)
                            <div class="col">
                                <div class="bs">
                                    <span title="{{ $k['mes'] }}: debería llevar {{ $pct($k['plan']) }} %" style="height: {{ max(2, $k['plan']) }}%; background: var(--vz-falta)"></span>
                                    @if ($k['real'] !== null)
                                        <span title="{{ $k['mes'] }}: lleva {{ $pct($k['real']) }} %" style="height: {{ max(2, $k['real']) }}%; background: {{ $k['real'] + 2 >= $k['plan'] ? '#0891B2' : '#E07A6E' }}"></span>
                                    @endif
                                </div>
                                <small>{{ $k['mes'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <h2 style="margin: 4px 0 0; font-size: 16px; font-weight: 600">Valorizaciones, mes a mes</h2>
            @forelse ($ficha['vals'] as $i => $v)
                @php [$pb, $pd] = $tonos[$v['tono']]; @endphp
                <details class="tq-pf-caja tq-vz-val" wire:key="val-{{ $v['id'] }}" @if ($i === 0) open @endif>
                    <summary>
                        <div><div style="font-weight: 650">{{ $v['nombre'] }}</div><div style="font-size: 12px; color: var(--pf-suave)">avance del mes {{ $pct($v['pct']) }} % · acumulado {{ $pct($v['acum']) }} %</div></div>
                        <div>
                            <div class="tq-vz-tira">@foreach ($V::FASES as $j => $nombre)<span title="{{ $nombre }}" data-f="{{ $j <= $v['hechas'] ? 'hecho' : ($j === $v['hechas'] + 1 ? 'ejec' : 'falta') }}"></span>@endforeach</div>
                            <div style="font-size: 12px; margin-top: 5px; display: flex; gap: 6px; align-items: flex-start"><span style="width: 7px; height: 7px; border-radius: 50%; margin-top: 5px; flex: none; background: {{ $pd }}"></span><span>{{ $v['paso'] }}</span></div>
                        </div>
                        <div style="text-align: right"><div style="font-size: 12px; color: var(--pf-suave)">Neto a facturar</div><div style="font-weight: 700; font-variant-numeric: tabular-nums">{{ $soles($v['neto']) }}</div></div>
                    </summary>
                    <div class="dentro">
                        <div>
                            <div class="tq-vz-h">Avance por partida</div>
                            <div class="tq-vz-p cab"><span>Partida</span><span>Precio</span><span>Antes</span><span>Este mes</span><span>Monto</span></div>
                            @forelse ($v['partidas'] as $p)
                                <div class="tq-vz-p"><span>{{ $p['nombre'] }}</span><span>{{ $soles($p['precio']) }}</span><span>{{ $pct($p['antes']) }} %</span><span>{{ $pct($p['mes']) }} %</span><span>{{ $soles($p['monto']) }}</span></div>
                            @empty
                                <div style="font-size: 13px; color: var(--pf-suave); padding: 8px 0">Sin avance cargado todavía.</div>
                            @endforelse
                        </div>
                        <div>
                            <div class="tq-vz-h">Del avance al neto</div>
                            @foreach ($v['escalera'] as [$concepto, $monto, $signo])
                                <div @class(['tq-vz-e', 'total' => false])><span>{{ $concepto }}</span><span style="color: {{ $signo === '−' ? '#B4352B' : 'inherit' }}">{{ in_array($signo, ['+', '−'], true) ? $signo.' ' : '' }}{{ $soles(ltrim($monto, '-')) }}</span></div>
                            @endforeach
                            <div class="tq-vz-e total"><span>Neto a facturar (con IGV)</span><span>{{ $soles($v['neto']) }}</span></div>
                            <div class="tq-vz-acc">
                                @if ($v['estado'] === 'borrador' && $puede)
                                    <button type="button" class="si" wire:click="mountAction('presentar', { id: {{ $v['id'] }} })">Presentar a la entidad</button>
                                @elseif ($v['estado'] === 'presentada' && $puede)
                                    <button type="button" class="si" wire:click="mountAction('aprobar', { id: {{ $v['id'] }} })">La entidad la aprobó</button>
                                @elseif ($v['estado'] === 'aprobada')
                                    <a class="si" href="{{ url('/facturas-emitidas') }}" wire:navigate>Ir a facturarla</a>
                                @elseif ($v['factura'] !== null)
                                    <a class="no" href="{{ url('/factura/'.$v['factura']->id) }}" wire:navigate>Ver la factura {{ $v['factura']->serie_numero }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </details>
            @empty
                <div class="tq-pf-caja" style="padding: 28px; text-align: center; color: var(--pf-suave)">Sin valorizaciones todavía: arma la primera con «+ Valorización».</div>
            @endforelse
        </div>
    @endif
    <x-filament-actions::modals />
</x-filament-panels::page>
