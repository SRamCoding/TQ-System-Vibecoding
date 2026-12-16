{{-- Observación 13.7 (MV-125): Servicios recurrentes: chips y una tarjeta por servicio (monto por periodo, próximo pago, vencimiento del contrato, «Orden del periodo»). --}}
@php($s = fn ($m) => 'S/ '.number_format((float) $m, 2))
<x-filament-panels::page>
    @include('finanzas::tesoreria.estilos')
    <div class="tq-fz">
        <div class="tq-fz-filtros">
            @foreach (['todos' => 'Todos', 'vencen' => 'Vencen en 30 días', 'este_mes' => 'Pago este mes'] as $clave => $nombre)
                <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->filtro === $clave ? 'true' : 'false' }}" wire:click="filtrar('{{ $clave }}')">{{ $nombre }} {{ $cuentas[$clave] }}</button>
            @endforeach
            <span style="flex: 1"></span>
            @include('nucleo::filament.arranque.botones')
        </div>
        <div class="tq-fz-rejilla">
            @forelse ($lista['items'] as $sv)
                <article class="tq-fz-tarjeta" data-tono="{{ $sv['tono'] }}" wire:key="sv-{{ $sv['id'] }}">
                    <div class="tq-fz-fila">
                        <span class="tq-fz-titulo">{{ $sv['descripcion'] }}</span>
                        @if ($sv['dias'] < 0)<span class="tq-fz-insignia">Venció</span>@elseif ($sv['dias'] < \App\Modules\Erp\Finanzas\Services\TesoreriaService::DIAS_SERVICIO)<span class="tq-fz-insignia">Vence en {{ $sv['dias'] }} {{ $sv['dias'] === 1 ? 'día' : 'días' }}</span>@endif
                    </div>
                    <div class="tq-fz-sub">{{ $tipos[$sv['tipo']] ?? $sv['tipo'] }} · {{ $sv['proveedor'] }} · {{ $sv['proyecto'] ?? 'Empresa' }}</div>
                    <div class="tq-fz-fila">
                        <span class="tq-fz-monto">{{ $s($sv['monto']) }} <span class="tq-fz-sub">/ {{ ['mensual' => 'mes', 'anual' => 'año', 'unico' => 'una vez'][$sv['periodicidad']] }}</span></span>
                        <span class="tq-fz-sub {{ $sv['este_mes'] ? 'tq-fz-azul' : '' }}">{{ $sv['proximo'] ? 'Próximo pago '.$sv['proximo'] : 'Sin pagos pendientes' }}</span>
                    </div>
                    <div class="tq-fz-fila">
                        <span class="tq-fz-sub {{ $sv['dias'] < 0 ? 'tq-fz-coral' : ($sv['dias'] < \App\Modules\Erp\Finanzas\Services\TesoreriaService::DIAS_SERVICIO ? 'tq-fz-ambar' : '') }}">Contrato hasta el {{ $sv['hasta'] }}{{ $sv['ultima_orden'] ? ' · última orden '.$sv['ultima_orden'] : '' }}</span>
                        @if ($puede && $sv['proximo'])<button type="button" class="tq-fz-boton" wire:click="mountAction('orden', { servicio: {{ $sv['id'] }} })">Orden del periodo</button>@endif
                    </div>
                </article>
            @empty
                <div class="tq-fz-vacio">No hay servicios{{ $this->filtro === 'todos' ? '' : ' con ese filtro' }}.</div>
            @endforelse
        </div>
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => $lista['pie']])
    </div>
</x-filament-panels::page>
