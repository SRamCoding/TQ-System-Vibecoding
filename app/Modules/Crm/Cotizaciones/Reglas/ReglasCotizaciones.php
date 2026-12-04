<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Reglas;

use App\Modules\Nucleo\Reglas\RegistroReglas;
use App\Modules\Nucleo\Reglas\ReglaNegocio;
use Illuminate\Support\Facades\DB;

/** Observación 16.2.6 (MV-145): las reglas de Cotizaciones, en frases, para «Reglas del negocio». */
final class ReglasCotizaciones
{
    public static function declarar(RegistroReglas $r): void
    {
        // Las cotizaciones abiertas (borrador, por aprobar o emitida) con margen bajo el mínimo.
        $bajo = fn (string $minimo): int => DB::table('cotizaciones as c')->join('estados as e', 'e.id', '=', 'c.estado_id')
            ->whereIn('e.codigo', ['borrador', 'por_aprobar', 'emitida'])->where('c.margen_porcentaje', '<', $minimo)->count();
        $r->declarar(new ReglaNegocio('cotizacion-margen-minimo', 'Aprobaciones', 'Una cotización con margen menor a {minimo} necesita la aprobación de Gerencia.',
            ['minimo' => ['crm.cotizacion_margen_minimo', 'pct']],
            afecta: fn (array $v): string => ($n = $bajo($v['minimo'])) === 0 ? 'Hoy ninguna cotización abierta está bajo el mínimo.' : "Hoy {$n} ".($n === 1 ? 'cotización abierta necesita' : 'cotizaciones abiertas necesitan').' aprobación.',
            impacto: function (array $antes, array $despues) use ($bajo): string {
                $d = $bajo($despues['minimo']) - $bajo($antes['minimo']);

                return $d === 0 ? 'Ninguna cotización abierta cambia.' : ($d > 0 ? "{$d} ".($d === 1 ? 'cotización abierta pasaría' : 'cotizaciones abiertas pasarían').' a necesitar aprobación.' : (-$d).' '.(-$d === 1 ? 'cotización abierta dejaría' : 'cotizaciones abiertas dejarían').' de necesitar aprobación.');
            }, orden: 10));
        $r->declarar(new ReglaNegocio('cotizacion-margen-objetivo', 'Márgenes', 'El margen objetivo de una cotización es {objetivo}; por debajo se ve en ámbar.',
            ['objetivo' => ['crm.cotizacion_margen_objetivo', 'pct']], orden: 10));
    }
}
