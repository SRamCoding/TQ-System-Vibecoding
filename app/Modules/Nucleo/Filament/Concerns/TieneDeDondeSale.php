<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Concerns;

use Filament\Actions\Action;
use Illuminate\Support\HtmlString;

/**
 * Observación 16.4 (MV-146): la nube «De dónde sale» de una pantalla. La página da `desglose(array $arguments)` (el
 * arreglo de `Desglose`, o null si ya no está) y una cifra la abre con `mountAction('deDondeSale', { clave: '…' })`.
 * Panel al costado (el desglose suele ser largo); Esc lo cierra.
 */
trait TieneDeDondeSale
{
    /** @param  array<string, mixed>  $arguments */
    abstract protected function desglose(array $arguments): ?array;

    public function deDondeSaleAction(): Action
    {
        return Action::make('deDondeSale')->slideOver()->modalWidth('2xl')->modalHeading('De dónde sale')
            ->modalContent(fn (array $arguments) => ($d = $this->desglose($arguments)) === null ? new HtmlString('<p>Esa cifra ya no está.</p>') : view('nucleo::filament.nube.de-donde-sale', ['d' => $d]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
