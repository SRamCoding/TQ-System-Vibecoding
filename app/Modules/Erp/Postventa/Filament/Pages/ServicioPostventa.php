<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Filament\Pages;

use App\Modules\Erp\Postventa\Services\DesgloseCifrasServicio;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Postventa\Services\ServicioService;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Observación 10.4 (lienzo `postventa/Main.dc.html`, MV-111): cuánto cuesta la postventa y cómo va el servicio. Tickets
 * y plazos contra la meta, respuesta y solución promedio, equipos que fallan una y otra vez, el costo en garantía del
 * año, el margen de cada proyecto con la postventa adentro y la satisfacción del trimestre.
 */
final class ServicioPostventa extends Page
{
    use TieneDeDondeSale;

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasServicio::class)->de((string) ($arguments['clave'] ?? ''));
    }

    protected static ?string $slug = 'postventa/servicio';

    protected static ?string $title = 'Servicio y costo de la postventa';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected string $view = 'postventa::servicio';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PostventaService::PERMISO_VER);
    }

    public function decidirAction(): Action
    {
        return Action::make('decidir')->size('sm')->color('gray')->visible(fn (): bool => auth()->user()?->can(PostventaService::PERMISO_ATENDER) ?? false)
            ->label(fn (array $arguments): string => ($arguments['accion'] ?? '') === 'cambiar' ? 'Cambiar equipo' : 'Reclamar al fabricante')
            ->requiresConfirmation()
            ->modalDescription(fn (array $arguments): string => ($arguments['accion'] ?? '') === 'cambiar' ? 'Queda anotado que el equipo se cambia (con su ticket).' : 'Queda anotado el reclamo al fabricante en su último ticket; abre el RMA desde el ticket.')
            ->action(function (array $arguments): void {
                app(ServicioService::class)->decidirRepetido((int) $arguments['serie'], (string) $arguments['accion']);
                Notification::make()->success()->title('Anotado en el último ticket del equipo.')->send();
            });
    }
}
