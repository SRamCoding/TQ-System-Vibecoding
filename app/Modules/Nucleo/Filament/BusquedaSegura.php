<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use Filament\Notifications\Notification;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\QueryException;
use Livewire\Component;

use function Livewire\on;

/**
 * MV-118: una búsqueda o un orden de tabla nunca da un error 500. Antes de dibujar una tabla con búsqueda
 * u orden puestos, se prueba su consulta; si la base la rechaza (una columna ambigua, por ejemplo), se
 * limpian la búsqueda y el orden, se avisa a la persona y el error queda en el registro.
 */
final class BusquedaSegura
{
    public static function registrar(): void
    {
        on('render', function (Component $component): void {
            self::revisar($component);
        });
    }

    private static function revisar(Component $c): void
    {
        if (! $c instanceof HasTable) {
            return;
        }
        $hayBusqueda = filled($c->tableSearch ?? null) || array_filter($c->tableColumnSearches ?? []) !== [];
        if (! $hayBusqueda && blank($c->tableSort ?? null)) {
            return;
        }
        try {
            $c->getFilteredSortedTableQuery()?->toBase()->limit(1)->get();
        } catch (QueryException $e) {
            report($e);
            $c->tableSearch = '';
            $c->tableColumnSearches = [];
            $c->tableSort = null;
            Notification::make()->warning()->title('No se pudo buscar')
                ->body('La búsqueda no funcionó en esta tabla; se limpió. Ya quedó anotado para revisarlo.')->send();
        }
    }
}
