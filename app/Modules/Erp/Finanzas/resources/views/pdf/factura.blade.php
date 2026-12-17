{{-- Observación 26.4 (MV-243): la representación impresa de una factura de venta, armada con sus datos (el PDF es opcional al subir el XML). --}}
@php
    $m = fn ($v) => ($c->moneda === 'PEN' ? 'S/ ' : 'US$ ').number_format((float) $v, 2);
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $c->serie_numero }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1F2328; margin: 28px 32px; }
    .cab { width: 100%; margin: 0 0 18px; } .cab td { border: 0; padding: 0; vertical-align: top; }
    .marca { font-size: 17px; font-weight: bold; letter-spacing: 1px; color: #0E8FAE; }
    .caja { border: 1.5px solid #1F2328; border-radius: 6px; padding: 8px 12px; text-align: center; }
    h1 { font-size: 14px; margin: 0; } .sub { color: #5F5B53; }
    table.l { width: 100%; border-collapse: collapse; margin-top: 14px; }
    .l th { text-align: left; font-size: 9.5px; color: #5F5B53; border-bottom: 1px solid #CFC9BD; padding: 6px; }
    .l td { padding: 6px; border-bottom: 1px solid #ECE8E0; } .n { text-align: right; white-space: nowrap; }
    .tot { width: 45%; margin: 12px 0 0 auto; border-collapse: collapse; } .tot td { padding: 4px 6px; }
    .tot .f td { font-weight: bold; font-size: 12px; border-top: 1.5px solid #1F2328; }
    .pie { margin-top: 22px; padding: 10px 12px; background: #F4F1EA; border-radius: 6px; }
</style></head>
<body>
    <table class="cab"><tr>
        <td><div class="marca">{{ mb_strtoupper($empresa->razonSocial ?? 'Techquk S.A.C.') }}</div><div class="sub">RUC {{ $empresa->ruc ?? '—' }}</div></td>
        <td style="width: 34%"><div class="caja"><h1>{{ ['nota_credito' => 'NOTA DE CRÉDITO', 'nota_debito' => 'NOTA DE DÉBITO'][$c->tipo] ?? 'FACTURA ELECTRÓNICA' }}</h1><div>{{ $c->serie_numero }}</div></div></td>
    </tr></table>
    <div><b>{{ $c->razon_social }}</b> · RUC {{ $c->ruc }}</div>
    <div class="sub">Emitida el {{ $c->emision->format('d/m/Y') }} · vence el {{ $c->vencimiento->format('d/m/Y') }} · moneda {{ $c->moneda === 'PEN' ? 'soles' : 'dólares' }}</div>
    <table class="l">
        <thead><tr><th>Descripción</th><th class="n">Importe</th></tr></thead>
        <tbody><tr><td>{{ $c->origen_detalle ?? 'Servicios según contrato' }}</td><td class="n">{{ $m($c->subtotal) }}</td></tr></tbody>
    </table>
    <table class="tot">
        <tr><td>Base</td><td class="n">{{ $m($c->subtotal) }}</td></tr>
        <tr><td>IGV (18 %)</td><td class="n">{{ $m($c->igv) }}</td></tr>
        <tr class="f"><td>Total</td><td class="n">{{ $m($c->total) }}</td></tr>
    </table>
    @if ((float) $c->detraccion > 0)<div class="pie">Operación sujeta a detracción: {{ $m($c->detraccion) }} (4 %) a la cuenta del Banco de la Nación.</div>@endif
    @if ((float) $c->retencion > 0)<div class="pie">El cliente es agente de retención: retiene {{ $m($c->retencion) }} (3 % del IGV).</div>@endif
    <p class="sub" style="margin-top: 18px">Representación impresa de la factura electrónica, armada por el sistema con los datos de su XML.</p>
</body></html>
