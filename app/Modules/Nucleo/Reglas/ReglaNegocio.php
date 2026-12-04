<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Reglas;

use Closure;

/**
 * Observación 16.2.6 (MV-145): una regla del negocio escrita como frase («Una cotización con margen menor a {minimo}
 * necesita la aprobación de Gerencia.»). Cada {token} es un parámetro de verdad (`valores`: token => [parametro,
 * formato]); cambiar la regla cambia esos parámetros. `afecta(valores)` dice a cuántas cosas abiertas toca hoy;
 * `impacto(antes, despues)` dice qué cambiaría antes de guardar. Formatos: `pct`, `soles`, `numero`, `horas`.
 */
final readonly class ReglaNegocio
{
    /**
     * @param  array<string, array{0: string, 1: string}>  $valores
     * @param  (Closure(array<string, string>): ?string)|null  $afecta
     * @param  (Closure(array<string, string>, array<string, string>): ?string)|null  $impacto
     */
    public function __construct(
        public string $clave,
        public string $tema,
        public string $frase,
        public array $valores,
        public ?Closure $afecta = null,
        public ?Closure $impacto = null,
        public int $orden = 50,
    ) {}
}
