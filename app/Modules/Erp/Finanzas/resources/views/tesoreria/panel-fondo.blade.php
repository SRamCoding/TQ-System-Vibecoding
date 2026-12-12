{{-- Observación 13.7 (MV-125): el panel de un fondo: cifras, sus gastos con foto o comprobante y Aprobar / Observar; Registrar gasto, Leer nota por foto y Rendir. --}}
@php
    $s = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $estados = ['abierto' => 'Abierto', 'por_rendir' => 'Por rendir', 'rendido' => 'Rendido'];
    $eg = ['por_aprobar' => ['Por aprobar', 'tq-fz-ambar'], 'aprobado' => ['Aprobado', 'tq-fz-verde'], 'observado' => ['Observado', 'tq-fz-coral']];
@endphp
@include('finanzas::tesoreria.estilos')
<div class="tq-fz">
    <style>
        .tq-fz-gasto { display: flex; gap: 0.7rem; align-items: center; border: 1px solid var(--fz-borde); border-radius: 0.5rem; padding: 0.55rem; }
        .tq-fz-foto { width: 3rem; height: 3.6rem; flex: none; border-radius: 0.3rem; background: var(--fz-neutro); display: grid; place-items: center; overflow: hidden; }
        .tq-fz-foto img { width: 100%; height: 100%; object-fit: cover; }
        .tq-fz-foto svg { width: 1.6rem; height: 1.6rem; stroke: var(--fz-suave); }
    </style>
    @if ($f === null)
        <p>Ese fondo ya no existe.</p>
    @else
        <div class="tq-fz-tarjeta" data-tono="{{ $f['tono'] }}" style="cursor: default">
            <div class="tq-fz-fila"><span class="tq-fz-titulo">{{ $f['codigo'] }} · {{ $f['proyecto'] }}</span><span class="tq-fz-insignia">{{ $estados[$f['estado']] }}</span></div>
            <div class="tq-fz-sub">Entregado el {{ $f['entregado'] }}{{ $f['tipo'] === 'caja_chica' ? ($f['proyecto_id'] === null ? ' · caja chica de la oficina' : ' · caja chica de obra') : ' · rendición' }}</div>
        </div>
        <div class="tq-fz-cifras" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
            <div class="tq-fz-cifra"><span>Entregado</span><b style="font-size: 1.05rem">{{ $s($f['monto']) }}</b></div>
            <div class="tq-fz-cifra"><span>Gastado</span><b style="font-size: 1.05rem">{{ $s($f['gastado']) }}</b></div>
            <div class="tq-fz-cifra"><span>Saldo</span><b style="font-size: 1.05rem">{{ $s($f['saldo']) }}</b></div>
        </div>
        @if ($puede && $f['estado'] !== 'rendido')
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem">
                {{ $action->getModalAction('gasto')(['fondo' => $f['id']])->button()->size('sm') }}
                {{ $action->getModalAction('foto')(['fondo' => $f['id']])->button()->size('sm') }}
                @if ($f['por_aprobar'] === 0){{ $action->getModalAction('rendir')(['fondo' => $f['id']])->button()->size('sm') }}@endif
            </div>
        @endif
        <section>
            <h4>Gastos</h4>
            <div style="display: flex; flex-direction: column; gap: 0.5rem">
                @forelse ($gastos as $g)
                    <div class="tq-fz-gasto" wire:key="g-{{ $g['id'] }}">
                        <div class="tq-fz-foto">
                            @if ($g['foto'])<img src="{{ $g['foto'] }}" alt="Foto de {{ $g['descripcion'] }}">@else<svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/></svg>@endif
                        </div>
                        <div style="flex: 1; min-width: 0">
                            <div style="font-weight: 600">{{ $g['descripcion'] }}</div>
                            <div class="tq-fz-sub">{{ $g['fecha'] }} · {{ $g['comprobante'] ?? 'sin comprobante' }}{{ $g['ia'] ? ' · leído de la foto por IA, revisar' : '' }}</div>
                        </div>
                        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.3rem">
                            <span class="tq-fz-monto">{{ $s($g['monto']) }}</span>
                            @if ($g['estado'] === 'por_aprobar' && $puede)
                                <span style="display: flex; gap: 0.3rem">
                                    {{ $action->getModalAction('observar')(['gasto' => $g['id'], 'fondo' => $f['id']])->button()->size('xs') }}
                                    {{ $action->getModalAction('aprobar')(['gasto' => $g['id'], 'fondo' => $f['id']])->button()->size('xs') }}
                                </span>
                            @else
                                <span class="tq-fz-sub {{ $eg[$g['estado']][1] }}">{{ $eg[$g['estado']][0] }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="tq-fz-sub">Todavía no registró gastos.</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
