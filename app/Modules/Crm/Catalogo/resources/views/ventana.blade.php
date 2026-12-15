{{--
    Observación 22.1 (MV-193): el cuerpo de la ventana al centro de una familia: chips de subfamilias con su cantidad, un
    buscador solo de esa familia y sus ítems activos en renglones, por urgencia (sin precio; precio viejo, el más viejo
    primero; luego el resto, del precio más viejo al más nuevo). Los descontinuados no salen aquí.
--}}
@php
    $buscar = mb_strtolower(trim($this->buscarEnFamilia));
    $sub = $this->sub;
    $renglones = array_values(array_filter($f['renglones'], fn (array $i): bool => ($sub === null || $i['familia_id'] === $sub)
        && \App\Modules\Crm\Catalogo\Services\TableroCatalogo::coincide($i, $buscar)));
    $chips = array_values(array_filter($f['subfamilias'], fn (array $s): bool => $s['es_activa'] || $s['activos'] > 0));
    $directos = count(array_filter($f['renglones'], fn (array $i): bool => $i['familia_id'] === $f['id']));
@endphp
@include('catalogo::estilos')
<div class="tq-cat-ventana-cuerpo">
    <div class="tq-cat-ventana-filtros">
        <div class="tq-cat-chips" role="group" aria-label="Subfamilias">
            <button type="button" class="tq-cat-chip" aria-pressed="{{ $sub === null ? 'true' : 'false' }}" wire:click="elegirSub(null)">Todas · {{ $f['activos'] }}</button>
            @foreach ($chips as $s)
                <button type="button" class="tq-cat-chip" aria-pressed="{{ $sub === $s['id'] ? 'true' : 'false' }}" wire:click="elegirSub({{ $s['id'] }})" wire:key="sub-{{ $s['id'] }}">{{ $s['nombre'] }}{{ $s['es_activa'] ? '' : ' (desactivada)' }} · {{ $s['activos'] }}</button>
            @endforeach
            @if ($directos > 0)
                <button type="button" class="tq-cat-chip" aria-pressed="{{ $sub === $f['id'] ? 'true' : 'false' }}" wire:click="elegirSub({{ $f['id'] }})">Sin subfamilia · {{ $directos }}</button>
            @endif
        </div>
        <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass" style="width: 15rem">
            <x-filament::input type="search" wire:model.live.debounce.300ms="buscarEnFamilia" placeholder="Buscar en {{ $f['nombre'] }}" aria-label="Buscar en {{ $f['nombre'] }}" />
        </x-filament::input.wrapper>
    </div>

    <div class="tq-cat-tabla">
        @include('catalogo::cabecera-renglones')
        @forelse ($renglones as $i)
            @include('catalogo::renglon', ['i' => $i])
        @empty
            <div class="tq-cat-vacio" style="margin-top: 10px">{{ $f['activos'] === 0 ? 'Esta familia todavía no tiene ítems activos.' : 'Ningún ítem coincide.' }}</div>
        @endforelse
    </div>
    <div class="tq-cat-ventana-pie">Mostrando {{ count($renglones) }} de {{ $f['activos'] }}</div>
</div>
