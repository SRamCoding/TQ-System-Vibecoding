{{--
    Observación 15.2 (MV-133): arriba de la tabla de «Mi agenda», el buscador visible (busca mientras se escribe, sin
    que importen tildes ni mayúsculas) y los chips: las vistas con su cantidad (Pendientes, Vencidas, Hoy, Lo hecho,
    Todo) y los tipos (Llamada, Correo, Visita, Reunión). Solo la tabla se actualiza. Esc borra la búsqueda.
    Recibe `$cuentas` = {vistas: {clave: n}, tipos: {clave: n}}.
--}}
@php
    use App\Modules\Crm\Actividades\Models\Actividad;
    use App\Modules\Crm\Actividades\Services\ActividadesService;
@endphp
<div class="tq-agb">
    <style>
        .tq-agb { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; }
        .tq-agb-campo { position: relative; display: block; flex: 1 1 280px; max-width: 420px; margin: 0; }
        .tq-agb-campo svg { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; color: var(--gray-400); pointer-events: none; }
        .tq-agb-campo input { width: 100%; height: 40px; border-radius: 10px; border: 1px solid var(--gray-300); background: white; padding: 0 34px 0 36px; font-size: 14px; color: var(--gray-950); }
        .tq-agb-campo input:focus { outline: 2px solid var(--primary-500); outline-offset: -1px; border-color: transparent; }
        .dark .tq-agb-campo input { background: var(--gray-900); border-color: var(--gray-700); color: white; }
        .tq-agb-campo button { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); border: 0; background: none; color: var(--gray-400); cursor: pointer; font-size: 15px; line-height: 1; padding: 4px; }
        .tq-agb-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .tq-agb-sep { width: 1px; height: 22px; background: var(--gray-200); margin: 0 4px; }
        .dark .tq-agb-sep { background: var(--gray-700); }
        .tq-agb-chip { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 999px; border: 1px solid var(--gray-300); background: white; color: var(--gray-700); font-size: 13px; font-weight: 500; cursor: pointer; white-space: nowrap; }
        .dark .tq-agb-chip { background: var(--gray-900); border-color: var(--gray-700); color: var(--gray-200); }
        .tq-agb-chip:hover { border-color: var(--primary-400); }
        .tq-agb-chip svg { width: 15px; height: 15px; }
        .tq-agb-chip em { font-style: normal; font-variant-numeric: tabular-nums; color: var(--gray-500); }
        .tq-agb-chip[aria-pressed="true"] { background: var(--primary-600); border-color: var(--primary-600); color: white; }
        .tq-agb-chip[aria-pressed="true"] em { color: rgb(255 255 255 / .8); }
        .tq-agb-chip[data-tono="vencidas"]:not([aria-pressed="true"]) em { color: var(--danger-600); font-weight: 600; }
        .tq-agb-cargando { font-size: 12px; color: var(--gray-500); }
        mark.tq-agb-marca { background: color-mix(in oklab, var(--warning-300) 55%, transparent); color: inherit; border-radius: 3px; padding: 0 1px; }
    </style>
    <div class="tq-arranque">
    <div class="tq-agb-campo" x-data>
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
        <input type="text" aria-label="Buscar en tu agenda" wire:model.live.debounce.250ms="buscar" data-esc-borra placeholder="Buscar por asunto, lo que pasó, oportunidad o empresa…" autocomplete="off"
            x-on:keydown.escape="if ($el.value !== '') { $event.preventDefault(); $el.value = ''; $wire.set('buscar', '') }">
        @if ($this->buscar !== '')
            <button type="button" wire:click="$set('buscar', '')" aria-label="Borrar la búsqueda">✕</button>
        @endif
    </div>
        @include('nucleo::filament.arranque.botones')
    </div>
    <div class="tq-agb-chips" role="group" aria-label="Qué ver">
        @foreach (ActividadesService::VISTAS as $clave => $nombre)
            <button type="button" class="tq-agb-chip" data-tono="{{ $clave }}" wire:click="elegirVista('{{ $clave }}')" aria-pressed="{{ $this->vista === $clave ? 'true' : 'false' }}">
                {{ $nombre }} <em>· {{ $cuentas['vistas'][$clave] ?? 0 }}</em>
            </button>
        @endforeach
        <span class="tq-agb-sep" aria-hidden="true"></span>
        @foreach (Actividad::TIPOS as $clave => $nombre)
            <button type="button" class="tq-agb-chip" wire:click="elegirTipo('{{ $clave }}')" aria-pressed="{{ $this->tipo === $clave ? 'true' : 'false' }}">
                <x-filament::icon :icon="Actividad::ICONOS[$clave]" /> {{ $nombre }} <em>· {{ $cuentas['tipos'][$clave] ?? 0 }}</em>
            </button>
        @endforeach
        <span class="tq-agb-cargando" wire:loading.delay wire:target="buscar, elegirVista, elegirTipo">Buscando…</span>
    </div>
</div>
