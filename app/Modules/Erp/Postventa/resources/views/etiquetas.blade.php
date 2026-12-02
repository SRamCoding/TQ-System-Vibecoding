{{-- Observación 10.4 (MV-111): las etiquetas QR de un proyecto, para imprimir y pegar en cada equipo o rack. --}}
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Etiquetas QR · {{ $proyecto->codigo }}</title>
<style>
    body { font-family: Inter, system-ui, sans-serif; margin: 12mm; color: #1F2328; } h1 { font-size: 15px; } .nota { color: #5F5B53; font-size: 12px; }
    .hoja { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6mm; margin-top: 6mm; }
    .et { border: 1px dashed #B9B2A4; border-radius: 6px; padding: 4mm; display: flex; gap: 3mm; align-items: center; break-inside: avoid; }
    .et img { width: 26mm; height: 26mm; } .et b { font-size: 11px; display: block; } .et span { font-size: 10px; color: #5F5B53; display: block; }
    @media print { .nota, button { display: none; } body { margin: 6mm; } }
</style></head>
<body>
    <h1>Etiquetas QR · {{ $proyecto->codigo }} · {{ $proyecto->nombre }}</h1>
    <div class="nota">{{ count($etiquetas) }} equipos. Imprime en papel adhesivo y pega cada una en su equipo o rack. <button onclick="window.print()">Imprimir</button></div>
    <div class="hoja">
        @foreach ($etiquetas as $e)
            <div class="et"><img src="{{ \App\Modules\Erp\Postventa\Services\ServicioService::imagenQr($e['qr']) }}" alt="QR">
                <div><b>TECHQUK · Soporte</b><span style="font-family: ui-monospace, monospace; color: #1F2328">{{ $e['serie'] }}</span><span>¿Falla? Escanea</span><span>{{ \Illuminate\Support\Str::limit($e['instalada_en'] ?? $e['descripcion'], 40) }}</span></div></div>
        @endforeach
    </div>
</body></html>
