{{--
    Observación 19.4 (MV-171): con el estilo de los tableros: tarjetas y cifras sin borde (sombra suave, radio 16 px,
    más relleno), título de cifra chico (12 px) y número de 26 px semibold; los bordes de color se fueron.
    Observación 16.2 (MV-138): el lenguaje visual de las pantallas de Gerencia (proceso Techquk), compartido por sus
    cinco cajas y su portada: cifras arriba con barra fina y nota, chips con su cantidad, tarjetas, barras y etiquetas.
    El color dice bien o mal: coral malo, ámbar de cuidado, verde bueno, el resto en el color normal del texto. El
    dorado nunca va en cifras. Claro y oscuro. Las vistas lo incluyen con @include('nucleo::filament.gerencia.estilos').
    Observación 21.4 (MV-181): `--g-ambar` (texto, barra y fondo) lee `--tq-falta-meta*`: ámbar fuera de Techquk y el azul
    de la franja dentro de las cajas del proceso Techquk (lo que falta para la meta no es una advertencia ahí).
--}}
<style>
    .tq-g { --g-sup: var(--tq-superficie-elevada, #fff); --g-sup2: color-mix(in oklab, var(--g-sup) 70%, var(--tq-fondo, #F7F5F0)); --g-borde: var(--tq-borde, #E8E3D9);
        --g-texto: var(--tq-texto, #24221E); --g-suave: var(--tq-texto-suave, #716B62); --g-tenue: #A39C91; --g-gris: #EEEAE2;
        --g-coral: #C2532F; --g-coral-fondo: #FBEAE4; --g-ambar: var(--tq-falta-meta, var(--tq-ambar)); --g-ambar-fondo: var(--tq-falta-meta-fondo, var(--tq-ambar-fondo)); --g-verde: #2F7D4F; --g-verde-fondo: #E5F3EA;
        --g-agua: #2A9D8F; --g-agua-suave: #9ED6CE; --g-coral-suave: #F2B4A0; --g-azul: var(--primary-600, #2F4FC9); --g-acento: var(--primary-600, #01006F);
        --g-sombra: 0 1px 2px rgb(60 40 0 / .04), 0 6px 20px rgb(60 40 0 / .05);
        display: flex; flex-direction: column; gap: 18px; font-size: 14px; line-height: 1.45; color: var(--g-texto); }
    .dark .tq-g { --g-sup: var(--tq-superficie-elevada, #2E2B26); --g-sup2: #34312B; --g-borde: var(--tq-borde, #46413A); --g-texto: var(--tq-texto, #EEEAE2); --g-suave: var(--tq-texto-suave, #ABA59B); --g-tenue: #847D72; --g-gris: #3E3A33;
        --g-coral: #F87171; --g-coral-fondo: #46302A; --g-ambar: var(--tq-falta-meta, var(--tq-ambar)); --g-ambar-fondo: var(--tq-falta-meta-fondo, var(--tq-ambar-fondo)); --g-verde: #8FD3A5; --g-verde-fondo: #263A2D;
        --g-agua: #5CC8B8; --g-agua-suave: #2F6A62; --g-coral-suave: #7A4A3E; --g-azul: var(--primary-400, #9DB5FF); --g-acento: var(--primary-400, #6F9BFF); --g-sombra: 0 1px 2px rgb(0 0 0 / .25), 0 8px 24px rgb(0 0 0 / .25); }
    .tq-g .n { font-variant-numeric: tabular-nums; }
    .tq-g :focus-visible { outline: 2px solid var(--g-azul); outline-offset: 2px; }
    .tq-g-et { font-size: 11px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--g-suave); }
    .tq-g-bloque { background: var(--g-sup); border: 0; border-radius: 16px; padding: 22px 24px; box-shadow: var(--g-sombra); display: flex; flex-direction: column; gap: 14px; min-width: 0; }
    .tq-g-bloque h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .tq-g-bloque-cab { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; flex-wrap: wrap; }
    .tq-g-bloque-cab span { color: var(--g-suave); font-size: 12.5px; }
    /* Cifras arriba */
    .tq-g-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 14px; }
    .tq-g-cifra { text-align: left; font: inherit; color: inherit; background: var(--g-sup); border: 0; border-radius: 16px; padding: 20px 22px; display: flex; flex-direction: column; gap: 6px; cursor: pointer; box-shadow: var(--g-sombra); transition: border-color .15s; min-width: 0; }
    .tq-g-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--g-acento) 45%, transparent), var(--g-sombra); }
    .tq-g-cifra > span { font-size: 12px; color: var(--g-suave); }
    .tq-g-cifra b { font-size: 26px; font-weight: 600; line-height: 1.1; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-g-cifra small { font-size: 12px; color: var(--g-suave); }
    /* MV-171: sin bordes de color: el juicio lo dice el número (y su barra y nota). */
    .tq-g-cifra[data-tono="coral"] :is(b, small) { color: var(--g-coral); }
    .tq-g-cifra[data-tono="ambar"] :is(b, small) { color: var(--g-ambar); } /* observación 18.4: cifra, barra y nota del mismo color */
    .tq-g-cifra[data-tono="verde"] :is(b, small) { color: var(--g-verde); }
    .tq-g-fina { display: block; width: 100%; align-self: stretch; height: 5px; border-radius: 999px; background: var(--g-gris); overflow: hidden; }
    /* Observación 18.8 (MV-161): las barras sin juicio van en el acento de la franja (azul noche en Techquk), no en gris. */
    .tq-g-fina > span { display: block; height: 100%; border-radius: inherit; background: var(--g-acento); }
    .tq-g-cifra[data-tono="coral"] .tq-g-fina span { background: var(--g-coral); }
    .tq-g-cifra[data-tono="ambar"] .tq-g-fina span { background: var(--tq-falta-meta-barra, var(--tq-ambar-barra, var(--g-ambar))); } /* MV-169: la barra, en el ámbar de barra */
    .tq-g-cifra[data-tono="verde"] .tq-g-fina span { background: var(--g-verde); }
    .tq-g-toca { margin: -6px 0 0; font-size: 12px; color: var(--g-tenue); }
    /* Chips */
    .tq-g-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .tq-g-chip { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 999px; border: 1px solid var(--g-borde); background: var(--g-sup); color: var(--g-texto); font: inherit; font-size: 13px; font-weight: 500; cursor: pointer; white-space: nowrap; }
    .tq-g-chip em { font-style: normal; color: var(--g-suave); font-variant-numeric: tabular-nums; }
    .tq-g-chip[aria-pressed="true"] { background: var(--g-texto); border-color: var(--g-texto); color: var(--g-sup); }
    .tq-g-chip[aria-pressed="true"] em { color: color-mix(in oklab, var(--g-sup) 80%, transparent); }
    .tq-g-chip[data-tono="coral"]:not([aria-pressed="true"]) { border-color: color-mix(in oklab, var(--g-coral) 45%, transparent); color: var(--g-coral); }
    .tq-g-chip[data-tono="coral"][aria-pressed="true"] { background: var(--g-coral); border-color: var(--g-coral); color: #fff; }
    .tq-g-sep { width: 1px; height: 22px; background: var(--g-borde); margin: 0 4px; }
    /* Tarjetas */
    .tq-g-tarjetas { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .tq-g-tarjetas.tres { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1100px) { .tq-g-tarjetas.tres { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 760px) { .tq-g-tarjetas, .tq-g-tarjetas.tres { grid-template-columns: minmax(0, 1fr); } }
    .tq-g-tarjeta { text-align: left; font: inherit; color: inherit; background: var(--g-sup); border: 0; border-radius: 16px; padding: 18px 20px; display: flex; flex-direction: column; gap: 8px; cursor: pointer; box-shadow: var(--g-sombra); transition: border-color .15s, transform .15s; min-width: 0; text-decoration: none; }
    .tq-g-tarjeta:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--g-acento) 45%, transparent), var(--g-sombra); }
    .tq-g-tarjeta[data-tono="coral"] { box-shadow: inset 3px 0 0 var(--g-coral), var(--g-sombra); } /* MV-171: sin borde; la pérdida, una franja fina a la izquierda */
    .tq-g-tarjeta-cab { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .tq-g-tarjeta-cab > div { min-width: 0; }
    .tq-g-tarjeta-cab b { display: block; font-weight: 600; }
    .tq-g-tarjeta-cab small { display: block; color: var(--g-suave); font-size: 12px; }
    .tq-g-tarjeta .linea { font-size: 12.5px; color: var(--g-suave); }
    .tq-g-tarjeta .linea.coral { color: var(--g-coral); }
    .tq-g-tarjeta .linea.ambar { color: var(--g-ambar); }
    .tq-g-num { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-g-num[data-tono="coral"] { color: var(--g-coral); }
    .tq-g-num[data-tono="ambar"] { color: var(--g-ambar); }
    .tq-g-num[data-tono="verde"] { color: var(--g-verde); }
    .tq-g-etiqueta { flex: none; font-size: 11.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; white-space: nowrap; font-variant-numeric: tabular-nums; background: var(--g-gris); color: var(--g-suave); }
    .tq-g-etiqueta[data-tono="coral"] { background: var(--g-coral-fondo); color: var(--g-coral); }
    .tq-g-etiqueta[data-tono="ambar"] { background: var(--g-ambar-fondo); color: var(--g-ambar); }
    .tq-g-etiqueta[data-tono="verde"] { background: var(--g-verde-fondo); color: var(--g-verde); }
    .tq-g-barra { display: block; align-self: stretch; position: relative; height: 8px; border-radius: 999px; background: var(--g-gris); overflow: hidden; }
    .tq-g-barra span { position: absolute; inset: 0 auto 0 0; border-radius: inherit; background: var(--g-acento); }
    .tq-g-barra[data-tono="coral"] span { background: var(--g-coral); }
    .tq-g-barra[data-tono="ambar"] span { background: var(--tq-falta-meta-barra, var(--tq-ambar-barra, var(--g-ambar))); }
    .tq-g-barra[data-tono="verde"] span { background: var(--g-verde); }
    .tq-g-vacio { color: var(--g-suave); text-align: center; padding: 26px 10px; }
    @media (prefers-reduced-motion: reduce) { .tq-g * { transition: none !important; animation: none !important; } }
</style>
