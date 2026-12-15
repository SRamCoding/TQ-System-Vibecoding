{{--
    Observación 23.2 (MV-201, lienzo `campanias-tarjetas/Main.dc.html`, columna «A · El veredicto arriba»): la tarjeta de
    una campaña dice primero si valió la pena. De arriba hacia abajo: cabecera (nombre; tipo · fechas; estado en pastilla
    y el menú «⋯» con los atajos), el veredicto en un recuadro de color (el retorno en grande y la frase que lo explica;
    debajo, lo esperado de las abiertas), el embudo dibujado como embudo (tres franjas que se angostan, cada una abre su
    lista al medio), la plata en una línea (invertido de presupuesto · ganado) y los avisos al pie. Clic en el resto de la
    tarjeta: la ficha de la campaña. Recibe `$t` (CampaniasService::tarjeta), `$soles`, `$veces` y `$puede`.
--}}
@php
    $sinGasto = bccomp((string) $t['gastado'], '0', 2) <= 0;
    $r = $t['retorno'];
    $nAbiertas = count($t['esperadoDetalle']);
    $tono = $sinGasto ? 'gris' : ((float) $r >= 1 ? 'verde' : 'coral');
    $frase = match (true) {
        $sinGasto => $t['estado'] === 'planificada' ? 'todavía no empieza' : null,
        (float) $r >= 1 => 'por cada S/ 1, volvieron S/ '.number_format((float) $r, 2).' de ganancia',
        (float) $r > 0 => 'por cada S/ 1, volvieron S/ '.number_format((float) $r, 2),
        (float) $r < 0 => 'por cada S/ 1, se perdieron S/ '.number_format(abs((float) $r), 2),
        default => 'todavía no vuelve nada de lo invertido',
    };
    $debajo = match (true) {
        $sinGasto && $t['estado'] === 'planificada' => trim(($t['conPresupuesto'] ? 'Presupuesto '.$soles($t['presupuesto']).' · ' : '').'empieza el '.$t['empieza']),
        $sinGasto || $t['esperado'] === null => null,
        $t['ganadas'] > 0 => '+ '.$veces($t['esperado']).' esperado de '.($nAbiertas === 1 ? 'la oportunidad que sigue abierta' : "las {$nAbiertas} oportunidades que siguen abiertas"),
        default => '+ '.$veces($t['esperado']).' esperado de '.($nAbiertas === 1 ? 'la oportunidad abierta' : "las {$nAbiertas} oportunidades abiertas"),
    };
    // El detalle de MV-105 al pasar el puntero, con el margen de lo ganado (ya no es un renglón de la tarjeta).
    $ayuda = [];
    if (! $sinGasto) {
        $ayuda[] = 'Retorno = margen de lo ganado ÷ lo invertido: '.$soles($t['margen']).' ÷ '.$soles($t['gastado']).' = '.$veces($r).'.';
        $ayuda[] = 'Margen de lo ganado'.($t['margenPrevisto'] && $t['ganadas'] > 0 ? ' (previsto)' : '').': '.$soles($t['margen']);
        if ($t['esperado'] !== null) {
            $ayuda[] = 'Esperado: de lo que sigue abierto se espera S/ '.number_format((float) $t['esperado'], 2).' de ganancia por cada S/ 1 (margen previsto × probabilidad de su etapa).';
        }
        foreach ($t['esperadoDetalle'] as $d) {
            $ayuda[] = '· '.$d['nombre'].' — '.$d['etapa'].' '.$d['probabilidad'].' % × margen S/ '.number_format((float) $d['margen'], 0).($d['supuesto'] ? ' (sin cotización: monto × margen mínimo)' : '').' = S/ '.number_format((float) $d['aporta'], 0);
        }
    } else {
        $ayuda[] = 'Sin gasto registrado: el retorno se calcula cuando la campaña tenga gastos.';
    }
    $estados = ['planificada' => 'Planificada', 'en_curso' => 'En curso', 'terminada' => 'Terminada'];
    $ya = $t['listaRegistrados'] === [] ? 'Ninguno ya registrado' : $t['yaRegistrados'].' ya registrados:'."\n".implode("\n", array_slice($t['listaRegistrados'], 0, 12)).(count($t['listaRegistrados']) > 12 ? "\n…" : '');
