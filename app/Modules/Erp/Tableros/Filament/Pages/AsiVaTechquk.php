<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Filament\Pages;

use App\Modules\Erp\Tableros\Services\AsiVaTechquk as Datos;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\Proceso;
use App\Modules\Nucleo\Services\NavegacionService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;

/**
 * Observación 16.2.1 (MV-138): la portada del proceso Techquk, «Así va Techquk · <año>». Arriba, la barra del proceso
 * con sus cinco cajas; debajo, la empresa entera: cuatro cifras del año, la caja de los próximos 6 meses y lo que
 * viene. Toda cifra abre su «De dónde sale». Mien es lo mío de hoy; Techquk es la empresa.
 */
final class AsiVaTechquk extends Page
{
    protected static ?string $slug = 'techquk';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'tableros::techquk.portada';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && collect(app(NavegacionService::class)->procesos($u))->contains(fn (array $p): bool => $p['proceso'] === Proceso::Techquk);
    }

    public function getTitle(): string
    {
        return 'Así va Techquk · '.Datos::anio();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $d = app(Datos::class);

        return ['cifras' => $d->cifras(Datos::anio()), 'caja' => $d->caja(), 'viene' => $d->loQueViene()];
    }

    public function deDondeSaleAction(): Action
    {
        return Action::make('deDondeSale')->slideOver()->modalWidth('2xl')->modalHeading('De dónde sale')
            ->modalContent(function (array $arguments) {
                $c = collect(app(Datos::class)->cifras(Datos::anio()))->firstWhere('clave', $arguments['clave'] ?? '');

                return $c === null ? new HtmlString('<p>Esa cifra ya no está.</p>') : view('nucleo::filament.mien.de-donde-sale', ['c' => $c, 'rol' => 'Techquk']);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
