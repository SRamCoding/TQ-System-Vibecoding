{{-- Observaciones 19.7: una fila del panel «Familias» (familia o subfamilia) con sus botones. --}}
<div class="tq-fam-fila {{ $raiz ? 'raiz' : '' }}" wire:key="fam-{{ $f['id'] }}">
    <span class="tq-fam-nombre {{ $raiz ? 'tq-fam-raiz' : '' }} {{ $f['es_activa'] && $padreActiva ? '' : 'tq-fam-off' }}" style="{{ $raiz ? '' : 'padding-left: 22px' }}">
        {{ $raiz ? '' : '› ' }}{{ $f['nombre'] }}<span class="tq-fam-cod">{{ $f['codigo'] }}</span>
        @if (! $f['es_activa'])
            <span class="tq-fam-chip">Desactivada</span>
        @elseif (! $padreActiva)
            <span class="tq-fam-chip">Su familia está desactivada</span>
        @endif
    </span>
    <span class="tq-fam-num {{ $f['activos'] === 0 ? 'cero' : '' }}">{{ $f['activos'] }}</span>
    <span class="tq-fam-botones" style="width: 228px; justify-content: flex-end">
        <x-filament::icon-button icon="heroicon-m-arrow-up" color="gray" size="sm" label="Subir" tooltip="Subir" :disabled="$primera" wire:click="moverFamilia({{ $f['id'] }}, -1)" />
        <x-filament::icon-button icon="heroicon-m-arrow-down" color="gray" size="sm" label="Bajar" tooltip="Bajar" :disabled="$ultima" wire:click="moverFamilia({{ $f['id'] }}, 1)" />
        <x-filament::icon-button icon="heroicon-m-pencil-square" color="gray" size="sm" label="Renombrar" tooltip="Renombrar" wire:click="mountAction('crmCatalogoRenombrarFamilia', { id: {{ $f['id'] }} })" />
        @if ($raiz)
            <x-filament::icon-button icon="heroicon-m-arrows-right-left" color="gray" size="sm" label="Cambiar de línea" tooltip="Cambiar de línea" wire:click="mountAction('crmCatalogoCambiarLineaFamilia', { id: {{ $f['id'] }} })" />
            <x-filament::icon-button icon="heroicon-m-plus" color="gray" size="sm" label="Crear subfamilia" tooltip="Crear subfamilia" :disabled="! $f['es_activa']" wire:click="mountAction('crmCatalogoCrearFamilia', { padre: {{ $f['id'] }} })" />
        @endif
        @if ($f['es_activa'])
            <x-filament::icon-button icon="heroicon-m-pause-circle" color="warning" size="sm" label="Desactivar" tooltip="Desactivar" wire:click="mountAction('crmCatalogoDesactivarFamilia', { id: {{ $f['id'] }} })" />
        @else
            <x-filament::icon-button icon="heroicon-m-play-circle" color="success" size="sm" label="Reactivar" tooltip="Reactivar" wire:click="mountAction('crmCatalogoReactivarFamilia', { id: {{ $f['id'] }} })" />
        @endif
        @if ($f['items'] === 0 && ($f['hijas'] ?? []) === [])
            <x-filament::icon-button icon="heroicon-m-trash" color="danger" size="sm" label="Borrar" tooltip="Borrar (no tiene ítems)" wire:click="mountAction('crmCatalogoBorrarFamilia', { id: {{ $f['id'] }} })" />
        @endif
    </span>
</div>
