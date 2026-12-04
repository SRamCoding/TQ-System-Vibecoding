{{--
    MV-144: el aviso de lo aprendido arriba de una cotización o un presupuesto: borde dorado y foco (un brillo suave
    al aparecer). La lección más útil en una frase; «Ver» las abre todas; «No aplica» descarta la de arriba.
--}}
<div>
    @if ($lecciones !== [])
        @php($primera = $lecciones[0])
        <section class="tq-al" role="note" aria-label="Lo aprendido en obras parecidas" tabindex="-1" x-data x-init="$nextTick(() => $el.focus({ preventScroll: true }))">
            <style>
                .tq-al { --al-oro: #E3A920; --al-sup: var(--tq-superficie-elevada, #fff); --al-suave: var(--tq-texto-suave, #716B62); --al-borde: var(--tq-borde, #E8E3D9);
                    margin: 0 0 16px; border: 2px solid var(--al-oro); border-radius: 14px; background: var(--al-sup); padding: 14px 16px; display: flex; flex-direction: column; gap: 8px;
                    box-shadow: 0 0 0 4px color-mix(in oklab, var(--al-oro) 18%, transparent); animation: tq-al-brilla 1.6s ease-out 1; outline: none; }
                .dark .tq-al { --al-oro: #F2C14E; --al-sup: #2E2B26; --al-suave: #ABA59B; --al-borde: #46413A; }
                @keyframes tq-al-brilla { 0% { box-shadow: 0 0 0 12px color-mix(in oklab, var(--al-oro) 30%, transparent); } }
                .tq-al-cab { display: flex; align-items: center; gap: 10px; }
                .tq-al-cab svg { width: 22px; height: 22px; color: var(--al-oro); flex: none; }
                .tq-al-cab b { font-size: 15px; }
                .tq-al p { margin: 0; }
                .tq-al small { color: var(--al-suave); font-size: 12px; }
                .tq-al-botones { display: flex; gap: 8px; flex-wrap: wrap; }
                .tq-al-botones button { border-radius: 9px; padding: 6px 14px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid var(--al-borde); background: none; color: inherit; }
                .tq-al-botones button.prim { background: var(--al-oro); border-color: var(--al-oro); color: #3B2A00; }
                .tq-al-lista { display: flex; flex-direction: column; gap: 10px; border-top: 1px solid var(--al-borde); padding-top: 10px; }
                .tq-al-lista > div { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
                @media (prefers-reduced-motion: reduce) { .tq-al { animation: none; } }
            </style>
            <div class="tq-al-cab"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2V17h5v-1.1c0-.8.4-1.5 1-2A6 6 0 0 0 12 3Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <b>Lo aprendido en {{ count($lecciones) }} {{ count($lecciones) === 1 ? 'obra parecida' : 'obras parecidas' }}</b></div>
            <p><b>{{ $primera['titulo'] }}:</b> {{ $primera['que_hacer'] }}</p>
            <small>{{ $primera['codigo'] }} · {{ $primera['causa_nombre'] }} · {{ $primera['origen'] === 'ia' ? 'sugerida por la IA' : 'parecida' }}: {{ $primera['motivo'] }}</small>
            @if ($abierto)
                <div class="tq-al-lista">
                    @foreach ($lecciones as $l)
                        <div wire:key="al-{{ $l['sugerencia_id'] }}"><span><b>{{ $l['titulo'] }}</b> <small>· {{ $l['causa_nombre'] }} · usada {{ $l['usada'] }} {{ $l['usada'] === 1 ? 'vez' : 'veces' }}</small><br>{{ $l['que_hacer'] }}<br>
                            <small><a href="/proyectos/{{ $l['proyecto_id'] }}" target="_blank" style="color: inherit; text-decoration: underline">{{ $l['codigo'] }} · {{ \Illuminate\Support\Str::limit($l['proyecto'], 44) }} ↗</a> · {{ $l['origen'] === 'ia' ? 'sugerida por la IA' : 'parecida' }}: {{ $l['motivo'] }}</small></span>
                            <span class="tq-al-botones"><button type="button" wire:click="noAplica({{ $l['sugerencia_id'] }})">No aplica</button></span></div>
                    @endforeach
                </div>
            @else
                <div class="tq-al-botones"><button type="button" class="prim" wire:click="ver">Ver</button><button type="button" wire:click="noAplica({{ $primera['sugerencia_id'] }})">No aplica</button></div>
            @endif
        </section>
    @endif
</div>
