<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Mien;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;

/**
 * Observación 14.1 (MV-126): una acción que resuelve un pendiente ahí mismo, en Mien (aprobar un gasto, programar un
 * pago, firmar). La registra el módulo dueño; Mien solo la llama con los argumentos del pendiente. `formulario` devuelve
 * los campos (o [] si no pide nada) y `hacer` la ejecuta con lo llenado; si falla, lanza RuntimeException con el motivo.
 */
final readonly class AccionMien
{
    /**
     * @param  Closure(array<string, mixed>): list<Component|Field>  $formulario
     * @param  Closure(array<string, mixed>, array<string, mixed>): void  $hacer
     */
    public function __construct(
        public string $clave,
        public string $titulo,
        public Closure $formulario,
        public Closure $hacer,
        public string $exito = 'Hecho.',
        /** Permiso para ejecutarla (además de que el pendiente le llegue). */
        public ?string $permiso = null,
    ) {}
}
