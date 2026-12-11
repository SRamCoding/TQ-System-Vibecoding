<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Acciones;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observaciones 19.7: sube o baja una familia un lugar entre sus hermanas (el orden del catálogo). */
final class MoverFamilia extends Accion
{
    public function clave(): string
    {
        return 'crm.catalogo.mover-familia';
    }

    public function nombre(): string
    {
        return 'Ordenar familia';
    }

    public function campos(): array
    {
        return [
            Campo::entero('familia_id', 'Familia')->conReglas('min:1'),
            Campo::entero('sentido', 'Sentido')->conReglas('in:-1,1'),
        ];
    }

    public function permiso(): string
    {
        return PreciosCatalogoService::PERMISO_GESTIONAR;
    }

    public function ejecutar(array $datos, User $usuario): mixed
    {
        app(FamiliasProductoService::class)->mover($datos['familia_id'], $datos['sentido']);

        return null;
    }
}
