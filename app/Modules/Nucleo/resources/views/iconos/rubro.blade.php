{{--
    Observación 21.9 (MV-186): un ícono del set único del sistema (App\Modules\Nucleo\Iconos\Icono), en trazo de 1.5 sobre
    24 px, del color del texto (currentColor). Uso: @include('nucleo::iconos.rubro', ['icono' => 'edificio', 'tam' => 20]).
    Sin ícono, o con una clave que no existe, la billetera.
--}}
@php
    $i = $icono instanceof \App\Modules\Nucleo\Iconos\Icono ? $icono : \App\Modules\Nucleo\Iconos\Icono::de($icono ?? null);
    $tam = $tam ?? 20;
    $clase = $clase ?? '';
@endphp
@if ($i->heroicon() !== null)
    {{ svg('heroicon-o-'.$i->heroicon(), $clase, ['width' => $tam, 'height' => $tam, 'aria-hidden' => 'true', 'style' => 'flex: none']) }}
@else
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="{{ $tam }}" height="{{ $tam }}" class="{{ $clase }}" aria-hidden="true" style="flex: none"><g stroke-linecap="round" stroke-linejoin="round">
@switch($i->value)
    @case('escoba')
        <path d="M19.5 4.5 13.13 10.88" /><path d="m10.5 9 4.5 4.5" /><path d="M10.5 9 5.4 14.1a4.5 4.5 0 0 0-1.32 3.18v2.97h2.97A4.5 4.5 0 0 0 10.23 18.93L15 13.5" /><path d="m7.5 15.75-1.5 1.5M10.13 16.13l-1.88 1.87" />
        @break
    @case('escudo-candado')
        <path d="M12 2.71A11.96 11.96 0 0 1 3.6 6 12 12 0 0 0 3 9.75c0 5.59 3.82 10.29 9 11.62 5.18-1.33 9-6.03 9-11.62 0-1.31-.21-2.57-.6-3.75h-.15c-3.2 0-6.1-1.25-8.25-3.29Z" /><rect x="9.38" y="11.25" width="5.25" height="4.13" rx=".75" /><path d="M10.5 11.25v-1.13a1.5 1.5 0 0 1 3 0v1.13" />
        @break
    @case('documento-sello')
        <path d="M12.75 21H6.75a1.5 1.5 0 0 1-1.5-1.5v-15A1.5 1.5 0 0 1 6.75 3h6.75l4.5 4.5v3" /><path d="M13.5 3v4.5H18" /><path d="M8.25 10.5h4.5M8.25 13.5h3" /><circle cx="16.88" cy="15.75" r="2.63" /><path d="m15.75 18.15-.5 3.6 1.63-.9 1.62.9-.5-3.6" />
        @break
    @case('medalla')
        <path d="M8.63 11.63 6 3h3.75l2.25 5.25L14.25 3H18l-2.63 8.63" /><circle cx="12" cy="15.38" r="4.88" /><path d="m12 13.13.69 1.39 1.53.22-1.11 1.08.26 1.52L12 16.62l-1.37.72.26-1.52-1.11-1.08 1.53-.22Z" />
        @break
    @case('casco')
        <path d="M2.25 17.25a1.5 1.5 0 0 0 1.5 1.5h16.5a1.5 1.5 0 0 0 1.5-1.5H2.25Z" /><path d="M4.5 17.25v-1.5a7.5 7.5 0 0 1 15 0v1.5" /><path d="M9.75 8.63V6.75A.75.75 0 0 1 10.5 6h3a.75.75 0 0 1 .75.75v1.88" /><path d="M9.75 8.63v3.37M14.25 8.63v3.37" />
        @break
    @case('maleta')
        <rect x="6" y="6.75" width="12" height="12.75" rx="1.5" /><path d="M9.75 6.75V4.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75v2.25" /><path d="M9.75 10.5v5.25M14.25 10.5v5.25" /><path d="M8.25 19.5v1.5M15.75 19.5v1.5" />
        @break
    @case('surtidor')
        <path d="M5.25 20.25V5.25a1.5 1.5 0 0 1 1.5-1.5h5.25a1.5 1.5 0 0 1 1.5 1.5v15" /><path d="M3.75 20.25h11.25" /><rect x="7.13" y="6.38" width="4.5" height="3.75" rx=".5" /><path d="M13.5 9.75h1.5a1.5 1.5 0 0 1 1.5 1.5v4.88a1.31 1.31 0 0 0 2.63 0V8.25L17.25 6" />
        @break
    @case('auto-herramienta')
        <path d="M4.5 16.5h-.75A.75.75 0 0 1 3 15.75v-3l2.06-4.12a1.5 1.5 0 0 1 1.34-.83h6.95a1.5 1.5 0 0 1 1.34.83l1.56 3.12" /><path d="M3 12.75h10.5" /><circle cx="6.75" cy="16.5" r="1.5" /><circle cx="12.75" cy="16.5" r="1.5" /><path d="M8.25 16.5h3" /><path d="M20.47 13.03a2.25 2.25 0 0 0-2.94 2.94l-2.6 2.6a.92.92 0 0 0 1.3 1.3l2.6-2.6a2.25 2.25 0 0 0 2.94-2.94l-1.3 1.3-1.3-.4-.4-1.3Z" />
        @break
    @case('senal')
        <rect x="6.75" y="3" width="10.5" height="10.5" rx="1.5" /><path d="M12 13.5v7.5M9.75 21h4.5" /><path d="M10.88 11.25v-6h1.68a1.88 1.88 0 0 1 0 3.75h-1.68" />
        @break
    @case('gota')
        <path d="M12 3.75c-3.38 3.94-5.25 7.03-5.25 9.75a5.25 5.25 0 0 0 10.5 0c0-2.72-1.87-5.81-5.25-9.75Z" /><path d="M9.75 14.25A2.25 2.25 0 0 0 12 16.5" />
        @break
    @case('silla')
        <rect x="7.5" y="3.75" width="9" height="7.5" rx="1.5" /><rect x="5.25" y="11.25" width="13.5" height="3" rx=".75" /><path d="M7.5 14.25v6M16.5 14.25v6" />
        @break
    @case('taza')
        <path d="M4.5 9.75h12v4.5a4.5 4.5 0 0 1-4.5 4.5H9a4.5 4.5 0 0 1-4.5-4.5v-4.5Z" /><path d="M16.5 11.25h1.13a2.25 2.25 0 0 1 0 4.5h-1.5" /><path d="M8.25 3.75c-.75.75-.75 1.5 0 2.25s.75 1.5 0 2.25M12.75 3.75c-.75.75-.75 1.5 0 2.25s.75 1.5 0 2.25" /><path d="M3.75 21h13.5" />
        @break
    @case('sello')
        <circle cx="12" cy="5.25" r="2.25" /><path d="M10.88 7.2v3.3M13.13 7.2v3.3" /><path d="M4.5 13.5a3 3 0 0 1 3-3h9a3 3 0 0 1 3 3v1.5h-15v-1.5Z" /><path d="M4.5 18.75h15" />
        @break
@endswitch
</g></svg>
@endif
