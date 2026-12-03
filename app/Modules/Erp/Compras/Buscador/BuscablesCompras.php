<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Buscador;

use App\Modules\Erp\Compras\Filament\Resources\Ordenes\OrdenResource;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\RequerimientoResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Compras que encuentra el buscador de arriba. */
final class BuscablesCompras
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('requerimientos', 'Requerimientos', 'heroicon-o-clipboard-document-list',
            fn (): bool => RequerimientoResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('requerimientos')->leftJoin('proyectos', 'proyectos.id', '=', 'requerimientos.proyecto_id'), ['requerimientos.codigo', 'requerimientos.descripcion', 'proyectos.codigo'], $q)->limit($n)
                ->get(['requerimientos.id', 'requerimientos.codigo', 'requerimientos.descripcion', 'requerimientos.estado', 'proyectos.codigo as proyecto'])
                ->map(fn ($x): array => ['id' => $x->id, 'titulo' => "{$x->codigo} · ".Str::limit((string) $x->descripcion, 60), 'contexto' => trim(($x->proyecto ?? '').' · '.str_replace('_', ' ', (string) $x->estado), ' ·'), 'url' => "/requerimientos/{$x->id}"])->all(), 45));
        $r->tipo(new TipoBuscable('ordenes', 'Órdenes de compra y servicio', 'heroicon-o-shopping-cart',
            fn (): bool => OrdenResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('ordenes')->leftJoin('parties', 'parties.id', '=', 'ordenes.proveedor_party_id'), ['ordenes.codigo', 'ordenes.proveedor_nombre', 'parties.razon_social', 'parties.numero_documento'], $q)->limit($n)
                ->get(['ordenes.id', 'ordenes.codigo', 'ordenes.clase', 'ordenes.estado', 'ordenes.proveedor_nombre', 'parties.razon_social'])
                ->map(fn ($o): array => ['id' => $o->id, 'titulo' => "{$o->codigo} · ".($o->razon_social ?? $o->proveedor_nombre), 'contexto' => trim(($o->clase === 'servicio' ? 'Orden de servicio' : 'Orden de compra').' · '.str_replace('_', ' ', (string) $o->estado), ' ·'), 'url' => "/ordenes/{$o->id}"])->all(), 46));
    }
}
