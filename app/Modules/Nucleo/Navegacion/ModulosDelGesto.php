<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Navegacion;

use App\Modules\Nucleo\Filament\BarraModulos;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\NavegacionService;

/**
 * Observación 26.8 (MV-249, MV-250): los módulos que recorre el cambio de módulo (de uno en uno y la ventana con Alt),
 * en el orden de la barra lateral y solo los que la persona ve. Todo sale del registro de procesos: nombre, ícono y
 * descripción (Proceso o la caja), la franja con su etiqueta y sus colores (Franja + AcentoDeFranja). La pieza del
 * navegador no escribe ningún color ni ícono a mano.
 */
final class ModulosDelGesto
{
    /**
     * @return array{franjas: list<array<string, string>>, modulos: list<array<string, string>>}
     */
    public static function para(?User $usuario): array
    {
        if ($usuario === null) {
            return ['franjas' => [], 'modulos' => []];
        }

        $navegacion = app(NavegacionService::class);
        $ocultos = $navegacion->ocultos($usuario);
        $estacion = EstacionDeLaApariencia::para($usuario);
        $franjas = [];
        $modulos = [];

        foreach ($navegacion->porFranja($navegacion->cajasDeProceso($usuario)) as $seccion) {
            /** @var Franja $franja */
            $franja = $seccion['franja'];
            $cajas = array_values(array_filter($seccion['cajas'], fn (CajaModulo $c): bool => ! in_array($c->clave, $ocultos, true)));

            if ($cajas === []) {
                continue;
            }

            $franjas[] = ['clave' => $franja->value, 'etiqueta' => $franja->etiqueta(), ...self::colores($franja, $estacion)];

            foreach ($cajas as $caja) {
                $proceso = Proceso::tryFrom($caja->clave);
                $modulos[] = [
                    'clave' => $caja->clave, 'nombre' => $caja->nombre, 'url' => $caja->url, 'franja' => $franja->value,
                    'descripcion' => rtrim((string) ($proceso?->descripcion() ?? $caja->descripcion ?? ''), '.'),
                    'icono' => self::icono($proceso?->icono() ?? $caja->icono),
                ];
            }
        }

        return ['franjas' => $franjas, 'modulos' => $modulos];
    }

    /**
     * Los colores de una franja para el aviso y la ventana: `fondo` y `tinta` del aviso (BarraModulos::colores);
     * `fuerte` (el tono que lleva texto blanco, el del modo claro), `claro` (el tono claro del modo oscuro), `tinte` (la
     * isla en modo claro).
     *
     * @return array{fondo: string, tinta: string, fuerte: string, claro: string, tinte: string}
     */
    public static function colores(Franja $franja, mixed $estacion): array
    {
        $area = $franja->areaDeColor();
        $claro = AcentoDeFranja::paleta($area, 'claro', $estacion);

        return [...BarraModulos::colores($franja, $estacion), 'fuerte' => $claro[600], 'tinte' => $claro[100],
            'claro' => vsprintf('oklch(%.3F %.3F %.1F)', AcentoDeFranja::tono($area, 'oscuro', $estacion, 'texto_oscuro'))];
    }

    private static function icono(string $nombre): string
    {
        try {
            return svg($nombre)->toHtml();
        } catch (\Throwable) {
            return svg('heroicon-o-squares-2x2')->toHtml();
        }
    }
}
