<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Mien;

use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): el árbol de partidas de un proyecto, en borrador, espera su aprobación para pasar a ejecución. */
final class PendientesPresupuestos
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('presupuestos.arbol-por-aprobar', 'Presupuestos', 'Árboles de partidas por aprobar', 'Quien aprueba el árbol (erp.presupuestos.arbol.aprobar)', 'Revisar',
            fn (User $u): array => ! $u->can('erp.presupuestos.arbol.aprobar') ? [] : DB::table('partida_arboles as a')->join('estados as e', 'e.id', '=', 'a.estado_id')->join('proyectos as p', 'p.id', '=', 'a.proyecto_id')
                ->where('e.codigo', 'borrador')->orderBy('a.created_at')->get(['a.id', 'a.created_at', 'p.id as pid', 'p.codigo', 'p.nombre'])
                ->map(fn ($a): array => ['id' => "presupuestos.arbol:{$a->id}", 'que' => "Aprobar el árbol de partidas de {$a->codigo}", 'detalle' => 'Presupuestos · '.Str::limit((string) $a->nombre, 50).' · sin él no pasa a ejecución',
                    'url' => "/proyectos/{$a->pid}", 'urgencia' => 'semana', 'desde' => $a->created_at])->all(),
            'heroicon-o-rectangle-stack', 'partida_arboles en estado borrador'));
    }
}
