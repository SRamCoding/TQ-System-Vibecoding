{{-- Observación 10.2 (lienzo `abastecer/Proveedor.dc.html`, MV-109): lo que ve el proveedor con su enlace, sin cuenta. --}}
@php
    $s = $solicitud;
    $vence = \Carbon\CarbonImmutable::parse($s->vence_at)->locale('es');
    $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Solicitud de oferta · Techquk</title>
<style>
    :root { --fondo: #F7F5F0; --tinta: #1F2328; --suave: #5F5B53; --borde: #E5E0D6; --caja: #fff; --marca: #0E8FAE; }
    @media (prefers-color-scheme: dark) { :root { --fondo: #1E1D1B; --tinta: #ECEDEF; --suave: #A8ADB4; --borde: #45413A; --caja: #2B2925; } }
    body { margin: 0; font-family: Inter, system-ui, sans-serif; background: var(--fondo); color: var(--tinta); }
    main { max-width: 46rem; margin: 0 auto; padding: 2.5rem 1rem; }
    .marca { display: flex; align-items: center; gap: .6rem; margin-bottom: 1.5rem; font-weight: 600; }
    .marca b { display: inline-grid; place-items: center; width: 2rem; height: 2rem; border-radius: 8px; background: var(--marca); color: #fff; }
    p { color: var(--suave); margin: 0 0 1.25rem; line-height: 1.5; } p strong { color: var(--tinta); }
    table { width: 100%; border-collapse: collapse; background: var(--caja); border: 1px solid var(--borde); border-radius: 12px; overflow: hidden; font-size: .9rem; }
    th { text-align: start; font-size: .78rem; color: var(--suave); padding: .7rem .8rem; border-bottom: 1px solid var(--borde); }
    td { padding: .7rem .8rem; border-bottom: 1px solid var(--borde); vertical-align: top; } tr:last-child td { border-bottom: 0; }
    td small { display: block; color: var(--suave); font-size: .78rem; }
    .num { text-align: end; font-variant-numeric: tabular-nums; }
    input[type=text], input[type=number], textarea { width: 100%; box-sizing: border-box; border: 1px solid var(--borde); border-radius: 8px; padding: .5rem .6rem; font: inherit; background: var(--caja); color: inherit; }
    td input { text-align: end; max-width: 9rem; }
    label { display: block; font-size: .85rem; font-weight: 600; margin: 1.1rem 0 .35rem; }
    button { margin-top: 1.4rem; height: 2.75rem; padding: 0 1.6rem; border: 0; border-radius: 10px; background: var(--marca); color: #fff; font: 600 1rem inherit; cursor: pointer; }
    .ok { background: #E5F3EA; color: #2F7D4F; padding: 1rem; border-radius: 12px; margin-bottom: 1.25rem; }
    .err { background: #FBE9E7; color: #B0423A; padding: .8rem 1rem; border-radius: 12px; margin-bottom: 1rem; }
    .nota { font-size: .8rem; color: var(--suave); margin-top: 1.5rem; } .trampa { position: absolute; left: -5000px; }
    @media (max-width: 560px) { td input { max-width: 6rem; } th:nth-child(2), td:nth-child(2) { display: none; } }
</style></head>
<body><main>
    <div class="marca"><b>T</b> Techquk S.A.C. · Solicitud de oferta</div>

    @if ($enviado)
        <div class="ok">¡Gracias! Recibimos tu oferta. Si necesitas corregirla, puedes volver a enviarla con este mismo enlace mientras esté abierto.</div>
    @endif
    @if ($error)
        <div class="err">{{ $error }}</div>
    @endif

    <p>Hola, <strong>{{ $s->razon_social }}</strong>. Te pedimos tu mejor oferta antes del <strong>{{ $vence->translatedFormat('j \d\e F, H:i') }}</strong>.
        @if ($s->respondida_at) Ya enviaste una oferta el {{ \Carbon\CarbonImmutable::parse($s->respondida_at)->translatedFormat('j \d\e F') }}; puedes corregirla. @endif</p>

    @if (! $abierta)
        <div class="err">Esta solicitud ya cerró{{ $s->envios >= $limite ? ': se usaron los envíos permitidos con este enlace' : '' }}. Si necesitas algo, escríbenos.</div>
    @endif

    <form method="post" enctype="multipart/form-data">
        @csrf
        <table>
            <thead><tr><th>Ítem</th><th class="num">Cant.</th><th class="num">Precio unit. (S/)</th></tr></thead>
            <tbody>
                @foreach ($items as $i)
                    <tr>
                        <td>{{ $i['descripcion'] }}@if ($i['especificacion'])<small>{{ $i['especificacion'] }}</small>@endif</td>
                        <td class="num">{{ $n($i['cantidad']) }} {{ $i['unidad'] }}</td>
                        <td class="num"><input type="text" inputmode="decimal" name="precio[{{ $i['clave'] }}]" value="{{ old('precio.'.$i['clave'], $i['precio']) }}" placeholder="0.00" @disabled(! $abierta) required></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <label for="plazo">Entrega (días desde la orden)</label>
        <input id="plazo" type="number" name="plazo" min="0" max="365" value="{{ old('plazo', $cotizacion?->plazo_dias) }}" style="max-width: 9rem" @disabled(! $abierta) required>
        <label for="condiciones">Condiciones (pago, garantía, validez)</label>
        <textarea id="condiciones" name="condiciones" rows="2" maxlength="300" placeholder="Crédito 30 días · garantía 3 años · oferta válida 15 días" @disabled(! $abierta) required>{{ old('condiciones', $cotizacion?->condiciones) }}</textarea>
        <label for="pdf">Adjuntar ficha técnica o cotización en PDF (opcional)</label>
        <input id="pdf" type="file" name="pdf" accept="application/pdf" @disabled(! $abierta)>
        @if ($cotizacion?->pdf_ruta)<div class="nota" style="margin-top: .4rem">Ya adjuntaste un PDF; si subes otro, lo reemplaza.</div>@endif
        <input class="trampa" name="sitio" tabindex="-1" autocomplete="off" aria-hidden="true">
        @if ($abierta)<button type="submit">{{ $s->respondida_at ? 'Corregir oferta' : 'Enviar oferta' }}</button>@endif
    </form>
    <p class="nota">Este enlace es solo para ti y vence con el plazo. Lo que envíes entra directamente al cuadro comparativo de Techquk.</p>
</main></body></html>
