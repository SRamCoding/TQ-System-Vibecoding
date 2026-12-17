{{--
    MV-035 (reemplaza las pestañas con miga de MV-020): arriba de cada pantalla de un proceso, centrados, la frase del
    proceso en el color de su franja y sus cajas internas juntas como un solo cuerpo: la navegación del proceso. La caja
    de la pantalla actual va marcada; las demás llevan a su pantalla y la barra se queda en su lugar (transición de vista
    entre páginas). Las cajas se reordenan arrastrando (como en el muelle: una copia sigue al puntero y las demás se corren en vivo) o
    con Alt + ← / →, y el orden se guarda por persona (MV-068: sin botón para volver al orden original).
--}}
@php
    /** @var array{proceso: \App\Modules\Nucleo\Navegacion\Proceso, caja: \App\Modules\Nucleo\Navegacion\CajaModulo, internas: list<\App\Modules\Nucleo\Navegacion\CajaModulo>, actual: \App\Modules\Nucleo\Navegacion\CajaModulo} $datos */
    $proceso = $datos['proceso'];
    $frase = rescue(fn (): string => app(\App\Modules\Nucleo\Services\ParametrosService::class)->texto($proceso->parametroFrase()), $proceso->frase(), false);
    $C = \App\Modules\Nucleo\Navegacion\ColoresMarca::class;
@endphp
@if ($proceso !== \App\Modules\Nucleo\Navegacion\Proceso::Mien)
{{-- MV-044: la barra se conserva entre pantallas del mismo proceso; solo se desliza la marca (navegacion-interna). --}}
{{-- Observación 8.6: Livewire no la vuelve a dibujar en cada actualización de la página (cerrar un panel, filtrar…), que
     le borraba la marca de la caja elegida; la marca la pone `tqMarcarProceso` según la ruta. --}}
