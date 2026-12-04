{{-- MV-145: el historial completo de una regla del negocio. --}}
<div class="tq-g" style="gap: 0">
    @include('nucleo::filament.gerencia.estilos')
    @forelse ($cambios as $c)
        <div style="padding: 10px 0; border-top: 1px solid var(--g-borde)">
            <span class="n">{{ $c['antes'] === null ? '—' : rtrim(rtrim($c['antes'], '0'), '.') }} → <b>{{ rtrim(rtrim($c['despues'], '0'), '.') }}</b></span> <small style="color: var(--g-suave)">· {{ $c['parametro'] }}</small><br>
            <small style="color: var(--g-suave)">{{ $c['cuando'] }} · {{ $c['quien'] }}@if ($c['motivo']) · «{{ $c['motivo'] }}»@endif</small>
        </div>
    @empty
        <p class="tq-g-vacio">Sin cambios todavía.</p>
    @endforelse
</div>
