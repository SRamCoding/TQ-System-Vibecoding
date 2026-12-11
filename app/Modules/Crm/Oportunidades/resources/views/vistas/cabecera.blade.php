{{--
    Arriba de las cuatro vistas de Oportunidades (plan 2.21c, D1): las pestañas de vista (enlaces, con `aria-current` en
    la activa; las de Filament, en claro y oscuro) y la fila de cifras: embudo abierto, ponderado, cierran este mes,
    atascadas y cierre estimado vencido. Solo abiertas: las anuladas y las cerradas no cuentan. Recibe `$pestanas` y
    `$cifras` de `VistasDeOportunidades`.
--}}
<div class="tq-vistas" data-vistas>
    {{-- MV-074 (observación 7.1): sin las pestañas Por calificar · Oportunidades · Licitaciones; todo va en la lista. --}}
    <style>
        .tq-vistas { display: flex; flex-direction: column; gap: 0.75rem; }
        /* Observación 8.4: los botones de la página (+ Nueva oportunidad…) a la derecha, en la fila de las pestañas. */
        @media (min-width: 1024px) {
            .fi-page-header-main-ctn:has(.tq-vistas) { position: relative; }
            .fi-page-header-main-ctn:has(.tq-vistas) > .fi-header { position: absolute; top: 0.15rem; right: 0; z-index: 2; }
            .tq-vistas-pestanas { padding-inline-end: 22rem; }
        }
        /* En el celular las pestañas se desplazan dentro de su caja, nunca la página; con Tab, el foco se ve (paso 10). */
        .tq-vistas-pestanas { max-width: 100%; overflow-x: auto; }
        .tq-vistas-pestanas .fi-tabs-item:focus-visible { outline: 2px solid var(--primary-600); outline-offset: -2px; }
        .dark .tq-vistas-pestanas .fi-tabs-item:focus-visible { outline-color: var(--primary-400); }
    </style>

    <x-filament::tabs label="Vistas de Oportunidades" contained class="tq-vistas-pestanas">
        @foreach ($pestanas as $pestana)
            <x-filament::tabs.item tag="a" data-tq-interna :href="$pestana['url']" :active="$pestana['activa']" data-vista="{{ $pestana['clave'] }}">
                {{ $pestana['etiqueta'] }}
            </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    {{-- Observación 19.4 (MV-171): las cifras con el estilo de los tableros (sin borde ni raya; título chico, número grande). --}}
    @include('nucleo::filament.tablero.estilos')
    <section class="tq-tb" aria-label="Resumen del embudo" style="gap: 0">
        <div class="tq-tb-fila">
            @foreach ($cifras as $clave => $cifra)
                {{-- MV-173: toda cifra se presiona y abre su «De dónde sale». --}}
                <button type="button" class="tq-tb-tarjeta tq-tb-cifra" data-cifra="{{ $clave }}" @if ($cifra['alerta']) data-aviso @endif wire:click="mountAction('deDondeSale', { clave: '{{ $clave }}' })">
                    <span class="t">{{ $cifra['titulo'] }}</span>
                    {{-- D16: los montos, cortos a la vista y exactos en el `title` y para el lector de pantalla. --}}
                    <span class="n">
                        @if ($cifra['valorCompleto'] !== null)
                            <x-oportunidades::monto :corto="$cifra['valor']" :completo="$cifra['valorCompleto']" />
                        @else
                            {{ $cifra['valor'] }}
                        @endif
                    </span>
                    <span class="d">
                        @isset($cifra['detalleCompleto'])
                            <x-oportunidades::monto :corto="$cifra['detalle']" :completo="$cifra['detalleCompleto']" />
                        @else
                            {{ $cifra['detalle'] }}
                        @endisset
                        @foreach ($cifra['notas'] as $nota)<br>{{ $nota }}@endforeach
                    </span>
                </button>
            @endforeach
        </div>
    </section>
</div>
