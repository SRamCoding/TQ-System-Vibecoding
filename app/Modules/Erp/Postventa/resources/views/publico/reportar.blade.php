{{-- El formulario «Reportar una falla» (desde el QR del equipo o el portal). --}}
@if ($enviado)
    <div class="ok">Recibimos tu reporte: ticket <b>{{ $enviado }}</b>. Te llamaremos al teléfono que dejaste.</div>
@else
    @if ($error)<div class="err">{{ $error }}</div>@endif
    <form method="post" enctype="multipart/form-data" action="{{ $accion }}">
        @csrf
        @isset($series)
            <label for="serie">Equipo</label>
            <select id="serie" name="serie" required style="width: 100%; border: 1px solid var(--borde); border-radius: 10px; padding: .65rem; background: var(--caja); color: inherit">
                @foreach ($series as $s)<option value="{{ $s->id }}">{{ $s->descripcion }} · {{ $s->serie }}{{ $s->instalada_en ? ' · '.$s->instalada_en : '' }}</option>@endforeach
            </select>
        @endisset
        <label for="nombre">Tu nombre</label><input id="nombre" name="nombre" required maxlength="100" value="{{ old('nombre') }}">
        <label for="telefono">Teléfono</label><input id="telefono" name="telefono" required maxlength="20" inputmode="tel" value="{{ old('telefono') }}">
        <label for="que">¿Qué pasa?</label><textarea id="que" name="que" rows="3" required maxlength="500">{{ old('que') }}</textarea>
        <label for="foto">Foto (opcional)</label><input id="foto" type="file" name="foto" accept="image/*" capture="environment">
        <input class="trampa" name="sitio" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button type="submit">Reportar la falla</button>
    </form>
@endif
