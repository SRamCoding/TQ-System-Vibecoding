<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Listas;

use App\Modules\Nucleo\Enums\GrupoCatalogo;
use Closure;

/**
 * Observación 25.7 (MV-226): las cajas de Directorio › Listas que abren su propia pantalla (tarjetas con ícono) en vez del
 * panel. Cada módulo registra las suyas (Compras, las categorías de herramienta) y aparecen en el grupo que digan.
 */
final class RegistroListas
{
    /** @var list<array{grupo: GrupoCatalogo, clave: string, titulo: string, descripcion: string, icono: string, url: Closure(): string, cantidad: Closure(): string}> */
    private array $cajas = [];

    /**
     * @param  Closure(): string  $url
     * @param  Closure(): string  $cantidad  «9 activas»
     */
    public function registrar(GrupoCatalogo $grupo, string $clave, string $titulo, string $descripcion, string $icono, Closure $url, Closure $cantidad): void
    {
        $this->cajas[] = ['grupo' => $grupo, 'clave' => $clave, 'titulo' => $titulo, 'descripcion' => $descripcion, 'icono' => $icono, 'url' => $url, 'cantidad' => $cantidad];
    }

    /** @return list<array{grupo: GrupoCatalogo, clave: string, titulo: string, descripcion: string, icono: string, url: Closure(): string, cantidad: Closure(): string}> */
    public function delGrupo(GrupoCatalogo $grupo): array
    {
        return array_values(array_filter($this->cajas, fn (array $c): bool => $c['grupo'] === $grupo));
    }
}
