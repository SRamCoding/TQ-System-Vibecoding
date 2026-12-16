{{--
    Observación 24.7 (MV-213, lienzo `abastecer-herramientas-ordenes/RequerimientosSugeridos.dc.html`): lo que falta pedir
    del proyecto elegido según su plan de compras, esta semana y la próxima. El sistema sugiere; una persona arma y envía.
--}}
@if ($g !== null)
    <style>
        .tq-sg { overflow: hidden; border-color: color-mix(in oklab, var(--ab-acento) 35%, var(--ab-borde)); scroll-margin-top: 6rem; }
        .tq-sg-cabeza { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; padding: 0.9rem 1rem; background: var(--ab-tinte-acento); }
        .tq-sg-icono { display: grid; place-items: center; width: 2.1rem; height: 2.1rem; flex: none; border-radius: 0.6rem; background: var(--ab-acento); color: #fff; }
        .dark .tq-sg-icono { color: var(--gray-950); }
        .tq-sg-fila { display: flex; align-items: center; gap: 0.75rem; padding: 0.7rem 1rem; border-top: 1px solid var(--ab-borde); }
        .tq-sg-fila[data-tono="tarde"] { background: color-mix(in oklab, var(--ab-ambar) 9%, transparent); }
        .tq-sg-fila[data-tono="almacen"] { background: color-mix(in oklab, var(--gray-500) 7%, transparent); }
        .tq-sg-motivo { max-width: 23rem; font-size: 0.78rem; font-weight: 500; text-align: right; color: var(--ab-acento); }
        .tq-sg-fila[data-tono="tarde"] .tq-sg-motivo { color: var(--ab-ambar); font-weight: 600; }
        .tq-sg-fila[data-tono="almacen"] .tq-sg-motivo { color: var(--ab-suave); }
        .tq-sg-pie { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; padding: 0.75rem 1rem; border-top: 1px solid var(--ab-borde); }
        @media (max-width: 640px) { .tq-sg-fila { flex-wrap: wrap; } .tq-sg-motivo { flex-basis: 100%; text-align: left; padding-inline-start: 1.75rem; } }
    </style>
    <section class="tq-ab-caja tq-sg" id="sugeridos" data-sugeridos aria-label="El sistema sugiere pedir">
        <div class="tq-sg-cabeza">
            <span class="tq-sg-icono"><x-filament::icon icon="heroicon-o-sparkles" class="h-5 w-5" /></span>
            <div style="flex: 1; min-width: 14rem">
                <div style="font-weight: 600">El sistema sugiere pedir · esta semana y la próxima</div>
                <div class="tq-ab-suave" style="font-size: 0.78rem">Sale del presupuesto vigente, del inicio de cada partida y de lo que tarda cada proveedor. Tú eliges qué entra.</div>
            </div>
            <x-filament::link size="sm" href="{{ \App\Modules\Erp\Compras\Filament\Pages\PlanCompras::getUrl(['proyecto' => $this->proyecto]) }}">Ver el plan de compras completo ›</x-filament::link>
        </div>
        @foreach ($g['filas'] as $f)
            <div class="tq-sg-fila" data-tono="{{ $f['tono'] }}" wire:key="sg-{{ $f['clave'] }}">
                @if ($f['deAlmacen'] || ! $g['puede'])
                    <span style="width: 1rem; flex: none"></span>
                @else
                    <x-filament::input.checkbox wire:click="alternar('{{ $f['clave'] }}')" :checked="! in_array($f['clave'], $this->fuera, true)" aria-label="Incluir {{ $f['descripcion'] }} en el requerimiento" style="flex: none" />
                @endif
                <div style="flex: 1; min-width: 0">
                    <div style="font-weight: 500">{{ $f['descripcion'] }} <span class="tq-ab-suave" style="font-weight: 400; white-space: nowrap">· {{ $num($f['cantidad']) }} {{ $f['und'] }}</span></div>
                    <div class="tq-ab-suave" style="font-size: 0.78rem">{{ $f['partida'] }} {{ $f['partida_nombre'] }} · {{ $f['nota'] }}</div>
                </div>
                <div class="tq-sg-motivo">{{ $f['motivo'] }}</div>
                @if ($f['deAlmacen'] && $g['puede'])
                    <x-filament::button size="xs" color="gray" wire:click="mountAction('nuevo', { despachar: '{{ $f['clave'] }}' })">Despachar</x-filament::button>
                @endif
            </div>
        @endforeach
        <div class="tq-sg-pie">
            <span class="tq-ab-suave" style="flex: 1; font-size: 0.85rem">
                @if ($g['comprar'] > 0){{ $g['elegidos'] }} de {{ $g['comprar'] }} por comprar {{ $g['elegidos'] === 1 ? 'elegido' : 'elegidos' }}@else Nada por comprar: está en el Almacén Central @endif
            </span>
            <x-filament::button size="sm" color="gray" wire:click="ahoraNo">Ahora no</x-filament::button>
            @if ($g['puede'] && $g['comprar'] > 0)
                <x-filament::button size="sm" :disabled="$g['elegidos'] === 0" wire:click="mountAction('nuevo', { sugeridos: true })">Crear requerimiento con {{ $g['elegidos'] === 1 ? 'este' : 'estos' }} ({{ $g['elegidos'] }})</x-filament::button>
            @endif
        </div>
    </section>
@endif
