<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AcentoDeFranja;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\EstacionDeLaApariencia;
use App\Modules\Nucleo\Navegacion\Franja;
use App\Modules\Nucleo\Navegacion\Oklch;
use App\Modules\Nucleo\Services\NavegacionService;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Livewire\Livewire;

/**
 * La barra lateral de módulos (plan 1.4f, D5): se arma con las cajas, no con la navegación automática de Filament.
 * Observación 18.5 (MV-159): siempre angosta (solo íconos, el nombre al pasar el mouse) y la flecha junto al logo la
 * muestra u oculta (`FlechaBarraLateral`); ya no hay «Barra de módulos» en el menú del avatar. Oculta, `<html>` lleva
 * `tq-barra-oculta` y el CSS de la vista `navegacion` la esconde. Qué módulos se ven lo decide NavegacionService.
 */
final class BarraModulos
{
    /**
     * La navegación del panel: un grupo por área con los permitidos. Sin permitidos, sin barra.
     */
    public static function navegacion(?User $usuario): NavigationBuilder|false
    {
        $navegacion = app(NavegacionService::class);
        $permitidos = $usuario === null ? [] : $navegacion->cajasDeProceso($usuario);

        if ($usuario === null || $permitidos === []) {
            return false;
        }

        $ocultos = $navegacion->ocultos($usuario);
        $estacion = EstacionDeLaApariencia::para($usuario);
        $grupos = array_map(
            fn (array $seccion): NavigationGroup => NavigationGroup::make($seccion['franja']->etiqueta())
                ->extraSidebarAttributes(['data-tq-area' => $seccion['franja']->areaDeColor()->value])
                ->items(array_map(fn (CajaModulo $caja): NavigationItem => self::item($caja, in_array($caja->clave, $ocultos, true), $usuario, self::colores($seccion['franja'], $estacion)), $seccion['cajas'])),
            $navegacion->porFranja($permitidos),
        );

        return (new NavigationBuilder)->groups($grupos);
    }

    /** MV-159: la flecha que muestra u oculta la barra lateral (gancho antes del logo). */
    public static function flecha(): string
    {
        return self::usuario() === null ? '' : Livewire::mount(FlechaBarraLateral::class);
    }

    /**
     * Observación 26.8 (MV-248): el color de la franja del módulo para el aviso al cambiar y la ventana de módulos: el
     * tono que lleva texto blanco (AcentoDeFranja, ya medido para AA). Mien, dorado de verdad con la tinta oscura de su
     * propia paleta (el blanco no se lee sobre el dorado).
     *
     * @return array{fondo: string, tinta: string}
     */
    public static function colores(Franja $franja, mixed $estacion): array
    {
        $paleta = AcentoDeFranja::paleta($franja->areaDeColor(), 'claro', $estacion);

        if ($franja !== Franja::Personal) {
            return ['fondo' => $paleta[600], 'tinta' => '#fff'];
        }

        [, , $matiz] = AcentoDeFranja::tono($franja->areaDeColor(), 'claro', $estacion, 'claro');

        return ['fondo' => sprintf('oklch(0.800 %.3F %.1F)', min(0.15, Oklch::cromaMaxima(0.80, $matiz)), $matiz), 'tinta' => $paleta[900]];
    }

    /** @param  array{fondo: string, tinta: string}  $colores */
    private static function item(CajaModulo $caja, bool $oculto, User $usuario, array $colores): NavigationItem
    {
        $ruta = self::ruta($caja->url);

        return NavigationItem::make($caja->nombre)
            ->url($caja->url)
            ->icon($caja->icono)
            // Activo en su portada y en sus pantallas internas (MV-020).
            ->isActiveWhen(fn (): bool => str_starts_with(self::rutaActual().'/', rtrim($ruta, '/').'/')
                || (app(NavegacionService::class)->procesoDeRuta($usuario, self::rutaActual())['caja'] ?? null)?->clave === $caja->clave)
            ->extraAttributes(array_filter([
                'data-modulo' => $caja->clave,
                'data-tq-barra' => true,
                'data-tq-fondo' => $colores['fondo'],
                'data-tq-tinta' => $colores['tinta'],
                'class' => $oculto ? 'tq-oculto' : null,
            ]));
    }

    /**
     * La ruta de la página que se está viendo, también en una petición de Livewire (que va a otra URL): así una pieza que
     * Livewire redibuja (la barra superior tras `refresh-topbar`) sigue sabiendo dónde está la persona.
     */
    public static function rutaActual(): string
    {
        return self::ruta(Livewire::originalUrl());
    }

    /** La casa del celular (D10): en cualquier pantalla menos el inicio. */
    public static function irAlInicio(): string
    {
        $inicio = Filament::getHomeUrl() ?? '/';

        return self::rutaActual() === self::ruta($inicio) ? '' : view('nucleo::filament.ir-al-inicio', ['url' => $inicio])->render();
    }

    private static function ruta(string $url): string
    {
        $ruta = parse_url($url, PHP_URL_PATH);

        return '/'.trim(is_string($ruta) ? $ruta : '', '/');
    }

    private static function usuario(): ?User
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User ? $usuario : null;
    }
}
