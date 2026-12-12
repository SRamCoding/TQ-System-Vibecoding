<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Buscador;

use App\Modules\Erp\Presupuestos\Filament\Resources\Presupuestos\PresupuestoResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 21.2 (MV-179): el buscador de arriba encuentra cualquier código o nombre de cualquier año; los
 * presupuestos (todas sus versiones y estados) no estaban.
 */
final class BuscablesPresupuestos
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('presupuestos', 'Presupuestos', 'heroicon-o-calculator',
            fn (): bool => PresupuestoResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('presupuestos')->leftJoin('estados', 'estados.id', '=', 'presupuestos.estado_id'),
                ['presupuestos.numero', 'presupuestos.nombre'], $q)->limit($n)
                ->get(['presupuestos.id', 'presupuestos.numero', 'presupuestos.numero_version', 'presupuestos.nombre', 'presupuestos.total', 'presupuestos.created_at', 'estados.nombre as estado'])
                ->map(fn ($p): array => ['id' => $p->id, 'titulo' => "{$p->numero} v{$p->numero_version} · {$p->nombre}", 'contexto' => trim(substr((string) $p->created_at, 0, 4).' · S/ '.number_format((float) $p->total, 2).' · '.mb_strtolower((string) $p->estado), ' ·'), 'url' => "/presupuestos/{$p->id}"])->all(), 26));
    }
}
