<?php

declare(strict_types=1);

namespace App\Modules\Erp\Proyectos\Resumen;

use App\Modules\Nucleo\Cifras\Desglose;

/**
 * Un dato de una tarjeta del Resumen: «Comprometido · S/ 4,200.00». Con desglose, se toca y abre el panel deslizante
 * con sus filas (plan 2.61, D5: todo monto se toca). Observación 19.3 (MV-173): todo dato se toca y abre «De dónde
 * sale»: cómo se calcula en palabras simples (`como`) y sus filas, cada una con su enlace.
 */
final readonly class LineaResumen
{
    /**
     * @param  ?string  $tono  `success`, `warning`, `danger` o null (el de siempre): colores de Filament, nunca un código
     * @param  list<FilaDesglose>  $desglose
     */
    public function __construct(
        public string $etiqueta,
        public string $valor,
        public ?string $tono = null,
        public array $desglose = [],
        public ?string $nota = null,
        public ?string $como = null,
    ) {}

    /**
     * Observación 19.3 (MV-173): el arreglo de la nube «De dónde sale» de este dato.
     *
     * @return array<string, mixed>
     */
    public function deDondeSale(string $tarjeta): array
    {
        $d = Desglose::de($this->etiqueta, $this->valor)->porque((string) ($this->como ?? ''))->alcance($tarjeta);
        if ($this->nota !== null) {
            $d->cuenta($this->valor.' · '.$this->nota);
        }
        if ($this->desglose !== []) {
            $d->filas(['Lo que lo forma', 'Monto'], array_map(fn (FilaDesglose $f): array => ['celdas' => [$f->etiqueta, $f->valor], 'url' => $f->url, 'accion' => 'Abrir'], $this->desglose));
        }

        return $d->arreglo();
    }
}
