<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Acciones;

use App\Modules\Erp\Valorizaciones\Models\Subcontrato;
use App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observación 22.5 (MV-197): anular un subcontrato sin valorizaciones; libera lo comprometido en sus partidas. */
final class AnularSubcontrato extends Accion
{
    public function clave(): string
    {
        return 'erp.valorizaciones.anular-subcontrato';
    }

    public function nombre(): string
    {
        return 'Anular';
    }

    public function campos(): array
    {
        return [
            Campo::entero('subcontrato', 'Subcontrato')->conReglas('min:1'),
            Campo::texto('motivo', 'Motivo', 30),
            Campo::texto('motivo_detalle', 'Detalle del motivo', 300)->opcional(),
            Campo::fecha('fecha', 'Fecha'),
        ];
    }

    public function permiso(): string
    {
        return CambiosDeSubcontratoService::PERMISO_ANULAR;
    }

    public function ejecutar(array $datos, User $usuario): Subcontrato
    {
        return app(CambiosDeSubcontratoService::class)->anular($datos['subcontrato'], $datos['motivo'], $datos['motivo_detalle'], $datos['fecha']);
    }
}
