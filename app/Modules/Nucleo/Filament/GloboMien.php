<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\RegistroTableroMien;
use App\Modules\Nucleo\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * El globo de Mien en la barra lateral principal (MV-052; observación 15.4, MV-129): una vista previa que se lee en
 * un segundo. Arriba, cuántos pendientes hay para hoy y cuántos urgentes, con el anillo dorado del avance del día;
 * debajo, las cuatro cifras del rol que la persona eligió en Mien; al pie, «Abrir Mien». Los números salen del mismo
 * registro de pendientes y de las mismas cifras que Mien: nunca distintos. Se dibuja al abrirse.
 */
final class GloboMien extends Component
{
    public bool $cargado = false;

    public function cargar(): void
    {
        $this->cargado = true;
    }

    public function render(): View
    {
        $u = auth()->user();
        if (! $this->cargado || ! $u instanceof User) {
            return view('nucleo::filament.globo-mien', ['hoy' => null, 'cifras' => [], 'rol' => null]);
        }
        $hoy = app(RegistroPendientesMien::class)->hoy($u);
        $tablero = app(RegistroTableroMien::class);
        $rol = $tablero->rolDe($u);

        return view('nucleo::filament.globo-mien', [
            'hoy' => ['total' => count($hoy['pendientes']), 'urgentes' => $hoy['urgentes'], 'resueltos' => $hoy['resueltos']],
            'cifras' => $rol === null ? [] : array_slice($tablero->cifrasDe($u, $rol), 0, 4),
            'rol' => $rol === null ? null : ($tablero->rolesDe($u)[$rol] ?? null),
        ]);
    }
}
