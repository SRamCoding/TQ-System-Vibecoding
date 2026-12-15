{{--
    Observación 22.7 (MV-199): la cuadrícula del tareo de un proyecto y semana dentro de Personal en proyectos (antes su
    propia pantalla, MV-069 y MV-070). Arriba el resumen «Semana N · abierta · tareado hasta hoy X h de Y h esperadas ·
    N sin horas hoy»; columnas Persona, Partida, los días, Total y Asignado; la columna de hoy resaltada, los días futuros
    en gris y en coral el día pasado en que la persona tareó menos de lo asignado (todas sus partidas); quien no tiene la
    habilitación completa, apagado y sin poder tarear (MV-116). Se escribe directo (Tab y Enter avanzan, Esc deshace).
    Recibe `$g` (de `TareoService::cuadricula` más el proyecto) y `$multi` (con «Todos los proyectos», su título encima).
--}}
@php
    $DIAS = \App\Modules\Erp\Personal\Services\TareoService::DIAS;
    $L = fn (string $h): string => \App\Modules\Erp\Personal\Services\TareoService::limpio($h);
    $r = $g['resumen'];
    $n = $g['lunes']->isoWeek();
    $estado = $g['tareo'] === null ? 'sin abrir' : ($g['tareo']['estado'] === 'cerrado' ? 'cerrada' : 'abierta');
    $futura = $g['lunes']->gt($g['hoy']);
    $diaHoy = $this->diaElegido();
