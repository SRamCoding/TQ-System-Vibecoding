{{--
    Observación 21.14 (MV-191): el pie único de toda lista de tarjetas. A la izquierda «Mostrando 1–9 de 14 <nombre>»;
    a la derecha «‹ Anterior · 1 · 2 · Siguiente ›», la página actual rellena en el azul de la franja, Anterior y
    Siguiente apagados en la primera y la última. Recibe `$pie` (de `PaginaDeTarjetas`) y, si la página usa el
    paginador de Livewire, `$metodo` (por defecto `irAPagina`) y `$argumento` (el nombre de la página).
    MV-221: también es el pie de las tablas de Filament.
--}}
@php
    $metodo ??= 'irAPagina';
    $tqArg = isset($argumento) ? ", '{$argumento}'" : '';
    ['pagina' => $p, 'ultima' => $u] = $pie;
    $numeros = $u <= 7 ? range(1, $u) : array_values(array_unique(array_filter([1, $p - 1, $p, $p + 1, $u], fn ($n) => $n >= 1 && $n <= $u)));
    sort($numeros);
@endphp
@if ($pie['total'] > 0)
    <style>
        .tq-pag { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 4px; font-size: 13px; color: var(--tq-texto-suave, #716B62); }
        .tq-pag b { font-weight: 600; color: var(--tq-texto, #24221E); font-variant-numeric: tabular-nums; }
        .tq-pag nav { display: inline-flex; align-items: center; gap: 4px; }
        .tq-pag button { min-width: 32px; height: 32px; padding: 0 10px; border-radius: 9px; border: 0; background: transparent; color: var(--tq-texto, #24221E); font: inherit; font-size: 13px; font-weight: 500; cursor: pointer; font-variant-numeric: tabular-nums; }
        .tq-pag button:hover:not(:disabled):not([aria-current="page"]) { background: color-mix(in oklab, var(--primary-600) 10%, transparent); }
        .tq-pag button[aria-current="page"] { background: var(--primary-600); color: #fff; font-weight: 650; cursor: default; }
        .tq-pag button:disabled { opacity: .4; cursor: default; }
        .tq-pag .sep { color: var(--tq-texto-suave, #A39C91); padding: 0 2px; }
        .tq-pag-tabla { padding: 10px 16px; }
        .dark .tq-pag b, .dark .tq-pag button { color: var(--tq-texto, #EEEAE2); }
        .dark .tq-pag button[aria-current="page"] { background: var(--primary-500); color: #fff; }
        .dark .tq-pag button:hover:not(:disabled):not([aria-current="page"]) { background: color-mix(in oklab, var(--primary-400) 16%, transparent); }
    </style>
    <div class="tq-pag" x-data x-on:click="if ($event.target.closest('button')) { const l = $el.parentElement; if (l.getBoundingClientRect().top < 0) l.scrollIntoView({ behavior: 'smooth', block: 'start' }) }">
        <span>Mostrando <b>{{ $pie['desde'] }}–{{ $pie['hasta'] }}</b> de <b>{{ $pie['total'] }}</b>{{ $pie['nombre'] !== '' ? ' '.$pie['nombre'] : '' }}</span>
        @if ($u > 1)
            <nav aria-label="Páginas">
                <button type="button" wire:click="{{ $metodo }}({{ $p - 1 }}{!! $tqArg !!})" @disabled($p <= 1)>‹ Anterior</button>
                @foreach ($numeros as $i => $n)
                    @if ($i > 0 && $n - $numeros[$i - 1] > 1)<span class="sep">…</span>@endif
                    <button type="button" wire:click="{{ $metodo }}({{ $n }}{!! $tqArg !!})" @if ($n === $p) aria-current="page" @endif aria-label="Página {{ $n }}">{{ $n }}</button>
                @endforeach
                <button type="button" wire:click="{{ $metodo }}({{ $p + 1 }}{!! $tqArg !!})" @disabled($p >= $u)>Siguiente ›</button>
            </nav>
        @endif
    </div>
@endif
