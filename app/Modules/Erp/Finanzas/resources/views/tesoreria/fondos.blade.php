{{-- Observación 13.7 (MV-125): Fondos y rendiciones: cuatro cifras, chips por estado y una tarjeta por fondo; clic, su panel. --}}
@php
    $s = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $estados = ['abierto' => 'Abierto', 'por_rendir' => 'Por rendir', 'rendido' => 'Rendido'];
@endphp
<x-filament-panels::page>
    @include('finanzas::tesoreria.estilos')
    <div class="tq-fz">
        {{-- Observación 19.3: cada cifra abre su «De dónde sale». --}}
        <div class="tq-fz-cifras">
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'abierto' })"><span>Entregado y abierto</span><b>{{ $s($cifras['abierto']['monto']) }}</b><small>{{ $cifras['abierto']['n'] }} {{ $cifras['abierto']['n'] === 1 ? 'fondo' : 'fondos' }}</small></button>
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'por_rendir' })" data-tono="ambar"><span>Por rendir</span><b>{{ $cifras['por_rendir']['n'] }}</b><small>{{ $cifras['por_rendir']['gastos'] }} {{ $cifras['por_rendir']['gastos'] === 1 ? 'gasto por aprobar' : 'gastos por aprobar' }}</small></button>
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'tarde' })" data-tono="{{ $cifras['tarde']['n'] > 0 ? 'coral' : '' }}"><span>Abiertos hace más de {{ \App\Modules\Erp\Finanzas\Services\TesoreriaService::DIAS_FONDO }} días</span><b>{{ $cifras['tarde']['n'] }}</b><small>{{ $cifras['tarde']['quien'] ?? 'ninguno' }}</small></button>
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'rendido' })" data-tono="verde"><span>Rendido este mes</span><b>{{ $s($cifras['rendido']['monto']) }}</b><small>{{ $cifras['rendido']['n'] }} {{ $cifras['rendido']['n'] === 1 ? 'fondo' : 'fondos' }}</small></button>
        </div>
        <div class="tq-fz-filtros">
            @foreach (['todos' => 'Todos'] + $estados as $clave => $nombre)
                <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->filtro === $clave ? 'true' : 'false' }}" wire:click="filtrar('{{ $clave }}')">{{ $nombre === 'Abierto' ? 'Abiertos' : ($nombre === 'Rendido' ? 'Rendidos' : $nombre) }} {{ $cuentas[$clave] }}</button>
            @endforeach
            <span style="flex: 1"></span>
            @include('nucleo::filament.arranque.botones')
        </div>
        <div class="tq-fz-rejilla">
            @forelse ($lista['items'] as $f)
                <article class="tq-fz-tarjeta" data-tono="{{ $f['tono'] }}" role="button" tabindex="0" wire:key="fo-{{ $f['id'] }}"
                    x-on:click="$wire.mountAction('verFondo', { fondo: {{ $f['id'] }} })" x-on:keydown.enter.prevent="$wire.mountAction('verFondo', { fondo: {{ $f['id'] }} })">
                    <div class="tq-fz-fila"><span class="tq-fz-titulo">{{ $f['responsable'] }}</span><span class="tq-fz-insignia">{{ $estados[$f['estado']] }}</span></div>
                    <div class="tq-fz-sub">{{ $f['codigo'] }} · {{ $f['proyecto'] }}{{ $f['tipo'] === 'caja_chica' ? ' · caja chica' : '' }}</div>
                    <div class="tq-fz-barrita"><span style="width: {{ $f['pct'] }}%"></span></div>
                    <div class="tq-fz-fila tq-fz-sub"><span class="n">Gastado {{ $s($f['gastado']) }} de {{ $s($f['monto']) }}</span><span class="n {{ (float) $f['saldo'] < 0 ? 'tq-fz-coral' : '' }}">Saldo {{ $s($f['saldo']) }}</span></div>
                    <div class="tq-fz-fila tq-fz-sub">
                        <span class="{{ $f['tarde'] ? 'tq-fz-coral' : '' }}">{{ $f['estado'] === 'rendido' ? 'Rendido en '.$f['dias'].' días' : 'Abierto hace '.$f['dias'].($f['dias'] === 1 ? ' día' : ' días') }}</span>
                        @if ($f['por_aprobar'] > 0)<span class="tq-fz-ambar">{{ $f['por_aprobar'] }} {{ $f['por_aprobar'] === 1 ? 'gasto por aprobar' : 'gastos por aprobar' }}</span>@endif
                    </div>
                </article>
            @empty
                <div class="tq-fz-vacio">No hay fondos{{ $this->filtro === 'todos' ? '' : ' con ese estado' }}.</div>
            @endforelse
        </div>
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => $lista['pie']])
    </div>
</x-filament-panels::page>
