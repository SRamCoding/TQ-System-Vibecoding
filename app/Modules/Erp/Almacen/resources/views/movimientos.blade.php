{{--
    Observación 24.9 (MV-215, lienzo `abastecer-herramientas-ordenes/AlmacenMovimientos.dc.html`): la bitácora del almacén,
    agrupada por día, lo más nuevo arriba. Cada fila: hora, tipo con su signo, ítem y de dónde a dónde, cantidad, el
    documento que la originó (con enlace) y quién, y el valor al costo promedio.
--}}
@php
    $S = \App\Modules\Erp\Almacen\Services\MovimientosService::class;
    $d = $this->datos();
    $fr = $d['franja'];
    $soles = fn ($m) => 'S/ '.number_format(abs((float) $m), 2);
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $puntos = ['' => 'var(--pf-acento)', 'verde' => '#16A34A', 'coral' => '#E0614F', 'ambar' => '#D97706', 'gris' => '#9CA3AF'];
    $cuando = ['hoy' => 'hoy', 'semana' => 'esta semana', 'mes' => 'este mes'][$this->periodo];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-mov { overflow-x: auto; }
        .tq-mov-dia { padding: 8px 16px; font-size: 12px; font-weight: 600; color: var(--pf-suave); background: var(--pf-fondo); border-bottom: 1px solid var(--pf-borde); min-width: 54rem; }
        .tq-mov-dia::first-letter { text-transform: uppercase; }
        .tq-mov-fila { display: grid; grid-template-columns: 2.6rem 10rem minmax(14rem, 1fr) 5rem 10.5rem 5.6rem; gap: 12px; align-items: center; min-width: 54rem; padding: 10px 16px; border-bottom: 1px solid var(--pf-borde); font-variant-numeric: tabular-nums; }
        .tq-mov-fila:hover { background: color-mix(in oklab, var(--pf-acento) 5%, transparent); }
        .tq-mov-chico { font-size: 12px; color: var(--pf-suave); }
        .tq-mov-num { font-size: 14px; text-align: end; white-space: nowrap; }
        .tq-mov-signo { display: grid; place-items: center; width: 26px; height: 26px; flex: none; border-radius: 7px; font-size: 14px; font-weight: 700; background: var(--pf-fondo); color: var(--pf-suave); }
        .tq-mov-signo[data-tono="verde"] { background: var(--pf-verde-fondo); color: var(--pf-verde); }
        .tq-mov-signo[data-tono="coral"] { background: var(--pf-coral-fondo); color: var(--pf-coral); }
        .tq-mov-signo[data-tono="ambar"] { background: var(--pf-ambar-fondo); color: var(--pf-ambar); }
        .tq-mov-cant[data-tono="verde"] { color: var(--pf-verde); }
        .tq-mov-cant[data-tono="coral"] { color: var(--pf-coral); }
        .tq-mov-cant[data-tono="ambar"] { color: var(--pf-ambar); }
        .tq-mov-item { font-size: 14px; font-weight: 500; line-height: 1.3; }
        a.tq-mov-item:hover, .tq-mov-doc:hover { text-decoration: underline; }
        .tq-mov-doc { font-weight: 500; color: var(--pf-acento-texto); }
        .tq-pf-resumen .tq-mov-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 14px 18px; flex: 1 1 100%; }
        .tq-pf-resumen .tq-mov-cifras b { font-size: 20px; }
    </style>
    @include('almacen::pestanas', ['actual' => 'movimientos'])

    <div class="tq-pf">
        <aside class="tq-pf-lado" aria-label="Filtros">
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Periodo</h3>
                    <div class="tq-pf-seg" role="radiogroup" aria-label="Periodo">
                        @foreach ($S::PERIODOS as $clave => $etiqueta)
                            <button type="button" role="radio" aria-checked="{{ $this->periodo === $clave ? 'true' : 'false' }}" wire:click="$set('periodo', '{{ $clave }}')">{{ $etiqueta }}</button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <h3>Tipo de movimiento</h3>
                    @foreach ($d['tipos'] as $clave => $op)
                        <button type="button" @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0 && $this->tipo !== $clave]) aria-pressed="{{ $this->tipo === $clave ? 'true' : 'false' }}" wire:click="$set('tipo', '{{ $clave }}')" data-tipo="{{ $clave }}"><span class="p" style="background: {{ $puntos[$op['tono'] ?? ''] }}"></span><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></button>
                    @endforeach
                </div>
                <div>
                    <h3>Almacén</h3>
                    @foreach ($d['almacenes'] as $clave => $op)
                        <label @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0]) title="{{ $op['etiqueta'] }}"><x-filament::input.checkbox wire:model.live="almacenes" value="{{ $clave }}" /><span class="t">{{ \Illuminate\Support\Str::limit($op['etiqueta'], 42) }}</span><span class="n">{{ $op['cantidad'] }}</span></label>
                    @endforeach
                </div>
                @foreach ([['Proyecto', 'proyecto', $d['proyectos']], ['Quién', 'quien', $d['personas']]] as [$titulo, $prop, $ops])
                    <div>
                        <h3>{{ $titulo }}</h3>
                        <x-filament::input.wrapper><x-filament::input.select wire:model.live="{{ $prop }}" aria-label="{{ $titulo }}">
                            <option value="">Todos</option>
                            @foreach ($ops as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
                        </x-filament::input.select></x-filament::input.wrapper>
                    </div>
                @endforeach
                @if ($d['conFiltros'])<x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>@endif
            </div>
        </aside>

        <div class="tq-pf-centro">
            <div class="tq-pf-barra tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar ítem, serie o documento (OC, REQ, guía)" aria-label="Buscar movimiento" /></x-filament::input.wrapper>
                <x-filament::button color="gray" icon="heroicon-o-arrow-down-tray" wire:click="exportar" :disabled="$d['cuantos'] === 0">Exportar</x-filament::button>
                @include('almacen::botones')
            </div>

            <section class="tq-pf-caja tq-pf-resumen" aria-label="Resumen del periodo">
                <div class="chicas tq-mov-cifras">
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'entro' })"><small>Entró {{ $cuando }}</small><b @if ((float) $fr['entro']['monto'] > 0) style="color: var(--pf-verde)" @endif>{{ (float) $fr['entro']['monto'] > 0 ? '+ ' : '' }}{{ $soles($fr['entro']['monto']) }}</b><em>en {{ $fr['entro']['docs'] }} {{ $fr['entro']['docs'] === 1 ? 'recepción' : 'recepciones' }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'salio' })"><small>Salió a obras</small><b @if ((float) $fr['salio']['monto'] > 0) style="color: var(--pf-coral)" @endif>{{ (float) $fr['salio']['monto'] > 0 ? '− ' : '' }}{{ $soles($fr['salio']['monto']) }}</b><em>en {{ $fr['salio']['docs'] }} {{ $fr['salio']['docs'] === 1 ? 'salida' : 'salidas' }} a {{ $fr['salio']['proyectos'] }} {{ $fr['salio']['proyectos'] === 1 ? 'proyecto' : 'proyectos' }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'volvio' })"><small>Volvió de obras</small><b @if ((float) $fr['volvio']['monto'] > 0) style="color: var(--pf-verde)" @endif>{{ (float) $fr['volvio']['monto'] > 0 ? '+ ' : '' }}{{ $soles($fr['volvio']['monto']) }}</b><em>{{ $fr['volvio']['proyectos'] === 0 ? 'nada '.$cuando : 'bajó el costo de '.$fr['volvio']['proyectos'].' '.($fr['volvio']['proyectos'] === 1 ? 'proyecto' : 'proyectos') }}</em></button>
                    <button type="button" wire:click="mountAction('deDondeSale', { clave: 'ajustes' })"><small>Ajustes por conteo</small><b>{{ (float) $fr['ajustes']['monto'] < 0 ? '− ' : '' }}{{ $soles($fr['ajustes']['monto']) }}</b><em>{{ $fr['ajustes']['docs'] === 0 ? 'sin ajustes' : 'en '.$fr['ajustes']['docs'].' '.($fr['ajustes']['docs'] === 1 ? 'conteo' : 'conteos') }}</em></button>
                </div>
            </section>

            @if ($d['cuantos'] === 0)
                <div class="tq-pf-caja tq-pf-vacio">No hay movimientos con estos filtros en el periodo.</div>
            @else
                <section class="tq-pf-caja tq-mov">
                    @foreach ($d['dias']['secciones'] as $dia)
                        <div class="tq-mov-dia">{{ $dia['titulo'] }}</div>
                        @foreach ($dia['tarjetas'] as $m)
                            <div class="tq-mov-fila" wire:key="mv-{{ $m['id'] }}" data-movimiento="{{ $m['grupo'] }}">
                                <span class="tq-mov-chico">{{ $m['hora'] ?? '—' }}</span>
                                <span style="display: flex; align-items: center; gap: 8px"><span class="tq-mov-signo" data-tono="{{ $m['tono'] }}" aria-hidden="true">{{ $m['signo'] }}</span><span style="font-size: 13px; font-weight: 500">{{ $m['nombre'] }}</span></span>
                                <span style="min-width: 0">
                                    <a class="tq-mov-item" href="{{ \App\Modules\Erp\Almacen\Filament\Pages\FichaItem::getUrl(['producto' => $m['producto_id'], 'a' => $m['almacen_id']]) }}" wire:navigate>{{ $m['item'] }}</a>
                                    <span class="tq-mov-chico" style="display: block">{{ $m['ruta'] }}</span>
                                    @if ($m['series'] !== [])<span class="tq-mov-chico" style="display: block">Series: {{ implode(', ', array_slice($m['series'], 0, 4)) }}{{ count($m['series']) > 4 ? ' y '.(count($m['series']) - 4).' más' : '' }}</span>@endif
                                </span>
                                <span class="tq-mov-num tq-mov-cant" data-tono="{{ $m['tono'] }}" style="font-weight: 600">{{ $m['mas'] }}{{ $n($m['cantidad']) }} {{ $m['und'] }}</span>
                                <span style="min-width: 0; font-size: 12px">
                                    @if ($m['url'])<a class="tq-mov-doc" href="{{ $m['url'] }}" wire:navigate>{{ $m['doc'] }}</a>@else<span style="font-weight: 500">{{ $m['doc'] }}</span>@endif
                                    <span class="tq-mov-chico" style="display: block">{{ $m['quien'] }}</span>
                                </span>
                                <span class="tq-mov-num" style="font-size: 13px">{{ $soles($m['valor']) }}</span>
                            </div>
                        @endforeach
                    @endforeach
                </section>
            @endif
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['dias']['pie']])
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
