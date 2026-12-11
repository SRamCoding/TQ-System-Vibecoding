<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Acciones;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observaciones 19.7: una familia no se borra si tiene ítems: se desactiva y deja de ofrecerse. */
final class DesactivarFamilia extends Accion
{
    public function clave(): string
    {
        return 'crm.catalogo.desactivar-familia';
    }

    public function nombre(): string
    {
        return 'Desactivar familia';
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
        app(FamiliasProductoService::class)->desactivar($datos['familia_id']);

        return null;
    }
}
