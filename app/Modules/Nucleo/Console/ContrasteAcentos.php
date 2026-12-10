<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Console;

use App\Modules\Nucleo\Navegacion\AcentoDeFranja;
use Illuminate\Console\Command;

/**
 * Observación 18.9 (MV-160): revisa el contraste AA de cada acento de franja, en claro y oscuro y en cada estación:
 * texto blanco sobre el botón y el acento como texto sobre el fondo. Sale con error si alguno baja de 4,5:1. En el repo
 * original es una prueba.
 */
final class ContrasteAcentos extends Command
{
    protected $signature = 'nucleo:contraste-acentos';

    protected $description = 'Revisa el contraste AA del acento de cada franja (claro, oscuro, estaciones)';

    public function handle(): int
    {
        $filas = AcentoDeFranja::contrastes();
        $this->table(['Franja', 'Tema', 'Estación', 'Blanco sobre botón', 'Acento sobre fondo'], array_map(fn (array $f): array => [
            $f['franja'], $f['tema'], $f['estacion'], ($f['boton'] < 4.5 ? '✗ ' : '').$f['boton'], ($f['texto'] < 4.5 ? '✗ ' : '').$f['texto'],
        ], $filas));
        $malas = array_filter($filas, fn (array $f): bool => $f['boton'] < 4.5 || $f['texto'] < 4.5);

        if ($malas !== []) {
            $this->error(count($malas).' combinaciones bajo 4,5:1.');

            return self::FAILURE;
        }
        $this->info('Todas en AA (4,5:1 o más).');

        return self::SUCCESS;
    }
}
