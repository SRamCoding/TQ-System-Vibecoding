<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Anual;

use Closure;

/**
 * Observación 16.10 (MV-152): algo que Gerencia fija una vez al año (las metas, el presupuesto de la empresa…). Cada
 * módulo declara las suyas en RegistroCosasDelAnio: el registro las pide como pendiente de fin de año en Mien y las
 * lista en «Reglas del negocio», para que no se escape ninguna.
 */
final readonly class CosaDelAnio
{
    /**
     * @param  Closure(int): bool  $fijada  si ya está fijada para ese año
     * @param  Closure(int): string  $url  dónde se fija la de ese año
     */
    public function __construct(
        public string $clave,
        /** «Metas del año», «Presupuesto de la empresa». */
        public string $nombre,
        public string $modulo,
        /** Quien la fija (permiso). */
        public string $permiso,
        /** El pendiente: «Fija las metas de {anio}». */
        public string $que,
        /** El botón: «Fijar metas». */
        public string $accion,
        public Closure $fijada,
        public Closure $url,
        public string $icono = 'heroicon-o-calendar-days',
        /** Qué cuenta como fijada, en palabras. */
        public string $cuando = '',
    ) {}
}
