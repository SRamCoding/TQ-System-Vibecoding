{{-- Observación 18.2 (MV-156): en Pagos del mes, la foto chica del trabajador, su nombre y debajo sus horas tareadas. --}}
@php($r = $getRecord())
<div style="display: flex; align-items: center; gap: 0.65rem; padding: 0.35rem 0.75rem">
    @include('personal::avatar', ['a' => $r['avatar'], 'tam' => 32])
    <div><div style="font-weight: 600">{{ $r['nombres'] }}</div><div style="font-size: 0.8rem; color: var(--tq-texto-suave, var(--gray-500))">{{ rtrim(rtrim((string) $r['horas_tareadas'], '0'), '.') ?: '0' }} h tareadas</div></div>
</div>
