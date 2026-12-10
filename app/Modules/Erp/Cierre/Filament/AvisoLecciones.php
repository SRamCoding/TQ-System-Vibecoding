<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Filament;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Nucleo\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Observación 16.2.5 (MV-144): lo aprendido aparece cuando hace falta. Arriba de una cotización o un presupuesto, si
 * hay lecciones de casos parecidos: «Lo aprendido en 2 casos parecidos», con la más útil en una frase y «Ver» (las
 * muestra todas y cuenta como usarlas) o «No aplica» (no vuelve a aparecer aquí y se guarda para mejorar la sugerencia).
 * Observación 18.7 (MV-163): también arriba de una oportunidad, una licitación, una orden de compra, un ticket y la ficha
 * de un proveedor; y, cuando es el momento (ganada o perdida, buena pro perdida, recepción con problema, reclamo
 * cerrado), la pregunta «¿Qué aprendimos?» con «Anotar lo aprendido». Fuera del momento, el enlace solo, discreto.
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
        $s = app(LeccionesService::class);
        $anotar = match ($this->tipo) {
            'oportunidad', 'licitacion' => '/lo-aprendido?origen='.$this->tipo.'&id='.$this->contexto,
            'orden' => '/lo-aprendido?origen=compras&id='.$this->contexto,
            'ticket' => '/lo-aprendido?origen=postventa&id='.$this->contexto,
            'proveedor' => '/lo-aprendido?origen=compras&proveedor='.$this->contexto,
            default => null,
        };

        return view('cierre::aviso-lecciones', ['lecciones' => $this->contexto > 0 ? $s->parecidas($this->tipo, $this->contexto) : [],
            'momento' => $this->contexto > 0 ? $s->momento($this->tipo, $this->contexto) : null, 'anotar' => $anotar]);
    }
}