@endphp
@once
    <style>
            .tq-tr { --tq-tr-sup: var(--tq-superficie, #fff); --tq-tr-elev: var(--tq-superficie-elevada, #fff); --tq-tr-borde: var(--tq-borde, var(--gray-200)); --tq-tr-suave: var(--tq-texto-suave, var(--gray-500));
                --tq-tr-acento: var(--tq-franja-misionales, #0790A8); --tq-tr-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --tq-tr-ambar: var(--tq-ambar); display: flex; flex-direction: column; gap: 0.75rem; }
            .dark .tq-tr { --tq-tr-sup: var(--tq-superficie, #33302B); --tq-tr-elev: var(--tq-superficie-elevada, #3A3731); --tq-tr-borde: var(--tq-borde, #45413A); --tq-tr-suave: var(--tq-texto-suave, #A8ADB4);
                --tq-tr-acento: var(--tq-franja-misionales, #7FE9FF); --tq-tr-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --tq-tr-ambar: var(--tq-ambar); }
            .tq-tr-suave { color: var(--tq-tr-suave); }
            .tq-tr-coral { color: var(--tq-tr-coral) !important; }
            .tq-tr-semana { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; border: 1px solid var(--tq-tr-borde); background: var(--tq-tr-sup); color: var(--tq-tr-suave); }
            .tq-tr-semana[aria-current="true"] { background: var(--tq-tr-acento); border-color: var(--tq-tr-acento); color: #fff; }
            .dark .tq-tr-semana[aria-current="true"] { color: #06262D; }
            .tq-tr-barra { position: relative; height: 0.45rem; border-radius: 9999px; background: color-mix(in oklab, var(--tq-tr-suave) 22%, transparent); overflow: hidden; }
            .tq-tr-lleno { position: absolute; inset: 0 auto 0 0; border-radius: 9999px; background: var(--tq-tr-acento); transition: width .3s ease; }
            .tq-tr-lleno[data-pasa] { background: var(--tq-tr-coral); }
            .tq-tr-selectores { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; }
            .tq-tr-seg { display: inline-flex; border: 1px solid var(--tq-tr-borde); border-radius: 9999px; overflow: hidden; background: var(--tq-tr-sup); }
            .tq-tr-seg button { padding: 0.3rem 0.9rem; font-size: 0.8rem; font-weight: 600; color: var(--tq-tr-suave); }
            .tq-tr-seg button[aria-pressed="true"] { background: var(--primary-600); color: #fff; }
            .dark .tq-tr-seg button[aria-pressed="true"] { background: var(--primary-400); color: var(--gray-950); }
            .tq-tr-caja { border-radius: 0.9rem; background: var(--tq-tr-elev); border: 1px solid var(--tq-tr-borde); overflow-x: auto; }
            .tq-tr-tabla { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
            .tq-tr-tabla th { padding: 0.55rem 0.5rem; font-size: 0.75rem; font-weight: 600; color: var(--tq-tr-suave); text-align: left; border-bottom: 1px solid var(--tq-tr-borde); white-space: nowrap; }
            .tq-tr-tabla td { padding: 0.35rem 0.5rem; border-bottom: 1px solid var(--tq-tr-borde); vertical-align: middle; }
            .tq-tr-tabla .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
            .tq-tr-tabla th.dia, .tq-tr-tabla td.dia { width: 3.4rem; text-align: center; }
            .tq-tr-tabla .feriado { background: repeating-linear-gradient(135deg, color-mix(in oklab, var(--tq-tr-suave) 12%, transparent) 0 6px, transparent 6px 12px); }
            .tq-tr-fila[data-jornada] td { opacity: .62; }
            .tq-tr-fila[data-jornada] td:hover { opacity: 1; }
            .tq-tr-fila[data-sctr] { background: color-mix(in oklab, var(--tq-tr-coral) 9%, transparent); }
            .tq-tr-persona { display: flex; align-items: center; gap: 0.5rem; min-width: 10.5rem; }
            .tq-tr-nombre { font-weight: 600; line-height: 1.2; }
            .tq-tr-etiqueta { display: inline-block; font-size: 0.68rem; font-weight: 600; padding: 0 0.45rem; border-radius: 9999px; border: 1px solid var(--tq-tr-borde); color: var(--tq-tr-suave); white-space: nowrap; }
            .tq-tr-etiqueta[data-tono="coral"] { border-color: var(--tq-tr-coral); color: var(--tq-tr-coral); }
            .tq-tr-etiqueta[data-tono="ambar"] { border-color: var(--tq-tr-ambar); color: var(--tq-tr-ambar); }
            .tq-tr-ambar { color: var(--tq-tr-ambar) !important; }
            .tq-tr-etiqueta[data-tono="acento"] { border-color: var(--tq-tr-acento); color: var(--tq-tr-acento); }
            .tq-tr-celda { width: 3rem; padding: 0.3rem 0.35rem; border-radius: 0.4rem; border: 1px solid transparent; background: transparent; text-align: center; font-variant-numeric: tabular-nums; }
            .tq-tr-celda:hover:not([readonly]) { border-color: var(--tq-tr-borde); }
            .tq-tr-celda:focus { outline: none; border-color: var(--primary-600); background: var(--tq-tr-sup); }
            .tq-tr-celda[data-extra] { border-color: var(--tq-tr-ambar); color: var(--tq-tr-ambar); font-weight: 700; }
            .tq-tr-marca { display: block; font-size: 0.62rem; font-weight: 700; line-height: 1; margin-top: 0.1rem; }
            .tq-tr-marca[data-tipo="falto"] { color: var(--tq-tr-coral); }
            .tq-tr-marca[data-tipo="quiza"] { color: var(--tq-tr-ambar); }
            .tq-tr-marca[data-tipo="extra"] { color: var(--tq-tr-ambar); }
            .tq-tr-partida { min-width: 9.5rem; max-width: 12rem; font-size: 0.8rem; }
            .tq-tr-icono { display: inline-flex; padding: 0.25rem; border-radius: 0.4rem; color: var(--tq-tr-suave); }
            .tq-tr-icono:hover { background: color-mix(in oklab, var(--tq-tr-suave) 14%, transparent); }
            .tq-tr-tabla tfoot td { font-weight: 700; border-bottom: 0; }
            .tq-tr-hoy { display: grid; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); gap: 0.75rem; }
            .tq-tr-tarjeta { display: flex; flex-direction: column; gap: 0.75rem; padding: 0.9rem 1rem; border-radius: 0.9rem; background: var(--tq-tr-elev); border: 1px solid var(--tq-tr-borde); }
            .tq-tr-tarjeta[data-sctr] { border-color: var(--tq-tr-coral); }
            .tq-tr-botones { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; }
            .tq-tr-boton { padding: 0.75rem; border-radius: 0.75rem; font-weight: 700; font-size: 1rem; border: 2px solid var(--tq-tr-borde); }
            .tq-tr-boton[data-que="vino"][aria-pressed="true"] { background: var(--success-600); border-color: var(--success-600); color: #fff; }
            .tq-tr-boton[data-que="falto"][aria-pressed="true"] { background: var(--tq-tr-coral); border-color: var(--tq-tr-coral); color: #fff; }
            .tq-tr-boton:disabled { opacity: .45; cursor: not-allowed; }
            .tq-tr-dias { display: flex; flex-wrap: wrap; gap: 0.35rem; }
            @media (prefers-reduced-motion: reduce) { .tq-tr-lleno { transition: none; } }
            /* MV-199: la columna de hoy resaltada, los días futuros en gris y en coral el día pasado con menos horas que lo asignado. */
            .tq-tr-tabla th.dia[data-dia="hoy"] { color: var(--tq-tr-acento); }
            .tq-tr-tabla [data-dia="hoy"] { background: color-mix(in oklab, var(--tq-tr-acento) 7%, transparent); }
            .tq-tr-tabla td[data-dia="futuro"] .tq-tr-celda { color: var(--gray-400); }
            .dark .tq-tr-tabla td[data-dia="futuro"] .tq-tr-celda { color: var(--gray-500); }
            .tq-tr-tabla th.dia[data-dia="futuro"] { color: var(--gray-400); }
            .tq-tr-celda[data-corto] { background: color-mix(in oklab, var(--tq-tr-coral) 13%, transparent); color: var(--tq-tr-coral); font-weight: 600; }
            .tq-tr-cab { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem 1rem; padding: 0.75rem 1rem; border-bottom: 1px solid var(--tq-tr-borde); }
            .tq-tr-cab-izq { display: flex; align-items: center; gap: 0.6rem; font-size: 0.85rem; color: var(--tq-tr-suave); }
            .tq-tr-resumen { font-size: 0.82rem; color: var(--tq-tr-suave); font-variant-numeric: tabular-nums; }
            .tq-tr-resumen b { color: var(--tq-texto, inherit); font-weight: 700; }
            .tq-tr-proy { font-weight: 600; font-size: 0.9rem; }
            .tq-tr-proy code { font-family: ui-monospace, monospace; font-size: 0.78rem; color: var(--tq-tr-suave); }
            .tq-tr-solo-celular { display: none; }
            @media (max-width: 640px) { .tq-tr-solo-celular { display: inline-block; } }
    </style>
@endonce
<div class="tq-tr" wire:key="tareo-{{ $g['proyecto'] }}">
    <div class="tq-tr-caja">
        <div class="tq-tr-cab">
            <div class="tq-tr-cab-izq">
                @if ($multi)
                    <span class="tq-tr-proy"><code>{{ $g['codigo'] }}</code> · {{ \App\Modules\Erp\Personal\Services\PersonalEnProyectosService::corto($g['nombre']) }}</span>
                    <x-filament::link tag="button" size="sm" wire:click="elegirProyecto({{ $g['proyecto'] }})">Solo este</x-filament::link>
                @endif
            </div>
            <div class="tq-tr-resumen">
                Semana {{ $n }} · {{ $estado }}
                @if ($futura)
                    · todavía no empieza
                @else
                    · tareado hasta hoy <b>{{ $r['tareado'] }} h</b> de {{ $r['esperadas'] }} h esperadas
                    @if ($r['sin_horas_hoy'] > 0)· <span class="tq-tr-coral">{{ $r['sin_horas_hoy'] }} sin horas hoy</span>@endif
                @endif
            </div>
        </div>

        @if ($this->agrupar === 'hoy')
            @php $porPersona = collect($g['filas'])->groupBy(fn ($f) => $f['persona']['id']); @endphp
            <div class="tq-tr-hoy" style="padding: 0.75rem">
                @forelse ($porPersona as $id => $fs)
                    @php
                        $p = $fs->first()['persona'];
                        $h = $fs->reduce(fn ($s, $f) => bcadd($s, $f['celdas'][$diaHoy]['horas'] ?? '0', 1), '0');
                        $falto = $fs->contains(fn ($f) => $f['celdas'][$diaHoy]['falto'] ?? false);
                    @endphp
                    <article class="tq-tr-tarjeta" wire:key="hoy-{{ $g['proyecto'] }}-{{ $id }}" @if ($p['sctr_mal']) data-sctr @endif>
                        <div class="tq-tr-persona">
                            @include('personal::avatar', ['a' => $p['avatar'], 'tam' => 44])
                            <div><div class="tq-tr-nombre">{{ $p['nombres'] }}</div><div class="tq-tr-suave" style="font-size: 0.8rem">{{ $p['categoria'] }} · {{ $L($h) }} h</div></div>
                        </div>
                        <div class="tq-tr-botones">
                            <button type="button" class="tq-tr-boton" data-que="vino" aria-pressed="{{ bccomp($h, '0', 1) > 0 ? 'true' : 'false' }}" wire:click="asistencia({{ $g['proyecto'] }}, {{ $id }}, true)" @disabled(! $g['puede'] || $p['sctr_mal'] || isset($g['feriados'][$diaHoy]))>Vino</button>
                            <button type="button" class="tq-tr-boton" data-que="falto" aria-pressed="{{ $falto ? 'true' : 'false' }}" wire:click="asistencia({{ $g['proyecto'] }}, {{ $id }}, false)" @disabled(! $g['puede'] || $p['sctr_mal'] || isset($g['feriados'][$diaHoy]))>Faltó</button>
                        </div>
                    </article>
                @empty
                    <p class="tq-tr-suave" style="padding: 0.5rem">Nadie tareado esta semana.</p>
                @endforelse
            </div>
        @elseif ($this->agrupar === 'partida')
            <table class="tq-tr-tabla">
                <thead><tr><th>Partida</th><th class="num">Personas</th><th class="num">Horas</th><th class="num">Costo de la semana</th><th style="min-width: 14rem">Mano de obra gastada / presupuestada</th></tr></thead>
                <tbody>
                    @forelse ($g['porPartida'] as $p)
                        <tr wire:key="partida-{{ $g['proyecto'] }}-{{ $p['id'] }}">
                            <td><span style="font-family: ui-monospace, monospace">{{ $p['codigo'] }}</span> · {{ $p['nombre'] }}</td>
                            <td class="num">{{ $p['personas'] }}</td>
                            <td class="num">{{ $p['horas'] }}</td>
                            <td class="num" style="font-family: ui-monospace, monospace">S/ {{ number_format((float) $p['costo'], 2) }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.6rem">
                                    <span class="tq-tr-barra" style="flex: 1"><span class="tq-tr-lleno" style="width: {{ min(100, $p['porcentaje']) }}%" @if ($p['porcentaje'] > 100) data-pasa @endif></span></span>
                                    <span @class(['num', 'tq-tr-coral' => $p['porcentaje'] > 100]) style="font-weight: 600">{{ $p['porcentaje'] }} %</span>
                                </div>
                                <span class="tq-tr-suave" style="font-size: 0.72rem">S/ {{ number_format((float) $p['gastado'], 2) }} de S/ {{ number_format((float) $p['presupuestado'], 2) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tq-tr-suave" style="padding: 1rem">Sin horas por partida esta semana.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table class="tq-tr-tabla" x-data="{
                    mover(e) {
                        const celdas = [...this.$root.querySelectorAll('input.tq-tr-celda:not([readonly])')];
                        const i = celdas.indexOf(e.target);
                        const siguiente = celdas.slice(i + 1).find((c) => c.dataset.col === e.target.dataset.col);
                        e.target.blur();
                        siguiente?.focus(); siguiente?.select();
                    },
                }">
                <thead>
                    <tr>
                        <th>Persona</th>
                        <th>Partida</th>
                        @foreach ($g['dias'] as $i => $dd)
                            <th @class(['dia', 'feriado' => isset($g['feriados'][$dd])]) data-dia="{{ $g['estadoDia'][$dd] }}" @if (isset($g['feriados'][$dd])) title="{{ $g['feriados'][$dd] }}" @endif>{{ $DIAS[$dd] }} {{ $g['lunes']->addDays($i)->format('d') }}</th>
                        @endforeach
                        <th class="num">Total</th>
                        <th class="num">Asignado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($g['filas'] as $f)
                        @php $p = $f['persona']; @endphp
                        <tr class="tq-tr-fila" data-tq-fila="linea-{{ $f['linea'] }}" wire:key="linea-{{ $f['linea'] }}" @if ($f['de_jornada']) data-jornada @endif @if ($p['sctr_mal']) data-sctr @endif>
                            <td>
                                @if ($f['primera'])
                                    <div class="tq-tr-persona">
                                        @include('personal::avatar', ['a' => $p['avatar'], 'tam' => 32])
                                        <div style="display: flex; flex-direction: column; gap: 0.1rem">
                                            <span class="tq-tr-nombre">{{ $p['nombres'] }}</span>
                                            @if ($p['sctr_mal'])
                                                <span class="tq-tr-coral" style="font-size: 0.72rem">No se tarea · habilitación incompleta</span>
                                            @else
                                                <span class="tq-tr-suave" style="font-size: 0.72rem">{{ $p['categoria'] }} · {{ $p['dedicacion'] }} %@if ($f['sin_horas_hoy']) · <span class="tq-tr-coral">sin horas hoy</span>@endif</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($f['editable'])
                                    <x-filament::input.wrapper class="tq-tr-partida" :valid="$f['partida'] !== null">
                                        <x-filament::input.select wire:change="cambiarPartida({{ $f['linea'] }}, $event.target.value)" aria-label="Partida">
                                            @if ($f['partida'] === null)<option value="">Elige la partida</option>@endif
                                            @foreach ($g['partidas'] as $id => $texto)
                                                <option value="{{ $id }}" @selected(($f['partida']['id'] ?? null) === (int) $id)>{{ $texto }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                @else
                                    <span style="font-size: 0.8rem">@if ($f['partida'])<span style="font-family: ui-monospace, monospace" class="tq-tr-suave">{{ $f['partida']['codigo'] }}</span> {{ $f['partida']['nombre'] }}@else Sin partida @endif</span>
                                @endif
                                @if ($f['de_jornada'])<span class="tq-tr-etiqueta" data-tono="acento" style="margin-top: 0.2rem">de la jornada</span>@endif
                            </td>
                            @foreach ($g['dias'] as $dd)
                                @php $c = $f['celdas'][$dd]; @endphp
                                <td @class(['dia', 'feriado' => $c['feriado'] !== null]) data-dia="{{ $c['estado'] }}" @if ($c['feriado']) title="{{ $c['feriado'] }}" @endif>
                                    <input type="text" inputmode="decimal" class="tq-tr-celda" data-col="{{ $dd }}" value="{{ $c['horas'] === '0' ? ($c['estado'] === 'futuro' ? '·' : '') : $c['horas'] }}"
                                        aria-label="{{ $p['nombres'] }}, {{ $DIAS[$dd] }}" @if ($c['extra']) data-extra title="Horas extra" @endif @if ($c['corto']) data-corto title="Tareó menos de lo asignado ese día" @endif
                                        @if (! $f['editable']) readonly tabindex="-1" @endif
                                        @if ($f['editable'])
                                            x-on:focus="if ($el.value === '·') $el.value = ''; $el.dataset.antes = $el.value; $el.select()"
                                            x-on:keydown.escape.prevent="$el.value = $el.dataset.antes; $el.blur()"
                                            x-on:keydown.enter.prevent="mover($event)"
                                            x-on:change="$wire.celda({{ $f['linea'] }}, '{{ $dd }}', $el.value)"
                                        @endif>
                                    @if ($c['falto'])<span class="tq-tr-marca" data-tipo="falto">faltó</span>
                                    @elseif ($c['falta_quiza'])<span class="tq-tr-marca" data-tipo="quiza">¿faltó?</span>
                                    @elseif ($c['extra'])<span class="tq-tr-marca" data-tipo="extra">horas extra</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="num" style="font-weight: 700">{{ $f['horas'] }} h</td>
                            <td class="num tq-tr-suave">{{ $f['asignado_h'] !== null ? $f['asignado_h'].' h' : '' }}</td>
                            <td style="white-space: nowrap">
                                @if ($f['editable'])
                                    <button type="button" class="tq-tr-icono" wire:click="llenarFila({{ $f['linea'] }})" title="Llenar la fila" aria-label="Llenar la fila"><x-filament::icon icon="heroicon-m-arrows-right-left" class="h-4 w-4" /></button>
                                    <button type="button" class="tq-tr-icono" wire:click="quitarFila({{ $f['linea'] }})" wire:confirm="¿Quitar esta línea?" title="Quitar la línea" aria-label="Quitar la línea"><x-filament::icon icon="heroicon-m-x-mark" class="h-4 w-4" /></button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @if ($g['filas'] === [] && $g['faltantes'] === [])
                        <tr><td colspan="{{ count($g['dias']) + 5 }}" class="tq-tr-suave" style="padding: 0.9rem">{{ $g['tareo'] === null ? 'La semana todavía no se abre: elige «Solo este» para abrirla con la gente asignada.' : 'Nadie tareado esta semana.' }}</td></tr>
                    @endif
                    @foreach ($g['faltantes'] as $p)
                        <tr class="tq-tr-fila" data-sctr wire:key="falta-{{ $g['proyecto'] }}-{{ $p['id'] }}">
                            <td>
                                <div class="tq-tr-persona">
                                    @include('personal::avatar', ['a' => $p['avatar'], 'tam' => 32])
                                    <div style="display: flex; flex-direction: column; gap: 0.1rem"><span class="tq-tr-nombre">{{ $p['nombres'] }}</span><span class="tq-tr-coral" style="font-size: 0.72rem">No se tarea · habilitación incompleta</span></div>
                                </div>
                            </td>
                            <td class="tq-tr-suave" style="font-size: 0.8rem">—</td>
                            @foreach ($g['dias'] as $dd)<td class="dia tq-tr-suave" data-dia="{{ $g['estadoDia'][$dd] }}">–</td>@endforeach
                            <td class="num" style="font-weight: 700">0 h</td>
                            <td class="num tq-tr-suave">{{ $L(bcdiv(bcmul($p['jornada_total'], (string) $p['dedicacion'], 2), '100', 1)) }} h</td>
                            <td></td>
                        </tr>
                    @endforeach
                    @if ($g['puede'])
                        <tr x-data="{ persona: '', partida: '' }" wire:key="fila-nueva-{{ $g['proyecto'] }}">
                            <td>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select x-model="persona" aria-label="Persona">
                                        <option value="">Agregar persona…</option>
                                        @foreach ($g['personas'] as $id => $nom)<option value="{{ $id }}">{{ $nom }}</option>@endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </td>
                            <td>
                                <x-filament::input.wrapper class="tq-tr-partida">
                                    <x-filament::input.select x-model="partida" aria-label="Partida">
                                        <option value="">Partida…</option>
                                        @foreach ($g['partidas'] as $id => $texto)<option value="{{ $id }}">{{ $texto }}</option>@endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </td>
                            <td colspan="{{ count($g['dias']) + 3 }}">
                                <x-filament::button size="sm" color="gray" icon="heroicon-m-plus" x-on:click="$wire.agregarFila({{ $g['proyecto'] }}, persona, partida); persona = ''; partida = ''">Agregar fila</x-filament::button>
                            </td>
                        </tr>
                    @endif
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        @foreach ($g['dias'] as $dd)<td class="num dia" data-dia="{{ $g['estadoDia'][$dd] }}">{{ $g['totalesDia'][$dd] === '0' ? '' : $g['totalesDia'][$dd] }}</td>@endforeach
                        <td class="num">{{ $g['horas'] }} h</td>
                        <td></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        @endif
    </div>
</div>
