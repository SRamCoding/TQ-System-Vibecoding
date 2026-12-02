{{-- Observación 10.3 (lienzo `cobranza/Documentos.dc.html`, MV-110): el estado de cuenta del cliente, en PDF. --}}
@php $s = fn ($m) => 'S/ '.number_format((float) $m, 2); @endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Estado de cuenta</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1F2328; margin: 28px 32px; }
    .cab { width: 100%; margin: 0 0 18px; } .cab td { border: 0; padding: 0; vertical-align: top; }
    .marca { font-size: 17px; font-weight: bold; letter-spacing: 1px; color: #0E8FAE; }
    h1 { font-size: 15px; margin: 0 0 2px; } .sub { color: #5F5B53; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { text-align: left; font-size: 9.5px; color: #5F5B53; border-bottom: 1px solid #CFC9BD; padding: 6px 6px; }
    td { padding: 6px; border-bottom: 1px solid #ECE8E0; } .n { text-align: right; white-space: nowrap; }
    .total td { font-weight: bold; font-size: 12px; border-bottom: 0; border-top: 1.5px solid #1F2328; }
    .pie { margin-top: 22px; padding: 10px 12px; background: #F4F1EA; border-radius: 6px; }
    .venc { color: #B0423A; } .ok { color: #2F7D4F; }
</style></head>
<body>
    <table class="cab"><tr>
        <td><div class="marca">{{ mb_strtoupper($empresa) }}</div><div class="sub">RUC {{ $rucEmpresa }}</div></td>
        <td style="text-align: right"><h1>Estado de cuenta</h1><div class="sub">al {{ $hoy->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</div></td>
    </tr></table>
    <div><b>{{ $cliente }}</b> · RUC {{ $ruc }}</div>
    <table>
        <thead><tr><th>Comprobante</th><th>Emisión</th><th>Vence</th><th class="n">Importe</th><th class="n">Saldo</th><th>Estado</th></tr></thead>
        <tbody>
            @foreach ($filas as $f)
                <tr>
                    <td>{{ $f['tipo'] }} {{ $f['serie'] }}</td><td>{{ $f['emision'] }}</td><td>{{ $f['vence'] }}</td>
                    <td class="n">{{ $s($f['total']) }}</td><td class="n">{{ (float) $f['saldo'] > 0 ? $s($f['saldo']) : '—' }}</td>
                    <td class="{{ $f['clase'] }}">{{ $f['estado'] }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="4">Saldo pendiente</td><td class="n">{{ $s($saldo) }}</td><td></td></tr>
        </tbody>
    </table>
    @if ((float) $garantias > 0)
        <p>Garantías retenidas por devolver al terminar el contrato: <b>{{ $s($garantias) }}</b>.</p>
    @endif
    <div class="pie">Para depósito: {{ $cuenta }}. Por favor, indique el número de comprobante en la operación.</div>
</body></html>
