{{--
    Observación 20.1 (MV-174): los avisos de una tarjeta con portada, en cintas diagonales que la cruzan por el medio,
    como un sello. Una sola pieza para todo el sistema. Recibe `$avisos`: lista de ['texto' => 'COSTO EN RIESGO',
    'corto' => 'SOBRECOSTO', 'tono' => 'coral'|'ambar'], ya ordenada de más grave a menos (coral antes que ámbar).
    - Una cinta: el texto completo. Dos o tres: la frase corta de cada una, más delgadas cuantas más hay.
    - Hasta tres a la vista; con más, la tercera dice «+N MÁS».
    - Juntas nunca tapan más de la mitad de la portada: su grosor sale del alto de la portada (unidades de contenedor). Coral con texto blanco; ámbar (de la barra, 19.5) con texto
      oscuro (AA). Va dentro del contenedor de la portada (posición relativa, overflow oculto).
--}}
@php
    $avisos = array_values($avisos ?? []);
    $n = count($avisos);
    $vista = $n > 3 ? [...array_slice($avisos, 0, 2), ['texto' => '+'.($n - 2).' MÁS', 'corto' => '+'.($n - 2).' MÁS', 'tono' => $avisos[2]['tono']]] : $avisos;
    $k = count($vista);
    [$alto, $letra] = match (true) { $k <= 1 => [15, 15], $k === 2 => [11.5, 12], default => [9.5, 10.5] };
@endphp
@if ($k > 0)
    @once
        <style>
            .tq-cintas { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 1; container-type: size; }
            .tq-cintas-banda { position: absolute; left: -30%; width: 160%; top: 50%; transform: translateY(-50%) rotate(-14deg); display: flex; flex-direction: column; gap: 3px; }
            .tq-cinta { display: flex; align-items: center; justify-content: center; font-weight: 800; letter-spacing: .09em; text-transform: uppercase; white-space: nowrap;
                box-shadow: 0 2px 8px rgb(0 0 0 / .22); }
            .tq-cinta[data-tono="coral"] { background: #C2532F; color: #FFFFFF; }
            .tq-cinta[data-tono="ambar"] { background: {{ \App\Modules\Nucleo\Navegacion\ColoresMarca::AMBAR_BARRA }}; color: #2B1D00; }
        </style>
    @endonce
    <span class="tq-cintas" role="img" aria-label="Avisos: {{ collect($avisos)->pluck('texto')->implode(', ') }}">
        <span class="tq-cintas-banda">
            @foreach ($vista as $a)
                <span class="tq-cinta" data-tono="{{ $a['tono'] === 'coral' ? 'coral' : 'ambar' }}" style="padding: min({{ $alto / 2 }}px, calc(44cqh / {{ $k }} * 0.22)) 0; font-size: min({{ $letra }}px, calc(44cqh / {{ $k }} * 0.5)); line-height: 1">{{ $k === 1 ? $a['texto'] : $a['corto'] }}</span>
            @endforeach
        </span>
    </span>
@endif
