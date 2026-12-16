{{-- MV-219: los botones de la página, a la derecha del buscador (trait FilaDeArranque). `$tqPagina`: la página, si no es `$this`. --}}
@php($tqBotones = ($tqPagina ?? $this)->accionesDeArranque())
@if ($tqBotones !== [])
    <div class="tq-arranque-botones">@foreach ($tqBotones as $tqBoton){{ $tqBoton }}@endforeach</div>
@endif
