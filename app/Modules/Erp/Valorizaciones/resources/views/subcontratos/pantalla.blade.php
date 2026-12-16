{{--
    Observaciones 6, punto 12, y 22.2 (MV-194): Subcontratos. Las cifras, la bandeja «Por aprobar» (si hay pendientes),
    los filtros en una columna a la izquierda (Estado, Avisos, Proyecto, Contrato, Subcontratista, Año) y, a la derecha,
    el buscador, el orden y las hojas engrapadas con su pie de páginas. Un clic en una hoja abre su ficha al centro.
--}}
@php
    $C = \App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos::class;
    $d = $this->datos();
    $cf = $d['cifras'];
    $grupos = [
        ['Estado', 'estados', $d['opciones']['estados'], false],
        ['Avisos', 'avisos', $d['opciones']['avisos'], true],
        ['Proyecto', 'proyectos', $d['opciones']['proyectos'], false],
        ['Contrato', 'contratos', $d['opciones']['contratos'], false],
        ['Subcontratista', 'subcontratistas', $d['opciones']['subcontratistas'], false],
        ['Año', 'anios', $d['opciones']['anios'], false],
    ];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.hoja.estilos')
    @include('nucleo::filament.hoja.ventana', $this->ventanaDeHoja())
    <div class="tq-sc" style="display: flex; flex-direction: column; gap: 18px">
        @include('valorizaciones::subcontratos.estilos')

        {{-- MV-173: toda cifra se presiona y abre su «De dónde sale». --}}
        <div class="tq-sc-cifras">
            <button type="button" class="tq-sc-cifra" data-cifra="vigentes" wire:click="mountAction('deDondeSale', { clave: 'vigentes' })"><b class="tq-sc-num">{{ $cf['vigentes'] }}</b><span>Subcontratos vigentes</span></button>
            <button type="button" class="tq-sc-cifra" data-cifra="comprometido" wire:click="mountAction('deDondeSale', { clave: 'comprometido' })"><b class="tq-sc-num">{{ $C::soles($cf['comprometido']) }}</b><span>Comprometido</span></button>
            <button type="button" class="tq-sc-cifra" data-cifra="por_aprobar" wire:click="mountAction('deDondeSale', { clave: 'por_aprobar' })"><b class="tq-sc-num">{{ $cf['por_aprobar_cantidad'] }} · {{ $C::soles($cf['por_aprobar']) }}</b><span>Por aprobar</span></button>
            <button type="button" class="tq-sc-cifra" data-cifra="por_pagar" wire:click="mountAction('deDondeSale', { clave: 'por_pagar' })"><b class="tq-sc-num">{{ $C::soles($cf['por_pagar']) }}</b><span>Por pagar</span></button>
            <button type="button" class="tq-sc-cifra" data-cifra="retenciones" wire:click="mountAction('deDondeSale', { clave: 'retenciones' })"><b class="tq-sc-num">{{ $C::soles($cf['retenciones']) }}</b><span>Retenciones por devolver</span></button>
        </div>

        @if ($d['bandeja'] !== [])
            <section class="tq-sc-bandeja" aria-label="Por aprobar">
                <h3>Por aprobar · {{ count($d['bandeja']) }}</h3>
                @foreach ($d['bandeja'] as $v)
                    @php $e = $v['sc']; @endphp
                    <div class="tq-sc-pend" wire:key="pend-{{ $v['id'] }}">
                        <span class="tq-sc-avatar" aria-hidden="true">{{ $e['iniciales'] }}</span>
                        <div style="min-width: 0; display: flex; flex-direction: column; gap: 1px">
                            <span class="tq-sc-corta" style="font-weight: 700; font-size: 14px">{{ $e['subcontratista'] }}</span>
                            <span class="tq-sc-suave" style="font-size: 12px">{{ $e['codigo'] }} · val. {{ $v['numero'] }} · {{ $v['periodo'] }} · avance {{ $C::pct($v['avance_pct']) }}@if ($v['dias'] > 0) · espera {{ $v['dias'] }} {{ $v['dias'] === 1 ? 'día' : 'días' }}@endif</span>
                        </div>
                        <div class="tq-sc-cuenta tq-sc-num">
                            <span title="Monto">{{ $C::soles($v['monto']) }}</span> <span class="tq-sc-suave">−</span> <span title="Amortización del adelanto">{{ $C::soles($v['amortizacion']) }}</span>
                            <span class="tq-sc-suave">−</span> <span title="Retención de garantía">{{ $C::soles($v['retencion']) }}</span> <span class="tq-sc-suave">=</span> <b title="Neto a pagar">{{ $C::soles($v['neto']) }}</b>
                        </div>
                        <div style="display: flex; align-items: center; gap: 12px; justify-content: flex-end; flex-wrap: wrap; font-size: 12px">
                            @include('valorizaciones::subcontratos.aviso', ['e' => $e])
                            @if ($C::puedeGestionar())
                                <x-filament::button size="sm" color="success" icon="heroicon-o-check" wire:click="mountAction('aprobar', { id: {{ $v['id'] }} })">Aprobar</x-filament::button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        <div class="tq-sc-cuerpo">
            <aside class="tq-sc-filtros" aria-label="Filtros">
                @if ($d['conFiltros'])
                    <x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark">Limpiar</x-filament::link>
                @endif
                @foreach ($grupos as [$titulo, $prop, $ops, $conPunto])
                    @continue($ops === [])
                    <div class="tq-sc-grupo">
                        <h3>{{ $titulo }}</h3>
                        @foreach ($ops as $clave => $op)
                            <label @class(['tq-sc-op', 'tq-cero' => $op['cantidad'] === 0]) @if (! empty($op['titulo'])) title="{{ $op['titulo'] }}" @endif>
                                <x-filament::input.checkbox wire:model.live="{{ $prop }}" value="{{ $clave }}" />
                                @if ($conPunto)<span class="tq-p" data-tono="{{ $op['tono'] }}"></span>@endif
                                <span class="tq-sc-corta">{{ $op['etiqueta'] }}</span><span class="tq-n">{{ $op['cantidad'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </aside>

            <section style="min-width: 0">
                <div class="tq-sc-barra-arriba tq-arranque">
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Subcontratista, objeto, código o contrato" aria-label="Buscar subcontratos" />
                    </x-filament::input.wrapper>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="orden" aria-label="Orden">
                            @foreach ($C::ORDENES as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @include('nucleo::filament.arranque.botones')
                </div>
                <p class="tq-sc-suave" style="font-size: 13px; margin-bottom: 4px">{{ $d['total'] }} de {{ count($d['todos']) }} subcontratos</p>
                <div class="tq-sc-grilla">
                    @forelse ($d['tarjetas'] as $e)
                        @include('valorizaciones::subcontratos.tarjeta', ['e' => $e])
                    @empty
                        <p class="tq-sc-suave" style="font-size: 14px">Ningún subcontrato con estos filtros.</p>
                    @endforelse
                </div>
                <div style="margin-top: 18px">@include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pie']])</div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
