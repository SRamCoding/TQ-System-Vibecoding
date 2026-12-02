{{-- Observación 10.4 (MV-111): la base de las páginas públicas de soporte (QR, portal, encuesta). --}}
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>{{ $titulo }} · Techquk</title>
<style>
    :root { --fondo: #F7F5F0; --tinta: #1F2328; --suave: #5F5B53; --borde: #E5E0D6; --caja: #fff; --marca: #0E8FAE; }
    @media (prefers-color-scheme: dark) { :root { --fondo: #1E1D1B; --tinta: #ECEDEF; --suave: #A8ADB4; --borde: #45413A; --caja: #2B2925; } }
    body { margin: 0; font-family: Inter, system-ui, sans-serif; background: var(--fondo); color: var(--tinta); }
    main { max-width: 34rem; margin: 0 auto; padding: 2rem 1rem 3rem; }
    .marca { display: flex; align-items: center; gap: .6rem; margin-bottom: 1.2rem; font-weight: 600; } .marca b { display: inline-grid; place-items: center; width: 2rem; height: 2rem; border-radius: 8px; background: var(--marca); color: #fff; }
    h1 { font-size: 1.3rem; margin: 0 0 .3rem; } p, .suave { color: var(--suave); } .caja { background: var(--caja); border: 1px solid var(--borde); border-radius: 14px; padding: 1rem; margin-bottom: .9rem; }
    label { display: block; font-size: .85rem; font-weight: 600; margin: .9rem 0 .3rem; }
    input, textarea { width: 100%; box-sizing: border-box; border: 1px solid var(--borde); border-radius: 10px; padding: .65rem .8rem; font: inherit; background: var(--caja); color: inherit; }
    button, .boton { display: inline-block; margin-top: 1.1rem; padding: .7rem 1.4rem; border: 0; border-radius: 10px; background: var(--marca); color: #fff; font: 600 1rem inherit; cursor: pointer; text-decoration: none; }
    .ok { background: #E5F3EA; color: #2F7D4F; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; } .err { background: #FBE9E7; color: #B0423A; padding: .8rem 1rem; border-radius: 12px; margin-bottom: 1rem; }
    .fila { display: flex; justify-content: space-between; gap: .8rem; padding: .45rem 0; border-bottom: 1px solid var(--borde); font-size: .92rem; } .fila:last-child { border-bottom: 0; }
    .trampa { position: absolute; left: -5000px; }
</style></head>
<body><main>
    <div class="marca"><b>T</b> TECHQUK · Soporte</div>
    {!! $contenido !!}
</main></body></html>
