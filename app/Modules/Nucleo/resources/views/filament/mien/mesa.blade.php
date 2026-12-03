{{--
    Observación 14.1 (MV-126; lienzo `docs/vibe/pedidos/lienzos/mien/mien.html`): Mien, la mesa de trabajo de la mañana.
    Cabecera (saludo, por dónde empezar, anillo de lo resuelto hoy) · línea del día · «Para hoy» (todo lo pendiente,
    agrupado por urgencia; los de un mismo tipo, juntos desde 3) · «Cómo va lo tuyo» (cuatro cifras del rol con su «De
    dónde sale») · «A vigilar». Estilos propios: ninguna clase de Tailwind que la app no carga. Claro y oscuro.
--}}
@php
    $total = $total; $hechos = $resueltos; $todos = $hechos + $total;
    $minuto = fn ($h) => (int) explode(':', $h)[0] * 60 + (int) explode(':', $h)[1];
    $pct = fn (int $min) => max(0, min(100, ($min - 480) / 660 * 100));
    $ahoraMin = $ahora->hour * 60 + $ahora->minute;
    $iconos = ['urgente' => 'coral', 'semana' => 'ambar', 'saber' => 'azul'];
    $dibujarChispa = function (?array $serie, string $tono) {
        if ($serie === null || count($serie) < 2) return '';
        $max = max($serie); $min = min($serie); $w = 120; $h = 26; $n = count($serie) - 1;
        $y = fn ($v) => $h - 3 - ($max == $min ? 0.5 : ($v - $min) / ($max - $min)) * ($h - 6);
        $pts = implode(' ', array_map(fn ($v, $i) => round($i / $n * $w, 1).','.round($y($v), 1), $serie, array_keys($serie)));
        $c = $tono === '' ? 'var(--m-tenue)' : 'var(--m-'.$tono.')';
        return '<svg viewBox="0 0 '.$w.' '.$h.'" preserveAspectRatio="none" aria-hidden="true"><polyline points="'.$pts.'" fill="none" stroke="'.$c.'" stroke-width="1.8" stroke-linejoin="round" vector-effect="non-scaling-stroke"/><circle cx="'.$w.'" cy="'.round($y(end($serie)), 1).'" r="2.6" fill="'.$c.'"/></svg>';
    };
    $k = 0;
