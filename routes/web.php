<?php

declare(strict_types=1);
use App\Modules\Crm\Campanias\Models\Campania;
use App\Modules\Crm\Campanias\Services\CampaniasService;
use App\Modules\Crm\Campanias\Services\LeadsService;
use App\Modules\Erp\Almacen\Filament\Pages\SeriesAlmacen;
use App\Modules\Erp\Compras\Services\SolicitudesOfertaService;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Postventa\Services\ServicioService;
use App\Modules\Nucleo\Navegacion\Proceso;
use App\Modules\Nucleo\Services\AsistenteService;
use App\Modules\Nucleo\Services\NavegacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// La interfaz es el panel de Filament en «/» (App\Providers\Filament\AppPanelProvider).

// MVP rápido (ficha op-asistente): la conversación del asistente de ayuda y la confirmación de su ticket.
Route::middleware(['web', 'auth'])->prefix('asistente')->group(function (): void {
    Route::post('chat', function (Request $r) {
        $datos = $r->validate(['pregunta' => 'required|string|max:500', 'pantalla' => 'required|string|max:200']);

        return response()->json(app(AsistenteService::class)->responder($r->user(), $datos['pregunta'], $datos['pantalla']));
    })->name('asistente.chat');
    Route::post('ticket', function (Request $r) {
        $datos = $r->validate(['resumen' => 'required|string|max:300', 'pantalla' => 'required|string|max:200', 'conversacion' => 'nullable|string|max:5000']);

        return response()->json(['codigo' => app(AsistenteService::class)->abrirTicket($r->user(), $datos['resumen'], $datos['pantalla'], (string) ($datos['conversacion'] ?? ''))]);
    })->name('asistente.ticket');
});

// MV-021: Comprobantes se partió; los enlaces viejos van a las facturas emitidas.
Route::middleware(['web'])->get('comprobantes', fn () => redirect('/facturas-emitidas'));

// MV-035: el orden de las cajas de un proceso, por persona (lista vacía: el orden original).
Route::middleware(['web', 'auth'])->post('procesos/{proceso}/orden', function (Request $r, string $proceso) {
    app(NavegacionService::class)->ordenar($r->user(), Proceso::from($proceso), (array) $r->input('claves', []));

    return response()->noContent();
});

