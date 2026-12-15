<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Observación 22.7 (MV-199): el tareo pasó a ser la vista «Tareo» de Personal en proyectos (con los mismos filtros de la
 * izquierda). `/tareo` queda como dirección de siempre (Mien, el buscador, los enlaces viejos) y lleva a esa vista con
 * el proyecto, la semana y el modo que traiga.
 */
final class TareoSemanal extends Page
{
    protected static ?string $slug = 'tareo';

    protected static ?string $title = 'Personal en proyectos';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected string $view = 'personal::tareo.redirige';

    #[Url]
    public ?int $proyecto = null;

    #[Url]
    public ?string $semana = null;

    #[Url]
    public ?string $agrupar = null;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonalService::PERMISO_VER);
    }

    public function mount(): void
    {
        $this->redirect(Asignacion::getUrl(array_filter(['vista' => 'tareo', 'proyecto' => $this->proyecto, 'semana' => $this->semana,
            'agrupar' => in_array($this->agrupar, ['partida', 'hoy'], true) ? $this->agrupar : null])), navigate: true);
    }
}
