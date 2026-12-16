{{--
    Observación 22.3 (MV-195): el catálogo de líneas de solución en tarjetas (lienzo contratos-cintas/Lineas.dc.html).
    Cada tarjeta: el ícono en el recuadro turquesa, el nombre y lo que la usa; las desactivadas, atenuadas. Al presionar,
    la ventana al centro para editarla.
--}}
@php
    $servicio = app(\App\Modules\Nucleo\Services\LineasSolucionService::class);
    $chips = ['activas' => 'Activas', 'desactivadas' => 'Desactivadas', 'todas' => 'Todas'];
    $plural = fn (int $n, string $uno, string $varios): string => $n.' '.($n === 1 ? $uno : $varios);
@endphp
<div class="tq-ls">
    @include('nucleo::filament.catalogos.miga', ['aqui' => 'Líneas de solución'])
    {!! \App\Modules\Nucleo\Services\LineasSolucionService::estilos() !!}
    <style>
        .tq-ls { display: flex; flex-direction: column; gap: 16px; }
        .tq-ls-barra { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .tq-ls-barra .tq-ls-espacio { flex: 1; }
        .tq-ls-chip { all: unset; cursor: pointer; font-size: 12px; padding: 7px 13px; border-radius: 999px; background: var(--gray-100); color: var(--gray-700); }
        .dark .tq-ls-chip { background: rgb(255 255 255 / .06); color: var(--gray-300); }
        .tq-ls-chip[aria-pressed="true"] { background: color-mix(in srgb, var(--primary-600) 16%, transparent); color: var(--primary-700); font-weight: 600; }
        .dark .tq-ls-chip[aria-pressed="true"] { background: color-mix(in srgb, var(--primary-400) 22%, transparent); color: var(--primary-300); }
        .tq-ls-chip:focus-visible, .tq-ls-tarjeta:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-ls-rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
        .tq-ls-tarjeta { all: unset; box-sizing: border-box; cursor: pointer; display: flex; gap: 12px; align-items: center; padding: 14px; border-radius: 14px;
            background: var(--tq-superficie-elevada, #fff); border: 1px solid var(--tq-borde, rgb(0 0 0 / .08)); transition: transform .15s, box-shadow .15s; }
        .tq-ls-tarjeta:hover { transform: translateY(-1px); box-shadow: 0 8px 22px -12px rgb(0 0 0 / .35); }
        .tq-ls-tarjeta[data-solo-ver] { cursor: default; }
        .tq-ls-tarjeta[data-inactiva] .tq-linea-recuadro { opacity: .45; }
        .tq-ls-nombre { display: block; font-size: 13px; font-weight: 600; line-height: 1.25; color: var(--gray-950); }
        .dark .tq-ls-nombre { color: var(--gray-50); }
        .tq-ls-tarjeta[data-inactiva] .tq-ls-nombre { color: var(--gray-500); }
        .tq-ls-nota { display: block; font-size: 11px; margin-top: 3px; color: var(--gray-500); }
        .tq-ls-nota[data-aviso] { color: var(--tq-ambar, #b45309); }
        .tq-ls-vacio { font-size: 13px; color: var(--gray-500); }
    </style>

    <div class="tq-ls-barra" role="toolbar" aria-label="Qué líneas ver">
        @foreach ($chips as $clave => $etiqueta)
            <button type="button" class="tq-ls-chip" aria-pressed="{{ $filtro === $clave ? 'true' : 'false' }}" wire:click="filtrar('{{ $clave }}')">{{ $etiqueta }} · {{ $cuentas[$clave] }}</button>
        @endforeach
        <span class="tq-ls-espacio"></span>
        @if ($puedeEditar)
            <x-filament::button icon="heroicon-o-plus" wire:click="mountAction('crear')">Nueva línea</x-filament::button>
        @endif
    </div>

    <div class="tq-ls-rejilla">
        @forelse ($lineas as $l)
            @php
                $usos = array_filter([$l->oportunidades > 0 ? $plural($l->oportunidades, 'oportunidad', 'oportunidades') : null, $l->proyectos > 0 ? $plural($l->proyectos, 'proyecto', 'proyectos') : null]);
                $nota = $l->activa ? ($usos === [] ? 'Sin uso todavía' : implode(' · ', $usos)) : 'Desactivada';
                if (! $l->tiene_icono && ! $l->es_otra) { $nota .= ' · sin ícono'; }
                if ($l->margen !== null) { $nota .= ' · margen '.$l->margen; } // MV-200
            @endphp
            <button type="button" class="tq-ls-tarjeta" wire:key="linea-{{ $l->id }}"
                @if (! $l->activa) data-inactiva @endif
                @if ($puedeEditar) wire:click="mountAction('editar', { id: {{ $l->id }} })" @else data-solo-ver @endif
                aria-label="{{ $l->nombre }}{{ $l->activa ? '' : ' (desactivada)' }}">
                {!! $servicio->recuadro($l->id, 52, 28) !!}
                <span style="min-width: 0">
                    <span class="tq-ls-nombre">{{ $l->nombre }}</span>
                    <span class="tq-ls-nota" @if (! $l->tiene_icono && ! $l->es_otra) data-aviso @endif>{{ $nota }}</span>
                </span>
            </button>
        @empty
            <p class="tq-ls-vacio">No hay líneas {{ $filtro === 'desactivadas' ? 'desactivadas' : 'activas' }}.</p>
        @endforelse
    </div>
</div>
