{{-- MV-144: una lección entera: causa, qué hacer, de dónde salió y su origen (MV-163: proyecto, oportunidad, licitación, orden, ticket o proveedor; se abre en otra pestaña). --}}
<div class="tq-g" style="gap: 14px">
    @include('nucleo::filament.gerencia.estilos')
    <span style="display: flex; gap: 8px; align-items: center"><span class="tq-g-etiqueta">{{ $l['causa_nombre'] }}</span><small style="color: var(--g-suave)">usada {{ $l['usada'] }} {{ $l['usada'] === 1 ? 'vez' : 'veces' }}</small></span>
    <div><span class="tq-g-et">Qué hacer la próxima vez</span><p style="margin: 4px 0 0; font-size: 15px">{{ $l['que_hacer'] }}</p></div>
    @if ($l['sobre'])<div><span class="tq-g-et">De dónde salió</span><p style="margin: 4px 0 0">{{ $l['sobre'] }}</p></div>@endif
    <div><span class="tq-g-et">Origen · {{ $l['origen_nombre'] }}</span><p style="margin: 4px 0 0">@if ($l['url'])<a href="{{ $l['url'] }}" target="_blank" style="color: var(--g-azul); font-weight: 600">{{ $l['codigo'] }} · {{ $l['proyecto'] }} ↗</a>@else<b>{{ $l['codigo'] }}</b>@endif<br><small style="color: var(--g-suave)">{{ $l['party'] ?? 'Sin ficha' }} · {{ $l['linea'] ?? 'Sin tipo de negocio' }} · {{ $l['entidad'] ?? '—' }}</small></p></div>
</div>
