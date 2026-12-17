{{--
    Observación 25.11 (MV-238): arriba a la izquierda de toda ficha que se abre desde una portada, antes del título.
    Regresa a la portada como estaba (filtros, página y lugar), lo que recuerda `enlaces` en la pestaña. Uso:
    @include('nucleo::filament.volver', ['a' => 'Cobranzas', 'url' => Cobranzas::getUrl()])
--}}
@php($ruta = parse_url($url, PHP_URL_PATH) ?: '/')
<a href="{{ $url }}" wire:navigate class="tq-volver" data-tq-volver="{{ $ruta }}" @isset($estilo) style="{{ $estilo }}" @endisset>
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"></path></svg>Volver a {{ $a }}
</a>
