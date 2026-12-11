{{--
    La portada de Cotizaciones (observación 20.4): filtros, tarjetas y panel con el patrón compartido de los documentos
    con versiones (`nucleo::filament.portada-versiones`); al pie, los últimos cambios.
--}}
<x-filament-panels::page>
    @include('nucleo::filament.portada-versiones', ['portada' => $portada])
    @include('nucleo::filament.parties.ultimos-cambios', ['cambios' => $cambios])
</x-filament-panels::page>
