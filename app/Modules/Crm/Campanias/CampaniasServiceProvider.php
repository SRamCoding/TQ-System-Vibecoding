<?php

declare(strict_types=1);

namespace App\Modules\Crm\Campanias;

use App\Modules\Crm\Campanias\Filament\Resources\Campanias\CampaniaResource;
use App\Modules\Crm\Campanias\Filament\Resources\Leads\LeadResource;
use App\Modules\Crm\Campanias\Mien\PendientesCampanias;
use App\Modules\Crm\Campanias\Models\Campania;
use App\Modules\Crm\Campanias\Models\Lead;
use App\Modules\Crm\Campanias\Services\CampaniasService;
use App\Modules\Crm\Campanias\Services\LeadsService;
use App\Modules\Nucleo\Enums\TipoParametro;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\RegistroParametros\DefinicionParametro;
use App\Modules\Nucleo\RegistroParametros\RegistroParametros;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t1-campanias): Campañas y leads (CRM-07). */
final class CampaniasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', recursos: [LeadResource::class, CampaniaResource::class]);
    }

    public function boot(): void
    {
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesCampanias::declarar($this->app->make(RegistroPendientesMien::class));
        Relation::morphMap(['campania' => Campania::class, 'lead' => Lead::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'campanias');

        // Observación 7.6: el número de WhatsApp comercial para «Hola, vengo de [campaña]».
        $this->app->make(RegistroParametros::class)->declarar(new DefinicionParametro('crm', 'whatsapp_comercial', TipoParametro::Texto, '51987654321',
            'Número de WhatsApp comercial (con código de país) para el enlace de cada campaña.'));

        // Observación 7.6: «N contactos de [campaña] llevan 3 días sin atender».
        $this->app->make(RegistroPendientesMien::class)->registrar('campanias', function (User $u): array {
            if (! $u->can(LeadsService::PERMISO_GESTIONAR)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $items = app(CampaniasService::class)->avisos();

            return ['cantidad' => count($items), 'texto' => 'campañas con contactos sin atender', 'grupos' => [['titulo' => 'Campañas', 'items' => $items]]];
        }, 'Marketing', 'Quien gestiona campañas (crm.campanias.gestionar)', 'heroicon-o-megaphone');

        // Observación 9.3: la entrada de la landing, con su límite de envíos por minuto y dirección.
        RateLimiter::for('entrada-leads', fn (Request $r) => Limit::perMinute(max(1, (int) config('services.entrada_leads.por_minuto', 10)))->by((string) $r->ip()));

        // Observación 9.3: «Nuevo contacto desde la página web: [nombre] · [organización]».
        $this->app->make(RegistroPendientesMien::class)->registrar('leads-web', function (User $u): array {
            if (! $u->can(LeadsService::PERMISO_GESTIONAR)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $items = app(LeadsService::class)->avisosDeLaWeb();

            return ['cantidad' => count($items), 'texto' => count($items) === 1 ? 'contacto nuevo de la página web' : 'contactos nuevos de la página web', 'grupos' => [['titulo' => 'Desde la página web', 'items' => $items]]];
        }, 'Marketing', 'Quien gestiona campañas (crm.campanias.gestionar)', 'heroicon-o-globe-alt');

        $permisos = $this->app->make(RegistroPermisos::class);
        $permisos->declarar(LeadsService::PERMISO_VER, 'Ver campañas y leads');
        $permisos->declarar(LeadsService::PERMISO_GESTIONAR, 'Registrar campañas y atender leads');

        $this->app->make(RegistroModulos::class)->registrar(new CajaModulo(
            'campanias', 'Marketing', '/campanias', permiso: LeadsService::PERMISO_VER, area: AreaModulo::Crm,
            icono: 'heroicon-o-inbox-arrow-down',
            descripcion: 'Las campañas con su retorno, los canales y volver a vender a los propios clientes',
            preguntas: ['¿Cuánto nos costó cada lead de la feria?', '¿Qué campaña convierte más?'],
        ));
    }
}
