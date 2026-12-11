{{--
    Observación 18.2 (MV-156): Colaboradores en tarjetas de dos columnas. Arriba una sola franja de filtros (buscador por
    nombre o DNI; Categoría, Vínculo y Proyecto) y debajo los chips sin cantidad (Activos, Habilitación incompleta, Por
    vencer, Se fueron). Cada tarjeta: foto redonda grande, nombre, «categoría · vínculo», el chip de habilitación (verde,
    ámbar, coral) y dónde está hoy; en «Se fueron», cuándo salió y por qué. Clic: el panel de la persona.
--}}
@php
    // MV-191: ocho tarjetas por página (cuatro filas de dos), con el pie común.
    ['items' => $tarjetas, 'pie' => $pie] = $this->paginarTarjetas($this->tarjetas(), 8, 'personas');
    $op = $this->opciones();
@endphp
<div class="tq-co">
    <style>
        .tq-co { --co-elev: var(--tq-superficie-elevada, #fff); --co-borde: var(--tq-borde, var(--gray-200)); --co-suave: var(--tq-texto-suave, var(--gray-500));
            --co-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --co-ambar: var(--tq-ambar);
            --co-verde: color-mix(in oklch, #2F7D4F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F7D4F)); display: flex; flex-direction: column; gap: 1rem; font-size: 0.875rem; }
        .dark .tq-co { --co-elev: var(--tq-superficie-elevada, #3A3731); --co-borde: var(--tq-borde, #45413A); --co-suave: var(--tq-texto-suave, #A8ADB4);
            --co-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --co-ambar: var(--tq-ambar);
            --co-verde: color-mix(in oklch, #8FD3A5 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #8FD3A5)); }
        .tq-co-filtros { display: grid; grid-template-columns: minmax(0, 2fr) repeat(3, minmax(0, 1fr)); gap: 0.6rem; }
        @media (max-width: 900px) { .tq-co-filtros { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } }
        .tq-co-chips { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .tq-co-chip { font-size: 0.8rem; padding: 0.2rem 0.8rem; border-radius: 9999px; border: 1px solid var(--co-borde); background: transparent; color: var(--co-suave); cursor: pointer; white-space: nowrap; }
        .tq-co-chip[data-activo] { color: var(--primary-600); border-color: color-mix(in oklab, var(--primary-600) 55%, transparent); background: color-mix(in oklab, var(--primary-600) 8%, transparent); font-weight: 600; }
        .dark .tq-co-chip[data-activo] { color: var(--primary-400); border-color: color-mix(in oklab, var(--primary-400) 55%, transparent); }
        .tq-co-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
        @media (max-width: 900px) { .tq-co-rejilla { grid-template-columns: minmax(0, 1fr); } }
        .tq-co-tarjeta { display: flex; gap: 1rem; align-items: center; padding: 0.9rem 1rem; background: var(--co-elev); border: 1px solid var(--co-borde); border-radius: 0.75rem;
            cursor: pointer; text-align: left; color: inherit; transition: box-shadow .15s ease, border-color .15s ease; }
        .tq-co-tarjeta:hover { box-shadow: 0 6px 18px rgb(0 0 0 / .08); border-color: color-mix(in oklab, var(--primary-600) 35%, var(--co-borde)); }
        .tq-co-tarjeta:focus-visible, .tq-co-chip:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-co-datos { display: flex; flex-direction: column; gap: 0.3rem; min-width: 0; }
        .tq-co-nombre { font-weight: 600; font-size: 0.95rem; }
        .tq-co-sub { font-size: 0.8rem; color: var(--co-suave); }
        .tq-co-hab { --c: var(--co-verde); align-self: flex-start; font-size: 0.75rem; padding: 0.1rem 0.6rem; border-radius: 9999px; color: var(--c);
            border: 1px solid color-mix(in oklab, var(--c) 50%, transparent); background: color-mix(in oklab, var(--c) 9%, transparent); white-space: nowrap; }
        .tq-co-hab[data-tono="ambar"] { --c: var(--co-ambar); }
        .tq-co-hab[data-tono="coral"] { --c: var(--co-coral); }
        .tq-co-vacio { padding: 2rem; text-align: center; color: var(--co-suave); }
        @media (prefers-reduced-motion: reduce) { .tq-co-tarjeta { transition: none; } }
    </style>

    <div class="tq-co-filtros">
        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
            <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por nombre o DNI" aria-label="Buscar por nombre o DNI" />
        </x-filament::input.wrapper>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="categoria" aria-label="Categoría">
                <option value="">Categoría: todas</option>
                @foreach ($op['categorias'] as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="vinculo" aria-label="Vínculo">
                <option value="">Vínculo: todos</option>
                <option value="planilla">Planilla</option>
                <option value="eventual">Eventual</option>
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="proyecto" aria-label="Proyecto">
                <option value="">Proyecto: todos</option>
                <option value="sin">Sin asignar</option>
                @foreach ($op['proyectos'] as $id => $codigo)<option value="{{ $id }}">{{ $codigo }}</option>@endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    <div class="tq-co-chips" role="group" aria-label="Ver">
        @foreach (\App\Modules\Erp\Personal\Services\PersonasService::CHIPS_COLABORADORES as $clave => $nombre)
            <button type="button" class="tq-co-chip" @if ($this->chip === $clave) data-activo aria-pressed="true" @else aria-pressed="false" @endif wire:click="elegirChip('{{ $clave }}')">{{ $nombre }}</button>
        @endforeach
    </div>

    @if ($tarjetas === [])
        <div class="tq-co-vacio">Nadie con esos filtros.</div>
    @else
        <div class="tq-co-rejilla">
            @foreach ($tarjetas as $t)
                <button type="button" class="tq-co-tarjeta" wire:key="co-{{ $t['id'] }}" wire:click="mountAction('ficha', { id: {{ $t['id'] }} })">
                    @include('personal::avatar', ['a' => $t['avatar'], 'tam' => 64])
                    <span class="tq-co-datos">
                        <span class="tq-co-nombre">{{ $t['nombres'] }}</span>
                        <span class="tq-co-sub">{{ $t['categoria'] }} · {{ $t['vinculo'] }}</span>
                        <span class="tq-co-hab" data-tono="{{ $t['chip']['tono'] }}" title="{{ $t['chip']['titulo'] }}">{{ $t['chip']['texto'] }}</span>
                        <span class="tq-co-sub">{{ $t['linea'] }}</span>
                    </span>
                </button>
            @endforeach
        </div>
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => $pie])
    @endif
</div>
