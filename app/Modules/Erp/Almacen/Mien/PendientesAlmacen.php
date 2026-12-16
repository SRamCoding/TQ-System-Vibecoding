<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Mien;

use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 14.1 (MV-126): despachos por hacer, conteos sin cerrar, notas de crédito por recibir y ventas de material por facturar. */
final class PendientesAlmacen
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $r->declarar(new TipoPendiente('almacen.despacho', 'Almacén', 'Despachos pendientes', 'Almacén y compras (erp.compras.comprar)', 'Despachar',
            fn (User $u): array => ! $u->can('erp.compras.comprar') ? [] : DB::table('requerimientos as r')->where('r.estado', 'aprobado')->orderBy('r.fecha_necesidad')->get(['r.*', DB::raw(ComprasService::SQL_PROYECTOS.' AS pry')])
                ->map(fn ($x): array => ['id' => "almacen.despacho:{$x->id}", 'que' => "Despachar {$x->codigo}", 'detalle' => 'Almacén · '.($x->pry ?? 'empresa').' · '.Str::limit((string) $x->descripcion, 40).($x->fecha_necesidad ? ' · lo necesitan el '.CarbonImmutable::parse($x->fecha_necesidad)->format('d/m') : ''),
                    'url' => "/requerimientos/{$x->id}", 'urgencia' => $x->fecha_necesidad !== null && $x->fecha_necesidad <= now()->addDays(2)->toDateString() ? 'urgente' : 'semana', 'desde' => $x->fecha_necesidad, 'grupo' => 'Despachos pendientes'])->all(),
            'heroicon-o-archive-box-arrow-down', 'requerimientos.estado = aprobado'));

        $r->declarar(new TipoPendiente('almacen.conteo-en-curso', 'Almacén', 'Conteos sin cerrar', 'Quien lo empezó', 'Cerrar',
            fn (User $u): array => DB::table('conteos')->where('estado', 'en_curso')->where('created_by', $u->id)->get()
                ->map(fn ($c): array => ['id' => "almacen.conteo:{$c->id}", 'que' => "Cerrar el conteo {$c->codigo}", 'detalle' => 'Almacén · empezado '.TipoPendiente::hace($c->fecha), 'url' => '/almacen', 'urgencia' => 'semana', 'desde' => $c->fecha])->all(),
            'heroicon-o-clipboard-document-check', 'conteos.estado = en_curso'));

        $r->declarar(new TipoPendiente('almacen.nota-credito', 'Finanzas', 'Notas de crédito por recibir', 'Tesorería (erp.finanzas.pagar)', 'Registrar',
            fn (User $u): array => ! $u->can('erp.finanzas.pagar') ? [] : DB::table('devoluciones_proveedor')->where('estado', 'pendiente')->get()
                ->map(fn ($d): array => ['id' => "almacen.nc:{$d->id}", 'que' => 'Registrar la nota de crédito de '.TipoPendiente::soles($d->monto), 'detalle' => "Por pagar · devolución {$d->codigo} · {$d->motivo}", 'url' => '/por-pagar', 'urgencia' => 'semana', 'desde' => $d->fecha])->all(),
            'heroicon-o-receipt-refund', 'devoluciones_proveedor.estado = pendiente'));

        $r->declarar(new TipoPendiente('almacen.venta-por-facturar', 'Facturación y cobranza', 'Ventas de material por facturar', 'Quien factura (erp.finanzas.facturar)', 'Facturar',
            fn (User $u): array => ! $u->can('erp.finanzas.facturar') ? [] : DB::table('ventas_material')->where('estado', 'por_facturar')->get()
                ->map(fn ($v): array => ['id' => "almacen.venta:{$v->id}", 'que' => "Facturar la venta {$v->codigo} · ".TipoPendiente::soles((float) $v->cantidad * (float) $v->precio_unitario), 'detalle' => 'Facturación · '.($v->cliente ?? '').' · '.TipoPendiente::hace($v->fecha),
                    'url' => '/facturas-emitidas', 'urgencia' => 'semana', 'desde' => $v->fecha])->all(),
            'heroicon-o-document-text', 'ventas_material.estado = por_facturar'));
    }
}
