<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Buscador;

use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Observación 15.7 (MV-134): lo de Catálogo que encuentra el buscador de arriba. */
final class BuscablesCatalogo
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('productos', 'Productos', 'heroicon-o-cube',
            fn (): bool => auth()->user()?->can(PreciosCatalogoService::PERMISO_VER) ?? false,
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('productos'), ['codigo', 'descripcion', 'marca', 'modelo'], $q)->limit($n)
                ->get(['id', 'codigo', 'descripcion', 'marca', 'modelo'])
                ->map(fn ($p): array => ['id' => $p->id, 'titulo' => Str::limit((string) $p->descripcion, 80), 'contexto' => trim("{$p->codigo} · ".trim($p->marca.' '.$p->modelo), ' ·'), 'url' => "/almacen/item/{$p->id}"])->all(), 40));
    }
}
