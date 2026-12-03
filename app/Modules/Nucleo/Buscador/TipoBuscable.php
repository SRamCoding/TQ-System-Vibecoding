<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Buscador;

use App\Modules\Nucleo\Models\User;
use Closure;

/**
 * Observación 15.7 (MV-134): un tipo de cosa que el buscador de arriba encuentra (proyectos, facturas, personas…).
 * Lo declara su módulo en `Buscador/Buscables<Modulo>.php`, como los pendientes de Mien.
 *
 * - `puede(User)`: si la persona puede verlo (el mismo permiso de su pantalla).
 * - `buscar(string $texto, int $limite)`: list<{id, titulo, contexto, url}>, lo más parecido primero. Para buscar
 *   sin tildes ni mayúsculas y con tolerancia a errores chicos, usa `RegistroBuscador::coincide()`.
 */
final readonly class TipoBuscable
{
    /**
     * @param  Closure(User): bool  $puede
     * @param  Closure(string, int): list<array{id: int|string, titulo: string, contexto: string, url: string}>  $buscar
     */
    public function __construct(
        public string $clave,
        public string $nombre,
        public string $icono,
        public Closure $puede,
        public Closure $buscar,
        public int $orden = 50,
    ) {}
}
