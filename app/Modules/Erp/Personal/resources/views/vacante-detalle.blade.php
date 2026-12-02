{{-- Observación 11.4.3 (MV-116): los candidatos de una vacante en el panel deslizante, cada uno con sus acciones. --}}
@php
    $estados = ['postulante' => ['Postulante', 'gris'], 'entrevistado' => ['Entrevistado', 'azul'], 'contratado' => ['Contratado', 'verde'], 'descartado' => ['Descartado', 'gris']];
    $motivos = \App\Modules\Erp\Personal\Services\PersonasService::MOTIVOS_DESCARTE;
@endphp
<div class="tq-vd">
    <style>
        .tq-vd { --vd-borde: var(--tq-borde, var(--gray-200)); --vd-suave: var(--tq-texto-suave, var(--gray-500)); --vd-verde: #17785A; --vd-azul: #2F5BD3; display: flex; flex-direction: column; gap: 0.9rem; font-size: 0.875rem; }
        .dark .tq-vd { --vd-borde: var(--tq-borde, #45413A); --vd-suave: var(--tq-texto-suave, #A8ADB4); --vd-verde: #7FD6B0; --vd-azul: #9DB5FF; }
        .tq-vd-sub { font-size: 0.78rem; color: var(--vd-suave); }
        .tq-vd-cand { border: 1px solid var(--vd-borde); border-radius: 0.75rem; padding: 0.75rem 0.9rem; display: flex; flex-direction: column; gap: 0.4rem; }
        .tq-vd-cand[data-estado="descartado"] { opacity: .7; }
        .tq-vd-fila { display: flex; align-items: flex-start; gap: 0.6rem; }
        .tq-vd-tag { margin-left: auto; white-space: nowrap; font-size: 0.72rem; font-weight: 600; padding: 0.1rem 0.55rem; border-radius: 9999px; border: 1px solid var(--vd-borde); color: var(--vd-suave); }
        .tq-vd-tag[data-tono="verde"] { color: var(--vd-verde); border-color: var(--vd-verde); }
        .tq-vd-tag[data-tono="azul"] { color: var(--vd-azul); border-color: var(--vd-azul); }
        .tq-vd-acciones { display: flex; flex-wrap: wrap; gap: 0.4rem; }
        .tq-vd a { color: var(--primary-600); }
        .dark .tq-vd a { color: var(--primary-400); }
    </style>
    @if ($v === null)
        <p>Esa vacante ya no existe.</p>
    @else
        <div>
            <div>{{ $v['proyecto'] ? $v['proyecto'].' · '.$v['proyecto_nombre'] : 'Para la empresa' }}</div>
            <div class="tq-vd-sub">{{ $v['cantidad'] }} {{ $v['cantidad'] === 1 ? 'persona' : 'personas' }} desde el {{ $v['desde'] }} · {{ $v['estado'] === 'cubierta' ? 'cubierta en '.$v['dias'].' días' : $v['dias'].' días abierta · faltan '.$v['faltan'] }}</div>
            @if ($v['perfil'])<div class="tq-vd-sub">Perfil: {{ $v['perfil'] }}</div>@endif
        </div>
        @if ($puede && $v['estado'] === 'abierta')
            <div>{{ $action->getModalAction('candidato')(['vacante' => $v['id']])->size('sm') }}</div>
        @endif
        @forelse ($candidatos as $c)
            @php([$etiqueta, $tono] = $estados[$c->estado] ?? [$c->estado, 'gris'])
            <div class="tq-vd-cand" data-estado="{{ $c->estado }}" wire:key="cand-{{ $c->id }}">
                <div class="tq-vd-fila">
                    <div style="min-width: 0">
                        <div style="font-weight: 600">{{ $c->nombres }}</div>
                        <div class="tq-vd-sub">DNI {{ $c->dni }} · @if ($c->cv_ruta)<a href="{{ url('personal/cv/candidatos/'.$c->id) }}" target="_blank" rel="noopener">ver CV</a>@else sin CV @endif</div>
                    </div>
                    <span class="tq-vd-tag" data-tono="{{ $tono }}">{{ $etiqueta }}</span>
                </div>
                @if ($c->entrevista)
                    <div class="tq-vd-sub">Entrevista el {{ \Carbon\CarbonImmutable::parse($c->entrevista)->format('d/m/Y') }}{{ $c->entrevistador ? ' · por '.$c->entrevistador : '' }}</div>
                @endif
                @if ($c->nota)<div>{{ $c->nota }}</div>@endif
                @if ($c->estado === 'descartado' && $c->motivo_descarte)<div class="tq-vd-sub">Descartado: {{ $motivos[$c->motivo_descarte] ?? $c->motivo_descarte }}</div>@endif
                @if ($puede && in_array($c->estado, ['postulante', 'entrevistado'], true))
                    <div class="tq-vd-acciones">
                        {{ $action->getModalAction('entrevistar')(['candidato' => $c->id])->label($c->estado === 'entrevistado' ? 'Editar entrevista' : 'Entrevistar')->button()->size('xs')->color('gray') }}
                        {{ $action->getModalAction('contratar')(['candidato' => $c->id])->button()->size('xs') }}
                        {{ $action->getModalAction('descartar')(['candidato' => $c->id])->button()->size('xs') }}
                    </div>
                @endif
            </div>
        @empty
            <p class="tq-vd-sub">Todavía no hay candidatos.</p>
        @endforelse
    @endif
</div>
