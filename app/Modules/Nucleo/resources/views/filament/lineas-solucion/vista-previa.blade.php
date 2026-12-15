{{--
    Observación 22.3 (MV-195): la vista previa del ícono en tres tamaños (franja de un contrato, tarjeta del catálogo,
    chip), en el turquesa del recuadro. Lee el mismo SVG del formulario: cambia apenas se suelta otro.
--}}
@php
    $base = \Illuminate\Support\Str::beforeLast($getStatePath(), '.');
@endphp
<div
    x-data="{
        svg: $wire.$entangle(@js($base.'.icono_svg')),
        nombre: $wire.$entangle(@js($base.'.nombre')),
        generico: @js(\App\Modules\Nucleo\Services\LineasSolucionService::ICONO_GENERICO),
        mascara(s, px) {
            s = s || this.generico;
            if (! /<svg[^>]*\sxmlns=/i.test(s)) s = s.replace(/<svg/i, '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot;');
            const u = 'url(&quot;data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(s))) + '&quot;)';
            return '-webkit-mask:' + u + ' center/contain no-repeat;mask:' + u + ' center/contain no-repeat;width:' + px + 'px;height:' + px + 'px';
        },
    }"
    class="tq-ls-previa"
>
    {!! \App\Modules\Nucleo\Services\LineasSolucionService::estilos() !!}
    <style>
        .tq-ls-previa { display: flex; flex-direction: column; gap: 10px; }
        .tq-ls-previa-titulo { font-size: 12px; font-weight: 500; color: var(--gray-700); }
        .dark .tq-ls-previa-titulo { color: var(--gray-300); }
        .tq-ls-previa-caja { border-radius: 14px; overflow: hidden; background: var(--gray-50); border: 1px solid var(--tq-borde, rgb(0 0 0 / .06)); }
        .dark .tq-ls-previa-caja { background: rgb(255 255 255 / .04); }
        .tq-ls-previa-franja { position: relative; height: 96px; display: flex; align-items: center; padding-left: 18px; background: #e3f6f8; }
        .dark .tq-ls-previa-franja { background: #1a3035; }
        .tq-ls-previa-estado { position: absolute; right: 10px; top: 10px; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; background: #dcfce7; color: #166534; }
        .dark .tq-ls-previa-estado { background: #14532d; color: #86efac; }
        .tq-ls-previa-pie { padding: 10px 14px 12px; font-size: 11px; color: var(--gray-500); }
        .tq-ls-previa-fila { display: flex; align-items: center; gap: 12px; padding: 12px 14px; }
        .tq-ls-previa-chip { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; padding: 5px 10px; border-radius: 999px; background: var(--tq-superficie-elevada, #fff); color: #0e7490; border: 1px solid var(--tq-borde, rgb(0 0 0 / .08)); }
        .dark .tq-ls-previa-chip { color: #5ee6ff; background: rgb(0 0 0 / .2); }
        .tq-ls-previa-chip span:last-child { color: var(--gray-800); }
        .dark .tq-ls-previa-chip span:last-child { color: var(--gray-100); }
    </style>
    <span class="tq-ls-previa-titulo">Vista previa</span>
    <div class="tq-ls-previa-caja">
        <div class="tq-ls-previa-franja">
            <span class="tq-linea-recuadro" style="width: 64px; height: 64px; border-radius: 16px"><span class="tq-linea-icono" :style="mascara(svg, 34)"></span></span>
            <span class="tq-ls-previa-estado">Vigente</span>
        </div>
        <div class="tq-ls-previa-pie">En la tarjeta de un contrato</div>
    </div>
    <div class="tq-ls-previa-caja tq-ls-previa-fila">
        <span class="tq-linea-recuadro" style="width: 52px; height: 52px; border-radius: 14px"><span class="tq-linea-icono" :style="mascara(svg, 28)"></span></span>
        <span class="tq-ls-previa-pie" style="padding: 0">En el catálogo de líneas</span>
    </div>
    <div class="tq-ls-previa-caja tq-ls-previa-fila">
        <span class="tq-ls-previa-chip"><span class="tq-linea-icono" :style="mascara(svg, 14)"></span><span x-text="nombre || 'Nueva línea'"></span></span>
        <span class="tq-ls-previa-pie" style="padding: 0">En chips y selectores</span>
    </div>
</div>
