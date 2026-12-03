<?php

declare(strict_types=1);

namespace App\Modules\Crm\Licitaciones\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Observación 13.1 (MV-120): terminó una lectura del SEACE. Reacciona: el aviso en la campana. */
final readonly class LecturaSeaceTermino
{
    use Dispatchable;

    public function __construct(public string $conexion, public int $aBandeja, public int $leidas, public ?string $error) {}
}
