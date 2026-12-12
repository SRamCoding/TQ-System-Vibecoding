<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Services;

/**
 * Lo elegido en la portada de Cotizaciones (observación 20.4): el buscador, «Solo mías» y las casillas de cada grupo.
 * Dentro de un grupo, cualquiera de las marcadas; entre grupos, todas.
 */
final readonly class FiltrosCotizaciones
{
    /**
     * @param  list<string>  $revisar  «por-vencer», «vencidas»
     * @param  list<string>  $estados  claves de `PortadaCotizaciones::ESTADOS`
     * @param  list<int>  $clientes  ids de cuenta
     * @param  list<int>  $ejecutivos  ids de usuario
     */
    public function __construct(
        public string $texto = '',
        public bool $mias = false,
        public array $revisar = [],
        public array $estados = [],
        public array $clientes = [],
        public array $ejecutivos = [],
        /** Observación 21.2 (MV-179): los años del filtro «Periodo» (el de su alta). */
        public array $periodos = [],
    ) {}
}
