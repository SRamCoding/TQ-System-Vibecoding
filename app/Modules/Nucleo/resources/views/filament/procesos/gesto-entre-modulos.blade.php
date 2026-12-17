{{--
    Cambiar de módulo según la barra lateral, sin tocarla. Una sola pieza para todos los procesos: los módulos, su orden,
    su ícono y su color salen de la barra (que arma el registro de procesos: BarraModulos pone `data-tq-fondo` y
    `data-tq-tinta`, el color de la franja de cada módulo), no se escriben aquí.

    Observación 26.8 (MV-248), que manda sobre 26.2 (MV-241, MV-246, MV-247) donde se cruzan:
    - De uno en uno: con el clic izquierdo presionado y la rueda o dos dedos en el touchpad, el módulo siguiente o
      anterior, uno por gesto (Sebastián: «que sea con clic izquierdo»). Si hubo desplazamiento, al soltar no queda
      texto seleccionado ni se activa lo que estaba bajo el cursor; un clic sin rueda sigue siendo un clic.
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
    .tq-alt-fondo { position: fixed; inset: 0; z-index: 70; display: grid; place-items: center; background: rgb(9 9 11 / .55); backdrop-filter: blur(2px); }
    .tq-alt { max-width: min(92vw, 1040px); max-height: 86vh; overflow: auto; padding: 22px 24px 18px; border-radius: 20px; background: rgb(24 24 27 / .92); box-shadow: 0 24px 64px rgb(0 0 0 / .4); }
    .tq-alt ul { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; }
    .tq-alt li { width: 92px; display: flex; flex-direction: column; align-items: center; gap: 8px; cursor: pointer; }
    .tq-alt .i { width: 68px; height: 68px; border-radius: 16px; display: grid; place-items: center; background: var(--f); color: var(--t); outline: 3px solid transparent; outline-offset: 3px; transition: transform .12s, outline-color .12s; }
    .tq-alt .i svg { width: 34px; height: 34px; }
    .tq-alt li[aria-selected="true"] .i { transform: scale(1.14); outline-color: #fff; }
    .tq-alt .n { font-size: 12px; line-height: 1.25; color: #fff; text-align: center; opacity: 0; min-height: 30px; }
    .tq-alt li[aria-selected="true"] .n { opacity: 1; font-weight: 600; }
    .tq-alt li:hover .i { transform: scale(1.06); }
    .tq-alt li[aria-selected="true"]:hover .i { transform: scale(1.14); }
    .tq-alt p { margin: 14px 0 0; text-align: center; font-size: 12px; color: rgb(255 255 255 / .6); }
    @media (prefers-reduced-motion: reduce) { .tq-alt .i { transition: none; } }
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

        const soltar = () => { izquierdo = false; document.documentElement.classList.remove('tq-sin-seleccion') }
        window.addEventListener('mousedown', (e) => {
            if (e.button !== 0) return
            usado = false
            izquierdo = ! enCampo(e.target) && ! hayVentana() && ! e.target?.closest?.('.tq-alt-fondo')
        }, true)
        window.addEventListener('mouseup', (e) => {
            if (e.button !== 0) return
            soltar()
            if (usado) { window.getSelection()?.removeAllRanges(); e.preventDefault() }
        }, true)
        // El clic que llega al soltar no activa nada si hubo desplazamiento.
        window.addEventListener('click', (e) => { if (usado && e.button === 0) { e.preventDefault(); e.stopPropagation(); usado = false } }, true)
        window.addEventListener('selectstart', (e) => { if (usado) e.preventDefault() }, true)
        window.addEventListener('dragstart', (e) => { if (izquierdo && usado) e.preventDefault() }, true)
        window.addEventListener('blur', () => { soltar(); cerrar(false) })

        // ── La ventana de módulos con Alt (como Alt+Tab) ─────────────────────────────────────────────────────────────
        let ventana = null // { fondo, lista, marca }
        let altAbajo = false
        let altOtra = false // con Alt se usó otra tecla que no es nuestra (Alt + D, Alt + F4…): no se muestra nada
        let altReloj = null
        let acumulado = 0
        let ultimoPaso = 0

        const pintar = () => {
            ventana.fondo.querySelectorAll('li').forEach((li, i) => li.setAttribute('aria-selected', i === ventana.marca ? 'true' : 'false'))
            ventana.fondo.querySelector('li[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' })
        }
        const abrir = () => {
            if (ventana !== null) return true
            const lista = modulos()
            if (lista.length < 2 || hayVentana() || enCampo(document.activeElement)) return false
            const fondo = document.createElement('div')
            fondo.className = 'tq-alt-fondo'
            const caja = document.createElement('div'); caja.className = 'tq-alt'; caja.setAttribute('role', 'listbox'); caja.setAttribute('aria-label', 'Módulos')
            const ul = document.createElement('ul')
            lista.forEach((li, i) => {
                const it = document.createElement('li'); it.setAttribute('role', 'option')
                const ic = document.createElement('span'); ic.className = 'i'
                ic.style.setProperty('--f', li.f.fondo ?? '#01006F'); ic.style.setProperty('--t', li.f.tinta ?? '#fff')
                ic.append(iconoDe(li))
                const n = document.createElement('span'); n.className = 'n'; n.textContent = nombreDe(li)
                it.append(ic, n)
                it.addEventListener('mousedown', (e) => e.preventDefault())
                it.addEventListener('click', () => { ventana.marca = i; cerrar(true) })
                ul.append(it)
            })
            const ayuda = document.createElement('p')
            ayuda.textContent = 'Rueda, dos dedos o ← → para elegir · suelta Alt para ir · Esc para quedarte'
            caja.append(ul, ayuda); fondo.append(caja)
            fondo.addEventListener('mousedown', (e) => { if (e.target === fondo) cerrar(false) })
            document.body.appendChild(fondo)
            const i = actual(lista)
            ventana = { fondo, lista, marca: i < 0 ? 0 : i }
            acumulado = 0
            pintar()
            return true
        }
        const mover = (hacia) => {
            if (ventana === null) return
            ventana.marca = vecino(ventana.marca, hacia, ventana.lista.length)
            pintar()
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
                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); e.stopPropagation(); mover(1); return }
                if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); e.stopPropagation(); mover(-1); return }
                if (e.key === 'Enter') { e.preventDefault(); cerrar(true); return }
                return
            }
            if (altAbajo && e.altKey && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
                // Alt + flecha abre la ventana y mueve la marca (en vez de atrás / adelante del navegador).
                e.preventDefault(); e.stopPropagation()
                if (abrir()) mover(e.key === 'ArrowRight' ? 1 : -1)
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

            // Con el clic izquierdo presionado: de uno en uno, un módulo por gesto.
            if (! izquierdo) return
            if (gesto === null) {
                gesto = { y: 0, hecho: false, reloj: null, pad: esTouchpad(e), bloqueado: enCampo(e.target) || hayVentana() || desplazaSolo(e.target) }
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
                if (ir(destino)) quieto = Date.now() + ESPERA
            }
        }, { passive: false })
    })()
</script>
