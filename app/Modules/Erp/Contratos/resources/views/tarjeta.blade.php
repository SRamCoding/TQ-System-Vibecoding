{{--
    Observación 22.2 (MV-194): la tarjeta de un contrato es «la hoja» (`nucleo::filament.hoja.estilos`): la esquina de
    arriba a la derecha doblada; el membrete con el código en letra de documento, el número de la entidad y el estado, y
    los avisos en cintas que cruzan su mitad derecha; en medio cliente, objeto, monto con la línea de solución, plazo,
    avance, hitos con «hoy» y penalidad; al pie la línea de firma y la carta fianza con su punto. Un clic (o Enter) abre
    la ficha completa en la ventana al centro; Ctrl+clic o la rueda, en otra pestaña. Recibe `$t` y `$gestiona`.
--}}
@php
    $ficha = \App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages\VerContrato::getUrl(['record' => $t['id']]);
    $aplicada = bccomp($t['aplicada'], '0', 2) > 0;
    $riesgo = bccomp($t['riesgo'], '0', 2) > 0;
@endphp
<div class="tq-hoja-sombra" wire:key="contrato-{{ $t['id'] }}">
    <article class="tq-hoja tq-ct-hoja" data-doblez="uno" data-tq-fila="contrato-{{ $t['id'] }}" data-contrato="{{ $t['id'] }}" data-tq-ficha="{{ $ficha }}"
        role="button" tabindex="0" aria-label="{{ $t['codigo'] }} · {{ $t['objeto'] }}"
        x-on:click="if (! $event.target.closest('[data-sin-panel]') && ! $event.ctrlKey && ! $event.metaKey && ! $event.shiftKey) $dispatch('tq-abrir-hoja', { id: {{ $t['id'] }} })"
        x-on:keydown.enter.prevent="$dispatch('tq-abrir-hoja', { id: {{ $t['id'] }} })">
        <span class="tq-hoja-pliegue" data-esquina="arriba-der" aria-hidden="true"></span>
        <header class="tq-hoja-membrete">
            <div class="tq-hoja-codigo">{{ $t['codigo'] }}</div>
            <div class="tq-hoja-suave">{{ $t['numero_entidad'] ?? 'Sin número de la entidad' }}@if ($t['tiene_adendas']) · con adendas @endif</div>
            <div class="tq-hoja-estado" data-color="{{ $t['estado_color'] }}">{{ $t['estado_etiqueta'] }}</div>
            @if ($t['avisos'] !== [])
                <span class="tq-hoja-sello">@include('nucleo::filament.cintas', ['avisos' => $t['avisos']])</span>
            @endif
        </header>
        <div class="tq-hoja-cuerpo">
            <div>
                <div class="tq-hoja-suave" style="font-size: 11px">{{ $t['cliente'] }}</div>
                <div class="tq-ct-objeto">{{ $t['objeto'] }}</div>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 10px">
                <span class="tq-ct-monto">S/ {{ number_format((float) $t['monto'], 2) }}</span>
                <span class="tq-hoja-suave" style="font-size: 11px; text-align: right">{{ $t['linea'] ?? '' }}</span>
            </div>

            @include('contratos::barras', ['t' => $t])

            <div class="tq-ct-penalidad">
                Penalidad diaria S/ {{ number_format((float) $t['diaria'], 2) }}
                @if ($aplicada)
                    · <span class="tq-ct-coral">aplicada S/ {{ number_format((float) $t['aplicada'], 2) }}</span>
                @endif
                @if ($riesgo)
                    · <span class="tq-ct-coral">en riesgo S/ {{ number_format((float) $t['riesgo'], 2) }}</span>
                @endif
            </div>

            <div class="tq-hoja-firma">
                <span class="tq-hoja-linea-firma">{{ $t['firma'] }}</span>
                <span class="tq-ct-semaforo" title="{{ $t['fianza']['banco'] ? $t['fianza']['banco'].' · S/ '.number_format((float) $t['fianza']['monto'], 2).' · vence '.$t['fianza']['vence'] : '' }}">
                    <span class="tq-ct-luz" data-tono="{{ $t['fianza']['tono'] }}" aria-hidden="true"></span>
                    <span @class(['tq-ct-coral' => $t['fianza']['tono'] === 'coral', 'tq-ct-ambar' => $t['fianza']['tono'] === 'ambar', 'tq-hoja-suave' => $t['fianza']['tono'] === 'gris'])>{{ $t['fianza']['texto'] }}</span>
                </span>
            </div>

            @if ($t['estado'] === 'borrador' && $gestiona)
                <div data-sin-panel>
                    <x-filament::button size="sm" color="success" icon="heroicon-o-check-badge" wire:click="mountAction('activar', { contrato: {{ $t['id'] }} })">Completar y activar</x-filament::button>
                </div>
            @endif
        </div>
    </article>
</div>
