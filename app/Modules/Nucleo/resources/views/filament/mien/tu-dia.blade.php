{{--
    Observación 15.9 (MV-136, lienzo `docs/vibe/pedidos/lienzos/mien/tu-dia.html`): «Tu día» de Mien. Una línea de
    tiempo recta de 8:00 a 19:00 sobre el cielo de la ciudad de la persona: la hora real pinta el cielo y mueve el
    astro según la salida y la puesta del sol de hoy (amanecer y atardecer, media hora alrededor de cada una); el clima
    real (CieloDeSede, Open-Meteo, 30 min) lo cambia: soleado, nublado o llovizna. Si no hay clima, solo la hora. Las
    citas, en el dorado de Mien: hecha, llena; pendiente, solo el borde; la próxima, más grande y con un pulso.
    Recibe `$agenda` (list<{id, hora, titulo, nombre, sub, detalle, url, hecha}>) y `$cielo` ({ciudad, salida, puesta, grados, clima}).
--}}
@php
    $citas = array_map(fn (array $c): array => ['id' => (int) ($c['id'] ?? 0), 'hora' => $c['hora'], 'nombre' => $c['nombre'] ?? $c['titulo'], 'sub' => $c['sub'],
        'detalle' => $c['detalle'], 'url' => $c['url'], 'hecha' => (bool) ($c['hecha'] ?? false)], $agenda);