@endphp
<x-filament-panels::page>
    <div class="tq-mien" x-data="{ entrada: @js($entrada) }" x-init="location.hash && $nextTick(() => document.querySelector(location.hash)?.scrollIntoView({ block: 'start' }))">
        <style>
            .tq-mien { --m-sup: var(--tq-superficie-elevada, #fff); --m-sup2: color-mix(in oklab, var(--m-sup) 70%, var(--tq-fondo, #F7F5F0)); --m-borde: var(--tq-borde, #E8E3D9); --m-texto: var(--tq-texto, #24221E);
                --m-suave: var(--tq-texto-suave, #716B62); --m-tenue: #A39C91; --m-oro: #936600; --m-oro-vivo: #E3A920; --m-oro-boton: #F2C14E; --m-oro-tinta: #3B2A00; --m-oro-fondo: #FFF6DF; --m-oro-linea: #F0DDA8;
                --m-coral: #C2532F; --m-coral-fondo: #FBEAE4; --m-ambar: #B45309; --m-ambar-fondo: #FBF1DE; --m-verde: #2F7D4F; --m-verde-fondo: #E5F3EA; --m-azul: #2F5BD3; --m-primario: var(--primary-600, #2F5BD3); --m-azul-fondo: #E8EDFB; --m-gris: #F0EDE7;
                --m-sombra: 0 1px 2px rgb(60 40 0 / .04), 0 6px 20px rgb(60 40 0 / .05);
                display: flex; flex-direction: column; gap: 18px; font-size: 14px; line-height: 1.45; color: var(--m-texto); }
            .dark .tq-mien { --m-sup: var(--tq-superficie-elevada, #2E2B26); --m-sup2: #34312B; --m-borde: var(--tq-borde, #46413A); --m-texto: var(--tq-texto, #EEEAE2); --m-suave: var(--tq-texto-suave, #ABA59B); --m-tenue: #847D72;
                --m-oro: #F2C14E; --m-oro-vivo: #F2C14E; --m-oro-boton: #F2C14E; --m-oro-tinta: #2B1F00; --m-oro-fondo: #3A3220; --m-oro-linea: #5A4A23;
                --m-coral: #F87171; --m-coral-fondo: #46302A; --m-ambar: #FDBA74; --m-ambar-fondo: #43381F; --m-verde: #8FD3A5; --m-verde-fondo: #263A2D; --m-azul: #9DB5FF; --m-primario: var(--primary-400, #9DB5FF); --m-azul-fondo: #2B3150; --m-gris: #38342E;
                --m-sombra: 0 1px 2px rgb(0 0 0 / .25), 0 8px 24px rgb(0 0 0 / .25); }
            .tq-mien .n { font-variant-numeric: tabular-nums; }
            .tq-mien :focus-visible { outline: 2px solid var(--m-oro-vivo); outline-offset: 2px; }
            .tq-mien-etiqueta { font-size: 11px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--m-suave); }
            .tq-mien-cab { position: relative; overflow: hidden; background: var(--m-sup); border: 1px solid var(--m-oro-linea); border-radius: 16px; padding: 26px 28px; display: flex; gap: 24px; align-items: center; justify-content: space-between; box-shadow: var(--m-sombra); }
            .tq-mien-cab::after { content: ""; position: absolute; right: -90px; top: -110px; width: 320px; height: 320px; border-radius: 50%; background: radial-gradient(circle, color-mix(in oklab, var(--m-oro-vivo) 14%, transparent) 0%, transparent 70%); pointer-events: none; }
            .tq-mien-cab-texto { display: flex; flex-direction: column; gap: 6px; min-width: 0; position: relative; z-index: 1; }
            .tq-mien-fecha { color: var(--m-suave); font-size: 13px; font-weight: 600; }
            .tq-mien-saludo { margin: 0; font-size: 26px; font-weight: 700; letter-spacing: -.01em; text-wrap: balance; }
            .tq-mien-frase { margin: 0 0 0 1.25rem; color: var(--m-suave); font-size: 15px; max-width: 62ch; }
            .tq-mien-frase b { color: var(--m-primario); font-weight: 600; }
            .tq-mien-anillo { position: relative; z-index: 1; width: 116px; height: 116px; flex: none; }
            .tq-mien-anillo svg { width: 100%; height: 100%; transform: rotate(-90deg); }
            .tq-mien-anillo .arco { stroke: var(--m-oro-vivo); stroke-linecap: round; transition: stroke-dashoffset .9s cubic-bezier(.3,.7,.3,1); }
            .tq-mien-anillo .centro { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; }
            .tq-mien-anillo .centro b { font-size: 24px; font-weight: 700; }
            .tq-mien-anillo .centro span { font-size: 11.5px; color: var(--m-suave); }
            @media (max-width: 640px) { .tq-mien-cab { padding: 20px; } .tq-mien-saludo { font-size: 21px; } .tq-mien-anillo { width: 92px; height: 92px; } }
            .tq-mien-dia { background: var(--m-sup); border: 1px solid var(--m-borde); border-radius: 16px; padding: 16px 22px 14px; box-shadow: var(--m-sombra); }
            .tq-mien-dia-cab { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 52px; font-size: 12px; color: var(--m-suave); }
            .tq-mien-riel { position: relative; height: 8px; border-radius: 999px; background: var(--m-gris); margin: 0 6px; }
            .tq-mien-riel .pasado { position: absolute; inset: 0 auto 0 0; border-radius: 999px; background: color-mix(in oklab, var(--m-oro-vivo) 32%, transparent); }
            .tq-mien-ahora { position: absolute; top: -20px; bottom: -6px; width: 2px; background: var(--m-oro-vivo); transform: translateX(-1px); }
            .tq-mien-ahora::before { content: "ahora"; position: absolute; top: -2px; left: 6px; font-size: 10.5px; font-weight: 700; color: var(--m-oro); white-space: nowrap; }
            .tq-mien-cita { position: absolute; top: 50%; transform: translate(-50%, -50%); border: 0; background: none; padding: 0; cursor: pointer; }
            .tq-mien-cita i { display: block; width: 14px; height: 14px; border-radius: 50%; background: var(--m-sup); border: 3px solid var(--m-azul); box-shadow: 0 0 0 3px var(--m-sup); }
            .tq-mien-cita[data-pasada] i { border-color: var(--m-tenue); }
            .tq-mien-cita > span { position: absolute; top: 18px; left: 50%; transform: translateX(-50%); white-space: nowrap; font-size: 11.5px; color: var(--m-suave); text-align: center; line-height: 1.25; }
            .tq-mien-cita > span b { display: block; color: var(--m-texto); font-weight: 600; }
            .tq-mien-cita[data-arriba] > span { top: auto; bottom: 18px; display: flex; flex-direction: column-reverse; }
            @media (max-width: 640px) { .tq-mien-cita > span { font-size: 0; } .tq-mien-cita > span b { font-size: 11px; } }
            .tq-mien-horas { display: flex; justify-content: space-between; margin-top: 42px; font-size: 10.5px; color: var(--m-tenue); }
            .tq-mien-globo { position: absolute; z-index: 5; top: 30px; transform: translateX(-50%); background: var(--m-sup); border: 1px solid var(--m-borde); border-radius: 12px; padding: 10px 12px; box-shadow: var(--m-sombra); width: 250px; font-size: 12.5px; text-align: left; }
            .tq-mien-globo b { display: block; font-size: 13.5px; margin-bottom: 2px; }
            .tq-mien-globo a { color: var(--m-azul); font-weight: 600; }
            .tq-mien-cuerpo { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 18px; align-items: start; }
            @media (max-width: 1100px) { .tq-mien-cuerpo { grid-template-columns: minmax(0, 1fr); } }
            .tq-mien-bloque { background: var(--m-sup); border: 1px solid var(--m-borde); border-radius: 16px; padding: 20px 22px; box-shadow: var(--m-sombra); display: flex; flex-direction: column; gap: 14px; min-width: 0; }
            .tq-mien-bloque h2 { margin: 0; font-size: 17px; font-weight: 700; }
            .tq-mien-bloque-cab { display: flex; justify-content: space-between; align-items: center; gap: 10px; }
            .tq-mien-anclar { display: inline-flex; align-items: center; gap: 5px; border: 1px solid var(--m-borde); background: var(--m-sup); color: var(--m-suave); border-radius: 8px; padding: 4px 10px; font-size: 12.5px; font-weight: 600; cursor: pointer; }
            .tq-mien-anclar:hover { color: var(--m-texto); border-color: color-mix(in oklab, var(--m-texto) 35%, transparent); }
            html.tq-mien-anclado .tq-mien-anclar { display: none; }
            .tq-mien-der { display: flex; flex-direction: column; gap: 18px; min-width: 0; }
            .tq-mien-grupo { display: flex; flex-direction: column; gap: 8px; }
            .tq-mien-lista { display: flex; flex-direction: column; gap: 8px; overflow: hidden; }
            .tq-mien-lista.tq-pasa[data-dir="der"] > :not([style*="display: none"]) { animation: tq-mien-pag-der .28s ease both; animation-delay: 0s !important; }
            .tq-mien-lista.tq-pasa[data-dir="izq"] > :not([style*="display: none"]) { animation: tq-mien-pag-izq .28s ease both; animation-delay: 0s !important; }
            @keyframes tq-mien-pag-der { from { opacity: 0; transform: translateX(22px); } to { opacity: 1; transform: none; } }
            @keyframes tq-mien-pag-izq { from { opacity: 0; transform: translateX(-22px); } to { opacity: 1; transform: none; } }
            .tq-mien-pag { display: flex; align-items: center; justify-content: flex-end; gap: 6px; font-size: 12px; color: var(--m-suave); font-variant-numeric: tabular-nums; }
            .tq-mien-pag button { border: 1px solid var(--m-borde); background: var(--m-sup); color: inherit; border-radius: 7px; min-width: 26px; height: 24px; cursor: pointer; font-size: 13px; line-height: 1; }
            .tq-mien-pag button:disabled { opacity: .4; cursor: default; }
            .tq-mien-pag .puntos { display: inline-flex; gap: 5px; margin: 0 4px; }
            .tq-mien-pag .puntos button { min-width: 0; width: 8px; height: 8px; padding: 0; border-radius: 50%; border: 0; background: var(--m-borde); }
            .tq-mien-pag .puntos button[aria-current="true"] { background: var(--m-texto); }
            .tq-mien-grupo .tq-mien-etiqueta[data-tono="urgente"] { color: var(--m-coral); }
            .tq-mien-fila { --c: var(--m-azul); --cf: var(--m-azul-fondo); display: flex; align-items: center; gap: 12px; border: 1px solid var(--m-borde); border-radius: 12px; padding: 11px 12px; background: var(--m-sup); transition: opacity .25s ease, transform .25s ease; }
            .tq-mien-fila[data-u="urgente"] { --c: var(--m-coral); --cf: var(--m-coral-fondo); }
            .tq-mien-fila[data-u="semana"] { --c: var(--m-ambar); --cf: var(--m-ambar-fondo); }
            .tq-mien-fila[data-entra] { animation: tq-mien-entra .35s ease both; }
            .tq-mien-fila[data-sale] { opacity: 0; transform: translateX(24px); }
            @keyframes tq-mien-entra { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
            .tq-mien-ico { width: 36px; height: 36px; flex: none; border-radius: 10px; background: var(--cf); color: var(--c); display: grid; place-items: center; }
            .tq-mien-ico svg { width: 19px; height: 19px; }
            .tq-mien-que { flex: 1; min-width: 0; }
            .tq-mien-que b { display: block; font-weight: 600; font-size: 14px; }
            .tq-mien-que span { display: block; font-size: 12.5px; color: var(--m-suave); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .tq-mien-accion { flex: none; border-radius: 9px; padding: 7px 14px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid var(--m-borde); background: var(--m-sup); color: inherit; text-decoration: none; white-space: nowrap; }
            .tq-mien-accion:hover { border-color: var(--m-oro-vivo); }
            .tq-mien-accion[data-dorada] { background: var(--m-oro-boton); border-color: var(--m-oro-boton); color: var(--m-oro-tinta); }
            .tq-mien-sub { display: flex; flex-direction: column; gap: 6px; margin: -2px 0 2px 48px; }
            .tq-mien-sub > div { display: flex; justify-content: space-between; align-items: center; gap: 10px; font-size: 12.5px; border-left: 2px solid var(--m-borde); padding: 4px 0 4px 10px; }
            .tq-mien-sub .que { min-width: 0; }
            .tq-mien-sub .que span { display: block; color: var(--m-suave); font-size: 12px; }
            .tq-mien-sub a, .tq-mien-sub button { font-size: 12px; border: 1px solid var(--m-borde); border-radius: 7px; background: var(--m-sup); padding: 2px 9px; cursor: pointer; color: inherit; text-decoration: none; white-space: nowrap; }
            .tq-mien-vacio { text-align: center; padding: 34px 10px 26px; display: flex; flex-direction: column; align-items: center; gap: 10px; color: var(--m-suave); }
            .tq-mien-vacio b { color: var(--m-texto); font-size: 16px; }
            .tq-mien-vacio svg { width: 76px; height: 76px; }
            .tq-mien-pildora { display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--m-oro-linea); background: var(--m-oro-fondo); color: var(--m-oro); border-radius: 999px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; cursor: pointer; }
            .tq-mien-menu { position: absolute; right: 0; top: calc(100% + 6px); background: var(--m-sup); border: 1px solid var(--m-borde); border-radius: 12px; box-shadow: var(--m-sombra); padding: 6px; z-index: 6; min-width: 150px; }
            .tq-mien-menu button { display: block; width: 100%; text-align: left; border: 0; background: none; padding: 6px 10px; border-radius: 8px; cursor: pointer; font-size: 13px; color: inherit; }
            .tq-mien-menu button:hover, .tq-mien-menu button[aria-current] { background: var(--m-oro-fondo); color: var(--m-oro); }
            .tq-mien-cifras { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .tq-mien-cifra { text-align: left; border: 1px solid var(--m-borde); border-radius: 12px; padding: 12px 12px 10px; background: var(--m-sup2); cursor: pointer; display: flex; flex-direction: column; gap: 4px; min-width: 0; color: inherit; transition: border-color .15s, box-shadow .15s; }
            .tq-mien-cifra:hover { border-color: color-mix(in oklab, var(--m-texto) 35%, transparent); box-shadow: var(--m-sombra); }
            .tq-mien-cifra[data-tono="coral"] { border-color: color-mix(in oklab, var(--m-coral) 45%, transparent); }
            .tq-mien-cifra[data-tono="coral"]:hover { border-color: var(--m-coral); }
            .tq-mien-toca { margin: 2px 0 0; font-size: 12px; color: var(--m-tenue); }
            .tq-mien-cifra > span { font-size: 12px; color: var(--m-suave); }
            .tq-mien-cifra b { font-size: clamp(15px, 1.35vw, 20px); font-weight: 700; line-height: 1.15; font-variant-numeric: tabular-nums; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .tq-mien-cifra small { font-size: 11.5px; color: var(--m-suave); }
            .tq-mien-cifra[data-tono="coral"] b, .tq-mien-cifra[data-tono="coral"] small { color: var(--m-coral); }
            .tq-mien-cifra[data-tono="ambar"] b, .tq-mien-cifra[data-tono="ambar"] small { color: var(--m-ambar); }
            .tq-mien-cifra svg { width: 100%; height: 26px; display: block; }
            .tq-mien-alerta { display: flex; flex-direction: column; gap: 6px; color: inherit; text-decoration: none; padding: 8px 10px; margin: 0 -10px; border-radius: 10px; transition: background .15s; }
            .tq-mien-alerta:hover { background: var(--m-sup2); }
            .tq-mien-alerta .linea { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; font-size: 13px; }
            .tq-mien-alerta .linea b { font-weight: 600; min-width: 0; }
            .tq-mien-alerta .frase { font-size: 12.5px; color: var(--m-suave); }
            .tq-mien-chip { flex: none; font-size: 11.5px; font-weight: 700; padding: 2px 8px; border-radius: 999px; white-space: nowrap; font-variant-numeric: tabular-nums; }
            .tq-mien-chip[data-tono="coral"] { background: var(--m-coral-fondo); color: var(--m-coral); }
            .tq-mien-chip[data-tono="ambar"] { background: var(--m-ambar-fondo); color: var(--m-ambar); }
            .tq-mien-barra { position: relative; height: 20px; border-radius: 6px; background: var(--m-gris); overflow: hidden; }
            .tq-mien-barra span { position: absolute; inset: 0 auto 0 0; border-radius: 6px; }
            .tq-mien-barra[data-tono="coral"] span { background: color-mix(in oklab, var(--m-coral) 40%, var(--m-gris)); }
            .tq-mien-barra[data-tono="ambar"] span { background: color-mix(in oklab, var(--m-ambar) 40%, var(--m-gris)); }
            .tq-mien-barra[data-tono="azul"] span { background: color-mix(in oklab, var(--m-azul) 32%, var(--m-gris)); }
            .tq-mien-barra em { position: absolute; left: 8px; top: 0; bottom: 0; display: flex; align-items: center; font-style: normal; font-size: 11.5px; font-weight: 600; color: var(--m-texto); white-space: nowrap; }
            .tq-mien-pie { text-align: center; font-size: 12px; color: var(--m-tenue); }
            .tq-mien-pie i { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--m-verde); margin-right: 6px; vertical-align: 1px; }
            @media (prefers-reduced-motion: reduce) { .tq-mien *, .tq-mien *::before { animation: none !important; transition: none !important; } }
            html.tq-sin-animaciones .tq-mien * { animation: none !important; transition: none !important; }
        </style>

        {{-- 1 · Cabecera --}}
        <section class="tq-mien-cab" aria-label="Saludo">
            <div class="tq-mien-cab-texto">
                <span class="tq-mien-fecha n">{{ $fecha }}</span>
                <h1 class="tq-mien-saludo">{{ $saludo }}</h1>
                <p class="tq-mien-frase">
                    @if ($frase === null)
                        No te queda nada para hoy. Buen trabajo.
                    @else
                        Te {{ $frase['n'] === 1 ? 'queda' : 'quedan' }} <b>{{ $frase['n'] }} {{ $frase['n'] === 1 ? 'cosa' : 'cosas' }}</b> para hoy. Empieza por <b>{{ \Illuminate\Support\Str::lcfirst($frase['que']) }}</b>: {{ $frase['porque'] }}.
                    @endif
                </p>
            </div>
            <div class="tq-mien-anillo" role="img" aria-label="{{ $hechos }} de {{ $todos }} resueltos hoy"
                x-data="{ lleno: entrada ? 0 : {{ $todos ? $hechos / $todos : 1 }} }" x-init="$nextTick(() => setTimeout(() => lleno = {{ $todos ? $hechos / $todos : 1 }}, 80))">
                <svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="50" fill="none" stroke-width="10" style="stroke: var(--m-gris)"/><circle class="arco" cx="60" cy="60" r="50" fill="none" stroke-width="10" stroke-dasharray="314.16" :stroke-dashoffset="314.16 * (1 - lleno)"/></svg>
                <div class="centro"><b class="n">{{ $hechos }}/{{ $todos }}</b><span>resueltos</span></div>
            </div>
        </section>

        {{-- 2 · La línea del día --}}
        <section class="tq-mien-dia" aria-label="Tu día" x-data="{ ahora: {{ $pct($ahoraMin) }}, abierta: null, tic() { const d = new Date(new Date().toLocaleString('en-US', { timeZone: 'America/Lima' })); this.ahora = Math.max(0, Math.min(100, (d.getHours() * 60 + d.getMinutes() - 480) / 660 * 100)) } }"
            x-init="setInterval(() => tic(), 30000)" x-on:click.outside="abierta = null">
            <div class="tq-mien-dia-cab"><span class="tq-mien-etiqueta">Tu día</span>
                <span>{{ count($agenda) === 0 ? 'Nada en tu agenda hoy' : count($agenda).' en tu agenda · '.collect($agenda)->filter(fn ($c) => $minuto($c['hora']) >= $ahoraMin)->count().' por delante' }}</span></div>
            <div class="tq-mien-riel">
                <div class="pasado" :style="`width: ${ahora}%`"></div>
                <div class="tq-mien-ahora" :style="`left: ${ahora}%`"></div>
                @foreach ($agenda as $i => $c)
                    @php($p = $pct($minuto($c['hora'])))
                    @php($arriba = $i > 0 && $minuto($c['hora']) - $minuto($agenda[$i - 1]['hora']) < 90 && ! (($arriba ?? false)))
                    <button type="button" class="tq-mien-cita" style="left: {{ $p }}%" @if ($arriba) data-arriba @endif @if ($minuto($c['hora']) < $ahoraMin) data-pasada @endif x-on:click.stop="abierta = abierta === {{ $i }} ? null : {{ $i }}" aria-label="{{ $c['hora'] }} · {{ $c['titulo'] }}">
                        <i></i><span><b class="n">{{ $c['hora'] }}</b>{{ $c['titulo'] }}</span>
                    </button>
                    <div class="tq-mien-globo" data-tq-capa x-on:tq-cerrar="abierta = null" x-show="abierta === {{ $i }}" x-cloak style="left: clamp(125px, {{ $p }}%, calc(100% - 125px))">
                        <b>{{ $c['titulo'] }} · {{ $c['hora'] }}</b>{{ $c['sub'] }}<br><span style="color: var(--m-suave)">{{ $c['detalle'] }}</span><br><a target="_blank" href="{{ $c['url'] }}">Abrir la agenda →</a>
                    </div>
                @endforeach
            </div>
            <div class="tq-mien-horas n"><span>8:00</span><span>10:00</span><span>12:00</span><span>14:00</span><span>16:00</span><span>19:00</span></div>
        </section>

        <div class="tq-mien-cuerpo" @if ($roles === [] && $vigilar === []) style="grid-template-columns: minmax(0, 1fr)" @endif>
            {{-- 3 · Para hoy --}}
            <section class="tq-mien-bloque" id="para-hoy" aria-label="Para hoy" style="scroll-margin-top: 80px">
                <div class="tq-mien-bloque-cab"><h2>Para hoy</h2><span style="display: inline-flex; align-items: center; gap: 12px"><span class="tq-mien-etiqueta">{{ $total === 0 ? '' : $total.($total === 1 ? ' pendiente' : ' pendientes') }}</span>
                    <button type="button" class="tq-mien-anclar" x-on:click="Livewire.dispatch('tq-mien-anclar')" title="Anclar la lista de hoy al costado, para tenerla a la vista en todos los módulos"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width: 15px; height: 15px"><path d="M9 4h6l-1 5 3 3v2H7v-2l3-3-1-5Z"/><path d="M12 14v6"/></svg> Anclar</button></span></div>
                @if ($total === 0)
                    <div class="tq-mien-vacio">
                        <svg viewBox="0 0 120 120" aria-hidden="true"><defs><radialGradient id="tq-mien-g" cx="38%" cy="30%"><stop offset="0" stop-color="#FFF5C8"/><stop offset="1" stop-color="#E3A920" stop-opacity="0"/></radialGradient></defs><circle cx="60" cy="64" r="44" fill="#F5C842"/><circle cx="60" cy="64" r="44" fill="url(#tq-mien-g)" opacity=".5"/><path d="M42 62 Q48 54 54 62 M66 62 Q72 54 78 62" stroke="#3B2A00" stroke-width="3.6" fill="none" stroke-linecap="round"/><path d="M47 76 Q60 90 73 76" stroke="#3B2A00" stroke-width="3.4" fill="none" stroke-linecap="round"/><ellipse cx="38" cy="74" rx="6" ry="3.5" fill="#FF8A7A" opacity=".4"/><ellipse cx="82" cy="74" rx="6" ry="3.5" fill="#FF8A7A" opacity=".4"/></svg>
                        <b>Nada pendiente para hoy</b><span>Todo lo tuyo está al día. Si llega algo nuevo, aparece aquí.</span>
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 18px">
                        @foreach ($grupos as $g)
                            {{-- MV-132: cinco filas por página en cada grupo; pasar de página mueve solo ese grupo, sin ir al servidor. --}}
                            <div class="tq-mien-grupo" wire:key="grupo-{{ $g['clave'] }}-{{ count($g['filas']) }}"
                                x-data="{ por: 5, n: {{ count($g['filas']) }}, pag: 0, alto: null,
                                    get paginas() { return Math.ceil(this.n / this.por) },
                                    ver(i) { return Math.floor(i / this.por) === this.pag },
                                    ir(p) {
                                        if (p < 0 || p >= this.paginas || p === this.pag) return
                                        const l = this.$refs.lista
                                        l.dataset.dir = p > this.pag ? 'der' : 'izq'
                                        this.entrada = false; this.pag = p; (window.tqMienPag ??= {})[@js($g['clave'])] = p
                                        l.classList.remove('tq-pasa'); void l.offsetWidth; l.classList.add('tq-pasa')
                                    } }"
                                x-init="pag = Math.min((window.tqMienPag ?? {})[@js($g['clave'])] ?? 0, Math.max(0, paginas - 1)); $nextTick(() => { if (paginas > 1 && pag === 0) $refs.lista.style.minHeight = $refs.lista.offsetHeight + 'px' })">
                                <span class="tq-mien-etiqueta" data-tono="{{ $g['clave'] }}">{{ $g['titulo'] }} · {{ $g['n'] }}</span>
                                <div class="tq-mien-lista" x-ref="lista">
                                @foreach ($g['filas'] as $f)
                                    @if ($f['agrupada'])
                                        <div x-show="ver({{ $loop->index }})" x-data="{ abierto: false }" wire:key="g-{{ md5($g['clave'].$f['titulo']) }}" style="display: flex; flex-direction: column; gap: 8px">
                                            <div class="tq-mien-fila" data-u="{{ $g['clave'] }}" :data-entra="entrada ? '' : null" style="animation-delay: {{ min($k++, 12) * 90 }}ms">
                                                <span class="tq-mien-ico"><x-filament::icon :icon="$f['icono']" /></span>
                                                <div class="tq-mien-que"><b>{{ $f['titulo'] }} · {{ count($f['items']) }}</b><span>{{ $f['modulo'] }} · {{ \Illuminate\Support\Str::limit(collect($f['items'])->pluck('que')->take(2)->implode(' · '), 80) }}</span></div>
                                                <button type="button" class="tq-mien-accion" x-on:click="abierto = ! abierto" x-text="abierto ? 'Cerrar' : 'Ver los {{ count($f['items']) }}'">Ver los {{ count($f['items']) }}</button>
                                            </div>
                                            <div class="tq-mien-sub" x-show="abierto" x-cloak>
                                                @foreach ($f['items'] as $i)
                                                    <div wire:key="p-{{ $i['id'] }}">
                                                        <div class="que">{{ $i['que'] }}<span>{{ \Illuminate\Support\Str::limit($i['detalle'], 90) }}</span></div>
                                                        @if ($i['mien'])<button type="button" wire:click="resolverYa(@js($i['id']))">{{ $i['accion'] }}</button>@else<a target="_blank" href="{{ $i['url'] }}">{{ $i['accion'] }}</a>@endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <div class="tq-mien-fila" x-show="ver({{ $loop->index }})" data-u="{{ $g['clave'] }}" :data-entra="entrada ? '' : null" style="animation-delay: {{ min($k++, 12) * 90 }}ms" wire:key="p-{{ $f['id'] }}" x-data="{ sale: false }" :data-sale="sale ? '' : null">
                                            <span class="tq-mien-ico"><x-filament::icon :icon="$f['icono']" /></span>
                                            <div class="tq-mien-que"><b>{{ $f['que'] }}</b><span title="{{ $f['detalle'] }}">{{ $f['detalle'] }}</span></div>
                                            @if ($f['mien'])
                                                <button type="button" class="tq-mien-accion" @if ($g['clave'] === 'urgente') data-dorada @endif x-on:click="sale = true; setTimeout(() => $wire.resolverYa(@js($f['id'])), 220)">{{ $f['accion'] }}</button>
                                            @else
                                                <a class="tq-mien-accion" target="_blank" href="{{ $f['url'] }}" @if ($g['clave'] === 'urgente') data-dorada @endif>{{ $f['accion'] }}</a>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                                </div>
                                @if (count($g['filas']) > 5)
                                    <div class="tq-mien-pag" role="navigation" aria-label="Páginas de {{ mb_strtolower($g['titulo']) }}">
                                        <span x-text="`${pag * por + 1}–${Math.min(n, (pag + 1) * por)} de ${n}`">1–5 de {{ count($g['filas']) }}</span>
                                        <button type="button" x-on:click="ir(pag - 1)" x-bind:disabled="pag === 0" aria-label="Página anterior">‹</button>
                                        @if (ceil(count($g['filas']) / 5) <= 6)
                                            <span class="puntos">@for ($pg = 0; $pg < ceil(count($g['filas']) / 5); $pg++)<button type="button" x-on:click="ir({{ $pg }})" x-bind:aria-current="pag === {{ $pg }}" aria-label="Página {{ $pg + 1 }}"></button>@endfor</span>
                                        @endif
                                        <button type="button" x-on:click="ir(pag + 1)" x-bind:disabled="pag >= paginas - 1" aria-label="Página siguiente">›</button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="tq-mien-der">
                {{-- 4 · Cómo va lo tuyo --}}
                @if ($roles !== [])
                    <section class="tq-mien-bloque" id="como-va" aria-label="Cómo va lo tuyo" style="scroll-margin-top: 80px">
                        <div class="tq-mien-bloque-cab"><h2>Cómo va lo tuyo</h2>
                            @if (count($roles) > 1)
                                <span style="position: relative" x-data="{ menu: false }" x-on:click.outside="menu = false">
                                    <button type="button" class="tq-mien-pildora" x-on:click="menu = ! menu" aria-haspopup="true">{{ $roles[$this->rol] ?? '' }} ▾</button>
                                    <div class="tq-mien-menu" data-tq-capa x-on:tq-cerrar="menu = false" x-show="menu" x-cloak>
                                        @foreach ($roles as $clave => $nombre)
                                            <button type="button" wire:click="elegirRol('{{ $clave }}')" x-on:click="menu = false" @if ($clave === $this->rol) aria-current="true" @endif>{{ $nombre }}</button>
                                        @endforeach
                                    </div>
                                </span>
                            @else
                                <span class="tq-mien-pildora" style="cursor: default">{{ reset($roles) }}</span>
                            @endif
                        </div>
                        <div class="tq-mien-cifras">
                            @foreach ($cifras as $c)
                                <button type="button" class="tq-mien-cifra" data-tono="{{ $c['tono'] }}" wire:click="mountAction('deDondeSale', { clave: '{{ $c['clave'] }}' })" wire:key="c-{{ $this->rol }}-{{ $c['clave'] }}">
                                    <span>{{ $c['titulo'] }}</span><b>{{ $c['valor'] }}</b><small>{{ $c['nota'] }}</small>{!! $dibujarChispa($c['serie'], $c['tono']) !!}
                                </button>
                            @endforeach
                        </div>
                        <p class="tq-mien-toca">Toca una cifra para ver de dónde sale.</p>
                    </section>
                @endif

                {{-- 5 · A vigilar --}}
                @if ($vigilar !== [])
                    <section class="tq-mien-bloque" aria-label="A vigilar" x-data="{ todas: false }">
                        <h2>A vigilar</h2>
                        @foreach ($vigilar as $i => $a)
                            <a class="tq-mien-alerta" target="_blank" href="{{ $a['url'] }}" @if ($i >= 5) x-show="todas" x-cloak @endif>
                                <span class="linea"><b>{{ $a['titulo'] }}</b><span class="tq-mien-chip" data-tono="{{ $a['tono'] }}">{{ $a['etiqueta'] }}</span></span>
                                <span class="frase">{{ $a['frase'] }}</span>
                                @foreach ($a['barras'] as $b)
                                    <span class="tq-mien-barra" data-tono="{{ $b['tono'] }}"><span style="width: {{ max(2, min(100, $b['pct'])) }}%"></span><em>{{ $b['rotulo'] }}</em></span>
                                @endforeach
                            </a>
                        @endforeach
                        @if (count($vigilar) > 5)
                            <button type="button" x-on:click="todas = ! todas" style="align-self: flex-start; border: 0; background: none; color: var(--m-azul); font-weight: 600; cursor: pointer; padding: 0; font-size: 13px" x-text="todas ? 'Ver menos' : 'Ver todas ({{ count($vigilar) }})'">Ver todas ({{ count($vigilar) }})</button>
                        @endif
                    </section>
                @endif
            </div>
        </div>
        <div class="tq-mien-pie" wire:poll.120s.visible><i></i><span title="Revisado a las {{ $revisado }}">Revisado hace un momento · {{ $fuentes }} fuentes</span></div>
    </div>
</x-filament-panels::page>
