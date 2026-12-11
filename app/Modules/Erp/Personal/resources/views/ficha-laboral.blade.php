{{--
    Observación 13.4 (MV-124): el panel de una persona, el mismo en las pestañas Personas y Planilla de Fichas laborales.
    Arriba su foto, categoría, vínculo y habilitación; pestañas Datos, Habilitación, Experiencia y Pagos (solo con el
    permiso de planilla). Sus acciones y los PDF se abren encima del panel. Antes (MV-116): habilitación,
    certificaciones, experiencia y CV en una sola columna.
--}}
@php
    $f = fn ($d) => $d ? \Carbon\CarbonImmutable::parse($d)->format('d/m/Y') : '—';
    $s = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $hoy = \App\Modules\Nucleo\Tiempo\Calendario::hoy();
    $completa = $faltan === [];
    $pestanas = ['datos' => 'Datos', 'habilitacion' => 'Habilitación', 'experiencia' => 'Experiencia'] + ($pagos !== null ? ['pagos' => 'Pagos'] : []);
    $inicial = isset($pestanas[$pestana]) ? $pestana : 'datos';
    $arg = ['colaborador' => $c->id];
    $jornada = \App\Modules\Erp\Personal\Services\TareoService::textoJornada(\App\Modules\Erp\Personal\Services\TareoService::jornadaDe((array) $c));
