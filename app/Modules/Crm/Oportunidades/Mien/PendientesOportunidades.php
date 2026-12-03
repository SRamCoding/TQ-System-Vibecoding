<?php

declare(strict_types=1);

namespace App\Modules\Crm\Oportunidades\Mien;

use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): oportunidades abiertas con su fecha de cierre ya pasada, a su ejecutivo. */
final class PendientesOportunidades
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('oportunidades.cierre-vencido', 'Oportunidades', 'Oportunidades con el cierre estimado vencido', 'El ejecutivo de la oportunidad', 'Actualizar',
            fn (User $u): array => DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->whereIn('e.codigo', ['prospecto', 'calificada', 'propuesta_enviada', 'negociacion'])
                ->where('o.ejecutivo_user_id', $u->id)->where('o.fecha_cierre_estimada', '<', Calendario::hoy())->orderBy('o.fecha_cierre_estimada')->get(['o.id', 'o.nombre', 'o.fecha_cierre_estimada', 'e.nombre as etapa'])
                ->map(fn ($o): array => ['id' => "oportunidades.cierre:{$o->id}", 'que' => 'Actualizar el cierre de '.Str::limit((string) $o->nombre, 48), 'detalle' => "Oportunidades · {$o->etapa} · el cierre era el ".CarbonImmutable::parse($o->fecha_cierre_estimada)->format('d/m/Y'),
                    'url' => "/oportunidades/{$o->id}", 'urgencia' => 'semana', 'desde' => $o->fecha_cierre_estimada, 'grupo' => 'Oportunidades con el cierre vencido'])->all(),
            'heroicon-o-presentation-chart-line', 'oportunidad abierta con fecha de cierre estimada pasada'));
    }
}
