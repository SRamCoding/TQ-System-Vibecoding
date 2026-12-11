<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Acciones;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observaciones 19.7: cambia el nombre de una familia; sus ítems muestran el nombre nuevo. */
final class RenombrarFamilia extends Accion
{
    public function clave(): string
    {
        return 'crm.catalogo.renombrar-familia';
    }

    public function nombre(): string
    {
        return 'Renombrar familia';
    }

    public function campos(): array
    {
        return [
            Campo::entero('familia_id', 'Familia')->conReglas('min:1'),
            Campo::texto('nombre', 'Nombre', maximo: 120),
        ];
    }

    public function permiso(): string
    {
        return PreciosCatalogoService::PERMISO_GESTIONAR;
    }

    public function ejecutar(array $datos, User $usuario): mixed
    {
        app(FamiliasProductoService::class)->renombrar($datos['familia_id'], $datos['nombre']);

        return null;
    }
}