@endphp
<div class="tq-fl">
    <style>
        .tq-fl { --fl-borde: var(--tq-borde, var(--gray-200)); --fl-suave: var(--tq-texto-suave, var(--gray-500)); --fl-verde: #17785A; --fl-ambar: var(--tq-ambar);
            --fl-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); display: flex; flex-direction: column; gap: 1.2rem; font-size: 0.875rem; }
        .dark .tq-fl { --fl-borde: var(--tq-borde, #45413A); --fl-suave: var(--tq-texto-suave, #A8ADB4); --fl-verde: #7FD6B0; --fl-ambar: var(--tq-ambar);
            --fl-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); }
        .tq-fl h4 { font-weight: 700; font-size: 0.9rem; margin: 0 0 0.4rem; }
        .tq-fl-sub { font-size: 0.78rem; color: var(--fl-suave); }
        .tq-fl-aviso { padding: 0.6rem 0.8rem; border-radius: 0.6rem; border: 1px solid var(--fl-coral); color: var(--fl-coral); background: color-mix(in oklab, var(--fl-coral) 8%, transparent); font-weight: 600; }
        .tq-fl-ok { padding: 0.6rem 0.8rem; border-radius: 0.6rem; border: 1px solid var(--fl-verde); color: var(--fl-verde); background: color-mix(in oklab, var(--fl-verde) 8%, transparent); font-weight: 600; }
        .tq-fl-lista { display: flex; flex-direction: column; }
        .tq-fl-fila { display: flex; justify-content: space-between; gap: 0.75rem; padding: 0.45rem 0; border-bottom: 1px solid var(--fl-borde); }
        .tq-fl-fila:last-child { border-bottom: 0; }
        .tq-fl-estado { font-size: 0.78rem; font-weight: 600; white-space: nowrap; }
        .tq-fl-estado[data-tono="ok"] { color: var(--fl-verde); }
        .tq-fl-estado[data-tono="mal"] { color: var(--fl-coral); }
        .tq-fl-estado[data-tono="pronto"] { color: var(--fl-ambar); }
        .tq-fl-tabla { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
        .tq-fl-tabla th { text-align: left; color: var(--fl-suave); font-weight: 600; padding: 0.35rem 0.4rem; border-bottom: 1px solid var(--fl-borde); }
        .tq-fl-tabla td { padding: 0.45rem 0.4rem; border-bottom: 1px solid var(--fl-borde); vertical-align: top; }
        .tq-fl-tabla .n { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-fl a.tq-fl-enlace { color: var(--primary-600); }
        .dark .tq-fl a.tq-fl-enlace { color: var(--primary-400); }

        .tq-fl-cab { display: flex; gap: 0.9rem; align-items: center; }
        .tq-fl-chip { display: inline-block; font-size: 0.75rem; font-weight: 600; padding: 0.1rem 0.55rem; border-radius: 9999px; border: 1px solid currentColor; }
        .tq-fl-chip[data-tono="ok"] { color: var(--fl-verde); } .tq-fl-chip[data-tono="mal"] { color: var(--fl-coral); }
        .tq-fl-tabs { display: flex; gap: 0.25rem; border-bottom: 1px solid var(--fl-borde); overflow-x: auto; }
        .tq-fl-tab { padding: 0.5rem 0.8rem; font-size: 0.85rem; font-weight: 500; color: var(--fl-suave); border-bottom: 2px solid transparent; margin-bottom: -1px; background: none; cursor: pointer; white-space: nowrap; }
        .tq-fl-tab[aria-selected="true"] { color: var(--tq-franja-apoyo, #8A3FA8); border-bottom-color: var(--tq-franja-apoyo, #8A3FA8); font-weight: 600; }
        .dark .tq-fl-tab[aria-selected="true"] { color: color-mix(in oklab, var(--tq-franja-apoyo, #8A3FA8) 55%, white); border-bottom-color: currentColor; }
        .tq-fl-panel { display: flex; flex-direction: column; gap: 1.2rem; }
        .tq-fl-acciones { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .tq-fl-dato { display: grid; grid-template-columns: 9.5rem 1fr; gap: 0.35rem 0.75rem; }
        .tq-fl-dato dt { color: var(--fl-suave); font-size: 0.8rem; } .tq-fl-dato dd { margin: 0; }
        .tq-fl-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 0.6rem; }
        .tq-fl-cifra { border: 1px solid var(--fl-borde); border-radius: 0.6rem; padding: 0.6rem 0.75rem; }
        .tq-fl-cifra > span { display: block; font-size: 0.75rem; color: var(--fl-suave); } .tq-fl-cifra b { font-size: 1.1rem; font-variant-numeric: tabular-nums; }
        .tq-fl-ilus { font-size: 0.7rem; font-weight: 600; color: var(--fl-ambar); border: 1px solid var(--fl-ambar); border-radius: 9999px; padding: 0 0.45rem; margin-left: 0.35rem; }
        .tq-fl-boton { color: var(--primary-600); background: none; padding: 0; cursor: pointer; font: inherit; }
        .dark .tq-fl-boton { color: var(--primary-400); }
    </style>

    <div class="tq-fl-cab">
        @include('personal::avatar', ['a' => \App\Modules\Erp\Personal\Services\PersonalService::avatar($c), 'tam' => 64])
        <div style="min-width: 0">
            <div style="font-weight: 600">{{ $c->categoria }} · {{ $c->vinculo === 'planilla' ? 'Planilla' : 'Eventual' }}@if (! $c->es_activo) · <span class="tq-fl-sub">se fue el {{ $f($c->salida) }}</span>@endif</div>
            <div class="tq-fl-sub">DNI {{ $c->dni }} · en la empresa desde {{ $f($c->ingreso ?? null) }}</div>
            <div style="margin-top: 0.3rem">
                @if ($completa)
                    <span class="tq-fl-chip" data-tono="ok">Habilitado{{ $c->habilitado_hasta && substr((string) $c->habilitado_hasta, 0, 4) < '2099' ? ' hasta el '.$f($c->habilitado_hasta) : '' }}</span>
                @else
                    <span class="tq-fl-chip" data-tono="mal">Habilitación incompleta · falta {{ implode(', ', $faltan) }}</span>
                @endif
            </div>
        </div>
    </div>

    <div x-data="{ tab: @js($inicial) }" style="display: flex; flex-direction: column; gap: 1rem">
        <div class="tq-fl-tabs" role="tablist">
            @foreach ($pestanas as $clave => $nombre)
                <button type="button" class="tq-fl-tab" role="tab" x-on:click="tab = '{{ $clave }}'" x-bind:aria-selected="tab === '{{ $clave }}'">{{ $nombre }}</button>
            @endforeach
        </div>

        {{-- Datos: contrato, jornada e ingreso. --}}
        <div class="tq-fl-panel" x-show="tab === 'datos'" role="tabpanel">
            <dl class="tq-fl-dato">
                <dt>Vínculo</dt><dd>{{ $c->vinculo === 'planilla' ? 'Planilla (contrato laboral)' : 'Eventual (por obra)' }}</dd>
                <dt>Categoría</dt><dd>{{ $c->categoria }}</dd>
                <dt>Ingreso</dt><dd>{{ $f($c->ingreso ?? null) }}</dd>
                <dt>Jornada</dt><dd>{{ $jornada }}</dd>
                @if ($c->salida)<dt>Salida</dt><dd>{{ $f($c->salida) }}{{ $c->motivo_salida ? ' · '.$c->motivo_salida : '' }}</dd>@endif
                <dt>CV</dt><dd>@if (! empty($c->cv_ruta)){{ $action->getModalAction('panelPdf')(['url' => '/personal/cv/colaboradores/'.$c->id, 'titulo' => 'CV de '.$c->nombres])->label('Ver su CV')->link() }}@else<span class="tq-fl-sub">Sin CV</span>@endif</dd>
            </dl>
            <div class="tq-fl-acciones">
                {{ $action->getModalAction('panelFoto')($arg)->button()->size('sm') }}
                {{ $action->getModalAction('panelJornada')($arg)->button()->size('sm') }}
                {{ $action->getModalAction('panelCv')($arg)->button()->size('sm') }}
                @if ($c->es_activo){{ $action->getModalAction('panelSalida')($arg)->button()->size('sm') }}@endif
            </div>
        </div>

        {{-- Habilitación: SCTR, examen médico, inducción y certificaciones con vencimiento. --}}
        <div class="tq-fl-panel" x-show="tab === 'habilitacion'" x-cloak role="tabpanel">
        <section>
        <h4>Habilitación de campo</h4>
        @if ($completa)
            <div class="tq-fl-ok">Habilitación completa{{ $c->habilitado_hasta ? ' hasta el '.$f($c->habilitado_hasta) : '' }}</div>
        @else
            <div class="tq-fl-aviso">Habilitación incompleta: no se le puede tarear (salvo autorización con motivo).</div>
        @endif
        <div class="tq-fl-lista" style="margin-top: 0.4rem">
            @foreach ($requisitos as $r)
                @php($pronto = $r['vigente'] && $r['vence'] && $r['vence'] <= \Carbon\CarbonImmutable::parse($hoy)->addDays(30)->toDateString())
                <div class="tq-fl-fila">
                    <span>{{ $r['requisito'] }}@if ($r['tipo'] === 'certificacion') <span class="tq-fl-sub">· la pide su categoría</span>@endif</span>
                    <span class="tq-fl-estado" data-tono="{{ ! $r['vigente'] ? 'mal' : ($pronto ? 'pronto' : 'ok') }}">
                        {{ ! $r['tiene'] ? 'Falta' : (! $r['vigente'] ? 'Venció el '.$f($r['vence']) : ($r['vence'] ? 'Vence el '.$f($r['vence']) : 'Vigente')) }}
                    </span>
                </div>
            @endforeach
        </div>
        </section>

        <section>
        <h4>Certificaciones</h4>
        @forelse ($certificaciones as $d)
            @php($vencida = $d['vence'] && $d['vence'] < $hoy)
            <div class="tq-fl-fila">
                <span>{{ $d['nombre'] }}@if ($d['emisor']) <span class="tq-fl-sub">· {{ $d['emisor'] }}</span>@endif</span>
                <span class="tq-fl-estado" data-tono="{{ $vencida ? 'mal' : 'ok' }}">{{ $d['vence'] ? ($vencida ? 'Venció el ' : 'Vence el ').$f($d['vence']) : 'No vence' }}</span>
            </div>
        @empty
            <p class="tq-fl-sub">Sin certificaciones. Agrégalas con «Agregar documento».</p>
        @endforelse
        </section>

            <div class="tq-fl-acciones">{{ $action->getModalAction('panelDocumento')($arg)->button()->size('sm') }}</div>
        </div>

        {{-- Experiencia: proyectos de sus asignaciones y su tareo (11.4.2). --}}
        <div class="tq-fl-panel" x-show="tab === 'experiencia'" x-cloak role="tabpanel">
    <section>
        <h4>Experiencia</h4>
        @if ($experiencia === [])
            <p class="tq-fl-sub">Todavía no estuvo en proyectos.</p>
        @else
            <table class="tq-fl-tabla">
                <thead><tr><th>Proyecto</th><th>Cliente</th><th>Fechas</th><th class="n">Horas</th><th>Rol</th></tr></thead>
                <tbody>
                    @foreach ($experiencia as $e)
                        <tr>
                            <td><span style="font-family: ui-monospace, monospace">{{ $e['codigo'] }}</span><br><span class="tq-fl-sub">{{ \Illuminate\Support\Str::limit($e['proyecto'], 50) }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($e['cliente'], 34) }}</td>
                            <td style="white-space: nowrap">{{ $f($e['desde']) }}<br><span class="tq-fl-sub">{{ $e['hasta'] ? 'a '.$f($e['hasta']) : 'a la fecha' }}</span></td>
                            <td class="n">{{ $e['horas'] }}</td>
                            <td>{{ $e['rol'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

            <div class="tq-fl-acciones">{{ $action->getModalAction('panelPdf')(['url' => '/personal/hoja/'.$c->id, 'titulo' => 'Hoja de personal clave · '.$c->nombres])->label('Hoja de personal clave')->icon('heroicon-o-document-text')->button()->size('sm') }}</div>
        </div>

        @if ($pagos !== null)
            {{-- Pagos (solo con el permiso de planilla): sueldo y su historia, boletas, vacaciones y CTS. --}}
            <div class="tq-fl-panel" x-show="tab === 'pagos'" x-cloak role="tabpanel">
                <div class="tq-fl-cifras">
                    <div class="tq-fl-cifra"><span>Sueldo vigente</span><b>{{ $s($pagos['vigente']['remuneracion']) }}</b><div class="tq-fl-sub">{{ strtoupper($pagos['vigente']['regimen']) }} · desde {{ $f($pagos['vigente']['desde']) }}</div></div>
                    <div class="tq-fl-cifra"><span>Vacaciones acumuladas<span class="tq-fl-ilus">ilustrativo</span></span><b>{{ rtrim(rtrim($pagos['vacaciones']['dias'], '0'), '.') ?: '0' }} días</b><div class="tq-fl-sub">{{ $s($pagos['vacaciones']['monto']) }} · desde {{ $f($pagos['vacaciones']['desde']) }}</div></div>
                    <div class="tq-fl-cifra"><span>CTS acumulada<span class="tq-fl-ilus">ilustrativo</span></span><b>{{ $s($pagos['cts']['monto']) }}</b><div class="tq-fl-sub">{{ $pagos['cts']['meses'] }} {{ $pagos['cts']['meses'] === 1 ? 'mes' : 'meses' }} desde {{ $f($pagos['cts']['desde']) }}</div></div>
                </div>
                <section>
                    <h4>Historia del sueldo</h4>
                    <table class="tq-fl-tabla">
                        <thead><tr><th>Desde</th><th class="n">Sueldo</th><th>Régimen</th><th>Motivo</th></tr></thead>
                        <tbody>
                            @foreach ($pagos['historia'] as $i => $h)
                                <tr><td>{{ $f($h['desde']) }}@if ($i === 0) <span class="tq-fl-sub">· vigente</span>@endif</td><td class="n">{{ $s($h['remuneracion']) }}</td><td>{{ strtoupper($h['regimen']) }}</td><td>{{ $h['motivo'] ?? '—' }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="tq-fl-acciones" style="margin-top: 0.5rem">{{ $action->getModalAction('panelSueldo')($arg)->button()->size('sm') }}</div>
                </section>
                <section>
                    <h4>Boletas</h4>
                    @if ($pagos['boletas'] === [])
                        <p class="tq-fl-sub">Todavía no está en ninguna planilla.</p>
                    @else
                        <table class="tq-fl-tabla">
                            <thead><tr><th>Periodo</th><th class="n">Neto</th><th class="n">Horas tareadas</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($pagos['boletas'] as $b)
                                    <tr>
                                        <td>{{ \Carbon\CarbonImmutable::createFromFormat('Y-m', $b['periodo'])->locale('es')->isoFormat('MMMM YYYY') }}@unless ($b['cerrada']) <span class="tq-fl-sub">· en cálculo</span>@endunless</td>
                                        <td class="n">{{ $s($b['neto']) }}</td>
                                        <td class="n">{{ rtrim(rtrim($b['horas'], '0'), '.') ?: '0' }} h</td>
                                        <td class="n">{{ $action->getModalAction('panelPdf')(['url' => '/personal/boleta/'.$b['linea'], 'titulo' => 'Boleta de pago · '.$b['periodo'].' · '.$c->nombres])->label('Ver boleta')->link() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
                <p class="tq-fl-sub">Vacaciones y CTS son ilustrativas: proporcionales al tiempo (30 días por año; CTS = (sueldo + 1/6 de gratificación) ÷ 12 por mes desde el último depósito) hasta que el contador dé las reglas.</p>
            </div>
        @endif
    </div>
</div>
