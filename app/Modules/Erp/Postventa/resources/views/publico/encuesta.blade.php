{{-- Observación 10.4 (lienzo `postventa/Ticket.dc.html`, MV-111): la encuesta al cerrar el ticket. --}}
<h1>¿Cómo te atendimos?</h1>
<p>{{ $t->codigo }} · {{ \Illuminate\Support\Str::limit($t->equipo, 60) }}{{ $t->cerrado_por ? ' · atendido por '.$t->cerrado_por : '' }}</p>
@if ($enviado || $t->encuesta_at)
    <div class="ok">¡Gracias por responder! Tu opinión nos ayuda a mejorar.</div>
@else
    @if ($error)<div class="err">{{ $error }}</div>@endif
    <form method="post">
        @csrf
        <div style="display: flex; gap: .4rem; margin: 1rem 0" x-data>
            @for ($i = 1; $i <= 5; $i++)
                <label style="margin: 0; flex: 1; text-align: center; font-size: 1.6rem; cursor: pointer"><input type="radio" name="nota" value="{{ $i }}" required style="display: block; width: auto; margin: 0 auto .2rem">{{ str_repeat('★', $i) }}</label>
            @endfor
        </div>
        <label for="comentario">Comentario (opcional)</label><textarea id="comentario" name="comentario" rows="3" maxlength="500"></textarea>
        <button type="submit">Enviar</button>
    </form>
@endif
