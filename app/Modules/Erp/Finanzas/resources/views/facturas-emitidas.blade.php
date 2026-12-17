{{--
    Observación 26.3 (MV-242, lienzos `cobranzas/FacturasEmitidas.dc.html` y `cobranzas/SubirXml.dc.html`): filtros a la
    izquierda; fila de arranque (buscador, «Subir XML», «Nota de crédito»); el aviso en coral de cada rechazada; «Listo
    para facturar»; cuatro cifras; la lista en filas (cada fila abre la ficha de la factura); y la ventana «Subir XML».
--}}
@php
    $S = \App\Modules\Erp\Finanzas\Services\FacturasEmitidasService::class;
    $svc = app($S);
    $Ficha = \App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura::class;
    $d = $this->datos();
    $c = $d['cifras'];
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $puede = \App\Modules\Erp\Finanzas\Filament\Pages\Base::puede(\App\Modules\Erp\Finanzas\Services\FinanzasService::PERMISO_FACTURAR);
    $tonoCobro = ['cobrada' => 'var(--pf-verde)', 'no_se_cobra' => 'var(--pf-coral)'];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-fe-aviso { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; padding: 12px 14px; border-radius: 12px; background: #FEF5F4; border: 1px solid rgb(194 54 43 / .3); font-size: 13px; }
        .dark .tq-fe-aviso { background: rgb(180 53 43 / .18); }
        .tq-fe-aviso a { font-weight: 600; color: var(--pf-coral); background: var(--pf-sup); border: 1px solid rgb(194 54 43 / .45); border-radius: 9px; padding: 0 12px; min-height: 36px; display: inline-flex; align-items: center; }
        .tq-fe-listo { padding: 16px 18px; border-radius: 14px; }
        .tq-fe-listos { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 12px; }
        @media (min-width: 1280px) { .tq-fe-listos { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .tq-fe-l { border: 1px solid var(--pf-borde); border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 6px; }
        .tq-fe-l[data-prog] { background: var(--pf-fondo); }
        .tq-fe-l .monto { font-size: 17px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-fe-l button.uno { all: unset; box-sizing: border-box; cursor: pointer; text-align: center; font-size: 13px; font-weight: 600; color: #0E7490; border: 1px solid rgb(8 145 178 / .45); border-radius: 9px; padding: 8px 0; background: var(--pf-sup); }
        .dark .tq-fe-l button.uno { color: #67E8F9; }
        .tq-fe-l button.uno:hover { background: color-mix(in oklab, #0891B2 9%, var(--pf-sup)); }
        .tq-fe-l .prog { text-align: center; font-size: 12px; color: var(--pf-suave); border: 1px dashed var(--pf-borde); border-radius: 9px; padding: 8px 0; }
        .tq-fe-cifras { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; }
        @media (min-width: 1100px) { .tq-fe-cifras { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .tq-fe-cifras button { all: unset; box-sizing: border-box; cursor: pointer; padding: 12px 14px; }
        .tq-fe-cifras button:hover { border-color: color-mix(in oklab, var(--pf-acento) 45%, transparent); }
        .tq-fe-cifras small, .tq-fe-cifras em { display: block; font-size: 12px; font-style: normal; color: var(--pf-suave); }
        .tq-fe-cifras b { display: block; font-size: 18px; font-weight: 700; font-variant-numeric: tabular-nums; }
        .tq-fe-tabla { overflow-x: auto; border-radius: 14px; }
        .tq-fe-tabla > div { min-width: 840px; }
        .tq-fe-f { display: grid; grid-template-columns: 130px minmax(0, 1.6fr) minmax(0, 1.3fr) 80px 120px 150px 100px; gap: 12px; padding: 11px 16px; align-items: center; font-size: 13px; border-bottom: 1px solid var(--pf-borde); }
        .tq-fe-f.cab { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pf-suave); padding-block: 10px; }
        .tq-fe-f .corta { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .tq-fe-f .num { font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-fe-f .tot { text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
        .tq-pf-pastilla[data-tono="gris"] { background: var(--pf-fondo); color: var(--pf-suave); }
        /* Subir XML */
        .tq-sx-zona { border: 2px dashed rgb(8 145 178 / .45); border-radius: 12px; padding: 14px; display: flex; align-items: center; gap: 12px; background: color-mix(in oklab, #0891B2 6%, transparent); cursor: pointer; position: relative; }
        .tq-sx-zona.encima { background: color-mix(in oklab, #0891B2 14%, transparent); }
        .tq-sx-b { border: 1px solid var(--pf-borde); border-radius: 14px; overflow: hidden; }
        .tq-sx-b[data-tono="ambar"] { border-color: rgb(217 119 6 / .45); }
        .tq-sx-b .cab { display: flex; align-items: center; gap: 10px; padding: 10px 14px; background: var(--pf-fondo); flex-wrap: wrap; }
        .tq-sx-b .cuerpo { display: flex; flex-wrap: wrap; gap: 20px; padding: 14px; }
        .tq-sx-t { font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--pf-suave); margin-bottom: 6px; }
        .tq-sx-m { display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0; font-variant-numeric: tabular-nums; }
        .tq-sx-m.total { font-weight: 700; border-top: 1px solid var(--pf-borde); }
        .tq-sx-sug { border-radius: 10px; padding: 10px 12px; display: flex; gap: 10px; align-items: flex-start; font-size: 13px; }
        .tq-sx-sug[data-tono="verde"] { background: #F2FAF5; --p: #16A34A; }
        .tq-sx-sug[data-tono="ambar"] { background: var(--tq-ambar-fondo, #FFF8EB); --p: #D97706; }
        .tq-sx-sug[data-tono="gris"] { background: var(--pf-fondo); --p: #9CA3AF; }
        .dark .tq-sx-sug:not([data-tono="ambar"]) { background: color-mix(in oklab, var(--p) 16%, transparent); }
        .tq-sx-sug::before { content: ""; width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex: none; background: var(--p); }
        .tq-sx-op { display: flex; gap: 8px; align-items: center; font-size: 13px; }
    </style>

    <div class="tq-pf">
        <aside class="tq-pf-lado" aria-label="Filtros">
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Estado en SUNAT</h3>
                    <button type="button" class="tq-pf-op" aria-pressed="{{ $this->sunat === null ? 'true' : 'false' }}" wire:click="elegir('sunat', null)"><span class="p" style="background: #0E7490"></span><span class="t">Todas</span><span class="n">{{ $d['cuentas']['sunat'][''] }}</span></button>
                    @foreach ($S::SUNAT as $clave => [$nombre, $tono, $punto])
                        <button type="button" @class(['tq-pf-op', 'tq-cero' => $d['cuentas']['sunat'][$clave] === 0]) aria-pressed="{{ $this->sunat === $clave ? 'true' : 'false' }}" wire:click="elegir('sunat', '{{ $clave }}')"><span class="p" style="background: {{ $punto }}"></span><span class="t">{{ $nombre }}</span><span class="n">{{ $d['cuentas']['sunat'][$clave] }}</span></button>
                    @endforeach
                </div>
                <div>
                    <h3>De dónde sale</h3>
                    @foreach ($S::ORIGENES as $clave => $nombre)
                        <label @class(['tq-pf-op', 'tq-cero' => $d['cuentas']['origenes'][$clave] === 0])><x-filament::input.checkbox wire:model.live="origenes" value="{{ $clave }}" /><span class="t">{{ $nombre }}</span><span class="n">{{ $d['cuentas']['origenes'][$clave] }}</span></label>
                    @endforeach
                </div>
                <div>
                    <h3>Cobranza</h3>
                    @foreach ($S::COBRANZA as $clave => $nombre)
                        <label @class(['tq-pf-op', 'tq-cero' => $d['cuentas']['cobranza'][$clave] === 0])><x-filament::input.checkbox wire:model.live="cobranza" value="{{ $clave }}" /><span class="t">{{ $nombre }}</span><span class="n">{{ $d['cuentas']['cobranza'][$clave] }}</span></label>
                    @endforeach
                </div>
                <div>
                    <h3>Emitida en</h3>
                    @foreach ($S::EMITIDA as $clave => $nombre)
                        <label class="tq-pf-op"><input type="radio" name="emitida" style="accent-color: #0891B2; margin: 0" @checked($this->emitida === $clave) wire:click="elegir('emitida', '{{ $clave }}')"><span class="t">{{ $clave === 'mes' ? ucfirst($c['mes']).' '.$svc->hoy()->year : $nombre }}</span></label>
                    @endforeach
                </div>
                @if ($d['conFiltros'])<x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>@endif
            </div>
        </aside>

        <div class="tq-pf-centro">
            <div class="tq-pf-barra tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar factura, cliente, proyecto o valorización" aria-label="Buscar factura, cliente, proyecto o valorización" /></x-filament::input.wrapper>
                @include('nucleo::filament.arranque.botones')
            </div>

            @foreach ($d['rechazadas'] as $r)
                <div class="tq-fe-aviso" role="alert" wire:key="rech-{{ $r['id'] }}">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" style="color: #C2362B" />
                    <div style="flex: 1 1 300px"><b style="font-weight: 600">SUNAT rechazó la {{ $r['num'] }}</b> de {{ $r['cliente'] }}: {{ $r['motivo'] }}. Hasta corregirla, esa venta no existe y no se cobra.</div>
                    <a href="{{ $Ficha::getUrl(['comprobante' => $r['id']]) }}" wire:navigate>Corregir</a>
                </div>
            @endforeach

            <section class="tq-pf-caja tq-fe-listo" aria-label="Listo para facturar">
                <div style="display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; margin-bottom: 12px">
                    <h2 style="margin: 0; font-size: 16px; font-weight: 650">Listo para facturar</h2>
                    @if ($d['resumen']['n'] > 0)
                        <span>{{ $d['resumen']['n'] }} por facturar · <b style="font-weight: 650; color: var(--pf-turquesa)">{{ $soles($d['resumen']['total']) }}</b> ya ganados que todavía no se piden</span>
                    @else
                        <span class="tq-pf-suave">Todo lo ganado ya tiene su factura.</span>
                    @endif
                </div>
                @if ($d['listos'] !== [])
                    <div class="tq-fe-listos">
                        @foreach ($d['listos'] as $l)
                            <div class="tq-fe-l" wire:key="l-{{ $l['clave'] }}" @if ($l['programada']) data-prog @endif>
                                <span class="tq-pf-pastilla" style="align-self: flex-start; background: #E0F7FB; color: #0E7490">{{ $l['nombre'] }}</span>
                                <div style="font-weight: 600; font-size: 13px; line-height: 1.3">{{ $l['cliente'] }}</div>
                                <div class="monto">{{ $soles($l['monto']) }}</div>
                                <div class="tq-pf-suave" style="font-size: 12px; flex: 1">{{ $l['desde'] }}</div>
                                @if ($l['programada'])
                                    <div class="prog">Programada</div>
                                @elseif ($puede)
                                    <button type="button" class="uno" wire:click="abrirSubir">Subir su XML</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="tq-fe-cifras" aria-label="Las cifras del mes">
                <button type="button" class="tq-pf-caja" wire:click="$set('emitida', 'mes')" title="Ver las facturas de este mes"><small>Facturado en {{ $c['mes'] }}</small><b>{{ $soles($c['facturado']) }}</b><em>{{ $c['facturas'] }} {{ $c['facturas'] === 1 ? 'factura aceptada' : 'facturas aceptadas' }}</em></button>
                <button type="button" class="tq-pf-caja" wire:click="$set('emitida', 'mes')" title="Ver las notas de este mes"><small>Notas de crédito del mes</small><b>{{ $soles($c['notas']) }}</b><em>{{ $c['notasAntes'] }} en {{ $c['mesAntes'] }}</em></button>
                <button type="button" class="tq-pf-caja" wire:click="$set('cobranza', ['por_cobrar'])" title="Ver lo que está por cobrar"><small>Detracción por llegar</small><b>{{ $soles($c['detraccion']) }}</b><em>a la cuenta del Banco de la Nación</em></button>
                <button type="button" class="tq-pf-caja" wire:click="elegir('sunat', '{{ $c['rechazadas'] > 0 ? 'rechazada' : 'observada' }}')" title="Ver las que tienen problemas"><small>Con problemas en SUNAT</small><b style="color: {{ $c['problemas'] > 0 ? 'var(--pf-coral)' : 'inherit' }}">{{ $c['problemas'] }}</b><em>{{ $c['rechazadas'] }} {{ $c['rechazadas'] === 1 ? 'rechazada' : 'rechazadas' }} · {{ $c['observadas'] }} {{ $c['observadas'] === 1 ? 'observada' : 'observadas' }}</em></button>
            </section>

            <section class="tq-pf-caja tq-fe-tabla" aria-label="Facturas">
                <div>
                    <div class="tq-fe-f cab"><span>Factura</span><span>Cliente</span><span>De dónde sale</span><span>Emisión</span><span style="text-align: right">Total</span><span>SUNAT</span><span>Cobranza</span></div>
                    @forelse ($d['pagina']['items'] as $f)
                        <div class="tq-fe-f" wire:key="f-{{ $f['id'] }}" data-tq-enlace="{{ $Ficha::getUrl(['comprobante' => $f['id']]) }}" tabindex="0">
                            <a class="num" href="{{ $Ficha::getUrl(['comprobante' => $f['id']]) }}" wire:navigate>{{ $f['num'] }}</a>
                            <span class="corta">{{ $f['cliente'] }}</span>
                            <span class="corta tq-pf-suave">{{ $f['origen'] }}</span>
                            <span class="tq-pf-suave">{{ $f['fecha'] }}</span>
                            <span class="tot" style="color: {{ $f['negativo'] ? 'var(--pf-coral)' : 'inherit' }}">{{ $f['total'] }}</span>
                            <span><span class="tq-pf-pastilla" data-tono="{{ $S::SUNAT[$f['sunat']][1] }}">{{ $S::SUNAT[$f['sunat']][0] }}</span></span>
                            <span style="font-size: 12px; color: {{ $tonoCobro[$f['cobro']] ?? 'var(--pf-suave)' }}">{{ $f['cobroTexto'] }}</span>
                        </div>
                    @empty
                        <div class="tq-pf-vacio">{{ $d['conFiltros'] ? 'Ninguna factura con estos filtros.' : 'Todavía no hay facturas emitidas.' }}</div>
                    @endforelse
                </div>
            </section>
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pagina']['pie']])
        </div>
    </div>

    <x-filament::modal id="subir-xml" width="4xl" :close-by-clicking-away="true" :close-by-escaping="true">
        <x-slot name="heading">Subir XML de facturas</x-slot>
        <div style="display: flex; flex-direction: column; gap: 14px" x-data="{ encima: false }">
            <label class="tq-sx-zona" :class="{ encima }" x-on:dragover.prevent="encima = true" x-on:dragleave="encima = false" x-on:drop="encima = false">
                <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-7 w-7" style="color: #0891B2" />
                <div style="flex: 1; font-size: 13px"><b style="font-weight: 600">Arrastra aquí uno o varios XML</b> del facturador, o <span style="color: #0E7490; font-weight: 600; text-decoration: underline">elígelos</span>. El PDF es opcional: el sistema arma uno si no lo subes.</div>
                <span class="tq-pf-suave" style="font-size: 12px" wire:loading.remove wire:target="archivos">{{ count($this->leidos) }} {{ count($this->leidos) === 1 ? 'leído' : 'leídos' }}</span>
                <span class="tq-pf-suave" style="font-size: 12px" wire:loading wire:target="archivos">Leyendo…</span>
                <input type="file" multiple accept=".xml,text/xml,application/xml" wire:model="archivos" style="position: absolute; inset: 0; opacity: 0; cursor: pointer" aria-label="Elegir XML">
            </label>
            @if ($this->leidos === [])
                <div class="tq-pf-suave" style="font-size: 13px">¿Sin XML a la mano? <x-filament::link tag="button" wire:click="usarEjemplo" size="sm">Probar con dos XML de ejemplo</x-filament::link> (armados con lo que está listo para facturar).</div>
            @endif

            @foreach ($this->leidos as $i => $b)
                @php
                    $sug = $svc->sugerencia($b);
                    $x = $b['xml'];
                    $mon = fn ($m) => $S::dinero($m, $x['moneda']);
                    $otros = array_filter($svc->listos(), fn ($l) => ! $l['programada'] && $l['clave'] !== $b['sugerido']);
                @endphp
                <div class="tq-sx-b" data-tono="{{ $sug['tono'] }}" wire:key="xml-{{ $x['serie_numero'] }}">
                    <div class="cab">
                        <x-filament::icon icon="heroicon-o-document" class="h-4 w-4" style="color: var(--pf-suave)" />
                        <span style="font-weight: 600">{{ $b['archivo'] }}</span>
                        <span class="tq-pf-pastilla" data-tono="{{ $b['sunat'] === 'aceptada' ? 'verde' : 'ambar' }}" style="margin-inline-start: auto" title="{{ $b['sunatDetalle'] }}">SUNAT: {{ $b['sunat'] === 'aceptada' ? 'aceptada' : 'con observaciones' }}</span>
                        <button type="button" wire:click="quitar({{ $i }})" aria-label="Quitar {{ $b['archivo'] }}" class="tq-pf-suave"><x-filament::icon icon="heroicon-o-x-mark" class="h-4 w-4" /></button>
                    </div>
                    <div class="cuerpo">
                        <div style="flex: 1 1 280px; min-width: 0">
                            <div class="tq-sx-t">Lo que dice el XML</div>
                            <div style="font-weight: 600">{{ $x['cliente'] }}</div>
                            <div class="tq-pf-suave" style="font-size: 12px; margin-bottom: 8px">RUC {{ $x['cliente_ruc'] }} · emitida el {{ $S::fechaLarga($x['emision']) }}</div>
                            <div class="tq-sx-m"><span>Base</span><span>{{ $mon($x['subtotal']) }}</span></div>
                            <div class="tq-sx-m"><span>IGV (18 %)</span><span>{{ $mon($x['igv']) }}</span></div>
                            <div class="tq-sx-m total"><span>Total</span><span>{{ $mon($x['total']) }}</span></div>
                        </div>
                        <div style="flex: 1 1 320px; min-width: 0; display: flex; flex-direction: column; gap: 8px">
                            <div class="tq-sx-t" style="margin: 0">De dónde sale (sugerido)</div>
                            <div class="tq-sx-sug" data-tono="{{ $sug['tono'] }}"><div><b style="font-weight: 600">{{ $sug['origen'] }}</b><div>{{ $sug['porque'] }}</div></div></div>
                            @if ($sug['tono'] === 'ambar' || $sug['tono'] === 'gris')
                                <div role="radiogroup" aria-label="Qué es esta diferencia" style="display: flex; flex-direction: column; gap: 6px">
                                    @if ($sug['tono'] === 'ambar')
                                        @if ($sug['tres'])
                                            <label class="tq-sx-op"><input type="radio" name="dif-{{ $i }}" value="parte" wire:model.live="leidos.{{ $i }}.eleccion" style="accent-color: #0891B2; margin: 0">Es una parte: quedan {{ $S::dinero($b['diferencia']) }} por facturar</label>
                                        @endif
                                        <label class="tq-sx-op"><input type="radio" name="dif-{{ $i }}" value="descuento" wire:model.live="leidos.{{ $i }}.eleccion" style="accent-color: #0891B2; margin: 0">Es el completo con descuento (pide el motivo)</label>
                                        @if ($b['eleccion'] === 'descuento')
                                            <x-filament::input.wrapper><x-filament::input type="text" wire:model.blur="leidos.{{ $i }}.motivo" placeholder="Motivo del descuento" /></x-filament::input.wrapper>
                                        @endif
                                        <label class="tq-sx-op"><input type="radio" name="dif-{{ $i }}" value="otro" wire:model.live="leidos.{{ $i }}.eleccion" style="accent-color: #0891B2; margin: 0">Es de otro origen…</label>
                                    @endif
                                    @if ($b['eleccion'] === 'otro')
                                        <x-filament::input.wrapper>
                                            <x-filament::input.select wire:model.live="leidos.{{ $i }}.otro">
                                                <option value="">Sin origen (no sale de nada listo para facturar)</option>
                                                @foreach ($otros as $l)<option value="{{ $l['clave'] }}">{{ $l['nombre'] }} · {{ $l['cliente'] }} · {{ $soles($l['monto']) }}</option>@endforeach
                                            </x-filament::input.select>
                                        </x-filament::input.wrapper>
                                    @endif
                                </div>
                            @endif
                            <div class="tq-pf-suave" style="font-size: 12px">{{ $svc->llega($b) }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <x-slot name="footer">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap">
                <span class="tq-pf-suave" style="flex: 1; font-size: 13px">Al confirmar, cada factura pasa a Cobranzas y su origen queda como facturado.</span>
                <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'subir-xml' })">Cancelar</x-filament::button>
                <x-filament::button wire:click="confirmar" :disabled="$this->leidos === []">Confirmar {{ count($this->leidos) }} {{ count($this->leidos) === 1 ? 'factura' : 'facturas' }}</x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>
    <x-filament-actions::modals />
</x-filament-panels::page>
