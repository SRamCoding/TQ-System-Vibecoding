{{--
    Observación 15.3 (MV-131): Ctrl + clic (Cmd + clic en Mac), Shift + clic y el clic con la rueda abren en otra
    pestaña cualquier cosa que lleve a otra pantalla; el clic normal sigue igual. Lo que navega es un enlace de verdad
    (<a href>, con wire:navigate si se quiere): el navegador ya lo hace solo. Para lo que no puede ser un <a>:
    - `data-tq-enlace="/url"` (una fila <tr>, una tarjeta entera): clic normal va ahí sin recargar (Livewire.navigate);
      Ctrl + clic o la rueda, en otra pestaña. Los botones, enlaces y campos de adentro siguen haciendo lo suyo.
    - `data-tq-ficha="/url"` (una tarjeta que con un clic abre su panel y con doble clic va a su ficha): Ctrl + clic o
      la rueda abren la ficha en otra pestaña, sin abrir el panel.
--}}
<style>
    /* MV-148: un enlace que sale de una cifra, una nube, una alerta o un pendiente abre aparte: al pasar el mouse lo dice. */
    a[data-aparte]::after { content: "↗"; display: inline-block; margin-left: 3px; font-size: .85em; opacity: 0; transform: translate(-2px, 1px); transition: opacity .15s, transform .15s; }
    a[data-aparte]:hover::after, a[data-aparte]:focus-visible::after { opacity: .8; transform: none; }
    /* MV-147: lo que se abrió desde un enlace que lo nombra (una carta fianza en su contrato), resaltado. */
    .tq-resaltada, .tq-resaltada > td { background: color-mix(in oklab, #E3A920 16%, transparent) !important; }
    .tq-resaltada > td:first-child { box-shadow: inset 4px 0 0 #E3A920; }
</style>
<script>
    (() => {
        if (window.tqEnlaces) return
        const conModificador = (e) => e.ctrlKey || e.metaKey || e.shiftKey
        const interior = 'a, button, input, select, textarea, label, summary, [role=button], [data-atajo], [data-sin-enlace], [wire\\:click], [x-on\\:click]'
        const destino = (e) => {
            const el = e.target.closest?.('[data-tq-enlace], [data-tq-ficha]')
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
            e.preventDefault(); e.stopImmediatePropagation(); abrirAparte(el.dataset.tqFicha ?? el.dataset.tqEnlace)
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
        window.tqEnlaces = { abrirAparte }
    })()
</script>
