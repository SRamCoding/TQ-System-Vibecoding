{{--
    Personal en proyectos: las dos pestañas arriba de Asignación y Tareo (una sola caja en el inicio). Son enlaces, como
    las vistas de Oportunidades; cada una conserva su pantalla. Recibe `$activa` ('asignacion' | 'tareo').
--}}
<div class="tq-pp-pestanas">
    <style>
        .tq-pp-pestanas { max-width: 100%; overflow-x: auto; }
        .tq-pp-pestanas .fi-tabs-item:focus-visible { outline: 2px solid var(--primary-600); outline-offset: -2px; }
        .dark .tq-pp-pestanas .fi-tabs-item:focus-visible { outline-color: var(--primary-400); }
    </style>
    <x-filament::tabs label="Personal en proyectos" contained>
        <x-filament::tabs.item tag="a" data-tq-interna href="/asignacion" :active="$activa === 'asignacion'" icon="heroicon-o-user-group">
            Asignación
        </x-filament::tabs.item>
        <x-filament::tabs.item tag="a" data-tq-interna href="/tareo" :active="$activa === 'tareo'" icon="heroicon-o-clock">
            Tareo
        </x-filament::tabs.item>
    </x-filament::tabs>
</div>
