<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Acciones;

use App\Modules\Erp\Valorizaciones\Excepciones\SubcontratoRechazado;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoAdenda;
use App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observación 22.5 (MV-197): la adenda de un subcontrato con valorizaciones: suma o quita monto por partida. */
final class AdendaSubcontrato extends Accion
{
    public function clave(): string
    {
        return 'erp.valorizaciones.adenda-subcontrato';
    }

    public function nombre(): string
    {
        return 'Adenda';
    }

    public function campos(): array
    {
        return [
            Campo::entero('subcontrato', 'Subcontrato')->conReglas('min:1'),
            Campo::fecha('fecha', 'Fecha'),
            Campo::texto('motivo', 'Motivo', 30),
            Campo::texto('motivo_detalle', 'Detalle del motivo', 300)->opcional(),
            // MVP rápido: los cambios por partida viajan como JSON (alcance o partida nueva, descripcion, monto con signo).
            Campo::texto('cambios', 'Cambios por partida', 20000)->conReglas('json'),
        ];
    }

    public function permiso(): string
    {
        return CambiosDeSubcontratoService::PERMISO_ADENDA;
    }

    public function ejecutar(array $datos, User $usuario): SubcontratoAdenda
    {
        $cambios = json_decode((string) $datos['cambios'], true);

        if (! is_array($cambios)) {
            throw SubcontratoRechazado::conMotivo('Los cambios no se entendieron.');
        }

        return app(CambiosDeSubcontratoService::class)->registrarAdenda($datos['subcontrato'], $datos['fecha'], $datos['motivo'], $datos['motivo_detalle'], array_values($cambios));
    }
}
