{{--
    Observación 23.7 (MV-206): el primer filtro de las dos portadas, Proyecto (uno a la vez, con «Gasto directo»: lo que
    no es de un proyecto). Recibe `$proyectos` (clave, código, nombre, cantidad) y marca el elegido en `$this->proyecto`;
    los proyectos sin nada con los demás filtros no salen (salvo el elegido y «Gasto directo»).
--}}
<div>
    <h3>Proyecto</h3>
    <div style="display: flex; flex-direction: column; gap: 0.1rem">
        @foreach ($proyectos as $p)
            @continue($p['cantidad'] === 0 && $this->proyecto !== $p['clave'] && $p['clave'] !== 'directo' && ($p['porPedir'] ?? 0) === 0)
            <button type="button" class="tq-ab-proy" aria-pressed="{{ $this->proyecto === $p['clave'] ? 'true' : 'false' }}" wire:click="elegirProyecto('{{ $p['clave'] }}')" data-proyecto="{{ $p['clave'] }}">
                <span class="tq-ab-anillo"></span>
                <span style="min-width: 0; flex: 1">{{ $p['codigo'] }}@if ($p['nombre'] !== '')<small>{{ \Illuminate\Support\Str::limit($p['nombre'], 48) }}</small>@endif @if (($p['porPedir'] ?? 0) > 0)<small style="color: var(--ab-ambar)">{{ $p['porPedir'] }} por pedir</small>@endif</span>
                <span class="tq-ab-suave" style="font-size: 0.75rem; font-variant-numeric: tabular-nums">{{ $p['cantidad'] }}</span>
            </button>
        @endforeach
    </div>
</div>
