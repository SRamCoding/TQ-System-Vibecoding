{{-- MV-226: en la pantalla propia de una lista, dónde se está y cómo volver a todas. Recibe `$aqui`. --}}
<nav aria-label="Ruta" style="font-size: 13px; color: var(--tq-texto-suave, var(--gray-500)); display: flex; gap: 6px; align-items: center">
    <a href="{{ \App\Modules\Nucleo\Navegacion\Proceso::Directorio->url() }}" wire:navigate class="hover:underline">Directorio</a><span aria-hidden="true">›</span>
    <a href="{{ \App\Modules\Nucleo\Filament\Pages\Catalogos::getUrl() }}" wire:navigate class="hover:underline">Listas</a><span aria-hidden="true">›</span>
    <b aria-current="page" style="font-weight: 600; color: var(--tq-texto, inherit)">{{ $aqui }}</b>
</nav>
