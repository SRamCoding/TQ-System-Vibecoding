{{--
    Observación 15.5 (MV-135): el lugar de la columna de Mien en el diseño general. Va en el <head> para que, si la
    persona la dejó anclada, la app ya se dibuje a su izquierda (sin salto al cargar). En pantallas de 1200 px o más, la
    columna ocupa su ancho a la derecha y todo lo demás se acomoda (no tapa nada: el muelle, el chat del asistente y los
    avisos se corren). Más angosta, la columna es un panel que se abre y cierra desde la estrella, por encima.
    Recibe `$prefs` = {anclado, plegado, ancho}.
--}}
<style>
    html.tq-mien-anclado { --tq-cm: var(--tq-cm-ancho, 320px); }
    html.tq-mien-anclado.tq-cm-plegada { --tq-cm: 46px; }
    @media (min-width: 1200px) {
        html.tq-mien-anclado body { padding-right: var(--tq-cm); }
        html.tq-mien-anclado .tq-apps-flota { right: calc(var(--tq-cm) + 12px) !important; }
        html.tq-mien-anclado #tq-asis-chat { right: calc(var(--tq-cm) + 16px) !important; }
        html.tq-mien-anclado .fi-no { right: var(--tq-cm) !important; }
    }
</style>
<script>
    (() => {
        window.tqColumnaMien ??= {
            aplicar(anclado, plegado, ancho) {
                const h = document.documentElement
                h.classList.toggle('tq-mien-anclado', !! anclado)
                h.classList.toggle('tq-cm-plegada', !! anclado && !! plegado)
                if (ancho) h.style.setProperty('--tq-cm-ancho', ancho + 'px')
                if (! anclado) h.classList.remove('tq-cm-abierta')
            },
        }
        @if ($prefs['anclado'])
            window.tqColumnaMien.aplicar(true, @js($prefs['plegado']), @js($prefs['ancho']))
        @endif
    })()
</script>
