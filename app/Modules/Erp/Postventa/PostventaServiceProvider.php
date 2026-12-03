<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa;

use App\Modules\Erp\Postventa\Buscador\BuscablesPostventa;
use App\Modules\Erp\Postventa\Filament\Pages\Rastreo;
use App\Modules\Erp\Postventa\Filament\Pages\Suscripciones;
use App\Modules\Erp\Postventa\Filament\Pages\Tickets;
use App\Modules\Erp\Postventa\Mien\PendientesPostventa;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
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
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t6-postventa): series, tickets, visitas y suscripciones (flujo 8). */
final class PostventaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Tickets::class, Rastreo::class, Suscripciones::class, Filament\Pages\FichaTicket::class, Filament\Pages\ServicioPostventa::class, Filament\Pages\Mantenimiento::class, Filament\Pages\Campo::class, Filament\Pages\VisitaCampo::class]);
    }

    public function boot(): void
    {
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesPostventa::declarar($this->app->make(RegistroBuscador::class));
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesPostventa::declarar($this->app->make(RegistroPendientesMien::class));
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'postventa');
        $p = $this->app->make(RegistroPermisos::class);
        $p->declarar(PostventaService::PERMISO_VER, 'Ver tickets de postventa, series y suscripciones');
        $p->declarar(PostventaService::PERMISO_ATENDER, 'Abrir y atender tickets de postventa');
        $p->declarar(PostventaService::PERMISO_GERENCIA, 'Recibir el aviso de clientes que califican la atención con 2 o menos');

        // Observación 10.4 (MV-111): la postventa completa.
        Relation::morphMap(['visita_tecnica' => Models\VisitaTecnica::class]);
        $par = $this->app->make(RegistroParametros::class);
        $T = TipoParametro::class;
        $par->declarar(new DefinicionParametro('postventa', 'costo_hora', $T::Decimal, '45.00', 'Costo de una hora del técnico (S/) con que se calcula el costo de cada visita.'));
        $par->declarar(new DefinicionParametro('postventa', 'meta_plazo_pct', $T::Entero, 95, 'Meta de tickets resueltos dentro de su plazo (%).'));
        $par->declarar(new DefinicionParametro('postventa', 'fallas_repetidas', $T::Entero, 3, 'Desde cuántas fallas un equipo «falla una y otra vez».'));
        $par->declarar(new DefinicionParametro('postventa', 'meses_fallas', $T::Entero, 6, 'En cuántos meses se cuentan las fallas repetidas.'));

        $this->app->make(RegistroPendientesMien::class)->registrar('postventa', function (User $u): array {
            $grupos = [];

            if ($u->can(PostventaService::PERMISO_ATENDER)) {
                $grupos[] = ['titulo' => 'Mantenimientos vencidos', 'items' => array_map(fn (array $v): array => ['texto' => "{$v['codigo']} · {$v['razon_social']}: {$v['alcance']}",
                    'nota' => 'tocaba el '.CarbonImmutable::parse($v['fecha'])->format('d/m'), 'url' => Filament\Pages\Mantenimiento::getUrl(), 'tono' => 'danger'], app(Services\CampoService::class)->preventivasVencidas())];
            }

            if ($u->can(PostventaService::PERMISO_GERENCIA)) {
                $grupos[] = ['titulo' => 'Clientes con nota baja', 'items' => array_map(fn (array $b): array => ['texto' => "{$b['razon_social']} calificó {$b['encuesta_nota']} de 5 el {$b['codigo']}",
                    'nota' => $b['encuesta_comentario'] ? '«'.$b['encuesta_comentario'].'»' : null, 'url' => Filament\Pages\FichaTicket::getUrl(['ticket' => $b['id']]), 'tono' => 'danger'], app(Services\ServicioService::class)->notasBajas())];
            }

            $grupos = array_values(array_filter($grupos, fn (array $g): bool => $g['items'] !== []));
            $n = array_sum(array_map(fn (array $g): int => count($g['items']), $grupos));

            return ['cantidad' => $n, 'texto' => $n === 1 ? 'pendiente de postventa' : 'pendientes de postventa', 'grupos' => $grupos];
        }, 'Postventa', 'Quien atiende postventa o su gerencia', 'heroicon-o-wrench-screwdriver');
        $m = $this->app->make(RegistroModulos::class);
        $m->registrar(new CajaModulo('postventa', 'Postventa', '/postventa', permiso: PostventaService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-wrench',
            descripcion: 'Los reclamos de los clientes por equipo, con su garantía y su plazo de atención', preguntas: ['¿Qué ticket vence primero?', '¿Este equipo sigue en garantía?', '¿A quién se le compró esta cámara?']));
        $m->registrar(new CajaModulo('servicio-postventa', 'Servicio y costo', '/postventa/servicio', permiso: PostventaService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-chart-bar',
            descripcion: 'Plazos cumplidos, equipos que fallan seguido, satisfacción y el margen con la postventa adentro', preguntas: ['¿Cuánto nos cuesta la garantía?', '¿Qué equipo falla una y otra vez?']));
        $m->registrar(new CajaModulo('mantenimiento', 'Mantenimiento preventivo', '/mantenimiento', permiso: PostventaService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-calendar-days',
            descripcion: 'Planes por cliente con sus visitas programadas, lista de chequeo e informe', preguntas: ['¿Qué mantenimiento está vencido?', '¿Cuándo toca la municipalidad?']));
        $m->registrar(new CajaModulo('campo', 'En campo', '/campo', permiso: PostventaService::PERMISO_ATENDER, area: AreaModulo::Erp, icono: 'heroicon-o-device-phone-mobile',
            descripcion: 'El día del técnico en el celular: chequeo, fotos, materiales y firma del cliente', preguntas: ['¿Qué visitas tengo hoy?']));
        $m->registrar(new CajaModulo('suscripciones', 'Suscripciones', '/suscripciones', permiso: PostventaService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-arrow-path-rounded-square',
            descripcion: 'Los servicios recurrentes que Techquk vende, con su margen mensual', preguntas: ['¿Cuánto nos deja el monitoreo cada mes?', '¿Qué suscripción se renueva pronto?']));
    }
}
