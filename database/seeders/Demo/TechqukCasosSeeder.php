<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Nucleo\Models\User;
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

        // MV-144: lo aprendido como lecciones (siete, en cinco causas), y las que la IA sugirió para la cotización de las
        // 48 cámaras IP (videovigilancia para un gobierno local, como PRY-2024-0001 y PRY-2021-0004).
        if (! DB::table('lecciones')->exists()) {
            $lecciones = app(LeccionesService::class);
            $u = User::query()->find($gerente);
            $ids = [];
            foreach ([
                ['PRY-2024-0001', 'Las cámaras importadas llegan 70 días tarde', 'plazo', 'Pedir los equipos importados antes de firmar o pactar entregas parciales: la penalidad se come el margen.', 'Penalidad', 7],
                ['PRY-2021-0004', 'La entidad movió los postes a mitad de obra', 'cliente', 'Firmar con la entidad el plano de ubicación de postes y cámaras antes de instalar; cada cambio después, por adenda.', null, 3],
                ['PRY-2025-0004', 'Los radios llegaron con otro firmware', 'compras', 'Probar un equipo en la oficina antes de llevar el lote a campo y sumar una visita técnica más al presupuesto.', null, 4],
                ['PRY-2024-0002', 'El desperdicio de cable fue 4 %, no 8 %', 'metrado', 'Usar 5 % de desperdicio en cableado horizontal de colegios.', 'Cableado horizontal', 5],
                ['PRY-2026-0001', 'Los puntos de red se metraron por plano, no en campo', 'metrado', 'Metrar los puntos de red con una visita a la sede antes de cotizar; el plano de la entidad no trae los recorridos reales.', 'Punto de red Cat 6A certificado', 1],
                ['PRY-2024-0003', 'La municipalidad pagó a 90 días', 'cobranza', 'Con municipalidades, pactar el pago por entregas parciales o calcular el costo financiero de 90 días en la oferta.', null, 2],
                ['PRY-2025-0003', 'El subcontrato no tenía penalidad espejo', 'subcontrato', 'Todo subcontrato lleva la misma penalidad diaria que el contrato principal, en proporción a su monto.', null, 2],
            ] as [$codigo, $titulo, $causa, $hacer, $sobre, $usada]) {
                $pid = DB::table('proyectos')->where('codigo', $codigo)->value('id');
                if ($pid !== null && $u !== null) {
                    $ids[$codigo] = $lecciones->crear($u, (int) $pid, $titulo, $causa, null, $hacer, $sobre);
                    DB::table('lecciones')->where('id', $ids[$codigo])->update(['usada' => $usada]);
                }
            }
            $cot = DB::table('cotizaciones')->where('numero', 'OP-2026-0012 · COT-01')->value('id');
            foreach ([['PRY-2024-0001', 'La IA vio: 48 cámaras importadas para un gobierno local, como la videovigilancia de 2024 que pagó penalidad', 9.5], ['PRY-2021-0004', 'La IA vio: cámaras en vía pública de una municipalidad; allí la entidad movió los postes', 8.0]] as [$codigo, $motivo, $pts]) {
                if ($cot !== null && isset($ids[$codigo])) {
                    DB::table('leccion_sugerencias')->insert(['leccion_id' => $ids[$codigo], 'contexto_tipo' => 'cotizacion', 'contexto_id' => $cot, 'origen' => 'ia', 'motivo' => $motivo, 'puntaje' => $pts, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }

        // MV-145: tres reglas del negocio con su historial de cambios.
        if (! DB::table('reglas_cambios')->exists()) {
            foreach ([['cotizacion-margen-minimo', 'crm.cotizacion_margen_minimo', '10.00', '12.00', 'Dos obras municipales salieron con margen bajo', '2026-03-10 10:00:00'],
                ['orden-quien-aprueba', 'compras.orden_aprueba_gerencia_desde', '100000.00', '80000.00', 'Gerencia quiere ver las compras grandes de equipos importados', '2026-05-04 09:30:00'],
                ['colchon-caja', 'finanzas.colchon_caja', '40000.00', '50000.00', 'Subió la planilla: el colchón tiene que cubrir un mes', '2026-08-01 08:45:00']] as [$regla, $param, $antes, $despues, $motivo, $cuando]) {
                DB::table('reglas_cambios')->insert(['regla' => $regla, 'parametro' => $param, 'antes' => $antes, 'despues' => $despues, 'motivo' => $motivo, 'user_id' => $gerente, 'created_at' => $cuando]);
            }
        }

        // MV-141: un proyecto sano que con el cálculo de antes salía en rojo (costo adelantado a su facturación): el
        // mantenimiento de CCTV de la clínica tiene una valorización aprobada que todavía no se factura y trabajo recién
        // hecho.
        $pry = DB::table('proyectos')->where('codigo', 'PRY-2025-0002')->value('id');
        $ct = DB::table('contratos')->where('codigo', 'CT-2025-0002')->value('id');
        if ($pry !== null && $ct !== null && ! DB::table('gastos_demo')->where('descripcion', 'Mantenimiento preventivo de noviembre, adelantado')->exists()) {
            DB::table('valorizaciones')->insert(['contrato_id' => $ct, 'numero' => (int) DB::table('valorizaciones')->where('contrato_id', $ct)->max('numero') + 1, 'periodo' => '2026-11', 'periodo_base' => '2025-12', 'avance' => '52000.00', 'factor' => '1.0000', 'reajuste' => '0.00', 'amortizacion_directo' => '0.00', 'amortizacion_materiales' => '0.00', 'retencion' => '0.00', 'penalidad' => '0.00', 'neto' => '52000.00',
                'estado' => 'aprobada', 'aprobada_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00']);
            $gastos = app(\App\Modules\Erp\Presupuestos\Services\GastosDemoService::class);
            foreach ([['PC-01.01', 'Mantenimiento preventivo de noviembre, adelantado', '7000.00'], ['PC-01.02', 'Atención correctiva de noviembre', '1200.00']] as [$codigo, $desc, $monto]) {
                $partida = DB::table('partidas_control')->where('proyecto_id', $pry)->where('codigo', $codigo)->value('id');
                if ($partida !== null) {
                    $gastos->registrar((int) $partida, $desc, 'Servicios Técnicos Valle Norte E.I.R.L.', \Carbon\CarbonImmutable::parse('2026-11-28'), $monto, $monto, '0.00');
                }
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