@endphp
<article class="tq-camp-card tq-ct" wire:key="camp-{{ $t['id'] }}"
    data-tq-enlace="{{ \App\Modules\Crm\Campanias\Filament\Resources\Campanias\Pages\VerCampania::getUrl(['record' => $t['id']]) }}">
    <div class="tq-ct-cab">
        <div style="min-width: 0">
            <div class="tq-ct-nombre">{{ $t['nombre'] }}</div>
            <div class="tq-ct-tipo">{{ $t['tipo'] }} · {{ $t['fechas'] }}</div>
        </div>
        <span class="tq-ct-der">
            <span class="tq-ct-estado" data-estado="{{ $t['estado'] }}">{{ $estados[$t['estado']] ?? $t['estado'] }}</span>
            <x-filament::dropdown placement="bottom-end" teleport>
                <x-slot name="trigger">
                    <button type="button" class="tq-ct-mas" aria-label="Más acciones de {{ $t['nombre'] }}" title="Formulario y QR, Registrar gasto, Ver contactos">⋯</button>
                </x-slot>
                <x-filament::dropdown.list>
                    <x-filament::dropdown.list.item icon="heroicon-o-qr-code" wire:click="sobre('formulario', {{ $t['id'] }})">Formulario y QR</x-filament::dropdown.list.item>
                    @if ($puede)
                        <x-filament::dropdown.list.item icon="heroicon-o-banknotes" wire:click="sobre('registrarGasto', {{ $t['id'] }})">Registrar gasto</x-filament::dropdown.list.item>
                    @endif
                    <x-filament::dropdown.list.item icon="heroicon-o-users" wire:click="verAtajo('contactos', {{ $t['id'] }})">Ver contactos</x-filament::dropdown.list.item>
                </x-filament::dropdown.list>
            </x-filament::dropdown>
        </span>
    </div>

    <div class="tq-ct-veredicto" data-tono="{{ $tono }}" title="{{ implode("\n", $ayuda) }}">
        <div class="tq-ct-linea">
            @if ($sinGasto)
                <span class="tq-ct-sin">sin gasto</span>
            @else
                <span class="tq-ct-veces">{{ $veces($r ?? '0') }}</span>
            @endif
            @if ($frase !== null)<span class="tq-ct-frase">{{ $frase }}</span>@endif
        </div>
        @if ($debajo !== null)<div class="tq-ct-debajo">{{ $debajo }}</div>@endif
    </div>

    <div class="tq-ct-embudo">
        <button type="button" data-atajo class="tq-ct-franja f1" wire:click="verAtajo('contactos', {{ $t['id'] }})"><b>{{ $t['contactos'] }}</b> {{ $t['contactos'] === 1 ? 'contacto' : 'contactos' }} · <span class="tq-camp-ya" title="{{ $ya }}">{{ $t['nuevos'] }} {{ $t['nuevos'] === 1 ? 'nuevo' : 'nuevos' }}</span></button>
        <button type="button" data-atajo class="tq-ct-franja f2" wire:click="verAtajo('oportunidades', {{ $t['id'] }})"><b>{{ $t['oportunidades'] }}</b> {{ $t['oportunidades'] === 1 ? 'oportunidad' : 'oportunidades' }}</button>
        <button type="button" data-atajo class="tq-ct-franja f3" data-cero="{{ $t['ganadas'] === 0 ? '1' : '0' }}" wire:click="verAtajo('ganadas', {{ $t['id'] }})"><b>{{ $t['ganadas'] }}</b> {{ $t['ganadas'] === 1 ? 'ganada' : 'ganadas' }}</button>
    </div>

    <div class="tq-ct-plata">
        <span data-atajo role="button" tabindex="0" class="tq-camp-atajo" wire:click="verAtajo('gastos', {{ $t['id'] }})"
            title="{{ $t['porContactoNuevo'] === null ? 'Ver los gastos' : 'Costo por contacto nuevo: '.$soles($t['porContactoNuevo']) }}">
            Invertido <b @if ($t['sePaso']) style="color: var(--c-coral)" @endif>{{ $soles($t['gastado']) }}</b>
            {{ $t['conPresupuesto'] ? 'de '.$soles($t['presupuesto']) : '· sin presupuesto' }}
        </span>
        <span>Ganado <b>{{ $soles($t['ganado']) }}</b></span>
    </div>

    @if ($t['sinAtender'] > 0 || $t['destinatarios'] > 0)
        <div class="tq-ct-avisos">
            @if ($t['sinAtender'] > 0)<span class="tq-ct-aviso">● {{ $t['sinAtender'] }} {{ $t['sinAtender'] === 1 ? 'contacto sin atender' : 'contactos sin atender' }} hace 3 días</span>@endif
            @if ($t['destinatarios'] > 0)<span class="tq-ct-clientes">{{ $t['destinatarios'] }} {{ $t['destinatarios'] === 1 ? 'cliente' : 'clientes' }} en el seguimiento</span>@endif
        </div>
    @endif
</article>
