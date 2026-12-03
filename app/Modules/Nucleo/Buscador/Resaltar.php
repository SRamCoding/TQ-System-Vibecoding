<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Buscador;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Resalta lo buscado dentro de un texto, sin que importen tildes ni mayúsculas (observaciones 15.2 y 15.7). Cada
 * palabra buscada se marca con `<mark>`; el resto del texto se escapa.
 */
final class Resaltar
{
    public static function en(?string $texto, string $buscado, string $clase = 'tq-marca'): HtmlString
    {
        $texto = (string) $texto;
        // Letra por letra, para que cada posición coincida con la del texto original (á → a, ñ → n; lo demás, igual).
        $plano = implode('', array_map(fn (string $c): string => mb_strlen($a = mb_strtolower(Str::ascii($c))) === 1 ? $a : mb_strtolower($c), mb_str_split($texto)));
        $marcas = [];
        foreach (preg_split('/\s+/u', trim($buscado)) ?: [] as $palabra) {
            $p = mb_strtolower(Str::ascii($palabra));
            if ($p === '') {
                continue;
            }
            for ($i = mb_strpos($plano, $p); $i !== false; $i = mb_strpos($plano, $p, $i + 1)) {
                $marcas[] = [$i, $i + mb_strlen($p)];
            }
        }
        if ($marcas === []) {
            return new HtmlString(e($texto));
        }
        usort($marcas, fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $html = '';
        $desde = 0;
        foreach ($marcas as [$a, $b]) {
            $a = max($a, $desde);
            if ($b <= $a) {
                continue;
            }
            $html .= e(mb_substr($texto, $desde, $a - $desde)).'<mark class="'.e($clase).'">'.e(mb_substr($texto, $a, $b - $a)).'</mark>';
            $desde = $b;
        }

        return new HtmlString($html.e(mb_substr($texto, $desde)));
    }
}
