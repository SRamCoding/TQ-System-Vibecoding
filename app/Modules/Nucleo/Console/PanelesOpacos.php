<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Console;

use Illuminate\Console\Command;

/**
 * Observación 21.5 (MV-182): vigila que el encabezado y el pie de los paneles y ventanas no vuelvan a quedar
 * transparentes (el contenido se vería a través al desplazarse). Revisa el estilo global de paneles y las vistas de los
 * módulos: ninguna regla puede dar fondo transparente a `.fi-modal-header` o `.fi-modal-footer`. Sale con error si
 * alguna lo hace. En el repo original es una prueba de navegador que mide el color de fondo de los dos.
 */
final class PanelesOpacos extends Command
{
    protected $signature = 'nucleo:paneles-opacos';

    protected $description = 'Revisa que el encabezado y el pie de los paneles no sean transparentes';

    public function handle(): int
    {
        $malas = [];
        $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Modules'), \FilesystemIterator::SKIP_DOTS));

        foreach ($archivos as $archivo) {
            if (! str_ends_with((string) $archivo, '.blade.php') && ! str_ends_with((string) $archivo, '.css')) {
                continue;
            }
            preg_match_all('/([^{}]*)\{([^{}]*)\}/', (string) file_get_contents((string) $archivo), $reglas, PREG_SET_ORDER);
            foreach ($reglas as [, $selector, $cuerpo]) {
                if (preg_match('/fi-modal-(header|footer)/', $selector) === 1
                    && preg_match('/background(-color)?\s*:\s*(transparent|rgba?\([^)]*[\/,]\s*0\s*\)|none)/i', $cuerpo) === 1) {
                    $malas[] = str_replace(base_path().'/', '', (string) $archivo).': '.trim(preg_replace('/\s+/', ' ', $selector));
                }
            }
        }

        if ($malas !== []) {
            foreach ($malas as $m) {
                $this->error('Fondo transparente en '.$m);
            }

            return self::FAILURE;
        }
        $this->info('El encabezado y el pie de los paneles tienen fondo opaco.');

        return self::SUCCESS;
    }
}
