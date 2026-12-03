<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Mien;

use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Observación 14.1 (MV-126): cotizaciones aprobadas sin emitir y emitidas por vencer, al ejecutivo de la oportunidad. */
final class PendientesCotizaciones
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $base = fn (User $u, string $estado) => DB::table('cotizaciones as c')->join('estados as e', 'e.id', '=', 'c.estado_id')->join('oportunidades as o', 'o.id', '=', 'c.oportunidad_id')
            ->leftJoin('cuentas as k', 'k.id', '=', 'c.cuenta_id')->leftJoin('parties as p', 'p.id', '=', 'k.party_id')->where('e.codigo', $estado)->where('o.ejecutivo_user_id', $u->id);

        $r->declarar(new TipoPendiente('cotizaciones.aprobada-sin-emitir', 'Cotizaciones', 'Cotizaciones aprobadas sin emitir', 'El ejecutivo de la oportunidad', 'Emitir',
            fn (User $u): array => $base($u, 'aprobada')->get(['c.id', 'c.numero', 'c.updated_at', 'p.razon_social', 'o.id as oid'])
                ->map(fn ($c): array => ['id' => "cotizaciones.emitir:{$c->id}", 'que' => "Emitir la cotización {$c->numero}", 'detalle' => 'Cotizaciones · '.($c->razon_social ?? '').' · aprobada '.TipoPendiente::hace($c->updated_at),
                    'url' => "/oportunidades/{$c->oid}", 'urgencia' => 'urgente', 'desde' => $c->updated_at])->all(),
            'heroicon-o-document-text', 'cotización en estado aprobada'));

        $r->declarar(new TipoPendiente('cotizaciones.por-vencer', 'Cotizaciones', 'Cotizaciones emitidas que vencen en 7 días', 'El ejecutivo de la oportunidad', 'Ver',
            fn (User $u): array => $base($u, 'emitida')->whereBetween('c.fecha_vencimiento', [Calendario::hoy(), CarbonImmutable::parse(Calendario::hoy())->addDays(7)->toDateString()])->get(['c.id', 'c.numero', 'c.fecha_vencimiento', 'p.razon_social', 'o.id as oid'])
                ->map(fn ($c): array => ['id' => "cotizaciones.vence:{$c->id}", 'que' => "Seguir la cotización {$c->numero}: vence el ".CarbonImmutable::parse($c->fecha_vencimiento)->format('d/m'), 'detalle' => 'Cotizaciones · '.($c->razon_social ?? '').' · el cliente no respondió',
                    'url' => "/oportunidades/{$c->oid}", 'urgencia' => 'semana', 'desde' => $c->fecha_vencimiento])->all(),
            'heroicon-o-document-text', 'cotización emitida con vencimiento en 7 días'));
    }
}
