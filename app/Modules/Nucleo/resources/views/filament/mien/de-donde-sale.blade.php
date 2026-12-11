{{-- Observación 14.1 (MV-126): «De dónde sale» una cifra de Mien: la fórmula en palabras, la cuenta con los números de hoy y las filas que la forman, cada una con su enlace. --}}
@php($p = $c['panel'])
<div class="tq-dds">
    <style>
        .tq-dds { --d-borde: var(--tq-borde, #E8E3D9); --d-suave: var(--tq-texto-suave, #716B62); --d-oro: #936600; --d-oro-fondo: #FFF6DF; --d-oro-linea: #F0DDA8; --d-coral: #C2532F; --d-ambar: var(--tq-ambar); --d-verde: #2F7D4F;
            display: flex; flex-direction: column; gap: 18px; font-size: 14px; }
        .dark .tq-dds { --d-borde: var(--tq-borde, #46413A); --d-suave: var(--tq-texto-suave, #ABA59B); --d-oro: #F2C14E; --d-oro-fondo: #3A3220; --d-oro-linea: #5A4A23; --d-coral: #F87171; --d-ambar: var(--tq-ambar); --d-verde: #8FD3A5; }
        .tq-dds-et { font-size: 11px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--d-suave); }
        .tq-dds h3 { margin: 2px 0 0; font-size: 19px; font-weight: 700; }
        .tq-dds-formula { background: color-mix(in oklab, var(--d-borde) 35%, transparent); border: 1px solid var(--d-borde); border-radius: 12px; padding: 14px 16px; display: flex; flex-direction: column; gap: 6px; }
        .tq-dds-formula p { margin: 0; color: var(--d-suave); font-size: 13px; }
        .tq-dds-cuenta { font-size: 15.5px; font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-dds-cuenta em { font-style: normal; font-weight: 700; }
        .tq-dds-caja { overflow-x: auto; border: 1px solid var(--d-borde); border-radius: 12px; margin-top: 8px; }
        .tq-dds table { width: 100%; border-collapse: collapse; font-size: 12.8px; }
        .tq-dds th { text-align: left; font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: var(--d-suave); font-weight: 700; padding: 7px 9px; border-bottom: 1px solid var(--d-borde); white-space: nowrap; }
        .tq-dds td { padding: 9px; border-bottom: 1px solid var(--d-borde); vertical-align: top; }
        .tq-dds th:not(:first-child), .tq-dds td:not(:first-child) { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-dds tfoot td { font-weight: 700; border-bottom: 0; }
        .tq-dds a { color: var(--primary-600, #2F5BD3); font-weight: 600; text-decoration: none; white-space: nowrap; }
        .tq-dds .punto { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; vertical-align: 1px; }
        .dark .tq-dds a { color: var(--primary-400, #9DB5FF); }
    </style>
    <div><span class="tq-dds-et">{{ $rol }}</span><h3>{{ $p['titulo'] }}</h3><span style="color: var(--d-suave); font-size: 12.5px">{{ $p['sub'] }}</span></div>
    <div class="tq-dds-formula">
        <p>{{ $p['formula'] }}</p>
        <span class="tq-dds-cuenta">{!! $p['cuenta'] !!}</span>
        @if (! empty($p['cuenta2']))<span class="tq-dds-cuenta" style="font-size: 13.5px; font-weight: 500">{!! $p['cuenta2'] !!}</span>@endif
    </div>
    @if ($p['filas'] !== [])
        <div>
            <span class="tq-dds-et">Fila por fila · {{ count($p['filas']) }}</span>
            <div class="tq-dds-caja">
                <table>
                    <thead><tr>@foreach ($p['cab'] as $h)<th>{{ $h }}</th>@endforeach<th></th></tr></thead>
                    <tbody>
                        @foreach ($p['filas'] as $f)
                            <tr>
                                @foreach ($f['celdas'] as $j => $celda)
                                    <td>@if ($j === 3 && ! empty($f['tono']) && count($f['celdas']) >= 4)<span class="punto" style="background: var(--d-{{ $f['tono'] }})"></span>@endif{{ $celda }}</td>
                                @endforeach
                                <td>@if ($f['url'])<a href="{{ $f['url'] }}" target="_blank">Abrir →</a>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if (! empty($p['pie']))<tfoot><tr>@foreach ($p['pie'] as $x)<td>{{ $x }}</td>@endforeach<td></td></tr></tfoot>@endif
                </table>
            </div>
        </div>
    @else
        <p style="margin: 0; color: var(--d-suave)">No hay filas: la cifra está en cero.</p>
    @endif
    <p style="margin: 0; color: var(--d-suave); font-size: 12.5px">Los números son los de hoy; cambian cuando cambia lo que los forma. Cada fila abre su ficha.</p>
</div>
