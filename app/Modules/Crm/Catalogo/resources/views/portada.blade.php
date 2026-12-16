{{--
    Observación 22.1 (MV-193): la portada del Catálogo de productos. Arriba las cinco cifras (cada una abre su «De dónde
    sale»); luego los chips Todas · Con avisos · Desactivadas, el buscador de productos y familias y la botonera; debajo,
    una tarjeta por familia de primer nivel, en dos columnas y de la misma altura, con el pie común de páginas (MV-191).
    Una tarjeta abre la ventana al centro de su familia. Con texto en el buscador, los productos que coinciden (en
    renglones) y las familias cuyo nombre coincide.
--}}
@php
    $d = $this->datos();
    $c = $d['cifras'];
    $cifras = [
        ['clave' => 'activos', 't' => 'Ítems activos', 'n' => $c['activos'], 'nota' => 'en '.$c['familias'].($c['familias'] === 1 ? ' familia' : ' familias'), 'tono' => ''],
        ['clave' => 'sin_precio', 't' => 'Sin precio', 'n' => $c['sin_precio'], 'nota' => 'no se pueden cotizar', 'tono' => $c['sin_precio'] > 0 ? 'coral' : ''],
        ['clave' => 'viejos', 't' => 'Precio de más de '.\App\Modules\Crm\Catalogo\Services\TableroCatalogo::DIAS_PRECIO_VIEJO.' días', 'n' => $c['viejos'], 'nota' => 'revisar antes de cotizar', 'tono' => $c['viejos'] > 0 ? 'ambar' : ''],
        ['clave' => 'sin_cubso', 't' => 'Sin código del Estado', 'n' => $c['sin_cubso'], 'nota' => 'para licitaciones (sin servicios)', 'tono' => $c['sin_cubso'] > 0 ? 'ambar' : ''],
        ['clave' => 'descontinuados', 't' => 'Descontinuados', 'n' => $c['descontinuados'], 'nota' => 'ya no se ofrecen', 'tono' => ''],
    ];
