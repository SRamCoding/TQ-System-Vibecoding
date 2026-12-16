<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Services;

use App\Modules\Crm\Cotizaciones\CotizacionesServiceProvider;
use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Services\ParametrosService;

/**
 * Observación 23.1 (MV-200, D6): el margen objetivo y el mínimo con que se mide una cotización salen de la línea de
 * solución de su oportunidad; si la línea no tiene, del parámetro global de hoy (25 % y 22 %). Sin nada cargado en las
 * líneas, todo funciona como antes.
 */
final readonly class MargenesDeLinea
{
    /** @return array{objetivo: string, minimo: string, propio: bool, linea: ?string} */
    public function deOportunidad(int $oportunidadId): array
    {
        $lineaId = app(OportunidadesService::class)->lineasDeSolucion([$oportunidadId])[$oportunidadId] ?? null;

        return $this->deLinea($lineaId);
    }

    /** @return array{objetivo: string, minimo: string, propio: bool, linea: ?string} */
    public function deLinea(?int $lineaId): array
    {
        $lineas = app(LineasSolucionService::class);
        $propios = $lineas->margenes($lineaId);
        $parametros = app(ParametrosService::class);

        return [
            'objetivo' => $propios['objetivo'] ?? (string) $parametros->decimal(CotizacionesServiceProvider::PARAMETRO_MARGEN_OBJETIVO),
            'minimo' => $propios['minimo'] ?? (string) $parametros->decimal(CotizacionesServiceProvider::PARAMETRO_MARGEN_MINIMO),
            'propio' => $propios['objetivo'] !== null || $propios['minimo'] !== null,
            'linea' => $lineaId === null ? null : ($lineas->opciones($lineaId)[$lineaId] ?? null),
        ];
    }
}
