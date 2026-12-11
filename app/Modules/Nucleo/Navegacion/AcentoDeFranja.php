<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Navegacion;

use App\Modules\Nucleo\Enums\Temporada;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\NavegacionService;

/**
 * Observación 18.9 (MV-160): cada módulo se viste con el color de su franja. Dentro de cualquier caja de una franja, su
 * color es el acento de toda la pantalla: la paleta `primary` de Filament (botón principal, pestaña activa, chips
 * elegidos, enlaces, interruptores y casillas, foco, barras neutras) se reemplaza por la de la franja, y la franja de
 * 4 px bajo la barra superior se arma con sus tonos. Fuera de todo módulo (el inicio) no cambia nada.
 *
 * El matiz es el del área de la franja (ColoresMarca) o, en una estación que lo cambia, el de la estación
 * (`EstiloEstacion::MATIZ_DE_ESTACION`: en verano el morado de De Apoyo pasa a coral). Lo que se escribe aquí es la
 * claridad y la croma de los tres tonos que llevan texto o van detrás de texto blanco, elegidos para AA (4,5:1) en
 * claro y en oscuro y en cada estación; `php artisan nucleo:contraste-acentos` lo comprueba. Los colores con juicio
 * (verde, ámbar, rojo) no son `primary`: no cambian.
 */
final class AcentoDeFranja
{
    /**
     * Por área, [claridad, croma] de: `claro` (tono 600 en modo claro: fondo del botón con texto blanco y texto de
     * enlaces y pestañas sobre el fondo claro), `oscuro` (tono 600 en modo oscuro: fondo del botón con texto blanco) y
     * `texto_oscuro` (tono 400: enlaces, pestañas y foco sobre el fondo oscuro). Gris de Plataforma y dorado de Mien
     * con más cuidado: el gris casi sin croma y el dorado oscurecido hasta ocre para que el blanco se lea encima.
     */
    private const array TONOS = [
        'personal' => ['claro' => [0.50, 0.105], 'oscuro' => [0.50, 0.105], 'texto_oscuro' => [0.84, 0.14]],
        // Estratégicos: el azul noche exacto en claro y los dos azules del modo oscuro de siempre (ColoresMarca).
        'nucleo' => ['claro' => [0.245, 0.169], 'oscuro' => [0.40, 0.20], 'texto_oscuro' => [0.70, 0.15]],
        'erp' => ['claro' => [0.50, 0.095], 'oscuro' => [0.48, 0.09], 'texto_oscuro' => [0.84, 0.13]],
        'crm' => ['claro' => [0.48, 0.16], 'oscuro' => [0.48, 0.16], 'texto_oscuro' => [0.80, 0.11]],
        // MV-165: Plataforma (el módulo Sistema) en índigo vivo, entre el azul y el morado de la marca (reemplaza el azul
        // pizarra de MV-164, que se veía muy gris).
        'plataforma' => ['claro' => [0.50, 0.17], 'oscuro' => [0.50, 0.17], 'texto_oscuro' => [0.77, 0.12]],
    ];

    /** MV-165: el matiz del índigo de Sistema: entre el azul noche (264) y el morado de la marca (~290). */
    public const float MATIZ_SISTEMA = 274.0;

    /** Las claridades del resto de la paleta (los tonos que no llevan texto); la croma sale de la del tono 600. */
    private const array ESCALA = [50 => [0.97, 0.10], 100 => [0.94, 0.20], 200 => [0.88, 0.38], 300 => [0.79, 0.62], 500 => [0.60, 1.0],
        700 => [-0.05, 0.95], 800 => [-0.10, 0.85], 900 => [-0.15, 0.70], 950 => [-0.20, 0.55]];

    /** El fondo de la pantalla con el que se mide el contraste del texto: claro (perla) y oscuro (gris carbón). */
    public const array FONDOS = ['claro' => [0.97, 0.005, 85.0], 'oscuro' => [0.25, 0.005, 285.8]];

