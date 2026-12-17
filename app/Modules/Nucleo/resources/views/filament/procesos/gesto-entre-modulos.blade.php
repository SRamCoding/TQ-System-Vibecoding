{{--
    Observación 26.2 (MV-241, con la vuelta de MV-246): Alt + rueda del ratón, o Alt + dos dedos arriba o abajo en el pad, cambia de módulo
    según la barra lateral: hacia abajo el siguiente, hacia arriba el anterior, a la portada de ese módulo. Es el par
    vertical del gesto de submódulos (MV-198, dos dedos de lado).
    - Un módulo por gesto: hace falta un deslizamiento claro (UMBRAL px) y, tras cambiar, una pausa (ESPERA ms) antes de
      aceptar otro; un deslizamiento largo no salta tres módulos.
    - Da la vuelta (MV-246): desde el último, hacia abajo va al primero; desde el primero, hacia arriba va al último.
    - Sigue la mano (MV-247): mover la mano hacia abajo lleva al módulo de abajo. La rueda (girarla hacia uno) llega
      hacia abajo; el touchpad con desplazamiento natural llega al revés, así que solo para el touchpad se invierte. Se
      distinguen por cómo llegan los saltos: la rueda en líneas o en saltos grandes y parejos (100, 120); el touchpad en
      pasos chicos y continuos. Respaldo: la preferencia de la persona `navegacion.gesto_touchpad` (como mis dedos / al
      revés), por si su touchpad no usa el desplazamiento natural.
    - Recorre solo los módulos que la persona ve en su barra (los de sus permisos), en el mismo orden.
    - No actúa con una ventana al centro o un panel abiertos, ni con el cursor en un campo de texto o sobre algo que se
      desplaza por su cuenta (una lista con su barra, un tablero). Ctrl + rueda y pellizcar siguen siendo el zoom.
    - Mientras cambia, la barra lateral marca el módulo nuevo y su nombre aparece un momento en el centro.
--}}
<style>
    .tq-gesto-modulo { position: fixed; left: 50%; top: 45%; z-index: 60; transform: translate(-50%, -50%); padding: 12px 22px; border-radius: 14px; font-size: 18px; font-weight: 700; color: #fff; background: rgb(1 0 111 / .82); box-shadow: 0 12px 40px rgb(1 0 111 / .25); pointer-events: none; animation: tq-gesto-modulo 900ms ease forwards; }
    @keyframes tq-gesto-modulo { 0% { opacity: 0; transform: translate(-50%, -40%) } 15%, 70% { opacity: 1; transform: translate(-50%, -50%) } 100% { opacity: 0; transform: translate(-50%, -55%) } }
    @media (prefers-reduced-motion: reduce) { .tq-gesto-modulo { animation-duration: 1ms; animation-delay: 700ms; } }
</style>
<script>
    window.tqGestoTouchpad = @js(auth()->check() ? app(\App\Modules\Nucleo\Services\PreferenciasUsuarioService::class)->opcion(auth()->user(), 'navegacion.gesto_touchpad') : 'dedos');
    (() => {
        if (window.tqGestoEntreModulos) return
        window.tqGestoEntreModulos = true

        const UMBRAL = 60 // px verticales acumulados con Alt
        const ESPERA = 700 // ms después de un cambio sin aceptar otro
        const PAUSA_FIN = 220 // ms sin eventos de la rueda = el gesto terminó
        let gesto = null // { y, bloqueado, hecho, reloj, pad }
        let quieto = 0 // hasta cuándo no se acepta otro cambio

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
        const modulos = () => [...document.querySelectorAll('.fi-main-sidebar li[data-tq-barra]')]
            .filter((li) => li.querySelector('a[href]'))

        // ¿Touchpad o rueda? (MV-247) La rueda llega en líneas o en saltos grandes y parejos; el touchpad, en pasos chicos,
        // a veces con decimales o de lado. En Chrome, el touchpad cumple además wheelDeltaY = −3 × deltaY.
        const esTouchpad = (e) => {
            if (e.deltaMode !== 0) return false
            if (e.wheelDeltaY && e.wheelDeltaY === -3 * e.deltaY) return true
            const y = Math.abs(e.deltaY)
            return y < 50 || ! Number.isInteger(Math.round(y * 100) / 100) || Math.abs(e.deltaX) > 0
        }

        const avisar = (nombre) => {
            document.querySelectorAll('.tq-gesto-modulo').forEach((el) => el.remove())
            const el = document.createElement('div')
            el.className = 'tq-gesto-modulo'; el.textContent = nombre; el.setAttribute('role', 'status')
            document.body.appendChild(el)
            setTimeout(() => el.remove(), 1000)
        }

        const cambiar = (hacia) => {
            const lista = modulos()
            const n = lista.length
            if (n < 2) return false
            const i = lista.findIndex((li) => li.classList.contains('fi-active'))
            // Da la vuelta (MV-246): del último al primero y del primero al último.
            const j = i < 0 ? (hacia > 0 ? 0 : n - 1) : (i + hacia + n) % n
            const destino = lista[j]
            lista.forEach((li) => li.classList.toggle('fi-active', li === destino))
            avisar(destino.querySelector('.fi-sidebar-item-label')?.textContent.trim() ?? '')
            const href = destino.querySelector('a[href]').getAttribute('href')
            window.Livewire ? window.Livewire.navigate(href) : (location.href = href)
            return true
        }

        window.addEventListener('wheel', (e) => {
            if (! e.altKey || e.ctrlKey || e.metaKey) return
            const factor = e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? window.innerHeight : 1)
            if (gesto === null) {
                gesto = { y: 0, hecho: false, reloj: null, pad: esTouchpad(e), bloqueado: enCampo(e.target) || hayVentana() || desplazaSolo(e.target) }
            }
            clearTimeout(gesto.reloj)
            gesto.reloj = setTimeout(() => { gesto = null }, PAUSA_FIN)
            if (gesto.bloqueado) return
            // Con Alt, la página no se desplaza ni el navegador hace lo suyo (historial o rueda de lado).
            e.preventDefault()
            if (gesto.hecho || Date.now() < quieto) return
            gesto.y += e.deltaY * factor
            if (Math.abs(gesto.y) >= UMBRAL && Math.abs(gesto.y) > 1.5 * Math.abs(e.deltaX * factor)) {
                gesto.hecho = true
                // Sigue la mano (MV-247): en el touchpad (desplazamiento natural) llega al revés de los dedos; «al revés»
                // en las preferencias es para el touchpad que no lo usa.
                const hacia = Math.sign(gesto.y) * (gesto.pad && window.tqGestoTouchpad !== 'reves' ? -1 : 1)
                if (cambiar(hacia)) quieto = Date.now() + ESPERA
            }
        }, { passive: false })
    })()
</script>
