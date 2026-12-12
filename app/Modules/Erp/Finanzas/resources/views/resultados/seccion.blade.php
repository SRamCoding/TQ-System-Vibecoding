{{--
    Observación 18.6 (MV-162): «Margen por proyecto», la sección de «Así va Techquk» con todo lo que era «¿Cuánto se
    ganó?» (MV-140, MV-141): una línea corta con el costo real y cuántos van a perder (el margen ya está arriba), los
    chips de vista y de filtro y las tarjetas de proyecto (o las barras por grupo). Clic en una tarjeta: su panel.
    Observación 21.13 (MV-190): tarjetas livianas en tres columnas (código y estado, nombre, línea y cliente, el margen
    con su tendencia y «Se fue en…»); el detalle, en `finanzas::resultados.panel`.
    Recibe lo de `MargenPorProyecto::datosMargen()`.
--}}
@php
    $s = fn ($v) => ((float) $v < 0 ? '− ' : '').'S/ '.number_format(abs((float) $v), 2);
    $corto = fn ($v) => ((float) $v < 0 ? '− ' : '').'S/ '.(abs((float) $v) >= 1e6 ? number_format(abs((float) $v) / 1e6, 2).' M' : (abs((float) $v) >= 1000 ? number_format(abs((float) $v) / 1000, 0).' k' : number_format(abs((float) $v), 0)));
    $pc = fn (?string $v) => $v === null ? '—' : ((float) $v < 0 ? '−' : '').number_format(abs((float) $v), 1).' %';
    $vistas = ['proyecto' => 'Por proyecto', 'tipo' => 'Por tipo de negocio', 'entidad' => 'Por entidad', 'anio' => 'Por año'];
    $chips = ['pierden' => ['Van a perder', 'coral'], 'bajo' => ['Bajo la meta', ''], 'sobre' => ['Sobre la meta', ''], 'marcha' => ['En ejecución', ''], 'cerrados' => ['Cerrados', '']];
