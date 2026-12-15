{{--
    Observación 22.2 (MV-194): la ventana al centro de la hoja (ver `AbreHojaEnVentana`). Recibe `$lista` (ruta de la
    lista, «/contratos»), `$base` («/contratos/») y `$abierta` (el id si la página se cargó desde la dirección de una
    ficha). Escucha `tq-abrir-hoja` ({ id }) para abrir; al abrir, la dirección pasa a `<base>{id}`; al cerrar (× o Esc)
    vuelve a la lista; «atrás» y «adelante» del navegador cierran y abren la ventana sin recargar la página.

    La barra de arriba de la hoja (dentro de `contenidoDeHoja`) usa `.tq-hoja-barra`: a la izquierda el camino, a la
    derecha los botones y el cierre `<button class="tq-hoja-cerrar" x-on:click="close()">×</button>`.
--}}
@once
    <style>
        .fi-modal-window.tq-ventana-hoja { background: transparent !important; box-shadow: none !important; --tw-ring-shadow: 0 0 #0000 !important; border: 0 !important; overflow: visible !important; }
        .fi-modal-window.tq-ventana-hoja > .fi-modal-content { padding: 0 !important; gap: 0 !important; overflow: visible !important; }
        .tq-hoja-barra { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 18px; padding: 8px 10px 8px 14px; border-radius: 12px;
            background: var(--tq-superficie, #fff); border: 1px solid var(--tq-borde, var(--gray-200)); }
        .dark .tq-hoja-barra { background: var(--tq-superficie, #33302B); border-color: var(--tq-borde, #45413A); }
        .tq-hoja-camino { font-size: 12.5px; color: var(--gray-500); min-width: 0; }
        .tq-hoja-camino b { color: var(--gray-950); font-weight: 600; }
        .dark .tq-hoja-camino { color: var(--gray-400); }
        .dark .tq-hoja-camino b { color: white; }
        .tq-hoja-botones { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .tq-hoja-cerrar { display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 9px; font-size: 22px; line-height: 1; color: var(--gray-600);
            background: color-mix(in oklab, var(--gray-500) 12%, transparent); }
        .tq-hoja-cerrar:hover { background: color-mix(in oklab, var(--gray-500) 22%, transparent); color: var(--gray-900); }
        .dark .tq-hoja-cerrar { color: var(--gray-300); }
        .dark .tq-hoja-cerrar:hover { color: white; }
        .tq-hoja-cerrar:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
    </style>
@endonce
<div hidden aria-hidden="true"
    x-data="{
        lista: @js($lista), base: @js($base), abierta: @js($abierta !== null), empujado: false,
        modal() { return 'fi-' + $wire.$id + '-action-0' },
        idDe(ruta) {
            if (! ruta.startsWith(this.base)) return null
            const n = parseInt(ruta.slice(this.base.length), 10)
            return Number.isNaN(n) ? null : n
        },
        init() {
            this.alAbrir = (e) => this.abrir(e.detail?.id)
            this.alCerrar = (e) => {
                if (e.detail?.id !== this.modal()) return
                this.abierta = false
                if (this.idDe(location.pathname) === null) return
                if (this.empujado) { this.empujado = false; history.back() }
                else history.replaceState(history.state, '', this.lista + location.search)
            }
            this.alVolver = (e) => {
                const ruta = location.pathname
                if (ruta !== this.lista && this.idDe(ruta) === null) return
                e.stopImmediatePropagation()
                const id = this.idDe(ruta)
                if (id === null) {
                    this.empujado = false
                    if (this.abierta) $dispatch('close-modal', { id: this.modal() })
                } else {
                    this.abierta = true
                    $wire.mountAction('hoja', { id })
                }
            }
            window.addEventListener('tq-abrir-hoja', this.alAbrir)
            window.addEventListener('modal-closed', this.alCerrar)
            window.addEventListener('popstate', this.alVolver, true)
            // Vuelta desde otra página a la dirección de una ficha (la lista se restaura sin su ventana): se abre.
            const inicial = this.idDe(location.pathname)
            if (inicial !== null && ! this.abierta) { this.abierta = true; $wire.mountAction('hoja', { id: inicial }) }
        },
        destroy() {
            window.removeEventListener('tq-abrir-hoja', this.alAbrir)
            window.removeEventListener('modal-closed', this.alCerrar)
            window.removeEventListener('popstate', this.alVolver, true)
        },
        abrir(id) {
            if (! id) return
            this.abierta = true
            $wire.mountAction('hoja', { id })
            const url = this.base + id
            if (location.pathname !== url) {
                if (this.idDe(location.pathname) === null) { history.pushState(history.state, '', url + location.search); this.empujado = true }
                else history.replaceState(history.state, '', url + location.search)
            }
        },
    }"></div>
