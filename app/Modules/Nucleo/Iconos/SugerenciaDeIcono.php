<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Iconos;

use App\Modules\Nucleo\Ia\ClienteAnthropic;
use App\Modules\Nucleo\Ia\PedidoModeloIa;
use Illuminate\Support\Str;
use Throwable;

/**
 * Observación 21.9 (MV-186): sugiere el ícono de un nombre (un rubro, una partida). Si hay clave de Anthropic en el
 * .env, lo pregunta a la IA con la lista cerrada de claves (regla 9: la IA sugiere, la persona confirma); sin clave, o si
 * la IA no responde, por las palabras de cada ícono. Atajo, como `LectorDeNotas`: llama al cliente del modelo directo,
 * sin el proceso registrado ni la cola del núcleo.
 */
final readonly class SugerenciaDeIcono
{
    /** @return array{icono: Icono, por_ia: bool} */
    public function para(string $nombre, bool $conIa = true): array
    {
        $nombre = trim($nombre);

        if ($nombre === '') {
            return ['icono' => Icono::POR_DEFECTO, 'por_ia' => false];
        }

        if ($conIa && ($ia = $this->porIa($nombre)) !== null) {
            return ['icono' => $ia, 'por_ia' => true];
        }

        return ['icono' => $this->porPalabras($nombre), 'por_ia' => false];
    }

    public function porPalabras(string $nombre): Icono
    {
        $texto = ' '.Str::lower(Str::ascii($nombre)).' ';
        $mejor = Icono::POR_DEFECTO;
        $puntos = 0;

        foreach (Icono::cases() as $icono) {
            $p = 0;

            foreach ($icono->palabras() as $palabra) {
                if (str_contains($texto, $palabra)) {
                    // Una frase pesa más que una palabra suelta; la primera palabra del nombre, más que las demás.
                    $p += 10 + mb_strlen($palabra) + (str_starts_with(ltrim($texto), $palabra) ? 5 : 0);
                }
            }

            if ($p > $puntos) {
                [$mejor, $puntos] = [$icono, $p];
            }
        }

        return $mejor;
    }

    private function porIa(string $nombre): ?Icono
    {
        $clave = (string) (config('nucleo.ia.claves')['IA_CLAVE_ANTHROPIC'] ?? '');

        if ($clave === '') {
            return null;
        }

        try {
            $opciones = array_map(fn (Icono $i): string => $i->value.' ('.$i->etiqueta().')', Icono::cases());
            $r = app(ClienteAnthropic::class)->llamar(new PedidoModeloIa(
                (string) config('nucleo.ia.modelo_notas', 'claude-haiku-5-5'), 60,
                'Elige el ícono que mejor representa este rubro de gasto de una empresa peruana. Responde solo con una de estas claves: '.implode(', ', $opciones).'.',
                'Rubro: '.$nombre, [],
                ['type' => 'object', 'properties' => ['icono' => ['type' => 'string', 'enum' => array_map(fn (Icono $i): string => $i->value, Icono::cases())]], 'required' => ['icono']],
                20,
            ), $clave);

            return Icono::tryFrom((string) ($r->salida['icono'] ?? ''));
        } catch (Throwable) {
            return null;
        }
    }
}