@endphp
<section class="tq-td" aria-label="Tu día"
    x-data="{
        salida: {{ (int) $cielo['salida'] }}, puesta: {{ (int) $cielo['puesta'] }}, clima: @js($cielo['clima'] ?? 'sin'),
        ahora: 0, hora: '', abierta: null, llenando: null,
        citas: @js($citas),
        tic() {
            const d = new Date(new Date().toLocaleString('en-US', { timeZone: 'America/Lima' }))
            this.ahora = d.getHours() * 60 + d.getMinutes()
            this.hora = d.getHours() + ':' + String(d.getMinutes()).padStart(2, '0')
        },
        min(h) { const [a, b] = h.split(':').map(Number); return a * 60 + b },
        pct(m) { return Math.max(0, Math.min(100, (m - 480) / 660 * 100)) },
        get momento() {
            const a = this.ahora, s = this.salida, p = this.puesta
            if (Math.abs(a - s) <= 30) return 'amanecer'
            if (Math.abs(a - p) <= 30) return 'atardecer'
            if (a < s || a > p) return 'noche'
            if (a < 11 * 60) return 'manana'
            if (a < 14 * 60) return 'mediodia'
            return 'tarde'
        },
        get astro() {
            if (this.momento === 'noche') return { left: 78, top: 30 }
            const t = Math.max(0, Math.min(1, (this.ahora - this.salida) / (this.puesta - this.salida)))
            return { left: 5 + t * 90, top: 64 - Math.sin(Math.PI * t) * 46 }
        },
        get proxima() { const c = this.citas.find((x) => ! x.hecha && this.min(x.hora) >= this.ahora); return c ? c.id : null },
        estado(c) { return c.hecha ? 'hecha' : (c.id === this.proxima ? 'proxima' : 'pendiente') },
        marcar(c) { this.llenando = c.id; c.hecha = true; $wire.marcarCita(c.id); setTimeout(() => { this.llenando = null }, 700) },
    }"
    x-init="tic(); setInterval(() => tic(), 30000)" x-on:click.outside="abierta = null">
    <style>
        .tq-td { --td-franja: rgb(255 255 255 / .86); --td-pastilla: rgb(255 255 255 / .76); --td-pastilla-texto: #2A2620; --td-oro: #E3A920;
            position: relative; border-radius: 16px; overflow: hidden; border: 1px solid var(--m-borde); box-shadow: var(--m-sombra); background: var(--m-sup); }
        .dark .tq-td { --td-franja: rgb(38 35 31 / .86); --td-oro: #F2C14E; }
        @property --td-arriba { syntax: "<color>"; inherits: true; initial-value: #8EC9F0; }
        @property --td-abajo { syntax: "<color>"; inherits: true; initial-value: #D6EDFA; }
        .tq-td-cielo { position: relative; height: 172px; overflow: hidden; isolation: isolate; background: linear-gradient(to bottom, var(--td-arriba) 0 52%, var(--td-abajo) 52% 100%); transition: --td-arriba 2s ease, --td-abajo 2s ease; }
        .tq-td-cielo[data-momento="amanecer"] { --td-arriba: #F2A7A6; --td-abajo: #FFD5B4; }
        .tq-td-cielo[data-momento="manana"] { --td-arriba: #8EC9F0; --td-abajo: #D6EDFA; }
        .tq-td-cielo[data-momento="mediodia"] { --td-arriba: #3D9BE9; --td-abajo: #A9D8F8; }
        .tq-td-cielo[data-momento="tarde"] { --td-arriba: #69ADE6; --td-abajo: #F2E1C3; }
        .tq-td-cielo[data-momento="atardecer"] { --td-arriba: #EE8656; --td-abajo: #FBC68F; }
        .tq-td-cielo[data-momento="noche"] { --td-arriba: #152242; --td-abajo: #2B3D6A; }
        .tq-td-cielo[data-clima="nublado"] { background: linear-gradient(to bottom, color-mix(in oklab, var(--td-arriba) 45%, var(--td-gris-a)) 0 52%, color-mix(in oklab, var(--td-abajo) 45%, var(--td-gris-b)) 52% 100%); }
        .tq-td-cielo[data-clima="llovizna"] { background: linear-gradient(to bottom, color-mix(in oklab, var(--td-arriba) 32%, var(--td-gris-a)) 0 52%, color-mix(in oklab, var(--td-abajo) 32%, var(--td-gris-b)) 52% 100%); }
        .tq-td-cielo { --td-gris-a: #8F99A6; --td-gris-b: #B9C0C8; }
        .tq-td-cielo[data-momento="noche"] { --td-gris-a: #1F2533; --td-gris-b: #2C3140; }
        .tq-td-astro { position: absolute; width: 34px; height: 34px; margin: -17px 0 0 -17px; border-radius: 50%; z-index: 1; transition: left 2s cubic-bezier(.3,.7,.3,1), top 2s cubic-bezier(.3,.7,.3,1), opacity 1.2s, filter 1.2s; }
        .tq-td-astro.sol { background: radial-gradient(circle at 40% 38%, #FFF6C9, #FFD45A 62%, #F7B731); }
        .tq-td-astro.sol::before { content: ""; position: absolute; inset: -22px; border-radius: 50%; background: radial-gradient(circle, rgb(255 222 120 / .55), rgb(255 222 120 / 0) 70%); animation: tq-td-late 4.5s ease-in-out infinite; z-index: -1; }
        .tq-td-astro.luna { background: radial-gradient(circle at 62% 40%, #FFFDF3, #E7E3D3 70%); box-shadow: 0 0 22px rgb(255 252 230 / .35); }
        .tq-td-astro.luna::after { content: ""; position: absolute; width: 30px; height: 30px; top: -4px; left: -10px; border-radius: 50%; background: var(--td-arriba); }
        .tq-td-cielo[data-clima="nublado"] .tq-td-astro.luna::after, .tq-td-cielo[data-clima="llovizna"] .tq-td-astro.luna::after { background: color-mix(in oklab, var(--td-arriba) 40%, var(--td-gris-a)); }
        @keyframes tq-td-late { 50% { transform: scale(1.18); opacity: .7; } }
        .tq-td-cielo[data-clima="nublado"] .tq-td-astro.sol, .tq-td-cielo[data-clima="llovizna"] .tq-td-astro.sol { filter: saturate(.35) brightness(.95); opacity: .55; }
        .tq-td-cielo[data-clima="nublado"] .tq-td-astro.sol::before, .tq-td-cielo[data-clima="llovizna"] .tq-td-astro.sol::before { animation: none; opacity: .25; }
        .tq-td-estrellas { position: absolute; inset: 0; opacity: 0; transition: opacity 1.4s; }
        .tq-td-cielo[data-momento="noche"] .tq-td-estrellas { opacity: 1; }
        .tq-td-cielo[data-momento="noche"]:is([data-clima="nublado"], [data-clima="llovizna"]) .tq-td-estrellas { opacity: .25; }
        .tq-td-estrellas i { position: absolute; width: 2px; height: 2px; border-radius: 50%; background: #FFFBEA; animation: tq-td-titila 3.2s ease-in-out infinite; }
        @keyframes tq-td-titila { 50% { opacity: .35; } }
        .tq-td-nubes, .tq-td-lluvia { position: absolute; inset: 0; pointer-events: none; z-index: 2; }
        .tq-td-nube { position: absolute; height: 26px; border-radius: 999px; background: var(--td-nube, rgb(255 255 255 / .8)); animation: tq-td-pasa linear infinite; }
        .tq-td-nube::before, .tq-td-nube::after { content: ""; position: absolute; border-radius: 50%; background: inherit; }
        .tq-td-nube::before { width: 46%; height: 170%; left: 18%; bottom: 20%; }
        .tq-td-nube::after { width: 34%; height: 130%; left: 50%; bottom: 25%; }
        .tq-td-cielo[data-clima="nublado"], .tq-td-cielo[data-clima="llovizna"] { --td-nube: rgb(236 238 242 / .82); }
        .tq-td-cielo[data-momento="noche"]:is([data-clima="nublado"], [data-clima="llovizna"]) { --td-nube: rgb(120 128 145 / .55); }
        @keyframes tq-td-pasa { from { transform: translateX(-180px); } to { transform: translateX(1400px); } }
        .tq-td-gota { position: absolute; top: -14px; width: 1.2px; height: 12px; border-radius: 1px; background: linear-gradient(to bottom, rgb(255 255 255 / 0), rgb(235 242 250 / .8)); animation: tq-td-cae linear infinite; }
        @keyframes tq-td-cae { to { transform: translate(-10px, 200px); } }
        .tq-td-pastilla, .tq-td-resumen { position: absolute; top: 12px; z-index: 3; padding: 5px 12px; border-radius: 999px; background: var(--td-pastilla); color: var(--td-pastilla-texto); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); font-variant-numeric: tabular-nums; }
        .tq-td-pastilla { left: 14px; display: inline-flex; gap: 6px; align-items: center; font-size: 12.5px; font-weight: 500; }
        .tq-td-pastilla b { font-weight: 700; letter-spacing: .06em; text-transform: uppercase; font-size: 11px; }
        .tq-td-pastilla span + span::before { content: "·"; margin-right: 6px; opacity: .6; }
        .tq-td-resumen { right: 14px; font-size: 12px; }
        .tq-td-franja { position: absolute; left: 0; right: 0; bottom: 0; z-index: 4; padding: 18px 26px 8px; background: var(--td-franja); -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
        .tq-td-riel { position: relative; height: 6px; border-radius: 999px; background: var(--m-gris); }
        .tq-td-riel .hecho { position: absolute; inset: 0 auto 0 0; border-radius: 999px; background: var(--td-oro); transition: width 1.6s cubic-bezier(.3,.7,.3,1); }
        .tq-td-ahora { position: absolute; top: -12px; bottom: -6px; width: 2px; margin-left: -1px; background: var(--td-oro); border-radius: 2px; transition: left 1.6s cubic-bezier(.3,.7,.3,1); }
        .tq-td-ahora::before { content: "ahora"; position: absolute; top: -15px; left: 50%; transform: translateX(-50%); font-size: 10.5px; font-weight: 700; color: var(--td-oro); white-space: nowrap; }
        .tq-td-punto { position: absolute; top: 50%; width: 14px; height: 14px; margin: -7px 0 0 -7px; border-radius: 50%; border: 2.5px solid var(--td-oro); background: var(--m-sup); transition: background .45s ease; padding: 0; cursor: pointer; }
        .tq-td-punto[data-estado="hecha"] { background: var(--td-oro); }
        .tq-td-punto[data-estado="proxima"] { width: 18px; height: 18px; margin: -9px 0 0 -9px; animation: tq-td-pulso 2.2s ease-out infinite; }
        .tq-td-punto[data-llena] { animation: tq-td-llena .6s ease; }
        @keyframes tq-td-pulso { 0% { box-shadow: 0 0 0 0 color-mix(in oklab, var(--td-oro) 55%, transparent); } 100% { box-shadow: 0 0 0 10px color-mix(in oklab, var(--td-oro) 0%, transparent); } }
        @keyframes tq-td-llena { 0% { background: var(--m-sup); transform: scale(1); } 45% { transform: scale(1.35); } 100% { background: var(--td-oro); transform: scale(1); } }
        .tq-td-horas { display: flex; justify-content: space-between; margin-top: 7px; font-size: 11px; color: var(--m-suave); font-variant-numeric: tabular-nums; }
        .tq-td-citas { display: flex; flex-wrap: wrap; gap: 8px; padding: 12px 16px 14px; border-top: 1px solid var(--m-borde); }
        .tq-td-cita { display: inline-flex; align-items: center; gap: 8px; border: 1px solid var(--m-borde); background: var(--m-sup); color: inherit; border-radius: 10px; padding: 6px 12px 6px 9px; font-size: 13px; cursor: pointer; min-width: 0; }
        .tq-td-cita i { flex: none; width: 11px; height: 11px; border-radius: 50%; border: 2px solid var(--td-oro); transition: background .45s; }
        .tq-td-cita[data-estado="hecha"] i { background: var(--td-oro); }
        .tq-td-cita[data-estado="hecha"] { color: var(--m-suave); }
        .tq-td-cita b { font-variant-numeric: tabular-nums; font-weight: 700; }
        .tq-td-cita[data-estado="proxima"] { border-color: var(--td-oro); box-shadow: 0 0 0 3px color-mix(in oklab, var(--td-oro) 18%, transparent); }
        .tq-td-cita[data-estado="proxima"] i { width: 13px; height: 13px; }
        .tq-td-vacio { color: var(--m-suave); font-size: 13px; }
        .tq-td-detalle { margin: 0 16px 14px; padding: 12px 14px; border: 1px solid var(--m-borde); border-radius: 12px; display: flex; gap: 12px; align-items: center; justify-content: space-between; flex-wrap: wrap; font-size: 13px; }
        .tq-td-detalle p { margin: 0; min-width: 0; }
        .tq-td-detalle span { color: var(--m-suave); }
        .tq-td-detalle a { color: var(--m-azul); font-weight: 600; text-decoration: none; }
        .tq-td-detalle button { font-size: 13px; font-weight: 600; border-radius: 9px; padding: 6px 14px; cursor: pointer; border: 1px solid #F2C14E; background: #F2C14E; color: #3B2A00; }
        @media (max-width: 640px) { .tq-td-resumen { display: none; } .tq-td-franja { padding-inline: 16px; } }
        @media (prefers-reduced-motion: reduce) { .tq-td *, .tq-td *::before { animation: none !important; } .tq-td-nubes, .tq-td-lluvia { display: none; } }
        html.tq-sin-animaciones .tq-td *, html.tq-sin-animaciones .tq-td *::before { animation: none !important; }
        html.tq-sin-animaciones .tq-td-nubes, html.tq-sin-animaciones .tq-td-lluvia { display: none; }
    </style>

    <div class="tq-td-cielo" x-bind:data-momento="momento" data-clima="{{ $cielo['clima'] ?? 'sin' }}" wire:ignore.self>
        <div class="tq-td-estrellas" aria-hidden="true">
            @for ($s = 0; $s < 36; $s++)<i style="left: {{ ($s * 37) % 100 }}%; top: {{ ($s * 53) % 62 }}%; animation-delay: {{ ($s % 7) * 0.45 }}s; opacity: {{ 0.5 + ($s % 5) / 10 }}"></i>@endfor
        </div>
        <div class="tq-td-astro" x-bind:class="momento === 'noche' ? 'luna' : 'sol'" x-bind:style="`left: ${astro.left}%; top: ${astro.top}%`" aria-hidden="true"></div>
        @php($clima = $cielo['clima'] ?? null)
        <div class="tq-td-nubes" aria-hidden="true">
            @for ($n = 0, $cuantas = $clima === 'soleado' ? 2 : ($clima === null ? 0 : 7); $n < $cuantas; $n++)
                @php($dur = 70 + ($n * 23) % 60)
                <div class="tq-td-nube" style="width: {{ 60 + ($n * 41) % ($cuantas > 3 ? 120 : 50) }}px; top: {{ 6 + ($n * 17) % 48 }}%; animation-duration: {{ $dur }}s; animation-delay: -{{ ($n * 31) % $dur }}s"></div>
            @endfor
        </div>
        <div class="tq-td-lluvia" aria-hidden="true">
            @if ($clima === 'llovizna')
                @for ($g = 0; $g < 46; $g++)<span class="tq-td-gota" style="left: {{ ($g * 23) % 104 }}%; animation-duration: {{ 0.9 + ($g % 6) / 10 }}s; animation-delay: -{{ ($g % 15) / 10 }}s"></span>@endfor
            @endif
        </div>
        <div class="tq-td-pastilla"><b>Tu día</b><span>{{ $cielo['ciudad'] }}</span><span x-text="hora"></span>@if ($cielo['grados'] !== null)<span>{{ $cielo['grados'] }}°</span><span>{{ $cielo['clima'] }}</span>@endif</div>
        <div class="tq-td-resumen" x-text="citas.length === 0 ? 'Nada en tu agenda hoy' : `${citas.length} en tu agenda · ${citas.filter((c) => ! c.hecha && min(c.hora) >= ahora).length} por delante`"></div>
        <div class="tq-td-franja">
            <div class="tq-td-riel">
                <span class="hecho" x-bind:style="`width: ${pct(ahora)}%`"></span>
                <span class="tq-td-ahora" x-bind:style="`left: ${pct(ahora)}%`"></span>
                <template x-for="(c, n) in citas" x-bind:key="c.id">
                    <button type="button" class="tq-td-punto" x-bind:data-estado="estado(c)" x-bind:data-llena="llenando === c.id ? '' : null" x-bind:style="`left: ${pct(min(c.hora))}%`"
                        x-bind:title="`${c.hora} · ${c.nombre}`" x-bind:aria-label="`${c.hora} ${c.nombre}`" x-on:click.stop="abierta = abierta === n ? null : n"></button>
                </template>
            </div>
            <div class="tq-td-horas"><span>8:00</span><span>10:00</span><span>12:00</span><span>14:00</span><span>16:00</span><span>19:00</span></div>
        </div>
    </div>
    <div class="tq-td-citas">
        <template x-if="citas.length === 0"><span class="tq-td-vacio">Nada en tu agenda hoy.</span></template>
        <template x-for="(c, n) in citas" x-bind:key="c.id">
            <button type="button" class="tq-td-cita" x-bind:data-estado="estado(c)" x-on:click.stop="abierta = abierta === n ? null : n"
                x-bind:aria-label="`${c.hora} ${c.nombre}, ${c.hecha ? 'hecha' : (estado(c) === 'proxima' ? 'la próxima' : 'pendiente')}`">
                <i aria-hidden="true"></i><b x-text="c.hora"></b><span x-text="c.nombre"></span>
            </button>
        </template>
    </div>
    <template x-if="abierta !== null && citas[abierta]">
        <div class="tq-td-detalle" data-tq-capa x-on:tq-cerrar="abierta = null">
            <p><b x-text="`${citas[abierta].hora} · ${citas[abierta].nombre}`"></b><br><span x-text="`${citas[abierta].sub} · ${citas[abierta].detalle}`"></span></p>
            <span style="display: inline-flex; gap: 14px; align-items: center">
                <a target="_blank" x-bind:href="citas[abierta].url">Abrir la agenda →</a>
                <button type="button" x-show="! citas[abierta].hecha" x-on:click="marcar(citas[abierta])">Marcar como hecha</button>
            </span>
        </div>
    </template>
</section>
