{{-- Observaciones 19.7: el árbol de familias con sus ítems activos y sus botones. MV-193: se abre desde «⋯» en la ventana de una familia, solo con esa familia y sus subfamilias. --}}
<div class="tq-fam" style="display: flex; flex-direction: column; gap: 14px">
    <style>
        .tq-fam-fila { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-bottom: 1px solid rgba(127, 127, 127, .18) }
        .tq-fam-fila.raiz { background: rgba(127, 127, 127, .07); border-radius: 8px; border-bottom: 0; margin-top: 6px }
        .tq-fam-nombre { flex: 1; min-width: 0; font-size: 14px }
        .tq-fam-raiz { font-weight: 600 }
        .tq-fam-cod { font-family: ui-monospace, monospace; font-size: 11px; opacity: .55; margin-left: 6px }
        .tq-fam-num { font-variant-numeric: tabular-nums; font-size: 13px; min-width: 64px; text-align: right; opacity: .8 }
        .tq-fam-num.cero { opacity: .45 }
        .tq-fam-off { opacity: .55 }
        .tq-fam-chip { font-size: 11px; padding: 1px 8px; border-radius: 999px; background: rgba(127, 127, 127, .18); margin-left: 6px; white-space: nowrap }
        .tq-fam-botones { display: flex; align-items: center; gap: 2px }
        .tq-fam-ayuda { font-size: 13px; opacity: .7; margin: 0 }
    </style>

    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px">
        <p class="tq-fam-ayuda">Las flechas cambian el orden; una subfamilia con ítems no se borra: se desactiva y sus ítems la siguen mostrando.</p>
        @if (count($arbol) === 1 && $arbol[0]['es_activa'])
            <x-filament::button size="sm" color="gray" style="white-space: nowrap; flex-shrink: 0" wire:click="mountAction('crmCatalogoCrearFamilia', { padre: {{ $arbol[0]['id'] }} })">+ Subfamilia</x-filament::button>
        @endif
    </div>

    <div>
        <div class="tq-fam-fila" style="font-size: 11px; text-transform: uppercase; letter-spacing: .04em; opacity: .6; border-bottom: 0; padding-bottom: 0">
            <span class="tq-fam-nombre">Familia</span><span class="tq-fam-num">Ítems activos</span><span style="width: 196px"></span>
        </div>

        @foreach ($arbol as $i => $padre)
            @include('catalogo::familia-fila', ['f' => $padre, 'raiz' => true, 'primera' => $i === 0, 'ultima' => $i === count($arbol) - 1, 'padreActiva' => true])
            @foreach ($padre['hijas'] as $j => $hija)
                @include('catalogo::familia-fila', ['f' => $hija, 'raiz' => false, 'primera' => $j === 0, 'ultima' => $j === count($padre['hijas']) - 1, 'padreActiva' => $padre['es_activa']])
            @endforeach
            @if ($padre['hijas'] === [])
                <div class="tq-fam-fila"><span class="tq-fam-nombre tq-fam-ayuda" style="padding-left: 22px">Sin subfamilias</span></div>
            @endif
        @endforeach
    </div>
</div>
