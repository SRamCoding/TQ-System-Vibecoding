<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actividades;

use App\Modules\Crm\Actividades\Buscador\BuscablesActividades;
use App\Modules\Crm\Actividades\Filament\Pages\Agenda;
use App\Modules\Crm\Actividades\Models\Actividad;
use App\Modules\Crm\Actividades\Services\ActividadesService;
use App\Modules\Crm\Actividades\Services\AporteActividadesACuentas;
use App\Modules\Crm\Actividades\Services\ProximaAccionDesdeActividades;
use App\Modules\Crm\Cuentas\Actividad\ActividadDeCuentas;
use App\Modules\Crm\Oportunidades\Services\ProximaAccionDeOportunidades;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\RegistroTableroMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

/** MVP rápido (ficha t1-agenda): Agenda y actividades (CRM-05). Va antes de Oportunidades en la lista de providers. */
final class ActividadesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProximaAccionDeOportunidades::class, ProximaAccionDesdeActividades::class);
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Agenda::class]);
    }

    public function boot(): void
    {
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesActividades::declarar($this->app->make(RegistroBuscador::class));
        Relation::morphMap(['actividad' => Actividad::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'actividades');
        $this->app->make(ActividadDeCuentas::class)->registrar(new AporteActividadesACuentas);

        $permisos = $this->app->make(RegistroPermisos::class);
        $permisos->declarar(ActividadesService::PERMISO_VER, 'Ver la agenda');
        $permisos->declarar(ActividadesService::PERMISO_REGISTRAR, 'Registrar actividades');

        // MV-025: la agenda sale del inicio y es una herramienta del muelle; Mien muestra «Mi agenda».
        Livewire::component('agenda-muelle', Filament\Muelle\AgendaMuelle::class);
        FilamentView::registerRenderHook(PanelsRenderHook::BODY_END,
            fn (): string => auth()->user()?->can(ActividadesService::PERMISO_VER) === true ? '<div x-persist="tq-agenda">'.Livewire::mount('agenda-muelle').'</div>' : ''); // MV-037: sigue viva al cambiar de pantalla
        // MV-032: lo de hoy y lo vencido cuenta para la estrella de Mien.
        $this->app->make(RegistroPendientesMien::class)->registrar('agenda', function (User $u): array {
            if (! $u->can(ActividadesService::PERMISO_VER)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $a = app(ActividadesService::class)->miAgenda($u->id);

            $items = fn (array $lista, string $tono): array => array_map(fn (array $x): array => ['texto' => $x['asunto'], 'nota' => $x['cuando'].($x['cuenta'] ? ' · '.$x['cuenta'] : ''), 'url' => $x['url'], 'tono' => $tono], $lista);

            return ['cantidad' => count($a['hoy']) + count($a['vencidas']), 'texto' => 'actividades para hoy o vencidas', 'grupos' => [
                ['titulo' => 'Actividades vencidas', 'items' => $items($a['vencidas'], 'danger')],
                ['titulo' => 'Actividades de hoy', 'items' => $items($a['hoy'], 'info')],
                ['titulo' => 'Actividades por vencer', 'items' => $items($a['por_vencer'], 'warning')],
            ]];
        }, 'Agenda', 'El responsable de la actividad', 'heroicon-o-calendar-days');
        // MV-126: la tarjeta «Mi agenda» de Mien salió: la reemplaza la línea del día (las actividades de hoy de la persona).
        $this->app->make(RegistroTableroMien::class)->agenda(fn (User $u): array => ! $u->can(ActividadesService::PERMISO_VER) ? [] : DB::table('actividades as a')
            ->leftJoin('cuentas as c', 'c.id', '=', 'a.cuenta_id')->leftJoin('parties as p', 'p.id', '=', 'c.party_id')->where('a.responsable_user_id', $u->id)
            ->whereDate('a.fecha', Calendario::hoy())->orderBy('a.fecha')->get(['a.*', 'p.razon_social'])
            ->map(fn ($a): array => ['hora' => CarbonImmutable::parse($a->fecha)->format('G:i'), 'titulo' => Str::limit((string) $a->asunto, 22), 'sub' => ucfirst((string) $a->tipo).($a->razon_social ? ' · '.$a->razon_social : ''),
                'detalle' => (string) $a->asunto.($a->es_realizada ? ' · hecha' : ''), 'url' => '/agenda', 'hecha' => (bool) $a->es_realizada, 'id' => (int) $a->id, 'nombre' => Str::limit(Str::before((string) $a->asunto, ' · '), 24)])->all(),
            // MV-136: marcarla hecha desde «Tu día» (solo las propias).
            function (User $u, int $id): void {
                if ($u->can(ActividadesService::PERMISO_REGISTRAR) && DB::table('actividades')->where('id', $id)->where('responsable_user_id', $u->id)->where('es_realizada', false)->exists()) {
                    app(ActividadesService::class)->cumplir($id, null);
                }
            });
    }
}
