<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

/**
 * Lo elegido en la portada de Presupuestos (observación 20.4): el buscador, «Solo los míos» y las casillas de cada
 * grupo. Dentro de un grupo, cualquiera de las marcadas; entre grupos, todas.
 */
final readonly class FiltrosPresupuestos
{
    /**
     * @param  list<string>  $revisar  «sin-producto»
     * @param  list<string>  $estados  claves de `PortadaPresupuestos::ESTADOS`
     * @param  list<string>  $vinculos  claves de `PortadaPresupuestos::VINCULOS`
     * @param  list<int>  $clientes  party del cliente (0: interno)
     * @param  list<int>  $autores  ids de usuario
     */
    public function __construct(
        public string $texto = '',
        public bool $mios = false,
        public array $revisar = [],
        public array $estados = [],
        public array $vinculos = [],
        public array $clientes = [],
        public array $autores = [],
        /** Observación 21.2 (MV-179): los años del filtro «Periodo» (el de su alta). */
        public array $periodos = [],
    ) {}
}
