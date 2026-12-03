{{--
    Observación 15.1 (MV-130): Esc cierra lo último que se abrió, en toda la app. Un solo manejador conoce la pila de
    lo abierto (las «capas») y cierra una por vez: si hay una nube encima de un panel, el primer Esc cierra la nube y el
    segundo el panel. El foco vuelve al botón o la tarjeta que la abrió. Si en la capa se escribió algo sin guardar,
    pregunta antes de descartarlo.

    Qué es una capa (ARCHITECTURE.md, «Esc y las capas»):
    - Lo de Filament, sin hacer nada: ventanas de acciones y paneles deslizantes (.fi-modal), menús desplegables
      (.fi-dropdown-panel: el del usuario, los de acciones), la campana (es una ventana) y el buscador de arriba.
    - Lo propio: cualquier elemento visible con `data-tq-capa`. Para cerrarlo, el manejador le manda el evento
      `tq-cerrar` (en Alpine: `x-on:tq-cerrar="cerrar()"`; en JS: `el.addEventListener('tq-cerrar', …)`). Si la capa
      es un formulario que debe preguntar antes de descartar lo escrito, lleva `data-tq-capa="preguntar"` (las
      ventanas de Filament preguntan siempre).
    Nadie más escucha Esc con `.window` para cerrar: el manejador lo detiene cuando hay una capa abierta. Si no hay
    ninguna, Esc sigue su camino (por ejemplo, borra un buscador o deshace una celda). Un buscador dentro de una capa
    que debe borrarse con Esc antes de cerrarla lleva `data-esc-borra`.
--}}
<script>
    (() => {
        if (window.tqCapas) return

        const SELECTOR = '[data-tq-capa], .fi-modal.fi-modal-open, .fi-dropdown-panel, .fi-global-search-results-ctn'
        const datos = new Map() // capa → { n, origen, sucia }
        let secuencia = 0
        let ultimoOrigen = null

        const visible = (el) => el.isConnected && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden'
        const abiertas = () => [...document.querySelectorAll(SELECTOR)].filter(visible)
        const capaDe = (el) => el?.closest?.(SELECTOR)
        const vistas = new Set() // las capas que se vieron abiertas, para saber cuándo se cerraron

        // Cada capa que aparece recibe su turno (la más reciente, arriba) y recuerda qué la abrió. Una que se cerró
        // (por Esc, clic afuera o su botón) pierde su turno: si se vuelve a abrir, queda arriba otra vez.
        const registrar = () => {
            const lista = abiertas()
            for (const el of vistas) if (! lista.includes(el)) { datos.delete(el); vistas.delete(el) }
            for (const el of lista) {
                if (! datos.has(el)) {
                    const origen = ultimoOrigen && ! el.contains(ultimoOrigen) && ultimoOrigen.isConnected ? ultimoOrigen : null
                    datos.set(el, { n: ++secuencia, origen, sucia: false })
                    vistas.add(el)
                }
            }
            return lista
        }
        const programar = () => { setTimeout(registrar, 30); setTimeout(registrar, 350) }

        document.addEventListener('pointerdown', (e) => {
            ultimoOrigen = e.target.closest?.('a, button, [role=button], [tabindex], input, select, textarea, label, .fi-ta-row, [wire\\:click], [x-on\\:click]') ?? e.target
            programar()
        }, true)
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') { if (e.key === 'Enter' || e.key === ' ' || e.ctrlKey || e.metaKey) { ultimoOrigen = document.activeElement; programar() } }
        }, true)
        // Lo escrito en una capa la vuelve «sucia»: al cerrarla con Esc se pregunta antes.
        document.addEventListener('input', (e) => {
            const capa = capaDe(e.target)
            if (capa && datos.has(capa)) datos.get(capa).sucia = true
        }, true)
        document.addEventListener('livewire:init', () => {
            window.Livewire.hook('commit', ({ succeed }) => succeed(() => queueMicrotask(programar)))
        })
        document.addEventListener('livewire:navigated', () => { ultimoOrigen = null })

        const cerrarCapa = (el) => {
            if (el.matches('[data-tq-capa]')) {
                el.dispatchEvent(new CustomEvent('tq-cerrar', { bubbles: false }))
            } else if (el.matches('.fi-modal')) {
                const modal = window.Alpine?.$data(el)
                modal?.close ? modal.close() : el.querySelector('.fi-modal-close-btn')?.click()
            } else if (el.matches('.fi-dropdown-panel')) {
                const disparador = el.id ? document.querySelector(`[aria-controls="${el.id}"]`) : null
                const raiz = el.closest('.fi-dropdown') ?? disparador?.closest('.fi-dropdown')
                const d = raiz ? window.Alpine?.$data(raiz) : null
                d?.close ? d.close() : (el.style.display = 'none')
            } else if (el.matches('.fi-global-search-results-ctn')) {
                const campo = document.querySelector('.fi-global-search-field input')
                if (campo) { campo.value = ''; campo.dispatchEvent(new Event('input', { bubbles: true })); campo.blur() }
                el.style.display = 'none'
            }
        }

        window.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape' || e.isComposing) return
            // Un selector nativo o una lista de opciones abierta (combobox) cierra la suya primero, como siempre.
            if (e.target.closest?.('[role=combobox][aria-expanded=true], select')) return
            // Un buscador con texto (`data-esc-borra`) primero se borra; el siguiente Esc cierra la capa.
            if (e.target.matches?.('[data-esc-borra]') && e.target.value !== '') return
            const lista = registrar()
            if (lista.length === 0) return
            // Arriba: la de turno más alto; a igual turno, la que está dentro de la otra.
            const arriba = lista.reduce((a, b) => {
                const na = datos.get(a)?.n ?? 0, nb = datos.get(b)?.n ?? 0
                if (nb !== na) return nb > na ? b : a
                return a.contains(b) ? b : a
            })
            e.preventDefault()
            e.stopImmediatePropagation()
            const d = datos.get(arriba) ?? {}
            if (d.sucia && (arriba.matches('.fi-modal') || arriba.getAttribute('data-tq-capa') === 'preguntar') && ! window.confirm('Hay algo escrito sin guardar. ¿Descartarlo y cerrar?')) return
            cerrarCapa(arriba)
            const origen = d.origen
            setTimeout(() => { if (origen?.isConnected && visible(origen)) origen.focus({ preventScroll: true }) }, 60)
        }, true)

        window.tqCapas = { abiertas, registrar, cerrar: cerrarCapa }
    })()
</script>
