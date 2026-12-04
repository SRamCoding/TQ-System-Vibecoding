<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Reglas;

use App\Modules\Nucleo\Reglas\RegistroReglas;
use App\Modules\Nucleo\Reglas\ReglaNegocio;

/** Observación 16.2.6 (MV-145): las reglas de Presupuestos, en frases, para «Reglas del negocio». */
final class ReglasPresupuestos
{
    public static function declarar(RegistroReglas $r): void
    {
        $r->declarar(new ReglaNegocio('alerta-partida', 'Alertas', 'Avisar al jefe de proyecto cuando una partida llegue al {pct} de su presupuesto.',
            ['pct' => ['presupuestos.alerta_partida_porcentaje', 'pct']], orden: 10));
        $r->declarar(new ReglaNegocio('jornada', 'Personal', 'La jornada de obra es de {horas}: con ella se calculan el tareo y los rendimientos.',
            ['horas' => ['presupuestos.horas_jornada', 'horas']], orden: 10));
    }
}
