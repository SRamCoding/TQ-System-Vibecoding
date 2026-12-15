{{-- La alarma «le pagas X %, cobraste Y %» (coral desde MV-194) o «sin valorizar al cliente» (gris). Nada si está terminado o anulado. --}}
@php $C = \App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos::class; @endphp
@if (! $e['vigente'])
@elseif ($e['cliente'] === null)
    <span class="tq-sc-suave" style="white-space: nowrap">sin valorizar al cliente</span>
@elseif ($e['alarma'])
    <span class="tq-sc-alarma" style="white-space: nowrap; font-weight: 600">le pagas {{ $C::pct($e['avance']) }}, cobraste {{ $C::pct($e['cliente']) }}</span>
@else
    <span class="tq-sc-suave" style="white-space: nowrap">le pagas {{ $C::pct($e['avance']) }}, cobraste {{ $C::pct($e['cliente']) }}</span>
@endif
