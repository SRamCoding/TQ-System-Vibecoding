<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Mien\Tipos;

use App\Modules\Nucleo\Aprobaciones\RegistroResumenesAprobacion;
use App\Modules\Nucleo\Mien\AccionMien;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\AprobacionesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 14.1 (MV-126): lo del núcleo en Mien: las firmas que esperan a la persona (se firman ahí mismo), las
 * solicitudes de permiso y los tickets de ayuda (a quien gestiona roles), y los avisos de la campana sin leer que
 * llevan a algo que hacer.
 */
final class PendientesNucleo
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('nucleo.firma', 'Aprobaciones', 'Aprobaciones que esperan tu firma', 'Quien firma ese paso (reglas de aprobación)', 'Aprobar',
            fn (User $u): array => array_map(fn ($p): array => ['id' => "nucleo.firma:{$p->firmaId}", 'que' => 'Aprobar '.lcfirst($p->documento),
                'detalle' => trim(explode(' ', ucfirst($p->documento))[0].' · '.$p->paso.' · '.TipoPendiente::soles($p->montoSoles).($p->solicitante ? ' · pidió '.explode(' ', $p->solicitante)[0] : '').' '.TipoPendiente::hace($p->pedidaAt->toDateTimeString())),
                'url' => $p->enlace ?? '/mis-aprobaciones', 'urgencia' => 'urgente', 'desde' => $p->pedidaAt->toDateTimeString(), 'accion' => 'Aprobar',
                'mien' => ['accion' => 'nucleo.firmar', 'args' => ['tipo' => $p->documentoType, 'id' => $p->documentoId, 'transicion' => $p->transicion, 'version' => $p->version]]],
                app(AprobacionesService::class)->bandeja($u, app(RegistroResumenesAprobacion::class))),
            'heroicon-o-check-badge', 'firmas_aprobacion pendiente de una ronda abierta que le toca'));

        $r->declarar(new TipoPendiente('nucleo.solicitud-permiso', 'Sistema', 'Solicitudes de permiso', 'Quien gestiona roles (roles.gestionar)', 'Revisar',
            fn (User $u): array => ! $u->can('roles.gestionar') ? [] : DB::table('solicitudes_permiso as s')->join('users as x', 'x.id', '=', 's.user_id')->where('s.estado', 'pendiente')->orderBy('s.created_at')->get(['s.*', 'x.name'])
                ->map(fn ($s): array => ['id' => "nucleo.solicitud:{$s->id}", 'que' => "{$s->name} pide «{$s->accion}»", 'detalle' => 'Sistema · Solicitudes de permiso · '.TipoPendiente::hace($s->created_at).($s->motivo ? ' · '.Str::limit($s->motivo, 40) : ''),
                    'url' => '/solicitudes-permiso', 'urgencia' => 'semana', 'desde' => $s->created_at, 'grupo' => 'Solicitudes de permiso'])->all(),
            'heroicon-o-key', 'solicitudes_permiso.estado = pendiente'));

        $r->declarar(new TipoPendiente('nucleo.ticket-ayuda', 'Sistema', 'Tickets de ayuda sin resolver', 'Soporte (roles.gestionar)', 'Atender',
            fn (User $u): array => ! $u->can('roles.gestionar') ? [] : DB::table('tickets_ayuda')->whereIn('estado', ['sin_atender', 'en_curso'])->orderBy('created_at')->get()
                ->map(fn ($t): array => ['id' => "nucleo.ticket:{$t->id}", 'que' => 'Ayuda: '.Str::limit((string) $t->resumen, 60), 'detalle' => "Sistema · {$t->codigo} · ".($t->estado === 'sin_atender' ? 'sin atender' : 'en curso').' · '.TipoPendiente::hace($t->created_at),
                    'url' => '/tickets-ayuda', 'urgencia' => $t->estado === 'sin_atender' ? 'semana' : 'saber', 'desde' => $t->created_at, 'grupo' => 'Tickets de ayuda'])->all(),
            'heroicon-o-lifebuoy', 'tickets_ayuda sin atender o en curso'));

        $r->declarar(new TipoPendiente('nucleo.aviso', 'Avisos', 'Avisos de la campana sin leer que piden algo', 'La persona avisada', 'Ver',
            fn (User $u): array => DB::table('notificaciones')->where('notifiable_type', $u->getMorphClass())->where('notifiable_id', $u->id)->whereNull('read_at')->orderByDesc('created_at')->limit(20)->get()
                ->map(function ($n): ?array {
                    $d = json_decode((string) $n->data, true) ?: [];
                    $url = collect($d['actions'] ?? [])->pluck('url')->filter()->first();

                    return $url === null ? null : ['id' => "nucleo.aviso:{$n->id}", 'que' => (string) ($d['title'] ?? 'Aviso'), 'detalle' => 'Aviso · '.Str::limit((string) ($d['body'] ?? ''), 60).' · '.TipoPendiente::hace($n->created_at),
                        'url' => (string) $url, 'urgencia' => 'saber', 'desde' => $n->created_at, 'mien' => ['accion' => 'nucleo.leer-aviso', 'args' => ['id' => (int) $n->id, 'url' => (string) $url]], 'accion' => 'Ver'];
                })->filter()->values()->all(),
            'heroicon-o-bell', 'notificaciones sin leer con una acción'));

        $r->registrarAccion(new AccionMien('nucleo.firmar', 'Aprobar', fn (array $a): array => [],
            fn (array $a, array $d) => app(AprobacionesService::class)->firmar((string) $a['tipo'], (int) $a['id'], (string) $a['transicion'], auth()->user(), isset($a['version']) ? (int) $a['version'] : null), 'Aprobado.'));
        $r->registrarAccion(new AccionMien('nucleo.leer-aviso', 'Ver el aviso', fn (array $a): array => [],
            fn (array $a, array $d) => DB::table('notificaciones')->where('id', $a['id'])->where('notifiable_id', auth()->id())->update(['read_at' => now()]), ''));

        $r->declarar(new TipoPendiente('nucleo.autoaprobacion', 'Aprobaciones', 'Autoaprobaciones por revisar', 'Quien administra reglas de aprobación (catalogos.ver)', 'Revisar',
            fn (User $u): array => ! $u->can('catalogos.ver') ? [] : DB::table('firmas_aprobacion as f')->leftJoin('users as x', 'x.id', '=', 'f.user_id')->where('f.es_autoaprobacion', true)->whereNull('f.revisada_at')->where('f.user_id', '!=', $u->id)->get(['f.*', 'x.name'])
                ->map(fn ($f): array => ['id' => "nucleo.autoaprobacion:{$f->id}", 'que' => 'Revisar la autoaprobación de '.($f->name ?? 'alguien'), 'detalle' => 'Aprobaciones · '.Str::limit((string) $f->motivo_autoaprobacion, 60).' · '.TipoPendiente::hace($f->firmado_at), 'url' => '/reglas-aprobacion', 'urgencia' => 'saber', 'desde' => $f->firmado_at])->all(),
            'heroicon-o-check-badge', 'firmas_aprobacion autoaprobadas sin revisar'));
    }
}
