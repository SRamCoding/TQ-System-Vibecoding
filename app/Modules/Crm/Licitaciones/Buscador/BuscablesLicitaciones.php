<?php

declare(strict_types=1);

namespace App\Modules\Crm\Licitaciones\Buscador;

use App\Modules\Crm\Licitaciones\Filament\Pages\BandejaConvocatorias;
use App\Modules\Crm\Licitaciones\Filament\Resources\Licitaciones\LicitacionResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Licitaciones que encuentra el buscador de arriba. */
final class BuscablesLicitaciones
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('convocatorias', 'Convocatorias del SEACE', 'heroicon-o-megaphone',
            fn (): bool => BandejaConvocatorias::canAccess(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('convocatorias_seace')->where('es_historico', false), ['nomenclatura', 'objeto', 'entidad', 'ruc_entidad'], $q)->limit($n)
                ->get(['id', 'nomenclatura', 'objeto', 'entidad', 'valor_referencial'])
                ->map(fn ($c): array => ['id' => $c->id, 'titulo' => Str::limit((string) $c->objeto, 80), 'contexto' => trim("{$c->nomenclatura} · ".Str::limit((string) $c->entidad, 40), ' ·'), 'url' => '/convocatorias?todo=1&q='.urlencode((string) $c->nomenclatura)])->all(), 30));
        $r->tipo(new TipoBuscable('licitaciones', 'Licitaciones', 'heroicon-o-trophy',
            fn (): bool => LicitacionResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('licitaciones'), ['codigo', 'nomenclatura', 'objeto'], $q)->limit($n)
                ->get(['id', 'codigo', 'nomenclatura', 'objeto', 'estado'])
                ->map(fn ($l): array => ['id' => $l->id, 'titulo' => "{$l->codigo} · ".Str::limit((string) $l->objeto, 70), 'contexto' => trim(($l->nomenclatura ?? '').' · '.str_replace('_', ' ', (string) $l->estado), ' ·'), 'url' => "/licitaciones/{$l->id}"])->all(), 31));
    }
}
