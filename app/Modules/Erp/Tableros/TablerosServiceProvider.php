<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros;

use App\Modules\Erp\Tableros\Filament\Pages\MiTablero;
use App\Modules\Nucleo\Mien\RegistroTableroMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t8-tableros): el tablero de inicio de cada rol (v4, parte 5). */
final class TablerosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [MiTablero::class, Filament\Pages\AsiVaTechquk::class]);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'tableros');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $tablero = $this->app->make(RegistroTableroMien::class);
        $tablero->cifras(fn (User $u): array => app(Services\CifrasMien::class)->roles($u), fn (User $u, string $rol): array => app(Services\CifrasMien::class)->cifras($u, $rol));
        $tablero->vigilar(fn (User $u): array => app(Services\CifrasMien::class)->vigilar($u));
        // MV-126: el tablero de rol con pestañas salió de Mien: sus cifras son «Cómo va lo tuyo» (CifrasMien) y lo útil de sus
        // listas son tipos de pendiente de cada módulo o alertas de «A vigilar».
    }
}
