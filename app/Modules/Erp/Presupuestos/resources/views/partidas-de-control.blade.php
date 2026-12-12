{{--
    La pestaña «Partidas de control» del proyecto (plan 2.10; 2.9b; 2.11, D9) con el panel común de plantillas, que se
    desliza desde la derecha encima de la tabla, como el APU: guardar el árbol como plantilla y administrarlas. Usar una
    va por «Armar el árbol» → «Desde una plantilla», así que el panel no ofrece «Usar».
    Observación 21.10 (MV-187): con el árbol aprobado, las partidas del primer nivel en las tarjetas de saldo del núcleo
    (las del presupuesto de la empresa); clic: su panel. «Ver el árbol» lleva a la tabla para editarlo.
--}}
<div class="tq-catalogos">
    @include('nucleo::filament.partials.cajas-con-panel')

    @if ($this->conTarjetas())
        @php($d = $this->datosTarjetas())
        <div class="tq-g">
            @include('nucleo::filament.gerencia.estilos')
            @include('nucleo::filament.saldo.estilos')
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap">
                <span class="tq-g-et">Partidas de control · v{{ $d['arbol']->numero_version }} · {{ count($d['partidas']) }} partidas · mes a mes de {{ $d['anio'] }}</span>
                <button type="button" class="tq-g-chip" wire:click="verComo('arbol')">Ver el árbol</button>
            </div>
            @if ($d['partidas'] === [])
                <div class="tq-g-vacio">El árbol no tiene partidas activas.</div>
            @endif
            <div class="tq-g-tarjetas tres">
                @foreach ($d['partidas'] as $pt)
                    @include('nucleo::filament.saldo.tarjeta', ['t' => ['icono' => $pt['icono'], 'codigo' => $pt['codigo'], 'titulo' => $pt['nombre'],
                        'subtitulo' => count($pt['hijas']) > 0 ? count($pt['hijas']).(count($pt['hijas']) === 1 ? ' partida' : ' partidas').' · '.$pt['responsable'] : $pt['responsable'],
                        'presupuestado' => $pt['presupuestado'], 'gastado' => $pt['gastado'], 'clic' => "mountAction('partida', { id: {$pt['id']} })", 'clave' => 'pc-'.$pt['id']]])
                @endforeach
            </div>
        </div>
    @else
        <div @class(['tq-catalogos-detras' => $this->plantillasAbiertas])>
            {{ $this->table }}
        </div>
    @endif

    @if ($this->plantillasAbiertas)
        @include('nucleo::filament.plantillas.panel', [
            'tipo' => \App\Modules\Erp\Presupuestos\Plantillas\PlantillaArbol::CLAVE,
            'documentoId' => $this->arbolParaPlantillas(),
            'ofrecerUsar' => false,
            'alCerrar' => 'cerrarPlantillas',
        ])
    @endif

    <x-filament-actions::modals />
</div>
