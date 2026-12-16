{{--
    Observación 23.3 (MV-202, lienzo `campanias-tarjetas/Canales.dc.html`): cómo rinde cada canal, en lista para comparar.
    Arriba cuatro cifras (contactos y por cuántos canales, calificados, el que trae más y el que rinde más); una fila por
    canal con contactos (ícono, nombre y nota; barra en capas contactos → calificados → ganados; lo ganado; lo gastado y
    el costo por contacto; el retorno en pastilla) y al pie los canales sin contactos. Nunca queda vacía: si el periodo
    elegido no tiene contactos se muestra el siguiente más amplio con una franja que lo dice. Clic en una fila: Mis
    oportunidades con ese canal. Recibe `$canales` (CampaniasService::canales), `$periodo` (el elegido), `$mostrado` (el
    que se muestra), `$soles` y `$veces`.
--}}
@php
    $c = $canales['cifras'];
    $textos = \App\Modules\Crm\Campanias\Services\CampaniasService::TEXTO_PERIODO;
    $este = ['mes' => 'Este mes', 'trimestre' => 'Este trimestre', 'anio' => 'Este año'];
    $el = ['mes' => 'el mes', 'trimestre' => 'el trimestre', 'anio' => 'el año'];
    $ampliado = $mostrado !== $periodo;
    $max = max(1, ...array_map(fn ($t) => $t['contactos'], $canales['tarjetas'] ?: [['contactos' => 1]]));
    $w = fn (int $n) => round($n * 100 / $max, 1).'%';
