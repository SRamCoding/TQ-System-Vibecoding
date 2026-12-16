{{--
    Tanda 24 (MV-207 en adelante): el armazón común de las portadas con filtros a la izquierda (Marketing, Acuerdos de
    precio, Almacén › Stock y Movimientos): columna de filtros (menú de vistas, periodo, opciones de una o varias),
    franja única de resumen con una cifra en grande, y la barra del buscador y el orden. Claro y oscuro. El color de lo
    elegido es `--pf-acento`: el de la franja, salvo que la pantalla ponga otro.
--}}
<style>
    .tq-pf { --pf-acento: var(--primary-600); --pf-acento-texto: var(--primary-700); --pf-sup: var(--tq-superficie-elevada, #fff); --pf-borde: var(--tq-borde, rgb(9 9 11 / .09)); --pf-suave: var(--tq-texto-suave, var(--gray-500)); --pf-fondo: color-mix(in oklab, var(--gray-500) 10%, transparent);
        --pf-verde: #166534; --pf-verde-fondo: #E7F6EC; --pf-coral: #B4352B; --pf-coral-fondo: #FDECEA; --pf-ambar: var(--tq-ambar, #B45309); --pf-ambar-fondo: color-mix(in oklab, #F59E0B 16%, transparent); --pf-turquesa: #0E7490;
        display: grid; grid-template-columns: 15rem minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    .dark .tq-pf { --pf-acento: var(--primary-400); --pf-acento-texto: var(--primary-300); --pf-sup: var(--tq-superficie-elevada, #3B3832); --pf-borde: var(--tq-borde, rgb(255 255 255 / .1)); --pf-suave: var(--tq-texto-suave, #A8ADB4);
        --pf-verde: #86EFAC; --pf-verde-fondo: rgb(22 101 52 / .35); --pf-coral: #FCA5A5; --pf-coral-fondo: rgb(180 53 43 / .25); --pf-turquesa: #67E8F9; }
    @media (max-width: 1023px) { .tq-pf { grid-template-columns: minmax(0, 1fr); } }
    .tq-pf-suave { color: var(--pf-suave); }
    .tq-pf-lado { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
    @media (min-width: 1024px) { .tq-pf-lado { position: sticky; top: var(--tq-techo, 5rem); } }
    .tq-pf-centro { display: flex; flex-direction: column; gap: 16px; min-width: 0; }
    .tq-pf-caja { background: var(--pf-sup); border: 1px solid var(--pf-borde); border-radius: 12px; box-shadow: 0 1px 2px rgb(9 9 11 / .05); }
    .tq-pf-filtros { padding: 14px; display: flex; flex-direction: column; gap: 16px; }
    .tq-pf-filtros h3 { margin-bottom: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--pf-suave); }
    .tq-pf-op { all: unset; box-sizing: border-box; display: flex; width: 100%; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 8px; font-size: 13px; line-height: 1.35; cursor: pointer; min-width: 0; }
    .tq-pf-op:hover { background: color-mix(in oklab, var(--pf-acento) 7%, transparent); }
    .tq-pf-op[aria-pressed="true"], .tq-pf-op[aria-selected="true"] { background: color-mix(in oklab, var(--pf-acento) 12%, transparent); color: var(--pf-acento-texto); font-weight: 600; }
    .tq-pf-op:focus-visible { outline: 2px solid var(--pf-acento); outline-offset: 1px; }
    .tq-pf-op.tq-cero { color: var(--gray-400); }
    .tq-pf-op > input { flex: none; }
    .tq-pf-op .t { min-width: 0; flex: 1; overflow-wrap: anywhere; }
    .tq-pf-op .t small { display: block; font-size: 12px; font-weight: 400; color: var(--pf-suave); font-variant-numeric: tabular-nums; }
    .tq-pf-op .n { margin-inline-start: auto; font-size: 12px; font-weight: 400; font-variant-numeric: tabular-nums; color: var(--pf-suave); }
    .tq-pf-op .p { width: 8px; height: 8px; border-radius: 50%; flex: none; background: var(--gray-400); }
    .tq-pf-vistas { padding: 8px; }
    .tq-pf-vistas .tq-pf-op { padding: 9px 10px; gap: 10px; font-size: 14px; }
    .tq-pf-vistas .n { background: var(--pf-fondo); border-radius: 99px; padding: 0 7px; }
    .tq-pf-vistas .i { width: 30px; height: 30px; border-radius: 8px; display: grid; place-items: center; flex: none; background: var(--pf-fondo); color: var(--pf-suave); }
    .tq-pf-vistas [aria-selected="true"] .i { background: var(--pf-acento); color: #fff; }
    .dark .tq-pf-vistas [aria-selected="true"] .i { color: #1F1D1A; }
    .tq-pf-seg { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); gap: 3px; padding: 3px; border-radius: 9px; background: var(--pf-fondo); }
    .tq-pf-seg button { all: unset; box-sizing: border-box; text-align: center; padding: 6px 4px; border-radius: 7px; font-size: 12px; font-weight: 500; color: var(--pf-suave); cursor: pointer; white-space: nowrap; }
    .tq-pf-seg button[aria-checked="true"] { background: var(--pf-sup); color: var(--tq-texto, var(--gray-950)); font-weight: 600; box-shadow: 0 1px 2px rgb(9 9 11 / .12); }
    .dark .tq-pf-seg button[aria-checked="true"] { color: #fff; }
    .tq-pf-seg button:focus-visible { outline: 2px solid var(--pf-acento); }
    /* La franja única de resumen: una cifra en grande con su frase y las demás, chicas. */
    .tq-pf-resumen { display: flex; flex-wrap: wrap; gap: 16px 24px; align-items: center; padding: 18px 20px; border-radius: 14px; }
    .tq-pf-resumen button { all: unset; box-sizing: border-box; cursor: pointer; border-radius: 10px; }
    .tq-pf-resumen button:hover { box-shadow: 0 0 0 5px color-mix(in oklab, var(--pf-acento) 8%, transparent); background-color: color-mix(in oklab, var(--pf-acento) 8%, transparent); }
    .tq-pf-resumen button:focus-visible { outline: 2px solid var(--pf-acento); outline-offset: 4px; }
    .tq-pf-resumen .grande { display: flex; align-items: center; gap: 16px; flex: 1 1 320px; min-width: 0; }
    .tq-pf-resumen .grande .v { flex: none; padding: 10px 16px; border-radius: 12px; font-size: 34px; line-height: 1.3; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; white-space: nowrap; background: var(--pf-fondo); color: var(--pf-suave); }
    .tq-pf-resumen .grande .v.largo { font-size: 26px; }
    .tq-pf-resumen .grande .v[data-tono="verde"] { background: var(--pf-verde-fondo); color: var(--pf-verde); }
    .tq-pf-resumen .grande .v[data-tono="coral"] { background: var(--pf-coral-fondo); color: var(--pf-coral); }
    .tq-pf-resumen .grande small { display: block; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pf-suave); }
    .tq-pf-resumen .grande .f { font-size: 16px; font-weight: 600; line-height: 1.3; }
    .tq-pf-resumen .chicas { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 14px 18px; flex: 1 1 440px; }
    .tq-pf-resumen .chicas small, .tq-pf-resumen .chicas em { display: block; font-size: 12px; font-style: normal; color: var(--pf-suave); }
    .tq-pf-resumen .chicas b { display: block; font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tq-pf-barra { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .tq-pf-barra > :first-child { flex: 1 1 16rem; }
    .tq-pf-tres { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 16px; align-items: start; }
    @media (min-width: 1280px) { .tq-pf-tres { grid-template-columns: repeat(3, minmax(0, 1fr)); } } /* MV-221: tres filas de tres */
    .tq-pf-pastilla { font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 99px; white-space: nowrap; background: var(--pf-fondo); color: var(--pf-suave); }
    .tq-pf-pastilla[data-tono="verde"] { background: var(--pf-verde-fondo); color: var(--pf-verde); }
    .tq-pf-pastilla[data-tono="coral"] { background: var(--pf-coral-fondo); color: var(--pf-coral); }
    .tq-pf-pastilla[data-tono="ambar"] { background: var(--pf-ambar-fondo); color: var(--pf-ambar); }
    .tq-pf-pastilla[data-tono="franja"] { background: color-mix(in oklab, var(--pf-acento) 13%, transparent); color: var(--pf-acento-texto); }
    .tq-pf-pastilla[data-tono="azul"] { background: #E8EEFC; color: #1E3A8A; }
    .dark .tq-pf-pastilla[data-tono="azul"] { background: #2A3150; color: #B7C5FF; }
    .tq-pf-vacio { padding: 2.5rem 1rem; text-align: center; color: var(--pf-suave); font-size: 14px; }
</style>
