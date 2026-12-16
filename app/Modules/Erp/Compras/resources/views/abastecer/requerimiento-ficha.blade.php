{{--
    Observación 23.7 (MV-206): la ficha del requerimiento (lienzo `abastecer-herramientas-ordenes/RequerimientoFicha.dc.html`).
    Cabecera con proyecto, quién pidió, para cuándo, quién aprobó y cuatro cifras; Productos (partida, pedido, stock en
    el Central, ordenado, recibido, falta, en qué quedó y en qué orden); Sus órdenes (una tarjeta por orden); a la
    derecha «Cómo queda cada partida», los cuadros comparativos y la historia. Debajo, lo de siempre del requerimiento.
--}}
@php
    $d = $this->datos();
    $r = $d['r'];
    $x = $d['x'];
    $soles = fn ($m): string => 'S/ '.number_format((float) $m, 2);
    $num = fn ($n): string => \App\Modules\Erp\Compras\Services\VersionesOrdenService::numero((string) $n);
    $tonosReq = ['borrador' => 'gris', 'por_aprobar' => 'ambar', 'aprobado' => 'acento', 'atendido' => 'verde', 'rechazado' => 'gris'];
    $verOrden = fn (int $id): string => \App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages\VerOrden::getUrl(['record' => $id]);
    $porCodigo = collect($x['ordenes'])->keyBy('codigo');
    $codigos = collect($x['donde']['proyectos'])->pluck('codigo', 'id');
    $conVersion = count(array_filter($x['ordenes'], fn (array $o): bool => $o['curso'] !== null));
