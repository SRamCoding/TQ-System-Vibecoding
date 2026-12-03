<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Mien;

use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): contratos por activar e hitos que se vienen (los de fianza y plazo ya llegan por la fuente «contratos»). */
final class PendientesContratos
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('contratos.por-activar', 'Contratos', 'Contratos por activar', 'Quien gestiona contratos (erp.contratos.gestionar)', 'Activar',
            fn (User $u): array => ! $u->can(ContratosService::PERMISO_GESTIONAR) ? [] : DB::table('contratos')->where('estado', 'borrador')->orderBy('created_at')->get()
                ->map(fn ($c): array => ['id' => "contratos.activar:{$c->id}", 'que' => "Activar el contrato {$c->codigo}", 'detalle' => 'Contratos · '.Str::limit((string) $c->objeto, 50).' · creado '.TipoPendiente::hace($c->created_at),
                    'url' => "/contratos/{$c->id}", 'urgencia' => 'semana', 'desde' => $c->created_at])->all(),
            'heroicon-o-document-check', 'contratos.estado = borrador (nacen al ganar)'));

        $r->declarar(new TipoPendiente('contratos.hito-proximo', 'Contratos', 'Hitos de contrato en 14 días o vencidos', 'Jefe del proyecto; sin jefe, quien ve contratos (erp.contratos.ver)', 'Ver',
            fn (User $u): array => ! $u->can(ContratosService::PERMISO_VER) ? [] : DB::table('contrato_hitos as h')->join('contratos as c', 'c.id', '=', 'h.contrato_id')->join('proyectos as p', 'p.id', '=', 'c.proyecto_id')
                ->where('c.estado', 'vigente')->whereNull('h.fecha_real')->where('h.fecha_prevista', '<=', CarbonImmutable::parse(Calendario::hoy())->addDays(14)->toDateString())
                ->where(fn ($q) => $q->where('p.jefe_proyecto_user_id', $u->id)->orWhereNull('p.jefe_proyecto_user_id'))->orderBy('h.fecha_prevista')->get(['h.*', 'c.codigo', 'p.codigo as pry'])
                ->map(fn ($h): array => ['id' => "contratos.hito:{$h->id}", 'que' => "Hito: {$h->nombre}", 'detalle' => "Contratos · {$h->codigo} · {$h->pry} · ".($h->fecha_prevista < Calendario::hoy() ? 'venció el ' : 'previsto el ').CarbonImmutable::parse($h->fecha_prevista)->format('d/m'),
                    'url' => "/contratos/{$h->contrato_id}", 'urgencia' => $h->fecha_prevista < Calendario::hoy() ? 'urgente' : 'saber', 'desde' => $h->fecha_prevista])->all(),
            'heroicon-o-flag', 'contrato_hitos sin fecha real con fecha prevista en 14 días'));

        $r->declarar(new TipoPendiente('contratos.garantia-solicitada', 'Contratos', 'Cartas fianza solicitadas sin recibir', 'Quien gestiona contratos (erp.contratos.gestionar)', 'Registrar',
            fn (User $u): array => ! $u->can(ContratosService::PERMISO_GESTIONAR) ? [] : DB::table('contrato_garantias as g')->join('contratos as c', 'c.id', '=', 'g.contrato_id')->where('g.estado', 'solicitada')->get(['g.*', 'c.codigo'])
                ->map(fn ($g): array => ['id' => "contratos.garantia:{$g->id}", 'que' => "Recibir la carta fianza de {$g->codigo}", 'detalle' => "Contratos · {$g->banco} · ".TipoPendiente::soles($g->monto), 'url' => "/contratos/{$g->contrato_id}", 'urgencia' => 'semana', 'desde' => $g->created_at])->all(),
            'heroicon-o-shield-check', 'contrato_garantias.estado = solicitada'));

        $r->declarar(new TipoPendiente('contratos.por-liquidar', 'Contratos', 'Contratos culminados sin liquidar', 'Quien gestiona contratos (erp.contratos.gestionar)', 'Liquidar',
            fn (User $u): array => ! $u->can(ContratosService::PERMISO_GESTIONAR) ? [] : DB::table('contratos')->where('estado', 'culminado')->get()
                ->map(fn ($c): array => ['id' => "contratos.liquidar:{$c->id}", 'que' => "Liquidar el contrato {$c->codigo}", 'detalle' => 'Contratos · '.Str::limit((string) $c->objeto, 50), 'url' => "/contratos/{$c->id}", 'urgencia' => 'semana', 'desde' => $c->updated_at])->all(),
            'heroicon-o-document-check', 'contratos.estado = culminado'));
    }
}
