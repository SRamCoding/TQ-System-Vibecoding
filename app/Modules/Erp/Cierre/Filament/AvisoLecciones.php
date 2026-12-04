<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Filament;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Nucleo\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Observación 16.2.5 (MV-144): lo aprendido aparece cuando hace falta. Arriba de una cotización o un presupuesto, si
 * hay lecciones de obras parecidas: «Lo aprendido en 2 obras parecidas», con la más útil en una frase y «Ver» (las
 * muestra todas y cuenta como usarlas) o «No aplica» (no vuelve a aparecer aquí y se guarda para mejorar la sugerencia).
 */
final class AvisoLecciones extends Component
{
    public string $tipo = 'cotizacion';

    public int $contexto = 0;

    public bool $abierto = false;

    public function ver(): void
    {
        $u = auth()->user();
        if ($u instanceof User) {
            foreach (app(LeccionesService::class)->parecidas($this->tipo, $this->contexto) as $l) {
                if ($l['estado'] === 'sugerida') {
                    app(LeccionesService::class)->ver($l['sugerencia_id'], $u);
                }
            }
        }
        $this->abierto = true;
    }

    public function noAplica(int $sugerenciaId): void
    {
        $u = auth()->user();
        if ($u instanceof User) {
            app(LeccionesService::class)->noAplica($sugerenciaId, $u);
        }
    }

    public function render(): View
    {
        return view('cierre::aviso-lecciones', ['lecciones' => $this->contexto > 0 ? app(LeccionesService::class)->parecidas($this->tipo, $this->contexto) : []]);
    }
}
