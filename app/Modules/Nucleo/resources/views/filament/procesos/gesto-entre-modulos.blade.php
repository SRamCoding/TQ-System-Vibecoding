{{--
    Cambiar de módulo según la barra lateral, sin tocarla. Una sola pieza para todos los procesos: los módulos, su orden,
    su ícono y su color salen de la barra (que arma el registro de procesos: BarraModulos pone `data-tq-fondo` y
    `data-tq-tinta`, el color de la franja de cada módulo), no se escriben aquí.

    Observación 26.8 (MV-248), que manda sobre 26.2 (MV-241, MV-246, MV-247) donde se cruzan:
    - De uno en uno: con el clic izquierdo presionado y la rueda o dos dedos en el touchpad, el módulo siguiente o
      anterior, uno por gesto (Sebastián: «que sea con clic izquierdo»). Si hubo desplazamiento, al soltar no queda
      texto seleccionado ni se activa lo que estaba bajo el cursor; un clic sin rueda sigue siendo un clic.
    - Arrastre vertical con el clic izquierdo (MV-254): en el touchpad, clic + dos dedos llega como arrastre; unos 60 px
      en vertical sobre fondos, encabezados o la barra lateral pasan un módulo (sin invertir) y dan la vuelta. Se
      escucha con pointermove (MV-255). Modo de prueba temporal: ?gestos=prueba muestra los eventos que llegan.
    - Con Alt, la ventana de módulos (como Alt+Tab): mantener Alt un instante, o girar la rueda o mover las flechas con
      Alt, muestra al centro, sobre la pantalla oscurecida, los íconos de los módulos en el color de su franja; el actual
      marcado. La rueda, los dos dedos o ← → mueven la marca; al soltar Alt se va al marcado; Esc cierra sin cambiar;
      clic en un ícono también lleva. Muchos módulos: pasan a dos filas, nunca fuera de la pantalla. Alt solo y soltado
      rápido no hace nada (ni abre el menú del navegador).
    - El aviso al cambiar lleva el color de la franja del módulo y su ícono a la izquierda.
    Sigue de 26.2: sigue la mano (mano hacia abajo, módulo de abajo; solo el touchpad se invierte, con el respaldo de la
    preferencia `navegacion.gesto_touchpad`), da la vuelta, solo los módulos que la persona ve, y no actúa en campos,
    con una ventana o un panel abiertos ni sobre algo que se desplaza por su cuenta. Ctrl + rueda sigue siendo el zoom.
--}}
<style>
    .tq-gesto-modulo { position: fixed; left: 50%; top: 45%; z-index: 60; transform: translate(-50%, -50%); display: flex; align-items: center; gap: 12px; padding: 12px 22px 12px 16px; border-radius: 14px; font-size: 18px; font-weight: 700; color: var(--t, #fff); background: var(--f, rgb(1 0 111 / .9)); box-shadow: 0 12px 40px rgb(9 9 11 / .28); pointer-events: none; animation: tq-gesto-modulo 900ms ease forwards; }
    .tq-gesto-modulo svg { width: 26px; height: 26px; flex: none; color: inherit; }
    @keyframes tq-gesto-modulo { 0% { opacity: 0; transform: translate(-50%, -40%) } 15%, 70% { opacity: 1; transform: translate(-50%, -50%) } 100% { opacity: 0; transform: translate(-50%, -55%) } }
    @media (prefers-reduced-motion: reduce) { .tq-gesto-modulo { animation-duration: 1ms; animation-delay: 700ms; } }
    html.tq-sin-seleccion, html.tq-sin-seleccion * { user-select: none !important; cursor: grabbing; }
    /* La ventana de módulos (MV-250, lienzos modulos-alt/VentanaModulos y VentanaModulosClaro): vidrio sobre la página
       difuminada, islas por franja, el elegido abajo en grande. Los colores de cada franja llegan como variables
       (--fc el tono claro, --ff el fuerte, --ft el tinte claro), del registro de procesos. */
    .tq-alt-fondo { position: fixed; inset: 0; z-index: 70; display: grid; place-items: center; padding: 16px; backdrop-filter: blur(6px);
        background: radial-gradient(ellipse at 50% 55%, rgb(1 0 111 / .35), rgb(9 9 11 / .55) 70%);
        --tx: #fff; --tx-medio: rgb(255 255 255 / .75); --tx-suave: rgb(255 255 255 / .6); --panel: rgb(18 20 46 / .78); --panel-borde: rgb(255 255 255 / .14);
        --panel-sombra: 0 40px 100px rgb(0 0 0 / .45), inset 0 1px 0 rgb(255 255 255 / .12); --chip: rgb(255 255 255 / .08); --linea: rgb(255 255 255 / .1); --tecla: rgb(255 255 255 / .25);
        --cuadro: rgb(255 255 255 / .07); --cuadro-sombra: inset 0 1px 0 rgb(255 255 255 / .08); --punto: #fff; --punto-brillo: 0 0 8px #fff; }
    .tq-alt-fondo[data-modo="claro"] { background: radial-gradient(ellipse at 50% 55%, rgb(255 255 255 / .25), rgb(9 9 11 / .28) 75%);
        --tx: #18181B; --tx-medio: #374151; --tx-suave: #5B6170; --panel: rgb(255 255 255 / .88); --panel-borde: rgb(9 9 11 / .08);
        --panel-sombra: 0 40px 100px rgb(1 0 111 / .22), inset 0 1px 0 #fff; --chip: rgb(9 9 11 / .05); --linea: rgb(9 9 11 / .08); --tecla: rgb(9 9 11 / .2);
        --cuadro: #fff; --cuadro-sombra: 0 1px 3px rgb(9 9 11 / .10); --punto: #18181B; --punto-brillo: none; }
    .tq-alt { width: min(100%, 1320px); max-height: calc(100vh - 32px); overflow: auto; box-sizing: border-box; border-radius: 30px; padding: 22px 26px 20px; display: flex; flex-direction: column; gap: 18px;
        font-family: Inter, system-ui, sans-serif; color: var(--tx); background: var(--panel); border: 1px solid var(--panel-borde); box-shadow: var(--panel-sombra); backdrop-filter: blur(22px);
        animation: tq-alt-entra .28s cubic-bezier(.2, .8, .2, 1); }
    @keyframes tq-alt-entra { from { opacity: 0; transform: scale(.94) translateY(8px) } to { opacity: 1; transform: none } }
    .tq-alt-cab { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 12px; color: var(--tx-suave); }
    .tq-alt-cab b { font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }
    .tq-alt-cab .chip { margin-inline-start: auto; display: inline-flex; align-items: center; gap: 7px; color: var(--tx-medio); background: var(--chip); border-radius: 99px; padding: 4px 11px; }
    .tq-alt-cab .chip i { width: 7px; height: 7px; border-radius: 50%; background: var(--fc, #5ED3E8); box-shadow: 0 0 8px var(--fc, #5ED3E8); animation: tq-alt-late 1.8s ease-in-out infinite; }
    .tq-alt-fondo[data-modo="claro"] .tq-alt-cab .chip i { background: var(--ff); box-shadow: 0 0 8px var(--ff); }
    .tq-alt-islas { display: flex; flex-wrap: wrap; gap: 12px; align-items: stretch; justify-content: center; }
    .tq-alt-isla { display: flex; flex-direction: column; gap: 10px; border-radius: 20px; padding: 10px 10px 12px;
        background: color-mix(in oklch, var(--fc) 10%, transparent); border: 1px solid color-mix(in oklch, var(--fc) 22%, transparent); --ac: var(--fc); }
    .tq-alt-fondo[data-modo="claro"] .tq-alt-isla { background: var(--ft); border-color: rgb(9 9 11 / .06); --ac: var(--ff); }
    .tq-alt-isla .et { display: flex; align-items: center; gap: 7px; font-size: 10.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--ac); padding: 0 4px; }
    .tq-alt-isla .et i { width: 6px; height: 6px; border-radius: 50%; background: var(--ac); box-shadow: 0 0 8px var(--ac); }
    .tq-alt-isla .mods { display: flex; gap: 6px; flex-wrap: wrap; }
    .tq-alt-m { all: unset; box-sizing: border-box; position: relative; width: 76px; display: flex; flex-direction: column; align-items: center; padding: 4px 0 0; cursor: pointer; opacity: .82;
        transition: transform .22s cubic-bezier(.2, .8, .2, 1), opacity .22s ease; }
    .tq-alt-m .c { position: relative; width: 64px; height: 64px; border-radius: 19px; display: grid; place-items: center; color: var(--ac); background: var(--cuadro); box-shadow: var(--cuadro-sombra);
        transition: background .22s ease, box-shadow .22s ease; }
    .tq-alt-m .c > span { display: grid; place-items: center; }
    .tq-alt-m svg { width: 32px; height: 32px; }
    .tq-alt-m .pt { width: 6px; height: 6px; border-radius: 50%; margin-top: 7px; }
    .tq-alt-m[data-actual] .pt { background: var(--punto); box-shadow: var(--punto-brillo); }
    .tq-alt-m:focus-visible .c { outline: 2px solid var(--ac); outline-offset: 3px; }
    /* El elegido: se levanta y flota, degradado de su color con aro blanco y resplandor que late, un anillo que se
       expande y su dibujo da un saltito con giro. Igual en claro y en oscuro. */
    .tq-alt-m[aria-current="true"] { opacity: 1; transform: translateY(-6px) scale(1.14); animation: tq-alt-flota 2.4s ease-in-out infinite; }
    .tq-alt-m[aria-current="true"] .c { color: #fff; background: linear-gradient(160deg, var(--fc) -40%, var(--ff) 70%);
        box-shadow: 0 0 0 2px rgb(255 255 255 / .85), 0 10px 30px var(--ff), 0 0 40px var(--ff); animation: tq-alt-late 1.8s ease-in-out infinite; }
    .tq-alt-m[aria-current="true"] .c::after { content: ""; position: absolute; inset: -4px; border-radius: 23px; border: 2px solid var(--ac); animation: tq-alt-anillo 1.8s ease-out infinite; }
    .tq-alt-m .c > span.salta { animation: tq-alt-salta .5s cubic-bezier(.3, 1.6, .5, 1); }
    @keyframes tq-alt-flota { 0%, 100% { transform: translateY(-6px) scale(1.14) } 50% { transform: translateY(-11px) scale(1.16) } }
    @keyframes tq-alt-late { 0%, 100% { filter: brightness(1) } 50% { filter: brightness(1.18) } }
    @keyframes tq-alt-anillo { 0% { opacity: .7; transform: scale(1) } 100% { opacity: 0; transform: scale(1.35) } }
    @keyframes tq-alt-salta { 0% { transform: rotate(0) scale(.8) } 45% { transform: rotate(-10deg) scale(1.12) } 70% { transform: rotate(6deg) } 100% { transform: rotate(0) scale(1) } }
    .tq-alt-pie { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; border-top: 1px solid var(--linea); padding-top: 16px; }
    .tq-alt-pie .g { width: 52px; height: 52px; border-radius: 15px; display: grid; place-items: center; flex: none; color: #fff;
        background: linear-gradient(160deg, var(--fc) -40%, var(--ff) 70%); box-shadow: 0 0 24px var(--ff); animation: tq-alt-late 1.8s ease-in-out infinite; }
    .tq-alt-pie .g svg { width: 28px; height: 28px; }
    .tq-alt-pie .d { flex: 1; min-width: 220px; }
    .tq-alt-pie .d b { font-size: 24px; font-weight: 700; letter-spacing: -.01em; margin-inline-end: 10px; }
    .tq-alt-pie .d em { font-style: normal; font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--ac); }
    .tq-alt-pie .d p { margin: 2px 0 0; font-size: 14px; color: var(--tx-medio); }
    .tq-alt-pie .u { display: flex; flex-direction: column; gap: 6px; align-items: flex-end; font-size: 12px; color: var(--tx-suave); }
    .tq-alt-pie kbd { font: inherit; font-weight: 600; color: var(--tx); border: 1px solid var(--tecla); border-bottom-width: 2px; border-radius: 6px; padding: 0 6px; }
    @media (prefers-reduced-motion: reduce) {
        .tq-alt, .tq-alt-m, .tq-alt-m .c, .tq-alt-m .c::after, .tq-alt-m .c > span.salta, .tq-alt-pie .g, .tq-alt-cab .chip i { animation: none !important; transition: none !important; }
        .tq-alt-m[aria-current="true"] .c::after { display: none; }
    }
</style>
<script type="application/json" data-tq-modulos-gesto>@json(\App\Modules\Nucleo\Navegacion\ModulosDelGesto::para(auth()->user()))</script>
<script>
    window.tqGestoTouchpad = @js(auth()->check() ? app(\App\Modules\Nucleo\Services\PreferenciasUsuarioService::class)->opcion(auth()->user(), 'navegacion.gesto_touchpad') : 'dedos');
    (() => {
        if (window.tqGestoEntreModulos) return
        window.tqGestoEntreModulos = true

        const UMBRAL = 60 // px acumulados para un paso
        const ESPERA = 700 // ms después de un cambio de módulo sin aceptar otro (de uno en uno)
        const PAUSA_FIN = 220 // ms sin eventos de la rueda = el gesto terminó
        const ALT_INSTANTE = 300 // ms con Alt mantenido para mostrar la ventana de módulos

        const enCampo = (el) => !! el?.closest?.('input, textarea, select, [contenteditable=""], [contenteditable="true"], .ProseMirror')
        const hayVentana = () => !! document.querySelector('.fi-modal-open, .fi-modal-window:not([style*="display: none"]) .fi-modal-content')
        // Algo que se desplaza por su cuenta (no la página): una lista con su barra, un tablero, un panel.
        const desplazaSolo = (el) => {
            for (let n = el; n && n !== document.body && n !== document.documentElement && n.nodeType === 1; n = n.parentElement) {
                if (n.closest('.fi-main-sidebar')) return false
                if (n.scrollHeight > n.clientHeight + 1) {
                    const oy = getComputedStyle(n).overflowY
                    if (oy === 'auto' || oy === 'scroll') return true
                }
            }
            return false
        }
        // Los módulos de la persona, en el orden de la barra, con su nombre, ícono, descripción y franja (del registro de
        // procesos: ModulosDelGesto). Se leen de nuevo en cada pantalla.
        const datos = () => {
            try { return JSON.parse(document.querySelector('script[data-tq-modulos-gesto]')?.textContent || '{}') } catch { return {} }
        }
        const modulos = () => {
            const d = datos()
            const franjas = Object.fromEntries((d.franjas ?? []).map((f) => [f.clave, f]))
            return (d.modulos ?? []).map((m) => ({ ...m, f: franjas[m.franja] ?? {} }))
        }
        const nombreDe = (m) => m.nombre
        const iconoDe = (m) => {
            const t = document.createElement('template'); t.innerHTML = (m.icono ?? '').trim()
            const svg = t.content.querySelector('svg') ?? document.createElement('span')
            svg.removeAttribute('class'); svg.setAttribute('aria-hidden', 'true')
            return svg
        }
        const claveActual = () => document.querySelector('.fi-main-sidebar li[data-tq-barra].fi-active')?.dataset.modulo
        const actual = (lista) => { const c = claveActual(); return lista.findIndex((m) => m.clave === c) }
        // Da la vuelta (MV-246): del último al primero y del primero al último.
        const vecino = (i, hacia, n) => i < 0 ? (hacia > 0 ? 0 : n - 1) : (i + hacia + n) % n

        // ¿Touchpad o rueda? (MV-247) La rueda llega en líneas o en saltos grandes y parejos; el touchpad, en pasos chicos,
        // a veces con decimales o de lado. En Chrome, el touchpad cumple además wheelDeltaY = −3 × deltaY.
        const esTouchpad = (e) => {
            if (e.deltaMode !== 0) return false
            if (e.wheelDeltaY && e.wheelDeltaY === -3 * e.deltaY) return true
            const y = Math.abs(e.deltaY)
            return y < 50 || ! Number.isInteger(Math.round(y * 100) / 100) || Math.abs(e.deltaX) > 0
        }
        // Sigue la mano (MV-247): el touchpad con desplazamiento natural llega al revés de los dedos.
        const sentido = (pad) => pad && window.tqGestoTouchpad !== 'reves' ? -1 : 1
        const factorDe = (e) => e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? window.innerHeight : 1)

        // El aviso al cambiar (MV-248): fondo del color de la franja, su tinta y el ícono del módulo a la izquierda.
        const avisar = (m) => {
            document.querySelectorAll('.tq-gesto-modulo').forEach((el) => el.remove())
            const el = document.createElement('div')
            el.className = 'tq-gesto-modulo'; el.setAttribute('role', 'status')
            el.style.setProperty('--f', m.f.fondo ?? '')
            el.style.setProperty('--t', m.f.tinta ?? '#fff')
            const nombre = document.createElement('span'); nombre.textContent = nombreDe(m)
            el.append(iconoDe(m), nombre)
            document.body.appendChild(el)
            setTimeout(() => el.remove(), 1000)
        }

        // Ir a un módulo: la barra lateral lo marca, el aviso lo nombra y se abre su portada.
        const ir = (destino) => {
            if (destino.clave === claveActual()) return false
            document.querySelectorAll('.fi-main-sidebar li[data-tq-barra]').forEach((li) => li.classList.toggle('fi-active', li.dataset.modulo === destino.clave))
            avisar(destino)
            window.Livewire ? window.Livewire.navigate(destino.url) : (location.href = destino.url)
            return true
        }

        // ── De uno en uno: clic izquierdo presionado + rueda o pad ───────────────────────────────────────────────────
        let izquierdo = false // el botón izquierdo está presionado (y no empezó en un campo ni con una ventana abierta)
        let usado = false // durante esta presión se cambió de módulo: al soltar, ni selección ni clic
        let gesto = null // { y, pad, hecho, reloj }
        let quieto = 0
        let arrastre = null // { x, y, hecho, barra }: el arrastre vertical con el clic izquierdo

        // ¿El arrastre puede ser el gesto? No sobre texto que se puede seleccionar, un campo, un enlace, un botón, algo que
        // se arrastra o una barra de desplazamiento; sí sobre fondos, espacios vacíos, encabezados y la barra lateral.
        // Devuelve '' si el arrastre puede ser el gesto, o el porqué no (se ve en el modo de prueba).
        const porQueNoArrastre = (e) => {
            const t = e.target
            if (! t?.closest) return 'sin elemento'
            if (t.closest('.fi-main-sidebar')) return ''
            if (enCampo(t)) return 'empieza en un campo'
            if (t.closest('a[href]')) return 'empieza en un enlace'
            if (t.closest('button, [role="button"], label, summary')) return 'empieza en un botón'
            if (t.closest('[draggable="true"], [x-sort], [x-sortable], [wire\\:sortable], [data-sortable], .fi-ta-reorder-handle')) return 'empieza en algo que se arrastra'
            // Sobre la barra de desplazamiento de algo que se desplaza.
            if (t.clientWidth && (e.offsetX > t.clientWidth || e.offsetY > t.clientHeight)) return 'empieza en una barra de desplazamiento'
            // Sobre texto: el punto cae dentro de las letras de un texto que se puede seleccionar.
            const r = document.caretRangeFromPoint?.(e.clientX, e.clientY)
            const nodo = r?.startContainer
            if (nodo?.nodeType === 3 && nodo.textContent.trim() !== '') {
                const el = nodo.parentElement
                if (el && getComputedStyle(el).userSelect !== 'none') {
                    const rango = document.createRange(); rango.selectNodeContents(nodo)
                    if ([...rango.getClientRects()].some((c) => e.clientX >= c.left && e.clientX <= c.right && e.clientY >= c.top && e.clientY <= c.bottom)) return 'empieza sobre texto'
                }
            }
            return ''
        }

        // ── Modo de prueba (temporal, MV-255): con ?gestos=prueba, un recuadro en una esquina dice en vivo qué eventos
        // llegan y si el gesto se cumplió o por qué no. Se queda mientras dure la pestaña; ?gestos=no lo apaga.
        const prueba = () => {
            const q = new URLSearchParams(location.search).get('gestos')
            if (q === 'prueba') sessionStorage.setItem('tq-gestos-prueba', '1')
            if (q === 'no') sessionStorage.removeItem('tq-gestos-prueba')
            return sessionStorage.getItem('tq-gestos-prueba') === '1'
        }
        let lineas = []
        let ultimoMov = 0
        const anotar = (texto, importante = false) => {
            if (! prueba()) return
            let caja = document.getElementById('tq-gestos-prueba')
            if (! caja) {
                caja = document.createElement('div'); caja.id = 'tq-gestos-prueba'
                caja.style.cssText = 'position:fixed;right:12px;bottom:12px;z-index:90;width:430px;max-height:46vh;overflow:hidden;padding:10px 12px;border-radius:12px;background:rgb(9 9 11/.88);color:#e4e4e7;font:12px/1.45 ui-monospace,monospace;pointer-events:none;box-shadow:0 10px 30px rgb(0 0 0/.35)'
                document.body.appendChild(caja)
            }
            const hora = new Date().toLocaleTimeString('es-PE', { hour12: false }) + '.' + String(Date.now() % 1000).padStart(3, '0')
            lineas.unshift({ texto: hora + '  ' + texto, importante })
            lineas = lineas.slice(0, 22)
            caja.replaceChildren(...[{ texto: 'Modo de prueba de gestos · ?gestos=no para quitarlo', importante: false }, ...lineas].map((l, i) => {
                const d = document.createElement('div'); d.textContent = l.texto
                if (i === 0) d.style.cssText = 'color:#a1a1aa;margin-bottom:4px'
                if (l.importante) d.style.color = l.texto.includes('✔') ? '#86efac' : '#fcd34d'
                return d
            }))
        }
        const nombreDeEl = (t) => t?.nodeType === 1 ? t.tagName.toLowerCase() + (t.id ? '#' + t.id : '') + (typeof t.className === 'string' && t.className ? '.' + t.className.trim().split(/\s+/).slice(0, 2).join('.') : '') : '?'

        const soltar = () => { izquierdo = false; arrastre = null; document.documentElement.classList.remove('tq-sin-seleccion') }
        window.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return
            usado = false
            izquierdo = ! enCampo(e.target) && ! hayVentana() && ! e.target?.closest?.('.tq-alt-fondo')
        }, true)
        // Arrastre vertical con el botón izquierdo apretado (MV-254, MV-255): en el touchpad, clic + dos dedos llega así
        // (pointermove con el botón apretado), no como rueda. Unos 60 px en vertical, casi sin moverse de lado: un módulo
        // por arrastre, hacia abajo el de abajo, da la vuelta. Con el dedo en una pantalla táctil no cuenta (es desplazar).
        window.addEventListener('pointerdown', (e) => {
            anotar(`pointerdown  button=${e.button} buttons=${e.buttons} tipo=${e.pointerType} en ${nombreDeEl(e.target)}`)
            if (e.button !== 0 || e.pointerType === 'touch') { arrastre = null; return }
            let no = hayVentana() ? 'hay una ventana abierta' : (e.target?.closest?.('.tq-alt-fondo') ? 'en la ventana de módulos' : porQueNoArrastre(e))
            arrastre = no === '' ? { x: e.clientX, y: e.clientY, hecho: false, barra: !! e.target.closest('.fi-main-sidebar') } : null
            anotar(no === '' ? 'arrastre: puede contar (arrastra ~' + UMBRAL + ' px en vertical)' : 'arrastre: no cuenta, ' + no, true)
        }, true)
        window.addEventListener('pointermove', (e) => {
            if (prueba() && (e.buttons || Date.now() - ultimoMov > 400)) {
                const ahora = Date.now()
                if (ahora - ultimoMov > 60) {
                    ultimoMov = ahora
                    anotar(`pointermove  buttons=${e.buttons} tipo=${e.pointerType}` + (arrastre ? ` dy=${Math.round(e.clientY - arrastre.y)} dx=${Math.round(e.clientX - arrastre.x)}` : ''))
                }
            }
            if (arrastre === null || arrastre.hecho) return
            if (! (e.buttons & 1)) { anotar('arrastre: se soltó el botón antes de llegar', true); arrastre = null; return }
            const dy = e.clientY - arrastre.y
            const dx = Math.abs(e.clientX - arrastre.x)
            if (dx > 24 && dx > Math.abs(dy) / 2) { anotar(`arrastre: no cuenta, va de lado (dx=${Math.round(dx)}, dy=${Math.round(dy)})`, true); arrastre = null; return }
            if (Math.abs(dy) < UMBRAL || dx > Math.abs(dy) / 3) return
            arrastre.hecho = true
            usado = true
            window.getSelection()?.removeAllRanges()
            document.documentElement.classList.add('tq-sin-seleccion')
            const lista = modulos()
            if (lista.length < 2) return
            const destino = lista[vecino(actual(lista), Math.sign(dy), lista.length)]
            anotar(`✔ arrastre cumplido (dy=${Math.round(dy)}): ${destino.nombre}`, true)
            ir(destino)
        }, true)
        window.addEventListener('pointerup', (e) => { anotar(`pointerup  button=${e.button} buttons=${e.buttons} tipo=${e.pointerType}`); arrastre = null }, true)
        window.addEventListener('mouseup', (e) => {
            if (e.button !== 0) return
            soltar()
            if (usado) { window.getSelection()?.removeAllRanges(); e.preventDefault() }
        }, true)
        // El clic que llega al soltar no activa nada si hubo desplazamiento.
        window.addEventListener('click', (e) => { if (usado && e.button === 0) { e.preventDefault(); e.stopPropagation(); usado = false } }, true)
        window.addEventListener('selectstart', (e) => { if (usado) e.preventDefault() }, true)
        // En la barra lateral, el enlace no se arrastra como enlace: el arrastre es el gesto.
        window.addEventListener('dragstart', (e) => { if (usado || arrastre?.barra) e.preventDefault() }, true)
        window.addEventListener('blur', () => { soltar(); cerrar(false) })

        // ── La ventana de módulos con Alt (MV-250, como el lienzo) ───────────────────────────────────────────────────
        let ventana = null // { fondo, lista, marca, botones }
        let altAbajo = false
        let altOtra = false // con Alt se usó otra tecla que no es nuestra (Alt + D, Alt + F4…): no se muestra nada
        let altReloj = null
        let acumulado = 0
        let ultimoPaso = 0

        const el = (tag, clase, texto) => { const n = document.createElement(tag); if (clase) n.className = clase; if (texto) n.textContent = texto; return n }
        const kbd = (t) => el('kbd', '', t)
        const colores = (nodo, f) => { nodo.style.setProperty('--fc', f.claro ?? '#5ED3E8'); nodo.style.setProperty('--ff', f.fuerte ?? '#0891B2'); nodo.style.setProperty('--ft', f.tinte ?? '#E0F7FB') }

        // Marca el elegido: su botón se levanta y su dibujo da el saltito; abajo, su nombre, franja y descripción.
        const pintar = (saltar = true) => {
            const m = ventana.lista[ventana.marca]
            ventana.botones.forEach((b, i) => {
                const sel = i === ventana.marca
                b.setAttribute('aria-current', sel ? 'true' : 'false')
                const dib = b.querySelector('.c > span')
                if (sel && saltar) { dib.classList.remove('salta'); void dib.offsetWidth; dib.classList.add('salta') }
            })
            const pie = ventana.pie
            colores(pie, m.f)
            pie.querySelector('.g').replaceChildren(iconoDe(m))
            pie.querySelector('.d b').textContent = m.nombre
            pie.querySelector('.d em').textContent = m.f.etiqueta ?? ''
            pie.querySelector('.d p').textContent = m.descripcion ?? ''
        }
        const elegir = (i) => {
            if (ventana === null || i === ventana.marca) return
            ventana.marca = i
            pintar()
        }
        const abrir = () => {
            if (ventana !== null) return true
            const lista = modulos()
            if (lista.length < 2 || hayVentana() || enCampo(document.activeElement)) return false
            const d = datos()
            const aqui = actual(lista)
            const fondo = el('div', 'tq-alt-fondo')
            fondo.dataset.modo = document.documentElement.classList.contains('dark') ? 'oscuro' : 'claro'
            const caja = el('div', 'tq-alt'); caja.setAttribute('role', 'dialog'); caja.setAttribute('aria-label', 'Ir a un módulo')

            const cab = el('div', 'tq-alt-cab')
            const chip = el('span', 'chip'); chip.append(el('i'), document.createTextNode(aqui < 0 ? 'Estás en el inicio' : 'Estás en ' + lista[aqui].nombre))
            if (aqui >= 0) colores(chip, lista[aqui].f)
            cab.append(el('b', '', 'Ir a'), el('span', '', '· mantén Alt y apunta con el ratón'), chip)

            const islas = el('div', 'tq-alt-islas')
            const botones = []
            for (const f of d.franjas ?? []) {
                const de = lista.map((m, i) => ({ m, i })).filter((x) => x.m.franja === f.clave)
                if (de.length === 0) continue
                const isla = el('div', 'tq-alt-isla'); colores(isla, f)
                const et = el('div', 'et'); et.append(el('i'), document.createTextNode(f.etiqueta))
                const mods = el('div', 'mods')
                for (const { m, i } of de) {
                    const b = el('button', 'tq-alt-m'); b.type = 'button'; b.setAttribute('aria-label', m.nombre); b.title = m.nombre
                    if (i === aqui) b.dataset.actual = ''
                    const c = el('span', 'c'); const dib = el('span'); dib.append(iconoDe(m)); c.append(dib)
                    b.append(c, el('span', 'pt'))
                    b.addEventListener('mouseenter', () => elegir(i))
                    b.addEventListener('mousedown', (e) => e.preventDefault())
                    b.addEventListener('click', () => { ventana.marca = i; cerrar(true) })
                    botones[i] = b
                    mods.append(b)
                }
                isla.append(et, mods)
                islas.append(isla)
            }

            const pie = el('div', 'tq-alt-pie')
            const desc = el('div', 'd'); const lin = el('div'); lin.append(el('b'), el('em')); desc.append(lin, el('p'))
            const uso = el('div', 'u')
            const u1 = el('span'); u1.append('apunta con el ratón, o rueda, dos dedos o flechas ', kbd('←'), ' ', kbd('→'), ' ', kbd('↑'), ' ', kbd('↓'), ' para elegir')
            const u2 = el('span'); u2.append('suelta ', kbd('Alt'), ' para entrar · ', kbd('Esc'), ' para quedarte')
            uso.append(u1, u2)
            pie.append(el('span', 'g'), desc, uso)

            caja.append(cab, islas, pie); fondo.append(caja)
            fondo.addEventListener('mousedown', (e) => { if (e.target === fondo) { e.preventDefault(); cerrar(false) } })
            document.body.appendChild(fondo)
            ventana = { fondo, lista, botones, pie, marca: aqui < 0 ? 0 : aqui }
            acumulado = 0
            pintar(false)
            return true
        }
        // ← → y la rueda: el anterior o el siguiente en el orden de la barra, dando la vuelta.
        const mover = (hacia) => {
            if (ventana === null) return
            elegir(vecino(ventana.marca, hacia, ventana.lista.length))
        }
        // ↑ ↓: a la fila de arriba o de abajo, al más cercano en esa columna (dando la vuelta). Con una sola fila, nada.
        const moverFila = (hacia) => {
            if (ventana === null) return
            // Sin el levantamiento del elegido (offsetTop no ve las transformaciones).
            const pos = ventana.botones.map((b, i) => ({ i, y: Math.round(b.offsetTop / 24), x: b.offsetLeft + b.offsetWidth / 2 }))
            const filas = [...new Set(pos.map((p) => p.y))].sort((a, b) => a - b)
            if (filas.length < 2) return
            const yo = pos.find((p) => p.i === ventana.marca)
            const fila = filas[(filas.indexOf(yo.y) + hacia + filas.length) % filas.length]
            const destino = pos.filter((p) => p.y === fila).sort((a, b) => Math.abs(a.x - yo.x) - Math.abs(b.x - yo.x))[0]
            elegir(destino.i)
        }
        function cerrar (irAlMarcado) {
            clearTimeout(altReloj)
            if (ventana === null) return
            const { fondo, lista, marca } = ventana
            ventana = null
            fondo.remove()
            if (irAlMarcado && lista[marca]) ir(lista[marca])
        }

        window.addEventListener('keydown', (e) => {
            if (e.key === 'Alt') {
                // AltGr (en Windows llega como Ctrl + Alt) escribe caracteres: no es nuestro.
                if (e.ctrlKey || e.metaKey || e.getModifierState?.('AltGraph') || e.repeat) return
                if (enCampo(e.target) || hayVentana()) return
                // Que el navegador no enfoque su menú al soltar Alt solo.
                e.preventDefault()
                altAbajo = true; altOtra = false
                clearTimeout(altReloj)
                altReloj = setTimeout(() => { if (altAbajo && ! altOtra) abrir() }, ALT_INSTANTE)
                return
            }
            if (ventana !== null) {
                if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cerrar(false); return }
                if (e.key === 'ArrowRight') { e.preventDefault(); e.stopPropagation(); mover(1); return }
                if (e.key === 'ArrowLeft') { e.preventDefault(); e.stopPropagation(); mover(-1); return }
                if (e.key === 'ArrowDown') { e.preventDefault(); e.stopPropagation(); moverFila(1); return }
                if (e.key === 'ArrowUp') { e.preventDefault(); e.stopPropagation(); moverFila(-1); return }
                if (e.key === 'Enter') { e.preventDefault(); cerrar(true); return }
                return
            }
            if (altAbajo && e.altKey && e.key.startsWith('Arrow')) {
                // Alt + flecha abre la ventana y mueve la marca (en vez de atrás / adelante del navegador).
                e.preventDefault(); e.stopPropagation()
                if (abrir()) ({ ArrowRight: () => mover(1), ArrowLeft: () => mover(-1), ArrowDown: () => moverFila(1), ArrowUp: () => moverFila(-1) })[e.key]?.()
                return
            }
            if (altAbajo) { altOtra = true; clearTimeout(altReloj) }
        }, true)

        window.addEventListener('keyup', (e) => {
            if (e.key !== 'Alt') return
            if (altAbajo) e.preventDefault()
            altAbajo = false
            clearTimeout(altReloj)
            cerrar(true)
        }, true)

        // ── La rueda ──────────────────────────────────────────────────────────────────────────────────────────────────
        window.addEventListener('wheel', (e) => {
            if (e.ctrlKey || e.metaKey) return // el zoom
            const factor = factorDe(e)

            // Con Alt: la rueda o los dos dedos abren la ventana y mueven la marca (con el touchpad, un paso cada UMBRAL px).
            if (e.altKey || ventana !== null) {
                if (ventana === null && (enCampo(e.target) || hayVentana() || desplazaSolo(e.target))) return
                e.preventDefault()
                if (! abrir()) return
                const pad = esTouchpad(e)
                acumulado += e.deltaY * factor
                const ahora = Date.now()
                if (Math.abs(acumulado) >= UMBRAL && ahora - ultimoPaso >= (pad ? 90 : 0)) {
                    mover(Math.sign(acumulado) * sentido(pad))
                    acumulado = 0
                    ultimoPaso = ahora
                }
                return
            }

            anotar(`wheel  deltaY=${Math.round(e.deltaY * 100) / 100} deltaX=${Math.round(e.deltaX * 100) / 100} modo=${e.deltaMode} buttons=${e.buttons} ${esTouchpad(e) ? 'touchpad' : 'rueda'}`)
            // Con el clic izquierdo presionado: de uno en uno, un módulo por gesto.
            if (! izquierdo && ! (e.buttons & 1)) { if (gesto === null) anotar('rueda: sin el botón izquierdo apretado, desplaza la página', true); gesto = gesto ?? { y: 0, hecho: true, reloj: null, nada: true }; clearTimeout(gesto.reloj); gesto.reloj = setTimeout(() => { gesto = null }, PAUSA_FIN); return }
            if (gesto === null || gesto.nada) {
                const bloqueo = enCampo(e.target) ? 'en un campo' : (hayVentana() ? 'hay una ventana abierta' : (desplazaSolo(e.target) ? 'sobre una lista con su propio desplazamiento' : ''))
                gesto = { y: 0, hecho: false, reloj: null, pad: esTouchpad(e), bloqueado: bloqueo !== '' }
                anotar(bloqueo === '' ? 'rueda con el botón: puede contar' : 'rueda con el botón: no cuenta, ' + bloqueo, true)
            }
            clearTimeout(gesto.reloj)
            gesto.reloj = setTimeout(() => { gesto = null }, PAUSA_FIN)
            if (gesto.bloqueado) return
            e.preventDefault()
            if (! usado) { usado = true; window.getSelection()?.removeAllRanges(); document.documentElement.classList.add('tq-sin-seleccion') }
            if (gesto.hecho || Date.now() < quieto) return
            gesto.y += e.deltaY * factor
            if (Math.abs(gesto.y) >= UMBRAL && Math.abs(gesto.y) > 1.5 * Math.abs(e.deltaX * factor)) {
                gesto.hecho = true
                const lista = modulos()
                if (lista.length < 2) return
                const destino = lista[vecino(actual(lista), Math.sign(gesto.y) * sentido(gesto.pad), lista.length)]
                anotar(`✔ rueda con el botón cumplida (${Math.round(gesto.y)} px): ${destino.nombre}`, true)
                if (ir(destino)) quieto = Date.now() + ESPERA
            }
        }, { passive: false })
    })()
</script>
