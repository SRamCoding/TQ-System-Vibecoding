{{-- Observación 13.4 (MV-124): la boleta de pago de un mes, en PDF (dompdf). Solo con el permiso de planilla. --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Boleta de pago {{ $periodo }} · {{ $l->nombres }}</title>
    <style>
        @page { margin: 30px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1F2328; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .suave { color: #6B7280; }
        .marca { margin: 6px 0 16px; padding: 4px 8px; border: 1px solid #E8B04B; color: #8A5A00; display: inline-block; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; }
        .datos td { padding: 3px 0; }
        .montos td { padding: 6px 4px; border-bottom: 1px solid #E5E7EB; }
        .n { text-align: right; font-family: DejaVu Sans Mono, monospace; white-space: nowrap; }
        .total td { font-weight: bold; border-top: 1.5px solid #1F2328; border-bottom: 0; }
        .pie { margin-top: 26px; font-size: 9.5px; }
    </style>
</head>
<body>
    <h1>{{ $empresa }} · Boleta de pago</h1>
    <div class="suave">Periodo {{ $periodo }}{{ $cerrada ? '' : ' · planilla en cálculo' }}</div>
    <div class="marca">Ejemplo ilustrativo: la planilla del sistema es simplificada mientras el contador no dé sus reglas.</div>
    <table class="datos">
        <tr><td style="width: 30%" class="suave">Trabajador</td><td>{{ $l->nombres }}</td></tr>
        <tr><td class="suave">DNI</td><td>{{ $l->dni }}</td></tr>
        <tr><td class="suave">Categoría</td><td>{{ $l->categoria }}</td></tr>
        <tr><td class="suave">Régimen de pensiones</td><td>{{ strtoupper($l->regimen) }}</td></tr>
        <tr><td class="suave">Horas tareadas en el mes</td><td>{{ rtrim(rtrim((string) $l->horas_tareadas, '0'), '.') ?: '0' }} h</td></tr>
    </table>
    <table class="montos" style="margin-top: 14px">
        <tr><td>Remuneración</td><td class="n">S/ {{ number_format((float) $l->remuneracion, 2) }}</td></tr>
        <tr><td>Aporte {{ strtoupper($l->regimen) }}</td><td class="n">− S/ {{ number_format((float) $l->aporte, 2) }}</td></tr>
        <tr class="total"><td>Neto a pagar</td><td class="n">S/ {{ number_format((float) $l->neto, 2) }}</td></tr>
        <tr class="suave"><td>Aporte del empleador · EsSalud 9 %</td><td class="n">S/ {{ number_format((float) $l->essalud, 2) }}</td></tr>
    </table>
    <div class="pie suave">Emitida el {{ $hoy }} desde el sistema de Techquk.</div>
</body>
</html>
