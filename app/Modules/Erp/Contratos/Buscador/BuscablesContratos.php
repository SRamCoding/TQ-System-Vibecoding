<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Buscador;

use App\Modules\Erp\Contratos\Filament\Resources\Contratos\ContratoResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Contratos que encuentra el buscador de arriba. */
final class BuscablesContratos
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('contratos', 'Contratos', 'heroicon-o-document-check',
            fn (): bool => ContratoResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('contratos')->leftJoin('parties', 'parties.id', '=', 'contratos.cliente_party_id'),
                ['contratos.codigo', 'contratos.numero_entidad', 'contratos.objeto', 'parties.razon_social', 'parties.numero_documento', 'parties.nombre_comercial'], $q)->limit($n)
                ->get(['contratos.id', 'contratos.codigo', 'contratos.objeto', 'contratos.estado', 'parties.razon_social'])
                ->map(fn ($c): array => ['id' => $c->id, 'titulo' => "{$c->codigo} · ".Str::limit((string) $c->objeto, 70), 'contexto' => trim(($c->razon_social ?? '').' · '.str_replace('_', ' ', (string) $c->estado), ' ·'), 'url' => "/contratos/{$c->id}"])->all(), 15));
    }
}
