{{--
    Observación 22.2 (MV-194): «la hoja», el estilo de papel de Contratos y Subcontratos (no se usa en otras pantallas).
    Una hoja con bordes casi rectos, un gris un poco más claro que las demás tarjetas, sombra de papel y la esquina de
    arriba a la derecha doblada; arriba un membrete separado por una línea punteada, con el código en letra de documento
    y las cintas de avisos (pieza única de MV-174) cruzando su mitad derecha como un sello; al pie, la línea de firma.

    Uso (se incluye una vez por página; las clases no chocan con nada):
        @include('nucleo::filament.hoja.estilos')
        <div class="tq-hoja-sombra">                       ← lleva la sombra (la hoja recorta sus esquinas)
          <article class="tq-hoja" data-doblez="uno|tres" data-tam="tarjeta|grande">
            <span class="tq-hoja-pliegue" data-esquina="arriba-der"></span>   (y abajo-der, abajo-izq con data-doblez="tres")
            <header class="tq-hoja-membrete">
              <div class="tq-hoja-codigo">CONTR-2026-0003</div>
              <div class="tq-hoja-suave">Contrato N.° …</div>
              <div class="tq-hoja-estado" data-color="success">Vigente</div>   (color: gray, success, info, primary, danger, warning)
              <span class="tq-hoja-sello">@include('nucleo::filament.cintas', ['avisos' => $avisos])</span>
            </header>
            <div class="tq-hoja-cuerpo"> … <div class="tq-hoja-firma"><span class="tq-hoja-linea-firma">Firmado el 02/09/2026</span> …</div></div>
          </article>
        </div>
    `data-doblez="tres"` dobla arriba a la derecha, abajo a la derecha y abajo a la izquierda (la hoja engrapada de
    Subcontratos); `data-tam="grande"` es la hoja de la ficha en la ventana al centro (esquinas y letra más grandes).
--}}
@once
    <style>
        .tq-hoja-sombra { --tq-hoja-papel: #FCFBF8; --tq-hoja-pliegue: #DEDAD2; --tq-hoja-borde: rgb(60 52 40 / .16); --tq-hoja-texto: #26231F; --tq-hoja-suave: #6B665E;
            --tq-hoja-punteada: rgb(60 52 40 / .28); --tq-hoja-sombra: drop-shadow(0 1px 1px rgb(40 30 20 / .10)) drop-shadow(0 6px 14px rgb(40 30 20 / .12));
            --tq-hoja-serif: Fraunces, 'Iowan Old Style', 'Palatino Linotype', Georgia, 'DejaVu Serif', serif;
            position: relative; filter: var(--tq-hoja-sombra); transition: filter .15s ease, transform .15s ease; min-width: 0; }
        .dark .tq-hoja-sombra { --tq-hoja-papel: color-mix(in oklab, var(--tq-superficie-elevada, #3A3731) 86%, white); --tq-hoja-pliegue: color-mix(in oklab, var(--tq-superficie-elevada, #3A3731) 68%, white);
            --tq-hoja-borde: rgb(255 255 255 / .08); --tq-hoja-texto: #F4F4F5; --tq-hoja-suave: #B4B4BB; --tq-hoja-punteada: rgb(255 255 255 / .22);
            --tq-hoja-sombra: drop-shadow(0 2px 2px rgb(0 0 0 / .30)) drop-shadow(0 8px 18px rgb(0 0 0 / .35)); }
        .tq-hoja-sombra:has(> .tq-hoja[role="button"]:hover) { filter: var(--tq-hoja-sombra) drop-shadow(0 0 1.5px color-mix(in oklab, var(--primary-600) 55%, transparent)); transform: translateY(-1px); }
        .tq-hoja-sombra:has(> .tq-hoja:focus-visible) { filter: var(--tq-hoja-sombra) drop-shadow(0 0 2px var(--primary-600)) drop-shadow(0 0 1px var(--primary-600)); }
        .tq-hoja { --tq-doblez: 30px; position: relative; display: flex; flex-direction: column; background: var(--tq-hoja-papel); color: var(--tq-hoja-texto); border-radius: 6px;
            clip-path: polygon(0 0, calc(100% - var(--tq-doblez)) 0, 100% var(--tq-doblez), 100% 100%, 0 100%); text-align: left; outline: none; }
        .tq-hoja[data-tam="grande"] { --tq-doblez: 36px; border-radius: 8px; }
        .tq-hoja[data-doblez="tres"] { clip-path: polygon(0 0, calc(100% - var(--tq-doblez)) 0, 100% var(--tq-doblez), 100% calc(100% - var(--tq-doblez)), calc(100% - var(--tq-doblez)) 100%,
            var(--tq-doblez) 100%, 0 calc(100% - var(--tq-doblez))); }
        .tq-hoja[role="button"] { cursor: pointer; }
        .tq-hoja-pliegue { position: absolute; z-index: 3; width: var(--tq-doblez); height: var(--tq-doblez); pointer-events: none; }
        .tq-hoja-pliegue[data-esquina="arriba-der"] { right: 0; top: 0; background: linear-gradient(225deg, transparent 50%, var(--tq-hoja-pliegue) 50%); }
        .tq-hoja-pliegue[data-esquina="abajo-der"] { right: 0; bottom: 0; background: linear-gradient(315deg, transparent 50%, var(--tq-hoja-pliegue) 50%); }
        .tq-hoja-pliegue[data-esquina="abajo-izq"] { left: 0; bottom: 0; background: linear-gradient(45deg, transparent 50%, var(--tq-hoja-pliegue) 50%); }
        .tq-hoja-membrete { position: relative; padding: 16px 44px 14px 18px; border-bottom: 1px dashed var(--tq-hoja-punteada); overflow: hidden; min-height: 84px; }
        .tq-hoja[data-tam="grande"] .tq-hoja-membrete { padding: 30px 56px 18px 32px; min-height: 120px; }
        .tq-hoja-membrete > :not(.tq-hoja-sello) { position: relative; z-index: 2; }
        .tq-hoja-codigo { font-family: var(--tq-hoja-serif); font-size: 16px; font-weight: 600; letter-spacing: .04em; line-height: 1.25; }
        .tq-hoja[data-tam="grande"] .tq-hoja-codigo { font-size: 30px; }
        .tq-hoja-suave { color: var(--tq-hoja-suave); }
        .tq-hoja-membrete .tq-hoja-suave { font-size: 11px; margin-top: 3px; }
        .tq-hoja[data-tam="grande"] .tq-hoja-membrete .tq-hoja-suave { font-size: 12.5px; margin-top: 4px; }
        .tq-hoja-estado { font-size: 11px; font-weight: 600; margin-top: 3px; color: var(--gray-600); }
        .tq-hoja-estado[data-color="success"] { color: var(--success-700); }
        .tq-hoja-estado[data-color="info"] { color: var(--info-700); }
        .tq-hoja-estado[data-color="primary"] { color: var(--primary-700); }
        .tq-hoja-estado[data-color="danger"] { color: var(--danger-700); }
        .tq-hoja-estado[data-color="warning"] { color: var(--warning-700); }
        .dark .tq-hoja-estado { color: var(--gray-300); }
        .dark .tq-hoja-estado[data-color="success"] { color: var(--success-300); }
        .dark .tq-hoja-estado[data-color="info"] { color: var(--info-300); }
        .dark .tq-hoja-estado[data-color="primary"] { color: var(--primary-300); }
        .dark .tq-hoja-estado[data-color="danger"] { color: var(--danger-300); }
        .dark .tq-hoja-estado[data-color="warning"] { color: var(--warning-300); }
        /* El sello: las cintas cruzan la mitad derecha del membrete, sin tapar el código. */
        .tq-hoja-sello { position: absolute; left: 48%; right: 0; top: 0; bottom: 0; overflow: hidden; pointer-events: none; z-index: 1; }
        .tq-hoja[data-tam="grande"] .tq-hoja-sello { left: 52%; }
        /* En la tarjeta el sello es angosto: las cintas, como en el lienzo (12 px una sola, 10 px dos o tres). */
        .tq-hoja:not([data-tam="grande"]) .tq-hoja-sello .tq-cinta { font-size: 10px !important; padding: 3px 0 !important; letter-spacing: .08em; }
        .tq-hoja:not([data-tam="grande"]) .tq-hoja-sello .tq-cinta:only-child { font-size: 12px !important; padding: 5px 0 !important; }
        .tq-hoja-cuerpo { display: flex; flex-direction: column; gap: 10px; padding: 14px 18px 16px; flex: 1; }
        .tq-hoja[data-tam="grande"] .tq-hoja-cuerpo { gap: 22px; padding: 22px 32px 40px; }
        .tq-hoja-firma { display: flex; justify-content: space-between; align-items: flex-end; gap: 10px; padding-top: 6px; margin-top: auto; font-size: 11px; }
        .tq-hoja-linea-firma { border-top: 1px solid var(--tq-hoja-suave); padding-top: 4px; color: var(--tq-hoja-suave); min-width: 130px; }
        .tq-hoja[data-tam="grande"] .tq-hoja-firma { font-size: 12.5px; }
        .tq-hoja[data-tam="grande"] .tq-hoja-linea-firma { min-width: 220px; }
        @media (prefers-reduced-motion: reduce) { .tq-hoja-sombra { transition: none; transform: none !important; } }
        html.tq-sin-animaciones .tq-hoja-sombra { transition: none; transform: none !important; }
    </style>
@endonce
