{{--
    Observación 13.4 (MV-124): Fichas laborales tiene dos pestañas, Personas y Planilla (esta solo con el permiso de
    planilla), como Asignación y Tareo en «Personal en proyectos». Recibe `$activa` ('personas' | 'planilla').
--}}
<div class="tq-pp-pestanas" style="max-width: 100%; overflow-x: auto">
    <x-filament::tabs label="Fichas laborales" contained>
        <x-filament::tabs.item tag="a" data-tq-interna href="/fichas-laborales" :active="$activa === 'personas'" icon="heroicon-o-identification">Personas</x-filament::tabs.item>
        @if (\App\Modules\Erp\Personal\Services\PersonasService::puedeVerPagos())
            <x-filament::tabs.item tag="a" data-tq-interna href="/planilla" :active="$activa === 'planilla'" icon="heroicon-o-banknotes">Planilla</x-filament::tabs.item>
        @endif
    </x-filament::tabs>
</div>
