{{--
    Observación 13.7 (MV-125): Por pagar. Cuatro cifras, chips con su cantidad y buscador, y el tablero de tres columnas
    con tarjetas que se arrastran (a Programado pide fecha y cuenta; a Pagado, el número de operación; dentro de «Por
    programar» se ordena y el orden se guarda). Clic en una tarjeta: el panel de la factura.
--}}
@php
    $s = fn ($m, $moneda = 'PEN') => ($moneda === 'PEN' ? 'S/ ' : $moneda.' ').number_format((float) $m, 2);
    $titulos = ['por_programar' => 'Por programar', 'programado' => 'Programado', 'pagado' => 'Pagado · últimos 30 días'];
    $vence = fn (int $d) => $d < 0 ? ['venció hace '.(-$d).(-$d === 1 ? ' día' : ' días'), 'tq-fz-coral'] : ($d === 0 ? ['vence hoy', 'tq-fz-ambar'] : ['vence en '.$d.($d === 1 ? ' día' : ' días'), $d <= \App\Modules\Erp\Finanzas\Services\TesoreriaService::DIAS_SEMANA ? 'tq-fz-ambar' : 'tq-fz-sub']);
@endphp
<x-filament-panels::page>
    @include('finanzas::tesoreria.estilos')
    <div class="tq-fz" x-data="{
            encima: null,
            soltar(col, ev) {
                const id = +(ev.dataTransfer.getData('text/plain') || 0); this.encima = null; if (! id) return
                const lista = this.$refs.por_programar, tarjeta = lista.querySelector(`[data-id='${id}']`)
                if (col === 'por_programar' && tarjeta) {
                    const sobre = ev.target.closest('[data-id]')
                    if (sobre && sobre !== tarjeta) { const r = sobre.getBoundingClientRect(); lista.insertBefore(tarjeta, ev.clientY < r.top + r.height / 2 ? sobre : sobre.nextSibling) }
                }
                const orden = [...lista.querySelectorAll('[data-id]')].map((n) => +n.dataset.id).filter((x) => x !== +id || col === 'por_programar')
                if (col === 'por_programar' && ! tarjeta) orden.push(+id)
                $wire.soltar(id, col, orden)
            } }">
        <style>
            .tq-fz-tablero { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.75rem; align-items: start; }
            @media (max-width: 1000px) { .tq-fz-tablero { grid-template-columns: minmax(0, 1fr); } }
            .tq-fz-col { background: var(--fz-neutro); border-radius: 0.6rem; padding: 0.6rem; display: flex; flex-direction: column; gap: 0.5rem; min-height: 8rem; transition: outline-color .1s; outline: 2px dashed transparent; outline-offset: -2px; }
            .tq-fz-col[data-encima] { outline-color: var(--fz-azul); }
            .tq-fz-col h3 { margin: 0.1rem 0.25rem 0.2rem; font-size: 0.82rem; font-weight: 700; display: flex; justify-content: space-between; gap: 0.5rem; }
            .tq-fz-col h3 span { color: var(--fz-suave); font-weight: 500; }
            .tq-fz-col-lista { display: flex; flex-direction: column; gap: 0.5rem; min-height: 3rem; }
            .tq-fz-tarjeta[draggable="true"] { cursor: grab; }
            .tq-fz-tarjeta[data-arrastrando] { opacity: .45; }
            .tq-fz-agarre { color: var(--fz-suave); letter-spacing: -2px; font-size: 0.75rem; user-select: none; }
        </style>

        {{-- Observación 19.3: cada cifra abre su «De dónde sale». --}}
        <div class="tq-fz-cifras">
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'vencido' })" data-tono="coral"><span>Vencido</span><b>S/ {{ number_format((float) $cifras['vencido']['monto'], 2) }}</b><small>{{ $cifras['vencido']['n'] }} {{ $cifras['vencido']['n'] === 1 ? 'factura' : 'facturas' }}</small></button>
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'semana' })" data-tono="ambar"><span>Vence esta semana</span><b>S/ {{ number_format((float) $cifras['semana']['monto'], 2) }}</b><small>{{ $cifras['semana']['n'] }} {{ $cifras['semana']['n'] === 1 ? 'factura' : 'facturas' }}</small></button>
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'programado' })" data-tono="azul"><span>Programado</span><b>S/ {{ number_format((float) $cifras['programado']['monto'], 2) }}</b><small>{{ $cifras['programado']['n'] }} {{ $cifras['programado']['n'] === 1 ? 'pago' : 'pagos' }}</small></button>
            <button type="button" class="tq-fz-cifra" wire:click="mountAction('deDondeSale', { clave: 'pagado' })" data-tono="verde"><span>Pagado este mes</span><b>S/ {{ number_format((float) $cifras['pagado']['monto'], 2) }}</b><small>{{ $cifras['pagado']['n'] }} {{ $cifras['pagado']['n'] === 1 ? 'pago' : 'pagos' }}</small></button>
        </div>

        <div class="tq-arranque">
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input type="search" wire:model.live.debounce.350ms="buscar" placeholder="Buscar proveedor, número o proyecto" aria-label="Buscar facturas" />
            </x-filament::input.wrapper>
            @include('nucleo::filament.arranque.botones')
        </div>
        <div class="tq-fz-filtros">
            @foreach (['todas' => 'Todas', 'vencidas' => 'Vencidas', 'por_vencer' => 'Por vencer', 'no_cuadra' => 'No cuadra'] as $clave => $nombre)
                <button type="button" class="tq-fz-chip" aria-pressed="{{ $this->filtro === $clave ? 'true' : 'false' }}" wire:click="filtrar('{{ $clave }}')">{{ $nombre }} {{ $cuentas[$clave] }}</button>
            @endforeach
        </div>

        <div class="tq-fz-tablero">
            @foreach ($columnas as $col => $tarjetas)
                <section class="tq-fz-col" :data-encima="encima === '{{ $col }}' ? '' : null"
                    @if ($puede) x-on:dragover.prevent="encima = '{{ $col }}'" x-on:dragleave="if (! $el.contains($event.relatedTarget)) encima = null" x-on:drop.prevent="soltar('{{ $col }}', $event)" @endif>
                    <h3>{{ $titulos[$col] }} <span class="n">{{ count($tarjetas) }} · S/ {{ number_format(array_sum(array_map(fn ($t) => (float) $t['monto'], $tarjetas)), 2) }}</span></h3>
                    <div class="tq-fz-col-lista" @if ($col === 'por_programar') x-ref="por_programar" @endif>
                        @forelse ($tarjetas as $t)
                            @php([$venceTexto, $venceClase] = $vence($t['dias']))
                            <article class="tq-fz-tarjeta" data-tono="{{ $t['tono'] }}" data-id="{{ $t['id'] }}" wire:key="f-{{ $t['id'] }}" role="button" tabindex="0"
                                @if ($puede && $t['estado'] !== 'pagado') draggable="true" x-on:dragstart.self="$event.dataTransfer.setData('text/plain', '{{ $t['id'] }}'); $event.dataTransfer.effectAllowed = 'move'; $el.setAttribute('data-arrastrando', '')" x-on:dragend="$el.removeAttribute('data-arrastrando')" @endif
                                x-on:click="$wire.mountAction('verFactura', { id: {{ $t['id'] }} })" x-on:keydown.enter.prevent="$wire.mountAction('verFactura', { id: {{ $t['id'] }} })">
                                <div class="tq-fz-fila" style="align-items: flex-start">
                                    <span class="tq-fz-titulo">{{ $t['proveedor'] }}</span>
                                    @if ($col === 'por_programar' && $puede)<span class="tq-fz-agarre" title="Arrastra para ordenar o moverla">⋮⋮</span>@endif
                                </div>
                                <div class="tq-fz-sub">{{ $t['numero'] }} · {{ $t['proyecto'] }}</div>
                                <div class="tq-fz-fila">
                                    <span class="tq-fz-monto">{{ $s($t['monto'], $t['moneda']) }}</span>
                                    @if ($t['estado'] === 'pagado')
                                        <span class="tq-fz-sub tq-fz-verde">{{ $t['operacion'] ? 'Op. '.$t['operacion'] : 'Pagada' }}{{ $t['pagado_el'] ? ' · '.\Carbon\CarbonImmutable::parse($t['pagado_el'])->format('d/m') : '' }}</span>
                                    @elseif ($t['estado'] === 'programado')
                                        <span class="tq-fz-sub tq-fz-azul">Pago {{ $t['pago'] }}</span>
                                    @else
                                        <span class="tq-fz-sub {{ $venceClase }}" title="Vence el {{ $t['vence'] }}">{{ $venceTexto }}</span>
                                    @endif
                                </div>
                                @if ($t['estado'] === 'programado' && $t['dias'] < 0)<div class="tq-fz-sub tq-fz-coral">{{ $venceTexto }}</div>@endif
                                @if ($t['no_cuadra'])<div class="tq-fz-aviso">El cruce de tres vías no cuadra{{ $t['cruce_detalle'] ? ' · '.$t['cruce_detalle'] : ': lo facturado no coincide con lo recibido' }}. No se paga hasta resolverlo.</div>@endif
                            </article>
                        @empty
                            <div class="tq-fz-vacio">{{ $col === 'pagado' ? 'Nada pagado en los últimos 30 días.' : 'Nada por aquí.' }}</div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
        @if ($puede)<p class="tq-fz-sub">Arrastra una tarjeta a «Programado» para darle fecha y cuenta, y a «Pagado» con su número de operación. Dentro de «Por programar», arriba lo que se paga primero.</p>@endif
    </div>
</x-filament-panels::page>
