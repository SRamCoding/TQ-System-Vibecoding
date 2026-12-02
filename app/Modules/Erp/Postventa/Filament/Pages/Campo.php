<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Filament\Pages;

use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Observación 10.4 (lienzo `postventa/Campo.dc.html`, MV-111): el día del técnico, pensado para el celular. Sus visitas
 * por hora (las vencidas que siguen abiertas arriba), con cliente, lugar y prioridad; un toque abre la visita.
 */
final class Campo extends Page
{
    protected static ?string $slug = 'campo';

    protected static ?string $title = 'En campo';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected string $view = 'postventa::campo';

    #[Url]
    public ?string $tecnico = null;

    #[Url]
    public ?string $dia = null;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PostventaService::PERMISO_ATENDER);
    }

    public function mount(): void
    {
        $tecnicos = app(CampoService::class)->tecnicos();
        $this->tecnico ??= in_array(auth()->user()?->name, $tecnicos, true) ? auth()->user()->name : ($tecnicos[0] ?? null);
        $this->dia ??= Calendario::hoy();
    }

    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->dia ?? Calendario::hoy());
    }

    public function mover(int $dias): void
    {
        $this->dia = $this->fecha()->addDays($dias)->toDateString();
    }
}
