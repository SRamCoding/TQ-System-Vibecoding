{{--
    MV-079 (observación 7.6): la caja Campañas como los lienzos `campanias/Main.dc.html` (campañas con su retorno) y
    `Clientes.dc.html` (Volver a vender, observación 9.12). Chips arriba: Campañas · Canales · Volver a vender (el Radar del PAC espera decisión; el
    calendario, más adelante). Recibe `$periodo`, `$retorno`, `$pagina`, `$grupos`, `$canales`, `$periodoCanales`, `$cuantos` y `$puede` de `ListarCampanias`.
    Observación 23.3 (MV-202): cabecera común (vista con su cantidad, un solo periodo y «+ Nueva campaña»).
--}}
@php
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $veces = fn (?string $r) => $r === null ? '—' : rtrim(rtrim(number_format((float) $r, 1), '0'), '.').'×';
@endphp
<div class="tq-camp">
    <style>
        .tq-camp { --c-sup: var(--tq-superficie, #fff); --c-borde: var(--tq-borde, #E5E0D6); --c-linea: color-mix(in oklch, #EFEBE3 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #EFEBE3)); --c-suave: var(--tq-texto-suave, #5F5B53); --c-gris-fondo: color-mix(in oklch, #F1EEE7 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F1EEE7));
            --c-turquesa: color-mix(in oklch, #0E8FAE calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #0E8FAE)); --c-azul: color-mix(in oklch, #24389C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #24389C)); --c-azul-fondo: color-mix(in oklch, #E8ECFB calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #E8ECFB)); --c-azul-borde: color-mix(in oklch, #C6D0F5 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C6D0F5)); --c-verde: color-mix(in oklch, #2F7D4F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F7D4F)); --c-coral: color-mix(in oklch, #D9534A calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #D9534A)); --c-pista: color-mix(in oklch, #EFEBE3 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #EFEBE3));
            display: flex; flex-direction: column; gap: 16px; }
        .dark .tq-camp { --c-sup: var(--tq-superficie, #2B2925); --c-borde: var(--tq-borde, #45413A); --c-linea: color-mix(in oklch, #3A3731 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3A3731)); --c-suave: var(--tq-texto-suave, #A8ADB4); --c-gris-fondo: color-mix(in oklch, #3A3731 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3A3731));
            --c-turquesa: color-mix(in oklch, #4DCFEA calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #4DCFEA)); --c-azul: color-mix(in oklch, #9DB0FF calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #9DB0FF)); --c-azul-fondo: color-mix(in oklch, #2A3150 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2A3150)); --c-azul-borde: color-mix(in oklch, #3E4A7A calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3E4A7A)); --c-verde: color-mix(in oklch, #8FD3A5 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #8FD3A5)); --c-coral: color-mix(in oklch, #FF8A75 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #FF8A75)); --c-pista: color-mix(in oklch, #3A3731 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3A3731)); }
        .tq-camp-card { background: var(--c-sup); border: 1px solid var(--c-borde); border-radius: 14px; }
        .tq-camp-chips { display: flex; gap: 8px; flex-wrap: wrap; }
        .tq-camp-chip { display: inline-flex; align-items: center; gap: 6px; height: 30px; padding: 0 12px; border-radius: 999px; border: 1px solid var(--c-borde); background: var(--c-sup); font-size: 13px; }
        .tq-camp-chip .n { font-size: 11px; font-weight: 600; color: var(--c-suave); background: var(--c-gris-fondo); border-radius: 999px; padding: 1px 7px; }
        .tq-camp-chip[aria-pressed="true"] { background: var(--c-azul-fondo); border-color: var(--c-azul-borde); color: var(--c-azul); font-weight: 600; }
        .tq-camp-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 12px; }
        .tq-camp-cifra { padding: 14px 16px; text-align: left; font: inherit; color: inherit; }
        button.tq-camp-cifra { cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        button.tq-camp-cifra:hover { border-color: color-mix(in oklab, var(--primary-600) 45%, transparent); box-shadow: 0 4px 14px rgb(0 0 0 / .06); }
        button.tq-camp-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-camp-cifra .t { font-size: 12px; color: var(--c-suave); }
        .tq-camp-cifra .v { font-size: 22px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-camp-cifra .d { font-size: 12px; color: var(--c-suave); }
        .tq-camp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(21rem, 1fr)); gap: 14px; }
        .tq-camp-tarjeta { padding: 16px 18px; display: flex; flex-direction: column; gap: 12px; }
        .tq-camp-tag { font-size: 11px; font-weight: 600; border-radius: 6px; padding: 2px 8px; background: var(--c-gris-fondo); color: var(--c-suave); }
        .tq-camp-embudo { display: grid; grid-template-columns: 6.5rem 1fr auto; gap: 6px 10px; align-items: center; font-size: 12px; color: var(--c-suave); }
        .tq-camp-embudo .barra { height: 10px; border-radius: 99px; background: var(--c-pista); }
        .tq-camp-embudo .barra span { display: block; height: 10px; border-radius: 99px; background: var(--c-turquesa); }
        .tq-camp-llegaron { font-size: 13px; }
        .tq-camp-llegaron b { font-size: 15px; }
        .tq-camp-atajo { cursor: pointer; border-radius: 4px; }
        .tq-camp-atajo:hover, .tq-camp-atajo:focus-visible { text-decoration: underline; text-underline-offset: 3px; color: var(--c-azul); outline: none; }
        .tq-camp-ya { text-decoration: underline dotted; text-underline-offset: 3px; cursor: help; }
        .tq-camp-fila { display: flex; justify-content: space-between; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-camp-fila span:first-child { color: var(--c-suave); }
        .tq-camp-acciones { display: flex; gap: 8px; flex-wrap: wrap; border-top: 1px solid var(--c-linea); padding-top: 12px; }
        .tq-camp-grupo { padding: 18px; display: flex; flex-direction: column; gap: 10px; }
        .tq-camp-lista { padding: 6px 0; }
        .tq-camp-lista label { display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-top: 1px solid var(--c-linea); font-size: 14px; }
        /* Observación 23.2 (MV-201): la tarjeta con el veredicto arriba. */
        .tq-ct { padding: 18px 20px; display: flex; flex-direction: column; gap: 14px; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .tq-ct:hover { border-color: color-mix(in oklab, var(--primary-600) 40%, var(--c-borde)); box-shadow: 0 6px 18px -8px rgb(0 0 0 / .18); }
        .tq-ct-cab { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; }
        .tq-ct-nombre { font-size: 15px; font-weight: 650; line-height: 1.3; }
        .tq-ct-tipo { font-size: 12px; color: var(--c-suave); margin-top: 2px; }
        .tq-ct-der { display: inline-flex; gap: 6px; align-items: center; flex: none; }
        .tq-ct-estado { font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; white-space: nowrap; background: var(--c-gris-fondo); color: var(--c-suave); }
        .tq-ct-estado[data-estado="en_curso"] { background: color-mix(in oklab, var(--c-verde) 14%, var(--c-sup)); color: var(--c-verde); }
        .tq-ct-estado[data-estado="planificada"] { background: var(--c-azul-fondo); color: var(--c-azul); }
        .tq-ct-mas { width: 30px; height: 26px; border-radius: 7px; border: 0; background: var(--c-gris-fondo); color: var(--c-suave); font-size: 15px; line-height: 1; cursor: pointer; }
        .tq-ct-mas:hover, .tq-ct-mas:focus-visible { color: var(--c-azul); outline: 2px solid color-mix(in oklab, var(--primary-600) 40%, transparent); }
        .tq-ct-veredicto { border-radius: 12px; padding: 12px 14px; --v: var(--c-suave); background: var(--c-gris-fondo); cursor: help; }
        .tq-ct-veredicto[data-tono="verde"] { --v: var(--c-verde); background: color-mix(in oklab, var(--c-verde) 9%, var(--c-sup)); }
        .tq-ct-veredicto[data-tono="coral"] { --v: var(--c-coral); background: color-mix(in oklab, var(--c-coral) 9%, var(--c-sup)); }
        .tq-ct-linea { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; color: var(--v); }
        .tq-ct-veces { font-size: 30px; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
        .tq-ct-sin { font-size: 18px; font-weight: 600; }
        .tq-ct-frase { font-size: 13px; }
        .tq-ct-debajo { font-size: 12px; color: var(--c-suave); margin-top: 3px; }
        .tq-ct-embudo { display: flex; flex-direction: column; align-items: center; gap: 3px; }
        .tq-ct-franja { box-sizing: border-box; padding: 6px 0; border: 0; text-align: center; font: inherit; font-size: 12px; color: inherit; cursor: pointer; font-variant-numeric: tabular-nums; }
        .tq-ct-franja:hover b, .tq-ct-franja:focus-visible b { text-decoration: underline; text-underline-offset: 3px; }
        .tq-ct-franja:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 1px; }
        .tq-ct-franja.f1 { width: 100%; clip-path: polygon(0 0, 100% 0, 92% 100%, 8% 100%); background: color-mix(in oklab, var(--c-turquesa) 16%, var(--c-sup)); }
        .tq-ct-franja.f2 { width: 84%; clip-path: polygon(0 0, 100% 0, 90% 100%, 10% 100%); background: color-mix(in oklab, var(--c-turquesa) 34%, var(--c-sup)); }
        .tq-ct-franja.f3 { width: 66%; clip-path: polygon(0 0, 100% 0, 88% 100%, 12% 100%); background: var(--c-turquesa); color: #fff; }
        .tq-ct-franja.f3[data-cero="1"] { background: var(--c-gris-fondo); color: var(--c-suave); }
        .dark .tq-ct-franja.f1 { background: color-mix(in oklab, var(--c-turquesa) 24%, var(--c-sup)); }
        .dark .tq-ct-franja.f2 { background: color-mix(in oklab, var(--c-turquesa) 42%, var(--c-sup)); }
        .dark .tq-ct-franja.f3 { color: #0B2A30; }
        .dark .tq-ct-franja.f3[data-cero="1"] { color: var(--c-suave); }
        .tq-ct-plata { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 12.5px; color: var(--c-suave); padding-top: 10px; border-top: 1px solid var(--c-linea); font-variant-numeric: tabular-nums; }
        .tq-ct-plata b { color: var(--tq-texto, inherit); font-weight: 650; }
        .tq-ct-avisos { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 12px; margin-top: -4px; }
        .tq-ct-aviso { color: var(--tq-ambar, #B7791F); }
        .tq-ct-clientes { color: var(--c-suave); }
        /* Observación 23.3 (MV-202): la cabecera común de las tres vistas. */
        .tq-camp-cab { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--c-linea); }
        .tq-camp-seg { display: inline-flex; background: var(--c-gris-fondo); border-radius: 10px; padding: 3px; gap: 2px; }
        .tq-camp-seg button { border: 0; background: transparent; font: inherit; font-size: 13px; color: var(--c-suave); padding: 6px 14px; border-radius: 8px; cursor: pointer; white-space: nowrap; }
        .tq-camp-seg button:hover { color: var(--tq-texto, inherit); }
        .tq-camp-seg button:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 1px; }
        .tq-camp-seg.vistas button[aria-selected="true"] { background: color-mix(in oklab, var(--primary-600) 13%, var(--c-sup)); color: var(--primary-700); font-weight: 600; }
        .dark .tq-camp-seg.vistas button[aria-selected="true"] { background: color-mix(in oklab, var(--primary-400) 18%, var(--c-sup)); color: var(--primary-300); }
        .tq-camp-seg.periodos button[aria-checked="true"] { background: var(--c-sup); color: var(--tq-texto, inherit); font-weight: 600; box-shadow: 0 1px 3px rgb(0 0 0 / .12); }
        .tq-camp-dos { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 900px) { .tq-camp-dos { grid-template-columns: 1fr; } }
        .tq-camp-cinco { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
        @media (max-width: 1100px) { .tq-camp-cinco { grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); } }
        /* Volver a vender. */
        .tq-vv { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 1100px) { .tq-vv { grid-template-columns: 1fr; } }
        .tq-vv-g { padding: 18px 20px; display: flex; flex-direction: column; gap: 12px; }
        .tq-vv-of { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--c-suave); font-weight: 600; }
        .tq-vv-tit { font-size: 16px; font-weight: 650; margin-top: -6px; }
        .tq-vv-caja { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; border-radius: 12px; padding: 12px 14px; background: color-mix(in oklab, var(--c-turquesa) 8%, var(--c-sup)); }
        .tq-vv-caja .n { font-size: 30px; font-weight: 700; line-height: 1; color: var(--c-turquesa); font-variant-numeric: tabular-nums; }
        .tq-vv-caja .t { font-size: 13px; color: var(--c-suave); }
        .tq-vv-caja .t b { color: var(--tq-texto, inherit); }
        .tq-vv-cl { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px solid var(--c-linea); font-size: 13px; }
        .tq-vv-cl .m { font-size: 12px; color: var(--c-suave); display: block; }
        .tq-vv-cl .s { font-variant-numeric: tabular-nums; color: var(--c-suave); white-space: nowrap; }
        .tq-vv-ver { border: 0; background: none; padding: 4px 0 0; font: inherit; font-size: 13px; font-weight: 600; color: var(--c-turquesa); cursor: pointer; text-align: left; }
        .tq-vv-ver:hover, .tq-vv-ver:focus-visible { text-decoration: underline; text-underline-offset: 3px; outline: none; }
    </style>

    {{-- Observación 23.3 (MV-202, lienzo `campanias-tarjetas/Cabecera.dc.html`): la cabecera común de las tres vistas. --}}
    <div class="tq-camp-cab">
        <span class="tq-camp-seg vistas" role="tablist" aria-label="Vista">
            @foreach (['campanias' => 'Campañas', 'canales' => 'Canales', 'volver-a-vender' => 'Volver a vender'] as $clave => $nombre)
                <button type="button" role="tab" aria-selected="{{ $this->seccion === $clave ? 'true' : 'false' }}" wire:click="$set('seccion', '{{ $clave }}')">{{ $nombre }} · {{ $cuantos[$clave === 'volver-a-vender' ? 'volver' : $clave] }}</button>
            @endforeach
        </span>
        <span style="flex: 1"></span>
        <span class="tq-camp-seg periodos" role="radiogroup" aria-label="Periodo">
            @foreach (\App\Modules\Crm\Campanias\Services\CampaniasService::PERIODOS as $clave => $nombre)
                <button type="button" role="radio" aria-checked="{{ $periodo === $clave ? 'true' : 'false' }}" wire:click="$set('periodo', '{{ $clave }}')">{{ $nombre }}</button>
            @endforeach
        </span>
        @if ($puede)<x-filament::button size="sm" icon="heroicon-o-plus" wire:click="mountAction('nueva')">Nueva campaña</x-filament::button>@endif
    </div>

    @if ($this->seccion === 'campanias' && $retorno !== null)
        @php $c = $retorno['cifras']; $tp = \App\Modules\Crm\Campanias\Services\CampaniasService::TEXTO_PERIODO[$periodo]; @endphp
        {{-- Observación 23.3 (MV-202, lienzo `Campanias.dc.html`): cinco cifras del periodo y las tarjetas en dos columnas, cuatro por página. --}}
        <section class="tq-camp-cinco" aria-label="Resumen {{ $tp }}">
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'invertido' })"><div class="t">Invertido</div><div class="v">{{ $soles($c['gastado']) }}</div><div class="d">de {{ $soles($c['presupuesto']) }} presupuestado</div></button>
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'contactos' })"><div class="t">Contactos</div><div class="v">{{ $c['contactos'] }}</div><div class="d">{{ $c['porContacto'] === null ? 'sin gasto todavía' : $soles($c['porContacto']).' por contacto' }}</div></button>
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'oportunidades' })"><div class="t">Oportunidades</div><div class="v">{{ $c['oportunidades'] }}</div><div class="d">{{ $c['tasa'] }} % de los contactos</div></button>
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'ganado' })"><div class="t">Ganado</div><div class="v">{{ $soles($c['ganado']) }}</div><div class="d">en {{ $c['proyectos'] }} {{ $c['proyectos'] === 1 ? 'proyecto' : 'proyectos' }}</div></button>
            {{-- Observación 23.2 (MV-201): la cifra de arriba con el mismo estilo del veredicto: verde desde 1×, coral si menos. --}}
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'retorno' })" title="{{ $c['retorno'] === null ? 'Sin gasto todavía' : 'Por cada S/ 1 invertido volvieron S/ '.number_format((float) $c['retorno'], 2).' de ganancia: '.$soles($c['margen']).' de margen ÷ '.$soles($c['gastado']) }}"><div class="t">Retorno</div><div class="v" style="color: {{ $c['retorno'] === null ? 'var(--c-suave)' : ((float) $c['retorno'] >= 1 ? 'var(--c-verde)' : 'var(--c-coral)') }}">{{ $c['retorno'] === null ? 'sin gasto' : $veces($c['retorno']) }}</div><div class="d">{{ $c['esperado'] === null ? $soles($c['margen']).' de margen' : '+ '.$veces($c['esperado']).' esperado' }}</div></button>
        </section>

        {{-- Observación 23.2 (MV-201): cada tarjeta con el veredicto arriba (campanias::tarjeta). --}}
        @if ($pagina['items'] === [])
            <div class="tq-camp-card" style="padding: 2rem; text-align: center; color: var(--c-suave)">Ninguna campaña {{ $tp }}.</div>
        @else
            <div class="tq-camp-dos">
                @foreach ($pagina['items'] as $t)
                    @include('campanias::tarjeta', ['t' => $t])
                @endforeach
            </div>
        @endif
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pagina['pie']])
    @elseif ($this->seccion === 'canales' && $canales !== null)
        @include('campanias::canales', ['canales' => $canales, 'soles' => $soles, 'veces' => $veces, 'periodo' => $periodo, 'mostrado' => $periodoCanales])
    @else
        {{-- Observación 23.3 (MV-202, lienzo `Volver.dc.html`): venderle de nuevo a quien ya nos compró; tres grupos que arma el sistema. --}}
        <div class="tq-vv">
            @foreach ($grupos as $clave => $g)
                @php $n = count($g['clientes']); @endphp
                <article class="tq-camp-card tq-vv-g" wire:key="grupo-{{ $clave }}">
                    <div class="tq-vv-of">{{ $g['oferta'] }}</div>
                    <div class="tq-vv-tit">{{ $g['titulo'] }}</div>
                    <div class="tq-vv-caja" title="Estimado de hoy: {{ ['garantia' => 'mantenimiento = 10 % de lo vendido en el proyecto', 'renovacion' => 'renovación = 60 % de lo vendido', 'una_linea' => 'S/ 40,000.00 por cliente en otra línea'][$clave] ?? '' }}">
                        <span class="n">{{ $n }}</span>
                        <span class="t">{{ $n === 1 ? 'cliente' : 'clientes' }} · podrían ser <b>{{ $soles($g['estimado']) }}</b></span>
                    </div>
                    <div>
                        @forelse (array_slice($g['clientes'], 0, 3) as $cl)
                            <div class="tq-vv-cl"><span style="min-width: 0"><b style="font-weight: 600">{{ $cl['cliente'] }}</b><span class="m">{{ $cl['motivo'] }}</span></span><span class="s">{{ $soles($cl['estimado']) }}</span></div>
                        @empty
                            <div style="font-size: 13px; color: var(--c-suave); padding: 8px 0">Por ahora ningún cliente en este grupo.</div>
                        @endforelse
                        @if ($n > 0)<button type="button" class="tq-vv-ver" wire:click="mountAction('verGrupo', { grupo: '{{ $clave }}' })">Ver los {{ $n }} ›</button>@endif
                    </div>
                    @if ($puede && $n > 0)
                        <div style="margin-top: auto"><x-filament::button size="sm" wire:click="crearDesde('{{ $clave }}')">Crear campaña con estos</x-filament::button></div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
    @include('campanias::atajo', ['atajo' => $atajo])
</div>
