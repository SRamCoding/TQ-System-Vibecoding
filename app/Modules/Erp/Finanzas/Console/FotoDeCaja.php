<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Console;

use App\Modules\Erp\Finanzas\Services\ProyeccionCaja;
use Illuminate\Console\Command;

/** Observación 17.2 (MV-154): al empezar cada mes, la foto de la proyección de caja (lo «esperado»). */
final class FotoDeCaja extends Command
{
    protected $signature = 'caja:foto {mes? : Y-m; por defecto, el de hoy}';

    protected $description = 'Guarda la foto de la proyección de caja del mes (lo esperado de los meses que vienen).';

    public function handle(ProyeccionCaja $caja): int
    {
        $n = $caja->guardarFoto($this->argument('mes'));
        $this->info("Foto guardada: {$n} meses.");

        return self::SUCCESS;
    }
}
