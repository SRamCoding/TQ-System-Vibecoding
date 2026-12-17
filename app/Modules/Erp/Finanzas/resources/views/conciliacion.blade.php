{{--
    Observación 26.6 (MV-244, lienzo `cobranzas/Conciliacion.dc.html`): las cuentas y los filtros a la izquierda; la fila
    de arranque (buscador y «Subir estado de cuenta»); la franja banco · sistema · diferencia (verde al llegar a cero); y
    cada movimiento del banco con su pareja en tres bloques: Coinciden, Para revisar y Sin pareja.
--}}
@php
    $d = $this->datos();
    $puede = $this->puede();
    $soles = fn ($m) => ((float) $m < 0 ? '− ' : '').'S/ '.number_format(abs((float) $m), 2);
    $cero = bccomp($d['diferencia'], '0', 2) === 0;
    $G = [
        'coinciden' => ['Coinciden', 'monto y glosa iguales', '#16A34A'],
        'revisar' => ['Para revisar', 'se parecen, pero no son iguales', '#D97706'],
        'sin' => ['Sin pareja', 'no hay nada en el sistema: decide qué es', '#C2362B'],
    ];
    $sub = function (string $c, int $n): string {
        $tipo = str_contains($c, 'detracciones') ? 'detracciones' : 'cuenta corriente';

        return $tipo.' · '.($n === 0 ? 'al día' : $n.' por conciliar');
    };
    $u = $d['ultimo'];
    $dias = $u === null ? [] : array_values(array_unique(array_map(fn ($x) => $x->day, $u['dias'])));
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-cb-cuenta { all: unset; box-sizing: border-box; display: flex; width: 100%; flex-direction: column; gap: 1px; padding: 9px 10px; border-radius: 8px; cursor: pointer; }
        .tq-cb-cuenta:hover { background: color-mix(in oklab, #0891B2 9%, transparent); }
        .tq-cb-cuenta[aria-pressed="true"] { background: color-mix(in oklab, #0891B2 13%, transparent); }
        .tq-cb-cuenta b { font-weight: 500; font-size: 14px; }
        .tq-cb-cuenta[aria-pressed="true"] b { font-weight: 600; color: #0E7490; }
        .dark .tq-cb-cuenta[aria-pressed="true"] b { color: #67E8F9; }
        .tq-cb-cuenta small { font-size: 12px; color: var(--pf-suave); }
        .tq-cb-saldo { display: flex; flex-wrap: wrap; gap: 24px; align-items: center; padding: 16px 20px; }
        .tq-cb-saldo > div { flex: 1 1 180px; }
        .tq-cb-saldo small { display: block; font-size: 12px; color: var(--pf-suave); }
        .tq-cb-saldo b { display: block; font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-cb-dif { flex: 1 1 220px !important; border-radius: 12px; padding: 10px 14px; background: var(--tq-ambar-fondo, #FFF8EB); }
        .tq-cb-dif b { color: #92400E; }
        .tq-cb-dif[data-cero] { background: #F2FAF5; }
        .tq-cb-dif[data-cero] b { color: #166534; }
        .dark .tq-cb-dif { background: rgb(217 119 6 / .16); }
        .dark .tq-cb-dif b { color: #FCD34D; }
        .dark .tq-cb-dif[data-cero] { background: rgb(22 163 74 / .16); }
        .dark .tq-cb-dif[data-cero] b { color: #86EFAC; }
        .tq-cb-dif small, .tq-cb-dif em { color: var(--pf-texto); font-style: normal; font-size: 12px; display: block; }
        .tq-cb-bloque { display: flex; flex-direction: column; gap: 8px; }
        .tq-cb-bloque > header { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .tq-cb-bloque > header .p { width: 10px; height: 10px; border-radius: 50%; }
        .tq-cb-bloque > header h2 { margin: 0; font-size: 15px; font-weight: 600; }
        .tq-cb-bloque > header span { font-size: 13px; color: var(--pf-suave); }
        .tq-cb-mov { display: grid; grid-template-columns: minmax(0, 1fr) 36px minmax(0, 1.15fr) auto; gap: 12px; align-items: center; background: var(--pf-sup); border: 1px solid var(--b, var(--pf-borde)); border-radius: 12px; padding: 12px 14px; }
        @media (max-width: 900px) { .tq-cb-mov { grid-template-columns: 1fr; } .tq-cb-mov .fl { display: none; } }
        .tq-cb-mov small { display: block; font-size: 11px; color: var(--pf-suave); }
        .tq-cb-mov .glosa { font-size: 13px; font-family: ui-monospace, Menlo, Consolas, monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .tq-cb-mov .monto { font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-cb-par { min-width: 0; border-radius: 10px; padding: 8px 10px; background: var(--pb); }
        .dark .tq-cb-par { background: color-mix(in oklab, var(--pc) 14%, transparent); }
        .tq-cb-par b { display: block; font-size: 13px; font-weight: 600; }
        .tq-cb-par em { display: block; font-size: 12px; font-style: normal; color: var(--pf-texto); opacity: .85; }
        .tq-cb-acc { display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end; }
        .tq-cb-acc button { all: unset; box-sizing: border-box; cursor: pointer; font-size: 13px; border-radius: 9px; padding: 0 12px; min-height: 36px; display: inline-flex; align-items: center; border: 1px solid var(--pf-borde); color: var(--pf-texto); background: var(--pf-sup); }
        .tq-cb-acc button:hover { background: color-mix(in oklab, #0891B2 9%, var(--pf-sup)); }
        .tq-cb-acc button.si { font-weight: 600; color: #0E7490; border-color: #0891B2; }
        .dark .tq-cb-acc button.si { color: #67E8F9; }
        .tq-cb-ok { font-size: 12px; font-weight: 600; color: #166534; background: #F2FAF5; border-radius: 99px; padding: 4px 10px; }
        .dark .tq-cb-ok { color: #86EFAC; background: rgb(22 163 74 / .16); }
        .tq-cb-todos { all: unset; box-sizing: border-box; cursor: pointer; margin-left: auto; font-size: 13px; font-weight: 600; background: #01006F; color: #fff; border-radius: 9px; padding: 0 14px; min-height: 38px; display: inline-flex; align-items: center; }
        .tq-cb-todos:hover { background: #0E7490; }
    </style>

    <div class="tq-pf">
        <aside class="tq-pf-lado" aria-label="Filtros">
            <nav class="tq-pf-caja" aria-label="Cuenta" style="padding: 8px">
                @foreach ($d['cuentas'] as $c)
                    <button type="button" class="tq-cb-cuenta" aria-pressed="{{ $this->cuenta === $c['nombre'] ? 'true' : 'false' }}" wire:click="elegirCuenta(@js($c['nombre']))">
                        <b>{{ str_replace(' · cuenta corriente', '', str_replace(' · detracciones', '', $c['nombre'])) }}</b>
                        <small>{{ $sub($c['nombre'], $c['n']) }}</small>
                    </button>
                @endforeach
            </nav>
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Movimientos</h3>
                    @foreach ($G as $clave => [$nombre, , $punto])
                        <label @class(['tq-pf-op', 'tq-cero' => $d['grupos'][$clave] === 0])><x-filament::input.checkbox wire:model.live="grupos" value="{{ $clave }}" /><span class="p" style="background: {{ $punto }}"></span><span class="t">{{ $nombre }}</span><span class="n">{{ $d['grupos'][$clave] }}</span></label>
                    @endforeach
                </div>
                <div>
                    <h3>Tipo</h3>
                    <label @class(['tq-pf-op', 'tq-cero' => $d['tipos']['entradas'] === 0])><x-filament::input.checkbox wire:model.live="tipos" value="entradas" /><span class="t">Entradas (abonos)</span><span class="n">{{ $d['tipos']['entradas'] }}</span></label>
                    <label @class(['tq-pf-op', 'tq-cero' => $d['tipos']['salidas'] === 0])><x-filament::input.checkbox wire:model.live="tipos" value="salidas" /><span class="t">Salidas (cargos)</span><span class="n">{{ $d['tipos']['salidas'] }}</span></label>
                </div>
            </div>
        </aside>

        <div class="tq-pf-centro">
            <div class="tq-pf-barra tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar en la glosa, monto, cliente o proveedor" aria-label="Buscar en la glosa, monto, cliente o proveedor" /></x-filament::input.wrapper>
                @include('nucleo::filament.arranque.botones')
            </div>

            <section class="tq-pf-caja tq-cb-saldo" aria-label="Saldo">
                <div><small>Según el banco{{ $d['bancoFecha'] ? ' · '.$d['bancoFecha'] : '' }}</small><b>{{ $d['banco'] === null ? '—' : $soles($d['banco']) }}</b></div>
                <div><small>Según el sistema</small><b>{{ $d['sistema'] === null ? '—' : $soles($d['sistema']) }}</b></div>
                <div class="tq-cb-dif" @if ($cero) data-cero @endif>
                    <small>Diferencia</small><b>{{ $soles($d['diferencia']) }}</b>
                    <em>{{ $cero ? 'Cuadrado: el banco y el sistema dicen lo mismo' : $d['porConciliar'].' '.($d['porConciliar'] === 1 ? 'movimiento' : 'movimientos').' por conciliar' }}</em>
                </div>
                <div style="flex: 1 1 100%; font-size: 12px; color: var(--pf-suave)">
                    @if ($u === null)
                        Todavía no se subió un estado de cuenta de esta cuenta.
                    @else
                        Estado de cuenta subido {{ $u['cuando']->isSameDay(\App\Modules\Nucleo\Tiempo\Calendario::hoy()) ? 'hoy' : 'el '.\App\Modules\Erp\Finanzas\Services\FacturasEmitidasService::fechaCorta($u['cuando']) }} a las {{ $u['cuando']->format('G:i') }}
                        · {{ $u['n'] }} {{ $u['n'] === 1 ? 'movimiento' : 'movimientos' }}{{ $dias === [] ? '' : ' del '.implode(' y ', $dias).' de '.\App\Modules\Erp\Finanzas\Services\FacturasEmitidasService::mes(end($u['dias'])) }}
                    @endif
                </div>
            </section>

            @if ($d['movs'] === [])
                <div class="tq-pf-caja" style="padding: 28px; text-align: center; color: var(--pf-suave)">
                    {{ $d['porConciliar'] === 0 ? 'Todo conciliado en esta cuenta. Sube el siguiente estado de cuenta cuando llegue.' : 'Ningún movimiento con esos filtros.' }}
                </div>
            @endif

            @foreach ($G as $clave => [$titulo, $nota, $punto])
                @php
                    $movs = array_values(array_filter($d['movs'], fn ($m) => $m['grupo'] === $clave));
                    $pend = array_values(array_filter($movs, fn ($m) => ! $m['hecho'] && $m['conPareja']));
                    $fondo = ['coinciden' => '#F2FAF5', 'revisar' => '#FFF8EB', 'sin' => '#FEF5F4'][$clave];
                    $borde = ['coinciden' => 'var(--pf-borde)', 'revisar' => 'rgb(217 119 6 / .45)', 'sin' => 'rgb(194 54 43 / .35)'][$clave];
                @endphp
                @continue($movs === [])
                <section class="tq-cb-bloque" aria-label="{{ $titulo }}">
                    <header>
                        <span class="p" style="background: {{ $punto }}"></span>
                        <h2>{{ $titulo }}</h2>
                        <span>{{ count($movs) }} · {{ $nota }}</span>
                        @if ($clave === 'coinciden' && $puede && count($pend) > 1)
                            <button type="button" class="tq-cb-todos" wire:click="confirmarTodos" wire:confirm="¿Concilias los {{ count($pend) }} movimientos que coinciden?">Confirmar los {{ count($pend) }}</button>
                        @endif
                    </header>
                    @foreach ($movs as $m)
                        <div class="tq-cb-mov" wire:key="mov-{{ $m['id'] }}" style="--b: {{ $m['hecho'] ? 'rgb(22 163 74 / .35)' : $borde }}">
                            <div style="min-width: 0">
                                <small>Banco · {{ $m['fecha'] }}</small>
                                <div class="glosa" title="{{ $m['glosa'] }}">{{ $m['glosa'] }}</div>
                                <div class="monto" style="color: {{ $m['entrada'] ? '#166534' : '#B4352B' }}">{{ $soles($m['monto']) }}</div>
                            </div>
                            <div class="fl" style="display: grid; place-items: center"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="{{ $punto }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"></path></svg></div>
                            <div class="tq-cb-par" style="--pb: {{ $m['hecho'] ? '#F2FAF5' : $fondo }}; --pc: {{ $m['hecho'] ? '#16A34A' : $punto }}">
                                <small>{{ $m['titulo'] }}</small>
                                <b>{{ $m['par'] }}</b>
                                @if ($m['porque'] !== '')
                                    <em>{{ $m['porque'] }}</em>
                                @endif
                            </div>
                            <div class="tq-cb-acc">
                                @if ($m['hecho'])
                                    <span class="tq-cb-ok">✓ Conciliado</span>
                                @elseif ($puede)
                                    @if ($clave === 'sin' && $m['entrada'])
                                        <button type="button" class="si" wire:click="mountAction('asignar', { linea: {{ $m['id'] }}, entrada: true })">Buscar factura</button>
                                        <button type="button" wire:click="mountAction('saldo', { linea: {{ $m['id'] }} })">Saldo a favor</button>
                                    @elseif ($clave === 'sin')
                                        <button type="button" class="si" wire:click="mountAction('gasto', { linea: {{ $m['id'] }} })">Registrar</button>
                                        <button type="button" wire:click="mountAction('asignar', { linea: {{ $m['id'] }}, entrada: false })">Es un pago</button>
                                    @else
                                        <button type="button" class="si" wire:click="confirmar({{ $m['id'] }})">{{ $clave === 'revisar' && str_starts_with($m['par'], 'Cobro parcial') ? 'Es este cobro parcial' : ($clave === 'revisar' ? 'Es este' : 'Confirmar') }}</button>
                                        <button type="button" wire:click="mountAction('asignar', { linea: {{ $m['id'] }}, entrada: {{ $m['entrada'] ? 'true' : 'false' }} })">{{ $clave === 'revisar' ? 'Elegir otro' : 'Cambiar' }}</button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
