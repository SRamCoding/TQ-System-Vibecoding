<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros;

use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Tableros\Filament\Pages\MiTablero;
use App\Modules\Nucleo\Anual\CosaDelAnio;
use App\Modules\Nucleo\Anual\RegistroCosasDelAnio;
use App\Modules\Nucleo\Mien\RegistroTableroMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t8-tableros): el tablero de inicio de cada rol (v4, parte 5). */
final class TablerosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [MiTablero::class, Filament\Pages\AsiVaTechquk::class, Filament\Pages\MetasDelAnio::class]);
    }

    public function boot(): void
    {
        // Observación 16.10 (MV-152): las metas son de lo que Gerencia fija cada año.
        $this->app->make(RegistroCosasDelAnio::class)->declarar(new CosaDelAnio(
            'metas', 'Metas del año', 'Techquk', Services\MetasEmpresa::PERMISO_FIJAR, 'Fija las metas de {anio}', 'Fijar metas',
            fn (int $anio): bool => app(Services\MetasEmpresa::class)->fijadas($anio), fn (int $anio): string => "/metas?anio={$anio}", 'heroicon-o-flag',
            'las tres metas generales (ventas, margen y días de cobro) fijadas'));
        $this->loadViewsFrom(__DIR__.'/resources/views', 'tableros');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        // MV-142: «Metas del año» (ver con el permiso de Finanzas; fijarlas, solo Gerencia).
        $this->app->make(RegistroPermisos::class)->declarar(Services\MetasEmpresa::PERMISO_FIJAR, 'Fijar las metas del año (ventas, margen, días de cobro)');
        $this->app->make(RegistroModulos::class)->registrar(new CajaModulo('metas', 'Metas del año', '/metas',
            permiso: FinanzasService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-flag',
            descripcion: 'Lo que Gerencia se propone este año: ventas, margen y días de cobro, con su avance', preguntas: ['¿Vamos a llegar a la meta de ventas?']));
        // MV-139: «Así va Techquk», la primera caja del proceso Techquk (la empresa entera de un vistazo).
        $this->app->make(RegistroModulos::class)->registrar(new CajaModulo('asi-va-techquk', 'Así va Techquk', '/techquk',
            permiso: FinanzasService::PERMISO_VER, area: AreaModulo::Erp, icono: 'heroicon-o-presentation-chart-line',
            descripcion: 'La empresa de un vistazo: cifras del año, la caja de los próximos meses y lo que viene', preguntas: ['¿Cómo va la empresa este año?', '¿Nos alcanza la caja los próximos meses?']));
        $tablero = $this->app->make(RegistroTableroMien::class);
        $tablero->cifras(fn (User $u): array => app(Services\CifrasMien::class)->roles($u), fn (User $u, string $rol): array => app(Services\CifrasMien::class)->cifras($u, $rol));
        $tablero->vigilar(fn (User $u): array => app(Services\CifrasMien::class)->vigilar($u));
        // MV-126: el tablero de rol con pestañas salió de Mien: sus cifras son «Cómo va lo tuyo» (CifrasMien) y lo útil de sus
        // listas son tipos de pendiente de cada módulo o alertas de «A vigilar».
    }
}
