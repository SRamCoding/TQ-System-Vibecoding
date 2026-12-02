{{-- Observación 10.4 (MV-111): lo que ve quien escanea el QR de un equipo sin sesión: solo el equipo y el formulario. --}}
<h1>Reportar una falla</h1>
<p>{{ $s->descripcion }} · serie <b>{{ $s->serie }}</b></p>
<div class="caja">@include('postventa::publico.reportar', ['accion' => $accion])</div>
