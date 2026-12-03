<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Buscador;

use App\Modules\Erp\Finanzas\Filament\Pages\CajaBancos;
use App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura;
use App\Modules\Erp\Finanzas\Filament\Pages\Fondos;
use App\Modules\Erp\Finanzas\Filament\Pages\PorPagar;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;

/** Observación 15.7 (MV-134): lo de Finanzas que encuentra el buscador de arriba. */
final class BuscablesFinanzas
{
    public static function declarar(RegistroBuscador $r): void
    {
        foreach (['compra' => ['facturas-proveedor', 'Facturas de proveedor', 'heroicon-o-inbox-arrow-down', 50], 'venta' => ['facturas-emitidas', 'Facturas emitidas', 'heroicon-o-paper-airplane', 51]] as $clase => [$clave, $nombre, $icono, $orden]) {
            $r->tipo(new TipoBuscable($clave, $nombre, $icono,
                fn (): bool => FichaFactura::canAccess(),
                fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('comprobantes')->where('clase', $clase), ['serie_numero', 'ruc', 'razon_social'], $q)->limit($n)
                    ->get(['id', 'serie_numero', 'ruc', 'razon_social', 'total', 'estado', 'emision'])
                    ->map(fn ($c): array => ['id' => $c->id, 'titulo' => "{$c->serie_numero} · {$c->razon_social}", 'contexto' => "RUC {$c->ruc} · S/ ".number_format((float) $c->total, 2).' · '.str_replace('_', ' ', (string) $c->estado), 'url' => "/factura/{$c->id}"])->all(), $orden));
        }
        $r->tipo(new TipoBuscable('fondos', 'Fondos', 'heroicon-o-wallet',
            fn (): bool => Fondos::canAccess(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('fondos')->leftJoin('proyectos', 'proyectos.id', '=', 'fondos.proyecto_id'), ['fondos.codigo', 'fondos.responsable', 'proyectos.codigo'], $q)->limit($n)
                ->get(['fondos.id', 'fondos.codigo', 'fondos.responsable', 'fondos.monto', 'fondos.estado', 'proyectos.codigo as proyecto'])
                ->map(fn ($f): array => ['id' => $f->id, 'titulo' => "{$f->codigo} · {$f->responsable}", 'contexto' => trim(($f->proyecto ?? '').' · S/ '.number_format((float) $f->monto, 2).' · '.str_replace('_', ' ', (string) $f->estado), ' ·'),
                    'url' => '/fondos?action=verFondo&actionArguments='.urlencode((string) json_encode(['fondo' => $f->id]))])->all(), 52));
        $r->pantalla('Flujo de caja', '/caja-bancos', fn (): bool => CajaBancos::canAccess(), ['flujo', 'caja', 'saldo', 'bancos'], 'heroicon-o-chart-bar', 'Finanzas · Caja y bancos');
        $r->accion('Registrar factura de proveedor', '/por-pagar?action=compra', fn (): bool => PorPagar::canAccess(), ['registrar factura', 'nueva factura', 'compra'], 'heroicon-o-plus', 'Finanzas · Por pagar');
    }
}
