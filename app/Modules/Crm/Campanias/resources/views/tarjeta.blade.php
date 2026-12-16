{{--
    Observación 24.1 (MV-207, lienzo `campanias-portada/Campanias.dc.html`): la tarjeta de una campaña, de tres en fila.
    De arriba abajo: nombre y estado en pastilla (con el menú «⋯» de los atajos); tipo · fechas; el veredicto en su
    recuadro (casi blanco, con el número en verde desde 1×, coral si menos, gris sin gasto o «—» si no empieza); el embudo como una barra con sus tres
    cifras (cada una abre su lista); invertido y ganado; los avisos al pie con un punto. Clic en el resto: la ficha de la
    campaña. Recibe `$t` (CampaniasService::tarjeta), `$soles`, `$veces` y `$puede`.
--}}
@php
    $sinGasto = bccomp((string) $t['gastado'], '0', 2) <= 0;
    $r = $t['retorno'];
    $nAbiertas = count($t['esperadoDetalle']);
    $tono = $sinGasto ? 'gris' : ((float) $r >= 1 ? 'verde' : 'coral');
    $planificada = $t['estado'] === 'planificada' && $sinGasto;
    $sePaso = $t['conPresupuesto'] && $t['sePaso'];
    $frase = match (true) {
        $planificada => 'Todavía no empieza',
        $sinGasto => $t['ganadas'] > 0 ? 'No costó nada y ya trajo '.($t['ganadas'] === 1 ? 'un proyecto' : $t['ganadas'].' proyectos') : 'No costó nada; todavía no hay ganadas',
        (float) $r >= 1 => 'Por cada S/ 1, volvieron S/ '.number_format((float) $r, 2).' de ganancia',
        (float) $r > 0 => 'Por cada S/ 1, volvieron solo S/ '.number_format((float) $r, 2),
        (float) $r < 0 => 'Por cada S/ 1, se perdieron S/ '.number_format(abs((float) $r), 2),
        default => 'Todavía no vuelve nada de lo invertido',
    };
    $debajo = match (true) {
        $sinGasto && $t['estado'] === 'planificada' => trim(($t['conPresupuesto'] ? 'presupuesto '.$soles($t['presupuesto']).' · ' : '').'empieza el '.$t['empieza']),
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
            <span class="tq-pf-pastilla" data-tono="{{ ['en_curso' => 'franja', 'planificada' => 'azul'][$t['estado']] ?? '' }}">{{ $estados[$t['estado']] ?? $t['estado'] }}</span>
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
        <span class="r {{ $sinGasto && ! $planificada ? 'corto' : '' }}">{{ $sinGasto ? ($planificada ? '—' : 'sin gasto') : $veces($r ?? '0') }}</span>
        <span class="f">{{ $frase }}{{ $debajo === null ? '' : ' · '.$debajo }}</span>
    </div>

    @php
        $base = max(1, $t['contactos']);
        $wGan = $t['ganadas'] > 0 ? max(3, min(100, round($t['ganadas'] * 100 / $base))) : 0;
        $wOpo = max(0, min(100, round($t['oportunidades'] * 100 / $base)) - $wGan);
    @endphp
    <div>
        <div class="tq-ct-barra" aria-hidden="true"><span class="g" style="width: {{ $wGan }}%"></span><span class="o" style="width: {{ $wOpo }}%"></span></div>
        <div class="tq-ct-embudo">
            <button type="button" data-atajo title="{{ $ya }}" wire:click="verAtajo('contactos', {{ $t['id'] }})"><b>{{ $t['contactos'] }}</b> {{ $t['contactos'] === 1 ? 'contacto' : 'contactos' }}</button>
            <button type="button" data-atajo wire:click="verAtajo('oportunidades', {{ $t['id'] }})">→ <b>{{ $t['oportunidades'] }}</b> {{ $t['oportunidades'] === 1 ? 'oportunidad' : 'oportunidades' }}</button>
            <button type="button" data-atajo wire:click="verAtajo('ganadas', {{ $t['id'] }})">→ <b>{{ $t['ganadas'] }}</b> {{ $t['ganadas'] === 1 ? 'ganada' : 'ganadas' }}</button>
        </div>
    </div>

    <div class="tq-ct-plata">
        <span data-atajo role="button" tabindex="0" class="tq-camp-atajo" wire:click="verAtajo('gastos', {{ $t['id'] }})"
            title="{{ ($t['conPresupuesto'] ? 'Presupuesto: '.$soles($t['presupuesto']) : 'Sin presupuesto').($t['porContactoNuevo'] === null ? '' : ' · Costo por contacto nuevo: '.$soles($t['porContactoNuevo'])) }}">Invertido <b>{{ $sinGasto && ! $planificada ? 'sin gasto' : $soles($t['gastado']) }}</b></span>
        <span>Ganado <b>{{ $planificada ? '—' : $soles($t['ganado']) }}</b></span>
    </div>

    @if ($t['sinAtender'] > 0)<div class="tq-ct-aviso" data-tono="ambar">{{ $t['sinAtender'] }} {{ $t['sinAtender'] === 1 ? 'contacto sin atender' : 'contactos sin atender' }} hace 3 días</div>@endif
    @if ($sePaso)<div class="tq-ct-aviso" data-tono="coral">Se pasó del presupuesto de {{ $soles($t['presupuesto']) }}</div>@endif
    @if ($t['destinatarios'] > 0)<div class="tq-ct-aviso">{{ $t['destinatarios'] }} {{ $t['destinatarios'] === 1 ? 'cliente' : 'clientes' }} en el seguimiento</div>@endif
</article>
