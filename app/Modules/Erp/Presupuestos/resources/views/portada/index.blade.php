{{--
    La portada de Presupuestos (observación 20.4): filtros, tarjetas y panel con el patrón compartido de los documentos
    con versiones (`nucleo::filament.portada-versiones`); «Insumos» abre el catálogo encima de la lista, atenuada
    detrás (`?panel=insumos`, plan 2.10). Al pie, los últimos cambios.
--}}
<x-filament-panels::page>
    <div class="tq-catalogos">
        <div @class(['tq-catalogos-detras' => $panel !== null])>
            @include('nucleo::filament.portada-versiones', ['portada' => $portada])
        </div>
        @include('presupuestos::portada.panel', ['panel' => $panel])
    </div>
    @include('nucleo::filament.parties.ultimos-cambios', ['cambios' => $cambios])
</x-filament-panels::page>
