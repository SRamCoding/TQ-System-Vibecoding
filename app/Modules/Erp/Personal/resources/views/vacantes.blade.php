{{--
    Observación 11.4 (MV-116): Demanda y selección. Arriba las cifras; la demanda por categoría y mes (lo que piden los
    proyectos contra la gente que hay, la brecha en coral con «Abrir vacante» y lo probable de las oportunidades en tono
    suave; al pasar el mouse, de dónde sale); debajo las vacantes en tarjetas de dos columnas por urgencia, con chips para
    filtrar y su embudo. Clic en una tarjeta: sus candidatos en el panel deslizante.
--}}
@php
    $d = $this->demanda();
    $tarjetas = $this->tarjetas();
    $proyectos = $this->proyectosConVacantes();
    $puede = auth()->user()?->can(\App\Modules\Erp\Personal\Services\PersonasService::PERMISO_PLANILLA) ?? false;
@endphp
<x-filament-panels::page>
    <div class="tq-ds">
        <style>
            .tq-ds { --ds-elev: var(--tq-superficie-elevada, #fff); --ds-borde: var(--tq-borde, var(--gray-200)); --ds-suave: var(--tq-texto-suave, var(--gray-500));
                --ds-acento: var(--tq-franja-de-apoyo, #6D5BD0); --ds-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F));
                --ds-prob: #7B61C9; --ds-verde: #17785A; display: flex; flex-direction: column; gap: 1.25rem; font-size: 0.875rem; }
            .dark .tq-ds { --ds-elev: var(--tq-superficie-elevada, #3A3731); --ds-borde: var(--tq-borde, #45413A); --ds-suave: var(--tq-texto-suave, #A8ADB4);
                --ds-acento: var(--tq-franja-de-apoyo, #B7A8FF); --ds-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --ds-prob: #C3B2FF; --ds-verde: #7FD6B0; }
            .tq-ds-cifras { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
            @media (max-width: 900px) { .tq-ds-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
            .tq-ds-caja { background: var(--ds-elev); border: 1px solid var(--ds-borde); border-radius: 0.9rem; padding: 0.9rem 1.1rem; }
            .tq-ds-cifra-nombre { font-size: 0.8rem; color: var(--ds-suave); font-weight: 600; }
            .tq-ds-cifra { font-size: 1.6rem; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.2; margin-top: 0.2rem; }
            .tq-ds-cifra[data-mal] { color: var(--ds-coral); }
            .tq-ds-titulo { font-weight: 700; font-size: 1rem; }
            .tq-ds-sub { font-size: 0.78rem; color: var(--ds-suave); }
            .tq-ds-tabla { width: 100%; border-collapse: collapse; margin-top: 0.75rem; }
            .tq-ds-tabla th { text-align: left; font-size: 0.75rem; font-weight: 600; color: var(--ds-suave); padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--ds-borde); white-space: nowrap; }
            .tq-ds-tabla th.n, .tq-ds-tabla td.n { text-align: right; font-variant-numeric: tabular-nums; }
            .tq-ds-tabla td { padding: 0.65rem 0.75rem; border-bottom: 1px solid var(--ds-borde); vertical-align: top; }
            .tq-ds-tabla tr:last-child td { border-bottom: 0; }
            .tq-ds-mes { position: relative; min-width: 10.5rem; }
            .tq-ds-brecha { font-weight: 700; }
            .tq-ds-brecha[data-falta] { color: var(--ds-coral); }
            .tq-ds-brecha[data-ok] { color: var(--ds-verde); font-weight: 600; }
            .tq-ds-prob { font-size: 0.75rem; color: var(--ds-prob); }
            .tq-ds-abrir { display: inline-block; margin-top: 0.3rem; font-size: 0.75rem; font-weight: 600; color: var(--ds-coral); border: 1px solid var(--ds-coral); border-radius: 9999px; padding: 0.05rem 0.55rem;
                background: color-mix(in oklab, var(--ds-coral) 8%, transparent); cursor: pointer; }
            .tq-ds-abrir:hover { background: color-mix(in oklab, var(--ds-coral) 16%, transparent); }
            .tq-ds-abrir:focus-visible, .tq-ds-chip:focus-visible, .tq-ds-tarjeta:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
            .tq-ds-fuentes { display: none; position: absolute; z-index: 20; left: 0.5rem; top: 100%; min-width: 15rem; max-width: 20rem; padding: 0.6rem 0.75rem; border-radius: 0.6rem;
                background: var(--ds-elev); border: 1px solid var(--ds-borde); box-shadow: 0 10px 24px rgb(0 0 0 / .14); font-size: 0.75rem; line-height: 1.5; }
            .tq-ds-mes:hover .tq-ds-fuentes, .tq-ds-mes:focus-within .tq-ds-fuentes { display: block; }
            .tq-ds-aviso { font-size: 0.78rem; color: var(--ds-coral); margin-top: 0.5rem; }
            .tq-ds-barra-filtros { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
            .tq-ds-chip { font-size: 0.8rem; padding: 0.25rem 0.8rem; border-radius: 9999px; border: 1px solid var(--ds-borde); background: var(--ds-elev); color: inherit; cursor: pointer; }
            .tq-ds-chip[data-activo] { border-color: var(--primary-600); color: var(--primary-600); background: color-mix(in oklab, var(--primary-500) 10%, transparent); font-weight: 600; }
            .dark .tq-ds-chip[data-activo] { border-color: var(--primary-400); color: var(--primary-400); }
            .tq-ds-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
            @media (max-width: 900px) { .tq-ds-rejilla { grid-template-columns: minmax(0, 1fr); } }
            .tq-ds-tarjeta { display: flex; flex-direction: column; gap: 0.7rem; text-align: left; cursor: pointer; transition: box-shadow .15s ease; }
            .tq-ds-tarjeta:hover { box-shadow: 0 6px 18px rgb(0 0 0 / .08); }
            .tq-ds-tarjeta[data-cubierta] { opacity: .8; }
            .tq-ds-cabeza { display: flex; align-items: flex-start; gap: 0.75rem; }
            .tq-ds-estado { margin-left: auto; white-space: nowrap; font-size: 0.72rem; font-weight: 600; padding: 0.1rem 0.55rem; border-radius: 9999px; border: 1px solid var(--ds-borde); color: var(--ds-suave); }
            .tq-ds-estado[data-tono="coral"] { border-color: var(--ds-coral); color: var(--ds-coral); background: color-mix(in oklab, var(--ds-coral) 10%, transparent); }
            .tq-ds-estado[data-tono="verde"] { border-color: var(--ds-verde); color: var(--ds-verde); background: color-mix(in oklab, var(--ds-verde) 10%, transparent); }
            .tq-ds-embudo { display: flex; height: 0.55rem; border-radius: 9999px; overflow: hidden; background: color-mix(in oklab, var(--ds-suave) 18%, transparent); }
            .tq-ds-embudo span { display: block; height: 100%; }
            .tq-ds-leyenda { display: flex; flex-wrap: wrap; gap: 0.35rem 0.9rem; font-size: 0.75rem; color: var(--ds-suave); font-variant-numeric: tabular-nums; }
            .tq-ds-punto { display: inline-block; width: 0.55rem; height: 0.55rem; border-radius: 9999px; margin-right: 0.3rem; vertical-align: middle; }
            .tq-ds-vacio { padding: 1.5rem; text-align: center; color: var(--ds-suave); }
            @media (prefers-reduced-motion: reduce) { .tq-ds-tarjeta { transition: none; } }
        </style>

        <div class="tq-ds-cifras">
            <div class="tq-ds-caja"><div class="tq-ds-cifra-nombre">Activos</div><div class="tq-ds-cifra">{{ $d['cifras']['activos'] }}</div><div class="tq-ds-sub">personas con contrato vigente</div></div>
            <div class="tq-ds-caja"><div class="tq-ds-cifra-nombre">Libres</div><div class="tq-ds-cifra">{{ $d['cifras']['libres'] }}</div><div class="tq-ds-sub">sin asignación hoy</div></div>
            <div class="tq-ds-caja"><div class="tq-ds-cifra-nombre">Faltan este mes</div><div class="tq-ds-cifra" @if ($d['cifras']['faltan'] > 0) data-mal @endif>{{ $d['cifras']['faltan'] }}</div><div class="tq-ds-sub">personas, contra lo que piden los proyectos</div></div>
            <div class="tq-ds-caja"><div class="tq-ds-cifra-nombre">Vacantes abiertas</div><div class="tq-ds-cifra">{{ $d['cifras']['vacantes'] }}</div><div class="tq-ds-sub">en selección</div></div>
        </div>

        <section class="tq-ds-caja" style="overflow-x: auto">
            <div class="tq-ds-titulo">Demanda de personas por mes</div>
            <div class="tq-ds-sub">Lo que piden los proyectos (horas de mano de obra de su presupuesto, o su gente asignada) contra la gente que hay, en personas de 192 h al mes. En morado, lo probable de las oportunidades abiertas. Pasa el mouse por un mes para ver de dónde sale.</div>
            <table class="tq-ds-tabla">
                <thead>
                    <tr><th>Categoría</th><th class="n">Activos</th><th class="n">Libres hoy</th>@foreach ($d['meses'] as $m)<th>{{ $m }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @foreach ($d['filas'] as $f)
                        <tr wire:key="dem-{{ $f['categoria_id'] }}">
                            <td style="font-weight: 600">{{ $f['categoria'] }}</td>
                            <td class="n">{{ $f['activos'] }}</td>
                            <td class="n">{{ $f['libres'] }}</td>
                            @foreach ($f['meses'] as $i => $c)
                                <td class="tq-ds-mes" tabindex="0">
                                    @if ($c['brecha'] > 0)
                                        <div class="tq-ds-brecha" data-falta>{{ $c['brecha'] === 1 ? 'Falta 1' : 'Faltan '.$c['brecha'] }}</div>
                                    @elseif ((float) $c['necesita'] > 0)
                                        <div class="tq-ds-brecha" data-ok>Cubierto</div>
                                    @else
                                        <div class="tq-ds-brecha tq-ds-sub">—</div>
                                    @endif
                                    <div class="tq-ds-sub">pide {{ $c['necesita'] }} · hay {{ $c['hay'] }}</div>
                                    @if ((float) $c['probable'] > 0)<div class="tq-ds-prob">+{{ $c['probable'] }} probable{{ $c['probables'] > 0 ? ' · faltarían '.($c['brecha'] + $c['probables']) : '' }}</div>@endif
                                    @if ($c['en_vacante'] > 0)<div class="tq-ds-sub">{{ $c['en_vacante'] }} en vacante abierta</div>@endif
                                    @if ($c['brecha'] > $c['en_vacante'] && $puede && $f['categoria_id'] > 0)
                                        <button type="button" class="tq-ds-abrir" wire:click="mountAction('vacante', { categoria: {{ $f['categoria_id'] }}, proyecto: {{ $c['proyecto_id'] ?? 'null' }}, cantidad: {{ $c['brecha'] - $c['en_vacante'] }}, desde: '{{ $c['desde'] }}' })">Abrir vacante</button>
                                    @endif
                                    @if ($c['fuentes'] !== [])
                                        <div class="tq-ds-fuentes" role="tooltip">
                                            @foreach ($c['fuentes'] as $fuente)<div>{{ $fuente }}</div>@endforeach
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @foreach ($d['avisos'] as $aviso)<div class="tq-ds-aviso">{{ $aviso }}</div>@endforeach
        </section>

        <section style="display: flex; flex-direction: column; gap: 0.9rem">
            <div class="tq-ds-barra-filtros">
                <span class="tq-ds-titulo" style="margin-right: 0.5rem">Vacantes</span>
                @foreach (['abiertas' => 'Abiertas', 'cubiertas' => 'Cubiertas', 'todas' => 'Todas'] + $proyectos as $clave => $nombre)
                    <button type="button" class="tq-ds-chip" @if ($this->filtro === (string) $clave) data-activo aria-pressed="true" @else aria-pressed="false" @endif wire:click="filtrar('{{ $clave }}')">{{ $nombre }}</button>
                @endforeach
            </div>

            @if ($tarjetas === [])
                <div class="tq-ds-caja tq-ds-vacio">No hay vacantes con ese filtro.</div>
            @endif

            <div class="tq-ds-rejilla">
                @foreach ($tarjetas as $t)
                    @php
                        $base = max(1, $t['postulantes']);
                        $urgente = $t['estado'] === 'abierta' && $t['empieza_en'] <= 7;
                    @endphp
                    <article class="tq-ds-caja tq-ds-tarjeta" wire:key="vac-{{ $t['id'] }}" role="button" tabindex="0" aria-label="Vacante de {{ $t['categoria'] }}" @if ($t['estado'] === 'cubierta') data-cubierta @endif
                        wire:click="mountAction('verVacante', { vacante: {{ $t['id'] }} })" x-on:keydown.enter.prevent="$wire.mountAction('verVacante', { vacante: {{ $t['id'] }} })">
                        <div class="tq-ds-cabeza">
                            <div style="min-width: 0">
                                <div class="tq-ds-titulo">{{ $t['categoria'] }} <span class="tq-ds-sub" style="font-weight: 600">× {{ $t['cantidad'] }}</span></div>
                                <div class="tq-ds-sub">{{ $t['proyecto'] ? $t['proyecto'].' · '.\Illuminate\Support\Str::limit($t['proyecto_nombre'], 48) : 'Para la empresa' }}</div>
                                <div class="tq-ds-sub">Desde el {{ $t['desde'] }} · {{ $t['estado'] === 'cubierta' ? 'se cubrió en '.$t['dias'].' días' : $t['dias'].' días abierta' }}</div>
                            </div>
                            @if ($t['estado'] === 'cubierta')
                                <span class="tq-ds-estado" data-tono="verde">Cubierta</span>
                            @else
                                <span class="tq-ds-estado" @if ($urgente) data-tono="coral" @endif>{{ $t['faltan'] === 1 ? 'Falta 1' : 'Faltan '.$t['faltan'] }}{{ $urgente ? ($t['empieza_en'] < 0 ? ' · ya empezó' : ' · empieza en '.$t['empieza_en'].' d') : '' }}</span>
                            @endif
                        </div>
                        @if ($t['perfil'])<div class="tq-ds-sub">{{ $t['perfil'] }}</div>@endif
                        <div class="tq-ds-embudo" aria-hidden="true">
                            <span style="width: {{ round(($t['contratados'] / $base) * 100) }}%; background: var(--ds-verde)"></span>
                            <span style="width: {{ round((($t['entrevistados'] - $t['contratados']) / $base) * 100) }}%; background: var(--ds-acento)"></span>
                            <span style="width: {{ round((($t['postulantes'] - $t['entrevistados'] - $t['descartados']) / $base) * 100) }}%; background: color-mix(in oklab, var(--ds-acento) 40%, transparent)"></span>
                        </div>
                        <div class="tq-ds-leyenda">
                            <span><span class="tq-ds-punto" style="background: color-mix(in oklab, var(--ds-acento) 40%, transparent)"></span>{{ $t['postulantes'] }} postulantes</span>
                            <span><span class="tq-ds-punto" style="background: var(--ds-acento)"></span>{{ $t['entrevistados'] }} entrevistados</span>
                            <span><span class="tq-ds-punto" style="background: var(--ds-verde)"></span>{{ $t['contratados'] }} de {{ $t['cantidad'] }} contratados</span>
                            @if ($t['descartados'] > 0)<span>{{ $t['descartados'] }} {{ $t['descartados'] === 1 ? 'descartado' : 'descartados' }}</span>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
