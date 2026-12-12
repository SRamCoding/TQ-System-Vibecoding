{{--
    Observación 21.8 (MV-185): el estilo de la tarjeta de saldo y de su panel (presupuesto de la empresa y partidas de
    control de un proyecto). Va dentro de `.tq-g` (nucleo::filament.gerencia.estilos): usa sus colores. El azul es el
    acento de la franja (`--g-acento`); el rojo, solo lo que se pasó.
--}}
<style>
    .tq-sd-tarjeta { text-align: center; font: inherit; color: inherit; background: var(--g-sup); border: 0; border-radius: 16px; padding: 20px 18px 18px; display: flex; flex-direction: column; align-items: center; gap: 0; cursor: pointer; box-shadow: var(--g-sombra); min-width: 0; }
    .tq-sd-tarjeta:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--g-acento) 45%, transparent), var(--g-sombra); }
    .tq-sd-ico { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; flex: none; color: var(--g-acento); background: color-mix(in oklab, var(--g-acento) 12%, transparent); }
    .tq-sd-tarjeta .tq-sd-ico { margin-bottom: 10px; }
    .tq-sd-nombre { font-weight: 600; font-size: 14.5px; line-height: 1.3; max-width: 100%; }
    .tq-sd-nombre small { font-weight: 500; color: var(--g-suave); font-size: 12px; }
    .tq-sd-sub { font-size: 12px; color: var(--g-suave); margin-top: 2px; padding-bottom: 12px; border-bottom: 1px solid var(--g-borde); align-self: stretch; }
    .tq-sd-pct { margin-top: 12px; font-size: 26px; font-weight: 600; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .tq-sd-pct small { font-size: 12px; font-weight: 500; color: var(--g-suave); margin-left: 4px; }
    .tq-sd-linea { margin-top: 6px; font-size: 12.5px; }
    .tq-sd-linea b { font-weight: 600; color: var(--g-acento); }
    .tq-sd-linea span { color: var(--g-suave); }
    [data-estado="paso"] .tq-sd-pct, [data-estado="paso"] .tq-sd-linea b { color: var(--g-coral); }
    /* El panel */
    .tq-sd-cab { display: flex; gap: 14px; align-items: flex-start; }
    .tq-sd-cab .tq-sd-ico { width: 48px; height: 48px; border-radius: 14px; }
    .tq-sd-cab small { display: block; color: var(--g-suave); font-size: 12px; }
    .tq-sd-cab h3 { margin: 0; font-size: 19px; font-weight: 600; line-height: 1.25; }
    .tq-sd-frase { margin: 6px 0 0; font-size: 13.5px; color: var(--g-acento); }
    .tq-sd-frase[data-estado="paso"] { color: var(--g-coral); }
    .tq-sd-cifras { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .tq-sd-cifra { background: var(--g-sup2); border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .tq-sd-cifra span { font-size: 12px; color: var(--g-suave); }
    .tq-sd-cifra b { font-size: 17px; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-sd-cifra small { font-size: 11.5px; color: var(--g-suave); }
    .tq-sd-cifra[data-estado="paso"] { background: var(--g-coral-fondo); }
    .tq-sd-cifra[data-estado="paso"] b { color: var(--g-coral); }
    .tq-sd-cifra[data-estado="queda"] b { color: var(--g-acento); }
    .tq-sd-sec { display: flex; flex-direction: column; gap: 8px; }
    .tq-sd-sec-cab { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; }
    .tq-sd-sec-cab button, .tq-sd-sec-cab a { font: inherit; font-size: 12.5px; color: var(--g-acento); background: none; border: 0; cursor: pointer; padding: 0; }
    .tq-sd-leyenda { display: flex; gap: 14px; font-size: 11.5px; color: var(--g-suave); }
    .tq-sd-leyenda i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
    .tq-sd-cols { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 6px; align-items: end; height: 150px; padding-top: 16px; }
    .tq-sd-col { position: relative; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; }
    .tq-sd-col .p { position: absolute; bottom: 18px; left: 2px; right: 2px; border: 1.5px solid color-mix(in oklab, var(--g-suave) 55%, transparent); border-radius: 5px 5px 2px 2px; }
    .tq-sd-col .g { position: absolute; bottom: 18px; left: 6px; right: 6px; background: var(--g-acento); border-radius: 4px 4px 2px 2px; min-height: 1px; }
    .tq-sd-col[data-pasa] .g { background: var(--g-coral); }
    .tq-sd-col[data-curso] .g { opacity: .5; }
    .tq-sd-col .k { position: absolute; font-size: 10px; font-weight: 600; color: var(--g-coral); white-space: nowrap; transform: translateY(-14px); }
    .tq-sd-col .m { font-size: 10.5px; color: var(--g-suave); height: 14px; }
    .tq-sd-nota { margin: 0; font-size: 12.5px; color: var(--g-suave); }
    .tq-sd-fila { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-top: 1px solid var(--g-borde); font-size: 13px; align-items: flex-start; }
    .tq-sd-fila small { display: block; color: var(--g-suave); font-size: 12px; margin-top: 2px; }
    .tq-sd-fila small a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
    .tq-sd-fila b { font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-sd-origen { display: inline-block; font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 999px; margin-left: 6px; color: var(--g-acento); background: color-mix(in oklab, var(--g-acento) 12%, transparent); vertical-align: 1px; }
    .tq-sd-sugerencias { display: flex; flex-direction: column; gap: 6px; }
    .tq-sd-sugerencia { text-align: left; font: inherit; font-size: 13px; color: inherit; display: flex; justify-content: space-between; gap: 10px; padding: 8px 12px; border-radius: 10px; border: 1px solid var(--g-borde); background: var(--g-sup); cursor: pointer; }
    .tq-sd-sugerencia[aria-pressed="true"] { border-color: var(--g-acento); background: color-mix(in oklab, var(--g-acento) 10%, var(--g-sup)); }
    .tq-sd-sugerencia b { color: var(--g-acento); font-variant-numeric: tabular-nums; }
</style>
