<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Tableros\Filament\Pages\AsiVaTechquk;
use BackedEnum;
use Livewire\Attributes\Url;

/**
 * Observación 18.6 (MV-162): «¿Cuánto se ganó?» ya no es una caja: es la sección «Margen por proyecto» de «Así va
 * Techquk» (trait `MargenPorProyecto`). `/resultados` queda solo para que los enlaces de antes (Mien, avisos, nubes,
 * paneles) lleguen ahí, con su vista, filtro o grupo.
 */
final class Resultados extends Base
{
    protected static ?string $slug = 'resultados';

    protected static ?string $title = 'Margen por proyecto';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'finanzas::resultados.desvio';

    #[Url]
    public string $vista = '';

    #[Url]
    public string $filtro = '';

    #[Url]
    public string $grupo = '';

    public function mount(): void
    {
        $this->redirect(AsiVaTechquk::urlMargen(array_filter(['vista' => $this->vista, 'filtro' => $this->filtro, 'grupo' => $this->grupo])), navigate: true);
    }
}
