{{-- MV-219: el encabezado de una portada o lista: solo el título (dentro de un proceso, ni eso); los botones van en la fila del buscador. --}}
<header class="fi-header">@if (filled($titulo))<div><h1 class="fi-header-heading">{{ $titulo }}</h1></div>@endif</header>