<div x-persist="tq-proceso-{{ $proceso->value }}" wire:ignore>
<nav class="tq-proceso" data-area="{{ $datos['caja']->area->value }}" aria-label="{{ $proceso->nombre() }}"
    {{-- Observación 8.13: el orden que la persona cambió en otra pestaña llega aquí y las cajas se deslizan a su lugar. --}}
    x-on:tq-remoto-orden-cajas.window="if ($event.detail.proceso === @js($proceso->value) && Array.isArray($event.detail.claves)) { const antes = new Map(cajas().map((el) => [el, el.getBoundingClientRect()])); claves = $event.detail.claves.filter((c) => claves.includes(c)); ordenarDom(); animarDesde(antes) }"
    x-data="{
        claves: @js(array_map(fn ($c) => $c->clave, $datos['internas'])),
        arrastre: null,
        sinClicHasta: 0,
        // MV-151: la caja que abre el proceso va al medio; si la barra se parte en dos filas, queda al centro de la primera.
        centro: @js($proceso->cajaInicial()),
        init() { this.alBajar(); this.centrar(); new ResizeObserver(() => this.centrar()).observe(this.$refs.cuerpo) },
        // Observación 25.1 (MV-222): la barra se encoge cuando de las cajas grandes ya solo queda a la vista su último tramo
        // (el del nombre), del mismo alto que la encogida: por eso no se ve un salto ni al bajar ni al subir.
        encogida: false,
        // Observación 25.10 (MV-237): encogida, la tira vive en la fila de la cabecera, entre el logo y el buscador.
        fuera: [],
        masAbierto: false,
        soltarOidos: null,
        destroy() { this.soltarOidos?.() },
        alBajar() {
            const revisar = () => {
                if (! this.$root?.isConnected || ! this.$refs.lugar || this.arrastre?.activo) return
                const lugar = this.$refs.lugar, tira = this.$refs.tira
                const techo = Math.max(0, document.querySelector('.fi-topbar')?.getBoundingClientRect().bottom ?? 0)
                const toca = lugar.getBoundingClientRect().bottom < techo + 50
                if (toca !== this.encogida) this.encoger(toca, techo)
                this.recortar(techo)
            }
            window.addEventListener('scroll', revisar, { passive: true })
            const medir = () => { revisar(); if (this.encogida) this.acomodar() }
            window.addEventListener('resize', medir)
            const alLlegar = () => requestAnimationFrame(() => { revisar(); this.alaVista() })
            document.addEventListener('livewire:navigated', alLlegar)
            this.soltarOidos = () => { this.encogida && this.encoger(false, 0); window.removeEventListener('scroll', revisar); window.removeEventListener('resize', medir); document.removeEventListener('livewire:navigated', alLlegar) }
            requestAnimationFrame(revisar)
        },
        encoger(si, techo) {
            const lugar = this.$refs.lugar, tira = this.$refs.tira, nombres = [...this.$refs.cuerpo.querySelectorAll('.tq-proceso-nombre')]
            const antes = nombres.map((n) => n.getBoundingClientRect())
            lugar.style.height = si ? lugar.offsetHeight + 'px' : ''
            this.encogida = si
            this.$root.classList.toggle('tq-encogida', si)
            document.documentElement.classList.toggle('tq-en-cabecera', si)
            if (si) { this.acomodar() } else { this.desacomodar(); Object.assign(tira.style, { top: '', left: '', right: '', height: '' }) }
            this.centrar()
            window.tqMarcarProceso?.(false)
            if (si) this.alaVista()
            if (this.sinMovimiento()) return
            nombres.forEach((n, i) => { const r = n.getBoundingClientRect(); n.animate([{ transform: `translate(${antes[i].left + antes[i].width / 2 - r.left - r.width / 2}px, ${antes[i].top - r.top}px)` }, { transform: 'none' }], { duration: 200, easing: 'cubic-bezier(.2, .7, .2, 1)' }) })
            if (! si) this.$refs.cuerpo.querySelectorAll('.tq-proceso-icono').forEach((el) => el.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 200 }))
        },
        // La tira ocupa el hueco de la cabecera: del borde del logo al del buscador (que puede haberse encogido).
        ubicar() {
            const bar = document.querySelector('.fi-topbar'), tira = this.$refs.tira
            if (! bar || ! tira) return
            const r = bar.getBoundingClientRect(), ini = bar.querySelector('.fi-topbar-start')?.getBoundingClientRect(), fin = bar.querySelector('.fi-topbar-end')?.getBoundingClientRect()
            Object.assign(tira.style, { top: Math.max(0, r.top) + 'px', height: r.height + 'px', left: ((ini?.right ?? 0) + 16) + 'px', right: (fin ? window.innerWidth - fin.left + 12 : 16) + 'px' })
        },
        // Nunca se superpone: si no cabe, a) el buscador queda en la lupa con «Ctrl K»; b) los nombres pasan a dos líneas;
        // c) quedan la actual y sus vecinas que entren, y el resto va a «Más ▾». En el celular, la fila se desliza de lado.
        acomodar() {
            const html = document.documentElement, tira = this.$refs.tira, cuerpo = this.$refs.cuerpo
            this.desacomodar()
            this.ubicar()
            const cabe = () => cuerpo.scrollWidth <= tira.clientWidth + 1
            const listo = () => { this.$nextTick(() => window.tqMarcarProceso?.(false)) }
            if (cabe()) return listo()
            html.classList.add('tq-bg-chico'); this.ubicar()
            if (cabe() || window.innerWidth < 640) return listo()
            tira.classList.add('tq-dos')
            if (cabe()) return listo()
            const els = this.cajas().filter(Boolean), actual = Math.max(0, els.findIndex((el) => el.getAttribute('aria-current') === 'page'))
            const caben = Math.max(1, Math.floor((tira.clientWidth - 84) / 92))
            const quedan = new Set([actual])
            for (let d = 1; quedan.size < Math.min(caben, els.length); d++) { if (actual + d < els.length) quedan.add(actual + d); if (quedan.size < caben && actual - d >= 0) quedan.add(actual - d) }
            this.fuera = els.filter((el, i) => ! quedan.has(i)).map((el) => { el.classList.add('tq-proceso-fuera'); return { url: el.getAttribute('href'), nombre: el.querySelector('.tq-proceso-nombre')?.textContent.trim() } })
            listo()
        },
        desacomodar() {
            document.documentElement.classList.remove('tq-bg-chico')
            this.$refs.tira?.classList.remove('tq-dos')
            this.$refs.cuerpo?.querySelectorAll('.tq-proceso-fuera').forEach((el) => el.classList.remove('tq-proceso-fuera'))
            this.fuera = []
            this.masAbierto = false
        },
        // La frase y el nombre del proceso se esconden bajo la cabecera al pasar por debajo (la barra queda encima de ella).
        recortar(techo) {
            this.$root.querySelectorAll('.tq-proceso-frase, .tq-proceso-modulo').forEach((el) => { el.style.clipPath = this.encogida ? `inset(${Math.max(0, techo - el.getBoundingClientRect().top)}px 0 0 0)` : '' })
        },
        // En el celular la encogida se desplaza de lado: la caja en la que se está queda a la vista.
        alaVista() {
            const el = this.$refs.cuerpo?.querySelector('[aria-current=page]'), tira = this.$refs.tira
            if (this.encogida && el && tira) tira.scrollLeft = el.offsetLeft + el.offsetWidth / 2 - tira.clientWidth / 2
        },
        centrar() {
            if (this.encogida) return
            const els = this.cajas().filter(Boolean)
            els.forEach((el) => { el.style.order = '' })
            const i = this.claves.indexOf(this.centro)
            if (this.arrastre !== null || i < 0 || els.length < 3) return
            // Solo si la persona la dejó al medio (si la arrastró a otro lugar, manda su orden).
            if (i !== Math.floor((this.claves.length - 1) / 2) && i !== Math.floor(this.claves.length / 2)) return
            const n = els.filter((el) => el.offsetTop === els[0].offsetTop).length
            if (n >= els.length) return
            const resto = this.claves.filter((c) => c !== this.centro)
            resto.splice(Math.floor(n / 2), 0, this.centro)
            resto.forEach((c, k) => { const el = this.$refs.cuerpo.querySelector(`[data-caja='${c}']`); if (el) el.style.order = k })
            window.tqMarcarProceso?.(false)
        },
        sinMovimiento() { return window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('tq-sin-animaciones') },
        guardar() {
            window.tqEntrePestanas?.enviar('orden-cajas', { proceso: @js($proceso->value), claves: [...this.claves] })
            fetch(@js('/procesos/'.$proceso->value.'/orden'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' }, body: JSON.stringify({ claves: this.claves }) })
        },
        cajas() { return this.claves.map((c) => this.$refs.cuerpo.querySelector(`[data-caja='${c}']`)) },
        // Con el teclado: Alt + flechas la corren un lugar, con el mismo deslizamiento.
        mover(clave, hacia) {
            const i = this.claves.indexOf(clave), j = i + hacia
            if (i < 0 || j < 0 || j >= this.claves.length) return
            const antes = new Map(this.cajas().map((el) => [el, el.getBoundingClientRect()]))
            this.claves.splice(j, 0, this.claves.splice(i, 1)[0])
            this.ordenarDom()
            this.animarDesde(antes)
            this.guardar()
            this.$nextTick(() => this.$root.querySelector(`[data-caja='${clave}']`)?.focus())
        },
        animarDesde(antes) {
            if (this.sinMovimiento()) return
            for (const [el, r] of antes) {
                const n = el.getBoundingClientRect()
                el.animate([{ transform: `translate(${r.left - n.left}px, ${r.top - n.top}px)` }, { transform: 'none' }], { duration: 220, easing: 'ease-out' })
            }
        },
        // Con el puntero (mouse o dedo), como en el muelle: una copia sigue al puntero y las demás se corren en vivo.
        presionar(e, clave) {
            if (this.arrastre !== null || (e.pointerType === 'mouse' && e.button !== 0)) return
            const mover = (ev) => this.moverPuntero(ev), soltar = (ev) => this.soltarPuntero(ev, ev.type === 'pointercancel')
            window.addEventListener('pointermove', mover); window.addEventListener('pointerup', soltar); window.addEventListener('pointercancel', soltar)
            this.arrastre = { clave, el: e.currentTarget, puntero: e.pointerId, x: e.clientX, y: e.clientY, activo: false, destino: null,
                quitar: () => { window.removeEventListener('pointermove', mover); window.removeEventListener('pointerup', soltar); window.removeEventListener('pointercancel', soltar) } }
        },
        moverPuntero(e) {
            const a = this.arrastre
            if (a === null || e.pointerId !== a.puntero) return
            const dx = e.clientX - a.x, dy = e.clientY - a.y
            if (! a.activo) {
                if (Math.hypot(dx, dy) < 6) return
                this.empezar(a)
            }
            e.preventDefault()
            a.clon.style.transform = `translate(${dx}px, ${dy}px) scale(1.04)`
            // El lugar más cercano al puntero.
            let mejor = a.destino ?? a.origen, distancia = Infinity
            a.lugares.forEach((r, i) => { const d = Math.hypot(e.clientX - (r.left + r.width / 2), e.clientY - (r.top + r.height / 2)); if (d < distancia) { distancia = d; mejor = i } })
            if (mejor !== a.destino) { a.destino = mejor; this.correr(a) }
        },
        empezar(a) {
            a.activo = true
            this.cajas().forEach((el) => { if (el) el.style.order = '' })
            try { a.el.setPointerCapture(a.puntero) } catch (err) {}
            a.els = this.cajas()
            a.lugares = a.els.map((el) => el.getBoundingClientRect())
            a.origen = this.claves.indexOf(a.clave)
            a.destino = a.origen
            const r = a.lugares[a.origen], clon = a.el.cloneNode(true)
            for (const nodo of [clon, ...clon.querySelectorAll('*')]) for (const at of Array.from(nodo.attributes)) if (/^(x-|wire:|@|:|aria-|href|data-caja|id$)/.test(at.name)) nodo.removeAttribute(at.name)
            Object.assign(clon.style, { position: 'fixed', left: r.left + 'px', top: r.top + 'px', width: r.width + 'px', height: r.height + 'px', margin: 0, zIndex: 60, pointerEvents: 'none', borderRadius: '0.75rem', background: 'var(--tq-proceso-fondo)', boxShadow: '0 12px 28px rgb(0 0 0 / 0.18)' })
            clon.setAttribute('aria-hidden', 'true')
            document.body.appendChild(clon)
            a.clon = clon
            a.el.style.opacity = '0'
            document.documentElement.classList.add('tq-proceso-moviendo')
        },
        // Cada caja se desliza al lugar que le toca si la arrastrada se soltara en el destino.
        correr(a) {
            const orden = [...a.els]
            orden.splice(a.destino, 0, orden.splice(a.origen, 1)[0])
            orden.forEach((el, i) => {
                const desde = a.els.indexOf(el), r0 = a.lugares[desde], r1 = a.lugares[i]
                const hasta = `translate(${r1.left - r0.left}px, ${r1.top - r0.top}px)`
                if (el === a.el) { el.style.transform = hasta; return }
                const actual = el.tqAnim ? getComputedStyle(el).transform : 'none'
                el.tqAnim?.cancel()
                el.tqAnim = el.animate([{ transform: actual }, { transform: hasta }], { duration: this.sinMovimiento() ? 0 : 200, easing: 'ease-out', fill: 'forwards' })
            })
        },
        async soltarPuntero(e, cancelado) {
            const a = this.arrastre
            if (a === null || e.pointerId !== a.puntero) return
            a.quitar()
            if (! a.activo) { this.arrastre = null; return }
            this.sinClicHasta = Date.now() + 400
            const destino = cancelado ? a.origen : a.destino
            if (cancelado) { a.destino = a.origen; this.correr(a) }
            const r0 = a.lugares[a.origen], r1 = a.lugares[destino]
            const fin = `translate(${r1.left - r0.left}px, ${r1.top - r0.top}px)`
            if (! this.sinMovimiento()) await a.clon.animate([{ transform: a.clon.style.transform }, { transform: fin }], { duration: 180, easing: 'ease-out' }).finished.catch(() => null)
            for (const el of a.els) { el.tqAnim?.cancel(); el.tqAnim = null; el.style.transform = '' }
            a.el.style.opacity = ''
            a.clon.remove()
            try { a.el.releasePointerCapture(a.puntero) } catch (err) {}
            document.documentElement.classList.remove('tq-proceso-moviendo')
            this.arrastre = null
            if (destino !== a.origen) {
                this.claves.splice(destino, 0, this.claves.splice(a.origen, 1)[0])
                this.ordenarDom()
                this.guardar()
            }
        },
        ordenarDom() {
            const cuerpo = this.$refs.cuerpo
            this.claves.forEach((c) => cuerpo.appendChild(cuerpo.querySelector(`[data-caja='${c}']`)))
            this.centrar()
            window.tqMarcarProceso?.(false)
        },
    }">
    <style>
        .tq-proceso { display: flex; flex-direction: column; align-items: center; gap: 1rem; margin-bottom: 1.25rem; view-transition-name: tq-proceso; }
        /* Observación 7.2: el contenido de la caja empieza justo bajo el nombre del proceso, con el respiro de siempre entre
           secciones (1.5rem): sin el relleno de 2rem de la cabecera de Filament encima, y con su separación achicada. */
        .fi-page:has(> * > .tq-proceso) .fi-page-header-main-ctn { padding-top: 0; row-gap: 1.5rem; }
        /* Una cabecera sin botones (su título y su miga ya los dice la barra del proceso) no ocupa lugar. */
        .fi-page:has(> * > .tq-proceso) .fi-header:not(:has(.fi-header-actions-ctn > *)) { display: none; }
        .tq-proceso[data-area="personal"] { --tq-f: var(--dorado-600); --tq-f-texto: var(--dorado-600); }
        .tq-proceso[data-area="nucleo"] { --tq-f: {{ $C::AZUL_NOCHE }}; --tq-f-texto: {{ $C::AZUL_NOCHE }}; }
        .tq-proceso[data-area="crm"] { --tq-f: var(--morado-600); --tq-f-texto: var(--morado-700); }
        .tq-proceso[data-area="erp"] { --tq-f: {{ $C::TURQUESA_LOGO_CLARO }}; --tq-f-texto: {{ $C::TURQUESA_TEXTO }}; }
        .tq-proceso[data-area="plataforma"] { --tq-f: {{ $C::INDIGO_SISTEMA }}; --tq-f-texto: {{ $C::INDIGO_SISTEMA }}; }
        .dark .tq-proceso[data-area="personal"] { --tq-f: var(--dorado-400); --tq-f-texto: var(--dorado-400); }
        .dark .tq-proceso[data-area="nucleo"] { --tq-f: {{ $C::AZUL_NOCHE_OSCURO }}; --tq-f-texto: {{ $C::AZUL_NOCHE_OSCURO }}; }
        .dark .tq-proceso[data-area="crm"] { --tq-f: {{ $C::LILA_OSCURO }}; --tq-f-texto: {{ $C::LILA_OSCURO }}; }
        .dark .tq-proceso[data-area="erp"] { --tq-f: {{ $C::TURQUESA }}; --tq-f-texto: {{ $C::TURQUESA }}; }
        .dark .tq-proceso[data-area="plataforma"] { --tq-f: {{ $C::INDIGO_SISTEMA_OSCURO }}; --tq-f-texto: {{ $C::INDIGO_SISTEMA_OSCURO }}; }
        .tq-proceso-frase { margin: -0.25rem 0 0; font-size: 0.95rem; line-height: 1.3; font-weight: 500; font-style: italic; text-align: center; color: color-mix(in oklab, var(--tq-f-texto) 55%, var(--gray-500)); }
        .tq-proceso-modulo { margin: calc(6px - 1rem) 0 calc(28px - 1.25rem); font-family: 'Audiowide', ui-sans-serif, sans-serif; font-weight: 400; font-size: 1.375rem; line-height: 1.2; letter-spacing: 0.06em; text-transform: uppercase; white-space: nowrap; color: var(--tq-f-texto); text-align: center; }
        @media (max-width: 640px) { .tq-proceso-modulo { font-size: 1.125rem; } }
        @media (max-width: 380px) { .tq-proceso-modulo { font-size: 1rem; } }
        /* Observación 25.1 (MV-222) y 25.10 (MV-237, reemplaza la franja pegada): al bajar, las mismas cajas se encogen, solo
           con el nombre, y suben a la fila de la cabecera entre el logo y el buscador. `lugar` guarda el alto de la barra grande,
           así el contenido no se mueve; `tira` es lo que se fija, en el hueco de la cabecera (`ubicar`). */
        .tq-proceso-lugar, .tq-proceso-tira { width: 100%; display: flex; justify-content: center; }
        .tq-proceso.tq-encogida { position: relative; z-index: 31; pointer-events: none; }
        .tq-encogida .tq-proceso-tira { position: fixed; z-index: 31; width: auto; pointer-events: auto; display: flex; align-items: center; gap: 6px; overflow-x: auto; overflow-y: visible; overscroll-behavior-x: contain; scrollbar-width: none; justify-content: safe center; padding: 0; }
        .tq-encogida .tq-proceso-tira::-webkit-scrollbar { display: none; }
        html.tq-en-cabecera .fi-topbar-ctn { box-shadow: 0 4px 12px rgb(9 9 11 / .08); }
        .dark html.tq-en-cabecera .fi-topbar-ctn, html.dark.tq-en-cabecera .fi-topbar-ctn { box-shadow: 0 4px 12px rgb(0 0 0 / .35); }
        html.tq-bg-chico .tq-bg-disparador { min-width: 0; }
        html.tq-bg-chico .tq-bg-disparador > span { display: none; }
        .tq-proceso-caja.tq-proceso-fuera { display: none !important; }
        .tq-dos .tq-proceso-cuerpo { flex: 1 1 auto; min-width: 0; }
        .tq-encogida .tq-dos .tq-proceso-caja { flex: 1 1 0; width: auto; min-width: 5.5rem; padding: 3px 4px; }
        .tq-encogida .tq-dos .tq-proceso-nombre { display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; font-size: 11px; line-height: 13px; }
        .tq-proceso-mas { position: relative; flex: none; }
        .tq-proceso-mas > button { height: 2.625rem; padding: 0 12px; border-radius: 0.75rem; font-size: 0.8125rem; font-weight: 600; background: var(--tq-proceso-fondo); box-shadow: 0 0 0 1px var(--gray-200); color: var(--gray-700); }
        .dark .tq-proceso-mas > button { box-shadow: 0 0 0 1px var(--gray-700); color: var(--gray-200); }
        .tq-proceso-mas-menu { position: fixed; margin-top: 6px; min-width: 12rem; display: flex; flex-direction: column; padding: 6px; border-radius: 12px; background: var(--tq-superficie-elevada, white); box-shadow: 0 12px 28px rgb(0 0 0 / .16), 0 0 0 1px var(--gray-200); }
        .tq-proceso-mas-menu a { padding: 8px 10px; border-radius: 8px; font-size: 13px; font-weight: 500; }
        .tq-proceso-mas-menu a:hover { background: color-mix(in oklab, var(--tq-f) 10%, transparent); }
        .tq-encogida .tq-proceso-cuerpo { flex-wrap: nowrap; flex: none; max-width: none; border-radius: 0.75rem; }
        .tq-encogida .tq-proceso-caja { height: 2.625rem; padding: 4px 8px; flex: none; }
        .tq-encogida .tq-proceso-icono { display: none; }
        .tq-encogida .tq-proceso-nombre { display: block; -webkit-line-clamp: none; line-clamp: none; font-size: 0.8125rem; line-height: 1.05rem; }
        .tq-proceso.tq-encogida .tq-proceso-marca { background: var(--tq-f); box-shadow: none; }
        .tq-proceso.tq-encogida .tq-proceso-caja[aria-current="page"] { color: #fff !important; }
        .dark .tq-proceso.tq-encogida .tq-proceso-caja[aria-current="page"] { color: var(--gray-950) !important; }
        @media (max-width: 640px) { .tq-encogida .tq-proceso-caja { width: 7.5rem; } }
        .dark .tq-proceso-frase { color: color-mix(in oklab, var(--tq-f-texto) 55%, var(--gray-400)); }
        /* Las cajas juntas, como un solo cuerpo: un borde, un fondo y separadores finos. */
        .tq-proceso { --tq-proceso-fondo: white; }
        .dark .tq-proceso { --tq-proceso-fondo: var(--gray-900); }
        .tq-proceso-caja { touch-action: none; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none; }
        .tq-proceso-moviendo, .tq-proceso-moviendo * { cursor: grabbing !important; }
        .tq-proceso-cuerpo { display: flex; flex-wrap: wrap; justify-content: center; max-width: 100%; border-radius: 1rem; overflow: hidden; background: var(--tq-proceso-fondo); box-shadow: 0 1px 3px rgb(0 0 0 / 0.08), 0 0 0 1px var(--gray-200); }
        .dark .tq-proceso-cuerpo { background: var(--gray-900); box-shadow: 0 0 0 1px var(--gray-700); }
        .tq-proceso-caja { position: relative; width: 9rem; height: 7.5rem; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem; text-align: center; color: var(--gray-700); box-shadow: 1px 0 0 var(--gray-200), 0 1px 0 var(--gray-200); transition: background 150ms ease; cursor: pointer; }
        .dark .tq-proceso-caja { color: var(--gray-200); box-shadow: 1px 0 0 var(--gray-700), 0 1px 0 var(--gray-700); }
        .tq-proceso-caja:hover { background: color-mix(in oklab, var(--tq-f) 8%, transparent); }
        .tq-proceso-caja:focus-visible { outline: 2px solid var(--tq-f); outline-offset: -2px; }
        .tq-proceso-caja .tq-proceso-icono { width: 2rem; height: 2rem; color: var(--tq-f); }
        .tq-proceso-nombre { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; line-clamp: 2; overflow: hidden; font-size: 0.875rem; font-weight: 600; line-height: 1.25rem; }
        /* La caja elegida, marcada con el color de su franja. */
        /* MV-044: la marca de la elegida es un solo elemento que se desliza; la caja elegida toma el color de su franja en el
           texto y el ícono, en negrita, para distinguirse de sus vecinas aunque sean del mismo color. */
        .tq-proceso-cuerpo { position: relative; }
        .tq-proceso-caja { z-index: 1; background: transparent; }
        .tq-proceso-marca { position: absolute; left: 0; top: 0; z-index: 0; pointer-events: none; opacity: 0;
            background: color-mix(in oklab, var(--tq-f) 20%, transparent); box-shadow: inset 0 -4px 0 var(--tq-f), inset 0 0 0 1px color-mix(in oklab, var(--tq-f) 45%, transparent);
            transition: transform 250ms cubic-bezier(.2, .7, .2, 1), width 250ms cubic-bezier(.2, .7, .2, 1), height 250ms cubic-bezier(.2, .7, .2, 1); }
        .dark .tq-proceso-marca { background: color-mix(in oklab, var(--tq-f) 26%, transparent); }
        .tq-proceso-marca.tq-lista { opacity: 1; }
        .tq-proceso-caja { transition: color 250ms ease; }
        .tq-proceso-caja[aria-current="page"] { color: var(--tq-f-texto); }
        .tq-proceso-caja[aria-current="page"] .tq-proceso-nombre { font-weight: 800; }
        @media (prefers-reduced-motion: reduce) { .tq-proceso-marca { transition: none; } }
        html.tq-sin-animaciones .tq-proceso-marca { transition: none; }
        .tq-proceso-caja.tq-arrastrando { opacity: 0.4; }
        @media (prefers-reduced-motion: reduce) { .tq-proceso-caja { transition: none; } }
    </style>
    {{-- Observación 8.5: al soltar una caja arrastrada, ni el «mouseup» ni el clic llegan a su enlace (Livewire navegaría a
         su lista y se perdería la vista, los filtros y el desplazamiento): se cortan aquí, antes de llegar. --}}
    <div class="tq-proceso-lugar" x-ref="lugar"><div class="tq-proceso-tira" x-ref="tira">
    <div class="tq-proceso-cuerpo" x-ref="cuerpo" role="list"
        x-on:mouseup.capture="if (arrastre?.activo || Date.now() < sinClicHasta) { $event.stopPropagation(); $event.preventDefault() }"
        x-on:click.capture="if (arrastre?.activo || Date.now() < sinClicHasta) { $event.stopPropagation(); $event.preventDefault() }">
        <span class="tq-proceso-marca" aria-hidden="true"></span>
        @foreach ($datos['internas'] as $interna)
            <a href="{{ $interna->url }}" wire:navigate class="tq-proceso-caja" role="listitem" data-caja="{{ $interna->clave }}"
                data-rutas="{{ json_encode([parse_url($interna->url, PHP_URL_PATH), ...array_keys(array_filter(\App\Modules\Nucleo\Navegacion\Proceso::rutasDentroDe(), fn ($c) => $c === $interna->clave))]) }}"
                @if ($interna->clave === $datos['actual']?->clave) aria-current="page" @endif
                draggable="false"
                x-on:dragstart.prevent
                x-on:pointerdown="presionar($event, @js($interna->clave))"
                x-on:click="if (Date.now() < sinClicHasta) $event.preventDefault()"
                x-on:keydown.alt.arrow-left.prevent="mover(@js($interna->clave), -1)"
                x-on:keydown.alt.arrow-right.prevent="mover(@js($interna->clave), 1)"
                title="{{ $interna->descripcion }} · Arrastra o usa Alt + ← / → para cambiarla de lugar">
                <x-filament::icon :icon="$interna->icono" class="tq-proceso-icono" />
                <span class="tq-proceso-nombre">{{ $interna->nombre }}</span>
            </a>
        @endforeach
    </div>
    <div class="tq-proceso-mas" x-show="encogida && fuera.length" x-cloak x-on:click.outside="masAbierto = false" x-on:keydown.escape="masAbierto = false">
        <button type="button" x-on:click="masAbierto = ! masAbierto" x-bind:aria-expanded="masAbierto" aria-haspopup="true">Más ▾</button>
        <div class="tq-proceso-mas-menu" x-show="masAbierto" x-transition.opacity role="menu">
            <template x-for="f in fuera" :key="f.url"><a role="menuitem" x-bind:href="f.url" x-text="f.nombre" x-on:click.prevent="masAbierto = false; window.Livewire ? Livewire.navigate(f.url) : (location.href = f.url)"></a></template>
        </div>
    </div>
    </div></div>
    {{-- La frase, debajo de las cajas y sutil (pedido de Sebastián, 2026-11-20). --}}
    <p class="tq-proceso-frase">{{ $frase }}</p>
    {{-- MV-046: el nombre del módulo, con la letra del logo. --}}
    <p class="tq-proceso-modulo">{{ mb_strtoupper($proceso->nombre()) }}</p>
</nav>
</div>
@endif
