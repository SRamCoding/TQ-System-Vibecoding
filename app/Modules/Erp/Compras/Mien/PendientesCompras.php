<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Mien;

use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\SugerenciasService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): los tipos de pendiente de Compras en Mien. */
final class PendientesCompras
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('compras.requerimiento-por-aprobar', 'Compras', 'Requerimientos por aprobar', 'Quien aprueba compras (erp.compras.aprobar)', 'Revisar',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_APROBAR) ? [] : DB::table('requerimientos as r')->leftJoin('users as s', 's.id', '=', 'r.solicitante_user_id')
                ->where('r.estado', 'por_aprobar')->orderBy('r.created_at')->get(['r.id', 'r.codigo', 'r.descripcion', 'r.created_at', 'r.fecha_necesidad', DB::raw(ComprasService::SQL_PROYECTOS.' AS pry'), 's.name'])
                ->map(fn ($x): array => ['id' => "compras.req:{$x->id}", 'que' => "Aprobar el requerimiento {$x->codigo}", 'detalle' => 'Compras · '.($x->pry ?? 'empresa').' · '.Str::limit((string) $x->descripcion, 50).($x->name ? ' · pidió '.explode(' ', $x->name)[0].' '.TipoPendiente::hace($x->created_at) : ''),
                    'url' => "/requerimientos/{$x->id}", 'urgencia' => $x->fecha_necesidad !== null && $x->fecha_necesidad <= now()->addDays(7)->toDateString() ? 'urgente' : 'semana', 'desde' => $x->created_at])->all(),
            'heroicon-o-clipboard-document-list', 'requerimientos.estado = por_aprobar'));

        $r->declarar(new TipoPendiente('compras.orden-por-aprobar', 'Compras', 'Órdenes por aprobar', 'Quien aprueba compras (erp.compras.aprobar)', 'Revisar',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_APROBAR) ? [] : DB::table('ordenes as o')->leftJoin('proyectos as p', 'p.id', '=', 'o.proyecto_id')->where('o.estado', 'borrador')->orderBy('o.created_at')
                ->get(['o.id', 'o.codigo', 'o.proveedor_nombre', 'o.created_at', 'p.codigo as pry'])
                ->map(fn ($x): array => ['id' => "compras.orden:{$x->id}", 'que' => "Aprobar la orden {$x->codigo}", 'detalle' => "Compras · {$x->proveedor_nombre} · ".($x->pry ?? 'empresa').' · '.TipoPendiente::hace($x->created_at),
                    'url' => "/ordenes/{$x->id}", 'urgencia' => 'semana', 'desde' => $x->created_at])->all(),
            'heroicon-o-shopping-cart', 'ordenes.estado = borrador'));

        // Observación 23.6 (MV-205): la versión nueva de una orden aprobada también espera su firma.
        $r->declarar(new TipoPendiente('compras.version-por-aprobar', 'Compras', 'Versiones de orden por aprobar', 'Quien aprueba compras (erp.compras.aprobar)', 'Revisar',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_APROBAR) ? [] : DB::table('orden_versiones as v')->join('ordenes as o', 'o.id', '=', 'v.orden_id')->where('v.estado', 'por_aprobar')->where('v.numero', '>', 1)->orderBy('v.enviada_aprobar_at')
                ->get(['o.id', 'o.codigo', 'o.proveedor_nombre', 'v.numero', 'v.motivo', 'v.enviada_aprobar_at'])
                ->map(fn ($x): array => ['id' => "compras.version:{$x->id}-{$x->numero}", 'que' => "Aprobar la versión {$x->numero} de {$x->codigo}", 'detalle' => "Compras · {$x->proveedor_nombre} · {$x->motivo} · ".TipoPendiente::hace($x->enviada_aprobar_at),
                    'url' => "/ordenes/{$x->id}?version={$x->numero}", 'urgencia' => 'semana', 'desde' => $x->enviada_aprobar_at])->all(),
            'heroicon-o-document-duplicate', 'orden_versiones.estado = por_aprobar y numero > 1'));

        $r->declarar(new TipoPendiente('compras.cuadro-abierto', 'Compras', 'Cuadros comparativos sin adjudicar', 'Compras (erp.compras.comprar)', 'Adjudicar',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_COMPRAR) ? [] : DB::table('cuadros_comparativos as c')->join('requerimientos as r', 'r.id', '=', 'c.requerimiento_id')->where('c.estado', 'abierto')->get(['c.*', 'r.codigo as req'])
                ->map(fn ($c): array => ['id' => "compras.cuadro:{$c->id}", 'que' => "Adjudicar el cuadro {$c->codigo}", 'detalle' => "Compras · requerimiento {$c->req} · abierto ".TipoPendiente::hace($c->created_at), 'url' => '/requerimientos', 'urgencia' => 'semana', 'desde' => $c->created_at])->all(),
            'heroicon-o-scale', 'cuadros_comparativos.estado = abierto'));

        $r->declarar(new TipoPendiente('compras.oferta-vencida', 'Compras', 'Solicitudes de oferta vencidas sin respuesta', 'Compras (erp.compras.comprar)', 'Recordar',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_COMPRAR) ? [] : DB::table('solicitudes_oferta as s')->join('parties as p', 'p.id', '=', 's.proveedor_party_id')->whereNull('s.respondida_at')->where('s.vence_at', '<', now())->get(['s.*', 'p.razon_social'])
                ->map(fn ($s): array => ['id' => "compras.oferta:{$s->id}", 'que' => "Recordar a {$s->razon_social} su oferta", 'detalle' => 'Compras · venció '.TipoPendiente::hace($s->vence_at), 'url' => '/requerimientos', 'urgencia' => 'semana', 'desde' => $s->vence_at, 'grupo' => 'Ofertas de proveedores vencidas'])->all(),
            'heroicon-o-envelope', 'solicitudes_oferta sin respuesta con vence_at pasado'));

        $r->declarar(new TipoPendiente('compras.herramienta-no-volvio', 'Abastecer', 'Herramientas que no volvieron', 'Quien ve compras (erp.compras.ver)', 'Ver',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_VER) ? [] : DB::table('herramientas as h')->leftJoin('colaboradores as c', 'c.id', '=', 'h.colaborador_id')->where('h.estado', 'en_obra')->where('h.debe_volver', '<', now()->toDateString())->get(['h.*', 'c.nombres'])
                ->map(fn ($h): array => ['id' => "compras.herramienta:{$h->id}", 'que' => "Pedir la devolución de {$h->nombre}", 'detalle' => "Herramientas · {$h->codigo} · la tiene ".($h->nombres ?? '—').' · debía volver el '.CarbonImmutable::parse($h->debe_volver)->format('d/m'), 'url' => '/almacen/herramientas', 'urgencia' => 'semana', 'desde' => $h->debe_volver])->all(),
            'heroicon-o-wrench', 'herramientas en obra con debe_volver pasado'));

        // Observación 24.7 (MV-213): lo que el plan de compras dice que hay que pedir esta semana (y lo que ya va tarde).
        $r->declarar(new TipoPendiente('compras.materiales-por-pedir', 'Compras', 'Materiales por pedir', 'Jefe del proyecto, responsable de la partida o Compras', 'Ver',
            fn (User $u): array => ! $u->can(ComprasService::PERMISO_VER) ? [] : array_map(fn (array $s): array => ['id' => "compras.sugerencia:{$s['proyecto']->id}",
                'que' => $s['porPedir'].' '.($s['porPedir'] === 1 ? 'material' : 'materiales').' por pedir esta semana', 'detalle' => "Compras · {$s['proyecto']->codigo} · ".Str::limit($s['proyecto']->nombre, 40).($s['tarde'] > 0 ? " · {$s['tarde']} ya ".($s['tarde'] === 1 ? 'va' : 'van').' tarde' : ''),
                'url' => "/requerimientos?proyecto={$s['proyecto']->id}#sugeridos", 'urgencia' => $s['tarde'] > 0 ? 'urgente' : 'semana', 'desde' => $s['limite']?->toDateString()], app(SugerenciasService::class)->porPersona($u, app(AbastecerService::class))),
            'heroicon-o-sparkles', 'plan de compras: fecha límite hasta el fin de esta semana'));
    }
}
