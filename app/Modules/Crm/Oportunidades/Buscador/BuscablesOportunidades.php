<?php

declare(strict_types=1);

namespace App\Modules\Crm\Oportunidades\Buscador;

use App\Modules\Crm\Oportunidades\Filament\Resources\Oportunidades\OportunidadResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;

/** Observación 15.7 (MV-134): lo de Oportunidades que encuentra el buscador de arriba. */
final class BuscablesOportunidades
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('oportunidades', 'Oportunidades', 'heroicon-o-light-bulb',
            fn (): bool => OportunidadResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('oportunidades')->leftJoin('cuentas', 'cuentas.id', '=', 'oportunidades.cuenta_id')->leftJoin('parties', 'parties.id', '=', 'cuentas.party_id')->leftJoin('estados', 'estados.id', '=', 'oportunidades.estado_id'),
                ['oportunidades.numero', 'oportunidades.nombre', 'parties.razon_social', 'parties.numero_documento', 'parties.nombre_comercial'], $q)->limit($n)
                ->get(['oportunidades.id', 'oportunidades.numero', 'oportunidades.nombre', 'parties.razon_social', 'estados.nombre as estado'])
                ->map(fn ($o): array => ['id' => $o->id, 'titulo' => "{$o->numero} · {$o->nombre}", 'contexto' => trim(($o->razon_social ?? '').' · '.mb_strtolower((string) $o->estado), ' ·'), 'url' => "/oportunidades/{$o->id}"])->all(), 20));
    }
}
