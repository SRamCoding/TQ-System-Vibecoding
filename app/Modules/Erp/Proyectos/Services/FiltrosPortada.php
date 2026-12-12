<?php

declare(strict_types=1);

namespace App\Modules\Erp\Proyectos\Services;

/**
 * Lo elegido en la portada de proyectos (plan 2.61, D4): el texto del buscador y las opciones marcadas de cada grupo.
 * Dentro de un grupo, cualquiera de las marcadas; entre grupos, todas.
 */
final readonly class FiltrosPortada
{
    public const array ORDENES = ['recientes' => 'Más recientes', 'fin' => 'Fin más cercano', 'nombre' => 'Por nombre'];

    /** Observación 21.2 (MV-179): al entrar se ve lo vivo; lo cerrado y lo anulado, marcándolo en «Estado». */
    public const array ESTADOS_VIVOS = ['en_preparacion', 'en_ejecucion'];

    /** El año de un proyecto para el filtro «Periodo»: el de su inicio; si no tiene, el de su alta. */
    public const string ANIO_SQL = 'extract(year from coalesce(proyectos.fecha_inicio, proyectos.created_at))::int';

    /**
     * @param  list<string>  $estados  códigos de estado
     * @param  list<int>  $jefes
     * @param  list<string>  $salud  claves de `RegistroFiltrosSalud`
     */
    public function __construct(
        public string $texto = '',
        public array $estados = [],
        public array $jefes = [],
        public array $salud = [],
        /** Observación 20.2 (MV-175): las líneas de solución (ids) y el origen («contrato», «interno»). */
        public array $lineas = [],
        public array $origenes = [],
        public bool $mios = false,
        public string $orden = 'recientes',
        /** Observación 21.2 (MV-179): los años del filtro «Periodo» (el de su inicio; si no tiene, el de su alta). */
        public array $periodos = [],
    ) {}
}
