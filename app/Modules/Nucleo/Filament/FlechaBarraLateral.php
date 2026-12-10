<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Services\NavegacionService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Observación 18.5 (MV-159): la flecha junto al logo. Muestra u oculta la barra lateral, que siempre es angosta (solo
 * íconos; el nombre al pasar el mouse). El navegador la esconde al instante (clase `tq-barra-oculta` en `<html>`) y
 * aquí se guarda, por persona, con la acción general `nucleo.cambiar-preferencia` (`navegacion.barra_lateral`).
 * Reemplaza el interruptor «Barra de módulos» y el botón de expandir de Filament. Solo en escritorio.
 */
final class FlechaBarraLateral extends Component
{
    public function guardar(bool $visible): void
    {
        $usuario = Filament::auth()->user();

        if (! $usuario instanceof User) {
            return;
        }

        try {
            app(EjecutorAcciones::class)->ejecutar('nucleo.cambiar-preferencia', ['clave' => 'navegacion.barra_lateral', 'valor' => $visible ? '1' : '0'], $usuario);
        } catch (ErrorDeNegocio|ValidationException) {
            Notification::make()->danger()->title('No se pudo recordar la barra lateral.')->send();
        }
    }

    public function render(): View
    {
        $usuario = Filament::auth()->user();

        return view('nucleo::filament.flecha-barra-lateral', [
            'visible' => $usuario instanceof User && app(NavegacionService::class)->barraVisible($usuario),
        ]);
    }
}
