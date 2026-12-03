<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Mien;

use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;

/** Observación 14.1 (MV-126): proyectos cerrados sin sus lecciones aprendidas. */
final class PendientesCierre
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('cierre.sin-lecciones', 'Cierre', 'Proyectos cerrados sin lecciones', 'Quien gestiona cierres (erp.cierre.gestionar)', 'Escribir',
            fn (User $u): array => ! $u->can('erp.cierre.gestionar') ? [] : DB::table('proyecto_cierres as c')->join('proyectos as p', 'p.id', '=', 'c.proyecto_id')->whereNull('c.lecciones')->get(['c.*', 'p.codigo', 'p.id as pid'])
                ->map(fn ($c): array => ['id' => "cierre.lecciones:{$c->id}", 'que' => "Escribir lo aprendido en {$c->codigo}", 'detalle' => 'Cierre · cerrado '.TipoPendiente::hace($c->fecha), 'url' => "/proyectos/{$c->pid}", 'urgencia' => 'saber', 'desde' => $c->fecha])->all(),
            'heroicon-o-academic-cap', 'proyecto_cierres sin lecciones'));
    }
}
