{{--
    Observación 13.7 (MV-125): el lenguaje de las cinco cajas de Finanzas, el mismo de Gerencia de proyectos y Demanda y
    selección (lienzo `docs/vibe/pedidos/lienzos/finanzas/finanzas.html`): cifras, chips, tarjetas con borde del color de
    su estado (coral vencido, ámbar por vencer, azul programado, verde pagado o conciliado). Estilos propios: ninguna
    clase de Tailwind que la app no carga. Claro y oscuro.
--}}
@once
<style>
    .tq-fz { --fz-elev: var(--tq-superficie-elevada, #fff); --fz-borde: var(--tq-borde, var(--gray-200)); --fz-suave: var(--tq-texto-suave, var(--gray-500));
        --fz-neutro: color-mix(in oklab, var(--fz-suave) 14%, transparent);
        --fz-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --fz-ambar: var(--tq-ambar);
        --fz-azul: color-mix(in oklch, #2F5BD3 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F5BD3)); --fz-verde: color-mix(in oklch, #2F7D4F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #2F7D4F));
        --fz-gris: #8A8F98; display: flex; flex-direction: column; gap: 1.1rem; font-size: 0.875rem; }
    .dark .tq-fz { --fz-elev: var(--tq-superficie-elevada, #3A3731); --fz-borde: var(--tq-borde, #45413A); --fz-suave: var(--tq-texto-suave, #A8ADB4);
        --fz-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --fz-ambar: var(--tq-ambar);
        --fz-azul: color-mix(in oklch, #9DB5FF calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #9DB5FF)); --fz-verde: color-mix(in oklch, #8FD3A5 calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #8FD3A5)); --fz-gris: #A8ADB4; }
    .tq-fz .n { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-fz-cifras { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
    @media (max-width: 900px) { .tq-fz-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .tq-fz-cifra { background: var(--fz-neutro); border-radius: 0.6rem; padding: 0.7rem 0.9rem; display: flex; flex-direction: column; gap: 0.1rem; }
    .tq-fz-cifra > span { font-size: 0.78rem; color: var(--fz-suave); }
    .tq-fz-cifra b { font-size: 1.4rem; font-weight: 600; font-variant-numeric: tabular-nums; }
    .tq-fz-cifra small { font-size: 0.75rem; color: var(--fz-suave); }
    .tq-fz-cifra[data-tono="coral"] b { color: var(--fz-coral); } .tq-fz-cifra[data-tono="ambar"] b { color: var(--fz-ambar); }
    .tq-fz-cifra[data-tono="azul"] b { color: var(--fz-azul); } .tq-fz-cifra[data-tono="verde"] b { color: var(--fz-verde); }
    /* Observación 19.3: la cifra se presiona y abre su «De dónde sale». */
    button.tq-fz-cifra { border: 0; font: inherit; color: inherit; text-align: left; cursor: pointer; transition: box-shadow .15s ease; }
    button.tq-fz-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); }
    button.tq-fz-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { button.tq-fz-cifra { transition: none; } }
    .tq-fz-filtros { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
    .tq-fz-chip { font-size: 0.8rem; padding: 0.2rem 0.75rem; border-radius: 9999px; border: 1px solid var(--fz-borde); background: transparent; color: var(--fz-suave); cursor: pointer; white-space: nowrap; }
    .tq-fz-chip[aria-pressed="true"] { color: inherit; border-color: color-mix(in oklab, currentColor 55%, transparent); font-weight: 600; }
    .tq-fz-buscar { margin-left: auto; display: flex; align-items: center; gap: 0.4rem; border: 1px solid var(--fz-borde); border-radius: 0.5rem; padding: 0.3rem 0.6rem; background: var(--fz-elev); min-width: 0; width: 16rem; max-width: 100%; }
    .tq-fz-buscar input { border: 0; background: transparent; outline: 0; width: 100%; font-size: 0.85rem; color: inherit; padding: 0; }
    .tq-fz-chip:focus-visible, .tq-fz-tarjeta:focus-visible, .tq-fz-boton:focus-visible, .tq-fz-cuenta:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    .tq-fz-rejilla { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
    .tq-fz-rejilla[data-col="3"] { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1100px) { .tq-fz-rejilla[data-col="3"] { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 900px) { .tq-fz-rejilla, .tq-fz-rejilla[data-col="3"] { grid-template-columns: minmax(0, 1fr); } }
    .tq-fz-tarjeta { --c: var(--fz-gris); display: flex; flex-direction: column; gap: 0.55rem; padding: 0.8rem 0.95rem; background: var(--fz-elev); border: 1px solid var(--fz-borde);
        border-left: 3px solid var(--c); border-radius: 0.5rem; text-align: left; transition: box-shadow .15s ease; min-width: 0; }
    .tq-fz-tarjeta[role="button"] { cursor: pointer; }
    .tq-fz-tarjeta:hover { box-shadow: 0 6px 18px rgb(0 0 0 / .08); }
    .tq-fz-tarjeta[data-tono="coral"] { --c: var(--fz-coral); } .tq-fz-tarjeta[data-tono="ambar"] { --c: var(--fz-ambar); }
    .tq-fz-tarjeta[data-tono="azul"] { --c: var(--fz-azul); } .tq-fz-tarjeta[data-tono="verde"] { --c: var(--fz-verde); }
    .tq-fz-fila { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; min-width: 0; }
    .tq-fz-titulo { font-weight: 600; font-size: 0.92rem; min-width: 0; }
    .tq-fz-sub { font-size: 0.78rem; color: var(--fz-suave); }
    .tq-fz-insignia { font-size: 0.72rem; padding: 0.05rem 0.55rem; border-radius: 9999px; border: 1px solid color-mix(in oklab, var(--c) 55%, transparent); color: var(--c); white-space: nowrap; }
    .tq-fz-monto { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-fz-aviso { font-size: 0.78rem; color: var(--fz-coral); background: color-mix(in oklab, var(--fz-coral) 9%, transparent); border-radius: 0.4rem; padding: 0.3rem 0.5rem; }
    .tq-fz-aviso[data-tono="ambar"] { color: var(--fz-ambar); background: color-mix(in oklab, var(--fz-ambar) 10%, transparent); }
    .tq-fz-coral { color: var(--fz-coral); } .tq-fz-ambar { color: var(--fz-ambar); } .tq-fz-verde { color: var(--fz-verde); } .tq-fz-azul { color: var(--fz-azul); }
    .tq-fz-boton { font-size: 0.78rem; padding: 0.2rem 0.65rem; border-radius: 0.45rem; border: 1px solid var(--fz-borde); background: var(--fz-elev); color: inherit; cursor: pointer; white-space: nowrap; }
    .tq-fz-boton:hover { border-color: var(--fz-azul); color: var(--fz-azul); }
    .tq-fz-boton[data-tono="verde"] { border-color: var(--fz-verde); color: var(--fz-verde); }
    .tq-fz-barrita { height: 0.5rem; border-radius: 9999px; background: var(--fz-neutro); overflow: hidden; }
    .tq-fz-barrita span { display: block; height: 100%; background: var(--c, var(--fz-verde)); }
    .tq-fz-vacio { padding: 1.5rem; text-align: center; color: var(--fz-suave); }
    .tq-fz-tabla-caja { background: var(--fz-elev); border: 1px solid var(--fz-borde); border-radius: 0.6rem; overflow-x: auto; }
    .tq-fz-tabla { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    .tq-fz-tabla th { text-align: left; font-size: 0.75rem; color: var(--fz-suave); font-weight: 600; padding: 0.55rem 0.75rem; border-bottom: 1px solid var(--fz-borde); white-space: nowrap; }
    .tq-fz-tabla td { padding: 0.55rem 0.75rem; border-bottom: 1px solid var(--fz-borde); vertical-align: middle; }
    .tq-fz-tabla tr:last-child td { border-bottom: 0; }
    .tq-fz-tabla .d, .tq-fz-tabla th.d { text-align: right; }
    .tq-fz-dl { display: grid; grid-template-columns: 9.5rem 1fr; gap: 0.35rem 0.75rem; font-size: 0.85rem; }
    .tq-fz-dl dt { color: var(--fz-suave); } .tq-fz-dl dd { margin: 0; }
    .tq-fz h4 { font-weight: 700; font-size: 0.88rem; margin: 0 0 0.4rem; }
    @media (prefers-reduced-motion: reduce) { .tq-fz-tarjeta { transition: none; } }
</style>
@endonce
