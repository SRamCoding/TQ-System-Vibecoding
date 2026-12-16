{{--
    Observaciones 23.6 y 23.7 (MV-205, MV-206): la ficha de una versión de la orden (lienzo `OrdenFicha.dc.html`). A la
    izquierda, sus versiones (la vigente y la que está por aprobar), «Comparar con la versión anterior» y las firmas de
    esa versión; al centro, el aviso de que la vigente sigue mandando, los datos, los cambios en chips («N cambios») y
    las líneas con lo de antes tachado y lo nuevo resaltado (nuevas en verde, quitadas tachadas) y cuánto sube o baja el
    total. Debajo, en la vigente, lo recibido y el seguimiento de la entrega.
--}}
@php
    $d = $this->datos();
    $o = $d['o'];
    $v = $d['v'];
    $c = $d['c'];
    $soles = fn ($m): string => 'S/ '.number_format((float) $m, 2);
    $num = fn ($n): string => \App\Modules\Erp\Compras\Services\VersionesOrdenService::numero((string) $n);
    $tonos = ['borrador' => 'gris', 'por_aprobar' => 'ambar', 'vigente' => 'acento', 'reemplazada' => 'gris'];
    $estadoVersion = ['borrador' => 'Borrador', 'por_aprobar' => 'Por aprobar', 'vigente' => 'Vigente', 'reemplazada' => 'Reemplazada'];
    $esVigente = $v->estado === 'vigente';
