{{-- MV-221: las tablas de Filament llevan el mismo pie que las demás listas (reemplaza la vista de Filament). --}}
@props(['currentPageOptionProperty' => 'tableRecordsPerPage', 'extremeLinks' => false, 'paginator', 'pageOptions' => []])
<div {{ $attributes->class(['tq-pag-tabla']) }}>
    @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        @include('nucleo::filament.paginacion-tarjetas', ['pie' => \App\Modules\Nucleo\Filament\Paginacion::pieDe($paginator), 'metodo' => 'gotoPage', 'argumento' => $paginator->getPageName()])
    @else
        <x-filament::button color="gray" size="sm" wire:click="previousPage('{{ $paginator->getPageName() }}')" :disabled="$paginator->onFirstPage()">‹ Anterior</x-filament::button>
        <x-filament::button color="gray" size="sm" wire:click="nextPage('{{ $paginator->getPageName() }}')" :disabled="! $paginator->hasMorePages()">Siguiente ›</x-filament::button>
    @endif
</div>
