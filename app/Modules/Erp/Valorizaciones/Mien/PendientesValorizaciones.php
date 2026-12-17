<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Mien;

use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;

/** Observación 14.1 (MV-126): valorizaciones al cliente por aprobar y aprobadas sin facturar. */
final class PendientesValorizaciones
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('valorizaciones.borrador', 'Valorizaciones', 'Valorizaciones por presentar', 'Quien gestiona valorizaciones (erp.valorizaciones.gestionar)', 'Revisar',
            fn (User $u): array => ! $u->can(ValorizacionesService::PERMISO_GESTIONAR) ? [] : DB::table('valorizaciones as v')->join('contratos as c', 'c.id', '=', 'v.contrato_id')->where('v.estado', 'borrador')->orderBy('v.created_at')->get(['v.*', 'c.codigo'])
                ->map(fn ($v): array => ['id' => "valorizaciones.borrador:{$v->id}", 'que' => "Presentar la valorización {$v->numero} de {$v->codigo}", 'detalle' => "Valorizaciones · periodo {$v->periodo} · neto ".TipoPendiente::soles($v->neto),
                    'url' => '/valorizaciones?contrato='.$v->contrato_id, 'urgencia' => 'semana', 'desde' => $v->created_at])->all(),
            'heroicon-o-calculator', 'valorizaciones.estado = borrador'));

        $r->declarar(new TipoPendiente('valorizaciones.sin-facturar', 'Facturación y cobranza', 'Valorizaciones aprobadas sin facturar', 'Quien factura (erp.finanzas.facturar)', 'Facturar',
            fn (User $u): array => ! $u->can('erp.finanzas.facturar') ? [] : DB::table('valorizaciones as v')->join('contratos as c', 'c.id', '=', 'v.contrato_id')->where('v.estado', 'aprobada')->orderBy('v.aprobada_at')->get(['v.*', 'c.codigo'])
                ->map(fn ($v): array => ['id' => "valorizaciones.facturar:{$v->id}", 'que' => 'Facturar '.TipoPendiente::soles($v->neto)." · {$v->codigo}", 'detalle' => "Facturación · valorización {$v->numero} · periodo {$v->periodo} · aprobada ".TipoPendiente::hace($v->aprobada_at),
                    'url' => '/facturas-emitidas', 'urgencia' => $v->aprobada_at !== null && $v->aprobada_at < now()->subDays(5)->toDateTimeString() ? 'urgente' : 'semana', 'desde' => $v->aprobada_at])->all(),
            'heroicon-o-document-text', 'valorizaciones.estado = aprobada'));
    }
}