@endphp
<section class="tq-g-bloque" id="margen-por-proyecto" aria-label="Margen por proyecto" style="scroll-margin-top: 80px">
    <style>
            .tq-cg-enlace { border: 0; background: none; padding: 0; font: inherit; color: inherit; cursor: pointer; text-decoration: underline dotted; text-underline-offset: 3px; }
            .tq-cg-enlace[data-tono="coral"] { color: var(--g-coral); }
            .sr-solo { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
            .tq-cg-grupo { display: grid; grid-template-columns: minmax(140px, 220px) minmax(0, 1fr) 90px; gap: 14px; align-items: center; padding: 10px 8px; border-radius: 10px; cursor: pointer; border: 0; background: none; color: inherit; font: inherit; text-align: left; width: 100%; }
            .tq-cg-grupo:hover { background: var(--g-sup2); }
            .tq-cg-grupo b { font-weight: 600; }
            .tq-cg-grupo small { display: block; color: var(--g-suave); font-size: 12px; }
            .tq-cg-filtro { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--g-suave); }
            .tq-mpt { gap: 6px; }
            .tq-mpt > * { align-self: stretch; width: 100%; min-width: 0; box-sizing: border-box; }
            .tq-mpt-arriba { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
            .tq-mpt-arriba small { font-size: 12px; color: var(--g-suave); font-variant-numeric: tabular-nums; }
            .tq-mpt-chip { font-size: 11.5px; font-weight: 600; border-radius: 999px; padding: 2px 9px; background: var(--g-gris); color: var(--g-suave); white-space: nowrap; }
            .tq-mpt-chip[data-estado="en_marcha"] { background: color-mix(in oklab, var(--g-acento) 13%, transparent); color: var(--g-acento); }
            .tq-mpt-nombre { font-weight: 600; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            .tq-mpt-gris { font-size: 12.5px; color: var(--g-suave); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .tq-mpt-margen { display: flex; align-items: baseline; gap: 6px; border-top: 1px solid var(--g-borde); padding-top: 10px; margin-top: 4px; }
            .tq-mpt-margen .al { font-size: 12.5px; color: var(--tq-proyectado, var(--g-suave)); }
            .tq-mpt-fue { margin-top: auto; }
            /* El monto de «Se fue en…» no se corta: se acorta el nombre de la partida. */
            .tq-mpt-fue.con-monto { display: flex; gap: 4px; }
            .tq-mpt-fue .que { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
            .tq-mpt-fue .cuanto { flex: none; }
            .tq-cg-filtro button { border: 0; background: none; color: var(--g-azul); font-weight: 600; cursor: pointer; font-size: 13px; }
        </style>
    <div class="tq-g-bloque-cab"><h2>Margen por proyecto</h2>
        <span class="n"><button type="button" class="tq-cg-enlace" wire:click="mountAction('deDondeSale', { clave: 'costo' })">Costo real {{ $corto($delAnio['costo']) }}</button>
            · <button type="button" class="tq-cg-enlace" data-tono="{{ $cuentas['pierden'] > 0 ? 'coral' : '' }}" wire:click="filtrar('pierden')">{{ $cuentas['pierden'] }} {{ $cuentas['pierden'] === 1 ? 'proyecto va a perder' : 'proyectos van a perder' }}</button></span></div>
        <div class="tq-g-chips" role="group" aria-label="Vista y filtros">
            @foreach ($vistas as $k => $n)
                <button type="button" class="tq-g-chip" wire:click="verVista('{{ $k }}')" aria-pressed="{{ $vista === $k ? 'true' : 'false' }}">{{ $n }}</button>
            @endforeach
            <span class="tq-g-sep" aria-hidden="true"></span>
            @foreach ($chips as $k => [$n, $t])
                <button type="button" class="tq-g-chip" data-tono="{{ $t }}" wire:click="filtrar('{{ $k }}')" aria-pressed="{{ $filtro === $k ? 'true' : 'false' }}">{{ $n }} <em>· {{ $cuentas[$k] }}</em></button>
            @endforeach
        </div>
        @if ($grupo !== '')
            <div class="tq-cg-filtro">Solo {{ ['tipo' => 'tipo de negocio', 'entidad' => 'entidad', 'anio' => 'año'][explode(':', $grupo)[0]] ?? '' }}: <b>{{ explode(':', $grupo, 2)[1] }}</b> <button type="button" wire:click="$set('grupo', '')">Quitar</button></div>
        @endif

        @if ($vista !== 'proyecto')
            <div aria-label="{{ $vistas[$vista] }}">
                <div class="tq-g-bloque-cab"><b>{{ $vistas[$vista] }}</b><span>margen al terminar, ponderado por la venta · toca un grupo para ver sus proyectos</span></div>
                @foreach ($grupos as $g)
                    <button type="button" class="tq-cg-grupo" wire:click="elegirGrupo('{{ $vista }}', @js((string) $g['grupo']))" wire:key="g-{{ $vista }}-{{ $g['grupo'] }}">
                        <span><b>{{ $g['grupo'] }}</b><small>{{ $g['n'] }} {{ $g['n'] === 1 ? 'proyecto' : 'proyectos' }} · {{ $corto($g['venta']) }}</small></span>
                        @include('nucleo::filament.gerencia.barra-margen', ['valor' => $g['margen'], 'meta' => $meta]) {{-- MV-170 --}}
                        <b class="tq-g-num n" data-tono="{{ $g['tono'] }}" style="text-align: right">{{ $pc($g['margen']) }}</b>
                    </button>
                @endforeach
            </div>
        @else
            @if ($proyectos === [])
                <div class="tq-g-vacio">Ningún proyecto con ese filtro.</div>
            @endif
            {{-- Observación 21.13 (MV-190): tarjetas livianas en tres columnas: sin barra, sin borde de color y sin la línea
                 vendido/costo (pasa al detalle). --}}
            <div class="tq-g-tarjetas tres">
                @foreach ($proyectos as $p)
                    @php($enMarcha = $p['margen']['estado'] === 'en_marcha')
                    <button type="button" class="tq-g-tarjeta tq-mpt" wire:key="p-{{ $p['id'] }}" wire:click="mountAction('panel', { id: {{ $p['id'] }} })">
                        <span class="tq-mpt-arriba"><small>{{ $p['codigo'] }}</small><span class="tq-mpt-chip" data-estado="{{ $p['margen']['estado'] }}">{{ $enMarcha ? 'En ejecución' : 'Cerrado' }}</span></span>
                        <b class="tq-mpt-nombre">{{ $p['nombre'] }}</b>
                        <span class="tq-mpt-gris">{{ $p['tipo'] }} · {{ $p['cliente'] }}</span>
                        <span class="tq-mpt-margen">
                            @include('nucleo::filament.gerencia.margen-tendencia', ['hoy' => $enMarcha ? $p['margen']['hoy'] : null, 'final' => $p['margen']['final'], 'meta' => $meta, 'tamano' => 'grande'])
                            @if ($enMarcha && $p['margen']['hoy'] !== null && $p['margen']['final'] !== null)<span class="al">al cierre</span>@endif
                        </span>
                        <span @class(['tq-mpt-gris tq-mpt-fue', 'con-monto' => $p['se_fue'] !== null && ! $p['sobre']]) @if ($p['se_fue'] !== null && ! $p['sobre']) title="Se fue en {{ $p['se_fue']['nombre'] }} · {{ $corto($p['se_fue']['monto']) }}" @endif>
                            @if ($p['se_fue'] !== null && ! $p['sobre'])
                                <span class="que">Se fue en {{ $p['se_fue']['nombre'] }}</span><span class="cuanto">· {{ $corto($p['se_fue']['monto']) }}</span>
                            @elseif ($p['sobre'])
                                {{ $enMarcha ? 'Va sobre la meta' : 'Cerró sobre la meta' }}
                            @else
                                {{ $enMarcha ? 'Va como se presupuestó' : 'Cerró como se presupuestó' }}
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
</section>
