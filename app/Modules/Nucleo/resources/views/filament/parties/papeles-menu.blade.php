{{-- MV-122: las dos opciones, una debajo de la otra, a la izquierda de la tabla (en pantallas angostas, arriba y lado a lado). --}}
<nav class="tq-papeles-menu" aria-label="Personas y empresas">
    <style>
        .tq-papeles-menu { display: flex; flex-direction: row; gap: 0.35rem; width: 100%; }
        @media (min-width: 768px) { .tq-papeles-menu { flex-direction: column; width: 13.5rem; position: sticky; top: var(--tq-techo, 5rem); } }
        .tq-papel { display: flex; align-items: center; gap: 0.6rem; flex: 1 1 0; min-width: 0; padding: 0.6rem 0.75rem; border-radius: 0.6rem;
            font-size: 0.875rem; color: var(--gray-700); border: 1px solid transparent; background: transparent; cursor: pointer; text-align: left; }
        .dark .tq-papel { color: var(--gray-300); }
        .tq-papel:hover { background: color-mix(in oklab, var(--tq-franja-apoyo, #8A3FA8) 6%, transparent); }
        .tq-papel[aria-current="page"] { background: color-mix(in oklab, var(--tq-franja-apoyo, #8A3FA8) 12%, transparent); color: var(--tq-franja-apoyo, #8A3FA8); font-weight: 600; }
        .dark .tq-papel[aria-current="page"] { background: color-mix(in oklab, var(--tq-franja-apoyo, #C9A3E0) 20%, transparent); color: color-mix(in oklab, var(--tq-franja-apoyo, #8A3FA8) 55%, white); }
        .tq-papel-icono { width: 1.25rem; height: 1.25rem; flex: none; }
        .tq-papel-nombre { flex: 1; min-width: 0; line-height: 1.2; }
        .tq-papel-cuenta { font-variant-numeric: tabular-nums; font-size: 0.78rem; color: var(--gray-500); font-weight: 500; }
        .tq-papel[aria-current="page"] .tq-papel-cuenta { color: inherit; }
    </style>
    @foreach ($papeles as $clave => $papel)
        <button type="button" class="tq-papel" wire:click="elegirPapel('{{ $clave }}')" @if ($clave === $actual) aria-current="page" @endif
            x-data x-tooltip="{ content: @js($papel['descripcion']), theme: $store.theme }">
            <x-filament::icon :icon="$papel['icono']" class="tq-papel-icono" />
            <span class="tq-papel-nombre">{{ $papel['nombre'] }}</span>
            <span class="tq-papel-cuenta">{{ number_format($cuentas[$clave] ?? 0) }}</span>
        </button>
    @endforeach
</nav>
