{{--
    Observación 22.3 (MV-195): el campo «Ícono» de una línea (lienzo contratos-cintas/Editar.dc.html). Se suelta o se
    elige un SVG; se lee en el navegador (sin subirlo aparte) y su texto queda en el formulario, así la vista previa
    cambia al instante. Solo SVG y hasta 100 KB (el servicio lo vuelve a revisar al guardar). Reemplazar y quitar.
    Observación 23.5 (MV-204): lo usan también las categorías de herramienta, con sus propias frases (`viewData`).
--}}
@php
    $ruta = $getStatePath();
    $base = \Illuminate\Support\Str::beforeLast($ruta, '.');
    $avisoColor ??= 'El archivo trae colores: se mostrará entero en el turquesa del recuadro.';
    $notaSinIcono ??= 'Sin ícono, la línea usa el genérico de contrato.';
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            svg: $wire.$entangle(@js($ruta)),
            archivo: $wire.$entangle(@js($base.'.icono_archivo')),
            detalle: $wire.$entangle(@js($base.'.icono_detalle')),
            error: null,
            encima: false,
            leer(f) {
                if (! f) return;
                this.error = null;
                if (! /\.svg$/i.test(f.name) && f.type !== 'image/svg+xml') { this.error = 'Solo archivos SVG.'; return; }
                if (f.size > 102400) { this.error = 'El archivo pesa ' + (f.size / 1024).toFixed(1) + ' KB: el tope es 100 KB.'; return; }
                f.text().then((t) => {
                    if (! /<svg[\s>]/i.test(t)) { this.error = 'El archivo no es un SVG.'; return; }
                    this.svg = t; this.archivo = f.name; this.detalle = (f.size / 1024).toFixed(1) + ' KB · sin guardar';
                });
            },
            get conColor() { return !! this.svg && /(fill|stroke)\s*[=:]\s*[&quot;']?\s*(?!none|currentcolor|transparent|inherit)[#a-z]/i.test(this.svg); },
            mascara(s) {
                if (! /<svg[^>]*\sxmlns=/i.test(s)) s = s.replace(/<svg/i, '<svg xmlns=&quot;http://www.w3.org/2000/svg&quot;');
                const u = 'url(&quot;data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(s))) + '&quot;)';
                return '-webkit-mask:' + u + ' center/contain no-repeat;mask:' + u + ' center/contain no-repeat';
            },
        }"
        class="tq-ls-campo"
    >
        <style>
            .tq-ls-soltar { display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center; padding: 18px; border: 1.5px dashed var(--gray-300); border-radius: 14px; cursor: pointer; }
            .dark .tq-ls-soltar { border-color: var(--gray-600); }
            .tq-ls-soltar[data-encima] { border-color: var(--primary-600); background: color-mix(in srgb, var(--primary-600) 6%, transparent); }
            .tq-ls-soltar-titulo { font-size: 13px; }
            .tq-ls-soltar-titulo b { color: var(--primary-600); font-weight: 600; }
            .dark .tq-ls-soltar-titulo b { color: var(--primary-400); }
            .tq-ls-soltar-nota { font-size: 11px; color: var(--gray-500); }
            .tq-ls-archivo { display: flex; align-items: center; gap: 10px; margin-top: 8px; padding: 10px 12px; border-radius: 10px; background: var(--gray-50); }
            .dark .tq-ls-archivo { background: rgb(255 255 255 / .04); }
            .tq-ls-archivo-nombre { display: block; font-size: 12px; font-family: ui-monospace, monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .tq-ls-archivo-detalle { display: block; font-size: 11px; color: var(--gray-500); }
            .tq-ls-aviso { margin-top: 8px; font-size: 11px; padding: 8px 10px; border-radius: 8px; color: var(--tq-ambar, #b45309); background: var(--tq-ambar-fondo, rgb(242 194 91 / .1)); }
            .tq-ls-error { margin-top: 8px; font-size: 12px; color: var(--danger-600); }
        </style>
        <input type="file" accept=".svg,image/svg+xml" style="display: none" x-ref="archivo" x-on:change="leer($event.target.files[0]); $event.target.value = ''">
        <div class="tq-ls-soltar" role="button" tabindex="0" :data-encima="encima"
            x-on:click="$refs.archivo.click()" x-on:keydown.enter.prevent="$refs.archivo.click()"
            x-on:dragover.prevent="encima = true" x-on:dragleave.prevent="encima = false"
            x-on:drop.prevent="encima = false; leer($event.dataTransfer.files[0])">
            <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-6 w-6 text-gray-400" />
            <span class="tq-ls-soltar-titulo">Suelta aquí un archivo SVG o <b>elígelo</b></span>
            <span class="tq-ls-soltar-nota">Solo SVG · hasta 100 KB · se verá en un solo color</span>
        </div>
        <p class="tq-ls-error" role="alert" x-show="error" x-text="error" x-cloak></p>
        <div class="tq-ls-archivo" x-show="svg" x-cloak>
            <span class="tq-linea-recuadro" style="width: 28px; height: 28px; border-radius: 8px"><span class="tq-linea-icono" :style="svg ? mascara(svg) + ';width:16px;height:16px' : ''"></span></span>
            <span style="flex: 1; min-width: 0">
                <span class="tq-ls-archivo-nombre" x-text="archivo || 'icono.svg'"></span>
                <span class="tq-ls-archivo-detalle" x-text="detalle"></span>
            </span>
            <x-filament::button size="sm" color="gray" x-on:click="$refs.archivo.click()">Reemplazar</x-filament::button>
            <x-filament::button size="sm" color="danger" outlined x-on:click="svg = null; archivo = null; detalle = null">Quitar</x-filament::button>
        </div>
        <p class="tq-ls-aviso" x-show="conColor" x-cloak>{{ $avisoColor }}</p>
        <p class="tq-ls-soltar-nota" x-show="! svg" x-cloak style="margin-top: 8px">{{ $notaSinIcono }}</p>
    </div>
</x-dynamic-component>