// Observación 7.6 (ficha t1-campanias): el formulario público de cada campaña (sin sesión). Atajo del MVP: contra envíos
// repetidos, solo un límite por dirección (5 por 10 minutos) y un campo trampa.
Route::middleware(['web', 'throttle:5,10'])->match(['get', 'post'], 'c/{token}', function (Request $r, string $token) {
    $campania = Campania::query()->where('token', $token)->where('es_activa', true)->firstOrFail();
    $enviado = false;

    if ($r->isMethod('post')) {
        $d = $r->validate(['nombre' => 'required|string|max:150', 'organizacion' => 'nullable|string|max:200', 'telefono' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:150', 'necesita' => 'nullable|string|max:1000', 'sitio' => 'nullable|max:0']);
        app(CampaniasService::class)->recibirFormulario($token, $d['nombre'], $d['organizacion'] ?? null, $d['telefono'] ?? null, $d['correo'] ?? null, $d['necesita'] ?? null);
        $enviado = true;
    }

    return view('campanias::formulario', ['campania' => $campania, 'enviado' => $enviado]);
})->name('campania.formulario');

// Observación 9.3 (ficha t1-campanias): la entrada de leads desde la landing de Techquk (docs/vibe/conectar-landing.md).
// Sin sesión ni CSRF (llega de otro sitio): la protegen la clave compartida, la casilla trampa oculta y el límite de
// envíos por minuto y dirección. Lo rechazado no crea nada. Punto de extensión: los formularios de anuncios de Meta y
// TikTok pueden llegar aquí con su `utm_source`.
Route::post('entrada/leads', function (Request $r) {
    $clave = (string) config('services.entrada_leads.clave');
    $enviada = (string) ($r->header('X-Techquk-Clave') ?? $r->input('clave', ''));
    $responder = fn (int $codigo, string $mensaje) => $r->expectsJson() || ! $r->filled('volver')
        ? response()->json(['ok' => $codigo === 201, 'mensaje' => $mensaje], $codigo)
        : redirect()->away($r->input('volver').(str_contains((string) $r->input('volver'), '?') ? '&' : '?').($codigo === 201 ? 'enviado=1' : 'error=1'));

    if ($clave === '' || ! hash_equals($clave, $enviada)) {
        return $responder(403, 'Clave incorrecta.');
    }

    // La casilla trampa: oculta para las personas; un robot la llena.
    if (trim((string) $r->input('sitio_web', '')) !== '') {
        return $responder(422, 'No se pudo registrar.');
    }

    $v = validator($r->all(), [
        'nombre' => 'required|string|max:150', 'organizacion' => 'nullable|string|max:200', 'telefono' => 'nullable|string|max:30',
        'correo' => 'nullable|email|max:150', 'mensaje' => 'nullable|string|max:2000', 'cargo' => 'nullable|string|max:120', 'ruc' => 'nullable|digits:11',
        'volver' => 'nullable|url|max:500',
    ]);

    if ($v->fails() || (! $r->filled('telefono') && ! $r->filled('correo'))) {
        return $responder(422, $v->fails() ? $v->errors()->first() : 'Falta un teléfono o un correo.');
    }

    $lead = app(LeadsService::class)->recibirDeLaWeb($v->validated(), $r->input('utm_source'), $r->input('campania') ?? $r->input('utm_campaign'));

    return $responder(201, 'Gracias, te contactaremos pronto. (lead '.$lead->id.')');
})->middleware('throttle:entrada-leads')->name('entrada.leads');

// Observación 9.3: una página de prueba que envía un formulario de ejemplo a la entrada, como lo haría la landing.
Route::middleware(['web'])->get('entrada/prueba', fn (Request $r) => $r->user() === null ? redirect('/login') : view('campanias::entrada-prueba', [
    'clave' => (string) config('services.entrada_leads.clave'), 'enviado' => $r->boolean('enviado'), 'error' => $r->boolean('error'),
]))->name('entrada.prueba');

// Observación 10.2 (ficha t3-compras, MV-109): la solicitud de oferta que llena el proveedor con su enlace único, sin
// cuenta. Solo deja llenar esa solicitud (vence con el plazo y tiene límite de envíos); nada más del sistema es visible.
Route::middleware(['web', 'throttle:20,10'])->match(['get', 'post'], 'oferta/{token}', function (Request $r, string $token) {
    $s = app(SolicitudesOfertaService::class);

    try {
        $f = $s->formulario($token);
    } catch (RuntimeException) {
        abort(404);
    }

    $error = null;
    $enviado = false;

    if ($r->isMethod('post')) {
        $d = $r->validate(['precio' => 'array', 'precio.*' => 'nullable|string|max:20', 'plazo' => 'required|integer|min:0|max:365',
            'condiciones' => 'required|string|max:300', 'pdf' => 'nullable|file|mimes:pdf|max:5120', 'sitio' => 'nullable|max:0']);

        try {
            $s->responder($token, (array) ($d['precio'] ?? []), (int) $d['plazo'], $d['condiciones'], $r->file('pdf'));
            $enviado = true;
            $f = $s->formulario($token);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    return view('compras::oferta', $f + ['enviado' => $enviado, 'error' => $error]);
})->name('oferta.proveedor');

// Observación 10.3 (ficha t5-finanzas, MV-110): el estado de cuenta de un cliente en PDF.
Route::middleware(['web', 'auth'])->get('estado-cuenta/{ruc}', function (Request $r, string $ruc) {
    abort_unless($r->user()?->can(FinanzasService::PERMISO_VER), 403);

    try {
        $pdf = app(CobranzaService::class)->estadoDeCuentaPdf($ruc);
    } catch (RuntimeException) {
        abort(404);
    }

    return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="estado-de-cuenta-'.$ruc.'.pdf"']);
})->name('finanzas.estado-cuenta');

// Observación 10.4 (ficha t6-postventa, MV-111): las páginas públicas de soporte (sin sesión, con límite por dirección y
// casilla trampa) y lo que se descarga con sesión.
$publica = fn (string $titulo, string $vista, array $datos) => view('postventa::publico.base', ['titulo' => $titulo, 'contenido' => view($vista, $datos)->render()]);
$reporte = function (Request $r, int $serieId, string $origen): array {
    if (trim((string) $r->input('sitio', '')) !== '') {
        return [null, 'No se pudo registrar.'];
    }

    $d = $r->validate(['nombre' => 'required|string|max:100', 'telefono' => 'required|string|max:20', 'que' => 'required|string|max:500', 'foto' => 'nullable|image|max:8192']);

    try {
        return [app(ServicioService::class)->reportar($serieId, $d['nombre'], $d['telefono'], $d['que'], $r->file('foto'), $origen), null];
    } catch (RuntimeException $e) {
        return [null, $e->getMessage()];
    }
};

// El QR de cada equipo: el técnico con sesión ve su historia; cualquiera puede reportar una falla (sin ver datos del cliente).
Route::middleware(['web', 'throttle:10,10'])->match(['get', 'post'], 'e/{qr}', function (Request $r, string $qr) use ($publica, $reporte) {
    $s = DB::table('series as s')->join('productos as p', 'p.id', '=', 's.producto_id')->where('s.qr', $qr)->first(['s.id', 's.serie', 'p.descripcion']) ?? abort(404);

    if ($r->isMethod('get') && $r->user()?->can(PostventaService::PERMISO_VER)) {
        return redirect(SeriesAlmacen::getUrl(['s' => $s->serie]));
    }

    [$enviado, $error] = $r->isMethod('post') ? $reporte($r, (int) $s->id, 'qr') : [null, null];

    return $publica('Reportar una falla', 'postventa::publico.equipo', ['s' => $s, 'enviado' => $enviado, 'error' => $error, 'accion' => url('/e/'.$qr)]);
})->name('postventa.qr');

Route::middleware(['web', 'throttle:20,10'])->match(['get', 'post'], 'portal/{token}', function (Request $r, string $token) use ($publica, $reporte) {
    try {
        $d = app(ServicioService::class)->portal($token);
    } catch (RuntimeException) {
        abort(404);
    }

    [$enviado, $error] = [null, null];

    if ($r->isMethod('post')) {
        $serie = (int) $r->input('serie');
        abort_unless(in_array($serie, array_map(fn ($s) => (int) $s->id, $d['series']), true), 403);
        [$enviado, $error] = $reporte($r, $serie, 'portal');
        $d = app(ServicioService::class)->portal($token);
    }

    return $publica('Portal de soporte', 'postventa::publico.portal', ['d' => $d, 'token' => $token, 'enviado' => $enviado, 'error' => $error]);
})->name('postventa.portal');

Route::middleware(['web', 'throttle:20,10'])->get('portal/{token}/informe/{visita}', function (string $token, int $visita) {
    try {
        $d = app(ServicioService::class)->portal($token);
    } catch (RuntimeException) {
        abort(404);
    }

    abort_unless(in_array($visita, array_map(fn ($i) => (int) $i->id, $d['informes']), true), 404);

    return response(app(CampoService::class)->informePdf($visita), 200, ['Content-Type' => 'application/pdf']);
});

Route::middleware(['web', 'throttle:10,10'])->match(['get', 'post'], 'encuesta/{token}', function (Request $r, string $token) use ($publica) {
    $t = DB::table('tickets_postventa')->where('encuesta_token', $token)->first() ?? abort(404);
    [$enviado, $error] = [false, null];

    if ($r->isMethod('post')) {
        try {
            app(ServicioService::class)->responderEncuesta($token, (int) $r->input('nota'), $r->input('comentario'));
            $enviado = true;
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    return $publica('Encuesta', 'postventa::publico.encuesta', ['t' => $t, 'enviado' => $enviado, 'error' => $error]);
})->name('postventa.encuesta');

Route::middleware(['web', 'auth'])->prefix('postventa')->group(function (): void {
    Route::get('informe/{visita}', function (Request $r, int $visita) {
        abort_unless($r->user()?->can(PostventaService::PERMISO_VER), 403);

        return response(app(CampoService::class)->informePdf($visita), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="informe-'.$visita.'.pdf"']);
    })->name('postventa.informe');
    Route::get('etiquetas/{proyecto}', function (Request $r, int $proyecto) {
        abort_unless($r->user()?->can(PostventaService::PERMISO_VER), 403);

        return view('postventa::etiquetas', ['proyecto' => DB::table('proyectos')->where('id', $proyecto)->first() ?? abort(404),
            'etiquetas' => app(ServicioService::class)->etiquetas($proyecto)]);
    })->name('postventa.etiquetas');
});
