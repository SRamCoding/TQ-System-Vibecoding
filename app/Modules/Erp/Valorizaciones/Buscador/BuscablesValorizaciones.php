<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Buscador;

use App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Valorizaciones que encuentra el buscador de arriba. */
final class BuscablesValorizaciones
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('subcontratos', 'Subcontratos', 'heroicon-o-wrench-screwdriver',
            fn (): bool => Subcontratos::canAccess(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('subcontratos')->leftJoin('proyectos', 'proyectos.id', '=', 'subcontratos.proyecto_id'), ['subcontratos.codigo', 'subcontratos.subcontratista', 'subcontratos.objeto', 'proyectos.codigo'], $q)->limit($n)
                ->get(['subcontratos.id', 'subcontratos.codigo', 'subcontratos.subcontratista', 'subcontratos.objeto', 'proyectos.codigo as proyecto'])
                ->map(fn ($s): array => ['id' => $s->id, 'titulo' => "{$s->codigo} · {$s->subcontratista}", 'contexto' => trim(($s->proyecto ?? '').' · '.Str::limit((string) $s->objeto, 50), ' ·'), 'url' => "/subcontratos/ficha?id={$s->id}"])->all(), 65));
    }
}
