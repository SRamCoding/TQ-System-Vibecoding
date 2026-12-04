{{-- MV-142: cada cambio de las metas del año: cuándo, quién, qué meta, de cuánto a cuánto y por qué. --}}
<div class="tq-g" style="gap: 0">
    @include('nucleo::filament.gerencia.estilos')
    @forelse ($cambios as $c)
        @php($f = fn ($v) => $v === null ? '—' : ($c['clave'] === 'margen' ? number_format((float) $v, 1).' %' : ($c['clave'] === 'cobranza' ? number_format((float) $v, 0).' días' : 'S/ '.number_format((float) $v, 2))))
        <div style="padding: 10px 0; border-top: 1px solid var(--g-borde); display: flex; flex-direction: column; gap: 2px">
            <span><b>{{ $c['que'] }}</b>: <span class="n">{{ $f($c['antes']) }} → <b>{{ $f($c['despues']) }}</b></span></span>
            <small style="color: var(--g-suave)">{{ $c['cuando'] }} · {{ $c['quien'] }}@if ($c['motivo']) · «{{ $c['motivo'] }}»@endif</small>
        </div>
    @empty
        <p class="tq-g-vacio">Sin cambios todavía.</p>
    @endforelse
</div>
