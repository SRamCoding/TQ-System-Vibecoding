{{--
    Observación 21.2 (MV-179): el selector de periodo de toda pantalla que se mira por año. Chips «anterior · actual ·
    siguiente» y, al lado, «Años anteriores» con los años más viejos que tienen datos en la pantalla. Elegir uno pone la
    propiedad de la página (por defecto `anio`, con #[Url]) y queda en la dirección. Si `$soloLectura` y el año ya
    pasó, avisa que se ve pero no se edita.

    Recibe: $anio (int, el elegido), $conDatos (list<int>), ?$propiedad ('anio'), ?$soloLectura (false).
--}}
@php
    $propiedad ??= 'anio';
    $chips = \App\Modules\Nucleo\Tiempo\Periodo::chips();
    $anteriores = \App\Modules\Nucleo\Tiempo\Periodo::anteriores($conDatos ?? [], (int) $anio);
    $cerrado = ($soloLectura ?? false) && \App\Modules\Nucleo\Tiempo\Periodo::cerrado((int) $anio);
@endphp
<div class="tq-per" role="group" aria-label="Año">
    @once
        <style>
            .tq-per { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 6px; }
            .tq-per-chip { display: inline-flex; align-items: center; height: 32px; padding: 0 12px; border-radius: 999px; border: 1px solid var(--gray-200); background: #fff; color: var(--gray-950); font: inherit; font-size: 13px; font-weight: 500; cursor: pointer; font-variant-numeric: tabular-nums; }
            .tq-per-chip:hover { border-color: var(--gray-300); }
            .tq-per-chip[aria-pressed="true"] { background: var(--gray-950); border-color: var(--gray-950); color: #fff; }
            .tq-per-sel { height: 32px; border-radius: 999px; border: 1px solid var(--gray-200); background: #fff; color: var(--gray-700); font: inherit; font-size: 13px; padding: 0 30px 0 12px; cursor: pointer; }
            .tq-per-sel[data-elegido="1"] { background-color: var(--gray-950); border-color: var(--gray-950); color: #fff; }
            .tq-per-cerrado { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; color: var(--gray-500); margin-left: 4px; }
            .tq-per-cerrado svg { width: 14px; height: 14px; }
            .dark .tq-per-chip, .dark .tq-per-sel { background: rgb(255 255 255 / 0.05); border-color: rgb(255 255 255 / 0.12); color: var(--gray-200); }
            .dark .tq-per-chip[aria-pressed="true"], .dark .tq-per-sel[data-elegido="1"] { background: var(--gray-100); border-color: var(--gray-100); color: var(--gray-950); }
            .dark .tq-per-sel option { background: var(--gray-900); color: var(--gray-100); }
            .dark .tq-per-cerrado { color: var(--gray-400); }
        </style>
    @endonce
    @foreach ($chips as $a)
        <button type="button" class="tq-per-chip" wire:click="$set('{{ $propiedad }}', {{ $a }})" aria-pressed="{{ (int) $anio === $a ? 'true' : 'false' }}">{{ $a }}</button>
    @endforeach
    @if ($anteriores !== [])
        @php $elegidoViejo = in_array((int) $anio, $anteriores, true); @endphp
        <select class="tq-per-sel" aria-label="Años anteriores" data-elegido="{{ $elegidoViejo ? '1' : '0' }}" x-on:change="$wire.set('{{ $propiedad }}', parseInt($event.target.value, 10))">
            <option value="" disabled @selected(! $elegidoViejo)>Años anteriores</option>
            @foreach ($anteriores as $a)
                <option value="{{ $a }}" @selected((int) $anio === $a)>{{ $a }}</option>
            @endforeach
        </select>
    @endif
    @if ($cerrado)
        <span class="tq-per-cerrado">{{ svg('heroicon-o-lock-closed') }} Año cerrado: se ve, no se edita</span>
    @endif
</div>
