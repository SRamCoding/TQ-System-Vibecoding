<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo;

use App\Modules\Crm\Catalogo\Buscador\BuscablesCatalogo;
use App\Modules\Crm\Catalogo\Models\Producto;
use App\Modules\Crm\Catalogo\Services\CatalogoEnBase;
use App\Modules\Crm\Catalogo\Services\CatalogoService;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\RegistroAcciones\RegistroAcciones;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

/**
 * Crm/Catalogo (plan 2.60): el esqueleto de la costura C4, un solo catálogo para el CRM y el ERP. Su dueño es el área 4,
 * que sigue desde aquí (acciones, pantalla «Catálogo comercial», marcas, familias y precios).
 */
final class CatalogoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CatalogoService::class, CatalogoEnBase::class);
    }

    public function boot(): void
    {
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesCatalogo::declarar($this->app->make(RegistroBuscador::class));
        Relation::morphMap(['producto' => Producto::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'catalogo');
        Relation::morphMap(['familia_producto' => Models\FamiliaProducto::class, 'producto_precio' => Models\PrecioProducto::class]);

        $permisos = $this->app->make(RegistroPermisos::class);
        $permisos->declarar(Services\PreciosCatalogoService::PERMISO_VER, 'Ver el catálogo comercial');
        $permisos->declarar(Services\PreciosCatalogoService::PERMISO_GESTIONAR, 'Crear ítems y cambiar precios del catálogo');

        // Observaciones 19.7: las familias se administran en el catálogo, cada operación como acción registrada.
        $acciones = $this->app->make(RegistroAcciones::class);
        foreach ([Acciones\CrearFamilia::class, Acciones\RenombrarFamilia::class, Acciones\MoverFamilia::class, Acciones\DesactivarFamilia::class, Acciones\ReactivarFamilia::class, Acciones\BorrarFamilia::class, Acciones\CambiarLineaFamilia::class] as $accion) {
            $acciones->registrar($accion);
        }

        // MV-229: el catálogo se ve y se edita en Almacén › Productos; las direcciones de antes llevan ahí. La foto y la ficha
        // técnica, solo con sesión y permiso de ver el catálogo o el almacén.
        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('catalogo', fn () => redirect('/almacen'));
            Route::get('catalogo/{producto}', fn (int $producto) => redirect("/almacen/item/{$producto}"))->whereNumber('producto');
            Route::get('productos/{producto}/{cual}', function (int $producto, string $cual) {
                abort_unless(auth()->user()?->can(Services\PreciosCatalogoService::PERMISO_VER) || auth()->user()?->can('erp.compras.ver'), 403);
                $ruta = Producto::query()->whereKey($producto)->value($cual === 'foto' ? 'foto_ruta' : 'ficha_tecnica_ruta');
                $disco = Storage::disk(Services\FichaProductoService::DISCO);
                abort_if($ruta === null || ! $disco->exists($ruta), 404);

                return $disco->response($ruta, null, ['Cache-Control' => 'private, max-age=86400']);
            })->whereNumber('producto')->whereIn('cual', ['foto', 'ficha-tecnica']);
        });
    }
}
