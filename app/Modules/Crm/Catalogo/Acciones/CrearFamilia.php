<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Acciones;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observaciones 19.7: crea una familia o, con su familia, una subfamilia del catálogo. MV-200: la familia, dentro de una línea. */
final class CrearFamilia extends Accion
{
    public function clave(): string
    {
        return 'crm.catalogo.crear-familia';
    }

    public function nombre(): string
    {
        return 'Crear familia';
    }

    public function campos(): array
    {
        return [
            Campo::entero('linea_solucion_id', 'Línea de solución')->opcional(),
            Campo::entero('padre_id', 'Familia')->opcional(),
            Campo::texto('nombre', 'Nombre', maximo: 120),
        ];
    }

    public function permiso(): string
    {
        return PreciosCatalogoService::PERMISO_GESTIONAR;
    }

    public function ejecutar(array $datos, User $usuario): mixed
    {
        return app(FamiliasProductoService::class)->crear($datos['nombre'], $datos['padre_id'] ?? null, $datos['linea_solucion_id'] ?? null);
    }
}
