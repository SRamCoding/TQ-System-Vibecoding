{{-- Observación 22.1 (MV-193): los estilos de la portada del catálogo y de la ventana de una familia (claro y oscuro). --}}
@once
<style>
    .tq-cat { --cat-coral: #C2532F; --cat-verde: var(--success-600); --cat-chip: color-mix(in oklab, var(--gray-400) 14%, transparent); }
    .dark .tq-cat, .dark .tq-cat-ventana { --cat-coral: #F2A58C; --cat-verde: var(--success-400); }
    .tq-cat-ventana { --cat-coral: #C2532F; --cat-verde: var(--success-600); --cat-chip: color-mix(in oklab, var(--gray-400) 16%, transparent); --tb-suave: var(--tq-texto-suave, var(--gray-500)); --tb-linea: var(--tq-borde, #E8E3D9); }
    .dark .tq-cat-ventana { --tb-linea: var(--tq-borde, #45413A); }
    .tq-cat-coral { color: var(--cat-coral); }
    .tq-cat-ambar { color: var(--tq-ambar); }
    .tq-cat-verde { color: var(--cat-verde); }
    .tq-cat-suave { color: var(--tb-suave); }
    .tq-cat .tq-tb-fila { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    @media (max-width: 1100px) { .tq-cat .tq-tb-fila { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tq-cat-cifra[data-tono="coral"] > .n { color: var(--cat-coral); }
    .tq-cat-cifra[data-tono="ambar"] > .n { color: var(--tq-ambar); }
    /* Chips, buscador y botonera en una franja. */
    .tq-cat-franja { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .tq-cat-chips { display: flex; flex-wrap: wrap; gap: 8px; flex: 1 1 22rem; }
    .tq-cat-chip { border: 0; font: inherit; font-size: 12.5px; padding: 6px 13px; border-radius: 999px; background: var(--cat-chip); color: inherit; cursor: pointer; font-variant-numeric: tabular-nums; }
    .tq-cat-chip:hover { background: color-mix(in oklab, var(--primary-600) 12%, transparent); }
    .tq-cat-chip[aria-pressed="true"] { background: color-mix(in oklab, var(--primary-600) 16%, transparent); color: var(--primary-700); font-weight: 600; }
    .dark .tq-cat-chip[aria-pressed="true"] { background: color-mix(in oklab, var(--primary-400) 22%, transparent); color: var(--primary-300); }
    .tq-cat-buscar { width: 19rem; flex: 0 1 19rem; }
    /* Las tarjetas: dos columnas, todas de la misma altura. */
    .tq-cat-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); grid-auto-rows: 1fr; gap: 14px; }
    @media (max-width: 900px) { .tq-cat-rejilla { grid-template-columns: minmax(0, 1fr); } }
    .tq-cat-tarjeta { display: flex; flex-direction: column; gap: 14px; text-align: left; font: inherit; color: inherit; cursor: pointer; width: 100%; transition: box-shadow .15s ease; }
    .tq-cat-tarjeta:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--tb-acento) 45%, transparent), var(--tb-sombra); }
    .tq-cat-tarjeta:focus-visible { outline: 2px solid var(--tb-acento); outline-offset: 2px; }
    .tq-cat-tarjeta[data-activa="0"] { opacity: .72; }
    .tq-cat-cabeza { width: 100%; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
    .tq-cat-nombre { font-size: 19px; font-weight: 600; line-height: 1.25; }
    .tq-cat-n { font-size: 26px; font-weight: 600; line-height: 1; font-variant-numeric: tabular-nums; text-align: right; }
    .tq-cat-mini { font-size: 12px; color: var(--tb-suave); margin-top: 4px; }
    .tq-cat-subs { display: block; width: 100%; font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tq-cat-avisos { width: 100%; display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 12.5px; font-weight: 500; margin-top: auto; min-height: 18px; }
    .tq-cat-titulo { font-size: 13px; font-weight: 600; color: var(--tb-suave); margin: 6px 0 -4px; }
    .tq-cat-vacio { padding: 2.5rem 1rem; text-align: center; color: var(--tb-suave); border: 1px dashed var(--tb-linea); border-radius: 16px; }
    /* Los renglones de productos (ventana y búsqueda). */
    .tq-cat-tabla { font-size: 13px; }
    .tq-cat-reng { display: grid; grid-template-columns: minmax(0, 1fr) 150px 84px 170px; gap: 12px; align-items: center; padding: 10px 14px; border-radius: 10px; color: inherit; text-decoration: none; }
    a.tq-cat-reng:hover { background: color-mix(in oklab, var(--primary-600) 7%, transparent); }
    .dark a.tq-cat-reng:hover { background: color-mix(in oklab, var(--primary-400) 10%, transparent); }
    .tq-cat-reng.cab { font-size: 11.5px; color: var(--tb-suave); padding-top: 4px; padding-bottom: 8px; border-bottom: 1px solid var(--tb-linea); border-radius: 0; margin-bottom: 4px; }
    .tq-cat-reng .der { text-align: right; font-variant-numeric: tabular-nums; }
    .tq-cat-reng .desc { display: block; font-weight: 500; }
    .tq-cat-reng .det { display: block; font-size: 11.5px; color: var(--tb-suave); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tq-cat-reng .aviso { font-size: 12px; font-weight: 500; }
    .tq-cat-reng .edad { display: block; font-size: 11.5px; color: var(--tb-suave); margin-top: 2px; }
    .tq-cat-reng .edad.vieja { color: var(--tq-ambar); font-weight: 500; }
    .tq-cat-ventana-filtros { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 12px; }
    .tq-cat-ventana-pie { font-size: 12px; color: var(--tb-suave); text-align: right; margin-top: 10px; }
    /* El pie de la ventana: «+ Nuevo ítem en …» a la derecha. */
    .tq-cat-ventana .fi-modal-footer-actions { width: 100%; }
    .tq-cat-ventana .tq-cat-pie-derecha { margin-inline-start: auto; }
    /* MV-200: las tarjetas agrupadas bajo su línea, con su ícono; el filtro por línea; la línea en la ventana. */
    .tq-cat-grupos { display: flex; flex-direction: column; gap: 18px; }
    .tq-cat-grupo-cab { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
    .tq-cat-grupo-cab h2 { font-size: 15px; font-weight: 600; margin: 0; }
    .tq-cat-grupo-cab .n { font-size: 12px; color: var(--tb-suave); }
    .tq-cat-grupo[data-activa="0"] .tq-cat-grupo-cab { opacity: .72; }
    .tq-cat-filtro-linea { width: 15rem; flex: 0 1 15rem; }
    .tq-cat-linea { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; color: var(--primary-700); }
    .dark .tq-cat-linea { color: var(--primary-300); }
    .tq-cat-enlace { color: var(--primary-600); text-decoration: underline; text-underline-offset: 3px; }
    .dark .tq-cat-enlace { color: var(--primary-400); }
    @media (prefers-reduced-motion: reduce) { .tq-cat-tarjeta { transition: none; } }
</style>
@endonce
