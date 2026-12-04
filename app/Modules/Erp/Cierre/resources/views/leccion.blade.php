{{-- MV-144: una lección entera: causa, qué hacer, de dónde salió y su proyecto (que se abre en otra pestaña). --}}
<div class="tq-g" style="gap: 14px">
    @include('nucleo::filament.gerencia.estilos')
    <span style="display: flex; gap: 8px; align-items: center"><span class="tq-g-etiqueta">{{ $l['causa_nombre'] }}</span><small style="color: var(--g-suave)">usada {{ $l['usada'] }} {{ $l['usada'] === 1 ? 'vez' : 'veces' }}</small></span>
    <div><span class="tq-g-et">Qué hacer la próxima vez</span><p style="margin: 4px 0 0; font-size: 15px">{{ $l['que_hacer'] }}</p></div>
    @if ($l['sobre'])<div><span class="tq-g-et">De dónde salió</span><p style="margin: 4px 0 0">{{ $l['sobre'] }}</p></div>@endif
    <div><span class="tq-g-et">Proyecto de origen</span><p style="margin: 4px 0 0"><a href="/proyectos/{{ $l['proyecto_id'] }}" target="_blank" style="color: var(--g-azul); font-weight: 600">{{ $l['codigo'] }} · {{ $l['proyecto'] }} ↗</a><br><small style="color: var(--g-suave)">{{ $l['linea'] ?? 'Sin tipo de negocio' }} · {{ $l['entidad'] ?? '—' }}</small></p></div>
</div>
