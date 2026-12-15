{{--
    Observación 22.2 (MV-194): un subcontrato es «la hoja engrapada a su contrato» (la «H» del lienzo): la hoja de
    Núcleo con tres esquinas dobladas, el gancho con «Depende de CONTR-… ›», el membrete con el código en letra de
    documento, el estado y las cintas; el recuadro «45 % PAGADO» en lugar del avatar, el monto con el proyecto, la barra
    en capas, su leyenda con la alarma y, al pie, el adelanto por amortizar y lo retenido. Un clic abre la ficha completa
    en la ventana al centro.
--}}
@php
    $C = \App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos::class;
    $color = match ($e['estado']) { 'terminado' => 'gray', 'anulado' => 'danger', default => 'success' };
    $leyenda = collect([['Pagado', $e['pagado_pct']], ['por pagar', $e['aprobado_pct']], ['por aprobar', $e['por_aprobar_pct']]])
        ->filter(fn ($p, $i) => $i === 0 || bccomp($p[1], '0', 2) > 0)->map(fn ($p) => $p[0].' '.$C::pct($p[1]))->implode(' · ');
@endphp
<div class="tq-sc-hoja" wire:key="sub-{{ $e['id'] }}">
    @include('valorizaciones::subcontratos.clip', ['e' => $e])
    <div class="tq-hoja-sombra">
        <article class="tq-hoja" data-doblez="tres" role="button" tabindex="0" data-tq-fila="sub-{{ $e['id'] }}"
            aria-label="{{ $e['codigo'] }} · {{ $e['subcontratista'] }}: abrir la ficha"
            x-on:click="$dispatch('tq-abrir-hoja', { id: {{ $e['id'] }} })" x-on:keydown.enter.prevent="$dispatch('tq-abrir-hoja', { id: {{ $e['id'] }} })">
            <span class="tq-hoja-pliegue" data-esquina="arriba-der"></span>
            <span class="tq-hoja-pliegue" data-esquina="abajo-der"></span>
            <span class="tq-hoja-pliegue" data-esquina="abajo-izq"></span>
            <header class="tq-hoja-membrete">
                <div class="tq-hoja-codigo">{{ $e['codigo'] }}</div>
                <div class="tq-hoja-estado" data-color="{{ $color }}">{{ $e['estado_texto'] }}</div>
                <span class="tq-hoja-sello">@include('nucleo::filament.cintas', ['avisos' => $e['cintas']])</span>
            </header>
            <div class="tq-hoja-cuerpo" style="gap: 9px">
                <div style="display: flex; gap: 12px; align-items: center">
                    <span class="tq-sc-pagado" title="Pagado / monto del subcontrato"><b>{{ $C::pct($e['pagado_pct']) }}</b><small>PAGADO</small></span>
                    <span style="min-width: 0">
                        <span class="tq-hoja-suave tq-sc-corta" style="display: block; font-size: 11px">{{ $e['subcontratista'] }}</span>
                        <span style="display: block; font-size: 13px; font-weight: 600; line-height: 1.3">{{ $e['objeto'] }}</span>
                    </span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 10px">
                    <span class="tq-sc-mono" style="font-size: 15px; font-weight: 600">{{ $C::soles($e['monto']) }}@if ($e['adendas'] !== [])<small class="tq-hoja-suave" style="font-family: inherit; font-size: 10px; font-weight: 500"> · con {{ count($e['adendas']) }} {{ count($e['adendas']) === 1 ? 'adenda' : 'adendas' }}</small>@endif</span>
                    <span class="tq-hoja-suave tq-sc-corta" style="font-size: 11px" title="{{ $e['proyecto_nombre'] }}">{{ \Illuminate\Support\Str::limit($e['proyecto_nombre'], 38) }}</span>
                </div>
                @include('valorizaciones::subcontratos.barra', ['e' => $e])
                <div class="tq-hoja-suave" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 2px 12px; font-size: 11px">
                    <span>{{ $leyenda }}</span>
                    @include('valorizaciones::subcontratos.aviso', ['e' => $e])
                </div>
                <div class="tq-sc-pie tq-hoja-suave">
                    @if ($e['anulado'])
                        Anulado el {{ \Carbon\CarbonImmutable::parse($e['anulado_el'])->format('d/m/Y') }} · {{ $e['anulacion_motivo'] === 'otro' ? $e['anulacion_detalle'] : (\App\Modules\Erp\Valorizaciones\Services\SubcontratosService::MOTIVOS_ANULAR[$e['anulacion_motivo']] ?? '') }}
                    @else
                        {{ bccomp($e['adelanto'], '0', 2) === 0 ? 'Sin adelanto' : 'Adelanto por amortizar '.$C::soles($e['por_amortizar']) }}
                        · {{ $e['terminado'] && bccomp($e['retencion'], '0', 2) > 0 ? 'retención por devolver' : 'retenido' }} {{ $C::soles($e['retencion']) }}
                    @endif
                </div>
            </div>
        </article>
    </div>
</div>
