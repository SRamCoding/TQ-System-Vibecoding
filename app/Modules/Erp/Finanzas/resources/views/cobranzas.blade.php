{{--
    Observación 25.9 (lienzo `cobranzas/Cobranzas.dc.html`): Cobranzas por cliente. Caja de vistas y filtros a la izquierda,
    fila de arranque (buscador, «Enviar estados de cuenta», «+ Registrar cobro»), la franja del dinero con la barra de
    antigüedad sin ámbar (cada tramo filtra) y una tarjeta por cliente con su tira de 5 fases y el siguiente paso; o, en
    «Por etapa», cinco columnas.
--}}
@php
    $S = \App\Modules\Erp\Finanzas\Services\CarteraClientesService::class;
    $Ficha = \App\Modules\Erp\Finanzas\Filament\Pages\FichaCliente::class;
    $d = $this->datos();
    $fr = $d['franja'];
    $soles = fn ($m) => 'S/ '.number_format((float) $m, 2);
    $coloresTramo = ['0_30' => '#A5DDE9', '31_60' => '#4FB3CC', '61_90' => '#0E7490', 'mas_90' => '#C2362B'];
    // MV-240 (26.5): el ancho de cada tramo es cuántos clientes abre (el mismo número del filtro), no cuánto deben.
    $totalTramos = max(1, array_sum(array_map(fn ($t) => (int) $t['n'], $d['tramos'])));
    $fases = array_values(\App\Modules\Erp\Finanzas\Services\CobranzaService::FASES);
    $tipoTono = ['publico' => 'azul', 'privado' => '', 'consorcio' => 'consorcio'];
    $etapaPunto = ['#0891B2', '#1E3A8A', '#9CA3AF', '#0E7490', '#C2362B'];
    $puede = \App\Modules\Erp\Finanzas\Filament\Pages\Base::puede(\App\Modules\Erp\Finanzas\Services\FinanzasService::PERMISO_FACTURAR);
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.portada-estilos')
    <style>
        .tq-cb { --cb-hecho: #67C5DA; --cb-ejec: #0E7490; --cb-falta: #E5E7EB; }
        .dark .tq-cb { --cb-hecho: #2E7F93; --cb-ejec: #67E8F9; --cb-falta: rgb(255 255 255 / .12); }
        .tq-cb-franja { display: flex; gap: 28px; flex-wrap: wrap; padding: 18px 20px; border-radius: 14px; }
        .tq-cb-franja button { all: unset; box-sizing: border-box; cursor: pointer; border-radius: 8px; }
        .tq-cb-franja button:focus-visible { outline: 2px solid var(--pf-acento); outline-offset: 3px; }
        .tq-cb-franja .cifra:hover { background: color-mix(in oklab, var(--pf-acento) 7%, transparent); box-shadow: 0 0 0 5px color-mix(in oklab, var(--pf-acento) 7%, transparent); }
        .tq-cb-franja .tq-cb-debe { font-size: 30px; line-height: 1.2; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
        .tq-cb-barra { display: flex; height: 14px; border-radius: 99px; overflow: hidden; margin-top: 14px; gap: 2px; }
        .tq-cb-barra button { min-width: 4px; height: 100%; border-radius: 0 !important; transition: opacity .15s; }
        .tq-cb-ley { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 10px; }
        .tq-cb-ley button { font-size: 12px; color: var(--pf-suave); padding: 2px 4px; }
        .tq-cb-ley button[aria-pressed="true"] { background: color-mix(in oklab, var(--pf-acento) 10%, transparent); }
        .tq-cb-ley b { display: block; white-space: nowrap; font-size: 13px; font-weight: 600; color: var(--tq-texto, var(--gray-950)); font-variant-numeric: tabular-nums; }
        .dark .tq-cb-ley b { color: #fff; }
        .tq-cb-punto { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-inline-end: 5px; flex: none; }
        .tq-cb-lado { flex: 1 1 400px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; border-inline-start: 1px solid var(--pf-borde); padding-inline-start: 24px; }
        @media (max-width: 760px) { .tq-cb-lado { border: 0; padding: 0; } }
        .tq-cb-lado .cifra { display: block; padding: 2px 4px; }
        .tq-cb-lado small, .tq-cb-lado em { display: block; font-size: 12px; font-style: normal; color: var(--pf-suave); }
        .tq-cb-lado b { display: block; font-size: 16px; margin: 2px 0; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tq-cb-card { display: flex; flex-direction: column; gap: 12px; padding: 16px; border-radius: 14px; transition: box-shadow .15s; }
                .tq-cb-nombre { font-weight: 650; font-size: 15px; line-height: 1.25; color: inherit; }
        .tq-cb-nombre:hover { color: #0891B2; }
        .tq-cb-chico { font-size: 12px; color: var(--pf-suave); }
        .tq-cb-monto { font-size: 20px; font-weight: 700; letter-spacing: -.01em; font-variant-numeric: tabular-nums; }
        .tq-cb-tira { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 3px; }
        .tq-cb-tira span { height: 5px; border-radius: 99px; background: var(--cb-falta); }
        .tq-cb-tira span[data-f="hecho"] { background: var(--cb-hecho); }
        .tq-cb-tira span[data-f="ejec"] { background: var(--cb-ejec); animation: tq-cb-latido 1.4s ease-in-out infinite; }
        @keyframes tq-cb-latido { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
        @media (prefers-reduced-motion: reduce) { .tq-cb-tira span[data-f="ejec"] { animation: none; } }
        .tq-cb-paso { display: flex; gap: 8px; align-items: flex-start; border-radius: 10px; padding: 9px 11px; font-size: 13px; line-height: 1.35; }
        .tq-cb-paso[data-tono="verde"] { background: #F2FAF5; --p: #16A34A; }
        .tq-cb-paso[data-tono="ambar"] { background: var(--tq-ambar-fondo, #FFF8EB); --p: var(--tq-ambar-barra, #D69A1E); }
        .tq-cb-paso[data-tono="coral"] { background: #FEF5F4; --p: #C2362B; }
        .tq-cb-paso[data-tono="gris"] { background: #F5F6FA; --p: #9CA3AF; }
        .tq-cb-paso[data-tono="turquesa"] { background: #F0FAFC; --p: #0891B2; }
        .dark .tq-cb-paso:not([data-tono="ambar"]) { background: color-mix(in oklab, var(--p) 16%, transparent) !important; }
        .tq-cb-paso::before { content: ""; width: 8px; height: 8px; border-radius: 50%; margin-top: 5px; flex: none; background: var(--p); }
        .tq-cb-botones { display: flex; gap: 8px; border-top: 1px solid var(--pf-borde); padding-top: 10px; }
        .tq-cb-botones a { flex: 1; display: grid; place-items: center; min-height: 40px; border-radius: 9px; font-size: 13px; font-weight: 600; border: 1px solid var(--pf-borde); }
        .tq-cb-botones a.uno { color: #0E7490; border-color: rgb(8 145 178 / .45); }
        .dark .tq-cb-botones a.uno { color: #67E8F9; }
        .tq-cb-botones a:hover { background: color-mix(in oklab, #0891B2 9%, transparent); }
        .tq-pf-pastilla[data-tono="consorcio"] { background: #FDF3E1; color: #8A4B0F; }
        .dark .tq-pf-pastilla[data-tono="consorcio"] { background: rgb(138 75 15 / .3); color: #FCD9A8; }
        .tq-cb-cols { overflow-x: auto; }
        .tq-cb-cols > div { display: grid; grid-template-columns: repeat(5, minmax(160px, 1fr)); gap: 10px; align-items: start; }
        .tq-cb-col { background: var(--pf-fondo); border-radius: 12px; padding: 10px; display: flex; flex-direction: column; gap: 8px; }
        .tq-cb-mini { background: var(--pf-sup); border: 1px solid var(--pf-borde); border-radius: 10px; padding: 10px 12px; display: flex; flex-direction: column; gap: 4px; }
    </style>

    <div class="tq-pf tq-cb">
        <aside class="tq-pf-lado" aria-label="Vistas y filtros">
            <nav class="tq-pf-caja tq-pf-vistas" role="tablist" aria-label="Vista" aria-orientation="vertical">
                @foreach (['cliente' => ['Por cliente', 'heroicon-o-squares-2x2'], 'etapa' => ['Por etapa', 'heroicon-o-view-columns']] as $clave => [$nombre, $icono])
                    <button type="button" role="tab" class="tq-pf-op" aria-selected="{{ $this->vista === $clave ? 'true' : 'false' }}" wire:click="elegir('vista', '{{ $clave }}')">
                        <span class="i"><x-filament::icon :icon="$icono" class="h-4 w-4" /></span><span class="t">{{ $nombre }}</span>
                    </button>
                @endforeach
            </nav>
            <div class="tq-pf-caja tq-pf-filtros">
                <div>
                    <h3>Tipo de cliente</h3>
                    <button type="button" class="tq-pf-op" aria-pressed="{{ $this->tipo === null ? 'true' : 'false' }}" wire:click="elegir('tipo', null)"><span class="t">Todos</span><span class="n">{{ $d['total'] }}</span></button>
                    @foreach ($S::TIPOS as $clave => $nombre)
                        <button type="button" @class(['tq-pf-op', 'tq-cero' => $d['tipos'][$clave] === 0]) aria-pressed="{{ $this->tipo === $clave ? 'true' : 'false' }}" wire:click="elegir('tipo', '{{ $clave }}')"><span class="t">{{ $nombre }}</span><span class="n">{{ $d['tipos'][$clave] }}</span></button>
                    @endforeach
                </div>
                <div>
                    <h3>Antigüedad</h3>
                    <button type="button" class="tq-pf-op" aria-pressed="{{ $this->tramo === null ? 'true' : 'false' }}" wire:click="$set('tramo', null)"><span class="p" style="background: #0E7490"></span><span class="t">Toda la deuda</span><span class="n">{{ $d['total'] }}</span></button>
                    @foreach ($d['tramos'] as $clave => $t)
                        <button type="button" @class(['tq-pf-op', 'tq-cero' => $t['n'] === 0]) aria-pressed="{{ $this->tramo === $clave ? 'true' : 'false' }}" wire:click="elegir('tramo', '{{ $clave }}')"><span class="p" style="background: {{ $coloresTramo[$clave] }}"></span><span class="t">{{ $t['nombre'] }}</span><span class="n">{{ $t['n'] }}</span></button>
                    @endforeach
                    @if ($this->tramo === 'vencido')
                        <button type="button" class="tq-pf-op" aria-pressed="true" wire:click="$set('tramo', null)"><span class="p" style="background: #C2362B"></span><span class="t">Solo lo vencido</span></button>
                    @endif
                </div>
                <div>
                    <h3>Gestión</h3>
                    @foreach ($S::GESTION as $clave => $nombre)
                        <label @class(['tq-pf-op', 'tq-cero' => $d['gestion'][$clave] === 0])><x-filament::input.checkbox wire:model.live="gestion" value="{{ $clave }}" /><span class="t">{{ $nombre }}</span><span class="n">{{ $d['gestion'][$clave] }}</span></label>
                    @endforeach
                </div>
                <div>
                    <h3>Moneda</h3>
                    @foreach (['PEN' => 'Soles', 'USD' => 'Dólares'] as $clave => $nombre)
                        <label @class(['tq-pf-op', 'tq-cero' => $d['monedas'][$clave] === 0])><x-filament::input.checkbox wire:model.live="moneda" value="{{ $clave }}" /><span class="t">{{ $nombre }}</span><span class="n">{{ $d['monedas'][$clave] }}</span></label>
                    @endforeach
                </div>
                @if ($d['conFiltros'])<x-filament::link tag="button" wire:click="limpiar" icon="heroicon-o-x-mark" size="sm">Limpiar filtros</x-filament::link>@endif
            </div>
        </aside>

        <div class="tq-pf-centro">
            <div class="tq-pf-barra tq-arranque">
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar cliente, factura o expediente SIAF" aria-label="Buscar cliente, factura o expediente SIAF" /></x-filament::input.wrapper>
                @include('nucleo::filament.arranque.botones')
            </div>

            <section class="tq-pf-caja tq-cb-franja" aria-label="El dinero">
                <div style="flex: 1 1 380px; min-width: 0">
                    <div style="display: flex; align-items: baseline; gap: 12px; flex-wrap: wrap">
                        <button type="button" class="cifra tq-cb-debe" wire:click="mountAction('deDondeSale', { clave: 'debe' })">{{ $soles($fr['debe']) }}</button>
                        <div>nos deben · <button type="button" class="cifra" wire:click="mountAction('deDondeSale', { clave: 'vencida' })" style="color: var(--pf-coral); font-weight: 600">{{ $soles($fr['vencido']) }} ya vencieron</button></div>
                    </div>
                    <div class="tq-cb-barra">
                        @foreach ($d['tramos'] as $clave => $t)
                            @if ((int) $t['n'] > 0)
                                <button type="button" aria-label="Filtrar {{ $t['nombre'] }}" title="{{ $t['nombre'] }}: {{ $t['n'] }} {{ $t['n'] === 1 ? 'cliente' : 'clientes' }} · {{ $soles($t['monto']) }}" wire:click="elegir('tramo', '{{ $clave }}')"
                                    style="flex: {{ (int) $t['n'] / $totalTramos }}; background: {{ $coloresTramo[$clave] }}; opacity: {{ $this->tramo === null || $this->tramo === $clave || $this->tramo === 'vencido' ? 1 : .3 }}"></button>
                            @endif
                        @endforeach
                    </div>
                    <div class="tq-cb-ley">
                        @foreach ($d['tramos'] as $clave => $t)
                            <button type="button" aria-pressed="{{ $this->tramo === $clave ? 'true' : 'false' }}" wire:click="elegir('tramo', '{{ $clave }}')"><span class="tq-cb-punto" style="background: {{ $coloresTramo[$clave] }}"></span>{{ $t['nombre'] }} · {{ $t['n'] }} {{ $t['n'] === 1 ? 'cliente' : 'clientes' }}<b>{{ $soles($t['monto']) }}</b></button>
                        @endforeach
                    </div>
                </div>
                <div class="tq-cb-lado">
                    <button type="button" class="cifra" wire:click="mountAction('deDondeSale', { clave: 'semana' })"><small>Entra esta semana</small><b style="color: #0E7490">{{ $soles($fr['semana']) }}</b>
                        <em>{{ $fr['giros'] === 0 && $fr['promesas'] === 0 ? 'nada girado ni prometido' : implode(' y ', array_filter([$fr['giros'] ? $fr['giros'].' '.($fr['giros'] === 1 ? 'giro' : 'giros').' del Estado' : null, $fr['promesas'] ? $fr['promesas'].' '.($fr['promesas'] === 1 ? 'promesa' : 'promesas') : null])) }}</em></button>
                    <button type="button" class="cifra" wire:click="mountAction('deDondeSale', { clave: 'cobrado' })"><small>Cobrado este mes</small><b>{{ $soles($fr['cobrado']) }}</b><em>en {{ $fr['cobros'] }} {{ $fr['cobros'] === 1 ? 'cobro' : 'cobros' }}</em></button>
                    <button type="button" class="cifra" wire:click="mountAction('deDondeSale', { clave: 'dias' })"><small>Tardan en pagar</small><b>{{ $fr['dias'] === null ? '—' : $fr['dias'].' días' }}</b><em>Estado {{ $fr['diasEstado'] ?? '—' }} · privados {{ $fr['diasPrivados'] ?? '—' }}</em></button>
                </div>
            </section>

            @if ($this->vista === 'cliente')
                @if ($d['pagina']['items'] === [])
                    <div class="tq-pf-caja tq-pf-vacio">{{ $d['conFiltros'] ? 'Ningún cliente con estos filtros.' : 'Nadie nos debe: todo está cobrado.' }}</div>
                @else
                    <div class="tq-pf-tres">
                        @foreach ($d['pagina']['items'] as $c)
                            @php $url = $Ficha::getUrl(['clave' => $c['clave']]); @endphp
                            <article class="tq-pf-caja tq-cb-card" wire:key="cli-{{ $c['clave'] }}" data-cliente="{{ $c['clave'] }}" data-tq-enlace="{{ $url }}">
                                <div style="display: flex; gap: 10px; align-items: flex-start">
                                    <div style="flex: 1; min-width: 0"><a href="{{ $url }}" wire:navigate class="tq-cb-nombre">{{ $c['nombre'] }}</a><div class="tq-cb-chico" style="margin-top: 2px">{{ $c['sub'] }}</div></div>
                                    <span class="tq-pf-pastilla" data-tono="{{ $tipoTono[$c['tipo']] }}">{{ $S::TIPOS[$c['tipo']] }}</span>
                                </div>
                                <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 8px">
                                    <div class="tq-cb-monto">{{ $soles($c['debe']) }}</div>
                                    <div style="font-size: 12px; font-weight: 600; color: {{ $c['vencida'] ? 'var(--pf-coral)' : 'var(--pf-suave)' }}">{{ $c['dias'] }}</div>
                                </div>
                                @if ($c['publico'])
                                    <div>
                                        <div class="tq-cb-tira" role="img" aria-label="Paso {{ min($c['hecho'] + 2, 5) }} de 5: {{ $fases[$c['hecho'] + 1] ?? 'Pagado' }}">
                                            @foreach ($fases as $i => $nombre)<span title="{{ $nombre }}" data-f="{{ $i <= $c['hecho'] ? 'hecho' : ($i === $c['hecho'] + 1 ? 'ejec' : 'falta') }}"></span>@endforeach
                                        </div>
                                        <div style="display: flex; justify-content: space-between; gap: 8px; margin-top: 5px; font-size: 12px">
                                            <span style="color: #0E7490; font-weight: 600">{{ $c['otras'] ? 'La más antigua · en curso: ' : 'En curso: ' }}{{ $fases[$c['hecho'] + 1] ?? 'Pagado' }}</span>
                                            <span class="tq-cb-chico">paso {{ min($c['hecho'] + 2, 5) }} de 5</span>
                                        </div>
                                        @if ($c['otras'])<div class="tq-cb-chico" style="margin-top: 2px">{{ $c['otras'] }}</div>@endif
                                    </div>
                                @endif
                                <div class="tq-cb-paso" data-tono="{{ $c['tono'] }}">{{ $c['paso'] }}</div>
                                <div class="tq-cb-botones">
                                    @if ($puede)<a class="uno" href="{{ $url }}#gestion" wire:navigate>Registrar gestión</a>@endif
                                    <a href="{{ route('finanzas.estado-cuenta', ['ruc' => $c['ruc'] ?? '0']) }}" target="_blank">Estado de cuenta</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pagina']['pie']])
                @endif
            @else
                <div class="tq-cb-cols">
                    <div>
                        @foreach ($d['columnas'] as $k => $col)
                            <section class="tq-cb-col" aria-label="{{ $col['nombre'] }}">
                                <div style="display: flex; align-items: center; gap: 8px; padding: 2px 4px"><span class="tq-cb-punto" style="background: {{ $etapaPunto[$k] }}"></span><span style="font-weight: 600; font-size: 13px">{{ $col['nombre'] }}</span><span class="tq-cb-chico" style="margin-inline-start: auto">{{ count($col['clientes']) }}</span></div>
                                <div style="font-size: 12px; font-weight: 600; padding: 0 4px">{{ $soles($col['total']) }}</div>
                                @foreach ($col['clientes'] as $c)
                                    <div class="tq-cb-mini" wire:key="et-{{ $c['clave'] }}" data-tq-enlace="{{ $Ficha::getUrl(['clave' => $c['clave']]) }}">
                                        <a href="{{ $Ficha::getUrl(['clave' => $c['clave']]) }}" wire:navigate class="tq-cb-nombre" style="font-size: 13px; line-height: 1.3">{{ $c['nombre'] }}</a>
                                        <div style="font-size: 14px; font-weight: 700; font-variant-numeric: tabular-nums">{{ $soles($c['debe']) }}</div>
                                        <div style="font-size: 12px; line-height: 1.35">{{ $c['paso'] }}</div>
                                    </div>
                                @endforeach
                            </section>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
