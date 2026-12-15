{{--
    Observación 22.2 (MV-194): la barra del dinero de un subcontrato en capas, no en tramos pegados. Atrás, hasta lo
    presentado (pagado + por pagar + por aprobar); encima, el turquesa oscuro hasta lo aprobado; encima de todo, el
    turquesa claro de lo pagado. Así «por aprobar» es lo que asoma detrás. Mismo cálculo que el recuadro «PAGADO».
--}}
@php $C = \App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos::class; @endphp
<span class="tq-sc-capas" @if ($grande ?? false) data-alto="grande" @endif role="img"
    aria-label="Pagado {{ $C::pct($e['pagado_pct']) }}, aprobado hasta {{ $C::pct($e['hasta_aprobado_pct']) }}, presentado hasta {{ $C::pct($e['hasta_presentado_pct']) }} del monto">
    <i data-capa="presentado" style="width: {{ min(100, (float) $e['hasta_presentado_pct']) }}%"></i>
    <i data-capa="aprobado" style="width: {{ min(100, (float) $e['hasta_aprobado_pct']) }}%"></i>
    <i data-capa="pagado" style="width: {{ min(100, (float) $e['pagado_pct']) }}%"></i>
</span>
