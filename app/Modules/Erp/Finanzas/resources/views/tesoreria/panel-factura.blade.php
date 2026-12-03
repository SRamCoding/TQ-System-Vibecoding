{{-- Observación 13.7 (MV-125): el panel de una factura de proveedor: datos, cruce de tres vías por línea, guías, notas de crédito y pago. --}}
@php
    $s = fn ($m) => ($c->moneda === 'PEN' ? 'S/ ' : $c->moneda.' ').number_format((float) $m, 2);
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
    $estado = ['por_programar' => 'Por programar', 'programado' => 'Programada', 'pagado' => 'Pagada', 'anulado' => 'Anulada'][$c->estado] ?? $c->estado;
    $t = $tarjeta;
@endphp
@include('finanzas::tesoreria.estilos')
<div class="tq-fz" style="gap: 1.1rem">
    <div class="tq-fz-tarjeta" data-tono="{{ $t['tono'] }}" style="cursor: default">
        <div class="tq-fz-fila"><span class="tq-fz-titulo">{{ $c->razon_social }}</span><span class="tq-fz-insignia">{{ $estado }}{{ $t['estado'] !== 'pagado' && $t['dias'] < 0 ? ' · vencida' : '' }}</span></div>
        <div class="tq-fz-sub">RUC {{ $c->ruc ?? '—' }} · {{ ['xml' => 'leída del XML', 'manual' => 'registrada a mano', 'emitido' => 'emitida'][$c->origen] ?? $c->origen }}{{ $c->sunat === 'observado' ? ' · SUNAT observada' : '' }}</div>
    </div>

    <dl class="tq-fz-dl">
        <dt>Proyecto o centro</dt><dd>{{ $proyecto }}</dd>
        <dt>Orden</dt><dd>{{ $orden ?? '—' }}</dd>
        <dt>Emitida</dt><dd>{{ $c->emision->format('d/m/Y') }}</dd>
        <dt>Vence</dt><dd>{{ $c->vencimiento->format('d/m/Y') }}</dd>
        <dt>Subtotal</dt><dd class="n">{{ $s($c->subtotal) }}</dd>
        <dt>IGV</dt><dd class="n">{{ $s($c->igv) }}</dd>
        <dt>Total</dt><dd class="n tq-fz-monto">{{ $s($c->total) }}</dd>
        @if ((float) $c->detraccion > 0)<dt>Detracción</dt><dd class="n">{{ $s($c->detraccion) }}</dd>@endif
        @if ($c->estado === 'programado')<dt>Pago programado</dt><dd>{{ $c->pago_programado?->format('d/m/Y') }}{{ $c->cuenta_pago ? ' · '.$c->cuenta_pago : '' }}</dd>@endif
        @if ($c->operacion)<dt>Operación</dt><dd>{{ $c->operacion }}</dd>@endif
    </dl>

    <section>
        <h4>Cruce de tres vías</h4>
        @if ($lineas === [])
            <p class="tq-fz-sub">Sin orden de compra asociada.</p>
        @else
            <div class="tq-fz-tabla-caja">
                <table class="tq-fz-tabla">
                    <thead><tr><th>Ítem</th><th class="d">Pedido</th><th class="d">Recibido</th><th class="d">Importe</th></tr></thead>
                    <tbody>
                        @foreach ($lineas as $l)
                            <tr>
                                <td>{{ \Illuminate\Support\Str::limit($l['descripcion'], 60) }}</td>
                                <td class="d n">{{ $q($l['cantidad']) }}</td>
                                <td class="d n {{ (float) $l['cantidad_recibida'] < (float) $l['cantidad'] ? 'tq-fz-coral' : '' }}">{{ $q($l['cantidad_recibida']) }}</td>
                                <td class="d n">{{ $s($l['subtotal']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($c->cruce === 'diferencia')
            <div class="tq-fz-aviso" style="margin-top: 0.5rem">No cuadra: {{ $c->sunat_detalle ?? 'lo facturado no coincide con lo recibido' }}. No se paga hasta resolverlo (nota de crédito del proveedor o recepción del saldo).</div>
        @elseif ($lineas !== [])
            <div class="tq-fz-sub tq-fz-verde" style="margin-top: 0.4rem">Cuadra: orden, recepción y factura coinciden.</div>
        @endif
    </section>

    <section>
        <h4>Guías de remisión</h4>
        @forelse ($guias as $g)
            <div class="tq-fz-fila tq-fz-sub" style="padding: 0.15rem 0"><span>{{ $g['codigo'] }}{{ $g['guia'] ? ' · guía '.$g['guia'] : '' }}</span><span class="n">{{ \Carbon\CarbonImmutable::parse($g['fecha'])->format('d/m/Y') }}</span></div>
        @empty
            <p class="tq-fz-sub">Sin recepciones registradas.</p>
        @endforelse
    </section>

    <section>
        <h4>Notas de crédito</h4>
        @forelse ($notas as $n)
            <div class="tq-fz-fila tq-fz-sub"><span>{{ $n['serie_numero'] }} · {{ $n['motivo_nota'] ?? 'nota' }}</span><span class="n">{{ $s($n['total']) }}</span></div>
        @empty
            <p class="tq-fz-sub">Ninguna.</p>
        @endforelse
    </section>

    @if ($pagos !== [])
        <section>
            <h4>Pago</h4>
            @foreach ($pagos as $p)
                <div class="tq-fz-fila tq-fz-sub"><span>{{ \Carbon\CarbonImmutable::parse($p['fecha'])->format('d/m/Y') }} · {{ $p['cuenta'] }}</span><span class="n">S/ {{ number_format((float) $p['monto'], 2) }}</span></div>
            @endforeach
        </section>
    @endif
    <p class="tq-fz-sub">El PDF y el XML de la factura se guardan cuando se registra con su archivo; las de la demo no los tienen.</p>
</div>