    /** La franja de la pantalla que se está viendo, o null fuera de todo módulo (el inicio). Mien es la franja Personal. */
    public static function deRuta(User $usuario, string $ruta): ?Franja
    {
        $ruta = '/'.trim($ruta, '/');

        if ($ruta === '/mien' || str_starts_with($ruta, '/mien/')) {
            return Franja::Personal;
        }

        $proceso = app(NavegacionService::class)->procesoDeRuta($usuario, $ruta);

        return $proceso === null ? null : $proceso['proceso']->franja();
    }

    /** El matiz del acento: el de la estación si la estación lo cambia; si no, el del área. */
    public static function matiz(AreaModulo $area, string $tema, ?Temporada $estacion): float
    {
        // MV-165: el acento de Plataforma es índigo, no el matiz del gris de la marca; no cambia con la estación.
        if ($area === AreaModulo::Plataforma) {
            return self::MATIZ_SISTEMA;
        }

        return EstiloEstacion::MATIZ_DE_ESTACION[$estacion->value ?? ''][$area->value] ?? ColoresMarca::matizDeArea($area, $tema);
    }

    /**
     * Un tono de la paleta como [L, C, h], con la croma recortada a la pantalla.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    public static function tono(AreaModulo $area, string $tema, ?Temporada $estacion, string $cual): array
    {
        $matiz = self::matiz($area, $tema, $estacion);
        [$l, $c] = self::TONOS[$area->value][$cual];

        return [$l, min($c, Oklch::cromaMaxima($l, $matiz)), $matiz];
    }

    /**
     * La paleta `primary` entera (50–950) de un tema, como `oklch(…)`.
     *
     * @return array<int, string>
     */
    public static function paleta(AreaModulo $area, string $tema, ?Temporada $estacion): array
    {
        [$l6, $c6, $h] = self::tono($area, $tema, $estacion, $tema === 'claro' ? 'claro' : 'oscuro');
        $paleta = [];

        foreach (self::ESCALA as $n => [$l, $factor]) {
            $claridad = $l < 0 ? max(0.12, $l6 + $l) : $l;
            $paleta[$n] = [$claridad, min($c6 * $factor, Oklch::cromaMaxima($claridad, $h)), $h];
        }
        $paleta[600] = [$l6, $c6, $h];
        $paleta[400] = $tema === 'oscuro' ? self::tono($area, $tema, $estacion, 'texto_oscuro') : [0.66, min($c6 * 0.85, Oklch::cromaMaxima(0.66, $h)), $h];
        ksort($paleta);

        return array_map(fn (array $t): string => vsprintf('oklch(%.3F %.3F %.1F)', $t), $paleta);
    }

    /**
     * El CSS del acento de una franja: la paleta `primary` en claro y en oscuro (el 600 y el 400 con el tinte del
     * ambiente, como en `colores-ambiente`) y la franja de 4 px con sus tonos. Va en el cuerpo de la página: al cambiar
     * de pantalla sin recargar, se reemplaza.
     */
    public static function css(Franja $franja, ?Temporada $estacion): string
    {
        $area = $franja->areaDeColor();
        $reglas = [];

        foreach (['claro' => 'html:root[data-tq-franja]', 'oscuro' => 'html.dark[data-tq-franja]'] as $tema => $selector) {
            $paleta = self::paleta($area, $tema, $estacion);
            $variables = [];
            foreach ($paleta as $n => $color) {
                $variables[] = in_array($n, [400, 600], true)
                    ? "--primary-{$n}: color-mix(in oklch, {$color} calc(100% - var(--tq-tinte-p, 0%)), var(--tq-tinte, {$color}));"
                    : "--primary-{$n}: {$color};";
            }
            $variables[] = "--tq-acento-franja: {$paleta[$tema === 'claro' ? 600 : 400]};";
            $reglas[] = $selector.' { '.implode(' ', $variables).' }';
            // La franja bajo la barra superior: el mismo degradado de izquierda a derecha, en los tonos de la franja. MV-165:
            // en Sistema, lo que hace funcionar todo, los tres colores de la marca (turquesa, azul, morado).
            $reglas[] = $area === AreaModulo::Plataforma
                ? "{$selector} .tq-franja { background: linear-gradient(90deg, ".ColoresMarca::TURQUESA.", {$paleta[500]}, ".ColoresMarca::MORADO.') !important; }'
                : "{$selector} .tq-franja { background: linear-gradient(90deg, {$paleta[200]}, {$paleta[400]}, {$paleta[600]}, {$paleta[300]}) !important; }";
            // MV-165: dentro de Sistema, su título y sus cajas también toman el índigo (en el inicio su caja sigue gris).
            if ($area === AreaModulo::Plataforma) {
                $tono = $paleta[$tema === 'claro' ? 600 : 400];
                $reglas[] = "{$selector} :is(.tq-proceso, .tq-portada-proceso)[data-area=\"plataforma\"] { --tq-f: {$tono} !important; --tq-f-texto: {$tono} !important; }";
                $reglas[] = "{$selector} [data-tq-area=\"plataforma\"] { --tq-area-activo: {$tono}; --tq-area-activo-oscuro: {$tono}; }";
            }
        }

        return implode("\n", $reglas);
    }

