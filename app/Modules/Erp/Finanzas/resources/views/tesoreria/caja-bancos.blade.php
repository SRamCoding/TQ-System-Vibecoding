{{--
    Observación 13.7 (MV-125): Caja y bancos. Arriba una tarjeta por cuenta (saldo de hoy y lo que falta conciliar);
    el gráfico del flujo por mes con zoom (botones, rueda, pellizco; arrastrar para moverse); los movimientos de la
    cuenta elegida con chips «Por conciliar» y «Conciliados»: un clic en la fila concilia.
--}}
@php($s = fn ($m) => ((float) $m < 0 ? '− ' : '').'S/ '.number_format(abs((float) $m), 2))
<x-filament-panels::page>
    @include('finanzas::tesoreria.estilos')
    <div class="tq-fz">
        <style>
            .tq-fz-cuenta { display: flex; flex-direction: column; gap: 0.25rem; padding: 0.85rem 1rem; border-radius: 0.6rem; border: 1px solid var(--fz-borde); background: var(--fz-elev); text-align: left; cursor: pointer; min-width: 0; }
            .tq-fz-cuenta[aria-pressed="true"] { border-color: var(--tq-franja-apoyo, #8A3FA8); box-shadow: 0 0 0 1px var(--tq-franja-apoyo, #8A3FA8); }
            .tq-fz-cuenta b { font-size: 1.3rem; font-variant-numeric: tabular-nums; }
            .tq-fz-grafico { background: var(--fz-elev); border: 1px solid var(--fz-borde); border-radius: 0.6rem; padding: 0.9rem 1rem; display: flex; flex-direction: column; gap: 0.6rem; }
            .tq-fz-lienzo { touch-action: none; cursor: grab; user-select: none; }
            .tq-fz-lienzo:active { cursor: grabbing; }
            .tq-fz-lienzo svg { display: block; width: 100%; height: auto; }
            .tq-fz-zoom { display: inline-flex; border: 1px solid var(--fz-borde); border-radius: 0.45rem; overflow: hidden; }
            .tq-fz-zoom button { padding: 0.15rem 0.6rem; font-size: 0.85rem; background: var(--fz-elev); color: inherit; border: 0; border-right: 1px solid var(--fz-borde); cursor: pointer; }
            .tq-fz-zoom button:last-child { border-right: 0; }
            .tq-fz-zoom button:disabled { color: var(--fz-suave); cursor: default; }
            .tq-fz-leyenda { display: flex; flex-wrap: wrap; gap: 0.9rem; font-size: 0.75rem; color: var(--fz-suave); }
            .tq-fz-leyenda i { display: inline-block; width: 0.65rem; height: 0.65rem; border-radius: 2px; margin-right: 0.3rem; vertical-align: -1px; }
            .tq-fz-tabla tr[data-clic] { cursor: pointer; }
            .tq-fz-tabla tr[data-clic]:hover td { background: color-mix(in oklab, var(--fz-verde) 7%, transparent); }
        </style>

        <div class="tq-fz-rejilla" data-col="3" style="grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr))">
            @foreach ($cuentas as $c)
                <button type="button" class="tq-fz-cuenta" aria-pressed="{{ $c['cuenta'] === $this->cuenta ? 'true' : 'false' }}" wire:click="elegirCuenta(@js($c['cuenta']))">
                    <span class="tq-fz-sub">{{ $c['nombre'] }}{{ $c['detalle'] ? ' · '.$c['detalle'] : '' }}</span>
                    <b class="{{ (float) $c['saldo'] < 0 ? 'tq-fz-coral' : '' }}">{{ $s($c['saldo']) }}</b>
                    <span class="tq-fz-sub {{ $c['por_conciliar'] > 0 ? 'tq-fz-ambar' : 'tq-fz-verde' }}">{{ $c['por_conciliar'] > 0 ? $c['por_conciliar'].($c['por_conciliar'] === 1 ? ' movimiento por conciliar' : ' movimientos por conciliar') : 'Todo conciliado' }}</span>
                </button>
            @endforeach
        </div>

        {{-- El gráfico: ingresos y egresos por mes (proyectado en tono suave) y el saldo acumulado; zoom para acercar y alejar. --}}
        <div class="tq-fz-grafico" wire:ignore x-data="tqFlujo(@js($grafico))" x-init="dibujar()">
            <div class="tq-fz-fila" style="flex-wrap: wrap">
                <span class="tq-fz-titulo">Flujo de caja por mes</span>
                <span style="display: inline-flex; align-items: center; gap: 0.6rem; flex-wrap: wrap">
                    <span class="tq-fz-sub" x-text="rango()"></span>
                    <span class="tq-fz-zoom" role="group" aria-label="Zoom del gráfico">
                        <button type="button" x-on:click="zoom(-2)" :disabled="fin - ini + 1 <= MIN" title="Acercar" aria-label="Acercar">+</button>
                        <button type="button" x-on:click="zoom(2)" :disabled="ini === 0 && fin === meses.length - 1" title="Alejar" aria-label="Alejar">−</button>
                        <button type="button" x-on:click="ini = 0; fin = meses.length - 1; dibujar()" title="Ver todo">Todo</button>
                    </span>
                </span>
            </div>
            <div class="tq-fz-lienzo" x-ref="lienzo" x-on:wheel.prevent="rueda($event)" x-on:pointerdown="tocar($event)" x-on:pointermove="mover($event)" x-on:pointerup="soltar($event)" x-on:pointercancel="soltar($event)" x-on:pointerleave="soltar($event)"></div>
            <div class="tq-fz-leyenda">
                <span><i style="background: var(--fz-verde)"></i>Ingresos</span><span><i style="background: var(--fz-coral)"></i>Egresos</span>
                <span><i style="background: color-mix(in oklab, var(--fz-verde) 35%, transparent)"></i>Proyectado</span><span><i style="background: var(--fz-azul); height: 3px"></i>Saldo acumulado</span>
                <span>Rueda del ratón, pellizco o + y − para acercar y alejar; arrastra para moverte.</span>
            </div>
            <div class="tq-fz-sub">* proyectado: cobros y pagos pendientes según su vencimiento o fecha programada (lo vencido cae en el mes actual), y en los meses siguientes los servicios recurrentes y la planilla.</div>
        </div>

        <div class="tq-fz-filtros">
            <span class="tq-fz-titulo" style="margin-right: 0.25rem">{{ $this->cuenta }}</span>
            <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->conciliados ? 'false' : 'true' }}" wire:click="$set('conciliados', false)">Por conciliar {{ $porConciliar }}</button>
            <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->conciliados ? 'true' : 'false' }}" wire:click="$set('conciliados', true)">Conciliados {{ $conciliadosN }}</button>
        </div>
        <div class="tq-fz-tabla-caja">
            <table class="tq-fz-tabla">
                <thead><tr><th>Fecha</th><th>Movimiento</th><th>Con qué cuadra</th><th class="d">Monto</th><th></th></tr></thead>
                <tbody>
                    @forelse ($movimientos as $m)
                        <tr wire:key="m-{{ $m['id'] }}" @if ($puede) data-clic wire:click="alternar({{ $m['id'] }})" title="{{ $m['conciliado'] ? 'Clic: devolver a por conciliar' : 'Clic: conciliar' }}" @endif>
                            <td class="n">{{ $m['fecha'] }}</td>
                            <td>{{ $m['concepto'] }}</td>
                            <td><span class="tq-fz-sub {{ $m['conciliado'] ? '' : 'tq-fz-verde' }}">{{ $m['con'] }}</span></td>
                            <td class="d n tq-fz-monto {{ $m['egreso'] ? '' : 'tq-fz-verde' }}">{{ $m['egreso'] ? '− ' : '+ ' }}{{ $s($m['monto']) }}</td>
                            <td class="d">@if ($m['conciliado'])<span class="tq-fz-sub tq-fz-verde">Conciliado</span>@elseif ($puede)<span class="tq-fz-boton">Conciliar</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tq-fz-vacio">{{ $this->conciliados ? 'Nada conciliado en esta cuenta.' : 'Todo conciliado en esta cuenta.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @assets
    <script>
        window.tqFlujo = (meses) => ({
            meses, MIN: 3, ini: 0, fin: 0, toques: new Map(), arrastre: null, pellizco: null,
            init() {
                const hoy = this.meses.findIndex((m) => m.proyectado)
                const centro = hoy < 0 ? this.meses.length - 1 : hoy
                this.ini = Math.max(0, centro - 5); this.fin = Math.min(this.meses.length - 1, this.ini + 11)
            },
            rango() { const a = this.meses[this.ini], b = this.meses[this.fin]; return a && b ? `${a.etiqueta} – ${b.etiqueta} · todas las cuentas` : '' },
            // Acerca (n < 0) o aleja (n > 0) alrededor de una posición del gráfico (0 a 1).
            zoom(n, donde = 0.5) {
                const total = this.meses.length, ancho = Math.max(this.MIN, Math.min(total, this.fin - this.ini + 1 + n))
                const ancla = this.ini + donde * (this.fin - this.ini)
                let ini = Math.round(ancla - donde * (ancho - 1)); ini = Math.max(0, Math.min(total - ancho, ini))
                this.ini = ini; this.fin = ini + ancho - 1; this.dibujar()
            },
            desplazar(n) {
                const ancho = this.fin - this.ini, ini = Math.max(0, Math.min(this.meses.length - 1 - ancho, this.ini + n))
                if (ini !== this.ini) { this.ini = ini; this.fin = ini + ancho; this.dibujar() }
            },
            posicion(ev) { const r = this.$refs.lienzo.getBoundingClientRect(); return Math.max(0, Math.min(1, (ev.clientX - r.left) / r.width)) },
            rueda(ev) { if (Math.abs(ev.deltaX) > Math.abs(ev.deltaY)) return this.desplazar(ev.deltaX > 0 ? 1 : -1); this.zoom(ev.deltaY > 0 ? 1 : -1, this.posicion(ev)) },
            tocar(ev) {
                this.toques.set(ev.pointerId, ev.clientX)
                if (this.toques.size === 1) this.arrastre = { x: ev.clientX, ini: this.ini }
                if (this.toques.size === 2) { const [a, b] = [...this.toques.values()]; this.pellizco = { d: Math.abs(a - b), ancho: this.fin - this.ini + 1 }; this.arrastre = null }
            },
            mover(ev) {
                if (! this.toques.has(ev.pointerId)) return
                this.toques.set(ev.pointerId, ev.clientX)
                if (this.pellizco && this.toques.size === 2) {
                    const [a, b] = [...this.toques.values()], d = Math.max(10, Math.abs(a - b))
                    const deseado = Math.round(this.pellizco.ancho * this.pellizco.d / d), actual = this.fin - this.ini + 1
                    if (deseado !== actual) this.zoom(deseado - actual, this.posicion({ clientX: (a + b) / 2 }))
                } else if (this.arrastre) {
                    const ancho = this.$refs.lienzo.getBoundingClientRect().width / (this.fin - this.ini + 1)
                    const pasos = Math.round((this.arrastre.x - ev.clientX) / ancho), objetivo = this.arrastre.ini + pasos
                    if (objetivo !== this.ini) this.desplazar(objetivo - this.ini)
                }
            },
            soltar(ev) { this.toques.delete(ev.pointerId); if (this.toques.size < 2) this.pellizco = null; if (this.toques.size === 0) this.arrastre = null },
            dinero(v) { const a = Math.abs(v), t = a >= 1e6 ? (a / 1e6).toLocaleString('es-PE', { maximumFractionDigits: 1 }) + ' M' : Math.round(a / 1000).toLocaleString('es-PE') + ' mil'; return (v < 0 ? '−' : '') + t },
            soles(v) { return (v < 0 ? '− ' : '') + 'S/ ' + Math.abs(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) },
            dibujar() {
                const vis = this.meses.slice(this.ini, this.fin + 1), W = 900, H = 300, iz = 64, de = 12, ar = 26, ab = 30
                const alto = H - ar - ab, valores = vis.flatMap((m) => [m.ingresos, m.egresos, m.saldo])
                let max = Math.max(1, ...valores), min = Math.min(0, ...valores)
                const paso = 10 ** Math.floor(Math.log10((max - min) / 4 || 1)), tic = Math.ceil((max - min) / 4 / paso) * paso
                max = Math.ceil(max / tic) * tic; min = Math.floor(min / tic) * tic
                const y = (v) => ar + alto - ((v - min) / (max - min)) * alto, col = (W - iz - de) / vis.length
                let h = ''
                for (let v = min; v <= max + 1e-6; v += tic) h += `<line x1="${iz}" x2="${W - de}" y1="${y(v)}" y2="${y(v)}" stroke="var(--fz-borde)" ${v === 0 ? 'stroke-width="1.5"' : ''}/><text x="${iz - 8}" y="${y(v) + 4}" text-anchor="end" font-size="11" fill="var(--fz-suave)">${this.dinero(v)}</text>`
                const puntos = [], cada = Math.ceil(vis.length / 12)
                vis.forEach((m, i) => {
                    const x = iz + i * col, w = Math.max(2, col * 0.32), gap = Math.min(4, col * 0.05), x1 = x + col / 2 - w - gap / 2, x2 = x + col / 2 + gap / 2, op = m.proyectado ? 0.35 : 1
                    h += `<rect x="${x1}" y="${y(m.ingresos)}" width="${w}" height="${Math.max(0, y(0) - y(m.ingresos))}" rx="2" fill="var(--fz-verde)" opacity="${op}"><title>${m.etiqueta}${m.proyectado ? ' (proyectado)' : ''} · ingresos ${this.soles(m.ingresos)}</title></rect>`
                    h += `<rect x="${x2}" y="${y(m.egresos)}" width="${w}" height="${Math.max(0, y(0) - y(m.egresos))}" rx="2" fill="var(--fz-coral)" opacity="${op}"><title>${m.etiqueta}${m.proyectado ? ' (proyectado)' : ''} · egresos ${this.soles(m.egresos)}</title></rect>`
                    if (i % cada === 0 || m.negativo) h += `<text x="${x + col / 2}" y="${H - 10}" text-anchor="middle" font-size="11.5" fill="${m.negativo ? 'var(--fz-coral)' : 'var(--fz-suave)'}" font-weight="${m.negativo ? 700 : 400}">${m.etiqueta}${m.proyectado ? '*' : ''}</text>`
                    if (m.negativo) h += `<rect x="${x + 1}" y="${ar}" width="${col - 2}" height="${alto}" fill="var(--fz-coral)" opacity=".07"/>`
                    puntos.push([x + col / 2, m.saldo, m])
                })
                h += `<polyline points="${puntos.map(([x, v]) => x + ',' + y(v)).join(' ')}" fill="none" stroke="var(--fz-azul)" stroke-width="2.5" stroke-linejoin="round"/>`
                puntos.forEach(([x, v, m]) => { h += `<circle cx="${x}" cy="${y(v)}" r="${m.negativo ? 5 : 3.2}" fill="${v < 0 ? 'var(--fz-coral)' : 'var(--fz-azul)'}" stroke="var(--fz-elev)" stroke-width="1.5"><title>${m.etiqueta} · saldo ${this.soles(v)}</title></circle>` })
                const neg = vis.find((m) => m.negativo)
                if (neg) h += `<text x="${W - de}" y="${ar - 9}" text-anchor="end" font-size="12" font-weight="700" fill="var(--fz-coral)">El saldo se vuelve negativo en ${neg.etiqueta}: ${this.soles(neg.saldo)}</text>`
                this.$refs.lienzo.innerHTML = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Ingresos, egresos y saldo acumulado por mes">${h}</svg>`
            },
        })
    </script>
    @endassets
</x-filament-panels::page>
