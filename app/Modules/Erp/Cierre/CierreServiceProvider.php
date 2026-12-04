<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre;

use App\Modules\Crm\Cotizaciones\Filament\Resources\Cotizaciones\Pages\VerCotizacion;
use App\Modules\Erp\Cierre\Filament\CierreDelProyecto;
use App\Modules\Erp\Cierre\Filament\Pages\LoAprendido;
use App\Modules\Erp\Cierre\Mien\PendientesCierre;
use App\Modules\Erp\Cierre\Services\CierreService;
use App\Modules\Erp\Presupuestos\Filament\Resources\Presupuestos\Pages\VerPresupuesto;
use App\Modules\Erp\Proyectos\Condiciones\VerificacionesCierre;
use App\Modules\Erp\Proyectos\Events\ProyectoCerrado;
use App\Modules\Erp\Proyectos\Pestanas\PestanaProyecto;
use App\Modules\Erp\Proyectos\Pestanas\RegistroPestanasProyecto;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** MVP rápido (ficha t9-cierre): el cierre del proyecto (flujo 6). */
final class CierreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [LoAprendido::class]);
    }

    public function boot(): void
    {
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesCierre::declarar($this->app->make(RegistroPendientesMien::class));
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'cierre');
        CierreService::registrarVerificaciones($this->app->make(VerificacionesCierre::class));
        $this->app->make(RegistroPestanasProyecto::class)->registrar(new PestanaProyecto('cierre', 'Cierre', null, CierreDelProyecto::class, 'heroicon-o-check-badge', orden: 90));
        Event::listen(ProyectoCerrado::class, fn (ProyectoCerrado $e) => app(CierreService::class)->congelar($e->proyectoId));
        // MV-144: lo aprendido aparece arriba de una cotización o un presupuesto de una obra parecida.
        foreach ([VerCotizacion::class => 'cotizacion', VerPresupuesto::class => 'presupuesto'] as $pagina => $tipo) {
            FilamentView::registerRenderHook(PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,
                fn (): string => is_numeric($id = request()->route('record') ?? Livewire::current()?->record?->getKey()) ? Livewire::mount(Filament\AvisoLecciones::class, ['tipo' => $tipo, 'contexto' => (int) $id], 'aviso-lecciones-'.$tipo.'-'.$id) : '', scopes: $pagina);
        }
        $this->app->make(RegistroPermisos::class)->declarar(CierreService::PERMISO_GESTIONAR, 'Cerrar proyectos, escribir lo aprendido y registrar la devolución de la garantía');
        $this->app->make(RegistroModulos::class)->registrar(new CajaModulo('lo-aprendido', 'Lo aprendido', '/lo-aprendido', permiso: 'erp.proyectos.ver', area: AreaModulo::Erp, icono: 'heroicon-o-light-bulb',
            descripcion: 'Las lecciones de los proyectos: su causa, qué hacer la próxima vez y su obra de origen', preguntas: ['¿Qué nos pasó en obras parecidas?', '¿En qué partidas solemos pasarnos?']));
    }
}
