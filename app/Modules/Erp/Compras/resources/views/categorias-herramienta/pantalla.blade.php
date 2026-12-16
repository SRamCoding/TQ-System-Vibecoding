{{--
    Observación 23.5 (MV-204): las categorías de herramienta en tarjetas, como las líneas de solución (MV-195). Cada
    tarjeta: el ícono en el recuadro turquesa (o el recuadro punteado «sin ícono»), el nombre y cuántas herramientas
    tiene; las desactivadas, atenuadas. Al presionar, la ventana al centro para editarla.
--}}
@php
    $chips = ['activas' => 'Activas', 'desactivadas' => 'Desactivadas', 'todas' => 'Todas'];
    $plural = fn (int $n, string $uno, string $varios): string => $n.' '.($n === 1 ? $uno : $varios);
@endphp
<div class="tq-ch">
    @include('nucleo::filament.catalogos.miga', ['aqui' => 'Categorías de herramienta'])
    {!! \App\Modules\Nucleo\Services\LineasSolucionService::estilos() !!}
    <style>
        .tq-ch { display: flex; flex-direction: column; gap: 16px; }
        .tq-ch-barra { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .tq-ch-barra .tq-ch-espacio { flex: 1; }
        .tq-ch-chip { all: unset; cursor: pointer; font-size: 12px; padding: 7px 13px; border-radius: 999px; background: var(--gray-100); color: var(--gray-700); }
        .dark .tq-ch-chip { background: rgb(255 255 255 / .06); color: var(--gray-300); }
        .tq-ch-chip[aria-pressed="true"] { background: color-mix(in srgb, var(--primary-600) 16%, transparent); color: var(--primary-700); font-weight: 600; }
        .dark .tq-ch-chip[aria-pressed="true"] { background: color-mix(in srgb, var(--primary-400) 22%, transparent); color: var(--primary-300); }
        .tq-ch-chip:focus-visible, .tq-ch-tarjeta:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-ch-rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
        .tq-ch-tarjeta { all: unset; box-sizing: border-box; cursor: pointer; display: flex; gap: 12px; align-items: center; padding: 14px; border-radius: 14px;
            background: var(--tq-superficie-elevada, #fff); border: 1px solid var(--tq-borde, rgb(0 0 0 / .08)); transition: transform .15s, box-shadow .15s; }
        .dark .tq-ch-tarjeta { background: var(--tq-superficie-elevada, var(--gray-900)); border-color: rgb(255 255 255 / .1); }
        .tq-ch-tarjeta:hover { transform: translateY(-1px); box-shadow: 0 8px 22px -12px rgb(0 0 0 / .35); }
        .tq-ch-tarjeta[data-solo-ver] { cursor: default; }
        .tq-ch-tarjeta[data-inactiva] .tq-linea-recuadro, .tq-ch-tarjeta[data-inactiva] .tq-ch-sin { opacity: .45; }
        .tq-ch-sin { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 52px; height: 52px; border-radius: 14px; border: 1.5px dashed var(--gray-300); color: var(--gray-400); font-size: 10px; }
        .dark .tq-ch-sin { border-color: var(--gray-600); }
        .tq-ch-nombre { display: block; font-size: 13px; font-weight: 600; line-height: 1.25; color: var(--gray-950); }
        .dark .tq-ch-nombre { color: var(--gray-50); }
        .tq-ch-tarjeta[data-inactiva] .tq-ch-nombre { color: var(--gray-500); }
        .tq-ch-nota { display: block; font-size: 11px; margin-top: 3px; color: var(--gray-500); }
        .tq-ch-vacio { font-size: 13px; color: var(--gray-500); }
    </style>

    <div class="tq-ch-barra" role="toolbar" aria-label="Qué categorías ver">
        @foreach ($chips as $clave => $etiqueta)
            <button type="button" class="tq-ch-chip" aria-pressed="{{ $filtro === $clave ? 'true' : 'false' }}" wire:click="filtrar('{{ $clave }}')">{{ $etiqueta }} · {{ $cuentas[$clave] }}</button>
        @endforeach
        <span class="tq-ch-espacio"></span>
        @if ($puedeEditar)
            <x-filament::button icon="heroicon-o-plus" wire:click="mountAction('crear')">Nueva categoría</x-filament::button>
        @endif
    </div>

    <div class="tq-ch-rejilla">
        @forelse ($categorias as $c)
            @php
                $nota = $c->activa ? ($c->herramientas === 0 ? 'Sin herramientas todavía' : $plural($c->herramientas, 'herramienta', 'herramientas')) : 'Desactivada';
                if ($c->svg === null) { $nota .= ' · sin ícono'; }
            @endphp
            <button type="button" class="tq-ch-tarjeta" wire:key="categoria-{{ $c->id }}"
                @if (! $c->activa) data-inactiva @endif
                @if ($puedeEditar) wire:click="mountAction('editar', { id: {{ $c->id }} })" @else data-solo-ver @endif
                aria-label="{{ $c->nombre }}{{ $c->activa ? '' : ' (desactivada)' }}">
                @if ($c->svg !== null)
                    <span class="tq-linea-recuadro" style="width: 52px; height: 52px; border-radius: 14px">{!! \App\Modules\Erp\Compras\Services\CategoriasHerramientaService::icono($c->svg, 28) !!}</span>
                @else
                    <span class="tq-ch-sin" aria-hidden="true">sin ícono</span>
                @endif
                <span style="min-width: 0">
                    <span class="tq-ch-nombre">{{ $c->nombre }}</span>
                    <span class="tq-ch-nota">{{ $nota }}</span>
                </span>
            </button>
        @empty
            <p class="tq-ch-vacio">No hay categorías {{ $filtro === 'desactivadas' ? 'desactivadas' : 'activas' }}.</p>
        @endforelse
    </div>
</div>
