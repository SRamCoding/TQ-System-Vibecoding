{{--
    MV-079 (observación 7.6): la caja Campañas como los lienzos `campanias/Main.dc.html` (campañas con su retorno) y
    `Clientes.dc.html` (Volver a vender, observación 9.12). Chips arriba: Campañas · Canales · Volver a vender (el Radar del PAC espera decisión; el
    calendario, más adelante). Recibe `$retorno`, `$grupos` y `$puede` de `ListarCampanias`.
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
    </style>

    <div class="tq-camp-chips">
        <button type="button" class="tq-camp-chip" aria-pressed="{{ $this->seccion === 'campanias' ? 'true' : 'false' }}" wire:click="$set('seccion', 'campanias')">Campañas</button>
        <button type="button" class="tq-camp-chip" aria-pressed="{{ $this->seccion === 'canales' ? 'true' : 'false' }}" wire:click="$set('seccion', 'canales')">Canales</button>
        <button type="button" class="tq-camp-chip" aria-pressed="{{ $this->seccion === 'volver-a-vender' ? 'true' : 'false' }}" wire:click="$set('seccion', 'volver-a-vender')">Volver a vender <span class="n">{{ count(array_filter($grupos, fn ($g) => $g['clientes'] !== [])) }}</span></button>
    </div>

    @if ($this->seccion === 'campanias' && $retorno !== null)
        @php $c = $retorno['cifras']; @endphp
        <section class="tq-camp-cifras" aria-label="Resumen del año">
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'invertido' })"><div class="t">Invertido en {{ $c['anio'] }}</div><div class="v">{{ $soles($c['gastado']) }}</div><div class="d">de {{ $soles($c['presupuesto']) }} presupuestado</div></button>
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'contactos' })"><div class="t">Contactos</div><div class="v">{{ $c['contactos'] }}</div><div class="d">{{ $c['porContacto'] === null ? '—' : $soles($c['porContacto']).' por contacto' }}</div></button>
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'oportunidades' })"><div class="t">Oportunidades</div><div class="v">{{ $c['oportunidades'] }}</div><div class="d">{{ $c['tasa'] }} % de los contactos</div></button>
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'ganado' })"><div class="t">Ganado</div><div class="v">{{ $soles($c['ganado']) }}</div><div class="d">{{ $c['proyectos'] }} {{ $c['proyectos'] === 1 ? 'proyecto' : 'proyectos' }}</div></button>
            {{-- Observación 23.2 (MV-201): la cifra de arriba con el mismo estilo del veredicto: verde desde 1×, coral si menos. --}}
            <button type="button" class="tq-camp-card tq-camp-cifra" wire:click="mountAction('deDondeSale', { clave: 'retorno' })" title="{{ $c['retorno'] === null ? 'Sin gasto todavía' : 'Por cada S/ 1 invertido volvieron S/ '.number_format((float) $c['retorno'], 2).' de ganancia: '.$soles($c['margen']).' de margen ÷ '.$soles($c['gastado']) }}"><div class="t">Retorno</div><div class="v" style="color: {{ $c['retorno'] === null ? 'var(--c-suave)' : ((float) $c['retorno'] >= 1 ? 'var(--c-verde)' : 'var(--c-coral)') }}">{{ $c['retorno'] === null ? 'sin gasto' : $veces($c['retorno']) }}</div><div class="d">{{ $c['esperado'] === null ? $soles($c['margen']).' de margen' : '+ '.$veces($c['esperado']).' esperado' }}</div></button>
        </section>

        {{-- Observación 23.2 (MV-201): cada tarjeta con el veredicto arriba (campanias::tarjeta). --}}
        <div class="tq-camp-grid">
            @foreach ($retorno['tarjetas'] as $t)
                @include('campanias::tarjeta', ['t' => $t])
            @endforeach
        </div>
    @elseif ($this->seccion === 'canales' && $canales !== null)
        @include('campanias::canales', ['canales' => $canales, 'soles' => $soles, 'veces' => $veces])
    @else
        {{-- Observación 9.12: «Volver a vender» (antes «Mis clientes»): venderle de nuevo a quien ya compró. --}}
        <div style="font-size: 14px; color: var(--c-suave)">Volver a vender: venderle de nuevo a quien ya nos compró. El sistema arma los grupos solo; cada uno se vuelve una campaña a clientes.</div>
        <div class="tq-camp-grid" style="grid-template-columns: repeat(auto-fill, minmax(19rem, 1fr))">
            @foreach ($grupos as $clave => $g)
                <article class="tq-camp-card tq-camp-grupo" wire:key="grupo-{{ $clave }}" @if ($this->grupo === $clave) style="border-color: var(--c-azul-borde); box-shadow: inset 0 0 0 1px var(--c-azul-borde)" @endif>
                    <div style="font-weight: 700; font-size: 16px">{{ $g['titulo'] }}</div>
                    <div style="font-size: 13px; color: var(--c-suave)">{{ $g['oferta'] }}</div>
                    <div style="font-size: 14px">{{ count($g['clientes']) }} {{ count($g['clientes']) === 1 ? 'cliente' : 'clientes' }} · {{ $soles($g['estimado']) }} estimado</div>
                    <div style="display: flex; gap: 8px; margin-top: auto">
                        <x-filament::button size="sm" color="gray" wire:click="verLista('{{ $clave }}')" :disabled="$g['clientes'] === []">{{ $this->grupo === $clave ? 'Ocultar la lista' : 'Ver la lista' }}</x-filament::button>
                        @if ($puede)<x-filament::button size="sm" wire:click="crearDesde('{{ $clave }}')" :disabled="$g['clientes'] === []">Crear campaña</x-filament::button>@endif
                    </div>
                </article>
            @endforeach
        </div>
        @if ($this->grupo !== null && isset($grupos[$this->grupo]))
            <section class="tq-camp-card tq-camp-lista">
                <div style="padding: 8px 16px 10px; font-weight: 700">{{ $grupos[$this->grupo]['titulo'] }}</div>
                @foreach ($grupos[$this->grupo]['clientes'] as $cl)
                    <label wire:key="cl-{{ $this->grupo }}-{{ $cl['cuenta'] }}">
                        <x-filament::input.checkbox wire:model.live="incluidos.{{ $cl['cuenta'] }}" />
                        <span style="flex: 1; min-width: 0"><b>{{ $cl['cliente'] }}</b><span style="display: block; font-size: 12px; color: var(--c-suave)">{{ $cl['proyecto'] }}</span></span>
                        <span style="font-size: 13px; color: {{ str_starts_with($cl['dato'], 'vence') && (int) filter_var($cl['dato'], FILTER_SANITIZE_NUMBER_INT) < 30 ? 'var(--c-coral)' : 'var(--c-suave)' }}">{{ $cl['dato'] }}</span>
                    </label>
                @endforeach
            </section>
        @endif
    @endif
    @include('campanias::atajo', ['atajo' => $atajo])
</div>