@endphp
<style>
    .tq-can-franja { display: flex; align-items: center; gap: 10px; border-radius: 12px; padding: 10px 14px; font-size: 13px; background: color-mix(in oklab, var(--c-turquesa) 9%, var(--c-sup)); color: color-mix(in oklab, var(--c-turquesa) 75%, var(--tq-texto, #24221E)); }
    .tq-can-franja .p { width: 8px; height: 8px; border-radius: 50%; background: var(--c-turquesa); flex: none; }
    .tq-can-franja button { border: 0; background: none; font: inherit; font-weight: 600; color: var(--c-turquesa); cursor: pointer; margin-inline-start: auto; white-space: nowrap; }
    .tq-can-franja button:hover, .tq-can-franja button:focus-visible { text-decoration: underline; text-underline-offset: 3px; outline: none; }
    .tq-can-cuatro { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 1000px) { .tq-can-cuatro { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .tq-can-lista { overflow: hidden; }
    .tq-can-fila { display: grid; grid-template-columns: 220px minmax(0, 1fr) 130px 150px 110px; gap: 16px; align-items: center; padding: 14px 20px; border-bottom: 1px solid var(--c-linea); color: inherit; text-decoration: none; }
    .tq-can-cab { font-size: 12px; color: var(--c-suave); padding-block: 11px; }
    a.tq-can-fila { transition: background .15s; }
    a.tq-can-fila:hover, a.tq-can-fila:focus-visible { background: color-mix(in oklab, var(--c-turquesa) 5%, var(--c-sup)); outline: none; }
    @media (max-width: 1000px) { .tq-can-fila { grid-template-columns: 1fr 1fr; } .tq-can-cab { display: none; } }
    .tq-can-icono { width: 32px; height: 32px; border-radius: 9px; background: color-mix(in oklab, var(--c-turquesa) 12%, var(--c-sup)); color: var(--c-turquesa); display: inline-flex; align-items: center; justify-content: center; flex: none; }
    .tq-can-nombre { font-size: 14px; font-weight: 600; display: block; }
    .tq-can-nota { font-size: 12px; color: var(--c-suave); display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tq-can-capas { position: relative; display: block; height: 12px; border-radius: 6px; background: var(--c-pista); }
    .tq-can-capas span { position: absolute; inset-block: 0; left: 0; border-radius: 6px; }
    .tq-can-capas .l1 { background: color-mix(in oklab, var(--c-turquesa) 30%, var(--c-sup)); }
    .tq-can-capas .l2 { background: color-mix(in oklab, var(--c-turquesa) 62%, var(--c-sup)); }
    .tq-can-capas .l3 { background: var(--c-turquesa); }
    .tq-can-embudo { font-size: 12px; color: var(--c-suave); margin-top: 5px; font-variant-numeric: tabular-nums; }
    .tq-can-embudo b { color: var(--tq-texto, inherit); font-weight: 650; }
    .tq-can-num { text-align: right; font-variant-numeric: tabular-nums; font-size: 13px; }
    .tq-can-num small { display: block; font-size: 12px; color: var(--c-suave); }
    .tq-can-pastilla { display: inline-block; font-size: 13px; font-weight: 700; padding: 4px 10px; border-radius: 8px; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-can-pastilla[data-tono="verde"] { color: var(--c-verde); background: color-mix(in oklab, var(--c-verde) 12%, var(--c-sup)); }
    .tq-can-pastilla[data-tono="coral"] { color: var(--c-coral); background: color-mix(in oklab, var(--c-coral) 12%, var(--c-sup)); }
    .tq-can-pastilla[data-tono="gris"] { color: var(--c-suave); background: var(--c-gris-fondo); font-weight: 600; }
    .tq-can-pie { padding: 12px 20px; font-size: 13px; color: var(--c-suave); }
    .tq-can-barra { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; }
    .tq-can-orden { border: 1px solid var(--c-borde); border-radius: 999px; background: var(--c-sup); font-size: 13px; height: 30px; padding: 0 2rem 0 12px; color: inherit; }
</style>

@if ($ampliado)
    <div class="tq-can-franja" role="status">
        <span class="p"></span>
        <span>{{ $este[$periodo] }} todavía no entró nadie por ningún canal, así que se muestra {{ $el[$mostrado] }}.</span>
        <button type="button" wire:click="$set('soloPeriodo', true)">Ver solo {{ mb_strtolower($este[$periodo]) }}</button>
    </div>
@endif

@if ($canales['tarjetas'] === [])
    <div class="tq-camp-card" style="padding: 2.5rem; text-align: center; color: var(--c-suave)">
        {{ $este[$mostrado] }} todavía no entró nadie por ningún canal.
        @if ($this->soloPeriodo && $mostrado !== 'anio')
            <div style="margin-top: 10px"><x-filament::link tag="button" wire:click="$set('soloPeriodo', false)">Ver el periodo más amplio con contactos</x-filament::link></div>
        @endif
    </div>
@else
    <section class="tq-can-cuatro" aria-label="Resumen de los canales">
        <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'canal-leads' })"><div class="t">Contactos {{ $textos[$mostrado] }}</div><div class="v">{{ $c['contactos'] }}</div><div class="d">por {{ $c['canales'] }} {{ $c['canales'] === 1 ? 'canal' : 'canales' }}</div></button>
        <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'canal-calificados' })"><div class="t">Calificados</div><div class="v">{{ $c['calificados'] }}</div><div class="d">{{ $c['tasa'] }} % de los contactos</div></button>
        <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'canal-mas-leads' })"><div class="t">El que trae más</div><div class="v">{{ $c['masLeads']['nombre'] ?? '—' }}</div><div class="d">{{ $c['masLeads'] === null ? 'sin contactos' : $c['masLeads']['contactos'].' contactos · '.$c['masLeads']['ganadas'].' '.($c['masLeads']['ganadas'] === 1 ? 'ganado' : 'ganados') }}</div></button>
        <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'canal-rinde' })"><div class="t">El que rinde más</div><div class="v" style="color: {{ $c['rinde'] !== null && (float) $c['rinde']['retorno'] >= 1 ? 'var(--c-verde)' : 'inherit' }}">{{ $c['rinde']['nombre'] ?? '—' }}</div><div class="d">{{ $c['rinde'] === null ? 'ningún canal con gasto' : $veces($c['rinde']['retorno']).' de retorno' }}</div></button>
    </section>

    <div class="tq-can-barra">
        <x-filament::link tag="a" href="/entrada/prueba" target="_blank" icon="heroicon-o-globe-alt" size="sm">Probar la entrada de la página web</x-filament::link>
        <select class="tq-can-orden" wire:model.live="ordenCanales" aria-label="Ordenar los canales">
            <option value="leads">Ordenar: contactos</option>
            <option value="ganado">Ordenar: ganado</option>
            <option value="retorno">Ordenar: retorno</option>
        </select>
    </div>

    <section class="tq-camp-card tq-can-lista" aria-label="Canales {{ $textos[$mostrado] }}">
        <div class="tq-can-fila tq-can-cab"><span>Canal</span><span>Contactos → calificados → ganados</span><span style="text-align: right">Ganado</span><span style="text-align: right">Gastado · por contacto</span><span style="text-align: right">Retorno</span></div>
        @foreach ($canales['tarjetas'] as $t)
            @php
                $tono = $t['retorno'] === null ? 'gris' : ((float) $t['retorno'] >= 1 ? 'verde' : 'coral');
                $ayuda = $t['retorno'] === null ? 'Sin gasto en el periodo' : 'Margen de lo ganado '.$soles($t['margen']).' ÷ gastado '.$soles($t['gastado']).($t['esperado'] !== null ? ' · + '.$veces($t['esperado']).' esperado de las abiertas' : '');
            @endphp
            <a class="tq-can-fila" wire:key="canal-{{ $t['id'] }}" wire:navigate href="/oportunidades?etapa[0]=por_calificar&origen[0]={{ $t['codigo'] }}" title="Ver sus contactos en Mis oportunidades">
                <span style="display: flex; align-items: center; gap: 10px; min-width: 0">
                    <span class="tq-can-icono"><x-filament::icon :icon="$t['icono']" class="h-5 w-5" /></span>
                    <span style="min-width: 0"><span class="tq-can-nombre">{{ $t['nombre'] }}</span>@if ($t['nota'])<span class="tq-can-nota">{{ $t['nota'] }}</span>@endif</span>
                </span>
                <span>
                    <span class="tq-can-capas" aria-hidden="true">
                        <span class="l1" style="width: {{ $w($t['contactos']) }}"></span>
                        <span class="l2" style="width: {{ $w($t['calificados']) }}"></span>
                        <span class="l3" style="width: {{ $w($t['ganadas']) }}"></span>
                    </span>
                    <span class="tq-can-embudo" style="display: block"><b>{{ $t['contactos'] }}</b> {{ $t['contactos'] === 1 ? 'contacto' : 'contactos' }} → <b>{{ $t['calificados'] }}</b> {{ $t['calificados'] === 1 ? 'calificado' : 'calificados' }} → <b @if ($t['ganadas'] > 0) style="color: var(--c-turquesa)" @endif>{{ $t['ganadas'] }}</b> {{ $t['ganadas'] === 1 ? 'ganado' : 'ganados' }}</span>
                </span>
                <span class="tq-can-num">{{ $soles($t['ganado']) }}</span>
                <span class="tq-can-num">{{ $soles($t['gastado']) }}<small>{{ $t['porContacto'] === null ? 'sin gasto' : $soles($t['porContacto']).' por contacto' }}</small></span>
                <span style="text-align: right"><span class="tq-can-pastilla" data-tono="{{ $tono }}" title="{{ $ayuda }}">{{ $t['retorno'] === null ? 'sin gasto' : $veces($t['retorno']) }}</span></span>
            </a>
        @endforeach
        @if ($canales['sinContactos'] !== [])
            <div class="tq-can-pie">Sin contactos en {{ $el[$mostrado] }}: {{ implode(' · ', $canales['sinContactos']) }}</div>
        @endif
    </section>
@endif
