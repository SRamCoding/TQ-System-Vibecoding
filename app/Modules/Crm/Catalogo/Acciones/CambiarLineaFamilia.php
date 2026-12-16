<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Acciones;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observación 23.1 (MV-200): lleva una familia a otra línea de solución, con sus subfamilias y la línea de sus ítems. */
final class CambiarLineaFamilia extends Accion
{
    public function clave(): string
    {
        return 'crm.catalogo.cambiar-linea-familia';
    }

    public function nombre(): string
    {
        return 'Cambiar de línea una familia';
    }

    public function campos(): array
    {
        return [
            Campo::entero('familia_id', 'Familia')->conReglas('min:1'),
            Campo::entero('linea_solucion_id', 'Línea de solución')->conReglas('min:1'),
        ];
    }

    public function permiso(): string
    {
        return PreciosCatalogoService::PERMISO_GESTIONAR;
    }

    public function ejecutar(array $datos, User $usuario): mixed
    {
        app(FamiliasProductoService::class)->cambiarLinea($datos['familia_id'], $datos['linea_solucion_id']);

        return null;
    }
}
