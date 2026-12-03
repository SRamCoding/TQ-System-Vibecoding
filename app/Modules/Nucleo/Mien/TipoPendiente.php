<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Mien;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Closure;
use InvalidArgumentException;

/**
 * Observación 14.1 (MV-126): un tipo de pendiente de Mien. Cada módulo declara los suyos en RegistroPendientesMien: qué
 * es, de qué módulo viene, a quién le llega, qué lo resuelve y cómo encontrar los de una persona. Regla: todo estado
 * nuevo que espera la acción de alguien declara su tipo (ARCHITECTURE.md).
 *
 * `items(User)` devuelve los pendientes de esa persona, cada uno:
 *   id (único y estable: "finanzas.gasto:12"), que (qué hacer, corto), detalle (módulo · documento · por qué),
 *   url (dónde se resuelve), urgencia ('urgente' | 'semana' | 'saber'), desde (?fecha en que empezó a esperar),
 *   accion (?etiqueta del botón; si no, la del tipo) y mien (?['accion' => clave de AccionMien, 'args' => [...]]
 *   para resolverlo ahí mismo).
 */
final readonly class TipoPendiente
{
    public const array URGENCIAS = ['urgente' => 'Urgente', 'semana' => 'Esta semana', 'saber' => 'Para saber'];

    /**
     * @param  Closure(User): list<array<string, mixed>>  $items
     */
    public function __construct(
        public string $clave,
        public string $modulo,
        public string $nombre,
        /** A quién le llega, en palabras (permiso o persona): «Quien aprueba gastos (erp.finanzas.pagar)». */
        public string $aQuien,
        /** La acción que lo resuelve: «Aprobar», «Programar», «Revisar». */
        public string $accion,
        public Closure $items,
        /** Ícono de su módulo (heroicon). */
        public string $icono = 'heroicon-o-bell',
        /** De qué estado o fecha nace, en palabras (para «Qué alimenta Mien»). */
        public string $desde = '',
    ) {
        if (preg_match('/^[a-z][a-z0-9.\-]{0,59}$/', $clave) !== 1) {
            throw new InvalidArgumentException("La clave del tipo de pendiente [{$clave}] lleva minúsculas, cifras, puntos y guiones.");
        }
    }

    /** «hoy», «hace 1 día», «hace 5 días»: cuánto lleva esperando. */
    public static function hace(?string $fecha): string
    {
        if ($fecha === null) {
            return '';
        }
        $d = (int) CarbonImmutable::parse(substr($fecha, 0, 10))->diffInDays(CarbonImmutable::parse(Calendario::hoy()));

        return $d <= 0 ? 'hoy' : ($d === 1 ? 'hace 1 día' : "hace {$d} días");
    }

    /** «S/ 1,234.56». */
    public static function soles(mixed $monto): string
    {
        return 'S/ '.number_format((float) $monto, 2);
    }
}
