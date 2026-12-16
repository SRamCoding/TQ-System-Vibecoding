{{--
    MV-079 (observación 7.6): la caja Campañas como los lienzos `campanias/Main.dc.html` (campañas con su retorno) y
    `Clientes.dc.html` (Volver a vender, observación 9.12). Chips arriba: Campañas · Canales · Volver a vender (el Radar del PAC espera decisión; el
    calendario, más adelante). Recibe `$periodo`, `$retorno`, `$pagina`, `$grupos`, `$canales`, `$periodoCanales`, `$cuantos` y `$puede` de `ListarCampanias`.
    Observación 24.1 (MV-207): la vista, el periodo y los filtros en la columna izquierda; una sola franja de resumen; tarjetas de
    tres en fila. Recibe además `$filtros` (opciones con su cantidad). Reemplaza la cabecera común y las cinco cifras de MV-202.
--}}
@php
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $veces = fn (?string $r) => $r === null ? '—' : rtrim(rtrim(number_format((float) $r, 1), '0'), '.').'×';
@endphp
<div class="tq-camp">
    <style>
        .tq-camp { --c-morado: #7C3AB0; --c-sup: var(--tq-superficie, #fff); --c-borde: var(--tq-borde, #E5E0D6); --c-linea: color-mix(in oklch, #EFEBE3 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #EFEBE3)); --c-suave: var(--tq-texto-suave, #5F5B53); --c-gris-fondo: color-mix(in oklch, #F1EEE7 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F1EEE7));
            --c-turquesa: color-mix(in oklch, #0E8FAE calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #0E8FAE)); --c-azul: color-mix(in oklch, #24389C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #24389C)); --c-azul-fondo: color-mix(in oklch, #E8ECFB calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #E8ECFB)); --c-azul-borde: color-mix(in oklch, #C6D0F5 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C6D0F5)); --c-verde: color-mix(in oklch, #2F7D4F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F7D4F)); --c-coral: color-mix(in oklch, #D9534A calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #D9534A)); --c-pista: color-mix(in oklch, #EFEBE3 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #EFEBE3));
            display: flex; flex-direction: column; gap: 16px; }
        .dark .tq-camp { --c-morado: #C9A3EA; --c-sup: var(--tq-superficie, #2B2925); --c-borde: var(--tq-borde, #45413A); --c-linea: color-mix(in oklch, #3A3731 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3A3731)); --c-suave: var(--tq-texto-suave, #A8ADB4); --c-gris-fondo: color-mix(in oklch, #3A3731 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3A3731));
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
        /* Observación 24.1 (MV-207): la tarjeta de tres en fila. Lo elegido y el embudo, en el morado del CRM. */
        html .tq-camp .tq-pf { --pf-acento: var(--c-morado); --pf-acento-texto: var(--c-morado); }
        .tq-ct { padding: 16px; display: flex; flex-direction: column; gap: 12px; cursor: pointer; transition: transform .15s, box-shadow .15s; }
        .tq-ct:hover { box-shadow: 0 8px 24px color-mix(in oklab, var(--c-morado) 16%, transparent); transform: translateY(-2px); }
        .tq-ct-cab { display: flex; gap: 10px; align-items: flex-start; }
        .tq-ct-nombre { font-size: 16px; font-weight: 650; line-height: 1.25; overflow-wrap: anywhere; }
        .tq-ct-tipo { font-size: 12px; color: var(--c-suave); margin-top: 2px; }
        .tq-ct-der { display: inline-flex; gap: 5px; align-items: center; flex: none; margin-inline-start: auto; }
        .tq-ct-mas { width: 26px; height: 24px; border-radius: 7px; border: 0; background: transparent; color: var(--c-suave); font-size: 15px; line-height: 1; cursor: pointer; }
        .tq-ct-mas:hover, .tq-ct-mas:focus-visible { background: var(--c-gris-fondo); outline: none; }
        .tq-ct-veredicto { display: flex; align-items: center; gap: 12px; border-radius: 10px; padding: 10px 12px; background: var(--pf-fondo); color: var(--pf-suave); cursor: help; }
        .tq-ct-veredicto[data-tono="verde"] { background: var(--pf-verde-fondo); color: var(--pf-verde); }
        .tq-ct-veredicto[data-tono="coral"] { background: var(--pf-coral-fondo); color: var(--pf-coral); }
        .tq-ct-veredicto .r { flex: none; min-width: 62px; font-size: 26px; font-weight: 700; letter-spacing: -.02em; line-height: 1.2; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .tq-ct-veredicto .r.corto { font-size: 16px; letter-spacing: 0; }
        .tq-ct-veredicto .f { font-size: 13px; line-height: 1.35; }
        .tq-ct-barra { display: flex; height: 8px; border-radius: 99px; overflow: hidden; background: var(--pf-fondo); }
        .tq-ct-barra .g { background: var(--c-morado); }
        .tq-ct-barra .o { background: color-mix(in oklab, var(--c-morado) 42%, var(--pf-sup)); }
        .tq-ct-embudo { display: flex; justify-content: space-between; gap: 6px; margin-top: 6px; font-size: 12px; }
        .tq-ct-embudo button { all: unset; cursor: pointer; border-radius: 4px; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-ct-embudo button:hover, .tq-ct-embudo button:focus-visible { text-decoration: underline; text-underline-offset: 3px; color: var(--c-morado); }
        .tq-ct-embudo b, .tq-ct-plata b { font-weight: 600; }
        .tq-ct-plata { display: flex; justify-content: space-between; gap: 4px 8px; flex-wrap: wrap; font-size: 12.5px; letter-spacing: -.005em; color: var(--c-suave); border-top: 1px solid var(--c-linea); padding-top: 10px; font-variant-numeric: tabular-nums; }
        .tq-ct-plata b { color: var(--tq-texto, inherit); }
        .tq-ct-plata b.paso { color: var(--pf-coral); }
        .tq-ct-aviso { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--c-suave); }
        .tq-ct-aviso::before { content: ""; width: 7px; height: 7px; flex: none; border-radius: 50%; background: currentColor; }
        .tq-ct-aviso[data-tono="ambar"] { color: var(--pf-ambar); }
        .tq-ct-aviso[data-tono="coral"] { color: var(--pf-coral); }
        /* Volver a vender. */
        .tq-vv { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 1100px) { .tq-vv { grid-template-columns: 1fr; } }
        .tq-vv-g { padding: 18px 20px; display: flex; flex-direction: column; gap: 12px; }
        .tq-vv-of { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--c-suave); font-weight: 600; }
        .tq-vv-tit { font-size: 16px; font-weight: 650; margin-top: -6px; }
        .tq-vv-caja { display: flex; align-items: baseline; gap: 4px 10px; flex-wrap: wrap; border-radius: 10px; padding: 10px 12px; background: color-mix(in oklab, var(--c-morado) 9%, var(--c-sup)); }
        .tq-vv-caja .n { font-size: 26px; font-weight: 700; line-height: 1; color: var(--c-morado); font-variant-numeric: tabular-nums; }
        .tq-vv-caja .t { font-size: 13px; color: var(--c-suave); }
        .tq-vv-caja .t b { color: var(--tq-texto, inherit); }
        .tq-vv-cl { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px solid var(--c-linea); font-size: 13px; }
        .tq-vv-cl .m { font-size: 12px; color: var(--c-suave); display: block; }
        .tq-vv-cl .s { font-variant-numeric: tabular-nums; color: var(--c-suave); white-space: nowrap; }
        .tq-vv-ver { border: 0; background: none; padding: 4px 0 0; font: inherit; font-size: 13px; font-weight: 600; color: var(--c-morado); cursor: pointer; text-align: left; }
        .tq-vv-ver:hover, .tq-vv-ver:focus-visible { text-decoration: underline; text-underline-offset: 3px; outline: none; }
    </style>

    @include('nucleo::filament.portada-estilos')
    @php
        $S = \App\Modules\Crm\Campanias\Services\CampaniasService::class;
        $este = ['mes' => 'Este mes', 'trimestre' => 'Este trimestre', 'anio' => 'Este año'];
        $puntos = ['' => 'var(--c-morado)', 'en_curso' => '#16A34A', 'planificada' => '#6B8DE3', 'terminada' => '#9CA3AF'];
    @endphp
    {{-- Observación 24.1 (MV-207, lienzo `campanias-portada/Campanias.dc.html`): todo el control a la izquierda. --}}
    @if ($puede)
        <div style="display: flex; justify-content: flex-end; margin-bottom: -4px"><x-filament::button size="sm" icon="heroicon-o-plus" wire:click="mountAction('nueva')">Nueva campaña</x-filament::button></div>
    @endif
    <div class="tq-pf">
        <aside class="tq-pf-lado">
            <nav class="tq-pf-caja tq-pf-vistas" role="tablist" aria-label="Vista" aria-orientation="vertical">
                @foreach (['campanias' => ['Campañas', 'heroicon-o-megaphone'], 'canales' => ['Canales', 'heroicon-o-funnel'], 'volver-a-vender' => ['Volver a vender', 'heroicon-o-arrow-path']] as $clave => [$nombre, $icono])
                    <button type="button" role="tab" class="tq-pf-op" aria-selected="{{ $this->seccion === $clave ? 'true' : 'false' }}" wire:click="$set('seccion', '{{ $clave }}')">
                        <span class="i"><x-filament::icon :icon="$icono" class="h-4 w-4" /></span><span class="t">{{ $nombre }}</span><span class="n">{{ $cuantos[$clave === 'volver-a-vender' ? 'volver' : $clave] }}</span>
                    </button>
                @endforeach
            </nav>
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Periodo</h3>
                    <div class="tq-pf-seg" role="radiogroup" aria-label="Periodo">
                        @foreach ($S::PERIODOS as $clave => $nombre)
                            <button type="button" role="radio" aria-checked="{{ $periodo === $clave ? 'true' : 'false' }}" wire:click="$set('periodo', '{{ $clave }}')">{{ $nombre }}</button>
                        @endforeach
                    </div>
                </div>
                @if ($filtros !== null)
                    <div>
                        <h3>Estado</h3>
                        @foreach ($filtros['estados'] as $clave => $op)
                            <button type="button" class="tq-pf-op" aria-pressed="{{ $this->estado === $clave ? 'true' : 'false' }}" wire:click="$set('estado', '{{ $clave }}')"><span class="p" style="background: {{ $puntos[$clave] }}"></span><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></button>
                        @endforeach
                    </div>
                    @foreach ([['Resultado', 'resultado', $filtros['resultados']], ['Tipo', 'tipos', $filtros['tipos']]] as [$titulo, $prop, $ops])
                        <div>
                            <h3>{{ $titulo }}</h3>
                            @foreach ($ops as $clave => $op)
                                <label @class(['tq-pf-op', 'tq-cero' => $op['cantidad'] === 0])><x-filament::input.checkbox wire:model.live="{{ $prop }}" value="{{ $clave }}" /><span class="t">{{ $op['etiqueta'] }}</span><span class="n">{{ $op['cantidad'] }}</span></label>
                            @endforeach
                        </div>
                    @endforeach
                    @if ($this->estado !== '' || $this->resultado !== [] || $this->tipos !== [] || $this->buscar !== '')
                        <x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>
                    @endif
                @endif
            </div>
        </aside>

        <div class="tq-pf-centro">
    @if ($this->seccion === 'campanias' && $retorno !== null)
        @php $c = $retorno['cifras']; $rt = $c['retorno']; @endphp
        {{-- Una sola franja de resumen: el retorno del periodo en grande y cuatro cifras chicas, cada una con su «De dónde sale». --}}
        <section class="tq-pf-caja tq-pf-resumen" aria-label="Resumen {{ $S::TEXTO_PERIODO[$periodo] }}">
            <button type="button" class="grande" wire:click="mountAction('deDondeSale', { clave: 'retorno' })" title="{{ $c['esperado'] === null ? 'Ver de dónde sale' : 'De lo que sigue abierto se espera + '.$veces($c['esperado']) }}">
                <span class="v {{ $rt === null ? 'largo' : '' }}" data-tono="{{ $rt === null ? '' : ((float) $rt >= 1 ? 'verde' : 'coral') }}">{{ $rt === null ? 'sin gasto' : $veces($rt) }}</span>
                <span><small>{{ $este[$periodo] }}</small><span class="f">
                    @if ($rt === null) Todavía no se gastó nada en campañas
                    @elseif ((float) $rt < 0) Por cada S/ 1 invertido en campañas se perdieron S/ {{ number_format(abs((float) $rt), 2) }}
                    @elseif ((float) $rt == 0.0) Todavía no vuelve nada de lo invertido en campañas
                    @else Por cada S/ 1 invertido en campañas volvieron S/ {{ number_format((float) $rt, 2) }} de ganancia
                    @endif
                </span></span>
            </button>
            <div class="chicas">
                <button type="button" wire:click="mountAction('deDondeSale', { clave: 'invertido' })"><small>Invertido</small><b>{{ $soles($c['gastado']) }}</b><em>de {{ $soles($c['presupuesto']) }}</em></button>
                <button type="button" wire:click="mountAction('deDondeSale', { clave: 'contactos' })"><small>Contactos</small><b>{{ $c['contactos'] }}</b><em>{{ $c['porContacto'] === null ? 'sin gasto todavía' : $soles($c['porContacto']).' cada uno' }}</em></button>
                <button type="button" wire:click="mountAction('deDondeSale', { clave: 'oportunidades' })"><small>Oportunidades</small><b>{{ $c['oportunidades'] }}</b><em>{{ $c['tasa'] }} % de los contactos</em></button>
                <button type="button" wire:click="mountAction('deDondeSale', { clave: 'ganado' })"><small>Ganado</small><b>{{ $soles($c['ganado']) }}</b><em>en {{ $c['proyectos'] }} {{ $c['proyectos'] === 1 ? 'proyecto' : 'proyectos' }}</em></button>
            </div>
        </section>

        <div class="tq-pf-barra">
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar campaña" aria-label="Buscar campaña" /></x-filament::input.wrapper>
            <x-filament::input.wrapper><x-filament::input.select wire:model.live="orden" aria-label="Ordenar">
                @foreach ($S::ORDENES as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach
            </x-filament::input.select></x-filament::input.wrapper>
        </div>

        @if ($pagina['items'] === [])
            <div class="tq-pf-caja tq-pf-vacio">{{ $retorno['tarjetas'] === [] ? 'Ninguna campaña '.$S::TEXTO_PERIODO[$periodo].'.' : 'Ninguna campaña con estos filtros.' }}</div>
        @else
            <div class="tq-pf-tres">
                @foreach ($pagina['items'] as $t)
                    @include('campanias::tarjeta', ['t' => $t])
                @endforeach
            </div>
        @endif
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pagina['pie']])
    @elseif ($this->seccion === 'canales' && $canales !== null)
        @include('campanias::canales', ['canales' => $canales, 'soles' => $soles, 'veces' => $veces, 'periodo' => $periodo, 'mostrado' => $periodoCanales])
    @else
        @php $nv = $cuantos['volver']; $estimado = array_reduce($grupos, fn (string $t, array $g): string => bcadd($t, (string) $g['estimado'], 2), '0.00'); @endphp
        <section class="tq-pf-caja tq-pf-resumen" aria-label="Resumen de Volver a vender">
            <button type="button" class="grande" wire:click="mountAction('deDondeSale', { clave: 'volver' })">
                <span class="v largo" data-tono="{{ $nv > 0 ? 'verde' : '' }}">{{ $soles($estimado) }}</span>
                <span><small>Hoy</small><span class="f">{{ $nv === 0 ? 'Por ahora no hay clientes a quienes volver a venderles' : 'Es lo que podrían volver a comprar clientes que ya nos conocen' }}</span></span>
            </button>
            <div class="chicas">
                @foreach ($grupos as $clave => $g)
                    <button type="button" wire:click="mountAction('verGrupo', { grupo: '{{ $clave }}' })"><small>{{ ['garantia' => 'Garantía por vencer', 'renovacion' => 'Para renovar', 'una_linea' => 'De una sola línea'][$clave] ?? $g['titulo'] }}</small><b>{{ count($g['clientes']) }} {{ count($g['clientes']) === 1 ? 'cliente' : 'clientes' }}</b><em>{{ $soles($g['estimado']) }}</em></button>
                @endforeach
            </div>
        </section>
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
        </div>
    </div>
    @include('campanias::atajo', ['atajo' => $atajo])
</div>
