{{--
    Observación 23.5 (MV-204): la vista previa del ícono de una categoría, al instante, como se verá en la tarjeta de una
    herramienta sin foto (el ícono en su recuadro al lado del nombre; sin ícono, solo el nombre, más grande) y en el
    filtro de la portada. Lee el mismo SVG del formulario.
--}}
@php
    $base = \Illuminate\Support\Str::beforeLast($getStatePath(), '.');
@endphp
<div
    x-data="{
        svg: $wire.$entangle(@js($base.'.icono_svg')),
        nombre: $wire.$entangle(@js($base.'.nombre')),
        mascara(s, px) {
            if (! s) return '';
            if (! /<svg[^>]*\sxmlns=/i.test(s)) s = s.replace(/<svg/i, '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot;');
            const u = 'url(&quot;data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(s))) + '&quot;)';
            return '-webkit-mask:' + u + ' center/contain no-repeat;mask:' + u + ' center/contain no-repeat;width:' + px + 'px;height:' + px + 'px';
        },
    }"
    class="tq-chp"
>
    {!! \App\Modules\Nucleo\Services\LineasSolucionService::estilos() !!}
    <style>
        .tq-chp { display: flex; flex-direction: column; gap: 10px; }
        .tq-chp-titulo { font-size: 12px; font-weight: 500; color: var(--gray-700); }
        .dark .tq-chp-titulo { color: var(--gray-300); }
        .tq-chp-caja { border-radius: 12px; background: var(--tq-superficie-elevada, #fff); border: 1px solid var(--tq-borde, rgb(0 0 0 / .08)); }
        .dark .tq-chp-caja { background: rgb(255 255 255 / .04); border-color: rgb(255 255 255 / .1); }
        .tq-chp-tarjeta { padding: 12px 14px 14px; }
        .tq-chp-arriba { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; font-size: 11px; }
        .tq-chp-estado { font-weight: 600; padding: 3px 9px; border-radius: 999px; background: #dcfce7; color: #166534; }
        .dark .tq-chp-estado { background: #14532d; color: #86efac; }
        .tq-chp-codigo { margin-left: auto; color: var(--gray-500); }
        .tq-chp-nombre { font-weight: 650; line-height: 1.25; letter-spacing: -.01em; color: var(--gray-950); }
        .dark .tq-chp-nombre { color: var(--gray-50); }
        .tq-chp-pie { padding: 0 14px 10px; font-size: 11px; color: var(--gray-500); }
        .tq-chp-fila { display: flex; align-items: center; gap: 8px; padding: 10px 14px; font-size: 13px; }
    </style>
    <span class="tq-chp-titulo">Vista previa</span>
    <div class="tq-chp-caja">
        <div class="tq-chp-tarjeta">
            <div class="tq-chp-arriba"><span class="tq-chp-estado">Disponible</span><span class="tq-chp-codigo">HER-0001</span></div>
            <div style="display: flex; align-items: center; gap: 12px">
                <span class="tq-linea-recuadro" x-show="svg" style="width: 44px; height: 44px; border-radius: 11px"><span class="tq-linea-icono" :style="mascara(svg, 24)"></span></span>
                <span class="tq-chp-nombre" :style="'font-size:' + (svg ? '17px' : '19px')">Herramienta de ejemplo</span>
            </div>
        </div>
        <div class="tq-chp-pie" x-text="svg ? 'En la tarjeta de una herramienta sin foto' : 'Sin ícono: solo el nombre, más grande'"></div>
    </div>
    <div class="tq-chp-caja tq-chp-fila">
        <span x-show="svg" style="display: inline-flex; color: #0e7490"><span class="tq-linea-icono" :style="mascara(svg, 16)"></span></span>
        <span x-text="nombre || 'Nueva categoría'"></span>
        <span class="tq-chp-pie" style="padding: 0; margin-left: auto">En los filtros</span>
    </div>
</div>