    /** Lo que va en la página: marca `<html>` con la franja y pone su estilo; fuera de un módulo, quita la marca. */
    public static function html(?User $usuario, string $ruta): string
    {
        $franja = $usuario === null ? null : self::deRuta($usuario, $ruta);

        if ($franja === null) {
            return '<script>document.documentElement.removeAttribute("data-tq-franja"); document.documentElement.removeAttribute("data-tq-proceso")</script>';
        }

        $estacion = EstacionDeLaApariencia::para($usuario);
        // Observación 21.4 (MV-181): `<html>` lleva también el proceso de la pantalla (`data-tq-proceso`), para que un
        // proceso cambie el sentido de un color sin tocar los demás (en Techquk, lo que falta para la meta y lo
        // proyectado van en el acento: `--tq-falta-meta` y `--tq-proyectado`, en colores-ambiente).
        $proceso = self::procesoDeRuta($usuario, $ruta);
        $marcaProceso = $proceso === null
            ? 'document.documentElement.removeAttribute("data-tq-proceso")'
            : 'document.documentElement.dataset.tqProceso = '.json_encode($proceso);

        return '<style data-tq-acento>'.self::css($franja, $estacion).'</style>'
            .'<script>document.documentElement.dataset.tqFranja = '.json_encode($franja->value).'; '.$marcaProceso.'</script>';
    }

    /** MV-181: la clave del proceso de la pantalla (techquk, finanzas…), o null fuera de un proceso. */
    public static function procesoDeRuta(User $usuario, string $ruta): ?string
    {
        $ruta = '/'.trim($ruta, '/');
        if ($ruta === '/mien' || str_starts_with($ruta, '/mien/')) {
            return 'mien';
        }
        $proceso = app(NavegacionService::class)->procesoDeRuta($usuario, $ruta);

        return $proceso === null ? null : $proceso['proceso']->value;
    }

    /**
     * El contraste de cada acento, por franja, tema y estación: blanco sobre el botón y el texto del acento sobre el
     * fondo. AA pide 4,5:1 en los dos.
     *
     * @return list<array{franja: string, tema: string, estacion: string, boton: float, texto: float}>
     */
    public static function contrastes(): array
    {
        $filas = [];
        $blanco = 1.0;

        foreach (Franja::cases() as $franja) {
            foreach (['claro', 'oscuro'] as $tema) {
                foreach ([null, ...Temporada::cases()] as $estacion) {
                    $area = $franja->areaDeColor();
                    $boton = Oklch::luminancia(...self::tono($area, $tema, $estacion, $tema === 'claro' ? 'claro' : 'oscuro'));
                    $texto = Oklch::luminancia(...self::tono($area, $tema, $estacion, $tema === 'claro' ? 'claro' : 'texto_oscuro'));
                    $fondo = Oklch::luminancia(...self::FONDOS[$tema]);
                    $filas[] = ['franja' => $franja->value, 'tema' => $tema, 'estacion' => $estacion->value ?? 'sin estación',
                        'boton' => round(Oklch::contraste($blanco, $boton), 2), 'texto' => round(Oklch::contraste($texto, $fondo), 2)];
                }
            }
        }

        return $filas;
    }
}
