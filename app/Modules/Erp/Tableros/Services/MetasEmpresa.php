<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use Illuminate\Support\Facades\DB;

/**
 * Observación 16.2 (MV-138, MV-140): las metas del año de la empresa (ventas en S/, margen en %, cobranza en días),
 * generales o por tipo de negocio o sede. La portada de Techquk y «¿Cuánto se ganó?» las leen de aquí.
 */
final class MetasEmpresa
{
    public const array CLAVES = ['ventas' => 'Ventas del año', 'margen' => 'Margen real', 'cobranza' => 'Días de cobro'];

    /** La meta general del año (sin tipo de negocio ni sede), o null si Gerencia no la fijó. */
    public function valor(int $anio, string $clave, ?int $linea = null, ?int $sede = null): ?string
    {
        $v = DB::table('metas_empresa')->where('anio', $anio)->where('clave', $clave)
            ->when($linea === null, fn ($q) => $q->whereNull('linea_solucion_id'), fn ($q) => $q->where('linea_solucion_id', $linea))
            ->when($sede === null, fn ($q) => $q->whereNull('sede_id'), fn ($q) => $q->where('sede_id', $sede))->value('valor');

        return $v === null ? null : (string) $v;
    }
}
