{{--
    Observación 10.2 (lienzo `abastecer/Main.dc.html`, MV-109): el cuadro comparativo. Una tarjeta por proveedor (las
    ofertas que llegaron por su enlace o a mano, y las solicitudes pendientes con su vencimiento), con «Mejor precio»,
    «Mejor entrega» y la recomendada; al lado, el último precio pagado de cada ítem y si las ofertas son normales.
--}}
@php
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $puedeComprar = \App\Modules\Erp\Compras\Filament\Compras::puede(\App\Modules\Erp\Compras\Services\ComprasService::PERMISO_COMPRAR);
    $fecha = fn ($f) => str_replace('.', '', \Carbon\CarbonImmutable::parse($f)->locale('es')->translatedFormat('j M'));
@endphp
<style>
    .tq-cc { display: grid; grid-template-columns: minmax(0, 1fr) 17rem; gap: 16px; align-items: start; }
    @media (max-width: 1100px) { .tq-cc { grid-template-columns: 1fr; } }
    .tq-cc-ofertas { display: grid; grid-template-columns: repeat(auto-fill, minmax(14.5rem, 1fr)); gap: 12px; }
    .tq-cc-card { border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 14px; background: var(--tq-superficie, white); display: flex; flex-direction: column; gap: 8px; }
    .dark .tq-cc-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
    .tq-cc-card.elegida { border-color: var(--success-500); box-shadow: inset 0 0 0 1px var(--success-500); }
    .tq-cc-card.pendiente { border-style: dashed; }
    .tq-cc-fila { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; }
    .tq-cc-fila span:first-child { color: var(--gray-500); }
    .tq-cc-fila span:last-child { font-variant-numeric: tabular-nums; font-weight: 600; text-align: end; }
    .tq-cc-tag { display: inline-block; font-size: 11px; font-weight: 600; border-radius: 6px; padding: 1px 7px; }
    .tq-cc-lado { border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; padding: 14px; font-size: 13px; background: var(--tq-superficie, white); }
    .dark .tq-cc-lado { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
</style>
@foreach ($cuadros as $d)
    @php
        $cuadro = $d['cuadro'];
        $abierto = $cuadro->estado === 'abierto';
        $unGrupo = count($d['grupos']) === 1;
        $primero = $unGrupo ? array_values($d['grupos'])[0] : null;
        $respondieron = count(array_filter($d['solicitudes'], fn ($s) => $s['cotizacion_id'] !== null));
    @endphp
    <div class="mb-6" style="display: flex; flex-direction: column; gap: 12px">
        <div style="display: flex; align-items: flex-start; gap: 12px; flex-wrap: wrap">
            <div style="flex: 1; min-width: 16rem">
                <div style="font-weight: 700">{{ $cuadro->codigo }} · {{ $unGrupo ? $primero['descripcion'].' · '.$n($primero['cantidad']).' '.$primero['unidad'] : count($d['grupos']).' ítems' }}
                    <span class="tq-cc-tag" style="margin-inline-start: 6px; background: {{ $abierto ? 'color-mix(in oklab, var(--primary-500) 12%, transparent)' : 'color-mix(in oklab, var(--success-500) 14%, transparent)' }}">{{ $abierto ? 'abierto' : 'adjudicado' }}</span></div>
                <div style="font-size: 13px; color: var(--gray-500)">para {{ collect($d['requerimientos'])->map(fn ($r) => $r['codigo'].' ('.($r['nombre'] ?? 'Almacén Central').')')->join(' y ') }}</div>
                @if ($d['solicitudes'] !== [])
                    <div style="font-size: 13px; margin-top: 2px">Solicitud enviada el {{ $fecha($d['solicitudes'][0]['enviada_at']) }} a {{ count($d['solicitudes']) }} {{ count($d['solicitudes']) === 1 ? 'proveedor' : 'proveedores' }} · {{ $respondieron }} {{ $respondieron === 1 ? 'respondió' : 'respondieron' }}</div>
                @endif
            </div>
            @if ($abierto && $puedeComprar)
                <x-filament::button size="sm" color="gray" icon="heroicon-o-paper-airplane" wire:click="mountAction('pedirOfertas')">{{ $d['solicitudes'] === [] ? 'Pedir ofertas' : '+ Pedir a otro proveedor' }}</x-filament::button>
            @endif
        </div>

        <div class="tq-cc">
            <div class="tq-cc-ofertas">
                @foreach ($d['ofertas'] as $o)
                    @php $cal = $o['calificacion']; @endphp
                    <div @class(['tq-cc-card', 'elegida' => $o['elegida']])>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap">
                            @if ($o['mejor_precio'] && count($d['ofertas']) > 1)<span class="tq-cc-tag" style="background: color-mix(in oklab, #1F9D6B 16%, transparent); color: {{ $tono('#17785A') }}">Mejor precio</span>@endif
                            @if ($o['mejor_entrega'])<span class="tq-cc-tag" style="background: color-mix(in oklab, #3A78B5 16%, transparent); color: {{ $tono('#2C5F92') }}">Mejor entrega</span>@endif
                            @if ($o['recomendada'] && $abierto)<span class="tq-cc-tag" style="background: color-mix(in oklab, #E7B416 22%, transparent); color: {{ $tono('#8A6100') }}">Recomendada</span>@endif
                            @if ($o['elegida'])<span class="tq-cc-tag" style="background: color-mix(in oklab, var(--success-500) 16%, transparent)">Elegida</span>@endif
                        </div>
                        <div style="font-weight: 700; line-height: 1.25">{{ $o['proveedor'] }}</div>
                        <div style="font-size: 12px; color: var(--gray-500)"><span style="font-family: ui-monospace, monospace">{{ $o['codigo'] }}</span> · {{ $o['por_enlace'] ? 'respondió' : 'cargada a mano' }}{{ $o['respondida'] ? ' · '.$fecha($o['respondida']) : '' }}</div>
                        @if ($unGrupo)
                            @php $clave = array_key_first($d['grupos']); $p = $o['precios'][$clave]; $dv = $p === null ? null : app(\App\Modules\Erp\Compras\Services\PreciosService::class)->desvio($p, $d['ultimos'][$clave]['ultimo']['precio'] ?? null); @endphp
                            <div class="tq-cc-fila"><span>Precio unitario</span><span>{{ $p === null ? '—' : $soles($p) }}</span></div>
                            @if ($dv !== null && app(\App\Modules\Erp\Compras\Services\PreciosService::class)->alerta($dv))
                                <div style="font-size: 12px; color: {{ $tono('#D9534A') }}">{{ (float) $dv > 0 ? $dv.' % más' : ltrim($dv, '-').' % menos' }} que el último precio</div>
                            @endif
                        @else
                            @foreach ($d['grupos'] as $clave => $g)
                                <div class="tq-cc-fila"><span>{{ \Illuminate\Support\Str::limit($g['descripcion'], 26) }}</span><span>{{ $o['precios'][$clave] === null ? '—' : $soles($o['precios'][$clave]) }}</span></div>
                            @endforeach
                        @endif
                        <div class="tq-cc-fila"><span>Total{{ $unGrupo ? ' ('.$n($primero['cantidad']).' '.$primero['unidad'].')' : '' }}</span><span>{{ $soles($o['total']) }}</span></div>
                        <div class="tq-cc-fila"><span>Entrega</span><span>{{ $o['plazo'] }} días</span></div>
                        <div class="tq-cc-fila"><span>Pago</span><span>{{ $o['forma_pago'] }}</span></div>
                        <div class="tq-cc-fila"><span>Calificación</span><span style="color: #D9A21B; letter-spacing: 1px">{{ \App\Modules\Erp\Compras\Services\ProveedoresService::dibujo($cal['estrellas']) }}</span></div>
                        <div class="tq-cc-fila"><span>Entregó a tiempo</span><span>{{ $cal['a_tiempo'] === null ? '—' : $cal['a_tiempo'].' %' }}</span></div>
                        <div class="tq-cc-fila"><span>Devoluciones por fallas</span><span>{{ $cal['devoluciones'] }}</span></div>
                        @if ($o['condiciones'])<div style="font-size: 12px; color: var(--gray-500)">{{ $o['condiciones'] }}</div>@endif
                        @if ($abierto && $puedeComprar)
                            <x-filament::button size="sm" :color="$o['recomendada'] ? 'primary' : 'gray'" wire:click="mountAction('adjudicar', { cotizacion: {{ $o['id'] }} })" style="margin-top: 4px">Adjudicar</x-filament::button>
                        @endif
                    </div>
                @endforeach

                @foreach ($d['pendientes'] as $s)
                    @php $cal = app(\App\Modules\Erp\Compras\Services\ProveedoresService::class)->calificacion((int) $s['proveedor_party_id']); @endphp
                    <div class="tq-cc-card pendiente" x-data="{ copiado: false }">
                        <div style="font-weight: 700; line-height: 1.25">{{ $s['razon_social'] }}</div>
                        <div style="font-size: 12px; color: {{ $s['vencida'] ? $tono('#D9534A') : $tono('#9A6A0E') }}">{{ $s['vencida'] ? 'Venció el '.$fecha($s['vence_at']).' sin responder' : 'Pendiente · vence '.$fecha($s['vence_at']) }}{{ $s['recordada_at'] ? ' · recordado '.$fecha($s['recordada_at']) : '' }}</div>
                        <div class="tq-cc-fila"><span>Precio unitario</span><span>S/ —</span></div>
                        <div class="tq-cc-fila"><span>Entrega</span><span>—</span></div>
                        <div class="tq-cc-fila"><span>Calificación</span><span style="color: #D9A21B; letter-spacing: 1px">{{ \App\Modules\Erp\Compras\Services\ProveedoresService::dibujo($cal['estrellas']) }}</span></div>
                        <div class="tq-cc-fila"><span>Entregó a tiempo</span><span>{{ $cal['a_tiempo'] === null ? '—' : $cal['a_tiempo'].' %' }}</span></div>
                        <div class="tq-cc-fila"><span>Devoluciones por fallas</span><span>{{ $cal['devoluciones'] }}</span></div>
                        @if ($abierto && $puedeComprar)
                            <div style="display: flex; gap: 6px; margin-top: 4px; flex-wrap: wrap">
                                <x-filament::button size="sm" color="gray" icon="heroicon-o-link" x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($s['enlace']) }}); copiado = true; setTimeout(() => copiado = false, 2000)">
                                    <span x-text="copiado ? 'Copiado' : 'Copiar enlace'"></span>
                                </x-filament::button>
                                <x-filament::button size="sm" color="gray" wire:click="mountAction('recordar', { solicitud: {{ $s['id'] }} })">Recordar</x-filament::button>
                            </div>
                        @endif
                    </div>
                @endforeach

                @if ($d['ofertas'] === [] && $d['pendientes'] === [])
                    <p class="text-sm text-gray-500">Todavía no hay ofertas: usa «Pedir ofertas» para mandar el enlace a los proveedores, o «Agregar oferta de proveedor» si te la dieron por otro lado.</p>
                @endif
            </div>

            <aside class="tq-cc-lado">
                <div style="font-weight: 700; margin-bottom: 8px">Último precio pagado</div>
                @foreach ($d['grupos'] as $clave => $g)
                    @php $u = $d['ultimos'][$clave] ?? null; @endphp
                    @if (! $unGrupo)<div style="font-weight: 600; margin-top: 8px">{{ $g['descripcion'] }}</div>@endif
                    @if ($u === null || $u['ultimo'] === null)
                        <div style="color: var(--gray-500)">Nunca se compró.</div>
                    @else
                        <div style="font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums">{{ $soles($u['ultimo']['precio']) }}</div>
                        <div style="color: var(--gray-500)">{{ $fecha($u['ultimo']['fecha']) }} · {{ $u['ultimo']['proveedor'] }} · {{ $u['ultimo']['orden'] }}</div>
                        @foreach ($u['historial'] as $h)
                            <div style="display: flex; justify-content: space-between; gap: 8px; margin-top: 4px"><span style="color: var(--gray-500)">{{ str_replace('.', '', $h['fecha']->locale('es')->translatedFormat('M')) }} · {{ \Illuminate\Support\Str::limit($h['proveedor'], 22) }}</span><span style="font-variant-numeric: tabular-nums">{{ $soles($h['precio']) }}</span></div>
                        @endforeach
                    @endif
                @endforeach
                @if ($d['normal'] !== null)
                    <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--tq-borde, var(--gray-200)); color: {{ $d['normal']['ok'] ? 'inherit' : $tono('#D9534A') }}">
                        @if ($d['normal']['ok'])
                            Las ofertas de hoy están dentro de lo normal (±{{ $d['normal']['rango'] }} %).
                        @else
                            {{ $d['normal']['max']['proveedor'] }} ofrece {{ $d['normal']['max']['item'] }} {{ ltrim($d['normal']['max']['desvio'], '-') }} % {{ (float) $d['normal']['max']['desvio'] > 0 ? 'sobre' : 'bajo' }} el último precio.
                        @endif
                    </div>
                @endif
                <div style="margin-top: 10px; font-size: 12px; color: var(--gray-500)">La recomendación pondera precio, entrega y calificación; adjudicar a otro sigue pidiendo motivo.</div>
            </aside>
        </div>
        @if ($cuadro->motivo)
            <p class="text-sm"><span class="font-semibold">Motivo:</span> {{ $cuadro->motivo }}</p>
        @endif
    </div>
@endforeach
