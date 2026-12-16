{{-- Observación 23.4 (MV-203): los estilos de Almacén › Herramientas (filtros a la izquierda, tarjetas de alto libre, la ficha), claro y oscuro. --}}
<style>
    .tq-hr { --tq-hr-sup: var(--tq-superficie-elevada, #fff); --tq-hr-borde: var(--tq-borde, rgb(9 9 11 / .09)); --tq-hr-suave: var(--tq-texto-suave, var(--gray-500));
        --tq-hr-ambar: var(--tq-ambar, #B45309); --tq-hr-ambar-fondo: color-mix(in oklab, #F59E0B 16%, transparent); --tq-hr-rojo: #991B1B; --tq-hr-rojo-fondo: #FEE2E2;
        display: flex; flex-direction: column; gap: 18px; }
    .dark .tq-hr { --tq-hr-sup: var(--tq-superficie-elevada, #3B3832); --tq-hr-borde: var(--tq-borde, rgb(255 255 255 / .1)); --tq-hr-suave: var(--tq-texto-suave, #A8ADB4);
        --tq-hr-rojo: #FCA5A5; --tq-hr-rojo-fondo: rgb(220 38 38 / .18); }
    .tq-hr-suave { color: var(--tq-hr-suave); }
    .tq-hr-cuerpo { display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.5rem; align-items: start; }
    @media (max-width: 1023px) { .tq-hr-cuerpo { grid-template-columns: minmax(0, 1fr); } }
    .tq-hr-filtros { position: sticky; top: var(--tq-techo, 5rem); display: flex; flex-direction: column; gap: 1.1rem; }
    .tq-hr-grupo h3 { margin-bottom: .4rem; font-size: .6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--gray-500); }
    .tq-hr-op { display: flex; align-items: center; gap: .5rem; padding: .2rem 0; font-size: .875rem; cursor: pointer; min-width: 0; }
    .tq-hr-op > input { flex: none; }
    .tq-hr-op > .tq-hr-corta { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tq-hr-op.tq-cero { color: var(--gray-400); }
    .tq-hr-op .tq-n { margin-inline-start: auto; font-size: .75rem; font-variant-numeric: tabular-nums; color: var(--gray-500); }
    .tq-hr-op .tq-p { width: .5rem; height: .5rem; flex: none; border-radius: 999px; }
    .tq-hr-estado { all: unset; box-sizing: border-box; display: flex; width: 100%; align-items: center; gap: .5rem; padding: .3rem .5rem; margin-inline: -.5rem; border-radius: 8px; font-size: .875rem; cursor: pointer; }
    .tq-hr-estado:hover { background: color-mix(in oklab, var(--primary-500) 6%, transparent); }
    .tq-hr-estado[aria-pressed="true"] { background: color-mix(in oklab, var(--primary-500) 12%, transparent); color: var(--primary-700); font-weight: 600; }
    .dark .tq-hr-estado[aria-pressed="true"] { color: var(--primary-300); }
    .tq-hr-estado:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 1px; }
    .tq-hr-estado .tq-n { margin-inline-start: auto; font-size: .75rem; font-weight: 400; padding: 0 .45rem; border-radius: 999px; background: color-mix(in oklab, var(--gray-500) 12%, transparent); color: var(--gray-500); }
    .tq-hr-punto { width: .5rem; height: .5rem; flex: none; border-radius: 999px; }
    .tq-hr-punto[data-estado=""] { background: var(--primary-600); }
    .tq-hr-punto[data-estado="en_almacen"] { background: #16A34A; }
    .tq-hr-punto[data-estado="en_obra"] { background: #0891B2; }
    .tq-hr-punto[data-estado="en_mantenimiento"] { background: #D97706; }
    .tq-hr-punto[data-estado="baja"] { background: #9CA3AF; }
    .tq-hr-barra-arriba { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; margin-bottom: .6rem; }
    .tq-hr-barra-arriba > :first-child { flex: 1 1 16rem; }
    /* Observación 24.5 (MV-211): cada fila centra sus tarjetas, en vertical (las bajas frente a la de foto) y en horizontal
       (la fila que no se llena). No se estiran: el ancho es el de la columna, de 230 px o más según cuántas entren. */
    .tq-hr-marco { container-type: inline-size; }
    .tq-hr-grilla { --n: 1; display: flex; flex-wrap: wrap; gap: 16px; justify-content: center; align-items: center; }
    .tq-hr-grilla > .tq-hr-tarjeta { flex: none; width: calc((100% - (var(--n) - 1) * 16px) / var(--n) - .02px); }
    @container (min-width: 476px) { .tq-hr-grilla { --n: 2; } }
    @container (min-width: 722px) { .tq-hr-grilla { --n: 3; } }
    @container (min-width: 968px) { .tq-hr-grilla { --n: 4; } }
    @container (min-width: 1214px) { .tq-hr-grilla { --n: 5; } }
    @container (min-width: 1460px) { .tq-hr-grilla { --n: 6; } }
    .tq-hr-tarjeta { position: relative; background: var(--tq-hr-sup); border: 1px solid var(--tq-hr-borde); border-radius: 12px; overflow: hidden; box-shadow: 0 1px 2px rgb(9 9 11 / .05);
        transition: transform .15s, box-shadow .15s; cursor: pointer; }
    .tq-hr-tarjeta:hover { box-shadow: 0 8px 24px color-mix(in oklab, var(--primary-600) 14%, transparent); transform: translateY(-2px); }
    .tq-hr-tarjeta:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    .tq-hr-foto { position: relative; background: color-mix(in oklab, #0E7490 8%, transparent); }
    .tq-hr-foto img { display: block; width: 100%; height: auto; max-height: 320px; object-fit: cover; }
    .tq-hr-foto .tq-hr-pastilla { position: absolute; top: 10px; left: 10px; }
    .tq-hr-pastilla { font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
    .tq-hr-pastilla[data-estado="en_almacen"] { background: #DCFCE7; color: #166534; }
    .tq-hr-pastilla[data-estado="en_obra"] { background: #E0F7FB; color: #0E7490; }
    .tq-hr-pastilla[data-estado="en_mantenimiento"] { background: #FEF3C7; color: #92400E; }
    .tq-hr-pastilla[data-estado="baja"] { background: #F1F3F8; color: #4B5563; }
    .dark .tq-hr-pastilla[data-estado="en_almacen"] { background: #14532D; color: #86EFAC; }
    .dark .tq-hr-pastilla[data-estado="en_obra"] { background: #164E63; color: #A5F3FC; }
    .dark .tq-hr-pastilla[data-estado="en_mantenimiento"] { background: #78350F; color: #FDE68A; }
    .dark .tq-hr-pastilla[data-estado="baja"] { background: #374151; color: #D1D5DB; }
    .tq-hr-cuerpo-tarjeta { padding: 12px 14px 14px; }
    .tq-hr-arriba { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; min-height: 28px; }
    .tq-hr-codigo { font-size: 11px; color: var(--tq-hr-suave); letter-spacing: .03em; margin-left: auto; font-variant-numeric: tabular-nums; }
    .tq-hr-camara { all: unset; box-sizing: border-box; width: 28px; height: 28px; display: grid; place-items: center; border: 1px dashed var(--gray-300); border-radius: 8px; cursor: pointer; color: var(--tq-hr-suave); }
    .dark .tq-hr-camara { border-color: var(--gray-600); }
    .tq-hr-camara:hover { border-color: var(--primary-600); color: var(--primary-600); }
    .tq-hr-camara:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    .tq-hr-nombre-fila { display: flex; align-items: center; gap: 12px; }
    .tq-hr-nombre { font-weight: 650; line-height: 1.25; letter-spacing: -.01em; color: var(--gray-950); }
    .dark .tq-hr-nombre { color: var(--gray-50); }
    .tq-hr-cat { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--tq-hr-suave); margin-top: 4px; min-width: 0; }
    .tq-hr-cat > span:last-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tq-hr-cat-punto { width: 6px; height: 6px; border-radius: 2px; flex: none; background: #0891B2; }
    .tq-hr-aviso { margin-top: 10px; font-size: 12px; font-weight: 500; padding: 5px 9px; border-radius: 8px; }
    .tq-hr-aviso[data-tono="por_vencer"] { background: var(--tq-hr-ambar-fondo); color: var(--tq-hr-ambar); }
    .tq-hr-aviso[data-tono="vencida"] { background: var(--tq-hr-rojo-fondo); color: var(--tq-hr-rojo); }
    .tq-hr-pie { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--tq-hr-suave); border-top: 1px solid var(--tq-hr-borde); padding-top: 9px; margin-top: 10px; }
    .tq-hr-avatar { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; color: #fff; font-size: 10px; font-weight: 600; flex: none; }
    .tq-hr-lugar { min-width: 0; display: flex; flex-direction: column; line-height: 1.3; }
    .tq-hr-lugar > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tq-hr-quien { color: var(--gray-950); font-weight: 500; }
    .dark .tq-hr-quien { color: var(--gray-50); }
    .tq-hr-dias { margin-left: auto; white-space: nowrap; }
    .tq-hr-dias[data-atrasada] { color: var(--tq-hr-ambar); font-weight: 600; }
    .tq-hr-ficha { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 20px; }
    @media (max-width: 720px) { .tq-hr-ficha { grid-template-columns: minmax(0, 1fr); } }
    .tq-hr-ficha-foto { border-radius: 12px; overflow: hidden; border: 1px solid var(--tq-hr-borde); background: color-mix(in oklab, #0E7490 8%, transparent); min-height: 160px; display: grid; place-items: center; }
    .tq-hr-ficha-foto img { display: block; width: 100%; height: auto; max-height: 360px; object-fit: contain; }
    .tq-hr-datos { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 6px 14px; font-size: 13px; }
    .tq-hr-datos dt { color: var(--tq-hr-suave); }
    .tq-hr-datos dd { margin: 0; }
    .tq-hr-historia { font-size: 13px; display: flex; flex-direction: column; gap: 8px; margin-top: 4px; }
    .tq-hr-historia li { display: grid; grid-template-columns: 5.5rem minmax(0, 1fr); gap: 10px; }
</style>
