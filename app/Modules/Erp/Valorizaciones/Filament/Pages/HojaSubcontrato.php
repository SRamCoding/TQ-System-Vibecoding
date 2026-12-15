<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Filament\Pages;

use App\Modules\Erp\Valorizaciones\Services\SubcontratosService;

/**
 * Observación 22.2 (MV-194): la dirección propia de la ficha de un subcontrato (`/subcontratos/{id}`), para compartirla
 * y volver con «atrás»: es la misma lista con la ficha ya abierta en la ventana al centro.
 */
final class HojaSubcontrato extends Subcontratos
{
    protected static ?string $slug = 'subcontratos/{record}';

    protected static bool $shouldRegisterNavigation = false;

    public function mount(int|string|null $record = null): void
    {
        parent::mount();
        abort_if(! is_numeric($record) || app(SubcontratosService::class)->estado((int) $record) === null, 404);
        $this->abrirHojaAlCargar((int) $record);
    }
}
