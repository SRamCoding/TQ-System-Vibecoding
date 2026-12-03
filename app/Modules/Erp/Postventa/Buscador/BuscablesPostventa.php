<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Buscador;

use App\Modules\Erp\Postventa\Filament\Pages\Tickets;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Postventa que encuentra el buscador de arriba. */
final class BuscablesPostventa
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('tickets', 'Tickets de postventa', 'heroicon-o-lifebuoy',
            fn (): bool => Tickets::canAccess(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('tickets_postventa')->leftJoin('cuentas', 'cuentas.id', '=', 'tickets_postventa.cuenta_id')->leftJoin('parties', 'parties.id', '=', 'cuentas.party_id'),
                ['tickets_postventa.codigo', 'tickets_postventa.equipo', 'tickets_postventa.reclamo', 'parties.razon_social'], $q)->limit($n)
                ->get(['tickets_postventa.id', 'tickets_postventa.codigo', 'tickets_postventa.equipo', 'tickets_postventa.reclamo', 'tickets_postventa.estado', 'parties.razon_social'])
                ->map(fn ($t): array => ['id' => $t->id, 'titulo' => "{$t->codigo} · ".Str::limit((string) $t->reclamo, 60), 'contexto' => trim(($t->razon_social ?? '').' · '.($t->equipo ?? '').' · '.str_replace('_', ' ', (string) $t->estado), ' ·'), 'url' => "/postventa/ticket/{$t->id}"])->all(), 70));
    }
}
