{{--
    Observaciones 23.6 y 23.7 (MV-205, MV-206): el estilo común de Requerimientos y Órdenes (portadas con filtros a la
    izquierda, carpetas del requerimiento, ficha del requerimiento y ficha de la versión de la orden). Rojo solo para lo
    vencido; ámbar para lo que cambió o avisa; verde lo cumplido o nuevo; el acento, el de la franja.
--}}
<style>
    .tq-ab { --ab-sup: var(--tq-superficie, #fff); --ab-elev: var(--tq-superficie-elevada, #fff); --ab-borde: var(--tq-borde, var(--gray-200)); --ab-suave: var(--tq-texto-suave, var(--gray-500));
        --ab-acento: var(--tq-acento-franja, var(--primary-600)); --ab-ambar: var(--tq-ambar, #B45309); --ab-verde: var(--success-600, #16A34A); --ab-coral: #C2532F;
        --ab-tinte-ambar: color-mix(in oklab, var(--ab-ambar) 16%, transparent); --ab-tinte-verde: color-mix(in oklab, var(--ab-verde) 12%, transparent);
        --ab-tinte-acento: color-mix(in oklab, var(--ab-acento) 10%, transparent); --ab-ordenado: color-mix(in oklab, var(--ab-acento) 35%, transparent);
        display: flex; flex-direction: column; gap: 1rem; }
    .dark .tq-ab { --ab-sup: var(--tq-superficie, #33302B); --ab-elev: var(--tq-superficie-elevada, #3A3731); --ab-borde: var(--tq-borde, #45413A); --ab-suave: var(--tq-texto-suave, #A8ADB4);
        --ab-acento: var(--tq-acento-franja, var(--primary-400)); --ab-verde: var(--success-400, #4ADE80); --ab-coral: #F2A58C; }
    .tq-ab-suave { color: var(--ab-suave); }
    .tq-ab-fuerte { color: var(--gray-950); font-weight: 600; font-variant-numeric: tabular-nums; }
    .dark .tq-ab-fuerte { color: #fff; }
    .tq-ab-ambar { color: var(--ab-ambar); }
    .tq-ab-coral { color: var(--ab-coral); }
    .tq-ab-verde { color: var(--ab-verde); }
    .tq-ab-mono { font-family: ui-monospace, monospace; font-variant-numeric: tabular-nums; }
    .tq-ab-num { font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
    .tq-ab-caja { background: var(--ab-sup); border: 1px solid var(--ab-borde); border-radius: 0.9rem; }
    .tq-ab-caja > h2, .tq-ab-titulo { font-size: 1rem; font-weight: 600; padding: 1rem 1rem 0.5rem; }
    .tq-ab-cuerpo { display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    .tq-ab-cuerpo.tq-ab-ficha { grid-template-columns: minmax(0, 1fr) 19rem; }
    .tq-ab-cuerpo.tq-ab-version { grid-template-columns: 15rem minmax(0, 1fr); }
    @media (max-width: 1023px) { .tq-ab-cuerpo, .tq-ab-cuerpo.tq-ab-ficha, .tq-ab-cuerpo.tq-ab-version { grid-template-columns: minmax(0, 1fr); } }
    .tq-ab-col { display: flex; flex-direction: column; gap: 1rem; min-width: 0; }
    /* MV-199: la columna de filtros, siempre a la izquierda. */
    .tq-ab-filtros { position: sticky; top: var(--tq-techo, 5rem); display: flex; flex-direction: column; gap: 1.1rem; padding: 1rem; }
    .tq-ab-filtros-cabeza { display: flex; justify-content: space-between; align-items: center; font-weight: 600; }
    .tq-ab-filtros h3 { margin-bottom: 0.35rem; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ab-suave); }
    .tq-ab-op { display: flex; align-items: center; gap: 0.5rem; padding: 0.2rem 0; font-size: 0.875rem; cursor: pointer; }
    .tq-ab-op.tq-cero { color: var(--gray-400); }
    .tq-ab-op .tq-n { margin-inline-start: auto; font-size: 0.75rem; font-variant-numeric: tabular-nums; color: var(--ab-suave); }
    .tq-ab-proy { display: flex; gap: 0.55rem; align-items: flex-start; width: 100%; padding: 0.45rem 0.55rem; border-radius: 0.55rem; text-align: left; font-size: 0.85rem; }
    .tq-ab-proy:hover { background: var(--ab-tinte-acento); }
    .tq-ab-proy[aria-pressed="true"] { background: var(--ab-tinte-acento); color: var(--ab-acento); font-weight: 600; }
    .tq-ab-anillo { width: 0.8rem; height: 0.8rem; margin-top: 0.2rem; flex: none; border-radius: 9999px; border: 2px solid var(--gray-400); }
    .tq-ab-proy[aria-pressed="true"] .tq-ab-anillo { border-color: var(--ab-acento); box-shadow: inset 0 0 0 2px var(--ab-sup); background: var(--ab-acento); }
    .tq-ab-proy small { display: block; font-weight: 400; color: var(--ab-suave); font-size: 0.75rem; }
    .tq-ab-punto { width: 0.5rem; height: 0.5rem; flex: none; border-radius: 9999px; background: var(--gray-400); }
    .tq-ab-punto[data-tono="ambar"] { background: var(--ab-ambar); }
    .tq-ab-punto[data-tono="acento"] { background: var(--ab-acento); }
    .tq-ab-punto[data-tono="verde"] { background: var(--ab-verde); }
    .tq-ab-punto[data-tono="coral"] { background: var(--ab-coral); }
    .tq-ab-chip { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.15rem 0.6rem; border-radius: 9999px; border: 1px solid var(--ab-borde); background: var(--ab-elev); font-size: 0.78rem; white-space: nowrap; }
    a.tq-ab-chip:hover { border-color: var(--ab-acento); }
    .tq-ab-etiqueta { display: inline-block; padding: 0.1rem 0.55rem; border-radius: 9999px; font-size: 0.72rem; font-weight: 600; background: var(--gray-100); color: var(--gray-700); white-space: nowrap; }
    .dark .tq-ab-etiqueta { background: var(--gray-800); color: var(--gray-200); }
    .tq-ab-etiqueta[data-tono="ambar"] { background: var(--ab-tinte-ambar); color: var(--ab-ambar); }
    .tq-ab-etiqueta[data-tono="acento"] { background: var(--ab-tinte-acento); color: var(--ab-acento); }
    .tq-ab-etiqueta[data-tono="verde"] { background: var(--ab-tinte-verde); color: var(--ab-verde); }
    .tq-ab-etiqueta[data-tono="coral"] { background: color-mix(in oklab, var(--ab-coral) 14%, transparent); color: var(--ab-coral); }
    .tq-ab-tabla { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .tq-ab-tabla th { padding: 0.55rem 0.75rem; text-align: left; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ab-suave); border-bottom: 1px solid var(--ab-borde); }
    .tq-ab-tabla td { padding: 0.6rem 0.75rem; border-bottom: 1px solid var(--ab-borde); vertical-align: middle; }
    .tq-ab-tabla tr:last-child td { border-bottom: 0; }
    .tq-ab-tabla th.tq-ab-num, .tq-ab-tabla td.tq-ab-num { text-align: right; }
    .tq-ab-tabla tr.tq-ab-fila:hover td { background: var(--ab-tinte-acento); cursor: pointer; }
    .tq-ab-envoltura { overflow-x: auto; }
    .tq-ab-nota { display: block; font-size: 0.75rem; margin-top: 0.1rem; }
    .tq-ab-barra { position: relative; height: 0.4rem; min-width: 5rem; border-radius: 9999px; background: color-mix(in oklab, var(--ab-suave) 20%, transparent); overflow: hidden; }
    .tq-ab-barra span { position: absolute; inset: 0 auto 0 0; border-radius: 9999px; }
    .tq-ab-barra .tq-ab-ord { background: var(--ab-ordenado); }
    .tq-ab-barra .tq-ab-rec { background: var(--ab-acento); }
    .tq-ab-leyenda { display: flex; gap: 1rem; font-size: 0.75rem; color: var(--ab-suave); }
    .tq-ab-leyenda i { display: inline-block; width: 1rem; height: 0.4rem; border-radius: 9999px; margin-inline-end: 0.35rem; vertical-align: middle; }
    .tq-ab-carpeta-cabeza { display: flex; gap: 0.75rem; align-items: flex-start; justify-content: space-between; padding: 0.9rem 1rem; }
    .tq-ab-carpeta-cabeza a { font-weight: 600; }
    .tq-ab-carpeta-cabeza a:hover { text-decoration: underline; }
    .tq-ab-ordenes { display: flex; flex-wrap: wrap; gap: 0.4rem; align-items: center; padding: 0.55rem 1rem; border-block: 1px solid var(--ab-borde); background: color-mix(in oklab, var(--ab-suave) 5%, transparent); font-size: 0.8rem; }
    .tq-ab-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); gap: 0.75rem; }
    .tq-ab-cifra { display: flex; flex-direction: column; gap: 0.2rem; padding: 0.75rem 0.9rem; border-radius: 0.75rem; background: color-mix(in oklab, var(--ab-suave) 7%, var(--ab-sup)); text-align: left; font: inherit; color: inherit; }
    button.tq-ab-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent); }
    .tq-ab-cifra-titulo { font-size: 0.8rem; color: var(--ab-suave); }
    .tq-ab-cifra-valor { font-size: 1.375rem; font-weight: 600; font-variant-numeric: tabular-nums; }
    .tq-ab-datos { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 0.85rem 1.25rem; }
    .tq-ab-dato small { display: block; font-size: 0.6875rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ab-suave); }
    .tq-ab-dato span { font-size: 0.875rem; font-weight: 500; }
    .tq-ab-aviso { padding: 0.55rem 0.8rem; border-radius: 0.55rem; background: var(--ab-tinte-acento); color: var(--ab-acento); font-size: 0.85rem; }
    .tq-ab-aviso[data-tono="ambar"] { background: var(--ab-tinte-ambar); color: var(--ab-ambar); }
    .tq-ab-tarjetas { display: grid; grid-template-columns: repeat(auto-fill, minmax(18rem, 1fr)); gap: 0.75rem; padding: 0 1rem 1rem; }
    .tq-ab-tarjeta { display: flex; flex-direction: column; gap: 0.3rem; padding: 0.8rem 0.9rem; border: 1px solid var(--ab-borde); border-radius: 0.75rem; background: var(--ab-elev); font-size: 0.82rem; }
    .tq-ab-tarjeta:hover { border-color: var(--ab-acento); }
    .tq-ab-lista { display: flex; flex-direction: column; gap: 0.6rem; padding: 0 1rem 1rem; font-size: 0.84rem; }
    .tq-ab-antes { text-decoration: line-through; color: var(--ab-suave); font-size: 0.78rem; margin-inline-end: 0.3rem; }
    .tq-ab-marca { padding: 0.05rem 0.3rem; border-radius: 0.3rem; background: var(--ab-tinte-ambar); }
    .tq-ab-version { display: flex; gap: 0.55rem; align-items: flex-start; width: 100%; padding: 0.55rem 0.6rem; border-radius: 0.6rem; text-align: left; font-size: 0.85rem; }
    .tq-ab-version[aria-pressed="true"] { background: var(--ab-tinte-acento); }
    .tq-ab-version:hover { background: var(--ab-tinte-acento); }
    .tq-ab-version small { display: block; color: var(--ab-suave); font-size: 0.75rem; }
    .tq-ab-firma { display: flex; gap: 0.6rem; align-items: flex-start; font-size: 0.84rem; }
    .tq-ab-firma i { width: 1.1rem; height: 1.1rem; flex: none; margin-top: 0.1rem; border-radius: 9999px; border: 2px dashed var(--gray-400); }
    .tq-ab-firma[data-estado="toca"] i { border: 2px solid var(--ab-ambar); }
    .tq-ab-firma[data-estado="firmada"] i { border: 2px solid var(--ab-verde); background: var(--ab-verde); }
    .tq-ab-firma small { display: block; color: var(--ab-suave); font-size: 0.75rem; }
    .tq-ab-vacio { padding: 2.5rem 1rem; text-align: center; color: var(--ab-suave); }
    .tq-ab-historia { display: flex; flex-direction: column; gap: 0.45rem; padding: 0 1rem 1rem; font-size: 0.82rem; }
    .tq-ab-historia b { font-variant-numeric: tabular-nums; font-weight: 600; margin-inline-end: 0.3rem; }
</style>
