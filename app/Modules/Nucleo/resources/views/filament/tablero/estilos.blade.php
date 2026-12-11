{{--
    Observación 19.4 (MV-171): el estilo de las pantallas de resultados y tableros (validado en la maqueta de
    Oportunidades › Resultados). Tarjetas sin borde ni raya interna, con fondo de tarjeta, radio 16 px, sombra muy suave,
    14 px entre ellas y 22–24 px de relleno; cifras con el título chico y gris, el número grande (26 px, semibold,
    cifras tabulares) y la nota chica y gris (las de aviso, solo el número en ámbar); el periodo como control
    segmentado; tablas con una sola línea bajo el encabezado. Los gráficos van en tonos del color de la franja
    (`--primary-*`), no en colores sueltos. Se incluye una vez con @include('nucleo::filament.tablero.estilos').
--}}
@once
<style>
    .tq-tb { --tb-sup: var(--tq-superficie-elevada, #fff); --tb-suave: var(--tq-texto-suave, var(--gray-500)); --tb-linea: var(--tq-borde, #E8E3D9);
        --tb-acento: var(--primary-600); --tb-sombra: 0 1px 2px rgb(40 30 10 / .04), 0 6px 18px rgb(40 30 10 / .05);
        display: flex; flex-direction: column; gap: 14px; }
    .dark .tq-tb { --tb-sup: var(--tq-superficie-elevada, #3A3731); --tb-acento: var(--primary-400); --tb-sombra: 0 1px 2px rgb(0 0 0 / .25), 0 8px 22px rgb(0 0 0 / .22); }
    .tq-tb-tarjeta { background: var(--tb-sup); border: 0; border-radius: 16px; padding: 22px 24px; box-shadow: var(--tb-sombra); min-width: 0; }
    .tq-tb-fila { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr)); }
    .tq-tb-dos { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(22rem, 1fr)); align-items: stretch; }
    .tq-tb-titulo { font-size: 15px; font-weight: 600; margin: 0; }
    .tq-tb-sub { font-size: 12px; color: var(--tb-suave); }
    /* Una cifra: título chico, número grande, nota chica. */
    .tq-tb-cifra { display: flex; flex-direction: column; gap: 6px; text-align: left; font: inherit; color: inherit; padding: 20px 22px; }
    .tq-tb-cifra > .t { font-size: 12px; color: var(--tb-suave); font-weight: 500; }
    .tq-tb-cifra > .n { font-size: 26px; font-weight: 600; line-height: 1.1; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-tb-cifra > .d { font-size: 12px; color: var(--tb-suave); font-variant-numeric: tabular-nums; }
    .tq-tb-cifra[data-aviso] > .n { color: var(--tq-ambar); }
    .tq-tb-cifra[data-mal] > .n { color: #C2532F; }
    .dark .tq-tb-cifra[data-mal] > .n { color: #F87171; }
    button.tq-tb-cifra, a.tq-tb-cifra { cursor: pointer; transition: box-shadow .15s ease, transform .15s ease; }
    button.tq-tb-cifra:hover, a.tq-tb-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--tb-acento) 45%, transparent), var(--tb-sombra); }
    button.tq-tb-cifra:focus-visible { outline: 2px solid var(--tb-acento); outline-offset: 2px; }
    /* El periodo: control segmentado. */
    .tq-tb-seg { display: inline-flex; gap: 2px; padding: 3px; border-radius: 999px; background: color-mix(in oklab, var(--gray-400) 16%, transparent); }
    .tq-tb-seg button { border: 0; background: none; font: inherit; font-size: 13px; padding: 5px 14px; border-radius: 999px; color: var(--tb-suave); cursor: pointer; }
    .tq-tb-seg button[aria-pressed="true"] { background: var(--tb-sup); color: var(--tb-acento); font-weight: 600; box-shadow: 0 1px 3px rgb(0 0 0 / .08); }
    /* Tablas: una sola línea bajo el encabezado, sin rayas entre filas. */
    .tq-tb-tabla { width: 100%; font-size: 13px; border-collapse: collapse; font-variant-numeric: tabular-nums; }
    .tq-tb-tabla th { text-align: start; font-weight: 500; color: var(--tb-suave); font-size: 12px; padding: 0 4px 8px; border-bottom: 1px solid var(--tb-linea); }
    .tq-tb-tabla td { padding: 9px 4px 0; }
    @media (prefers-reduced-motion: reduce) { button.tq-tb-cifra { transition: none; } }
</style>
@endonce
