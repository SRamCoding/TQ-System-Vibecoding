<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 24.7 (MV-213): fechas de inicio cercanas a hoy en las partidas de la historia clínica del hospital
 * (PRY-2026-0002), para que «El sistema sugiere pedir» salga con los cuatro casos: va tarde, pedir esta semana, pedir la
 * próxima y lo que ya hay en el Almacén Central. Al repetirse, mueve las fechas con el día.
 */
final class SugerenciasPedidoSeeder extends Seeder
{
    public function run(): void
    {
        $proyecto = DB::table('proyectos')->where('codigo', 'PRY-2026-0002')->value('id');
        $hoy = CarbonImmutable::today('America/Lima');
        $finDeSemana = $hoy->endOfWeek();

        // Plazo habitual de estos ítems: 7 días. Límite = inicio menos el plazo.
        foreach (['PC-02.01' => $hoy->subDays(2), 'PC-03.02' => $finDeSemana->addDays(6), 'PC-03.01' => $finDeSemana->addDays(11)] as $codigo => $inicio) {
            DB::table('partidas_control')->where('proyecto_id', $proyecto)->where('codigo', $codigo)->update(['inicio_previsto' => $inicio->toDateString()]);
        }
    }
}
