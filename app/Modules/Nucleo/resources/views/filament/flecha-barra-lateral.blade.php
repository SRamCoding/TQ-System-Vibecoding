{{--
    Observación 18.5 (MV-159): la flecha junto al logo. Visible la barra, apunta a la izquierda («Ocultar la barra
    lateral»); oculta, a la derecha («Mostrar la barra lateral»). Cambia al instante y lo guarda para la próxima vez.
--}}
<div class="tq-flecha-barra tq-solo-escritorio" x-data="{ visible: @js($visible) }">
    <x-filament::icon-button color="gray" icon="heroicon-o-chevron-left" icon-size="lg" label="Ocultar la barra lateral" aria-controls="fi-main-sidebar" aria-expanded="true"
        x-show="visible" x-cloak
        x-on:click="visible = false; document.documentElement.classList.add('tq-barra-oculta'); $wire.guardar(false)" />
    <x-filament::icon-button color="gray" icon="heroicon-o-chevron-right" icon-size="lg" label="Mostrar la barra lateral" aria-controls="fi-main-sidebar" aria-expanded="false"
        x-show="! visible" x-cloak
        x-on:click="visible = true; document.documentElement.classList.remove('tq-barra-oculta'); $wire.guardar(true)" />
</div>
