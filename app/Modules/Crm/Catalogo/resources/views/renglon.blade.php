{{-- Observación 22.1 (MV-193): un ítem en renglón: descripción; marca y modelo · subfamilia · código; precio y desde cuándo; margen; aviso. Abre su ficha. --}}
@php($aviso = \App\Modules\Crm\Catalogo\Services\TableroCatalogo::avisoDe($i))
<a class="tq-cat-reng" href="{{ \App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\Pages\VerProducto::getUrl(['record' => $i['id']]) }}" wire:key="reng-{{ $i['id'] }}">
    <span style="min-width: 0">
        <span class="desc">{{ $i['descripcion'] }}</span>
        <span class="det">{{ implode(' · ', array_filter([$i['marca'], $conFamilia ?? false ? $i['ruta'] : $i['sub'], $i['codigo']])) }}</span>
    </span>
    <span class="der">
        @if ($i['sin_precio'])
            <span class="tq-cat-coral" style="font-weight: 500">sin precio</span>
        @else
            <span>S/ {{ number_format((float) $i['precio'], 2) }}</span>
            <span @class(['edad', 'vieja' => $i['viejo']])>{{ \App\Modules\Crm\Catalogo\Services\TableroCatalogo::hace($i['dias']) }}</span>
        @endif
    </span>
    <span class="der">{{ $i['margen'] === null ? '—' : $i['margen'].' %' }}</span>
    <span class="aviso tq-cat-{{ $aviso['tono'] }}">{{ $aviso['texto'] }}</span>
</a>
