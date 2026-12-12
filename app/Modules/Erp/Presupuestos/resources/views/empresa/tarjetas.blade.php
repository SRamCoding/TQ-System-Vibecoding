{{--
    Observación 21.8 (MV-185): cada tarjeta es la de saldo del núcleo (ícono, rubro, sede, % usado y lo que queda).
    Observación 16.2.4 (MV-143): el presupuesto de la empresa en tarjetas. Arriba: presupuesto del año, gastado a la
    fecha (contra lo esperado), el mes actual y los rubros pasados. Chips por ciudad y «Pasados». Una tarjeta por rubro
    y sede: etiqueta con el % usado (coral si pasó el 100 %, ámbar desde el 95 %), barra y «S/ gastado de S/
    presupuestado». Clic: su panel.
--}}
@php
    $s = fn ($v) => 'S/ '.number_format((float) $v, 2);
    $k = fn ($v) => 'S/ '.((float) $v >= 1e6 ? number_format((float) $v / 1e6, 2).' M' : ((float) $v >= 1000 ? number_format((float) $v / 1000, 1).' k' : number_format((float) $v, 0)));
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];
    $pctG = (float) $anual > 0 ? (float) $gastado / (float) $anual * 100 : 0;
    $pctE = (float) $anual > 0 ? (float) $esperado / (float) $anual * 100 : 0;
    $pctM = (float) $mesPres > 0 ? (float) $mesGasto / (float) $mesPres * 100 : 0;
@endphp
<div class="tq-g">
    @include('nucleo::filament.gerencia.estilos')
    {{-- MV-173: toda cifra se presiona y abre su «De dónde sale»; «Rubros pasados» filtra desde su «Ver en la lista». --}}
    <div class="tq-g-cifras">
        <button type="button" class="tq-g-cifra" wire:click="mountAction('deDondeSale', { clave: 'anual' })"><span>Presupuesto del año</span><b>{{ $k($anual) }}</b><small>{{ $presupuesto?->estado === 'aprobado' ? 'aprobado' : 'en borrador' }} · {{ count($todas) }} rubros</small></button>
        <button type="button" class="tq-g-cifra" data-tono="{{ $pctG > $pctE ? 'ambar' : '' }}" wire:click="mountAction('deDondeSale', { clave: 'gastado' })"><span>Gastado a la fecha</span><b>{{ $k($gastado) }}</b>
            <span class="tq-g-fina"><span style="width: {{ min(100, $pctG) }}%"></span></span><small>{{ number_format($pctG, 0) }} % · lo esperado {{ number_format($pctE, 0) }} %</small></button>
        <button type="button" class="tq-g-cifra" data-tono="{{ $pctM > 100 ? 'coral' : ($pctM >= 95 ? 'ambar' : '') }}" wire:click="mountAction('deDondeSale', { clave: 'mes' })"><span>{{ ucfirst($meses[$mes - 1]) }}</span><b>{{ $k($mesGasto) }}</b>
            <span class="tq-g-fina"><span style="width: {{ min(100, $pctM) }}%"></span></span><small>de {{ $k($mesPres) }} presupuestado</small></button>
        <button type="button" class="tq-g-cifra" data-tono="{{ $pasados > 0 ? 'coral' : '' }}" wire:click="mountAction('deDondeSale', { clave: 'pasados' })"><span>Rubros pasados</span><b>{{ $pasados }}</b><small>{{ $pasados === 1 ? 'gastó más que su presupuesto' : 'gastaron más que su presupuesto' }}</small></button>
    </div>
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap">
        <div class="tq-g-chips" role="group" aria-label="Sede">
            <button type="button" class="tq-g-chip" wire:click="elegirChip('')" aria-pressed="{{ $chip === '' ? 'true' : 'false' }}">Todas <em>· {{ count($todas) }}</em></button>
            @foreach ($ciudades as $c)
                <button type="button" class="tq-g-chip" wire:click="elegirChip(@js($c))" aria-pressed="{{ $chip === $c ? 'true' : 'false' }}">{{ $c }} <em>· {{ count(array_filter($todas, fn ($l) => $l['ciudad'] === $c)) }}</em></button>
            @endforeach
            <span class="tq-g-sep" aria-hidden="true"></span>
            <button type="button" class="tq-g-chip" data-tono="coral" wire:click="elegirChip('pasados')" aria-pressed="{{ $chip === 'pasados' ? 'true' : 'false' }}">Pasados <em>· {{ $pasados }}</em></button>
        </div>
        <button type="button" class="tq-g-chip" wire:click="verComo('grilla')">Ver como grilla de 12 meses</button>
    </div>
    @if ($lineas === [])
        <div class="tq-g-vacio">{{ $todas === [] ? 'Sin presupuesto para este año.' : 'Ningún rubro con ese filtro.' }}</div>
    @endif
    {{-- Observación 21.8 (MV-185): tarjetas centradas, sin barra (la de saldo del núcleo). --}}
    @include('nucleo::filament.saldo.estilos')
    <div class="tq-g-tarjetas tres">
        @foreach ($lineas as $l)
            @include('nucleo::filament.saldo.tarjeta', ['t' => ['icono' => $l['icono'], 'titulo' => $l['rubro'], 'subtitulo' => $l['sede'].($l['ciudad'] !== 'Empresa' && ! str_contains($l['sede'], $l['ciudad']) ? ' · '.$l['ciudad'] : ''),
                'presupuestado' => $l['presupuestado'], 'gastado' => $l['gastado'], 'clic' => "mountAction('linea', { id: {$l['id']} })", 'clave' => 'l-'.$l['id']]])
        @endforeach
    </div>
    {{-- En una página con tabla, Filament dibuja las ventanas de las acciones junto a la tabla; sin la tabla, aquí. --}}
    <x-filament-actions::modals />
</div>
