{{--
    Observación 23.4 (MV-203): la ficha de una herramienta, en la ventana al centro: su foto (o el ícono de su categoría)
    con «Subir foto», «Cambiar foto» y «Quitar»; sus datos, el aviso de calibración, dónde está y, si está en obra, quién
    la tiene y desde cuándo; «Enviar a obra» o «Volvió» según su estado; y lo que le pasó, lo último primero.
--}}
@if ($h === null)
    <p class="tq-hr-suave">Esta herramienta ya no existe.</p>
@else
<div class="tq-hr" style="gap: 14px">
    {!! \App\Modules\Nucleo\Services\LineasSolucionService::estilos() !!}
    @include('compras::herramientas.estilos')
    <div class="tq-hr-ficha">
        <div style="display: flex; flex-direction: column; gap: 8px">
            <div class="tq-hr-ficha-foto">
                @if ($h['foto'] !== null)
                    <img src="{{ $h['foto'] }}" alt="Foto de {{ $h['nombre'] }}">
                @elseif ($h['svg'] !== null)
                    <span class="tq-linea-recuadro" style="width: 72px; height: 72px; border-radius: 18px">{!! \App\Modules\Erp\Compras\Services\CategoriasHerramientaService::icono($h['svg'], 40) !!}</span>
                @else
                    <span class="tq-hr-suave" style="font-size: 13px">Sin foto</span>
                @endif
            </div>
            @if ($puedeMover)
                <div style="display: flex; gap: 8px; flex-wrap: wrap">
                    <x-filament::button size="sm" color="gray" icon="heroicon-o-camera" wire:click="mountAction('foto', { id: {{ $h['id'] }} })">{{ $h['foto'] === null ? 'Subir foto' : 'Cambiar foto' }}</x-filament::button>
                    @if ($h['foto'] !== null)
                        <x-filament::button size="sm" color="danger" outlined wire:click="mountAction('quitarFoto', { id: {{ $h['id'] }} })">Quitar</x-filament::button>
                    @endif
                </div>
            @endif
        </div>
        <div style="display: flex; flex-direction: column; gap: 12px; min-width: 0">
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap">
                <span class="tq-hr-pastilla" data-estado="{{ $h['estado'] }}">{{ $h['estadoNombre'] }}</span>
                <span class="tq-hr-suave" style="font-size: 12px">{{ $h['codigo'] }}</span>
            </div>
            <dl class="tq-hr-datos">
                <dt>Categoría</dt><dd>{{ $h['categoria'] }}</dd>
                <dt>Marca y modelo</dt><dd>{{ $h['marca'] ?? '—' }}</dd>
                <dt>Serie o placa</dt><dd>{{ $h['serie'] ?? '—' }}</dd>
                <dt>Dónde está</dt><dd>{{ $h['lugar'] }}</dd>
                @if ($h['proyecto'] !== null)
                    <dt>Proyecto</dt><dd>{{ $h['proyecto'] }}</dd>
                    <dt>La tiene</dt><dd>{{ $h['quienCompleto'] ?? '—' }}</dd>
                    <dt>Salió el</dt><dd>{{ $h['salio'] }} · {{ $h['diasFuera'] }} {{ $h['diasFuera'] === 1 ? 'día' : 'días' }} fuera</dd>
                    <dt>Debe volver el</dt><dd @if ($h['atrasada']) style="color: var(--tq-hr-ambar); font-weight: 600" @endif>{{ $h['debeVolver'] }}@if ($h['atrasada']) · atrasada {{ $h['diasAtraso'] }} {{ $h['diasAtraso'] === 1 ? 'día' : 'días' }}@endif</dd>
                @endif
                <dt>Calibración</dt><dd>{{ $h['calibracionVence'] !== null ? 'vence el '.$h['calibracionVence'] : 'no lleva' }}</dd>
            </dl>
            @if ($h['calibracion'] !== null)
                <div class="tq-hr-aviso" data-tono="{{ $h['calibracion']['tono'] }}" style="margin-top: 0">{{ $h['calibracion']['texto'] }}</div>
            @endif
            @if ($puedeMover)
                <div style="display: flex; gap: 8px; flex-wrap: wrap">
                    @if ($h['estado'] === 'en_almacen')
                        <x-filament::button size="sm" color="info" icon="heroicon-o-truck" wire:click="mountAction('enviar', { id: {{ $h['id'] }} })">Enviar a obra</x-filament::button>
                    @elseif (in_array($h['estado'], ['en_obra', 'en_mantenimiento'], true))
                        <x-filament::button size="sm" color="success" icon="heroicon-o-arrow-uturn-left" wire:click="mountAction('devolver', { id: {{ $h['id'] }} })">Volvió</x-filament::button>
                    @endif
                </div>
            @endif
        </div>
    </div>
    <div>
        <h3 style="font-size: 13px; font-weight: 600; margin-bottom: 6px">Lo que le pasó</h3>
        @if ($movimientos === [])
            <p class="tq-hr-suave" style="font-size: 13px">Todavía no ha salido del almacén.</p>
        @else
            <ul class="tq-hr-historia">
                @foreach ($movimientos as $m)
                    <li><span class="tq-hr-suave">{{ $m['fecha'] }}</span><span><b style="font-weight: 600">{{ $m['tipo'] }}</b>@if ($m['detalle'] !== '') · {{ $m['detalle'] }}@endif @if ($m['nota'])<span class="tq-hr-suave"> — {{ $m['nota'] }}</span>@endif</span></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endif
