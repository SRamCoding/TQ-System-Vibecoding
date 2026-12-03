<?php

declare(strict_types=1);

namespace App\Modules\Erp\Proyectos\Buscador;

use App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\ProyectoResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;

/** Observación 15.7 (MV-134): lo de Proyectos que encuentra el buscador de arriba. */
final class BuscablesProyectos
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('proyectos', 'Proyectos', 'heroicon-o-briefcase',
            fn (): bool => ProyectoResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('proyectos')->leftJoin('parties', 'parties.id', '=', 'proyectos.party_id')->leftJoin('estados', 'estados.id', '=', 'proyectos.estado_id'),
                ['proyectos.codigo', 'proyectos.nombre', 'parties.razon_social', 'parties.nombre_comercial'], $q)->limit($n)
                ->get(['proyectos.id', 'proyectos.codigo', 'proyectos.nombre', 'parties.razon_social', 'estados.nombre as estado'])
                ->map(fn ($p): array => ['id' => $p->id, 'titulo' => "{$p->codigo} · {$p->nombre}", 'contexto' => trim(($p->razon_social ?? '').' · '.mb_strtolower((string) $p->estado), ' ·'), 'url' => "/proyectos/{$p->id}"])->all(), 10));
    }
}
