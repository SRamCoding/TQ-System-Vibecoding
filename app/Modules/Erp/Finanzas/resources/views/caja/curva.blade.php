{{--
    Observación 17.2 (MV-154): la caja como una curva del saldo en el banco, mes a mes. Una sola pieza para la portada
    Techquk y Caja y bancos. Recibe `$curva` (ProyeccionCaja::curva()). La página que la usa tiene la nube «De dónde
    sale» (TieneDeDondeSale) y atiende las claves «mes-Y-m».
    - Tres líneas: Real (continua), Esperado (azul punteada) y Proyectado desde hoy (de puntos). El colchón, una franja
      ámbar suave abajo con su línea punteada; el punto de un mes bajo el colchón, en ámbar, y en coral solo si el saldo
      queda en negativo (observación 18.4); una marca dorada «hoy».
    - Línea de tiempo continua entre años (marca tenue con «2026 | 2027»); el mes actual al centro, cinco a cada lado; se
      navega con ‹ ›, arrastrando, deslizando o con la rueda en horizontal, de a un mes; «Hoy» vuelve a centrar.
    - Al pasar por un mes: guía vertical y, debajo, saldo, esperado, diferencia y entra · sale, con su frase. Clic: la nube.
--}}
@once
<script>
    window.tqCurvaCaja = (d) => ({
        d, VIS: 11, ini: 0, ancho: 700, alto: 250, sel: d.meses[d.iHoy] ?? d.meses[0], fijo: false, toque: null, acumulado: 0,
        inicioHoy() { return Math.max(0, Math.min(this.maxIni(), this.d.iHoy - Math.floor(this.VIS / 2))) },
        maxIni() { return Math.max(0, this.d.meses.length - this.VIS) },
        iniciar() {
            this.ini = this.inicioHoy()
            const medir = () => { if (! this.$refs.lienzo) return; this.ancho = Math.max(300, this.$refs.lienzo.clientWidth); const v = this.ancho < 520 ? 7 : 11; if (v !== this.VIS) { this.VIS = v; this.ini = this.inicioHoy() } this.ini = Math.min(this.ini, this.maxIni()); this.dibujar(true) }
            new ResizeObserver(medir).observe(this.$refs.lienzo)
            medir()
        },
        s(v) { if (v === null || v === undefined) return '—'; const a = Math.abs(v), t = a >= 1e6 ? (a / 1e6).toFixed(2) + ' M' : (a >= 1000 ? Math.round(a / 1000) + ' k' : Math.round(a)); return (v < 0 ? '− ' : '') + 'S/ ' + t },
        centrar() { this.ini = this.inicioHoy(); this.sel = this.d.meses[this.d.iHoy]; this.mover() },
        ir(p) { const n = Math.max(0, Math.min(this.maxIni(), this.ini + p)); if (n !== this.ini) { this.ini = n; this.mover() } },
        rueda(e) {
            const dx = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : (e.shiftKey ? e.deltaY : 0)
            if (dx === 0) return
            e.preventDefault()
            this.acumulado += dx
            if (Math.abs(this.acumulado) > 40) { this.ir(this.acumulado > 0 ? 1 : -1); this.acumulado = 0 }
        },
        tocar(e) { if (e.target.closest('button')) return; this.toque = { x: e.clientX, ini: this.ini, movido: false } },
        arrastrar(e) {
            if (! this.toque) return
            const paso = this.ancho / this.VIS, d = Math.round((this.toque.x - e.clientX) / paso)
            if (Math.abs(this.toque.x - e.clientX) > 6) this.toque.movido = true
            const n = Math.max(0, Math.min(this.maxIni(), this.toque.ini + d))
            if (n !== this.ini) { this.ini = n; this.mover() }
        },
        soltar() { if (this.toque?.movido) this.sinClic = Date.now() + 300; this.toque = null },
        mover() { const g = this.$refs.svg.querySelector('.tq-cc-mov'); if (g) g.style.transform = `translateX(${-this.ini * this.ancho / this.VIS}px)` },
        elegir(i) { this.sel = this.d.meses[i] },
        abrir(i) { if (Date.now() < (this.sinClic ?? 0)) return; this.$wire.mountAction('deDondeSale', { clave: 'mes-' + this.d.meses[i].mes }) },
        dibujar() {
            const M = this.d.meses, W = this.ancho, H = this.alto, top = 16, bot = 34, paso = W / this.VIS
            const vals = M.flatMap((m) => [m.saldo, m.esp, m.hoyN]).filter((v) => v !== null && v !== undefined)
            let lo = Math.min(0, ...vals, this.d.colchon), hi = Math.max(...vals, this.d.colchon * 3)
            const marg = (hi - lo) * 0.08; hi += marg; lo = lo < 0 ? lo - marg : 0
            const y = (v) => top + (hi - v) / (hi - lo) * (H - top - bot)
            const x = (i) => (i + 0.5) * paso
            const xHoy = x(this.d.iHoy - 1) + paso * this.d.diaFraccion
            const camino = (pts) => pts.map((p, k) => (k ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' ')
            const real = M.map((m, i) => [i, m]).filter(([, m]) => m.tipo === 'pasado').map(([i, m]) => [x(i), y(m.saldo)])
            const hoyP = [xHoy, y(this.d.banco)]
            real.push(hoyP)
            const proy = [hoyP, ...M.map((m, i) => [i, m]).filter(([, m]) => m.tipo !== 'pasado').map(([i, m]) => [x(i), y(m.saldo)])]
            const esp = M.map((m, i) => [i, m]).filter(([, m]) => m.esp !== null).map(([i, m]) => [x(i), y(m.esp)])
            const total = M.length * paso, yc = y(this.d.colchon), yBase = H - bot
            let s = `<svg viewBox="0 0 ${W} ${H}" height="${H}" role="img" aria-label="Saldo en el banco mes a mes"><defs><clipPath id="tqccClip"><rect x="0" y="0" width="${W}" height="${H}"/></clipPath></defs>`
            s += `<rect x="0" y="${yc}" width="${W}" height="${Math.max(0, yBase - yc)}" fill="var(--cc-ambar)" opacity=".08"/>`
            s += `<line x1="0" x2="${W}" y1="${yc}" y2="${yc}" stroke="var(--cc-ambar)" stroke-dasharray="5 4" opacity=".8"/>`
            s += `<text x="4" y="${yc + 13}" font-size="11" fill="var(--cc-ambar)">bajo el colchón · ${this.s(this.d.colchon)}</text>`
            if (lo < 0) s += `<line x1="0" x2="${W}" y1="${y(0)}" y2="${y(0)}" stroke="var(--cc-borde)"/>`
            s += `<g clip-path="url(#tqccClip)"><g class="tq-cc-mov" style="transform: translateX(${-this.ini * paso}px)">`
            M.forEach((m, i) => {
                if (i > 0 && M[i - 1].anio !== m.anio) s += `<line x1="${i * paso}" x2="${i * paso}" y1="${top - 6}" y2="${yBase + 6}" stroke="var(--cc-suave)" opacity=".35"/><text x="${i * paso}" y="${top - 4}" font-size="11" text-anchor="middle" fill="var(--cc-suave)">${M[i - 1].anio} | ${m.anio}</text>`
                s += `<text x="${x(i)}" y="${H - 12}" font-size="12" text-anchor="middle" fill="${i === this.d.iHoy ? 'var(--cc-texto)' : 'var(--cc-suave)'}" font-weight="${i === this.d.iHoy ? 700 : 500}">${m.corto}</text>`
            })
            s += `<line x1="${xHoy}" x2="${xHoy}" y1="${top}" y2="${yBase}" stroke="var(--cc-oro)" stroke-width="2"/><text x="${xHoy + 4}" y="${top + 10}" font-size="11" font-weight="700" fill="var(--cc-oro)">hoy</text>`
            s += `<path d="${camino(esp)}" fill="none" stroke="var(--cc-azul)" stroke-width="2" stroke-dasharray="6 4"/>`
            s += `<path d="${camino(real)}" fill="none" stroke="var(--cc-texto)" stroke-width="2.4" stroke-linejoin="round"/>`
            s += `<path d="${camino(proy)}" fill="none" stroke="var(--cc-texto)" stroke-width="2.4" stroke-dasharray="1.5 5" stroke-linecap="round"/>`
            M.forEach((m, i) => { s += `<circle cx="${x(i)}" cy="${y(m.saldo)}" r="${m.bajo ? 5 : 3.2}" fill="${m.saldo < 0 ? 'var(--cc-coral)' : (m.bajo ? 'var(--cc-ambar)' : 'var(--cc-texto)')}"/>` })
            s += `<circle cx="${hoyP[0]}" cy="${hoyP[1]}" r="4.5" fill="var(--cc-oro)"/>`
            s += `<line class="tq-cc-guia" x1="0" x2="0" y1="${top}" y2="${yBase}" stroke="var(--cc-suave)" stroke-dasharray="2 3" opacity="0"/>`
            M.forEach((m, i) => { s += `<rect data-i="${i}" x="${i * paso}" y="0" width="${paso}" height="${H}" fill="transparent" style="cursor: pointer"><title>${m.frase.replace(/"/g, '&quot;')}</title></rect>` })
            s += `</g></g></svg>`
            this.$refs.svg.innerHTML = s
            const guia = this.$refs.svg.querySelector('.tq-cc-guia')
            this.$refs.svg.querySelectorAll('rect[data-i]').forEach((r) => {
                const i = +r.dataset.i
                r.addEventListener('pointerenter', () => { this.elegir(i); guia.setAttribute('x1', x(i)); guia.setAttribute('x2', x(i)); guia.setAttribute('opacity', '1') })
                r.addEventListener('click', () => this.abrir(i))
            })
            this.$refs.svg.querySelector('svg').addEventListener('pointerleave', () => { guia.setAttribute('opacity', '0'); this.sel = this.d.meses[this.d.iHoy] })
        },
    })
</script>
@endonce
<div class="tq-cc" x-data="tqCurvaCaja(@js($curva))" x-init="iniciar()" wire:ignore>
    <style>
        .tq-cc { --cc-texto: var(--g-texto, #1F1B16); --cc-suave: var(--g-suave, #716B62); --cc-borde: var(--g-borde, #E8E3D9); --cc-azul: var(--primary-600, #2F4FC9); --cc-coral: #C2532F; --cc-ambar: var(--tq-ambar); --cc-verde: #2F7D4F; --cc-oro: #B8892B;
            display: flex; flex-direction: column; gap: 10px; color: var(--cc-texto); }
        .dark .tq-cc { --cc-texto: var(--g-texto, #F3EFE8); --cc-suave: var(--g-suave, #ABA59B); --cc-borde: var(--g-borde, #46413A); --cc-azul: var(--primary-400, #9DB5FF); --cc-coral: #F87171; --cc-ambar: var(--tq-ambar); --cc-verde: #8FD3A5; --cc-oro: #E3B95C; }
        .tq-cc-cab { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .tq-cc-ley { display: flex; gap: 14px; flex-wrap: wrap; font-size: 12.5px; color: var(--cc-suave); }
        .tq-cc-ley span { display: inline-flex; align-items: center; gap: 6px; }
        .tq-cc-ley svg { width: 26px; height: 8px; }
        .tq-cc-nav { display: inline-flex; gap: 6px; }
        .tq-cc-nav button { border: 1px solid var(--cc-borde); background: transparent; color: inherit; border-radius: 8px; padding: 3px 10px; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
        .tq-cc-nav button:disabled { opacity: .35; cursor: default; }
        .tq-cc-alerta { color: var(--cc-ambar); font-weight: 600; font-size: 14px; display: flex; gap: 8px; align-items: baseline; }
        .tq-cc-alerta::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: currentColor; flex: none; transform: translateY(-1px); }
        .tq-cc-alerta[data-tono="coral"] { color: var(--cc-coral); }
        .tq-cc-lienzo { position: relative; touch-action: pan-y; user-select: none; -webkit-user-select: none; }
        .tq-cc-lienzo svg { display: block; width: 100%; overflow: visible; }
        .tq-cc-flecha { position: absolute; top: 40%; transform: translateY(-50%); z-index: 2; width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--cc-borde); background: var(--g-sup, white); color: inherit; font-size: 17px; line-height: 1; cursor: pointer; display: grid; place-items: center; }
        .dark .tq-cc-flecha { background: var(--gray-900); }
        .tq-cc-flecha:disabled { opacity: .3; cursor: default; }
        .tq-cc-mov { transition: transform 320ms cubic-bezier(.2, .7, .2, 1); }
        .tq-cc-sin-anim .tq-cc-mov { transition: none; }
        @media (prefers-reduced-motion: reduce) { .tq-cc-mov { transition: none; } }
        .tq-cc-datos { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        @media (max-width: 640px) { .tq-cc-datos { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .tq-cc-dato { border: 1px solid var(--cc-borde); border-radius: 10px; padding: 8px 10px; display: flex; flex-direction: column; gap: 2px; }
        /* Observación 19.3: cada dato abre el «De dónde sale» del mes elegido (el mismo que tocar el mes). */
        button.tq-cc-dato { background: none; font: inherit; color: inherit; text-align: left; cursor: pointer; transition: box-shadow .15s ease; }
        button.tq-cc-dato:hover { box-shadow: 0 0 0 1.5px color-mix(in oklab, var(--primary-600) 45%, transparent); }
        button.tq-cc-dato:focus-visible { outline: 2px solid var(--primary-600); outline-offset: 2px; }
        .tq-cc-dato span { font-size: 11.5px; color: var(--cc-suave); text-transform: uppercase; letter-spacing: .05em; font-weight: 700; }
        .tq-cc-dato b { font-size: 17px; font-variant-numeric: tabular-nums; }
        .tq-cc-dato b[data-tono="verde"] { color: var(--cc-verde); } .tq-cc-dato b[data-tono="coral"] { color: var(--cc-coral); } .tq-cc-dato b[data-tono="ambar"] { color: var(--cc-ambar); }
        .tq-cc-frase { font-size: 14px; margin: 0; }
        .tq-cc-pie { font-size: 12px; color: var(--cc-suave); margin: 0; }
    </style>
    <div class="tq-cc-cab">
        <div class="tq-cc-ley" aria-label="Leyenda">
            <span><svg viewBox="0 0 26 8"><line x1="0" y1="4" x2="26" y2="4" stroke="currentColor" style="color: var(--cc-texto)" stroke-width="2.2" /></svg>Real</span>
            <span><svg viewBox="0 0 26 8"><line x1="0" y1="4" x2="26" y2="4" stroke="var(--cc-azul)" stroke-width="2" stroke-dasharray="6 4" /></svg>Esperado</span>
            <span><svg viewBox="0 0 26 8"><line x1="0" y1="4" x2="26" y2="4" stroke="currentColor" style="color: var(--cc-texto)" stroke-width="2.2" stroke-dasharray="1.5 4" stroke-linecap="round" /></svg>Proyectado desde hoy</span>
        </div>
        <span class="tq-cc-nav"><button type="button" x-on:click="centrar()" :disabled="ini === inicioHoy()">Hoy</button></span>
    </div>
    <template x-if="d.alerta"><div class="tq-cc-alerta" :data-tono="d.alertaNegativa ? 'coral' : 'ambar'" x-text="d.alerta"></div></template>
    <div class="tq-cc-lienzo" x-ref="lienzo"
        x-on:wheel="rueda($event)" x-on:pointerdown="tocar($event)" x-on:pointermove="arrastrar($event)" x-on:pointerup="soltar($event)" x-on:pointercancel="soltar($event)"
        x-on:keydown.arrow-left.prevent="ir(-1)" x-on:keydown.arrow-right.prevent="ir(1)" tabindex="0" aria-label="La caja mes a mes; flechas para moverte">
        <button type="button" class="tq-cc-flecha" style="left: -6px" x-on:click.stop="ir(-1)" :disabled="ini <= 0" aria-label="Mes anterior">‹</button>
        <button type="button" class="tq-cc-flecha" style="right: -6px" x-on:click.stop="ir(1)" :disabled="ini >= maxIni()" aria-label="Mes siguiente">›</button>
        <div x-ref="svg"></div>
    </div>
    <div class="tq-cc-datos" aria-live="polite">
        <button type="button" class="tq-cc-dato" x-on:click="$wire.mountAction('deDondeSale', { clave: 'mes-' + sel.mes })"><span x-text="sel.tipo === 'pasado' ? 'Real al cierre' : (sel.tipo === 'actual' ? 'Hoy' : 'Proyectado')"></span><b x-text="sel.tipo === 'actual' ? s(sel.hoyN) : s(sel.saldo)" :data-tono="(sel.tipo === 'actual' ? sel.hoyN : sel.saldo) < 0 ? 'coral' : (sel.bajo ? 'ambar' : '')"></b></button>
        <button type="button" class="tq-cc-dato" x-on:click="$wire.mountAction('deDondeSale', { clave: 'mes-' + sel.mes })"><span>Esperado</span><b x-text="sel.esp === null ? '—' : s(sel.esp)"></b></button>
        <button type="button" class="tq-cc-dato" x-on:click="$wire.mountAction('deDondeSale', { clave: 'mes-' + sel.mes })"><span x-text="sel.tipo === 'actual' ? 'Diferencia al cierre' : 'Diferencia'"></span><b x-text="sel.dif === null ? '—' : (Math.abs(sel.dif) < 500 ? 'igual' : (sel.dif > 0 ? '+ ' : '− ') + s(Math.abs(sel.dif)))" :data-tono="sel.dif === null || Math.abs(sel.dif) < 500 ? '' : (sel.dif > 0 ? 'verde' : 'ambar')"></b></button>
        <button type="button" class="tq-cc-dato" x-on:click="$wire.mountAction('deDondeSale', { clave: 'mes-' + sel.mes })"><span>Entra · sale</span><b x-text="s(sel.entraN) + ' · ' + s(sel.saleN)" :data-tono="sel.entraN >= sel.saleN ? 'verde' : 'ambar'"></b></button>
    </div>
    <p class="tq-cc-frase" x-text="sel.frase"></p>
    <p class="tq-cc-pie">Toca un mes para ver qué entra y qué sale. Lo esperado es la foto de la proyección que el sistema guarda el 1 de cada mes.</p>
</div>

