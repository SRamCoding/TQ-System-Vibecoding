<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Filament\Pages;

use App\Modules\Erp\Finanzas\Filament\Concerns\MargenPorProyecto;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\ProyeccionCaja;
use App\Modules\Erp\Tableros\Services\AnioContraAnio;
use App\Modules\Erp\Tableros\Services\AsiVaTechquk as Datos;
use App\Modules\Erp\Tableros\Services\CoberturaEmpresa;
use App\Modules\Erp\Tableros\Services\PorLineaDeProducto;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;

/**
 * Observación 16.2.1 (MV-138): la portada del proceso Techquk, «Así va Techquk · <año>». Arriba, la barra del proceso
 * con sus cinco cajas; debajo, la empresa entera: cuatro cifras del año, la caja de los próximos 6 meses y lo que
 * viene; y (MV-162) «Margen por proyecto», lo que era «¿Cuánto se ganó?». MV-200: «Por línea de producto» (margen por
 * línea y mezcla de lo vendido). Toda cifra abre su «De dónde sale». Mien es lo mío de hoy; Techquk es la empresa.
 */
final class AsiVaTechquk extends Page
{
    use MargenPorProyecto;
    use TieneDeDondeSale;

    protected static ?string $slug = 'techquk';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'tableros::techquk.portada';

    /** MV-180: «Año contra año» muestra los últimos cinco años; «Ver todos» los abre todos. */
    public bool $todosLosAnios = false;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(FinanzasService::PERMISO_VER);
    }

    public function getTitle(): string
    {
        return 'Así va Techquk · '.$this->anioMargen();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $d = app(Datos::class);

        // MV-162: debajo, la sección «Margen por proyecto» (lo que era «¿Cuánto se ganó?»).
        // MV-188: «Cobertura de la empresa», una cifra más en la fila de arriba.
        // MV-179: «Años anteriores» ofrece los mismos años que «Año contra año» (los que tienen venta, facturación, cobro
        // o margen); un año sin nada de eso mostraría la pantalla en cero.
        $anioContraAnio = app(AnioContraAnio::class)->filas(); // MV-180

        return ['cifras' => [...$d->cifras($this->anioMargen()), app(CoberturaEmpresa::class)->cifra($this->anioMargen())], 'curva' => app(ProyeccionCaja::class)->curva(), 'viene' => $d->loQueViene(), 'margen' => $this->datosMargen(),
            'anioContraAnio' => $anioContraAnio, 'conDatos' => array_column($anioContraAnio, 'anio'), 'anioElegido' => $this->anioMargen(),
            // MV-200 (D4): «Por línea de producto», con el mismo año del selector.
            'porLinea' => app(PorLineaDeProducto::class)->datos($this->anioMargen())];
    }

    /**
     * MV-162: la dirección de la sección «Margen por proyecto», con su vista, filtro o grupo si se dan.
     *
     * @param  array<string, string>  $parametros
     */
    public static function urlMargen(array $parametros = []): string
    {
        return self::getUrl($parametros).'#margen-por-proyecto';
    }

    /** MV-146: la nube «De dónde sale» de cada cifra (el mismo cálculo que la cifra). */
    protected function desglose(array $arguments): ?array
    {
        $clave = (string) ($arguments['clave'] ?? '');

        return match (true) {
            str_starts_with($clave, 'viene-') => app(Datos::class)->desgloseViene($clave),
            str_starts_with($clave, 'mes-') => app(ProyeccionCaja::class)->desgloseMes(substr($clave, 4)),
            $clave === 'costo' => $this->desgloseCosto(),
            str_starts_with($clave, 'plp-') => app(PorLineaDeProducto::class)->desglose($this->anioMargen(), $clave), // MV-200
            $clave === 'cobertura' => app(CoberturaEmpresa::class)->desglose($this->anioMargen()), // MV-188
            str_starts_with($clave, 'aca-') && str_ends_with($clave, '-cobertura') => app(CoberturaEmpresa::class)->desglose((int) explode('-', $clave)[1]),
            // MV-180: «Año contra año»: aca-<año>-<cifra>; el cumplimiento de una meta abre la cifra que se mide.
            str_starts_with($clave, 'aca-') => app(Datos::class)->desglose((int) explode('-', $clave)[1], ['meta_ventas' => 'vendido', 'meta_margen' => 'margen'][explode('-', $clave, 3)[2]] ?? explode('-', $clave, 3)[2]),
            default => app(Datos::class)->desglose($this->anioMargen(), $clave),
        };
    }
}