@endphp
<x-filament-panels::page>
    @include('compras::abastecer.estilos')
    <div class="tq-ab">
        <div class="tq-ab-cuerpo tq-ab-version">
            <aside class="tq-ab-col" aria-label="Versiones y firmas">
                <section class="tq-ab-caja" style="padding: 0.75rem">
                    <h3 class="tq-ab-suave" style="font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; margin: 0.2rem 0.3rem 0.5rem">Versiones</h3>
                    @foreach ($d['todas'] as $x)
                        <button type="button" class="tq-ab-version" aria-pressed="{{ $x->numero === $v->numero ? 'true' : 'false' }}" wire:click="verVersion({{ $x->numero }})" data-version="{{ $x->numero }}">
                            <span class="tq-ab-punto" data-tono="{{ $tonos[$x->estado] }}" style="margin-top: 0.4rem"></span>
                            <span>
                                <span style="font-weight: 600">Versión {{ $x->numero }} · {{ mb_strtolower($estadoVersion[$x->estado]) }}</span>
                                <small>
                                    @if ($x->estado === 'vigente')
                                        Aprobada {{ $x->aprobado_at?->format('d/m/Y') }} · la que tiene el proveedor
                                    @elseif ($x->estado === 'reemplazada')
                                        Aprobada {{ $x->aprobado_at?->format('d/m/Y') }} · reemplazada {{ $x->reemplazada_at?->format('d/m/Y') }}
                                    @else
                                        Creada el {{ $x->created_at?->format('d/m/Y') }}@if ($x->created_by) por {{ \Illuminate\Support\Facades\DB::table('users')->where('id', $x->created_by)->value('name') }}@endif
                                    @endif
                                </small>
                            </span>
                        </button>
                    @endforeach
                    @if ($d['anterior'] !== null)
                        <label class="tq-ab-op" style="margin: 0.5rem 0.3rem 0; padding-top: 0.6rem; border-top: 1px solid var(--ab-borde)">
                            <x-filament::input.checkbox wire:model.live="comparar" />Comparar con la versión {{ $d['anterior']->numero }}
                        </label>
                    @endif
                </section>
                <section class="tq-ab-caja" style="padding: 0.9rem; display: flex; flex-direction: column; gap: 0.7rem">
                    <h3 class="tq-ab-suave" style="font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em">Firmas de esta versión</h3>
                    @foreach ($d['firmas'] as $f)
                        <div class="tq-ab-firma" data-estado="{{ $f['estado'] }}"><i aria-hidden="true"></i><span><span style="font-weight: 600">{{ $f['rol'] }}</span><small>{{ $f['nota'] }}</small></span></div>
                    @endforeach
                    @if ($v->observacion)
                        <div class="tq-ab-aviso" data-tono="ambar">Observada: {{ $v->observacion }}</div>
                    @endif
                </section>
            </aside>

            <div class="tq-ab-col">
                <section class="tq-ab-caja" style="padding: 1.1rem 1.25rem; display: flex; flex-direction: column; gap: 0.9rem">
                    <div style="display: flex; gap: 0.6rem; align-items: center; flex-wrap: wrap">
                        <span style="font-size: 1.15rem; font-weight: 700">{{ $o->codigo }} · versión {{ $v->numero }}</span>
                        <span class="tq-ab-etiqueta" data-tono="{{ $tonos[$v->estado] }}">{{ $estadoVersion[$v->estado] }}</span>
                        @if ($esVigente || $o->estado === 'borrador')
                            <span class="tq-ab-etiqueta" data-tono="{{ \App\Modules\Erp\Compras\Services\VersionesOrdenService::TONO_ORDEN[$o->estado] ?? 'gris' }}">Orden {{ mb_strtolower(\App\Modules\Erp\Compras\Services\ComprasService::ESTADOS_ORDEN[$o->estado]) }}</span>
                        @endif
                        <span class="tq-ab-suave" style="font-size: 0.8rem">{{ $o->tipo->nombre }}</span>
                    </div>
                    @if (in_array($v->estado, ['borrador', 'por_aprobar'], true) && $d['vigente'] !== null)
                        <div class="tq-ab-aviso" data-aviso="vigente">Mientras no se apruebe, sigue vigente la versión {{ $d['vigente']->numero }}: las recepciones, el comprometido y lo que ve el proveedor salen de ella.</div>
                    @elseif ($v->estado === 'reemplazada')
                        <div class="tq-ab-aviso" data-tono="ambar">Esta versión fue reemplazada: la vigente es la {{ $d['vigente']?->numero }}.</div>
                    @elseif ($esVigente && $v->enviada_proveedor_at)
                        <div class="tq-ab-aviso">Enviada al proveedor el {{ $v->enviada_proveedor_at->format('d/m/Y H:i') }}.</div>
                    @endif
                    <div class="tq-ab-datos">
                        <div class="tq-ab-dato"><small>Proveedor</small><span>{{ $o->proveedor_nombre }}</span></div>
                        <div class="tq-ab-dato"><small>Proyecto</small><span>{{ $d['proyecto'] ? $d['proyecto']->codigo.' · '.$d['proyecto']->nombre : 'Gasto directo' }}</span></div>
                        <div class="tq-ab-dato"><small>Requerimiento</small><span>
                            @if ($d['req'])
                                <a href="{{ \App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages\VerRequerimiento::getUrl(['record' => $d['req']->id]) }}" wire:navigate style="text-decoration: underline">{{ $d['req']->codigo }} · {{ $d['req']->descripcion }}</a>
                            @else
                                Sin requerimiento
                            @endif
                        </span></div>
                        <div class="tq-ab-dato"><small>Entrega comprometida</small><span>
                            @if ($c['fecha'])
                                <span class="tq-ab-antes">{{ $c['fecha']['antes']?->format('d/m/Y') ?? 'sin fecha' }}</span>→ <span class="tq-ab-marca">{{ $c['fecha']['ahora']?->format('d/m/Y') ?? 'sin fecha' }}</span>
                            @else
                                {{ ($esVigente ? $o->entrega_pactada : $v->entrega_pactada)?->format('d/m/Y') ?? '—' }}
                                @if ($esVigente && $d['entrega']['estado'] !== 'sin')
                                    <span @class(['tq-ab-nota', 'tq-ab-coral' => $d['entrega']['estado'] === 'atrasada', 'tq-ab-ambar' => $d['entrega']['estado'] === 'por_vencer', 'tq-ab-suave' => ! in_array($d['entrega']['estado'], ['atrasada', 'por_vencer'], true)])>{{ $d['entrega']['texto'] }}</span>
                                @endif
                            @endif
                        </span></div>
                        <div class="tq-ab-dato"><small>Moneda · pago</small><span>Soles · <span @class(['tq-ab-marca' => in_array('Forma de pago', $c['otros'], true)])>{{ $v->forma_pago ?? '—' }}</span></span></div>
                        <div class="tq-ab-dato"><small>Lugar de entrega</small><span @class(['tq-ab-marca' => in_array('Lugar de entrega', $c['otros'], true)])>{{ $v->lugar_entrega ?? '—' }}</span></div>
                        @if ($v->motivo)
                            <div class="tq-ab-dato" style="grid-column: span 2"><small>Motivo del cambio</small><span>{{ $v->motivo }}</span></div>
                        @endif
                    </div>
                </section>

                @if ($d['comparar'])
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; font-size: 0.85rem" data-cambios="{{ $c['n'] }}">
                        <span style="font-weight: 600">{{ $c['n'] }} {{ $c['n'] === 1 ? 'cambio' : 'cambios' }} frente a la versión {{ $d['anterior']->numero }}:</span>
                        @if ($c['fecha'])<span class="tq-ab-etiqueta" data-tono="ambar">Fecha de entrega</span>@endif
                        @if ($c['chips']['cantidad'])<span class="tq-ab-etiqueta" data-tono="ambar">{{ $c['chips']['cantidad'] }} {{ $c['chips']['cantidad'] === 1 ? 'cantidad' : 'cantidades' }}</span>@endif
                        @if ($c['chips']['precio'])<span class="tq-ab-etiqueta" data-tono="ambar">{{ $c['chips']['precio'] }} {{ $c['chips']['precio'] === 1 ? 'precio' : 'precios' }}</span>@endif
                        @if ($c['chips']['nueva'])<span class="tq-ab-etiqueta" data-tono="verde">{{ $c['chips']['nueva'] }} {{ $c['chips']['nueva'] === 1 ? 'línea nueva' : 'líneas nuevas' }}</span>@endif
                        @if ($c['chips']['quitada'])<span class="tq-ab-etiqueta">{{ $c['chips']['quitada'] }} {{ $c['chips']['quitada'] === 1 ? 'línea quitada' : 'líneas quitadas' }}</span>@endif
                        @foreach ($c['otros'] as $otro)<span class="tq-ab-etiqueta" data-tono="ambar">{{ $otro }}</span>@endforeach
                    </div>
                @endif

                <section class="tq-ab-caja tq-ab-envoltura">
                    <table class="tq-ab-tabla">
                        <thead><tr><th>Producto</th><th>Partida</th><th class="tq-ab-num">Cantidad</th><th class="tq-ab-num">Precio unit.</th><th class="tq-ab-num">Total</th>@if ($esVigente)<th class="tq-ab-num">Recibido</th>@endif</tr></thead>
                        <tbody>
                            @foreach ($c['lineas'] as $fila)
                                @php($l = $fila['l'])
                                <tr data-linea="{{ $fila['estado'] }}" @style(['background: var(--ab-tinte-verde)' => $fila['estado'] === 'nueva' && $d['comparar'], 'opacity: .6' => $fila['estado'] === 'quitada'])>
                                    <td @style(['text-decoration: line-through' => $fila['estado'] === 'quitada'])>
                                        {{ $l->descripcion }}
                                        @if ($d['comparar'] && $fila['estado'] === 'nueva')<span class="tq-ab-etiqueta" data-tono="verde" style="margin-inline-start: .35rem">Nueva</span>@endif
                                        @if ($fila['estado'] === 'quitada')<span class="tq-ab-etiqueta" style="margin-inline-start: .35rem; text-decoration: none">Quitada</span>@endif
                                    </td>
                                    <td class="tq-ab-suave" style="font-size: 0.8rem">{{ $l->partida_control_id ? \Illuminate\Support\Facades\DB::table('partidas_control')->where('id', $l->partida_control_id)->value(\Illuminate\Support\Facades\DB::raw("codigo || ' · ' || nombre")) : \App\Modules\Erp\Compras\Filament\Compras::imputacion(null, $l->centro_costo_id) }}</td>
                                    <td class="tq-ab-num">@if ($fila['cantAntes'] !== null)<span class="tq-ab-antes">{{ $num($fila['cantAntes']) }}</span><span class="tq-ab-marca">{{ $num($l->cantidad) }}</span>@else{{ $num($l->cantidad) }}@endif</td>
                                    <td class="tq-ab-num tq-ab-mono">@if ($fila['puAntes'] !== null)<span class="tq-ab-antes">{{ number_format((float) $fila['puAntes'], 2) }}</span><span class="tq-ab-marca">{{ number_format((float) $l->precio_unitario, 2) }}</span>@else{{ number_format((float) $l->precio_unitario, 2) }}@endif</td>
                                    <td class="tq-ab-num tq-ab-mono">{{ $fila['estado'] === 'quitada' ? '—' : number_format((float) $l->subtotal, 2) }}</td>
                                    @if ($esVigente)
                                        <td class="tq-ab-num">{{ $l->orden_linea_id && isset($d['recibido'][$l->orden_linea_id]) ? $num($d['recibido'][$l->orden_linea_id]) : '0' }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; padding: 0.9rem 1rem; border-top: 1px solid var(--ab-borde); flex-wrap: wrap">
                        <div style="font-size: 0.85rem; font-weight: 600" data-total-cambia>
                            @if ($d['comparar'] && bccomp($c['diferencia'], '0', 2) !== 0)
                                <span class="tq-ab-ambar">{{ bccomp($c['diferencia'], '0', 2) > 0 ? 'Sube' : 'Baja' }} {{ $soles(ltrim($c['diferencia'], '-')) }}@if ($c['pct'] !== null) ({{ bccomp($c['diferencia'], '0', 2) > 0 ? '+' : '−' }}{{ number_format(abs((float) $c['pct']), 1, ',', '') }} %)@endif</span>
                            @elseif ($d['comparar'])
                                <span class="tq-ab-suave">El total no cambia</span>
                            @endif
                        </div>
                        <dl style="display: grid; grid-template-columns: auto auto; gap: 0.25rem 1.5rem; font-size: 0.85rem; text-align: right">
                            <dt class="tq-ab-suave">Subtotal</dt><dd class="tq-ab-mono">{{ $soles($d['subtotal']) }}</dd>
                            <dt class="tq-ab-suave">IGV 18 %</dt><dd class="tq-ab-mono">{{ $soles($d['igv']) }}</dd>
                            <dt style="font-weight: 700">Total</dt><dd class="tq-ab-mono" style="font-weight: 700">@if ($d['comparar'] && bccomp($c['diferencia'], '0', 2) !== 0)<span class="tq-ab-antes">{{ $soles($c['antes']) }}</span>@endif{{ $soles($d['total']) }}</dd>
                        </dl>
                    </div>
                </section>

                @if ($esVigente)
                    <section class="tq-ab-caja">
                        <h2>Seguimiento</h2>
                        <div class="tq-ab-lista">
                            <div class="tq-ab-datos">
                                <div class="tq-ab-dato"><small>Aprobó</small><span>{{ $d['aprobo'] ?? '—' }}@if ($o->motivo_exceso) · motivo del exceso registrado @endif</span></div>
                                <div class="tq-ab-dato"><small>Cuadro comparativo</small><span>{{ $d['cuadro'] ? $d['cuadro']->codigo.' · '.$d['cuadro']->motivo : 'Sin cuadro (orden directa)' }}</span></div>
                                @if ($o->entrega_original && $o->entrega_pactada && ! $o->entrega_original->isSameDay($o->entrega_pactada))
                                    <div class="tq-ab-dato"><small>Fecha original</small><span>{{ $o->entrega_original->format('d/m/Y') }}</span></div>
                                @endif
                            </div>
                            @if ($o->seguimiento)<div>{{ $o->seguimiento }}</div>@endif
                            @if ($o->motivo_exceso)<div class="tq-ab-suave">Motivo del exceso: {{ $o->motivo_exceso }}</div>@endif
                            @foreach ($d['seguimientos'] as $s)
                                <div><span class="tq-ab-suave tq-ab-mono" style="font-size: 0.78rem">{{ \Carbon\CarbonImmutable::parse($s['created_at'])->format('d/m/Y H:i') }}</span> ·
                                    {{ $s['tipo'] === 'llamada' ? 'Llamada' : 'Nueva fecha: '.\Carbon\CarbonImmutable::parse($s['fecha_anterior'] ?? 'now')->format('d/m').' → '.\Carbon\CarbonImmutable::parse($s['fecha_nueva'] ?? 'now')->format('d/m') }} ·
                                    {{ $s['nota'] }} <span class="tq-ab-suave">· {{ $s['name'] }}</span></div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
