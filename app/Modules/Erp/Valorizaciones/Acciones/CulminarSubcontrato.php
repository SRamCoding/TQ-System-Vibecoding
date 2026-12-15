<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Acciones;

use App\Modules\Erp\Valorizaciones\Models\Subcontrato;
use App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observación 22.5 (MV-197): con el 100 % aprobado, el subcontrato pasa a «Terminado». */
final class CulminarSubcontrato extends Accion
{
    public function clave(): string
    {
        return 'erp.valorizaciones.culminar-subcontrato';
    }

    public function nombre(): string
    {
        return 'Culminar';
    }

    public function campos(): array
    {
        return [
            Campo::entero('subcontrato', 'Subcontrato')->conReglas('min:1'),
            Campo::fecha('fecha', 'Fecha de culminación'),
        ];
    }

    public function permiso(): string
    {
        return CambiosDeSubcontratoService::PERMISO_CULMINAR;
    }

    public function ejecutar(array $datos, User $usuario): Subcontrato
    {
        return app(CambiosDeSubcontratoService::class)->culminar($datos['subcontrato'], $datos['fecha']);
    }
}
