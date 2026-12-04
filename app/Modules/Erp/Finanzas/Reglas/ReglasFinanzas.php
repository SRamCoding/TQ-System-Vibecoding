<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Reglas;

use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Reglas\RegistroReglas;
use App\Modules\Nucleo\Reglas\ReglaNegocio;

/** Observación 16.2.6 (MV-145): las reglas de Finanzas, en frases, para «Reglas del negocio». */
final class ReglasFinanzas
{
    public static function declarar(RegistroReglas $r): void
    {
        $bajo = function (string $colchon): array {
            $hoy = now('America/Lima')->format('Y-m');
            $meses = array_slice(array_values(array_filter(app(TesoreriaService::class)->grafico(), fn (array $m): bool => $m['mes'] >= $hoy)), 0, 6);

            return array_values(array_filter($meses, fn (array $m): bool => $m['saldo'] < (float) $colchon));
        };
        $r->declarar(new ReglaNegocio('colchon-caja', 'Caja', 'Avisar a Tesorería cuando el saldo proyectado de un mes baje de {colchon}.',
            ['colchon' => ['finanzas.colchon_caja', 'soles']],
            afecta: fn (array $v): string => ($n = count($bajo($v['colchon']))) === 0 ? 'En los próximos 6 meses ningún mes baja del colchón.' : "En los próximos 6 meses, {$n} ".($n === 1 ? 'mes queda' : 'meses quedan').' bajo el colchón.',
            impacto: fn (array $a, array $d): string => ($x = count($bajo($d['colchon'])) - count($bajo($a['colchon']))) === 0 ? 'Los meses bajo el colchón no cambian.' : ($x > 0 ? "{$x} ".($x === 1 ? 'mes más quedaría' : 'meses más quedarían').' bajo el colchón.' : (-$x).' '.(-$x === 1 ? 'mes dejaría' : 'meses dejarían').' de estar bajo el colchón.'),
            orden: 10));
    }
}
