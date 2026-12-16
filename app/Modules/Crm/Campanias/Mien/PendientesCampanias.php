<?php

declare(strict_types=1);

namespace App\Modules\Crm\Campanias\Mien;

use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;

/** Observación 14.1 (MV-126): leads contactados que nadie convirtió ni descartó, a quien los tiene asignados. */
final class PendientesCampanias
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('campanias.lead-contactado', 'Marketing', 'Leads contactados sin convertir ni descartar', 'Quien tiene el lead asignado', 'Ver',
            fn (User $u): array => DB::table('leads')->where('estado', 'contactado')->where('asignado_user_id', $u->id)->orderBy('atendido_at')->get()
                ->map(fn ($l): array => ['id' => "campanias.lead:{$l->id}", 'que' => 'Convertir o descartar a '.($l->nombre_contacto ?: $l->organizacion), 'detalle' => 'Marketing · '.($l->organizacion ?: 'sin empresa').' · contactado '.TipoPendiente::hace($l->atendido_at),
                    'url' => '/leads', 'urgencia' => 'semana', 'desde' => $l->atendido_at, 'grupo' => 'Leads contactados por decidir'])->all(),
            'heroicon-o-megaphone', 'leads.estado = contactado'));
    }
}
