{{--
    Observación 25.4 (MV-219): la fila de arranque, una sola para todo el sistema. Buscador, orden y botones en una línea,
    con el mismo alto (44 px); el buscador se angosta lo que haga falta. En las tablas de Filament, la misma fila es la
    barra de la tabla.
--}}
<style>
    html .tq-arranque { display: flex; flex: 1 1 100%; flex-wrap: wrap; gap: 10px; align-items: center; }
    .tq-catalogos .tq-arranque { margin-bottom: 1.25rem; }
    html .tq-arranque > :first-child { flex: 1 1 10rem; min-width: 0; max-width: none; width: auto; margin: 0; }
    .tq-arranque > .fi-input-wrp:not(:first-child) { flex: 0 1 auto; width: auto; max-width: 9.5rem; }
    .tq-arranque .tq-agb-campo input { min-height: 44px; }
    .tq-arranque .fi-input-wrp, .tq-arranque .fi-btn { min-height: 44px; }
    .tq-arranque-botones { display: flex; flex: none; gap: 8px; align-items: center; }
    .tq-arranque-botones .fi-btn { min-height: 44px; white-space: nowrap; }
    .tq-arranque-botones .fi-icon-btn { width: 44px; height: 44px; margin: 0; border-radius: 0.5rem; background: var(--tq-superficie-elevada, #fff); box-shadow: 0 0 0 1px var(--tq-borde, rgb(9 9 11 / .1)); }
    @media (max-width: 640px) { .tq-arranque-botones { flex: 1 1 100%; flex-wrap: wrap; } .tq-arranque-botones .fi-btn { flex: 1 1 auto; } }
    /* En la barra de una tabla de Filament: el buscador crece desde la izquierda y los botones van al final. */
    .fi-ta-header-toolbar:has(> .tq-arranque-botones) { flex-wrap: wrap; gap: 10px; }
    .fi-ta-header-toolbar:has(> .tq-arranque-botones) > div:has(.fi-ta-search-field) { flex: 1 1 16rem; margin-inline-start: 0; }
    .fi-ta-header-toolbar:has(> .tq-arranque-botones) .fi-ta-search-field { flex: 1; max-width: none; }
    .fi-ta-header-toolbar:has(> .tq-arranque-botones) .fi-ta-search-field .fi-input-wrp { min-height: 44px; width: 100%; }
    .fi-ta-header-toolbar > .tq-arranque-botones { margin-inline-start: 10px; }
</style>
