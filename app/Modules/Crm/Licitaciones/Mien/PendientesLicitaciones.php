<?php

declare(strict_types=1);

namespace App\Modules\Crm\Licitaciones\Mien;

use App\Modules\Crm\Licitaciones\Services\LicitacionesService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): convocatorias nuevas de la bandeja (las que coinciden con la búsqueda), sin decidir. */
final class PendientesLicitaciones
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('licitaciones.convocatoria-nueva', 'Conseguir el negocio', 'Convocatorias nuevas por decidir', 'Su responsable; sin responsable, quien ve licitaciones (crm.licitaciones.ver)', 'Ver',
            function (User $u): array {
                if (! $u->can(LicitacionesService::PERMISO_VER)) {
                    return [];
                }
                $q = DB::table('convocatorias_seace')->where('estado', 'nueva')->where('en_bandeja', true)->where(fn ($w) => $w->where('responsable_user_id', $u->id)->orWhereNull('responsable_user_id'));
                $n = (clone $q)->count();
                $prioritarias = (clone $q)->where('prioritaria', true)->orderBy('presentacion')->limit(5)->get();

                return [
                    ...$prioritarias->map(fn ($c): array => ['id' => "licitaciones.convocatoria:{$c->id}", 'que' => 'Decidir: '.Str::limit((string) $c->objeto, 60), 'detalle' => "Convocatorias del SEACE · {$c->entidad} · prioritaria".($c->valor_referencial ? ' · '.TipoPendiente::soles($c->valor_referencial) : ''),
                        'url' => '/convocatorias', 'urgencia' => 'semana', 'desde' => $c->created_at])->all(),
                    ...($n - $prioritarias->count() > 0 ? [['id' => 'licitaciones.bandeja:'.($n - $prioritarias->count()), 'que' => ($n - $prioritarias->count()).' convocatorias nuevas en tu bandeja', 'detalle' => 'Convocatorias del SEACE · coinciden con la búsqueda de la empresa', 'url' => '/convocatorias', 'urgencia' => 'saber']] : []),
                ];
            }, 'heroicon-o-inbox-arrow-down', 'convocatorias_seace.estado = nueva en la bandeja'));

        $r->declarar(new TipoPendiente('licitaciones.por-decidir', 'Conseguir el negocio', 'Licitaciones registradas por decidir', 'Su responsable; sin responsable, quien gestiona licitaciones', 'Decidir',
            fn (User $u): array => ! $u->can(LicitacionesService::PERMISO_GESTIONAR) ? [] : DB::table('licitaciones')->where('estado', 'registrada')->whereNull('oportunidad_id')->where(fn ($q) => $q->where('responsable_user_id', $u->id)->orWhereNull('responsable_user_id'))->get()
                ->map(fn ($l): array => ['id' => "licitaciones.decidir:{$l->id}", 'que' => "Participar o no en {$l->nomenclatura}", 'detalle' => 'Oportunidades · Por calificar · '.Str::limit((string) $l->objeto, 50), 'url' => '/oportunidades', 'urgencia' => 'urgente', 'desde' => $l->created_at])->all(),
            'heroicon-o-trophy', 'licitaciones registradas sin oportunidad'));

        $r->declarar(new TipoPendiente('licitaciones.sin-resultado', 'Licitaciones', 'Licitaciones presentadas sin resultado', 'Su responsable', 'Registrar',
            fn (User $u): array => DB::table('licitaciones')->where('estado', 'presentada')->where('responsable_user_id', $u->id)->get()
                ->map(fn ($l): array => ['id' => "licitaciones.resultado:{$l->id}", 'que' => "Registrar el resultado de {$l->nomenclatura}", 'detalle' => 'Licitaciones · presentada '.TipoPendiente::hace($l->fecha_presentacion), 'url' => '/oportunidades', 'urgencia' => 'saber', 'desde' => $l->fecha_presentacion])->all(),
            'heroicon-o-trophy', 'licitaciones.estado = presentada'));
    }
}
