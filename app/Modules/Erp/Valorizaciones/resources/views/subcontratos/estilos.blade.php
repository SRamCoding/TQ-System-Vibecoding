{{-- Observaciones 6, punto 12, y 22.2 (MV-194): los estilos de Subcontratos (la hoja engrapada, la ficha, la bandeja), con los colores del ambiente. --}}
<style>
    .tq-sc { --tq-sc-sup: var(--tq-superficie, #fff); --tq-sc-elev: var(--tq-superficie-elevada, #fff); --tq-sc-borde: var(--tq-borde, var(--gray-200)); --tq-sc-suave: var(--tq-texto-suave, var(--gray-500));
        --tq-sc-erp: var(--tq-franja-misionales, #0790A8); --tq-sc-coral: color-mix(in oklch, #C2532F calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #C2532F)); --tq-sc-ambar: var(--tq-ambar); --tq-sc-pagado: color-mix(in oklch, #3F8F5A calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #3F8F5A)); --tq-sc-poraprobar: color-mix(in oklch, #D99A1E calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #D99A1E)); --tq-sc-resto: color-mix(in oklab, var(--tq-sc-suave) 22%, transparent); }
    .dark .tq-sc { --tq-sc-sup: var(--tq-superficie, #33302B); --tq-sc-elev: var(--tq-superficie-elevada, #3B3832); --tq-sc-borde: var(--tq-borde, #45413A); --tq-sc-suave: var(--tq-texto-suave, #A8ADB4);
        --tq-sc-erp: var(--tq-franja-misionales, #7FE9FF); --tq-sc-coral: color-mix(in oklch, #F2A58C calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2A58C)); --tq-sc-ambar: var(--tq-ambar); --tq-sc-pagado: color-mix(in oklch, #7DC48D calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #7DC48D)); --tq-sc-poraprobar: color-mix(in oklch, #F2C66B calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, #F2C66B)); }
    .tq-sc-num { font-variant-numeric: tabular-nums; }
    .tq-sc-suave { color: var(--tq-sc-suave); }
    .tq-sc-cifras { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 1100px) { .tq-sc-cifras { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .tq-sc-cifra { padding: 14px 16px; border-radius: 14px; background: var(--tq-sc-sup); border: 1px solid var(--tq-sc-borde); display: flex; flex-direction: column; gap: 2px; }
    .tq-sc-cifra b { font-size: 20px; font-weight: 800; }
    button.tq-sc-cifra { font: inherit; color: inherit; text-align: left; cursor: pointer; transition: box-shadow .15s ease; }
    button.tq-sc-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); }
    button.tq-sc-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    .tq-sc-cifra span { font-size: 12px; color: var(--tq-sc-suave); }
    .tq-sc-bandeja { border-radius: 16px; background: var(--tq-sc-sup); border: 1px solid var(--tq-sc-borde); overflow: hidden; }
    .tq-sc-bandeja h3 { padding: 12px 18px; font-size: 14px; font-weight: 700; border-bottom: 1px solid var(--tq-sc-borde); }
    .tq-sc-pend { display: grid; grid-template-columns: 36px minmax(0, 1.3fr) minmax(0, 2fr) auto; gap: 14px; align-items: center; padding: 12px 18px; border-bottom: 1px solid var(--tq-sc-borde); }
    .tq-sc-pend:last-child { border-bottom: 0; }
    @media (max-width: 900px) { .tq-sc-pend { grid-template-columns: 36px minmax(0, 1fr); } .tq-sc-pend > :nth-child(n+3) { grid-column: 2; } }
    .tq-sc-cuenta { font-size: 13px; }
    .tq-sc-cuenta b { font-weight: 700; }
    /* Observación 22.2 (MV-194): filtros en columna a la izquierda (como Proyectos), buscador y orden a la derecha. */
    .tq-sc-cuerpo { display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.5rem; align-items: start; }
    @media (max-width: 1023px) { .tq-sc-cuerpo { grid-template-columns: minmax(0, 1fr); } }
    .tq-sc-filtros { position: sticky; top: var(--tq-techo, 5rem); display: flex; flex-direction: column; gap: 1.1rem; }
    .tq-sc-grupo h3 { margin-bottom: .4rem; font-size: .6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--gray-500); }
    .tq-sc-op { display: flex; align-items: center; gap: .5rem; padding: .2rem 0; font-size: .875rem; cursor: pointer; min-width: 0; }
    .tq-sc-op > .tq-sc-corta { min-width: 0; }
    .tq-sc-op.tq-cero { color: var(--gray-400); }
    .tq-sc-op .tq-n { margin-inline-start: auto; font-size: .75rem; font-variant-numeric: tabular-nums; color: var(--gray-500); }
    .tq-sc-op .tq-p { width: .5rem; height: .5rem; flex: none; border-radius: 999px; }
    .tq-sc-op .tq-p[data-tono="coral"] { background: #C2532F; }
    .tq-sc-op .tq-p[data-tono="ambar"] { background: {{ \App\Modules\Nucleo\Navegacion\ColoresMarca::AMBAR_BARRA }}; }
    .tq-sc-barra-arriba { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; margin-bottom: .75rem; }
    .tq-sc-barra-arriba > :first-child { flex: 1 1 16rem; }
    .tq-sc-grilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(21rem, 1fr)); gap: 22px 18px; align-items: start; }
    /* La hoja engrapada: tarjeta y ficha (la hoja, sus esquinas y su membrete son la pieza común de Núcleo). */
    .tq-sc { --tq-sc-pag: #0891B2; --tq-sc-apr: #155E75; --tq-sc-pres: rgb(39 39 42 / .26); --tq-sc-pista: #E4E4E7; --tq-sc-alarma: #B23F1E; }
    .dark .tq-sc { --tq-sc-pag: #22D3EE; --tq-sc-apr: #0E7490; --tq-sc-pres: rgb(244 244 245 / .45); --tq-sc-pista: #3F3F46; --tq-sc-alarma: #FF8A7A; }
    .tq-sc-hoja { position: relative; padding-top: 18px; min-width: 0; }
    .tq-sc-hoja[data-tam="grande"] { padding-top: 22px; }
    .tq-sc-clip { position: absolute; left: 14px; top: 0; z-index: 4; display: flex; align-items: center; gap: 8px; max-width: calc(100% - 60px); }
    .tq-sc-hoja[data-tam="grande"] .tq-sc-clip { left: 22px; }
    .tq-sc-clip svg { flex: none; filter: drop-shadow(0 2px 3px rgb(0 0 0 / .35)); color: #A1A1AA; }
    .dark .tq-sc-clip svg { color: #D4D4D8; }
    .tq-sc-depende { display: inline-flex; align-items: center; gap: 6px; min-width: 0; background: #164E5A; border: 1px solid #22D3EE; border-radius: 7px; padding: 4px 10px; font-size: 11px; color: #A5F3FC;
        box-shadow: 0 2px 8px rgb(0 0 0 / .25); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tq-sc-hoja[data-tam="grande"] .tq-sc-depende { font-size: 12px; padding: 5px 11px; }
    .tq-sc-depende b { font-family: var(--mono-font-family, ui-monospace, monospace); font-size: 12px; font-weight: 700; color: #FFFFFF; }
    .tq-sc-depende:hover { background: #1B6170; }
    .tq-sc-depende:focus-visible { outline: 2px solid #22D3EE; outline-offset: 2px; }
    .tq-sc-hoja .tq-hoja-membrete { padding-top: 28px; min-height: 76px; }
    .tq-sc-hoja[data-tam="grande"] .tq-hoja-membrete { padding-top: 36px; }
    .tq-sc-hoja:not([data-tam]) .tq-hoja-sello { left: 56%; }
    .tq-sc-hoja:not([data-tam]) .tq-hoja-cuerpo { padding-bottom: 30px; }
    .tq-sc-hoja:not([data-tam]) .tq-sc-pie { padding-left: 14px; padding-right: 14px; }
    .tq-sc-pagado { flex: none; width: 64px; height: 56px; border-radius: 10px; background: #1D3C44; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1; }
    .tq-sc-pagado b { font-family: var(--tq-hoja-serif, Georgia, serif); font-size: 22px; font-weight: 600; color: #5EE6FF; }
    .tq-sc-pagado small { font-size: 9px; letter-spacing: .08em; color: #A5F3FC; margin-top: 4px; }
    .tq-sc-hoja[data-tam="grande"] .tq-sc-pagado { width: 104px; height: 90px; border-radius: 14px; }
    .tq-sc-hoja[data-tam="grande"] .tq-sc-pagado b { font-size: 34px; }
    .tq-sc-hoja[data-tam="grande"] .tq-sc-pagado small { font-size: 10px; margin-top: 5px; }
    .tq-sc-capas { position: relative; display: block; height: 6px; border-radius: 9px; overflow: hidden; background: var(--tq-sc-pista); }
    .tq-sc-capas[data-alto="grande"] { height: 10px; }
    .tq-sc-capas > i { position: absolute; left: 0; top: 0; bottom: 0; border-radius: 9px; }
    .tq-sc-capas > i[data-capa="presentado"] { background: var(--tq-sc-pres); }
    .tq-sc-capas > i[data-capa="aprobado"] { background: var(--tq-sc-apr); box-shadow: 2px 0 4px rgb(0 0 0 / .35); }
    .tq-sc-capas > i[data-capa="pagado"] { background: var(--tq-sc-pag); box-shadow: 2px 0 4px rgb(0 0 0 / .35); }
    .tq-sc-mono { font-family: var(--mono-font-family, ui-monospace, monospace); font-variant-numeric: tabular-nums; }
    .tq-sc-alarma { color: var(--tq-sc-alarma); }
    .tq-sc-pie { font-size: 11px; padding-top: 6px; border-top: 1px solid var(--tq-hoja-punteada, var(--gray-200)); }
    /* La ficha completa. */
    .tq-sc-seis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 1100px) { .tq-sc-seis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .tq-sc-seis button { text-align: left; border-radius: 12px; padding: 12px 14px; background: color-mix(in oklab, var(--tq-hoja-texto, #000) 5%, transparent); transition: box-shadow .15s ease; }
    .tq-sc-seis button:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent); }
    .tq-sc-seis button:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    .tq-sc-seis span { display: block; font-size: 11px; color: var(--tq-hoja-suave); }
    .tq-sc-seis b { display: block; font-size: 14px; font-weight: 600; margin-top: 4px; }
    .tq-sc-caja-alarma { border-radius: 10px; padding: 12px 14px; font-size: 13px; background: rgb(194 83 47 / .09); color: var(--tq-sc-alarma); }
    .dark .tq-sc-caja-alarma { background: rgb(255 138 122 / .08); color: #FFB4A8; }
    .tq-sc-seccion { border-top: 1px dashed var(--tq-hoja-punteada); padding-top: 18px; display: flex; flex-direction: column; gap: 12px; }
    .tq-sc-titulo { font-size: 12px; font-weight: 600; letter-spacing: .06em; color: var(--tq-hoja-suave); text-transform: uppercase; }
    .tq-sc-pasos { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0; }
    .tq-sc-paso { display: flex; flex-direction: column; gap: 8px; padding-right: 12px; }
    .tq-sc-paso-marca { display: flex; align-items: center; }
    .tq-sc-paso-marca > i { flex: none; width: 16px; height: 16px; border-radius: 50%; border: 2px solid var(--tq-paso); background: var(--tq-paso-fondo, transparent); }
    .tq-sc-paso-marca > span { flex: 1; height: 2px; background: var(--tq-sc-pista); }
    .tq-sc-paso:last-child .tq-sc-paso-marca > span { background: transparent; }
    .tq-sc-paso[data-estado="pagada"] { --tq-paso: var(--tq-sc-pag); --tq-paso-fondo: var(--tq-sc-pag); }
    .tq-sc-paso[data-estado="aprobada"] { --tq-paso: #0E7490; }
    .dark .tq-sc-paso[data-estado="aprobada"] { --tq-paso: #5EB7C9; }
    .tq-sc-paso[data-estado="por_aprobar"] { --tq-paso: var(--tq-sc-ambar); }
    .tq-sc-paso-caja { border-radius: 10px; padding: 10px 12px; display: flex; flex-direction: column; gap: 4px; font-size: 11px; color: var(--tq-hoja-suave);
        background: color-mix(in oklab, var(--tq-hoja-texto, #000) 5%, transparent); }
    .tq-sc-paso-caja > b { font-size: 12px; font-weight: 600; color: var(--tq-hoja-texto); }
    .tq-sc-paso-caja .tq-sc-estado { font-weight: 600; color: var(--tq-paso); }
    .tq-sc-linea { display: grid; grid-template-columns: minmax(0, 260px) minmax(0, 1fr) 210px; gap: 16px; align-items: center; font-size: 12px; }
    @media (max-width: 900px) { .tq-sc-linea { grid-template-columns: minmax(0, 1fr); gap: 6px; } }
    .tq-sc-linea-pista { position: relative; display: block; height: 10px; border-radius: 9px; background: var(--tq-sc-pista); }
    .tq-sc-linea-pista > i { position: absolute; left: 0; top: 0; bottom: 0; border-radius: 9px; background: var(--tq-sc-pag); }
    .tq-sc-linea-pista > em { position: absolute; top: -4px; width: 2px; height: 18px; background: var(--tq-sc-alarma); }
    .tq-sc-adenda { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 4px 14px; font-size: 12px; padding: 8px 0; border-bottom: 1px solid var(--tq-hoja-punteada); }
    .tq-sc-adenda:last-child { border-bottom: 0; }
    .tq-sc-menu { position: relative; }
    .tq-sc-avatar { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-size: 13px; font-weight: 700; color: #fff; background: var(--gray-700); }
    .dark .tq-sc-avatar { background: var(--gray-600); }
    .tq-sc-corta { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tq-sc-cifras { grid-template-columns: repeat(5, minmax(0, 1fr)); }
</style>
