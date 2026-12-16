<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Contracts\View\View;

/**
 * Observación 25.4 (MV-219): un solo techo. En toda portada o lista, la columna de filtros, el buscador y el botón
 * principal empiezan a la misma altura: los botones del encabezado van en la fila del buscador, a su derecha, y bajo el
 * título no va ningún texto.
 *
 * Uso: `use FilaDeArranque;` en la página y las acciones de siempre en `getHeaderActions()`, **la principal primero**.
 * - Vista propia: la barra del buscador lleva la clase `tq-arranque` y termina con
 *   `@include('nucleo::filament.arranque.botones')`.
 * - Tabla de Filament: nada más; los botones salen solos en la barra de la tabla (gancho en AppPanelProvider).
 * La principal va rellena y las demás en contorno; las que pasan de `secundariasALaVista()` van al menú «⋯».
 */
trait FilaDeArranque
{
    public function getHeader(): ?View
    {
        return view('nucleo::filament.arranque.cabecera', ['titulo' => $this->getHeading()]);
    }

    /** Si los botones van en la barra de la tabla de Filament (falso: la página tiene su propia barra). */
    public function arranqueEnTabla(): bool
    {
        return $this instanceof HasTable;
    }

    protected function secundariasALaVista(): int
    {
        return 1;
    }

    /** @return list<Action|ActionGroup> */
    public function accionesDeArranque(): array
    {
        $visibles = array_values(array_filter($this->getCachedHeaderActions(), fn (Action|ActionGroup $a): bool => $a->isVisible()));

        if ($visibles === []) {
            return [];
        }

        $principal = array_shift($visibles);
        $alaVista = array_slice($visibles, 0, $this->secundariasALaVista());
        $resto = array_slice($visibles, $this->secundariasALaVista());

        foreach ($alaVista as $a) {
            // Un aviso (ámbar) conserva su color, en contorno; lo demás, en gris.
            $a->color($a->getColor() === 'warning' ? 'warning' : 'gray')->outlined();
        }

        return [$principal, ...$alaVista, ...($resto === [] ? [] : [ActionGroup::make($resto)->label('Más acciones')->tooltip('Más acciones')
            ->icon('heroicon-m-ellipsis-horizontal')->iconButton()->color('gray')->dropdownPlacement('bottom-end')])];
    }
}
