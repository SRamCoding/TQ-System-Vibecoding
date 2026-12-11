<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Acciones;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observaciones 19.7: borra una familia sin ningún ítem ni subfamilia (creada por error). */
final class BorrarFamilia extends Accion
{
    public function clave(): string
    {
        return 'crm.catalogo.borrar-familia';
    }

    public function nombre(): string
    {
        return 'Borrar familia';
    }

    public function campos(): array
    {
        return [
            Campo::entero('familia_id', 'Familia')->conReglas('min:1'),
        ];
    }

    public function permiso(): string
    {
        return PreciosCatalogoService::PERMISO_GESTIONAR;
    }

    public function ejecutar(array $datos, User $usuario): mixed
    {
        app(FamiliasProductoService::class)->borrar($datos['familia_id']);

        return null;
    }
}
