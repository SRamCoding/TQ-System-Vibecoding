{{--
    Observación 18.6 (MV-162): «Margen por proyecto», la sección de «Así va Techquk» con todo lo que era «¿Cuánto se
    ganó?» (MV-140, MV-141): una línea corta con el costo real y cuántos van a perder (el margen ya está arriba), los
    chips de vista y de filtro y las tarjetas de proyecto (o las barras por grupo). Clic en una tarjeta: su panel.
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
            .tq-mg { display: inline-flex; align-items: baseline; gap: 6px; white-space: nowrap; }
            .tq-mg small { color: var(--g-suave); font-size: 12.5px; }
            .tq-mg i { font-style: normal; font-weight: 700; color: var(--g-suave); }
            .tq-mg i[data-mejora="si"] { color: var(--g-verde); }
            .tq-mg i[data-mejora="no"] { color: var(--g-ambar); }
            .tq-mg b { font-size: 16px; }
            .tq-mg.grande b { font-size: clamp(20px, 2vw, 26px); }
            .tq-mg.grande small { font-size: 15px; }
            .tq-cg-enlace { border: 0; background: none; padding: 0; font: inherit; color: inherit; cursor: pointer; text-decoration: underline dotted; text-underline-offset: 3px; }
            .tq-cg-enlace[data-tono="coral"] { color: var(--g-coral); }
            .sr-solo { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
            .tq-cg-grupo { display: grid; grid-template-columns: minmax(140px, 220px) minmax(0, 1fr) 90px; gap: 14px; align-items: center; padding: 10px 8px; border-radius: 10px; cursor: pointer; border: 0; background: none; color: inherit; font: inherit; text-align: left; width: 100%; }
            .tq-cg-grupo:hover { background: var(--g-sup2); }
            .tq-cg-grupo b { font-weight: 600; }
            .tq-cg-grupo small { display: block; color: var(--g-suave); font-size: 12px; }
            .tq-cg-filtro { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--g-suave); }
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
                        <span class="tq-g-barra" data-tono="{{ $g['tono'] }}"><span style="width: {{ max(2, min(100, abs((float) $g['margen']) * 3)) }}%"></span></span>
                        <b class="tq-g-num n" data-tono="{{ $g['tono'] }}" style="text-align: right">{{ $pc($g['margen']) }}</b>
                    </button>
                @endforeach
            </div>
        @else
            @if ($proyectos === [])
                <div class="tq-g-vacio">Ningún proyecto con ese filtro.</div>
            @endif
            <div class="tq-g-tarjetas">
                @foreach ($proyectos as $p)
                    @php($pct = (float) $p['vendido'] > 0 ? min(130, (float) $p['costo'] / (float) $p['vendido'] * 100) : 0)
                    <button type="button" class="tq-g-tarjeta" data-tono="{{ $p['pierde'] ? 'coral' : '' }}" wire:key="p-{{ $p['id'] }}" wire:click="mountAction('panel', { id: {{ $p['id'] }} })">
                        <span class="tq-g-tarjeta-cab"><span style="min-width: 0"><b>{{ $p['codigo'] }} · {{ \Illuminate\Support\Str::limit($p['nombre'], 46) }}</b><small>{{ $p['tipo'] }} · {{ $p['cliente'] }} · {{ mb_strtolower($p['estado_nombre']) }}</small></span>
                            @include('finanzas::resultados.margen', ['m' => $p['margen']])</span>
                        <span class="tq-g-barra" data-tono="{{ $pct > 100 ? 'coral' : '' }}" title="Costo real sobre lo vendido: {{ number_format($pct, 0) }} %"><span style="width: {{ min(100, $pct) }}%"></span></span>
                        <span class="linea n">Vendido {{ $s($p['vendido']) }} · costo {{ $s($p['costo']) }}</span>
                        @if (($p['pierde'] || $p['bajo']) && $p['se_fue'] !== null)
                            <span class="linea {{ $p['pierde'] ? 'coral' : 'ambar' }}">Se fue en: {{ $p['se_fue']['nombre'] }} ({{ $corto($p['se_fue']['monto']) }})</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif
</section>
