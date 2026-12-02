{{-- Observación 10.4 (lienzo `postventa/Preventivo.dc.html`, MV-111): el informe del mantenimiento preventivo. --}}
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $v->informe }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1F2328; margin: 28px 32px; }
    .marca { font-size: 16px; font-weight: bold; color: #0E8FAE; letter-spacing: 1px; } h1 { font-size: 15px; margin: 8px 0 2px; } .sub { color: #5F5B53; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; } td, th { padding: 6px; border-bottom: 1px solid #ECE8E0; text-align: left; } th { font-size: 9.5px; color: #5F5B53; }
    .ok { color: #2F7D4F; font-weight: bold; } .no { color: #B0423A; font-weight: bold; }
    .fotos td { border: 0; width: 33%; vertical-align: top; } .fotos img { width: 100%; max-height: 140px; }
    .firma { margin-top: 18px; } .firma img { height: 80px; }
</style></head>
<body>
    <div class="marca">TECHQUK S.A.C.</div><div class="sub">{{ $v->informe }}</div>
    <h1>Informe de mantenimiento preventivo</h1>
    <div class="sub">{{ $p->razon_social }} · {{ $v->fecha->locale('es')->translatedFormat('j \d\e F \d\e Y') }} · técnico: {{ $v->tecnico }} · {{ $p->alcance }} · {{ $p->lugar }}</div>
    <table>
        <thead><tr><th>Chequeo</th><th>Resultado</th></tr></thead>
        <tbody>
            @foreach ($v->chequeo ?? [] as $c)
                <tr><td>{{ $c['item'] }}</td><td class="{{ $c['hecho'] ? 'ok' : 'no' }}">{{ $c['hecho'] ? 'hecho' : 'pendiente' }}{{ $c['nota'] ? ' · '.$c['nota'] : '' }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p><b>Hallazgos:</b> {{ $v->hallazgos ?: 'ninguno.' }} @if ($tickets) <b>Se abrió:</b> {{ implode(', ', $tickets) }}. @endif</p>
    @if (array_filter($fotos, fn ($f) => $f['data']))
        <p><b>Fotos de antes y después</b></p>
        <table class="fotos"><tr>
            @foreach (array_slice(array_values(array_filter($fotos, fn ($f) => $f['data'])), 0, 6) as $f)
                <td><img src="{{ $f['data'] }}" alt=""><div class="sub">{{ $f['momento'] === 'antes' ? 'antes' : 'después' }}</div></td>@if ($loop->iteration % 3 === 0)</tr><tr>@endif
            @endforeach
        </tr></table>
    @endif
    <div class="firma">
        @if ($v->firma)<img src="{{ $v->firma }}" alt="Firma">@endif
        <div>Conformidad: {{ $v->firmado_por ?? '—' }}</div>
    </div>
</body></html>
