<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Nucleo\Filament\Paginacion;
use Filament\Tables\Table;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Observación 13.1 (MV-120): `composer run dev` levanta la app como en el servidor de Techquk: el servidor en el
        // 8001 atendiendo varias peticiones a la vez, el trabajador de la cola y el programador de tareas (la lectura del
        // SEACE). Sin Vite: la app usa lo compilado con `npm run build`.
        DevCommands::register('PHP_CLI_SERVER_WORKERS=4 '.PHP_BINARY.' artisan serve --port=8001 --no-reload', 'server');
        DevCommands::artisan('schedule:work', 'scheduler');
        DevCommands::except('vite');

        // MV-221: toda tabla lleva 20 filas por página, sin selector de cantidad.
        Table::configureUsing(fn (Table $table): Table => $table->paginationPageOptions([Paginacion::FILAS])->defaultPaginationPageOption(Paginacion::FILAS));
    }
}
