<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal;

use App\Modules\Erp\Personal\Buscador\BuscablesPersonal;
use App\Modules\Erp\Personal\Filament\Pages\Asignacion;
use App\Modules\Erp\Personal\Filament\Pages\TareoSemanal;
use App\Modules\Erp\Personal\Mien\PendientesPersonal;
use App\Modules\Erp\Personal\Models\TareoLinea;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/** MVP rápido (ficha t4-personal-tareo): personal, asignación y tareo (flujo 3). */
final class PersonalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Asignacion::class, TareoSemanal::class, Filament\Pages\Personas::class, Filament\Pages\Vacantes::class, Filament\Pages\Planilla::class]);
    }

    public function boot(): void
    {
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesPersonal::declarar($this->app->make(RegistroBuscador::class));
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesPersonal::declarar($this->app->make(RegistroPendientesMien::class));
        Relation::morphMap(['tareo_linea' => TareoLinea::class, 'colaborador' => Models\Colaborador::class, 'tareo' => Models\Tareo::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'personal');
        // MV-067: la foto de perfil de un colaborador, solo con sesión y con permiso de ver personal.
        // MV-168: las direcciones de antes llevan a las cajas nuevas, con lo que traían (periodo, ficha).
        Route::middleware(['web', 'auth'])->get('fichas-laborales', fn () => redirect('/personal'.(request()->getQueryString() ? '?'.request()->getQueryString() : '')));
        Route::middleware(['web', 'auth'])->get('planilla', fn () => redirect('/remuneraciones'.(request()->getQueryString() ? '?'.request()->getQueryString() : '')));
        Route::middleware(['web', 'auth'])->get('personal/fotos/{colaborador}', function (int $colaborador) {
            abort_unless(auth()->user()?->can(PersonalService::PERMISO_VER), 403);
            $ruta = DB::table('colaboradores')->where('id', $colaborador)->value('foto_ruta');
            abort_if($ruta === null || ! Storage::disk(PersonalService::DISCO_FOTOS)->exists($ruta), 404);

            return Storage::disk(PersonalService::DISCO_FOTOS)->response($ruta, null, ['Cache-Control' => 'private, max-age=86400']);
        })->whereNumber('colaborador');
        // MV-116: la hoja de personal clave (PDF) y el CV de una persona o de un candidato, solo con sesión y permiso.
        Route::middleware(['web', 'auth'])->get('personal/hoja/{colaborador}', function (int $colaborador) {
            abort_unless(auth()->user()?->can(PersonalService::PERMISO_VER), 403);
            $nombre = DB::table('colaboradores')->where('id', $colaborador)->value('nombres') ?? abort(404);

            return response(app(Services\PersonalClaveService::class)->hoja($colaborador), 200, ['Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="hoja-personal-clave-'.Str::slug($nombre).'.pdf"']);
        })->whereNumber('colaborador');
        // MV-124: la boleta de un mes en PDF, solo con el permiso de planilla (se abre dentro de la ficha laboral).
        Route::middleware(['web', 'auth'])->get('personal/boleta/{linea}', function (int $linea) {
            abort_unless(PersonasService::puedeVerPagos(), 403);

            return response(app(PersonasService::class)->boletaPdf($linea), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="boleta-'.$linea.'.pdf"']);
        })->whereNumber('linea');
        Route::middleware(['web', 'auth'])->get('personal/cv/{tabla}/{id}', function (string $tabla, int $id) {
            abort_unless(auth()->user()?->can(PersonalService::PERMISO_VER), 403);
            $ruta = DB::table($tabla)->where('id', $id)->value('cv_ruta');
            abort_if($ruta === null || ! Storage::disk(PersonasService::DISCO_CV)->exists($ruta), 404);

            return Storage::disk(PersonasService::DISCO_CV)->response($ruta);
        })->whereIn('tabla', ['colaboradores', 'candidatos'])->whereNumber('id');
        // MV-116: a RRHH (quien contrata), las habilitaciones incompletas o vencidas de la gente activa.
        $this->app->make(RegistroPendientesMien::class)->registrar('personas', function (User $u): array {
            if (! $u->can(PersonasService::PERMISO_PLANILLA)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $items = array_map(fn (array $c): array => ['texto' => "{$c['nombres']}: habilitación incompleta", 'nota' => 'falta '.implode(', ', $c['faltan']),
                'url' => Filament\Pages\Personas::getUrl(), 'tono' => 'danger'], app(PersonasService::class)->habilitacionesIncompletas());

            return ['cantidad' => count($items), 'texto' => count($items) === 1 ? 'habilitación incompleta' : 'habilitaciones incompletas', 'grupos' => [['titulo' => 'Habilitación incompleta', 'items' => $items]]];
        }, 'Recursos humanos', 'Quien lleva la planilla (erp.personal.planilla)', 'heroicon-o-identification');
        $p = $this->app->make(RegistroPermisos::class);
        $p->declarar(PersonalService::PERMISO_VER, 'Ver personal, asignación y tareo');
        $p->declarar(PersonalService::PERMISO_TAREAR, 'Asignar personas y registrar horas');
        $p->declarar(PersonalService::PERMISO_CERRAR, 'Cerrar la semana de tareo');
        $p->declarar(PersonasService::PERMISO_AUTORIZAR, 'Autorizar con motivo el tareo de quien tiene la habilitación vencida');
        $p->declarar(PersonasService::PERMISO_PLANILLA, 'Calcular y cerrar la planilla, contratar y registrar salidas');
        $m = $this->app->make(RegistroModulos::class);
        // Personal asignado y tareo en una sola caja con dos pestañas: el plan (quién va a qué proyecto) y lo real (sus
        // horas). Cada pestaña conserva su pantalla y sus permisos; el cierre del tareo sigue siendo solo de quien cierra.
        $m->registrar(new CajaModulo('asignacion', 'Personal en proyectos', '/asignacion', permiso: PersonalService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-user-group',
            descripcion: 'Quién está en qué proyecto, con qué dedicación y cuántas horas trabajó de verdad', preguntas: ['¿Quién está sobreasignado?', '¿Quién trabajó más o menos de lo asignado?', '¿Cuántas horas se trabajaron esta semana?']));
        // Observación 19.2 (MV-168): «Fichas laborales» se parte en dos cajas, Personal y Remuneraciones (esta, solo con el
        // permiso de planilla). Las direcciones de antes redirigen.
        $m->registrar(new CajaModulo('personal', 'Personal', '/personal', permiso: PersonalService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-identification', descripcion: 'Cada persona con su habilitación, dónde está hoy y su ficha laboral', preguntas: ['¿A quién se le vence el SCTR?', '¿Quién tiene la certificación que pide la convocatoria?']));
        $m->registrar(new CajaModulo('remuneraciones', 'Remuneraciones', '/remuneraciones', permiso: PersonasService::PERMISO_PLANILLA, area: AreaModulo::Erp, icono: 'heroicon-o-banknotes', descripcion: 'La planilla del mes: neto, costo empresa, boletas, PLAME y asientos', preguntas: ['¿Cuánto pagamos este mes?', '¿Cuánto cuestan las horas contra el estándar?']));
        $m->registrar(new CajaModulo('vacantes', 'Demanda y selección', '/vacantes', permiso: PersonalService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-user-plus', descripcion: 'A quién vamos a necesitar en los próximos meses, desde los proyectos, y cómo va la selección por vacante', preguntas: ['¿Cuántos técnicos nos faltan?', '¿Qué vacante es la más urgente?']));
        // MV-124: la Planilla ya no tiene caja: es la pestaña Planilla de Fichas laborales (`/planilla`).
    }
}
