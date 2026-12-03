{{-- Observación 14.1 (MV-126): «Qué alimenta Mien»: cada tipo de pendiente, de qué módulo viene, a quién le llega y cuántos hay hoy. --}}
<x-filament-panels::page>
    <div class="tq-qam">
        <style>
            .tq-qam { --q-sup: var(--tq-superficie-elevada, #fff); --q-borde: var(--tq-borde, #E8E3D9); --q-suave: var(--tq-texto-suave, #716B62); --q-oro: #936600; --q-cero: #A39C91; display: flex; flex-direction: column; gap: 14px; font-size: 13.5px; }
            .dark .tq-qam { --q-sup: var(--tq-superficie-elevada, #2E2B26); --q-borde: var(--tq-borde, #46413A); --q-suave: var(--tq-texto-suave, #ABA59B); --q-oro: #F2C14E; --q-cero: #847D72; }
            .tq-qam-cifras { display: flex; flex-wrap: wrap; gap: 10px; }
            .tq-qam-cifras div { background: var(--q-sup); border: 1px solid var(--q-borde); border-radius: 12px; padding: 10px 14px; }
            .tq-qam-cifras span { display: block; font-size: 12px; color: var(--q-suave); } .tq-qam-cifras b { font-size: 20px; font-variant-numeric: tabular-nums; }
            .tq-qam-caja { background: var(--q-sup); border: 1px solid var(--q-borde); border-radius: 16px; overflow-x: auto; }
            .tq-qam table { width: 100%; border-collapse: collapse; }
            .tq-qam th { text-align: left; font-size: 11px; letter-spacing: .07em; text-transform: uppercase; color: var(--q-suave); font-weight: 700; padding: 10px 12px; border-bottom: 1px solid var(--q-borde); white-space: nowrap; }
            .tq-qam td { padding: 10px 12px; border-bottom: 1px solid var(--q-borde); vertical-align: top; }
            .tq-qam tr:last-child td { border-bottom: 0; }
            .tq-qam .d { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
            .tq-qam .sub { display: block; font-size: 12px; color: var(--q-suave); }
            .tq-qam .cero { color: var(--q-cero); }
            .tq-qam code { font-size: 11.5px; color: var(--q-oro); }
        </style>
        <div class="tq-qam-cifras">
            <div><span>Fuentes</span><b>{{ count($tipos) }}</b></div>
            <div><span>Pendientes hoy, entre todos</span><b>{{ number_format($total) }}</b></div>
            <div><span>Personas con algo pendiente</span><b>{{ $personas }}</b></div>
        </div>
        <div class="tq-qam-caja">
            <table>
                <thead><tr><th>Módulo</th><th>Tipo de pendiente</th><th>A quién le llega</th><th>Acción</th><th class="d">Hoy</th><th class="d">Personas</th></tr></thead>
                <tbody>
                    @foreach ($tipos as $t)
                        <tr>
                            <td>{{ $t['modulo'] }}</td>
                            <td>{{ $t['nombre'] }}<span class="sub"><code>{{ $t['clave'] }}</code>{{ $t['desde'] ? ' · '.$t['desde'] : '' }}{{ $t['fuente'] ? ' · fuente de antes: varios grupos' : '' }}</span></td>
                            <td>{{ $t['aQuien'] ?: '—' }}</td>
                            <td>{{ $t['accion'] }}</td>
                            <td class="d {{ $t['hoy'] === 0 ? 'cero' : '' }}">{{ $t['hoy'] }}</td>
                            <td class="d {{ $t['personas'] === 0 ? 'cero' : '' }}">{{ $t['personas'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
