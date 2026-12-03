<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Pages;

use App\Modules\Nucleo\Filament\Clusters\Configuracion;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;

/**
 * Observación 14.1 (MV-126): «Qué alimenta Mien», para el administrador. Todos los tipos de pendiente que declaran los
 * módulos (y las fuentes de antes), de qué módulo vienen, a quién le llegan, qué los resuelve, de qué estado nacen y
 * cuántos hay hoy entre todas las personas activas: si algo no está entrando, se ve aquí.
 */
final class QueAlimentaMien extends Page
{
    protected static ?string $cluster = Configuracion::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationLabel = 'Qué alimenta Mien';

    protected static ?string $title = 'Qué alimenta Mien';

    protected static ?string $slug = 'que-alimenta-mien';

    protected static ?int $navigationSort = 17;

    protected string $view = 'nucleo::filament.mien.que-alimenta';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can('roles.gestionar');
    }

    public function getSubheading(): string
    {
        return 'Cada módulo declara sus tipos de pendiente; Mien los junta para cada persona. Un tipo en cero no es un error: hoy no hay nada de eso.';
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $registro = app(RegistroPendientesMien::class);
        $porTipo = [];
        $personas = [];
        foreach (User::query()->where('es_activo', true)->where('es_sistema', false)->get() as $u) {
            foreach ($registro->pendientesDe($u) as $p) {
                $porTipo[$p['tipo']]['ids'][$p['id']] = true;
                $porTipo[$p['tipo']]['personas'][$u->id] = true;
                $personas[$u->id] = true;
            }
        }
        $tipos = array_map(fn (array $t): array => [...$t, 'hoy' => count($porTipo[$t['clave']]['ids'] ?? []), 'personas' => count($porTipo[$t['clave']]['personas'] ?? [])], $registro->catalogo());
        usort($tipos, fn (array $a, array $b): int => [$a['modulo'], $a['nombre']] <=> [$b['modulo'], $b['nombre']]);

        return ['tipos' => $tipos, 'total' => array_sum(array_column($tipos, 'hoy')), 'personas' => count($personas)];
    }
}
