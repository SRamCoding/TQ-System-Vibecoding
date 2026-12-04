<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 16.2 (MV-138 en adelante): los datos de demo del proceso Techquk. Las metas del año (ventas, margen,
 * cobranza) con un cambio en su historial. Se puede correr otra vez: deja lo mismo.
 */
final class TechqukCasosSeeder extends Seeder
{
    public function run(): void
    {
        $gerente = DB::table('users')->where('email', 'dev@techquk.test')->value('id');
        foreach ([['ventas', '4500000.00', '4000000.00'], ['margen', '15.00', '12.00'], ['cobranza', '45.00', null]] as [$clave, $valor, $antes]) {
            if (DB::table('metas_empresa')->where('anio', 2026)->where('clave', $clave)->whereNull('linea_solucion_id')->whereNull('sede_id')->exists()) {
                continue;
            }
            $id = DB::table('metas_empresa')->insertGetId(['anio' => 2026, 'clave' => $clave, 'valor' => $valor, 'created_by' => $gerente, 'updated_by' => $gerente, 'created_at' => '2026-01-12 09:00:00', 'updated_at' => '2026-07-01 09:00:00']);
            DB::table('metas_empresa_cambios')->insert(['meta_id' => $id, 'antes' => null, 'despues' => $antes ?? $valor, 'motivo' => 'Metas del año', 'user_id' => $gerente, 'created_at' => '2026-01-12 09:00:00']);
            if ($antes !== null) {
                DB::table('metas_empresa_cambios')->insert(['meta_id' => $id, 'antes' => $antes, 'despues' => $valor, 'motivo' => 'Revisión de medio año', 'user_id' => $gerente, 'created_at' => '2026-07-01 09:00:00']);
            }
        }
        // MV-143: el presupuesto de la empresa con dos rubros pasados y uno por llegar (gastos directos de diciembre).
        $presupuesto = app(PresupuestoEmpresaService::class);
        foreach ([[1, 'Movilidad y viáticos', '5000.00', 'Viáticos de la visita de obra a Valle Norte', 'Transportes Norte Express S.A.C.'],
            [null, 'Publicidad y ferias', '2000.00', 'Stand en la feria de seguridad electrónica', 'Ferias del Norte E.I.R.L.'],
            [1, 'Útiles y suministros de oficina', '450.00', 'Útiles de fin de año', 'Librería Central S.R.L.']] as [$sede, $rubro, $monto, $desc, $prov]) {
            if (DB::table('gastos_demo')->where('descripcion', $desc)->exists()) {
                continue;
            }
            $cc = DB::table('gastos_demo')->where('es_gasto_directo', true)->where('rubro', $rubro)->where(fn ($q) => $sede === null ? $q->whereNull('sede_id') : $q->where('sede_id', $sede))->value('centro_costo_id');
            if ($cc !== null) {
                $presupuesto->gastoDirecto($sede, $rubro, (int) $cc, CarbonImmutable::parse('2026-12-02'), $monto, $monto, $desc, $prov, 'Se pasó del presupuesto del mes (demo)');
            }
        }

        // Metas por tipo de negocio (línea de solución).
        foreach ([['SOFTWARE', 'ventas', '1800000.00'], ['VIDEOVIGILANCIA', 'margen', '18.00']] as [$linea, $clave, $valor]) {
            $l = DB::table('lineas_solucion')->where('codigo', $linea)->value('id');
            if ($l === null || DB::table('metas_empresa')->where('anio', 2026)->where('clave', $clave)->where('linea_solucion_id', $l)->exists()) {
                continue;
            }
            $id = DB::table('metas_empresa')->insertGetId(['anio' => 2026, 'clave' => $clave, 'valor' => $valor, 'linea_solucion_id' => $l, 'created_by' => $gerente, 'updated_by' => $gerente, 'created_at' => '2026-02-03 09:00:00', 'updated_at' => '2026-02-03 09:00:00']);
            DB::table('metas_empresa_cambios')->insert(['meta_id' => $id, 'antes' => null, 'despues' => $valor, 'motivo' => 'Metas por línea de solución', 'user_id' => $gerente, 'created_at' => '2026-02-03 09:00:00']);
        }
    }
}
