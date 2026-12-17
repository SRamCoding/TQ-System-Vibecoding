{{--
    Observaciones 25.12 (MV-239) y 26.1: los filtros de varias opciones (las casillas de la columna izquierda de cada
    portada) se manejan como los segmentadores de Excel y Power BI, sin tocar ninguna pantalla:
    - El clic normal no cambia: marca o desmarca esa opción y suma a las que ya estén.
    - Ctrl + clic (Cmd + clic en Mac) alterna solo esa opción entendiendo que «nada marcado» es «todas»: con nada
      marcado, quedan marcadas todas menos esa; con algo marcado, quita o pone solo esa.
    - Al pasar el mouse, a la derecha de la opción aparece «solo», que deja marcada únicamente esa (supuesto de 26.1).
    - Si quedan «todas menos una», arriba de las opciones se lee «Todas menos <opción>» con su «Limpiar».
    Un grupo es el conjunto de casillas con valor de un mismo componente y la misma propiedad (`wire:model.live`),
    dentro de una columna de filtros, con dos opciones o más.
--}}
<style>
    .tq-seg-op { position: relative; }
    .tq-seg-solo { display: none; margin-left: 6px; padding: 0 6px; border-radius: 6px; font-size: 11px; font-weight: 600; line-height: 18px; color: #0E7490; background: color-mix(in oklab, #0891B2 10%, transparent); cursor: pointer; flex: none; }
    .dark .tq-seg-solo { color: #67E8F9; }
    .tq-seg-op:hover .tq-seg-solo, .tq-seg-op:focus-within .tq-seg-solo { display: inline-block; }
    .tq-seg-solo:hover { text-decoration: underline; }
    .tq-seg-menos { display: flex; align-items: center; gap: 8px; margin: 2px 0 4px; font-size: 12px; font-weight: 600; color: #0E7490; }
    .dark .tq-seg-menos { color: #67E8F9; }
    .tq-seg-menos button { font-weight: 500; text-decoration: underline; text-underline-offset: 2px; color: inherit; opacity: .8; }
</style>
<script>
    (() => {
        if (window.tqSegmentador) return
        const columna = 'aside, [aria-label*="iltro"], [class*="filtro"]'
        const propiedad = (input) => input.getAttribute('wire:model.live') ?? input.getAttribute('wire:model')
        const componente = (el) => el.closest('[wire\\:id]')
        // Las casillas del mismo grupo: mismo componente, misma propiedad, con valor y dentro de una columna de filtros.
        const grupo = (input) => {
            const prop = propiedad(input)
            const raiz = componente(input)
            if (! prop || ! raiz || ! input.hasAttribute('value') || ! input.closest(columna)) return null
            const todas = [...raiz.querySelectorAll('input[type=checkbox][value]')]
                .filter((i) => propiedad(i) === prop && componente(i) === raiz && i.closest(columna))
            return todas.length >= 2 ? { prop, raiz, todas } : null
        }
        const fijar = (g, valores) => window.Livewire?.find(g.raiz.getAttribute('wire:id'))?.set(g.prop, valores)
        const nombre = (input) => {
            const label = input.closest('label')
            if (! label) return input.value
            const copia = label.cloneNode(true)
            copia.querySelectorAll('input, .n, .tq-n, .tq-seg-solo, [class*="punto"]').forEach((x) => x.remove())
            return copia.textContent.replace(/\s+/g, ' ').trim()
        }

        document.addEventListener('click', (e) => {
            // «solo»: deja marcada únicamente esa opción.
            const solo = e.target.closest?.('.tq-seg-solo')
            if (solo) {
                const input = solo.closest('label')?.querySelector('input[type=checkbox]')
                const g = input && grupo(input)
                e.preventDefault(); e.stopImmediatePropagation()
                if (g) fijar(g, [input.value])
                return
            }
            if (! (e.ctrlKey || e.metaKey)) return
            const label = e.target.closest?.('label')
            const input = label?.querySelector('input[type=checkbox]') ?? (e.target.matches?.('input[type=checkbox]') ? e.target : null)
            const g = input && grupo(input)
            if (! g) return
            e.preventDefault(); e.stopImmediatePropagation()
            const marcadas = g.todas.filter((i) => i.checked).map((i) => i.value)
            // Sin nada marcado es «todas»: Ctrl + clic deja todas menos esa. Con algo marcado, alterna solo esa.
            const nuevas = marcadas.length === 0
                ? g.todas.map((i) => i.value).filter((v) => v !== input.value)
                : (marcadas.includes(input.value) ? marcadas.filter((v) => v !== input.value) : [...marcadas, input.value])
            fijar(g, nuevas)
        }, true)

        // Decora las opciones: el aviso del atajo, el enlace «solo» y «Todas menos …» cuando corresponde.
        const decorar = () => {
            const vistos = new Set()
            document.querySelectorAll('input[type=checkbox][value]').forEach((input) => {
                const label = input.closest('label')
                const g = label && grupo(input)
                if (! g) return
                label.classList.add('tq-seg-op')
                label.title ||= 'Ctrl + clic: todas menos esta'
                if (! label.querySelector('.tq-seg-solo')) {
                    const s = document.createElement('span')
                    s.className = 'tq-seg-solo'; s.textContent = 'solo'; s.setAttribute('role', 'button'); s.title = 'Dejar solo esta opción'
                    const n = label.querySelector('.n, .tq-n')
                    n ? label.insertBefore(s, n) : label.appendChild(s)
                }
                const llave = g.raiz.getAttribute('wire:id') + '|' + g.prop
                if (vistos.has(llave)) return
                vistos.add(llave)
                const primera = g.todas[0].closest('label')
                let nota = primera.parentNode.querySelector(':scope > .tq-seg-menos[data-prop="' + CSS.escape(g.prop) + '"]')
                const sin = g.todas.filter((i) => ! i.checked)
                if (g.todas.length > 2 && sin.length === 1) {
                    if (! nota) {
                        nota = document.createElement('div')
                        nota.className = 'tq-seg-menos'; nota.dataset.prop = g.prop
                        primera.parentNode.insertBefore(nota, primera)
                    }
                    nota.innerHTML = ''
                    const t = document.createElement('span'); t.textContent = 'Todas menos ' + nombre(sin[0])
                    const b = document.createElement('button'); b.type = 'button'; b.textContent = 'Limpiar'
                    b.addEventListener('click', (ev) => { ev.preventDefault(); fijar(g, []) })
                    nota.append(t, b)
                } else if (nota) {
                    nota.remove()
                }
            })
        }
        let pendiente = 0
        const pronto = () => { cancelAnimationFrame(pendiente); pendiente = requestAnimationFrame(decorar) }
        document.addEventListener('DOMContentLoaded', pronto)
        document.addEventListener('livewire:navigated', pronto)
        document.addEventListener('change', pronto, true)
        document.addEventListener('livewire:init', () => {
            window.Livewire.hook('commit', ({ succeed }) => succeed(() => setTimeout(pronto, 0)))
        })
        window.tqSegmentador = { decorar }
    })()
</script>
