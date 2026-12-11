<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 21.3 (MV-180): las metas generales de 2024 y 2025, para que «Año contra año» muestre el cumplimiento de
 * años ya cerrados (inventadas y creíbles). No toca las que ya existan.
 */
final class MetasAnterioresSeeder extends Seeder
{
    public function run(): void
    {
        $gerente = DB::table('users')->where('email', 'dev@techquk.test')->value('id');
        foreach ([2024 => ['ventas' => '2600000.00', 'margen' => '14.00', 'cobranza' => '50.00'], 2025 => ['ventas' => '3200000.00', 'margen' => '14.00', 'cobranza' => '45.00']] as $anio => $metas) {
            foreach ($metas as $clave => $valor) {
                if (DB::table('metas_empresa')->where('anio', $anio)->where('clave', $clave)->whereNull('linea_solucion_id')->whereNull('sede_id')->exists()) {
                    continue;
                }
                $cuando = ($anio).'-01-15 09:00:00';
                $id = DB::table('metas_empresa')->insertGetId(['anio' => $anio, 'clave' => $clave, 'valor' => $valor, 'created_by' => $gerente, 'updated_by' => $gerente, 'created_at' => $cuando, 'updated_at' => $cuando]);
                DB::table('metas_empresa_cambios')->insert(['meta_id' => $id, 'antes' => null, 'despues' => $valor, 'motivo' => 'Metas del año', 'user_id' => $gerente, 'created_at' => $cuando]);
            }
        }
    }
}
