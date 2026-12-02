{{--
    Observación 11.4 (MV-116): la ficha laboral en el panel deslizante. Arriba su habilitación (lo que pide y lo que
    falta, en coral); luego sus certificaciones con vencimiento, su experiencia (proyectos de sus asignaciones y su tareo,
    con cliente, fechas, horas y rol) y su CV; el botón «Hoja de personal clave» abre el PDF para el expediente.
--}}
@php
    $f = fn ($d) => $d ? \Carbon\CarbonImmutable::parse($d)->format('d/m/Y') : '—';
    $hoy = \App\Modules\Nucleo\Tiempo\Calendario::hoy();
    $completa = collect($requisitos)->every(fn ($r) => $r['vigente']);
@endphp
<div class="tq-fl">
    <style>
        .tq-fl { --fl-borde: var(--tq-borde, var(--gray-200)); --fl-suave: var(--tq-texto-suave, var(--gray-500)); --fl-verde: #17785A; --fl-ambar: #B7791F;
            --fl-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); display: flex; flex-direction: column; gap: 1.2rem; font-size: 0.875rem; }
        .dark .tq-fl { --fl-borde: var(--tq-borde, #45413A); --fl-suave: var(--tq-texto-suave, #A8ADB4); --fl-verde: #7FD6B0; --fl-ambar: #F2C46B;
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
    </style>

    <div>
        <div>{{ $c->categoria }} · {{ $c->vinculo === 'planilla' ? 'Planilla' : 'Eventual' }} · DNI {{ $c->dni }}</div>
        <div class="tq-fl-sub">En la empresa desde {{ $f($c->ingreso ?? null) }}</div>
    </div>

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
            <p class="tq-fl-sub">Sin certificaciones. Agrégalas con «Documento».</p>
        @endforelse
    </section>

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

    <section style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem">
        <x-filament::button tag="a" href="{{ url('personal/hoja/'.$c->id) }}" target="_blank" icon="heroicon-o-document-text">Hoja de personal clave</x-filament::button>
        @if (! empty($c->cv_ruta))
            <a class="tq-fl-enlace" href="{{ url('personal/cv/colaboradores/'.$c->id) }}" target="_blank" rel="noopener">Ver su CV</a>
        @else
            <span class="tq-fl-sub">Sin CV: súbelo con el botón «CV» de su fila.</span>
        @endif
    </section>
</div>
