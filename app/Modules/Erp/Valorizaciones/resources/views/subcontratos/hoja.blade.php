{{--
    Observación 22.2 (MV-194) y 22.5 (MV-197): la ficha completa de un subcontrato, la hoja grande en la ventana al
    centro (lienzo FichaSub). Arriba, el camino, los botones (Valorización del subcontratista · Liberar retención ·
    «⋯» con Editar, Adenda, Anular y Culminar según el estado) y el cierre «×». La hoja: tres esquinas dobladas, el
    gancho con su contrato, el membrete con las cintas, el recuadro «PAGADO» con el subcontratista, la barra en capas y
    seis cifras con su «De dónde sale», la alarma por partidas, las valorizaciones como línea de pasos, las adendas y el
    alcance por partida con la rayita coral de lo cobrado al cliente.
--}}
@php
    $C = \App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos::class;
    $S = \App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService::class;
    $u = auth()->user();
    $fecha = fn (?string $f): string => $f === null ? '—' : \Carbon\CarbonImmutable::parse($f)->format('d/m/Y');
    $meses = ['01' => 'enero', '02' => 'febrero', '03' => 'marzo', '04' => 'abril', '05' => 'mayo', '06' => 'junio', '07' => 'julio', '08' => 'agosto', '09' => 'septiembre', '10' => 'octubre', '11' => 'noviembre', '12' => 'diciembre'];
    $periodo = fn (string $p): string => ($meses[substr($p, 5, 2)] ?? substr($p, 5, 2)).' '.substr($p, 0, 4);
    $menu = $e === null ? [] : array_values(array_filter([
        $e['vigente'] && $e['sin_valorizaciones'] && $u?->can($S::PERMISO_EDITAR) ? ['editarSubcontrato', 'Editar', 'heroicon-m-pencil-square', 'gray'] : null,
        $e['vigente'] && ! $e['sin_valorizaciones'] && $u?->can($S::PERMISO_ADENDA) ? ['adendaSubcontrato', 'Adenda', 'heroicon-m-document-plus', 'gray'] : null,
        $e['puede_culminar'] && $u?->can($S::PERMISO_CULMINAR) ? ['culminarSubcontrato', 'Culminar', 'heroicon-m-flag', 'gray'] : null,
        $e['vigente'] && $e['sin_valorizaciones'] && $u?->can($S::PERMISO_ANULAR) ? ['anularSubcontrato', 'Anular', 'heroicon-m-no-symbol', 'danger'] : null,
    ]));
