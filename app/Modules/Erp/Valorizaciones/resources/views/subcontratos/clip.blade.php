{{-- Observación 22.2 (MV-194): el gancho de la hoja engrapada y la etiqueta «Depende de CONTR-… ›», que abre la hoja de ese contrato. --}}
@if ($e['contrato'] !== null)
    <span class="tq-sc-clip">
        <svg width="{{ ($grande ?? false) ? 24 : 22 }}" height="{{ ($grande ?? false) ? 40 : 36 }}" viewBox="0 0 30 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M10 40V10a5 5 0 0 1 10 0v26a8 8 0 0 1-16 0V14" /></svg>
        <a class="tq-sc-depende" href="{{ url('/contratos/'.$e['contrato_id']) }}" x-on:click.stop title="Abrir la hoja de {{ $e['contrato'] }}">Depende de <b>{{ $e['contrato'] }}</b>@if ($grande ?? false) · {{ \Illuminate\Support\Str::limit((string) $e['contrato_objeto'], 70) }}@endif ›</a>
    </span>
@endif
