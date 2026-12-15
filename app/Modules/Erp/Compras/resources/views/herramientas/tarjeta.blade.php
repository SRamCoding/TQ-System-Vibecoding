{{--
    Observación 23.4 (MV-203): la tarjeta de una herramienta (lienzo Herramientas.dc.html). Arriba el estado y el código;
    si tiene foto, la foto arriba y la tarjeta crece; si no, el ícono de su categoría en un recuadro al lado del nombre;
    si la categoría no tiene ícono, solo el nombre, más grande. Categoría y marca; el aviso de calibración; al pie dónde
    está y, si está en obra, quién la tiene y cuántos días lleva fuera (atrasada, en ámbar). Clic: su ficha al centro.
--}}
@php
    $tam = $h['foto'] !== null ? '15px' : ($h['svg'] !== null || mb_strlen($h['nombre']) > 26 ? '17px' : '19px');
@endphp
<div class="tq-hr-tarjeta" role="button" tabindex="0" wire:key="her-{{ $h['id'] }}" aria-label="{{ $h['nombre'] }} · {{ $h['estadoNombre'] }}"
    wire:click="mountAction('ficha', { id: {{ $h['id'] }} })" x-on:keydown.enter.prevent="$wire.mountAction('ficha', { id: {{ $h['id'] }} })">
    @if ($h['foto'] !== null)
        <div class="tq-hr-foto">
            <img src="{{ $h['foto'] }}" alt="Foto de {{ $h['nombre'] }}" loading="lazy">
            <span class="tq-hr-pastilla" data-estado="{{ $h['estado'] }}">{{ $h['estadoNombre'] }}</span>
        </div>
    @endif
    <div class="tq-hr-cuerpo-tarjeta">
        <div class="tq-hr-arriba">
            @if ($h['foto'] === null)
                <span class="tq-hr-pastilla" data-estado="{{ $h['estado'] }}">{{ $h['estadoNombre'] }}</span>
            @endif
            <span class="tq-hr-codigo">{{ $h['codigo'] }}</span>
            @if ($h['foto'] === null && $puedeMover)
                <button type="button" class="tq-hr-camara" title="Subir foto" aria-label="Subir foto de {{ $h['nombre'] }}" wire:click.stop="mountAction('foto', { id: {{ $h['id'] }} })" x-on:keydown.enter.stop>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                </button>
            @endif
        </div>
        <div class="tq-hr-nombre-fila">
            @if ($h['foto'] === null && $h['svg'] !== null)
                <span class="tq-linea-recuadro" style="width: 44px; height: 44px; border-radius: 11px">{!! \App\Modules\Erp\Compras\Services\CategoriasHerramientaService::icono($h['svg'], 24) !!}</span>
            @endif
            <div class="tq-hr-nombre" style="font-size: {{ $tam }}">{{ $h['nombre'] }}</div>
        </div>
        <div class="tq-hr-cat"><span class="tq-hr-cat-punto"></span><span>{{ $h['categoria'] }}{{ $h['marca'] ? ' · '.$h['marca'] : '' }}</span></div>
        @if ($h['calibracion'] !== null)
            <div class="tq-hr-aviso" data-tono="{{ $h['calibracion']['tono'] }}">{{ $h['calibracion']['texto'] }}</div>
        @endif
        <div class="tq-hr-pie">
            @if ($h['quien'] !== null)
                <span class="tq-hr-avatar" style="background: {{ $h['colorPersona'] }}" aria-hidden="true">{{ $h['iniciales'] }}</span>
            @endif
            <div class="tq-hr-lugar">
                @if ($h['quien'] !== null)
                    <span class="tq-hr-quien">{{ $h['quien'] }}</span>
                @endif
                <span title="{{ $h['proyecto'] ?? $h['lugar'] }}">{{ $h['lugar'] }}</span>
            </div>
            @if ($h['diasFuera'] !== null)
                <span class="tq-hr-dias" @if ($h['atrasada']) data-atrasada title="Atrasada: debía volver el {{ $h['debeVolver'] }}" @endif>
                    {{ $h['diasFuera'] }} {{ $h['diasFuera'] === 1 ? 'día' : 'días' }} fuera
                </span>
            @endif
        </div>
    </div>
</div>