@endphp
<div class="tq-sc">
    @if ($e === null)
        <p style="padding: 24px">Ese subcontrato ya no está.</p>
    @else
        <div class="tq-hoja-barra">
            <div class="tq-hoja-camino">Subcontratos › <b>{{ $e['codigo'] }}</b></div>
            <div class="tq-hoja-botones">
                @if ($e['vigente'] && $C::puedeGestionar())
                    <x-filament::button size="sm" color="gray" icon="heroicon-m-plus" wire:click="mountAction('valorizar', { sc: {{ $e['id'] }} })">Valorización del subcontratista</x-filament::button>
                @endif
                @if (! $e['anulado'] && $e['retencion_liberada'] === '0.00')
                    @if ($e['listo_liberar'])
                        <x-filament::button size="sm" color="gray" icon="heroicon-m-lock-open" wire:click="mountAction('erpValorizacionesLiberarRetencion', { id: {{ $e['id'] }} })">Liberar retención</x-filament::button>
                    @else
                        <x-filament::button size="sm" color="gray" icon="heroicon-m-lock-closed" disabled title="Se libera con el 100 % aprobado">Liberar retención · al 100 %</x-filament::button>
                    @endif
                @endif
                @if ($menu !== [])
                    <x-filament::dropdown placement="bottom-end">
                        <x-slot name="trigger">
                            <x-filament::button size="sm" color="gray" aria-label="Más acciones">⋯</x-filament::button>
                        </x-slot>
                        <x-filament::dropdown.list>
                            @foreach ($menu as [$accion, $texto, $icono, $color])
                                <x-filament::dropdown.list.item :icon="$icono" :color="$color" wire:click="mountAction('{{ $accion }}', { id: {{ $e['id'] }} })">{{ $texto }}</x-filament::dropdown.list.item>
                            @endforeach
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>
                @endif
                <button type="button" class="tq-hoja-cerrar" x-on:click="close()" aria-label="Cerrar">×</button>
            </div>
        </div>

        <div class="tq-sc-hoja" data-tam="grande">
            @include('valorizaciones::subcontratos.clip', ['e' => $e, 'grande' => true])
            <div class="tq-hoja-sombra">
                <article class="tq-hoja" data-doblez="tres" data-tam="grande">
                    <span class="tq-hoja-pliegue" data-esquina="arriba-der"></span>
                    <span class="tq-hoja-pliegue" data-esquina="abajo-der"></span>
                    <span class="tq-hoja-pliegue" data-esquina="abajo-izq"></span>
                    <header class="tq-hoja-membrete">
                        <h2 class="tq-hoja-codigo">{{ $e['codigo'] }}</h2>
                        <div class="tq-hoja-suave">
                            <span class="tq-hoja-estado" data-color="{{ match ($e['estado']) { 'terminado' => 'gray', 'anulado' => 'danger', default => 'success' } }}" style="display: inline">{{ $e['estado_texto'] }}</span>
                            · Firmado el {{ $fecha($e['fecha_firma']) }}@if ($e['plazo_hasta']) · plazo hasta el {{ $fecha($e['plazo_hasta']) }}@endif
                            @if ($e['culminado_el']) · culminado el {{ $fecha($e['culminado_el']) }}@endif
                        </div>
                        <span class="tq-hoja-sello">@include('nucleo::filament.cintas', ['avisos' => $e['cintas']])</span>
                    </header>
                    <div class="tq-hoja-cuerpo">
                        <div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: center">
                            <span class="tq-sc-pagado" title="Pagado / monto del subcontrato"><b>{{ $C::pct($e['pagado_pct']) }}</b><small>PAGADO</small></span>
                            <div style="flex: 1 1 300px; min-width: 0">
                                <div class="tq-hoja-suave" style="font-size: 12px">{{ $e['subcontratista'] }}@if ($e['ruc']) · RUC {{ $e['ruc'] }}@endif @if ($e['contacto']) · Contacto: {{ $e['contacto'] }}@endif</div>
                                <div style="font-size: 18px; font-weight: 600; margin-top: 3px">{{ $e['objeto'] }}</div>
                                <div class="tq-hoja-suave" style="font-size: 12px; margin-top: 3px">Proyecto {{ $e['proyecto_nombre'] }} · {{ bccomp($e['adelanto_pct'], '0', 2) === 0 ? 'sin adelanto' : 'adelanto '.$C::pct($e['adelanto_pct']) }} · retención {{ $C::pct($e['retencion_pct']) }} por valorización</div>
                            </div>
                            <div style="text-align: right">
                                <div class="tq-hoja-suave" style="font-size: 12px">Monto del subcontrato</div>
                                <div class="tq-sc-mono" style="font-size: 22px; font-weight: 600; margin-top: 2px">{{ $C::soles($e['monto']) }}</div>
                                @if ($e['adendas'] !== [])
                                    <div class="tq-hoja-suave" style="font-size: 11px">original {{ $C::soles($e['monto_original']) }} · {{ count($e['adendas']) }} {{ count($e['adendas']) === 1 ? 'adenda' : 'adendas' }}</div>
                                @endif
                            </div>
                        </div>

                        @if ($e['anulado'])
                            <div class="tq-sc-caja-alarma" style="color: var(--tq-hoja-suave); background: color-mix(in oklab, var(--tq-hoja-texto) 6%, transparent)">
                                Anulado el {{ $fecha($e['anulado_el']) }} · {{ $e['anulacion_motivo'] === 'otro' ? $e['anulacion_detalle'] : (\App\Modules\Erp\Valorizaciones\Services\SubcontratosService::MOTIVOS_ANULAR[$e['anulacion_motivo']] ?? '') }}@if ($e['anulacion_motivo'] !== 'otro' && $e['anulacion_detalle']) · {{ $e['anulacion_detalle'] }}@endif. Lo comprometido en sus partidas quedó libre.
                            </div>
                        @endif

                        <div style="display: flex; flex-direction: column; gap: 10px">
                            @include('valorizaciones::subcontratos.barra', ['e' => $e, 'grande' => true])
                            <div class="tq-sc-seis">
                                @foreach ([['pagado', '● Pagado', $e['pagado'], 'var(--tq-sc-pag)'], ['por_pagar', '● Por pagar', $e['aprobado'], '#5EB7C9'], ['por_aprobar', '● Por aprobar', $e['por_aprobar'], 'var(--tq-hoja-texto)'],
                                    ['por_ejecutar', 'Por ejecutar', $e['por_ejecutar'], null], ['por_amortizar', 'Adelanto por amortizar', $e['por_amortizar'], null], ['retenido', 'Retenido por devolver', $e['retencion'], null]] as [$clave, $texto, $monto, $tono])
                                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'sc:{{ $e['id'] }}:{{ $clave }}' })"><span @if ($tono) style="color: {{ $tono }}" @endif>{{ $texto }}</span><b class="tq-sc-mono">{{ $C::soles($monto) }}</b></button>
                                @endforeach
                            </div>
                        </div>

                        @if ($e['alarma'])
                            @php $partes = array_map(fn ($l) => '<b>'.e($l['nombre']).'</b> (+'.number_format((float) $l['diferencia'], 0).' puntos)', array_slice($e['alarma_lineas'], 0, 3)); @endphp
                            <div class="tq-sc-caja-alarma">
                                Le pagas <b>{{ $C::pct($e['avance']) }}</b> de avance y al cliente le cobraste <b>{{ $C::pct($e['cliente']) }}</b> en las mismas partidas.
                                @if ($partes !== [])
                                    La diferencia está en {!! count($partes) === 1 ? $partes[0] : implode(', ', array_slice($partes, 0, -1)).' y '.end($partes) !!}.
                                @endif
                            </div>
                        @endif

                        <div class="tq-sc-seccion">
                            <div class="tq-sc-titulo">Valorizaciones</div>
                            @if ($e['valorizaciones'] === [])
                                <p class="tq-hoja-suave" style="font-size: 13px">Todavía no tiene valorizaciones: mientras tanto se puede corregir con «Editar» (menú ⋯).</p>
                            @else
                                <div class="tq-sc-pasos">
                                    @foreach ($e['valorizaciones'] as $v)
                                        <div class="tq-sc-paso" data-estado="{{ $v['estado'] }}">
                                            <div class="tq-sc-paso-marca"><i></i><span></span></div>
                                            <div class="tq-sc-paso-caja">
                                                <b>V-{{ str_pad((string) $v['numero'], 2, '0', STR_PAD_LEFT) }} · {{ $periodo($v['periodo']) }}</b>
                                                <span>Avance {{ $C::pct($v['avance_pct']) }} · valorizado <span class="tq-sc-mono">{{ $C::soles($v['monto']) }}</span></span>
                                                <span>Neto <span class="tq-sc-mono" style="color: var(--tq-hoja-texto)">{{ $C::soles($v['neto']) }}</span></span>
                                                <span class="tq-sc-estado">{{ match ($v['estado']) { 'pagada' => 'Pagada'.($v['pagada_el'] ? ' el '.\Carbon\CarbonImmutable::parse($v['pagada_el'])->format('d/m') : ''), 'aprobada' => 'Aprobada · por pagar', default => 'Por aprobar · '.($v['dias'] === 0 ? 'hoy' : 'hace '.$v['dias'].' '.($v['dias'] === 1 ? 'día' : 'días')) } }}</span>
                                                @if ($v['estado'] === 'por_aprobar' && $C::puedeGestionar())
                                                    <x-filament::button size="xs" color="success" icon="heroicon-m-check" wire:click="mountAction('aprobar', { id: {{ $v['id'] }} })" style="align-self: flex-start; margin-top: 4px">Aprobar</x-filament::button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if ($e['adendas'] !== [])
                            <div class="tq-sc-seccion">
                                <div class="tq-sc-titulo">Adendas</div>
                                <div>
                                    @foreach ($e['adendas'] as $a)
                                        <div class="tq-sc-adenda">
                                            <b>Adenda {{ $a['numero'] }}</b>
                                            <span class="tq-hoja-suave">{{ $fecha($a['fecha']) }} · {{ $a['motivo'] }} · {{ collect($a['lineas'])->map(fn ($l) => ($l['nueva'] ? 'partida nueva ' : '').$l['nombre'].' '.(bccomp($l['monto'], '0', 2) > 0 ? '+' : '−').$C::soles(ltrim($l['monto'], '-')))->implode('; ') }}</span>
                                            <span class="tq-sc-mono" style="font-weight: 600">{{ bccomp($a['monto'], '0', 2) >= 0 ? '+' : '−' }}{{ $C::soles(ltrim($a['monto'], '-')) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="tq-sc-seccion">
                            <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 10px; flex-wrap: wrap">
                                <span class="tq-sc-titulo">Alcance por partida</span>
                                <span class="tq-hoja-suave" style="font-size: 11px"><i style="display: inline-block; width: 10px; height: 6px; border-radius: 3px; background: var(--tq-sc-pag); margin-right: 4px"></i>le pagas · <i style="display: inline-block; width: 2px; height: 10px; background: var(--tq-sc-alarma); margin: 0 4px -1px 6px"></i>cobraste al cliente</span>
                            </div>
                            @foreach ($e['alcance'] as $l)
                                @php $dif = $l['diferencia'] !== null && bccomp($l['diferencia'], '0.5', 2) > 0; @endphp
                                <div class="tq-sc-linea">
                                    <span style="min-width: 0"><span style="display: block; font-weight: 600">{{ $l['nombre'] }}</span><span class="tq-hoja-suave tq-sc-mono" style="display: block; font-size: 11px" title="{{ $l['partida'] }}">{{ $l['codigo'] }} · {{ $C::soles($l['monto']) }}</span></span>
                                    <span class="tq-sc-linea-pista" role="img" aria-label="Le pagas {{ $C::pct($l['pagas']) }}@if ($l['cobrado'] !== null), cobraste {{ $C::pct($l['cobrado']) }}@endif">
                                        <i style="width: {{ min(100, (float) $l['pagas']) }}%"></i>
                                        @if ($l['cobrado'] !== null && bccomp($l['cobrado'], '0', 2) > 0)<em style="left: calc({{ min(100, (float) $l['cobrado']) }}% - 1px)"></em>@endif
                                    </span>
                                    <span @class(['tq-sc-alarma' => $dif, 'tq-hoja-suave' => ! $dif]) style="text-align: right">
                                        @if (bccomp($l['valorizado'], '0', 2) === 0 && ($l['cobrado'] === null || bccomp($l['cobrado'], '0', 2) === 0))
                                            sin avance
                                        @else
                                            le pagas {{ $C::pct($l['pagas']) }}@if ($l['cobrado'] !== null), cobraste {{ $C::pct($l['cobrado']) }}@endif
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </article>
            </div>
        </div>
    @endif
</div>
