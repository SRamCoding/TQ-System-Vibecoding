<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Console;

use App\Modules\Nucleo\Navegacion\AcentoDeFranja;
use App\Modules\Nucleo\Navegacion\ColoresMarca;
use App\Modules\Nucleo\Navegacion\Oklch;
use Illuminate\Console\Command;

/**
 * Observación 18.9 (MV-160): revisa el contraste AA de cada acento de franja, en claro y oscuro y en cada estación:
 * texto blanco sobre el botón y el acento como texto sobre el fondo. Sale con error si alguno baja de 4,5:1. En el repo
 * original es una prueba. MV-169: también que el ámbar no se acerque al coral.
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

        // MV-169: el ámbar no se acerca al coral (en tono y en luminosidad) y su texto se lee (AA) sobre el fondo.
        $ambar = self::ambarContraCoral();
        $this->table(['Tema', 'Distancia ámbar–coral (≥ 0.12)', 'Contraste ámbar–coral (≥ 1.4)', 'Texto ámbar sobre fondo (≥ 4.5)'], array_map(fn (array $f): array => [
            $f['tema'], ($f['distancia'] < 0.12 ? '✗ ' : '').$f['distancia'], ($f['luz'] < 1.4 ? '✗ ' : '').$f['luz'], ($f['texto'] < 4.5 ? '✗ ' : '').$f['texto'],
        ], $ambar));
        foreach ($ambar as $f) {
            if ($f['distancia'] < 0.12 || $f['luz'] < 1.4 || $f['texto'] < 4.5) {
                $malas[] = $f;
            }
        }

        if ($malas !== []) {
            $this->error(count($malas).' combinaciones bajo 4,5:1.');

            return self::FAILURE;
        }
        $this->info('Todas en AA (4,5:1 o más) y el ámbar lejos del coral.');

        return self::SUCCESS;
    }

    /**
     * MV-169: el ámbar contra el coral, en claro y en oscuro: su distancia en oklab, su diferencia de luminosidad
     * (contraste WCAG entre los dos) y el contraste del texto ámbar sobre el fondo.
     *
     * @return list<array{tema: string, distancia: float, luz: float, texto: float}>
     */
    public static function ambarContraCoral(): array
    {
        $fondos = ['claro' => '#F7F5F0', 'oscuro' => '#2E2B26'];
        $filas = [];
        foreach (['claro' => [ColoresMarca::AMBAR, ColoresMarca::CORAL], 'oscuro' => [ColoresMarca::AMBAR_OSCURO, ColoresMarca::CORAL_OSCURO]] as $tema => [$ambar, $coral]) {
            $filas[] = ['tema' => $tema, 'distancia' => round(Oklch::distancia($ambar, $coral), 3),
                'luz' => round(Oklch::contraste(Oklch::luminanciaHex($ambar), Oklch::luminanciaHex($coral)), 2),
                'texto' => round(Oklch::contraste(Oklch::luminanciaHex($ambar), Oklch::luminanciaHex($fondos[$tema])), 2)];
        }

        return $filas;
    }
}