@endphp
<x-filament-panels::page>
    @include('nucleo::filament.tablero.estilos')
    @include('catalogo::estilos')
    <div class="tq-tb tq-cat">
        {{-- MV-173: toda cifra se presiona y abre su «De dónde sale», que lista los ítems. --}}
        <section class="tq-tb-fila" aria-label="Resumen del catálogo">
            @foreach ($cifras as $x)
                <button type="button" class="tq-tb-tarjeta tq-tb-cifra tq-cat-cifra" data-tono="{{ $x['tono'] }}" data-cifra="{{ $x['clave'] }}" wire:click="mountAction('deDondeSale', { clave: '{{ $x['clave'] }}' })">
                    <span class="t">{{ $x['t'] }}</span><span class="n">{{ $x['n'] }}</span><span class="d">{{ $x['nota'] }}</span>
                </button>
            @endforeach
        </section>

        <div class="tq-cat-franja">
            <div class="tq-cat-chips" role="group" aria-label="Familias">
                <button type="button" class="tq-cat-chip" aria-pressed="{{ $this->filtro === null ? 'true' : 'false' }}" wire:click="poner(null)">Todas · {{ $d['cuentas']['todas'] }}</button>
                <button type="button" class="tq-cat-chip" aria-pressed="{{ $this->filtro === 'avisos' ? 'true' : 'false' }}" wire:click="poner('avisos')">Con avisos · {{ $d['cuentas']['avisos'] }}</button>
                <button type="button" class="tq-cat-chip" aria-pressed="{{ $this->filtro === 'desactivadas' ? 'true' : 'false' }}" wire:click="poner('desactivadas')">Desactivadas · {{ $d['cuentas']['desactivadas'] }}</button>
            </div>
            {{-- MV-200: filtrar las tarjetas y las cifras por línea de solución. --}}
            <x-filament::input.wrapper class="tq-cat-filtro-linea">
                <x-filament::input.select aria-label="Línea de solución" x-on:change="$wire.ponerLinea($event.target.value === '' ? null : Number($event.target.value))">
                    <option value="" @selected($this->linea === null)>Todas las líneas</option>
                    @foreach ($d['lineas'] as $id => $nombre)
                        <option value="{{ $id }}" @selected($this->linea === $id)>{{ $nombre }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass" class="tq-cat-buscar">
                <x-filament::input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar un producto o una familia" aria-label="Buscar un producto o una familia" />
            </x-filament::input.wrapper>
            @if ($d['gestiona'])
                {{ $this->cargaAction }}
                {{ ($this->crmCatalogoCrearFamiliaAction)(['padre' => null])->color('gray') }}
                {{ $this->nuevoAction }}
            @endif
        </div>

        @if ($d['busqueda'] !== null)
            <div class="tq-cat-titulo">Productos · {{ count($d['busqueda']['renglones']) }}</div>
            @if ($d['busqueda']['renglones'] === [])
                <div class="tq-cat-vacio">Ningún producto activo coincide con «{{ $this->buscar }}».</div>
            @else
                <div class="tq-tb-tarjeta tq-cat-tabla" style="padding: 14px 10px">
                    @include('catalogo::cabecera-renglones')
                    @foreach ($d['busqueda']['renglones'] as $i)
                        @include('catalogo::renglon', ['i' => $i, 'conFamilia' => true])
                    @endforeach
                </div>
            @endif
            <div class="tq-cat-titulo">Familias · {{ count($d['busqueda']['familias']) }}</div>
        @endif

        @if ($d['tarjetas'] === [])
            <div class="tq-cat-vacio">{{ $d['busqueda'] !== null ? 'Ninguna familia se llama así.' : ($this->filtro === 'desactivadas' ? 'No hay familias desactivadas.' : 'Ninguna familia con avisos: todo completo.') }}</div>
        @else
            {{-- MV-200: las tarjetas de la página, agrupadas bajo el nombre de su línea (con su ícono, MV-195). --}}
            @php($lineasServicio = app(\App\Modules\Nucleo\Services\LineasSolucionService::class))
            <div class="tq-cat-grupos">
                @foreach (collect($d['tarjetas'])->groupBy('linea_id', preserveKeys: false) as $lineaId => $grupo)
                    @php($primera = $grupo->first())
                    <section class="tq-cat-grupo" data-linea="{{ $lineaId }}" data-activa="{{ $primera['linea_activa'] ? 1 : 0 }}" wire:key="linea-{{ $lineaId }}" aria-label="{{ $primera['linea'] }}">
                        <div class="tq-cat-grupo-cab">
                            {!! $lineasServicio->recuadro($lineaId ?: null, 30, 17) !!}
                            <h2>{{ $primera['linea'] }}</h2>
                            <span class="n">{{ $grupo->count() === 1 ? '1 familia' : $grupo->count().' familias' }}{{ $primera['linea_activa'] ? '' : ' · línea desactivada' }}</span>
                        </div>
                        <div class="tq-cat-rejilla">
                        @foreach ($grupo as $f)
                            @php($n = count($f['subfamilias']))
                            <button type="button" class="tq-tb-tarjeta tq-cat-tarjeta" data-familia="{{ $f['id'] }}" data-activa="{{ $f['es_activa'] ? 1 : 0 }}" wire:key="fam-{{ $f['id'] }}" wire:click="abrirFamilia({{ $f['id'] }})">
                                <span class="tq-cat-cabeza">
                                    <span style="min-width: 0">
                                        <span class="tq-cat-nombre" style="display: block">{{ $f['nombre'] }}</span>
                                        <span class="tq-cat-mini" style="display: block">{{ $f['id'] === 0 ? 'ítems sin familia asignada' : ($n === 0 ? 'Sin subfamilias' : ($n === 1 ? '1 subfamilia' : $n.' subfamilias')) }}{{ $f['es_activa'] ? '' : ' · desactivada' }}</span>
                                    </span>
                                    <span>
                                        <span class="tq-cat-n" style="display: block">{{ $f['activos'] }}</span>
                                        <span class="tq-cat-mini" style="display: block; text-align: right">{{ $f['activos'] === 1 ? 'ítem activo' : 'ítems activos' }}</span>
                                    </span>
                                </span>
                                <span class="tq-cat-subs">{{ $n === 0 ? ' ' : implode(' · ', array_map(fn (array $s): string => $s['nombre'].($s['es_activa'] ? '' : ' (desactivada)'), $f['subfamilias'])) }}</span>
                                <span class="tq-cat-avisos">
                                    @forelse ($f['textos'] as $a)
                                        <span class="tq-cat-{{ $a['tono'] }}">{{ $a['texto'] }}</span>
                                    @empty
                                        @if ($f['activos'] > 0)
                                            <span class="tq-cat-verde">Todo completo</span>
                                        @else
                                            <span class="tq-cat-suave">Sin ítems todavía</span>
                                        @endif
                                    @endforelse
                                </span>
                            </button>
                        @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            {{-- MV-191: el pie común de las listas de tarjetas. --}}
            @include('nucleo::filament.paginacion-tarjetas', ['pie' => $d['pie']])
        @endif
    </div>
</x-filament-panels::page>
