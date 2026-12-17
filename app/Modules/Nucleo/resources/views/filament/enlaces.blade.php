{{--
    Observación 15.3 (MV-131): Ctrl + clic (Cmd + clic en Mac), Shift + clic y el clic con la rueda abren en otra
    pestaña cualquier cosa que lleve a otra pantalla; el clic normal sigue igual. Lo que navega es un enlace de verdad
    (<a href>, con wire:navigate si se quiere): el navegador ya lo hace solo. Para lo que no puede ser un <a>:
    - `data-tq-enlace="/url"` (una fila <tr>, una tarjeta entera): clic normal va ahí sin recargar (Livewire.navigate);
      Ctrl + clic o la rueda, en otra pestaña. Los botones, enlaces y campos de adentro siguen haciendo lo suyo.
    - `data-tq-ficha="/url"` (una tarjeta que con un clic abre su panel y con doble clic va a su ficha): Ctrl + clic o
      la rueda abren la ficha en otra pestaña, sin abrir el panel.
    Observación 25.11 (MV-238): toda la tarjeta (o fila) abre lo suyo y sus botones no.
    - `data-tq-abre` (una tarjeta que abre una ventana al centro): el clic en cualquier parte hace el clic de su elemento
      marcado `data-tq-objetivo` (el botón o enlace del nombre); los botones de adentro hacen lo suyo.
    - Al pasar el mouse, la tarjeta que abre algo se levanta un poco, su borde toma el color del área y el cursor es la mano.
    - «‹ Volver a <portada>» (`nucleo::filament.volver`): regresa a la portada como estaba (filtros, página y lugar). Cada
      pantalla recuerda en la pestaña su dirección y su desplazamiento.
--}}
<style>
    /* MV-148: un enlace que sale de una cifra, una nube, una alerta o un pendiente abre aparte: al pasar el mouse lo dice. */
    a[data-aparte]::after { content: "↗"; display: inline-block; margin-left: 3px; font-size: .85em; opacity: 0; transform: translate(-2px, 1px); transition: opacity .15s, transform .15s; }
    a[data-aparte]:hover::after, a[data-aparte]:focus-visible::after { opacity: .8; transform: none; }
    /* MV-147: lo que se abrió desde un enlace que lo nombra (una carta fianza en su contrato), resaltado. */
    .tq-resaltada, .tq-resaltada > td { background: color-mix(in oklab, #E3A920 16%, transparent) !important; }
    .tq-resaltada > td:first-child { box-shadow: inset 4px 0 0 #E3A920; }
    /* MV-238: lo que abre algo con un clic en cualquier parte. */
    [data-tq-enlace], [data-tq-abre] { cursor: pointer; }
    [data-tq-enlace]:not(tr, td), [data-tq-abre]:not(tr, td) { transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
    [data-tq-enlace]:not(tr, td):hover, [data-tq-abre]:not(tr, td):hover { transform: translateY(-1px); border-color: color-mix(in oklab, var(--pf-acento, var(--primary-500)) 45%, transparent) !important; box-shadow: 0 8px 24px rgb(1 0 111 / .10); }
    tr[data-tq-enlace]:hover > td, tr[data-tq-abre]:hover > td { background: color-mix(in oklab, var(--pf-acento, var(--primary-500)) 5%, transparent); }
    @media (prefers-reduced-motion: reduce) { [data-tq-enlace]:hover, [data-tq-abre]:hover { transform: none !important; } }
    .tq-volver { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 13px; color: var(--tq-volver, #0E7490); background: var(--tq-superficie, #fff); border: 1px solid color-mix(in oklab, var(--tq-volver, #0891B2) 45%, transparent); border-radius: 9px; padding: 0 12px; min-height: 36px; width: fit-content; }
    .tq-volver:hover { background: color-mix(in oklab, var(--tq-volver, #0891B2) 9%, var(--tq-superficie, #fff)); }
    .tq-volver:focus-visible { outline: 2px solid var(--tq-volver, #0891B2); outline-offset: 2px; }
    .dark .tq-volver { --tq-volver: #67E8F9; background: var(--tq-superficie, var(--gray-900)); }
</style>
<script>
    (() => {
        if (window.tqEnlaces) return
        const conModificador = (e) => e.ctrlKey || e.metaKey || e.shiftKey
        const interior = 'a, button, input, select, textarea, label, summary, [role=button], [data-atajo], [data-sin-enlace], [wire\\:click], [x-on\\:click]'
        const destino = (e) => {
            const el = e.target.closest?.('[data-tq-enlace], [data-tq-ficha], [data-tq-abre]')
            if (! el) return null
            const dentro = e.target.closest(interior)
            if (dentro && dentro !== el && el.contains(dentro)) return null
            return el
        }
        const abrirAparte = (url) => window.open(url, '_blank', 'noopener')

        document.addEventListener('click', (e) => {
            if (e.button !== 0) return
            const el = destino(e)
            if (! el) return
            if (el.dataset.tqAbre !== undefined) {
                const objetivo = el.querySelector('[data-tq-objetivo]')
                if (! objetivo) return
                e.preventDefault(); e.stopImmediatePropagation()
                conModificador(e) && objetivo.href ? abrirAparte(objetivo.href) : objetivo.click()
                return
            }
            if (el.dataset.tqFicha !== undefined) {
                if (! conModificador(e)) return
                e.preventDefault(); e.stopImmediatePropagation(); abrirAparte(el.dataset.tqFicha)
                return
            }
            e.preventDefault(); e.stopImmediatePropagation()
            conModificador(e) ? abrirAparte(el.dataset.tqEnlace) : (window.Livewire ? window.Livewire.navigate(el.dataset.tqEnlace) : (location.href = el.dataset.tqEnlace))
        }, true)
        // La rueda: el navegador manda «auxclick»; se evita el desplazamiento automático que empieza con mousedown.
        document.addEventListener('mousedown', (e) => { if (e.button === 1 && destino(e)) e.preventDefault() }, true)
        document.addEventListener('auxclick', (e) => {
            if (e.button !== 1) return
            const el = destino(e)
            if (! el) return
            const url = el.dataset.tqFicha ?? el.dataset.tqEnlace ?? el.querySelector('[data-tq-objetivo]')?.href
            if (! url) return
            e.preventDefault(); e.stopImmediatePropagation(); abrirAparte(url)
        }, true)
        // Enter en una fila o tarjeta con enlace (si tiene tabindex): como el clic.
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter' || e.target.dataset?.tqEnlace === undefined) return
            e.preventDefault()
            conModificador(e) ? abrirAparte(e.target.dataset.tqEnlace) : window.Livewire?.navigate(e.target.dataset.tqEnlace)
        })
        // MV-132: una pestaña interna hecha como enlace (`data-tq-interna`, o las pestañas de Filament) cambia el contenido
        // sin mover la pantalla: se recuerda dónde estaba el scroll y se devuelve al llegar.
        let scrollInterno = null
        document.addEventListener('click', (e) => {
            if (e.button === 0 && ! conModificador(e) && e.target.closest?.('[data-tq-interna], .fi-tabs a[href]')) scrollInterno = window.scrollY
        }, true)
        document.addEventListener('livewire:navigated', () => {
            if (scrollInterno === null) return
            const y = scrollInterno; scrollInterno = null
            requestAnimationFrame(() => window.scrollTo({ top: y, behavior: 'instant' }))
        })
        // MV-238: «Volver»: cada pantalla recuerda en la pestaña su dirección (con sus filtros y su página) y dónde estaba.
        const clave = (ruta) => 'tq-vuelta:' + ruta.replace(/\/+$/, '')
        let cuandoGuardar = 0
        const guardar = () => { try { sessionStorage.setItem(clave(location.pathname), JSON.stringify({ url: location.pathname + location.search, y: Math.round(window.scrollY) })) } catch (err) {} }
        window.addEventListener('scroll', () => { clearTimeout(cuandoGuardar); cuandoGuardar = setTimeout(guardar, 150) }, { passive: true })
        document.addEventListener('livewire:navigate', guardar)
        window.addEventListener('pagehide', guardar)
        const vuelta = (el) => { try { return JSON.parse(sessionStorage.getItem(clave(el.dataset.tqVolver)) || 'null') } catch (err) { return null } }
        // El enlace lleva la dirección recordada (así Ctrl + clic también vuelve con los filtros).
        const prepararVolver = () => document.querySelectorAll('[data-tq-volver]').forEach((el) => { const v = vuelta(el); if (v?.url) el.href = v.url })
        let alLlegar = null
        document.addEventListener('click', (e) => {
            const el = e.target.closest?.('[data-tq-volver]')
            if (! el || e.button !== 0 || conModificador(e)) return
            const v = vuelta(el)
            e.preventDefault(); e.stopImmediatePropagation()
            alLlegar = v?.y ?? null
            window.Livewire ? window.Livewire.navigate(v?.url ?? el.getAttribute('href')) : (location.href = v?.url ?? el.getAttribute('href'))
        }, true)
        document.addEventListener('livewire:navigated', () => {
            prepararVolver()
            if (alLlegar === null) return
            const y = alLlegar; alLlegar = null
            // Dos cuadros: que la portada termine de dibujarse antes de ir a su lugar.
            requestAnimationFrame(() => requestAnimationFrame(() => window.scrollTo({ top: y, behavior: 'instant' })))
        })
        document.addEventListener('DOMContentLoaded', prepararVolver)
        window.tqEnlaces = { abrirAparte }
    })()
</script>
