{{-- Observación 10.3 (lienzo `cobranza/Cobranzas.dc.html`, MV-110): cuánto te deben y quién tarda. Clic en un tramo o cliente filtra. --}}
@php
    $soles = fn ($m, $dec = 2) => 'S/ '.number_format((float) $m, $dec);
    $tono = fn (string $hex) => 'color-mix(in oklch, '.$hex.' calc(100% - var(--tq-tinte-leve, 0%)), var(--tq-tinte, '.$hex.'))';
    $colores = ['al_dia' => '#2F9E73', '1_30' => '#E0B23A', '31_60' => '#E08A3A', '61_90' => '#D9653F', 'mas_90' => '#B8413A'];
    $totalTramos = max(0.01, array_sum(array_map(fn ($t) => (float) $t[1], $d['tramos'])));
    $mes = \Carbon\CarbonImmutable::parse(\App\Modules\Nucleo\Tiempo\Calendario::hoy())->locale('es');
@endphp
<div style="display: flex; flex-direction: column; gap: 16px">
    <style>
        .tq-cb-card { background: var(--tq-superficie, white); border: 1px solid var(--tq-borde, var(--gray-200)); border-radius: 14px; }
        .dark .tq-cb-card { background: var(--tq-superficie, var(--gray-900)); border-color: var(--tq-borde, rgb(255 255 255 / .1)); }
        .tq-cb-cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: 12px; }
        .tq-cb-cifra { padding: 12px 16px; } .tq-cb-cifra .t { font-size: 12px; color: var(--gray-500); } .tq-cb-cifra .v { font-size: 19px; white-space: nowrap; font-weight: 700; font-variant-numeric: tabular-nums; } .tq-cb-cifra .d { font-size: 12px; color: var(--gray-500); }
        button.tq-cb-cifra { font: inherit; color: inherit; text-align: left; cursor: pointer; transition: box-shadow .15s ease; } /* Observación 19.3: abre su «De dónde sale». */
        button.tq-cb-cifra:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent), 0 6px 18px rgb(0 0 0 / .08); }
        button.tq-cb-cifra:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-cb-barra { display: flex; height: 30px; border-radius: 8px; overflow: hidden; margin: 10px 0 8px; }
        .tq-cb-barra button { border: 0; cursor: pointer; min-width: 4px; }
        .tq-cb-ley { display: flex; gap: 6px 18px; flex-wrap: wrap; font-size: 13px; }
        .tq-cb-ley button { display: flex; gap: 6px; align-items: center; background: none; border: 0; cursor: pointer; padding: 2px 4px; border-radius: 6px; font: inherit; color: inherit; }
        .tq-cb-ley button[aria-pressed="true"], .tq-cb-cli tr[aria-pressed="true"] { background: color-mix(in oklab, var(--primary-500) 10%, transparent); }
        .tq-cb-cli { width: 100%; border-collapse: collapse; font-size: 13px; font-variant-numeric: tabular-nums; }
        .tq-cb-cli th { text-align: start; font-size: 12px; color: var(--gray-500); font-weight: 600; padding: 8px 12px; border-bottom: 1px solid var(--tq-borde, var(--gray-200)); }
        .tq-cb-cli td { padding: 8px 12px; border-bottom: 1px solid var(--tq-borde, var(--gray-100)); } .tq-cb-cli tbody tr { cursor: pointer; }
        .tq-cb-cli .n { text-align: end; }
    </style>
    <section class="tq-cb-cifras">
        <button type="button" class="tq-cb-card tq-cb-cifra" wire:click="mountAction('deDondeSale', { clave: 'por_cobrar' })"><div class="t">Por cobrar</div><div class="v">{{ $soles($d['por_cobrar']) }}</div><div class="d">{{ $d['facturas'] }} {{ $d['facturas'] === 1 ? 'factura' : 'facturas' }}</div></button>
        <button type="button" class="tq-cb-card tq-cb-cifra" wire:click="mountAction('deDondeSale', { clave: 'vencido' })"><div class="t">Vencido</div><div class="v" style="color: {{ (float) $d['vencido'] > 0 ? $tono('#C2453C') : 'inherit' }}">{{ $soles($d['vencido']) }}</div><div class="d">{{ $d['vencidas'] }} {{ $d['vencidas'] === 1 ? 'factura' : 'facturas' }}</div></button>
        <button type="button" class="tq-cb-card tq-cb-cifra" wire:click="mountAction('deDondeSale', { clave: 'garantias' })"><div class="t">Garantías retenidas</div><div class="v">{{ $soles($d['garantias']) }}</div><div class="d">se devuelven al terminar</div></button>
        <button type="button" class="tq-cb-card tq-cb-cifra" wire:click="mountAction('deDondeSale', { clave: 'mes' })"><div class="t">Cobrarás en {{ $mes->translatedFormat('F') }}</div><div class="v">{{ $soles($d['mes']['este']) }}</div><div class="d">{{ $mes->addMonthNoOverflow()->translatedFormat('F') }}: {{ $soles($d['mes']['siguiente']) }} · según SIAF y compromisos</div></button>
        <button type="button" class="tq-cb-card tq-cb-cifra" wire:click="mountAction('deDondeSale', { clave: 'dias' })"><div class="t">Días promedio de cobro</div><div class="v" style="color: {{ $d['dias'] !== null && $d['dias'] > $d['meta'] ? $tono('#C2453C') : $tono('#17785A') }}">{{ $d['dias'] ?? '—' }}</div><div class="d">meta {{ $d['meta'] }}</div></button>
    </section>

    <section class="tq-cb-card" style="padding: 14px 16px">
        <div style="font-weight: 700">Antigüedad de la deuda</div>
        <div class="tq-cb-barra">
            @foreach ($d['tramos'] as $clave => [$nombre, $monto])
                @if ((float) $monto > 0)<button type="button" title="{{ $nombre }}: {{ $soles($monto, 0) }}" wire:click="filtrar('{{ $clave }}', null)" style="flex: {{ (float) $monto / $totalTramos }}; background: {{ $tono($colores[$clave]) }}; opacity: {{ $this->tramo === null || $this->tramo === $clave || ($this->tramo === 'vencido' && $clave !== 'al_dia') ? 1 : .35 }}"></button>@endif
            @endforeach
        </div>
        <div class="tq-cb-ley">
            @foreach ($d['tramos'] as $clave => [$nombre, $monto])
                <button type="button" aria-pressed="{{ $this->tramo === $clave || ($this->tramo === 'vencido' && $clave !== 'al_dia') ? 'true' : 'false' }}" wire:click="filtrar('{{ $clave }}', null)"><span style="width: 10px; height: 10px; border-radius: 3px; background: {{ $tono($colores[$clave]) }}"></span>{{ $nombre }} <b style="font-variant-numeric: tabular-nums">{{ $soles($monto, 0) }}</b></button>
            @endforeach
        </div>
    </section>

    <section class="tq-cb-card" style="overflow-x: auto">
        <table class="tq-cb-cli">
            <thead><tr><th>Cliente</th><th class="n">Te debe</th><th class="n">Vencido</th><th class="n">Tarda en pagar (promedio)</th></tr></thead>
            <tbody>
                @foreach ($d['clientes'] as $clave => $k)
                    <tr aria-pressed="{{ $this->cliente === (string) $clave ? 'true' : 'false' }}" wire:click="filtrar(null, {{ \Illuminate\Support\Js::from((string) $clave) }})">
                        <td>{{ $k['razon_social'] }} <span style="color: var(--gray-500)">· {{ $k['facturas'] }}</span></td>
                        <td class="n" style="font-weight: 600">{{ $soles($k['debe']) }}</td>
                        <td class="n" style="color: {{ (float) $k['vencido'] > 0 ? $tono('#C2453C') : 'inherit' }}">{{ $soles($k['vencido']) }}</td>
                        <td class="n">{{ $k['tarda'] === null ? '—' : $k['tarda'].' días' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
    @if ($this->tramo || $this->cliente)
        <div style="font-size: 13px">Filtrado por {{ $this->tramo === 'vencido' ? 'las vencidas (todos los tramos con atraso)' : ($this->tramo ? 'el tramo «'.($d['tramos'][$this->tramo][0] ?? $this->tramo).'»' : 'el cliente') }} · <a href="#" wire:click.prevent="filtrar(null, null)" style="color: var(--primary-600)">ver todas</a></div>
    @endif
</div>
