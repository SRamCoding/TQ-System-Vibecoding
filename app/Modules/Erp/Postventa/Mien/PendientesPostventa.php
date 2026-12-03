<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Mien;

use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): tickets de postventa abiertos, al responsable (o a quien atiende, si no tiene). */
final class PendientesPostventa
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('postventa.ticket-abierto', 'Postventa', 'Tickets abiertos', 'Su responsable; sin responsable, quien atiende (erp.postventa.atender)', 'Atender',
            fn (User $u): array => ! $u->can(PostventaService::PERMISO_ATENDER) ? [] : DB::table('tickets_postventa')->whereIn('estado', ['abierto', 'en_atencion', 'con_fabricante', 'por_cotizar'])
                ->where(fn ($q) => $q->where('responsable_user_id', $u->id)->orWhereNull('responsable_user_id'))->orderBy('vence_at')->get()
                ->map(function ($t): array {
                    $vencido = $t->vence_at !== null && $t->vence_at < now()->toDateTimeString();

                    return ['id' => "postventa.ticket:{$t->id}", 'que' => "Atender el ticket {$t->codigo}", 'detalle' => 'Postventa · '.Str::limit((string) ($t->equipo ?: $t->reclamo), 48).' · '.str_replace('_', ' ', $t->estado).($t->vence_at ? ($vencido ? ' · venció ' : ' · vence ').CarbonImmutable::parse($t->vence_at)->format('d/m H:i') : ''),
                        'url' => "/postventa/ticket/{$t->id}", 'urgencia' => $vencido || $t->prioridad === 'alta' ? 'urgente' : 'semana', 'desde' => $t->abierto_at];
                })->all(),
            'heroicon-o-wrench-screwdriver', 'tickets_postventa en abierto, en atención, con fabricante o por cotizar'));

        $r->declarar(new TipoPendiente('postventa.rma-abierto', 'Postventa', 'Equipos en garantía con el fabricante (RMA) sin cerrar', 'Quien atiende postventa (erp.postventa.atender)', 'Ver',
            fn (User $u): array => ! $u->can(PostventaService::PERMISO_ATENDER) ? [] : DB::table('rmas as r')->join('tickets_postventa as t', 't.id', '=', 'r.ticket_id')->where(fn ($q) => $q->whereNull('r.devuelto')->orWhereNull('r.instalado'))->get(['r.*', 't.codigo', 't.id as tid'])
                ->map(fn ($x): array => ['id' => "postventa.rma:{$x->id}", 'que' => "Seguir el RMA del ticket {$x->codigo}", 'detalle' => "Postventa · {$x->fabricante} · ".($x->devuelto === null ? 'el fabricante no lo devuelve' : 'falta instalarlo'), 'url' => "/postventa/ticket/{$x->tid}", 'urgencia' => 'semana', 'desde' => $x->enviado])->all(),
            'heroicon-o-arrow-uturn-left', 'rmas sin devuelto o sin instalado'));

        $r->declarar(new TipoPendiente('postventa.plan-por-programar', 'Postventa', 'Mantenimientos que tocan en 7 días', 'Quien atiende postventa (erp.postventa.atender)', 'Programar',
            fn (User $u): array => ! $u->can(PostventaService::PERMISO_ATENDER) ? [] : DB::table('planes_mantenimiento')->where('activo', true)->whereBetween('proxima', [Calendario::hoy(), now()->addDays(7)->toDateString()])->get()
                ->map(fn ($p): array => ['id' => "postventa.plan:{$p->id}:{$p->proxima}", 'que' => "Programar el mantenimiento {$p->codigo}", 'detalle' => 'Postventa · '.Str::limit((string) $p->alcance, 50).' · toca el '.CarbonImmutable::parse($p->proxima)->format('d/m'), 'url' => '/postventa', 'urgencia' => 'semana', 'desde' => $p->proxima])->all(),
            'heroicon-o-calendar', 'planes_mantenimiento activos con próxima en 7 días'));

        $r->declarar(new TipoPendiente('postventa.suscripcion-por-renovar', 'Postventa', 'Suscripciones por renovar en 30 días', 'Quien ve postventa (erp.postventa.ver)', 'Ver',
            fn (User $u): array => ! $u->can(PostventaService::PERMISO_VER) ? [] : DB::table('suscripciones')->whereBetween('renovacion', [Calendario::hoy(), now()->addDays(30)->toDateString()])->get()
                ->map(fn ($s): array => ['id' => "postventa.suscripcion:{$s->id}:{$s->renovacion}", 'que' => "Renovar la suscripción: {$s->servicio}", 'detalle' => 'Postventa · '.TipoPendiente::soles($s->cobro_mensual).' al mes · renueva el '.CarbonImmutable::parse($s->renovacion)->format('d/m'), 'url' => '/suscripciones', 'urgencia' => 'semana', 'desde' => $s->renovacion])->all(),
            'heroicon-o-arrow-path', 'suscripciones con renovación en 30 días'));
    }
}
