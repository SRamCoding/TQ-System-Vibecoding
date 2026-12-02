<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament;

use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\ProveedoresService;
use App\Modules\Nucleo\Parties\ComponentePestanaFicha;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): «Como proveedor» en la ficha de la empresa: la calificación que sale
 * sola de lo registrado en 12 meses, sus últimas órdenes y los comentarios del equipo.
 */
final class CalificacionDeFicha extends ComponentePestanaFicha
{
    public string $comentario = '';

    public function comentar(): void
    {
        abort_unless(Compras::puede(ComprasService::PERMISO_COMPRAR), 403);

        try {
            app(ProveedoresService::class)->comentar($this->partyId, $this->comentario);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        $this->comentario = '';
        Notification::make()->success()->title('Comentario anotado.')->send();
    }

    public function render(): View
    {
        return view('compras::ficha.proveedor', [
            'c' => app(ProveedoresService::class)->calificacion($this->partyId),
            'ordenes' => DB::table('ordenes')->where('proveedor_party_id', $this->partyId)->whereNotIn('estado', ['anulada'])->orderByDesc('fecha')->limit(6)->get(),
            'acuerdos' => DB::table('acuerdos_precio as a')->join('productos as p', 'p.id', '=', 'a.producto_id')->where('a.proveedor_party_id', $this->partyId)->where('a.activo', true)
                ->where('a.vigente_hasta', '>=', now()->toDateString())->get(['p.descripcion', 'a.precio', 'a.vigente_hasta']),
            'puedeComentar' => Compras::puede(ComprasService::PERMISO_COMPRAR),
        ]);
    }
}
