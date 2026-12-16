{{--
    Observación 24.3 (MV-209, lienzo `acuerdos-precio/AcuerdosPrecio.dc.html`): los acuerdos de precio con filtros a la
    izquierda, una franja de resumen y una tarjeta por acuerdo, de tres en fila: ítem y proveedor, estado, precio pactado,
    cuánto menos es que el promedio de compra (MV-216), vigencia como barra con lo que queda, cuánto se usó y los botones Renovar y Terminar. Reemplaza la tabla de MV-109.
--}}
@php
    $S = \App\Modules\Erp\Compras\Services\PortadaAcuerdosService::class;
    $d = $this->datos();
    $r = $d['resumen'];
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $tonos = ['vigente' => 'verde', 'vence_pronto' => 'ambar', 'por_empezar' => 'azul', 'vencido' => 'coral', 'terminado' => ''];
    $puntos = ['' => 'var(--pf-acento)', 'vigente' => '#16A34A', 'vence_pronto' => '#D97706', 'por_empezar' => '#6B8DE3', 'vencido' => '#E0614F', 'terminado' => '#9CA3AF'];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-acu { padding: 16px; display: flex; flex-direction: column; gap: 12px; transition: transform .15s, box-shadow .15s; }
        .tq-acu:hover { box-shadow: 0 8px 24px color-mix(in oklab, var(--pf-acento) 14%, transparent); transform: translateY(-2px); }
        .tq-acu[data-estado="terminado"] { opacity: .7; }
        .tq-acu-cab { display: flex; gap: 10px; align-items: flex-start; }
        .tq-acu-item { font-size: 16px; font-weight: 650; line-height: 1.25; overflow-wrap: anywhere; }
        .tq-acu-chico { font-size: 12px; color: var(--pf-suave); }
        .tq-acu-precio { font-size: 24px; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
        .tq-acu-ahorro { padding: 5px 9px; border-radius: 8px; font-size: 12px; font-weight: 500; background: var(--pf-fondo); color: var(--pf-suave); }
        .tq-acu-ahorro[data-ahorra] { background: var(--pf-verde-fondo); color: var(--pf-verde); }
        .tq-acu-vig { height: 6px; margin-top: 4px; border-radius: 99px; background: var(--pf-fondo); overflow: hidden; }
        .tq-acu-vig span { display: block; height: 100%; border-radius: 99px; background: #0891B2; }
        .tq-acu[data-estado="vence_pronto"] .tq-acu-vig span { background: #D97706; }
        .tq-acu[data-estado="vencido"] .tq-acu-vig span { background: #E0614F; }
        .tq-acu[data-estado="terminado"] .tq-acu-vig span { background: #9CA3AF; }
        .tq-acu-queda { margin-top: 4px; font-size: 12px; color: var(--pf-suave); }
        .tq-acu[data-estado="vence_pronto"] .tq-acu-queda { color: var(--pf-ambar); font-weight: 600; }
        .tq-acu[data-estado="vencido"] .tq-acu-queda { color: var(--pf-coral); font-weight: 600; }
        .tq-acu-pie { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding-top: 10px; border-top: 1px solid var(--pf-borde); font-size: 13px; color: var(--pf-suave); font-variant-numeric: tabular-nums; }
        .tq-acu-pie > :first-child { flex: 1; }
    </style>
    <div class="tq-pf">
        <aside class="tq-pf-lado" aria-label="Filtros">
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Estado</h3>
                    @foreach ($d['estados'] as $clave => $op)
                        <button type="button" class="tq-pf-op" aria-pressed="{{ $this->estado === $clave ? 'true' : 'false' }}" wire:click="$set('estado', '{{ $clave }}')"><span class="p" style="background: {{ $puntos[$clave] }}"></span><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></button>
                    @endforeach
                </div>
                @foreach ([['Proveedor', 'proveedores'], ['Línea de solución', 'lineas'], ['Avisos', 'avisos']] as [$titulo, $prop])
                    @continue($d[$prop] === [])
                    <div>
                        <h3>{{ $titulo }}</h3>
                        @foreach ($d[$prop] as $clave => $op)
                            <label @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0])><x-filament::input.checkbox wire:model.live="{{ $prop }}" value="{{ $clave }}" /><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></label>
                        @endforeach
                    </div>
                @endforeach
                @if ($d['conFiltros'])<x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>@endif
            </div>
        </aside>

        <div class="tq-pf-centro">
            <div class="tq-pf-barra tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar ítem o proveedor" aria-label="Buscar acuerdo" /></x-filament::input.wrapper>
                <x-filament::input.wrapper><x-filament::input.select wire:model.live="orden" aria-label="Ordenar">
                    @foreach ($S::ORDENES as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach
                </x-filament::input.select></x-filament::input.wrapper>
                @include('nucleo::filament.arranque.botones')
            </div>

            <section class="tq-pf-caja tq-pf-resumen" aria-label="Resumen de los acuerdos">
                <button type="button" class="grande" wire:click="mountAction('deDondeSale', { clave: 'ahorro' })">
                    <span class="v largo" @if ((float) $r['ahorro'] > 0) data-tono="verde" @endif>{{ $soles($r['ahorro']) }}</span>
                    <span class="f">Se ahorró este año comprando con acuerdos, frente al precio promedio de cada ítem</span>
                </button>
                <div class="chicas" style="flex-basis: 300px">
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'vigentes' })"><small>Vigentes</small><b>{{ $r['vigentes'] }} {{ $r['vigentes'] === 1 ? 'acuerdo' : 'acuerdos' }}</b><em>con {{ $r['proveedores'] }} {{ $r['proveedores'] === 1 ? 'proveedor' : 'proveedores' }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'comprado' })"><small>Comprado con acuerdos</small><b>{{ $soles($r['comprado']) }}</b><em>en {{ $r['ordenes'] }} {{ $r['ordenes'] === 1 ? 'orden' : 'órdenes' }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'vencen' })"><small>Vencen en 30 días</small><b @if ($r['vencen'] > 0) style="color: var(--pf-ambar)" @endif>{{ $r['vencen'] }}</b><em>{{ $r['vencen'] === 0 ? 'ninguno por ahora' : ($r['vencen'] === 1 ? 'conviene renovarlo' : 'conviene renovarlos') }}</em></button>
                </div>
            </section>

            @if ($d['pagina']['items'] === [])
                <div class="tq-pf-caja tq-pf-vacio">{{ $d['hay'] ? 'Ningún acuerdo con estos filtros.' : 'Todavía no hay acuerdos de precio.' }}</div>
            @else
                <div class="tq-pf-tres">
                    @foreach ($d['pagina']['items'] as $a)
                        <article class="tq-pf-caja tq-acu" data-estado="{{ $a['estado'] }}" wire:key="acu-{{ $a['id'] }}">
                            <div class="tq-acu-cab">
                                <div style="flex: 1; min-width: 0"><div class="tq-acu-item">{{ $a['item'] }}</div><div class="tq-acu-chico" style="margin-top: 2px">{{ $a['proveedor'] }}</div></div>
                                <span class="tq-pf-pastilla" data-tono="{{ $tonos[$a['estado']] }}">{{ $S::ESTADOS[$a['estado']] }}</span>
                            </div>
                            <div style="display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap" @if ($a['nota']) title="{{ $a['nota'] }}" @endif>
                                <span class="tq-acu-precio">{{ $soles($a['precio']) }}</span><span style="font-size: 13px" class="tq-pf-suave">por {{ $a['unidad'] }}</span>
                            </div>
                            @if ($a['promedio'] !== null)
                                @php
                                    $que = ($a['promedio']['de'] === 'compras' ? 'promedio de compra' : 'promedio de sus ofertas').' ('.str_replace(' ', "\u{00A0}", $soles($a['promedio']['precio'])).')';
                                    $pct = rtrim(rtrim(ltrim($a['menos'], '-'), '0'), '.');
                                @endphp
                                <div class="tq-acu-ahorro" @if ((float) $a['menos'] > 0) data-ahorra @endif>{{ (float) $a['menos'] > 0 ? "{$pct} % menos que el {$que}" : ((float) $a['menos'] < 0 ? "{$pct} % más que el {$que}: no está ahorrando" : "Igual al {$que}: no está ahorrando") }}</div>
                            @endif
                            <div>
                                <div class="tq-acu-chico" style="display: flex; justify-content: space-between"><span>Desde {{ $a['desde']->format('d/m/Y') }}</span><span>hasta {{ $a['hasta']->format('d/m/Y') }}</span></div>
                                <div class="tq-acu-vig" aria-hidden="true"><span style="width: {{ $a['pasado'] }}%"></span></div>
                                <div class="tq-acu-queda">{{ $a['queda'] }}{{ $a['renovado'] !== null && in_array($a['estado'], ['vence_pronto', 'vencido'], true) ? ' · ya renovado desde el '.$a['renovado'] : '' }}</div>
                            </div>
                            <div class="tq-acu-pie">
                                <span>{{ $a['usos'] === 0 ? 'Todavía sin usar' : 'Usado en '.$a['usos'].' '.($a['usos'] === 1 ? 'orden' : 'órdenes').' · '.$soles($a['monto']) }}</span>
                                @if ($d['puede'])
                                    @if (in_array($a['estado'], ['vence_pronto', 'vencido'], true) && $a['renovado'] === null)<x-filament::button size="xs" wire:click="mountAction('nuevo', { renovar: {{ $a['id'] }} })">Renovar</x-filament::button>@endif
                                    @if (in_array($a['estado'], ['vigente', 'vence_pronto', 'por_empezar'], true))<x-filament::button size="xs" color="gray" wire:click="mountAction('terminar', { acuerdo: {{ $a['id'] }} })">Terminar</x-filament::button>@endif
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pagina']['pie']])
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
