{{--
    Observación 22.6 (MV-198): en cualquier pantalla de un proceso, deslizar dos dedos de lado en el pad (o la rueda
    horizontal del mouse) pasa al submódulo vecino de la barra de cajas, en círculo: del último a la derecha vuelve al
    primero; del primero a la izquierda va al último. Hace lo mismo que presionar la caja (navegación sin recarga, URL
    nueva, «atrás» funciona) y el contenido entra deslizándose desde el lado hacia el que se va (~250 ms).
    Un solo cambio por gesto (termina cuando los eventos de la rueda se detienen un momento), con un umbral de 120 px
    acumulados y solo si el gesto es claramente más horizontal que vertical. No se dispara si empieza sobre algo que se
    desplaza de lado, dentro de un campo de texto, ni con una ventana al centro o un panel abiertos. El «atrás /
    adelante» del navegador por gesto queda desactivado en esas pantallas (el botón y Alt + ← siguen funcionando).
--}}
<style>
    html:has(.tq-proceso), html:has(.tq-proceso) body { overscroll-behavior-x: none; }
</style>
<script>
    (() => {
        if (window.tqGestoEntreSubmodulos) return
        window.tqGestoEntreSubmodulos = true

        const UMBRAL = 120 // px horizontales acumulados en un gesto
        const PAUSA_FIN = 220 // ms sin eventos de la rueda = el gesto terminó
        const DURACION = 250 // ms de la animación de entrada
        // El navegador informa hacia dónde se desplaza el contenido. Con la configuración por defecto de Windows
        // (desplazamiento natural del pad), los dedos a la derecha dan deltaX negativo: eso es «el submódulo de la
        // derecha». Si a Sebastián le resulta al revés, se cambia este signo.
        const SENTIDO = -1

        const sinMovimiento = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('tq-sin-animaciones')
        let gesto = null // { x, y, bloqueado, hecho, reloj }

        const desplazaDeLado = (el) => {
            for (let n = el; n && n !== document.body && n.nodeType === 1; n = n.parentElement) {
                if (n.scrollWidth > n.clientWidth + 1) {
                    const ox = getComputedStyle(n).overflowX
                    if (ox === 'auto' || ox === 'scroll') return true
                }
            }
            return false
        }
        const enCampo = (el) => !! el?.closest?.('input, textarea, select, [contenteditable=""], [contenteditable="true"], .ProseMirror')
        const hayVentana = () => !! document.querySelector('.fi-modal-open')

        const cajasEnOrden = (barra) => [...barra.querySelectorAll('.tq-proceso-cuerpo [data-caja]')]
            .filter((el) => el.offsetParent !== null)
            .sort((a, b) => (a.offsetTop - b.offsetTop) || (a.offsetLeft - b.offsetLeft))

        const cambiar = (hacia) => {
            const barra = document.querySelector('.tq-proceso')
            if (! barra || ! window.Livewire) return
            const cajas = cajasEnOrden(barra)
            if (cajas.length < 2) return
            const i = cajas.findIndex((el) => el.getAttribute('aria-current') === 'page')
            const j = i < 0 ? (hacia > 0 ? 0 : cajas.length - 1) : (i + hacia + cajas.length) % cajas.length
            const destino = cajas[j]
            window.tqGestoLado = hacia
            if (! sinMovimiento()) {
                document.querySelectorAll('.fi-page-content, .fi-header').forEach((el) => el.animate(
                    [{ opacity: 1, transform: 'none' }, { opacity: 0, transform: `translateX(${-hacia * 48}px)` }],
                    { duration: 140, easing: 'ease-in', fill: 'forwards' },
                ))
            }
            window.Livewire.navigate(destino.getAttribute('href'))
        }

        window.addEventListener('wheel', (e) => {
            // Shift + rueda, Alt + rueda y clic + rueda son del cambio de módulo (MV-257): aquí no.
            if (! document.querySelector('.tq-proceso') || e.ctrlKey || e.shiftKey || e.altKey || (e.buttons & 1)) return
            const factor = e.deltaMode === 1 ? 16 : (e.deltaMode === 2 ? window.innerWidth : 1)
            if (gesto === null) {
                gesto = { x: 0, y: 0, hecho: false, reloj: null,
                    bloqueado: enCampo(e.target) || desplazaDeLado(e.target) || hayVentana() }
            }
            clearTimeout(gesto.reloj)
            gesto.reloj = setTimeout(() => { gesto = null }, PAUSA_FIN)
            if (gesto.bloqueado || gesto.hecho) return
            gesto.x += e.deltaX * factor
            gesto.y += e.deltaY * factor
            if (Math.abs(gesto.x) >= UMBRAL && Math.abs(gesto.x) > 2 * Math.abs(gesto.y)) {
                gesto.hecho = true
                cambiar(Math.sign(gesto.x) * SENTIDO)
            }
        }, { passive: true })

        // El contenido nuevo entra desde el lado hacia el que se fue (la animación general de navegacion-interna se
        // salta cuando la navegación vino del gesto).
        document.addEventListener('livewire:navigated', () => {
            const hacia = window.tqGestoLado
            if (! hacia) return
            window.tqGestoLado = 0
            if (sinMovimiento()) return
            document.querySelectorAll('.fi-page-content, .fi-header').forEach((el) => el.animate(
                [{ opacity: 0, transform: `translateX(${hacia * 64}px)` }, { opacity: 1, transform: 'none' }],
                { duration: DURACION, easing: 'cubic-bezier(.2, .7, .2, 1)' },
            ))
        })
    })()
</script>