@endphp
<x-filament-panels::page>
    @include('compras::abastecer.estilos')
    <div class="tq-ab">
        <section class="tq-ab-caja" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1.1rem">
            <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap">
                <h1 style="font-size: 1.35rem; font-weight: 700"><span class="tq-ab-mono">{{ $r->codigo }}</span> · {{ $r->descripcion }}</h1>
                <span class="tq-ab-etiqueta" data-tono="{{ $tonosReq[$r->estado] ?? 'gris' }}">{{ \App\Modules\Erp\Compras\Services\ComprasService::ESTADOS_REQ[$r->estado] ?? $r->estado }}</span>
            </div>
            <div class="tq-ab-datos">
                <div class="tq-ab-dato"><small>{{ count($x['donde']['proyectos']) > 1 ? 'Proyectos' : 'Proyecto' }}</small><span data-proyectos>{{ $x['donde']['largo'] }}</span></div>
                <div class="tq-ab-dato"><small>Pidió</small><span>{{ $r->solicitante?->name ?? '—' }} · {{ $r->created_at?->format('d/m/Y') }}</span></div>
                <div class="tq-ab-dato"><small>Se necesita en obra</small>
                    <span>
                        @if ($r->fecha_necesidad)
                            {{ $r->fecha_necesidad->format('d/m/Y') }} ·
                            @if ($d['faltan'] > 0) faltan {{ $d['faltan'] }} {{ $d['faltan'] === 1 ? 'día' : 'días' }}
                            @elseif ($d['faltan'] === 0) es hoy
                            @else <span class="tq-ab-ambar">pasó hace {{ -$d['faltan'] }} {{ -$d['faltan'] === 1 ? 'día' : 'días' }}</span>
                            @endif
                        @else
                            —
                        @endif
                    </span>
                </div>
                <div class="tq-ab-dato"><small>Aprobó</small><span>{{ $d['aprobo'] ? $d['aprobo'].' · '.$r->aprobado_at?->format('d/m/Y') : ($r->aprobado_at ? $r->aprobado_at->format('d/m/Y') : 'Todavía no') }}</span></div>
            </div>
            <div class="tq-ab-cifras" style="max-width: 50rem">
                <div class="tq-ab-cifra">
                    <span class="tq-ab-cifra-titulo">Ordenado</span>
                    <span class="tq-ab-cifra-valor">{{ $x['pctOrdenado'] }} %</span>
                    <div class="tq-ab-barra"><span class="tq-ab-ord" style="width: {{ $x['pctOrdenado'] }}%"></span></div>
                </div>
                <div class="tq-ab-cifra">
                    <span class="tq-ab-cifra-titulo">Recibido</span>
                    <span class="tq-ab-cifra-valor">{{ $x['pctRecibido'] }} %</span>
                    <div class="tq-ab-barra"><span class="tq-ab-rec" style="width: {{ $x['pctRecibido'] }}%"></span></div>
                </div>
                <div class="tq-ab-cifra">
                    <span class="tq-ab-cifra-titulo">Órdenes</span>
                    <span class="tq-ab-cifra-valor">{{ count($x['ordenes']) }}</span>
                    @if ($conVersion > 0)<span class="tq-ab-ambar" style="font-size: 0.78rem">{{ $conVersion }} con versión por aprobar</span>@endif
                </div>
                <div class="tq-ab-cifra">
                    <span class="tq-ab-cifra-titulo">Estimado del requerimiento</span>
                    <span class="tq-ab-cifra-valor">{{ $soles($x['estimado']) }}</span>
                    <span class="tq-ab-suave" style="font-size: 0.78rem">Ordenado: {{ $soles($x['ordenadoMonto']) }}</span>
                </div>
            </div>
        </section>

        <div class="tq-ab-cuerpo tq-ab-ficha">
            <div class="tq-ab-col">
                <section class="tq-ab-caja">
                    <h2>Productos</h2>
                    <div class="tq-ab-envoltura">
                        <table class="tq-ab-tabla">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Partida</th>
                                    <th class="tq-ab-num">Pedido</th>
                                    <th class="tq-ab-num">Stock</th>
                                    <th class="tq-ab-num">Ordenado</th>
                                    <th class="tq-ab-num">Recibido</th>
                                    <th class="tq-ab-num">Falta</th>
                                    <th>En qué quedó</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($x['lineas'] as $l)
                                    <tr>
                                        <td style="min-width: 13rem">
                                            {{ $l['descripcion'] }}
                                            @if ($l['ordenes'] !== [])
                                                <span class="tq-ab-nota">
                                                    @foreach ($l['ordenes'] as $codigo)
                                                        <a href="{{ $verOrden($porCodigo[$codigo]['id']) }}" class="tq-ab-mono" style="color: var(--ab-acento)">{{ $codigo }}</a>@if (! $loop->last), @endif
                                                    @endforeach
                                                </span>
                                            @endif
                                            @foreach ($l['avisos'] as $a)
                                                <span @class(['tq-ab-nota', 'tq-ab-ambar' => in_array($a['tono'], ['ambar', 'coral'], true)]) @style(['color: var(--ab-acento)' => $a['tono'] === 'acento'])>{{ $a['texto'] }}</span>
                                            @endforeach
                                        </td>
                                        <td class="tq-ab-suave" style="font-size: 0.78rem">@if (count($x['toca']) > 1)<b class="tq-ab-mono tq-ab-fuerte" style="display: block; font-size: 0.72rem">{{ $codigos[$l['proyecto_id']] ?? 'Gasto directo' }}</b>@endif{{ \Illuminate\Support\Str::limit(trim(\Illuminate\Support\Str::afterLast(\App\Modules\Erp\Compras\Filament\Compras::imputacion($l['partida_control_id'], $l['centro_costo_id']), '›')), 34) }}</td>
                                        <td class="tq-ab-num">{{ $num($l['pedido']) }} <span class="tq-ab-suave" style="font-size: 0.72rem">{{ $l['unidad'] }}</span></td>
                                        <td class="tq-ab-num tq-ab-suave">{{ $d['stock'][$l['id']] === null ? '—' : $num($d['stock'][$l['id']]) }}</td>
                                        <td class="tq-ab-num">{{ $num($l['ordenado']) }}</td>
                                        <td class="tq-ab-num">{{ $num($l['recibido']) }}</td>
                                        <td class="tq-ab-num" style="font-weight: 600">{{ $num($l['falta']) }}</td>
                                        <td><span class="tq-ab-etiqueta" data-tono="{{ $l['quedo'][1] }}">{{ $l['quedo'][0] }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="tq-ab-suave" style="font-size: 0.75rem; padding: 0.5rem 1rem 0.9rem">Stock: disponible hoy en el Almacén Central.</p>
                </section>

                <section class="tq-ab-caja">
                    <h2>Sus órdenes</h2>
                    @if ($x['ordenes'] === [])
                        <p class="tq-ab-vacio">Todavía ninguna: nacen al adjudicar un cuadro comparativo.</p>
                    @else
                        <div class="tq-ab-tarjetas">
                            @foreach ($x['ordenes'] as $o)
                                <a class="tq-ab-tarjeta" href="{{ $verOrden($o['id']) }}" data-orden="{{ $o['codigo'] }}">
                                    <div style="display: flex; justify-content: space-between; gap: 0.5rem; align-items: center">
                                        <span><b class="tq-ab-mono" style="font-size: 0.95rem">{{ $o['codigo'] }}</b> <span class="tq-ab-suave">versión {{ $o['curso']['numero'] ?? $o['version'] }}</span></span>
                                        @if ($o['curso'] !== null)
                                            <span class="tq-ab-etiqueta" data-tono="ambar">{{ $o['curso']['estado'] === 'por_aprobar' ? 'Por aprobar' : 'En borrador' }}</span>
                                        @else
                                            <span class="tq-ab-etiqueta" data-tono="{{ $o['tono'] }}">{{ $o['etiqueta'] }}</span>
                                        @endif
                                    </div>
                                    <span style="font-weight: 500">{{ $o['proveedor'] }}</span>
                                    <span class="tq-ab-suave">{{ \Illuminate\Support\Str::limit($o['que'], 60) }}@if ($o['pactada']) · entrega {{ $o['pactada']->format('d/m/Y') }}@endif</span>
                                    @if ($o['curso'] !== null)
                                        <span style="color: var(--ab-acento)">Mientras tanto, sigue vigente la versión {{ $o['version'] }}</span>
                                    @elseif ($o['vencida'])
                                        <span class="tq-ab-ambar">Entrega vencida · {{ $o['entrega']['texto'] }}</span>
                                    @endif
                                    <div style="display: flex; justify-content: space-between; margin-top: 0.25rem">
                                        <b class="tq-ab-mono">{{ $soles($o['total']) }}</b>
                                        <span class="tq-ab-suave">Recibido {{ $o['pct'] }} %</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <aside class="tq-ab-col">
                <section class="tq-ab-caja">
                    <h2>Cómo queda cada partida</h2>
                    <div class="tq-ab-lista">
                        @forelse ($d['partidas'] as $p)
                            {{-- MV-212: de varios proyectos, agrupadas por proyecto. --}}
                            @if (count($x['donde']['proyectos']) > 1 && ($grupo ?? null) !== $p['proyecto'])
                                @php($grupo = $p['proyecto'])
                                <div data-grupo="{{ $grupo }}" style="font-size: 0.78rem; font-weight: 600"><span class="tq-ab-mono" style="color: var(--ab-acento)">{{ $grupo }}</span> <span class="tq-ab-suave" style="font-weight: 400">{{ \Illuminate\Support\Str::limit($p['proyecto_nombre'], 34) }}</span></div>
                            @endif
                            <div>
                                <div style="display: flex; justify-content: space-between; gap: 0.5rem">
                                    <span style="font-weight: 500">{{ $p['codigo'] }} · {{ \Illuminate\Support\Str::limit($p['nombre'], 30) }}</span>
                                    <b @class(['tq-ab-ambar' => $p['pct'] !== null && $p['pct'] >= 90]) style="font-variant-numeric: tabular-nums; white-space: nowrap">{{ $p['pct'] === null ? '—' : $p['pct'].' %' }}</b>
                                </div>
                                <div class="tq-ab-barra" style="margin: 0.3rem 0"><span class="tq-ab-rec" style="width: {{ min(100, $p['pct'] ?? 0) }}%"></span></div>
                                <span class="tq-ab-suave" style="font-size: 0.75rem">Este requerimiento {{ $soles($p['este']) }} · comprometido {{ $soles($p['usado']) }} de {{ $soles($p['presupuestado']) }}</span>
                            </div>
                        @empty
                            <span class="tq-ab-suave">Sin partidas: es gasto directo.</span>
                        @endforelse
                    </div>
                </section>

                <section class="tq-ab-caja">
                    <h2>Cuadros comparativos</h2>
                    <div class="tq-ab-lista">
                        @forelse ($d['cuadros'] as $c)
                            <div style="display: flex; justify-content: space-between; gap: 0.5rem">
                                <span><span class="tq-ab-mono">{{ $c['codigo'] }}</span> · {{ $c['ofertas'] }} {{ $c['ofertas'] === 1 ? 'oferta' : 'ofertas' }}<span class="tq-ab-nota tq-ab-suave">{{ \Illuminate\Support\Str::limit($c['que'], 40) }}</span></span>
                                <span @class(['tq-ab-verde' => $c['estado'] === 'adjudicado', 'tq-ab-ambar' => $c['estado'] !== 'adjudicado'])>{{ $c['estado'] === 'adjudicado' ? 'Adjudicado' : 'Abierto' }}</span>
                            </div>
                        @empty
                            <span class="tq-ab-suave">Ninguno: las órdenes fueron directas.</span>
                        @endforelse
                    </div>
                </section>

                <section class="tq-ab-caja">
                    <h2>Historia</h2>
                    <div class="tq-ab-historia">
                        @foreach ($d['historia'] as $h)
                            <span><b>{{ $h['fecha']->format('d/m') }}</b>{{ $h['texto'] }}</span>
                        @endforeach
                    </div>
                </section>
            </aside>
        </div>

        {{ $this->content }}
    </div>
</x-filament-panels::page>
