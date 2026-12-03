{{--
    Observaciones 15.5 y 16.1 (MV-135, MV-137): el lugar de la columna de Mien en el diseño general. Anclada, es
    pantalla compartida: la app vive a su izquierda y nada queda debajo de ella.

    Por qué así (MV-137): al cambiar de pantalla con wire:navigate, Livewire copia los atributos del <html> de la página
    nueva y borra la clase `tq-mien-anclado` y el ancho; este script del <head> no vuelve a correr. Por eso el estado
    vive en `window.tqColumnaMien` (que la navegación no toca) y se vuelve a poner en el <html> apenas algo lo borra (un
    MutationObserver, antes de que la pantalla se pinte), en `livewire:navigated` y cuando la columna se monta.

    En pantallas de 1200 px o más, todo lo que se pega al borde derecho de la ventana se corre al borde izquierdo de la
    columna: el contenido y la barra de arriba (padding del body), las ventanas y paneles deslizantes de Filament (salen
    desde la columna), el panel de la oportunidad, el buscador, la agenda del muelle, los avisos, el muelle, el chat del
    asistente y la franja de carga. Más angosta, la columna es un panel que se abre desde la estrella, por encima.
    Recibe `$prefs` = {anclado, plegado, ancho}.
--}}
<style>
    html.tq-mien-anclado { --tq-cm: var(--tq-cm-ancho, 320px); }
    html.tq-mien-anclado.tq-cm-plegada { --tq-cm: 46px; }
    @media (min-width: 1200px) {
        body { transition: padding-right .28s ease; }
        html.tq-cm-arrastrando body { transition: none; }
        html.tq-mien-anclado body { padding-right: var(--tq-cm); }
        html.tq-mien-anclado :is(.fi-modal-window-ctn, .fi-modal-close-overlay, .tq-bg-fondo, .tq-agenda-fondo, .tq-dev-ventana, .tq-bienvenida-fondo, .tq-energia, .tq-ficha) { right: var(--tq-cm) !important; }
        html.tq-mien-anclado .fi-no { right: calc(var(--tq-cm) + 1rem) !important; }
        html.tq-mien-anclado .tq-apps-flota { right: calc(var(--tq-cm) + 12px) !important; }
        html.tq-mien-anclado #tq-asis-chat { right: calc(var(--tq-cm) + 16px) !important; }
        :is(.fi-modal-window-ctn, .fi-modal-close-overlay, .tq-apps-flota, #tq-asis-chat, .tq-ficha, .fi-no) { transition: right .28s ease; }
    }
    @media (prefers-reduced-motion: reduce) { body, :is(.fi-modal-window-ctn, .fi-modal-close-overlay, .tq-apps-flota, #tq-asis-chat, .tq-ficha, .fi-no) { transition: none !important; } }
    html.tq-sin-animaciones body { transition: none !important; }
</style>
<script>
    (() => {
        if (! window.tqColumnaMien) {
            const h = document.documentElement
            const t = window.tqColumnaMien = {
                estado: { anclado: false, plegado: false, ancho: 320 },
                poner() {
                    const { anclado, plegado, ancho } = t.estado
                    if (h.classList.contains('tq-mien-anclado') !== anclado) h.classList.toggle('tq-mien-anclado', anclado)
                    if (h.classList.contains('tq-cm-plegada') !== (anclado && plegado)) h.classList.toggle('tq-cm-plegada', anclado && plegado)
                    if (anclado && h.style.getPropertyValue('--tq-cm-ancho') !== ancho + 'px') h.style.setProperty('--tq-cm-ancho', ancho + 'px')
                    // Solo si cambia algo: escribir el atributo igual dispararía el observador otra vez.
                    if (! anclado && h.classList.contains('tq-cm-abierta')) h.classList.remove('tq-cm-abierta')
                },
                aplicar(anclado, plegado, ancho) {
                    t.estado = { anclado: !! anclado, plegado: !! plegado, ancho: ancho || t.estado.ancho }
                    t.poner()
                },
            }
            // Lo que la navegación borre del <html> vuelve antes de pintarse.
            new MutationObserver(() => t.poner()).observe(h, { attributes: true, attributeFilter: ['class', 'style'] })
            document.addEventListener('livewire:navigated', () => t.poner())
        }
        @if ($prefs['anclado'])
            window.tqColumnaMien.aplicar(true, @js($prefs['plegado']), @js($prefs['ancho']))
        @endif
    })()
</script>
