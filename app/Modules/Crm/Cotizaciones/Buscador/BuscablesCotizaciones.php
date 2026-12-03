<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Buscador;

use App\Modules\Crm\Cotizaciones\Filament\Resources\Cotizaciones\CotizacionResource;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Cotizaciones que encuentra el buscador de arriba. */
final class BuscablesCotizaciones
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('cotizaciones', 'Cotizaciones', 'heroicon-o-document-currency-dollar',
            fn (): bool => CotizacionResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('cotizaciones')->leftJoin('cuentas', 'cuentas.id', '=', 'cotizaciones.cuenta_id')->leftJoin('parties', 'parties.id', '=', 'cuentas.party_id')->leftJoin('oportunidades', 'oportunidades.id', '=', 'cotizaciones.oportunidad_id'),
                ['cotizaciones.numero', 'oportunidades.nombre', 'parties.razon_social'], $q)->limit($n)
                ->get(['cotizaciones.id', 'cotizaciones.numero', 'cotizaciones.numero_version', 'cotizaciones.total', 'oportunidades.nombre as oportunidad', 'parties.razon_social'])
                ->map(fn ($c): array => ['id' => $c->id, 'titulo' => "{$c->numero} v{$c->numero_version} · ".Str::limit((string) $c->oportunidad, 60), 'contexto' => trim(($c->razon_social ?? '').' · S/ '.number_format((float) $c->total, 2), ' ·'), 'url' => "/cotizaciones/{$c->id}"])->all(), 25));
    }
}
