{{--
    Observación 21.9 (MV-186): el catálogo de rubros en el panel lateral, por grupo: ícono, nombre, descripción y cuántas
    líneas y gastos lo usan. Subir o bajar, editar (nombre, descripción, ícono), desactivar o activar; borrar solo si no
    tiene líneas ni gastos. «Nuevo rubro» arriba.
--}}
@php($grupos = collect($rubros)->groupBy(fn ($r) => $r['grupo'] ?? 'Creados por la empresa'))
<div class="tq-g" style="gap: 14px">
    @include('nucleo::filament.gerencia.estilos')
    <style>
        .tq-rb-fila { display: grid; grid-template-columns: 36px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 9px 0; border-top: 1px solid var(--g-borde); }
        .tq-rb-fila[data-inactivo] { opacity: .55; }
        .tq-rb-ico { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; color: var(--g-acento); background: color-mix(in oklab, var(--g-acento) 12%, transparent); }
        .tq-rb-fila b { display: block; font-weight: 600; font-size: 13.5px; }
        .tq-rb-fila small { display: block; color: var(--g-suave); font-size: 12px; }
        .tq-rb-acc { display: flex; gap: 2px; align-items: center; }
        .tq-rb-acc button { font: inherit; font-size: 12px; color: var(--g-suave); background: none; border: 0; padding: 4px 6px; border-radius: 6px; cursor: pointer; }
        .tq-rb-acc button:hover { background: var(--g-gris); color: var(--g-texto); }
    </style>
    <div style="display: flex; justify-content: space-between; align-items: center">
        <span class="tq-g-et">{{ count($rubros) }} rubros · {{ count(array_filter($rubros, fn ($r) => $r['activo'])) }} activos</span>
        {{ $action->getModalAction('rubro')([])->label('Nuevo rubro')->icon('heroicon-m-plus')->button()->size('sm') }}
    </div>
    @foreach ($grupos as $grupo => $lista)
        <section>
            <span class="tq-g-et">{{ $grupo }}</span>
            @foreach ($lista as $r)
                <div class="tq-rb-fila" wire:key="rb-{{ $r['id'] }}" @if (! $r['activo']) data-inactivo @endif>
                    <span class="tq-rb-ico">@include('nucleo::iconos.rubro', ['icono' => $r['icono'], 'tam' => 20])</span>
                    <span style="min-width: 0"><b>{{ $r['nombre'] }}@if (! $r['activo']) <span class="tq-g-etiqueta">inactivo</span>@endif @if ($r['defecto']) <span class="tq-g-etiqueta">por defecto</span>@endif</b>
                        <small>{{ $r['descripcion'] }}{{ $r['usos'] > 0 ? ' · '.$r['usos'].($r['usos'] === 1 ? ' uso' : ' usos') : '' }}</small></span>
                    <span class="tq-rb-acc">
                        <button type="button" title="Subir" wire:click="moverRubro({{ $r['id'] }}, -1)">↑</button>
                        <button type="button" title="Bajar" wire:click="moverRubro({{ $r['id'] }}, 1)">↓</button>
                        {{ $action->getModalAction('rubro')(['id' => $r['id']])->label('Editar')->link()->color('gray')->size('xs') }}
                        @if (! $r['defecto'])
                            <button type="button" wire:click="activarRubro({{ $r['id'] }}, {{ $r['activo'] ? 'false' : 'true' }})">{{ $r['activo'] ? 'Desactivar' : 'Activar' }}</button>
                        @endif
                        @if ($r['usos'] === 0 && ! $r['defecto'])
                            <button type="button" wire:click="borrarRubro({{ $r['id'] }})" wire:confirm="¿Borrar el rubro «{{ $r['nombre'] }}»?">Borrar</button>
                        @endif
                    </span>
                </div>
            @endforeach
        </section>
    @endforeach
</div>
