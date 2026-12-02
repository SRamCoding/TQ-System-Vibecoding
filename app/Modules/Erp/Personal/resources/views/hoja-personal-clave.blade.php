{{-- Observación 11.4.2 (MV-116): la hoja de personal clave de una persona, para el expediente de una licitación. Tablas (dompdf). --}}
@php($f = fn ($d) => $d ? \Carbon\CarbonImmutable::parse($d)->format('d/m/Y') : '—')
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja de personal clave · {{ $c->nombres }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1F2328; }
        h1 { font-size: 17px; margin: 0; }
        h2 { font-size: 12px; margin: 18px 0 6px; padding-bottom: 3px; border-bottom: 1.5px solid #0790A8; color: #0B5F6E; text-transform: uppercase; letter-spacing: .5px; }
        .suave { color: #6B7280; }
        table { width: 100%; border-collapse: collapse; }
        .datos td { padding: 3px 0; vertical-align: top; }
        .lista th { text-align: left; font-size: 9.5px; color: #6B7280; font-weight: normal; padding: 4px 5px; border-bottom: 1px solid #D0D5DB; }
        .lista td { padding: 5px; border-bottom: 1px solid #ECEEF1; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td><h1>{{ $c->nombres }}</h1><div class="suave">{{ $c->categoria }} · personal clave</div></td>
            <td style="text-align: right" class="suave">{{ $empresa }}<br>Emitida el {{ $f($hoy) }}</td>
        </tr>
    </table>

    <h2>Datos</h2>
    <table class="datos">
        <tr><td style="width: 30%" class="suave">DNI</td><td>{{ $c->dni }}</td></tr>
        <tr><td class="suave">Cargo o especialidad</td><td>{{ $c->categoria }}</td></tr>
        <tr><td class="suave">En la empresa desde</td><td>{{ $f($c->ingreso) }}</td></tr>
        <tr><td class="suave">Vínculo</td><td>{{ $c->vinculo === 'planilla' ? 'Planilla' : 'Eventual' }}</td></tr>
    </table>

    <h2>Experiencia</h2>
    @if ($experiencia === [])
        <p class="suave">Sin proyectos registrados.</p>
    @else
        <table class="lista">
            <tr><th>Proyecto</th><th>Cliente</th><th>Desde</th><th>Hasta</th><th class="num">Horas</th><th>Rol</th></tr>
            @foreach ($experiencia as $e)
                <tr>
                    <td><b>{{ $e['codigo'] }}</b><br>{{ $e['proyecto'] }}</td>
                    <td>{{ $e['cliente'] }}</td>
                    <td>{{ $f($e['desde']) }}</td>
                    <td>{{ $e['hasta'] ? $f($e['hasta']) : 'a la fecha' }}</td>
                    <td class="num">{{ $e['horas'] }}</td>
                    <td>{{ $e['rol'] }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <h2>Certificaciones vigentes</h2>
    @if ($certs === [])
        <p class="suave">Sin certificaciones vigentes.</p>
    @else
        <table class="lista">
            <tr><th>Certificación</th><th>Emisor</th><th>Vence</th></tr>
            @foreach ($certs as $d)
                <tr><td>{{ $d['nombre'] }}</td><td>{{ $d['emisor'] ?? '—' }}</td><td>{{ $d['vence'] ? $f($d['vence']) : 'no vence' }}</td></tr>
            @endforeach
        </table>
    @endif

    <p class="suave" style="margin-top: 22px">Los certificados y constancias originales se adjuntan al expediente. {{ $c->cv_ruta ? 'CV adjunto en la ficha laboral.' : '' }}</p>
</body>
</html>
