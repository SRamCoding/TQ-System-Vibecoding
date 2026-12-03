<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Buscador;

use App\Modules\Nucleo\Filament\Resources\Parties\PartyResource;
use Illuminate\Support\Facades\DB;

/** Observación 15.7 (MV-134): lo de Personas y empresas que encuentra el buscador de arriba. */
final class BuscablesNucleo
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('personas', 'Personas y empresas', 'heroicon-o-building-office-2',
            fn (): bool => PartyResource::canViewAny(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('parties'), ['razon_social', 'nombre_comercial', 'nombres', 'apellidos', 'numero_documento'], $q)->limit($n)
                ->get(['id', 'tipo', 'razon_social', 'nombre_comercial', 'nombres', 'apellidos', 'numero_documento'])
                ->map(fn ($p): array => ['id' => $p->id, 'titulo' => (string) ($p->razon_social ?: trim($p->nombres.' '.$p->apellidos)),
                    'contexto' => trim((strlen((string) $p->numero_documento) === 11 ? 'RUC ' : 'DNI ').$p->numero_documento.($p->nombre_comercial ? ' · '.$p->nombre_comercial : ''), ' ·'), 'url' => "/personas/{$p->id}"])->all(), 35));
        $r->accion('Registrar persona o empresa', '/personas/registrar', fn (): bool => PartyResource::canViewAny(), ['nueva empresa', 'cliente', 'proveedor', 'ruc'], 'heroicon-o-user-plus', 'Personas y empresas');
    }
}
