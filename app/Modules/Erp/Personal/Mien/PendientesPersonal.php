<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Mien;

use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Observación 14.1 (MV-126): tareo por cerrar, planilla en borrador, candidatos por entrevistar y pedidos de personal sin cubrir. */
final class PendientesPersonal
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $lunes = fn (): string => CarbonImmutable::parse(Calendario::hoy())->startOfWeek()->toDateString();

        $r->declarar(new TipoPendiente('personal.tareo-por-cerrar', 'Personal en proyectos', 'Tareo de semanas pasadas sin cerrar', 'El jefe del proyecto; sin jefe, quien cierra tareo (erp.personal.cerrar)', 'Cerrar',
            fn (User $u): array => ! $u->can(PersonalService::PERMISO_CERRAR) ? [] : DB::table('tareos as t')->join('proyectos as p', 'p.id', '=', 't.proyecto_id')->where('t.estado', 'abierto')->where('t.semana', '<', $lunes())
                ->where(fn ($q) => $q->where('p.jefe_proyecto_user_id', $u->id)->orWhereNull('p.jefe_proyecto_user_id'))->orderBy('t.semana')->get(['t.id', 't.semana', 'p.codigo'])
                ->map(fn ($t): array => ['id' => "personal.tareo:{$t->id}", 'que' => 'Cerrar el tareo de la semana '.CarbonImmutable::parse($t->semana)->isoWeek(), 'detalle' => "Tareo · {$t->codigo} · semana del ".CarbonImmutable::parse($t->semana)->format('d/m'),
                    'url' => '/tareo', 'urgencia' => 'urgente', 'desde' => $t->semana, 'grupo' => 'Tareos por cerrar'])->all(),
            'heroicon-o-clock', 'tareos.estado = abierto de una semana pasada'));

        $r->declarar(new TipoPendiente('personal.planilla-borrador', 'Recursos humanos', 'Planilla del mes por cerrar', 'Quien lleva la planilla (erp.personal.planilla)', 'Revisar',
            fn (User $u): array => ! $u->can(PersonasService::PERMISO_PLANILLA) ? [] : DB::table('planillas')->where('estado', 'borrador')->where('periodo', '<', CarbonImmutable::parse(Calendario::hoy())->format('Y-m'))->get()
                ->map(fn ($p): array => ['id' => "personal.planilla:{$p->id}", 'que' => 'Cerrar la planilla de '.CarbonImmutable::parse($p->periodo.'-01')->locale('es')->isoFormat('MMMM YYYY'), 'detalle' => 'Fichas laborales · Planilla · calculada, falta revisar y cerrar',
                    'url' => '/remuneraciones?periodo='.$p->periodo, 'urgencia' => 'semana', 'desde' => $p->created_at])->all(),
            'heroicon-o-banknotes', 'planillas.estado = borrador de un mes pasado'));

        $r->declarar(new TipoPendiente('personal.candidato-por-entrevistar', 'Recursos humanos', 'Candidatos por entrevistar o decidir', 'Quien contrata (erp.personal.planilla)', 'Revisar',
            fn (User $u): array => ! $u->can(PersonasService::PERMISO_PLANILLA) ? [] : DB::table('candidatos as c')->join('vacantes as v', 'v.id', '=', 'c.vacante_id')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')
                ->where('v.estado', 'abierta')->whereIn('c.estado', ['postulante', 'entrevistado'])->orderBy('c.created_at')->get(['c.*', 'k.nombre as categoria'])
                ->map(fn ($c): array => ['id' => "personal.candidato:{$c->id}", 'que' => ($c->estado === 'postulante' ? 'Entrevistar a ' : 'Decidir sobre ').$c->nombres, 'detalle' => "Demanda y selección · pedido de {$c->categoria} · postuló ".TipoPendiente::hace($c->created_at),
                    'url' => '/vacantes', 'urgencia' => 'semana', 'desde' => $c->created_at, 'grupo' => 'Candidatos por entrevistar o decidir'])->all(),
            'heroicon-o-user-plus', 'candidatos en postulante o entrevistado de un pedido abierto'));

        $r->declarar(new TipoPendiente('personal.pedido-sin-candidatos', 'Recursos humanos', 'Pedidos de personal sin candidatos', 'Quien contrata (erp.personal.planilla)', 'Ver',
            fn (User $u): array => ! $u->can(PersonasService::PERMISO_PLANILLA) ? [] : DB::table('vacantes as v')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')->leftJoin('proyectos as p', 'p.id', '=', 'v.proyecto_id')->where('v.estado', 'abierta')
                ->whereNotExists(fn ($q) => $q->from('candidatos')->whereColumn('candidatos.vacante_id', 'v.id')->whereIn('candidatos.estado', ['postulante', 'entrevistado']))->get(['v.*', 'k.nombre as categoria', 'p.codigo as pry'])
                ->map(fn ($v): array => ['id' => "personal.pedido:{$v->id}", 'que' => "Buscar candidatos: {$v->cantidad} × {$v->categoria}", 'detalle' => 'Demanda y selección · '.($v->pry ?? 'empresa').' · desde el '.CarbonImmutable::parse($v->desde)->format('d/m'),
                    'url' => '/vacantes', 'urgencia' => $v->desde <= CarbonImmutable::parse(Calendario::hoy())->addDays(30)->toDateString() ? 'urgente' : 'semana', 'desde' => $v->created_at])->all(),
            'heroicon-o-users', 'vacantes abiertas sin postulantes ni entrevistados'));
    }
}
