<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Acciones;

use App\Modules\Erp\Valorizaciones\Excepciones\SubcontratoRechazado;
use App\Modules\Erp\Valorizaciones\Models\Subcontrato;
use App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\Accion;
use App\Modules\Nucleo\RegistroAcciones\Campo;

/** Observación 22.5 (MV-197): corregir un subcontrato mientras no tenga valorizaciones (datos y alcance). */
final class EditarSubcontrato extends Accion
{
    public function clave(): string
    {
        return 'erp.valorizaciones.editar-subcontrato';
    }

    public function nombre(): string
    {
        return 'Editar subcontrato';
    }

    public function campos(): array
    {
        return [
            Campo::entero('subcontrato', 'Subcontrato')->conReglas('min:1'),
            Campo::texto('subcontratista', 'Subcontratista', 200),
            Campo::texto('ruc', 'RUC', 11)->opcional(),
            Campo::texto('contacto', 'Contacto', 150)->opcional(),
            Campo::texto('objeto', 'Objeto', 250),
            Campo::decimal('adelanto', 'Adelanto (%)'),
            Campo::decimal('retencion', 'Retención por valorización (%)'),
            Campo::fecha('fecha_firma', 'Firmado el')->opcional(),
            Campo::fecha('plazo_hasta', 'Plazo hasta')->opcional(),
            // MVP rápido: el alcance viaja como JSON (id, partida, descripcion, monto); en el original, una lista de líneas.
            Campo::texto('lineas', 'Alcance por partida', 20000)->conReglas('json'),
        ];
    }

    public function permiso(): string
    {
        return CambiosDeSubcontratoService::PERMISO_EDITAR;
    }

    public function ejecutar(array $datos, User $usuario): Subcontrato
    {
        $lineas = json_decode((string) $datos['lineas'], true);

        if (! is_array($lineas)) {
            throw SubcontratoRechazado::conMotivo('El alcance no se entendió.');
        }

        return app(CambiosDeSubcontratoService::class)->editar($datos['subcontrato'], [
            'subcontratista' => $datos['subcontratista'], 'ruc' => $datos['ruc'], 'contacto' => $datos['contacto'], 'objeto' => $datos['objeto'],
            'adelanto' => $datos['adelanto'], 'retencion' => $datos['retencion'],
            'fecha_firma' => $datos['fecha_firma']?->toDateString(), 'plazo_hasta' => $datos['plazo_hasta']?->toDateString(),
        ], array_values($lineas));
    }
}
