<?php

declare(strict_types=1);

namespace App\Modules\Crm\Licitaciones;

use App\Modules\Crm\Licitaciones\Buscador\BuscablesLicitaciones;
use App\Modules\Crm\Licitaciones\Filament\Resources\Licitaciones\LicitacionResource;
use App\Modules\Crm\Licitaciones\Mien\PendientesLicitaciones;
use App\Modules\Crm\Licitaciones\Models\Licitacion;
use App\Modules\Crm\Licitaciones\Services\LicitacionesService;
use App\Modules\Crm\Oportunidades\Pestanas\PestanaOportunidad;
use App\Modules\Crm\Oportunidades\Pestanas\RegistroPestanasOportunidad;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Enums\TipoParametro;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\Notificaciones\DefinicionAviso;
use App\Modules\Nucleo\Notificaciones\RegistroAvisos;
use App\Modules\Nucleo\RegistroParametros\DefinicionParametro;
use App\Modules\Nucleo\RegistroParametros\RegistroParametros;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t1-licitaciones): Licitaciones (CRM-04). */
final class LicitacionesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Las pantallas se declaran aquí, antes de que el panel se arme (como Cuentas).
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Filament\Pages\BandejaConvocatorias::class, Filament\Pages\HistoricoSeace::class], recursos: [LicitacionResource::class]);
    }

    public function boot(): void
    {
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesLicitaciones::declarar($this->app->make(RegistroBuscador::class));
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesLicitaciones::declarar($this->app->make(RegistroPendientesMien::class));
        Relation::morphMap(['licitacion' => Licitacion::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');

        $this->app->make(RegistroParametros::class)->declarar(
            // Observación 7.5: las palabras clave y el valor mínimo pasaron a las líneas de negocio de la bandeja.
            // Observación 7.4.
            new DefinicionParametro('crm', 'seace_valor_prioritaria', TipoParametro::Entero, 500000,
                'Desde este valor referencial (en soles) una convocatoria es prioritaria (también si la entidad ya es cuenta).'),
        );

        // Observación 7.4: cada convocatoria que llega o cambia dispara sus reacciones, en este orden.
        foreach ([Listeners\FiltrarConvocatoria::class, Listeners\PriorizarConvocatoria::class, Listeners\AvisarConvocatoriaEnMien::class] as $reaccion) {
            Event::listen([Events\ConvocatoriaLlego::class, Events\ConvocatoriaCambio::class], $reaccion);
        }

        // Observación 13.1 (MV-120): la lectura del SEACE va en la cola; al terminar, aviso en la campana. Al iniciar
        // sesión quien ve Convocatorias, si la última lectura tiene más de 30 minutos, se encola otra.
        Event::listen(Events\LecturaSeaceTermino::class, Listeners\AvisarLecturaEnCampana::class);
        $this->app->make(RegistroAvisos::class)->registrar(new DefinicionAviso(Listeners\AvisarLecturaEnCampana::AVISO, 'comercial', icono: 'heroicon-o-inbox-arrow-down', conCorreo: false));
        Event::listen(Login::class, function (Login $evento): void {
            if ($evento->user instanceof User && $evento->user->can(LicitacionesService::PERMISO_VER)) {
                Services\ConvocatoriasSeaceService::encolarSiHaceFalta('al_entrar');
            }
        });

        $permisos = $this->app->make(RegistroPermisos::class);
        $permisos->declarar(LicitacionesService::PERMISO_VER, 'Ver licitaciones');
        $permisos->declarar(LicitacionesService::PERMISO_GESTIONAR, 'Registrar y llevar licitaciones');
        // Observación 9.6: la búsqueda del SEACE es de la empresa; solo quien tiene este permiso la cambia.
        $permisos->declarar(Services\AsistenteBusquedaSeace::PERMISO_CONFIGURAR, 'Configurar la búsqueda de convocatorias del SEACE');

        $this->app->make(RegistroModulos::class)->registrar(new CajaModulo(
            'convocatorias', 'Convocatorias del SEACE', '/convocatorias', permiso: LicitacionesService::PERMISO_VER, area: AreaModulo::Crm,
            icono: 'heroicon-o-inbox-stack',
            descripcion: 'Lo que publica el SEACE cada día y coincide con lo que vende Techquk, listo para registrar',
            preguntas: ['¿Qué salió hoy en el SEACE para nosotros?', '¿Qué convocatoria vence primero?'],
        ));
        // MV-023: Licitaciones ya no es caja: es una pestaña de la oportunidad y de la portada de Oportunidades.
        $this->loadViewsFrom(__DIR__.'/resources/views', 'licitaciones');
        // Observación 7.4: lo que dejó «Avisar en Mien» en los últimos 3 días (nuevas en la bandeja y cronogramas cambiados).
        $this->app->make(RegistroPendientesMien::class)->registrar('convocatorias', function (User $u): array {
            if (! $u->can(LicitacionesService::PERMISO_VER)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $avisos = DB::table('convocatoria_avisos as a')->join('convocatorias_seace as c', 'c.id', '=', 'a.convocatoria_id')
                ->where('a.created_at', '>=', now()->subDays(3))->orderByDesc('a.created_at')->limit(20)->get(['a.texto', 'a.tipo', 'a.created_at', 'c.id', 'c.licitacion_id']);
            $items = $avisos->map(fn (object $a): array => ['texto' => $a->texto, 'nota' => CarbonImmutable::parse($a->created_at)->locale('es')->diffForHumans(),
                'url' => $a->tipo === 'cambio' && $a->licitacion_id !== null ? '/licitaciones/'.$a->licitacion_id : '/convocatorias?c='.$a->id, 'tono' => $a->tipo === 'cambio' ? 'danger' : null])->all();

            return ['cantidad' => count($items), 'texto' => count($items) === 1 ? 'aviso del SEACE' : 'avisos del SEACE', 'grupos' => [
                ['titulo' => 'Convocatorias del SEACE', 'items' => $items],
            ]];
        }, 'Conseguir el negocio', 'Quien ve licitaciones (crm.licitaciones.ver)', 'heroicon-o-inbox-arrow-down');

        // Observación 7.3: cada fecha del cronograma que se acerca y lo que le falta a cada paso de la postulación.
        $this->app->make(RegistroPendientesMien::class)->registrar('licitaciones', function (User $u): array {
            if (! $u->can(LicitacionesService::PERMISO_GESTIONAR)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $items = app(Services\PostulacionService::class)->avisos();

            return ['cantidad' => count($items), 'texto' => count($items) === 1 ? 'paso de licitación' : 'pasos de licitaciones', 'grupos' => [
                ['titulo' => 'Licitaciones: lo que toca', 'items' => $items],
            ]];
        }, 'Licitaciones', 'Quien gestiona licitaciones (crm.licitaciones.gestionar)', 'heroicon-o-trophy');
        $this->app->make(RegistroPestanasOportunidad::class)->registrar(new PestanaOportunidad(
            'licitacion', 'Licitación', LicitacionesService::PERMISO_VER, Filament\LicitacionDeOportunidad::class, 'heroicon-o-building-library', orden: 5,
            aplicaA: fn (int $id): bool => Filament\LicitacionDeOportunidad::tieneLicitacion($id),
        ));
    }
}
