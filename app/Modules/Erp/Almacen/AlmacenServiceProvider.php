<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen;

use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Erp\Almacen\Filament\Pages\ConteoAlmacen;
use App\Modules\Erp\Almacen\Filament\Pages\FichaItem;
use App\Modules\Erp\Almacen\Filament\Pages\MovimientosAlmacen;
use App\Modules\Erp\Almacen\Filament\Pages\PortadaAlmacen;
use App\Modules\Erp\Almacen\Filament\Pages\SeriesAlmacen;
use App\Modules\Erp\Almacen\Mien\PendientesAlmacen;
use App\Modules\Erp\Almacen\Models\ConsumoObra;
use App\Modules\Erp\Almacen\Models\DevolucionObra;
use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Proyectos\Condiciones\VerificacionesCierre;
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
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/**
 * Observación 10.1 (ficha t3-compras, MV-108): el Almacén, con su kardex y los movimientos que S10 tenía y faltaban
 * (devolución de obra, series, conteo físico, kits, almacenes de obra y transferencias, devolución al proveedor y venta
 * de material). Nunca hay ingreso sin orden: lo que entra lo recibe Compras.
 */
final class AlmacenServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [PortadaAlmacen::class, FichaItem::class, ConteoAlmacen::class, SeriesAlmacen::class, MovimientosAlmacen::class]);
    }

    public function boot(): void
    {
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesAlmacen::declarar($this->app->make(RegistroPendientesMien::class));
        Relation::morphMap(['consumo_obra' => ConsumoObra::class, 'devolucion_obra' => DevolucionObra::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'almacen');

        $permisos = $this->app->make(RegistroPermisos::class);

        foreach (AlmacenService::PERMISOS as $clave => $nombre) {
            $permisos->declarar($clave, $nombre);
        }

        $this->app->make(RegistroParametros::class)->declarar(new DefinicionParametro('almacen', 'ajuste_con_aprobacion', TipoParametro::Decimal, '1000.00',
            'Monto (S/) desde el cual el ajuste de un conteo físico lo aprueba alguien con permiso (Mien). Por debajo, se ajusta al cerrar.'));

        // Observación 10.1: los conteos cuyo ajuste pasa el monto esperan aprobación.
        $this->app->make(RegistroPendientesMien::class)->registrar('conteos-por-aprobar', function (User $u): array {
            if (! $u->can('almacen.aprobar-ajuste')) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $items = array_map(fn (array $c): array => ['texto' => "Aprobar el ajuste del conteo {$c['codigo']} ({$c['nombre']}): S/ ".number_format((float) $c['ajuste_total'], 2),
                'nota' => null, 'url' => ConteoAlmacen::getUrl(['conteo' => $c['id']]), 'tono' => 'danger'], app(AlmacenService::class)->conteosPorAprobar());

            return ['cantidad' => count($items), 'texto' => count($items) === 1 ? 'ajuste de inventario por aprobar' : 'ajustes de inventario por aprobar', 'grupos' => [['titulo' => 'Almacén', 'items' => $items]]];
        }, 'Almacén', 'Quien aprueba ajustes (almacen.aprobar-ajuste)', 'heroicon-o-archive-box');

        // Observación 10.1: lo que queda en el almacén de una obra se devuelve o se transfiere antes de cerrar el proyecto.
        $this->app->make(VerificacionesCierre::class)->registrar('almacen-obra', function (int $id): array {
            $quedan = DB::table('stock as s')->join('almacenes as a', 'a.id', '=', 's.almacen_id')->where('a.proyecto_id', $id)->where('s.cantidad', '>', 0)->count();

            return ['que' => 'Almacén de obra vacío', 'detalle' => $quedan === 0 ? 'nada pendiente' : "{$quedan} ".($quedan === 1 ? 'ítem' : 'ítems').': devolver o transferir', 'resuelto' => $quedan === 0, 'bloquea' => true];
        });

        $this->app->make(RegistroModulos::class)->registrar(new CajaModulo('almacen', 'Almacén', '/almacen', permiso: AlmacenService::PERMISO_VER, area: AreaModulo::Erp,
            icono: 'heroicon-o-archive-box', descripcion: 'Todos los productos con su precio, su stock en cada almacén y su kardex; herramientas y movimientos', otroPermiso: PreciosCatalogoService::PERMISO_VER,
            preguntas: ['¿A cuánto vendemos este equipo?', '¿Tenemos postes en almacén?', '¿Cuánto vale el stock?', '¿Dónde está esta cámara?', '¿Qué está bajo el mínimo?']));
    }
}
