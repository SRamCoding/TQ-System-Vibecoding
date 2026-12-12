<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Presupuestos\Services\GastosDemoService;
use App\Modules\Erp\Presupuestos\Services\RubrosEmpresaService;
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
        // MV-183: entran por su camino: los viáticos y la feria registrados en Finanzas; los útiles, por la caja chica.
        $finanzas = app(FinanzasService::class);
        $rubros = app(RubrosEmpresaService::class);
        $adm = (int) DB::table('centros_costo')->where('codigo', 'ADM')->value('id');
        foreach ([[1, 'Movilidad y viáticos', '5000.00', 'Viáticos de la visita de obra a Valle Norte', 'Transportes Norte Express S.A.C.', $adm],
            [null, 'Publicidad y ferias', '2000.00', 'Stand en la feria de seguridad electrónica', 'Ferias del Norte E.I.R.L.', (int) DB::table('centros_costo')->where('codigo', 'COM')->value('id')]] as [$sede, $rubro, $monto, $desc, $prov, $cc]) {
            if (! DB::table('gastos_empresa')->where('descripcion', $desc)->exists()) {
                $finanzas->registrarGastoEmpresa($sede, $rubros->idDe($rubro), $cc, $prov, null, 'factura', 'F002-'.substr(md5($desc), 0, 6), $desc, CarbonImmutable::parse('2026-12-02'), $monto, 'Se pasó del presupuesto del mes (demo)');
            }
        }
        $fondo = DB::table('fondos')->whereNull('proyecto_id')->where('sede_id', 1)->value('id');
        if ($fondo !== null && ! DB::table('fondo_gastos')->where('descripcion', 'Útiles de fin de año')->exists()) {
            $g = $finanzas->registrarGasto((int) $fondo, CarbonImmutable::parse('2026-12-02'), 'Útiles de fin de año', 'B001-000912', '450.00', null, false, $rubros->idDe('Útiles y suministros de oficina'), $adm);
            $finanzas->aprobarGasto((int) $g->id, 'Se pasó del presupuesto del mes (demo)');
        }

        // MV-144: lo aprendido como lecciones (siete, en cinco causas), y las que la IA sugirió para la cotización de las
        // 48 cámaras IP (videovigilancia para un gobierno local, como PRY-2024-0001 y PRY-2021-0004).
        app(LeccionesService::class)->asegurarCausas();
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
                    $ids[$codigo] = $lecciones->crear($u, 'proyecto', (int) $pid, $titulo, $causa, null, $hacer, $sobre);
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

        $this->leccionesDeTodoElCiclo($gerente);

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
        $ct = DB::table('contratos')->where('codigo', 'CONTR-2025-0002')->value('id');
        if ($pry !== null && $ct !== null && ! DB::table('gastos_demo')->where('descripcion', 'Mantenimiento preventivo de noviembre, adelantado')->exists()) {
            DB::table('valorizaciones')->insert(['contrato_id' => $ct, 'numero' => (int) DB::table('valorizaciones')->where('contrato_id', $ct)->max('numero') + 1, 'periodo' => '2026-11', 'periodo_base' => '2025-12', 'avance' => '52000.00', 'factor' => '1.0000', 'reajuste' => '0.00', 'amortizacion_directo' => '0.00', 'amortizacion_materiales' => '0.00', 'retencion' => '0.00', 'penalidad' => '0.00', 'neto' => '52000.00',
                'estado' => 'aprobada', 'aprobada_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00']);
            $gastos = app(GastosDemoService::class);
            foreach ([['PC-01.01', 'Mantenimiento preventivo de noviembre, adelantado', '7000.00'], ['PC-01.02', 'Atención correctiva de noviembre', '1200.00']] as [$codigo, $desc, $monto]) {
                $partida = DB::table('partidas_control')->where('proyecto_id', $pry)->where('codigo', $codigo)->value('id');
                if ($partida !== null) {
                    $gastos->registrar((int) $partida, $desc, 'Servicios Técnicos Valle Norte E.I.R.L.', CarbonImmutable::parse('2026-11-28'), $monto, $monto, '0.00');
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

    /**
     * MV-163: lo aprendido de todo el ciclo. Lecciones ya anotadas de una oportunidad y una licitación perdidas, de una
     * orden con recepción atrasada, de un proveedor y de un reclamo cerrado; y casos esperando su «¿Qué aprendimos?»
     * (otra oportunidad perdida, otra licitación perdida, otra recepción con problema, otro ticket resuelto). Más dos
     * sugerencias que ya dejó la IA (en una oportunidad abierta y en una licitación en preparación).
     */
    private function leccionesDeTodoElCiclo(int $gerente): void
    {
        if (DB::table('lecciones')->where('origen', '!=', 'proyecto')->exists()) {
            return;
        }
        $u = User::query()->find($gerente);
        if ($u === null) {
            return;
        }
        $s = app(LeccionesService::class);
        $id = fn (string $tabla, string $col, string $valor): ?int => ($v = DB::table($tabla)->where($col, $valor)->value('id')) === null ? null : (int) $v;
        $recepcionConProblema = function (?int $orden, string $problema): void {
            if ($orden !== null && ($r = DB::table('recepciones')->where('orden_id', $orden)->orderByDesc('fecha')->value('id')) !== null) {
                DB::table('recepciones')->where('id', $r)->update(['problema' => $problema]);
            }
        };
        $recepcionConProblema($id('ordenes', 'codigo', 'OC-2026-0027'), 'atrasada');
        $recepcionConProblema($id('ordenes', 'codigo', 'OC-2026-0015'), 'calidad');

        $creadas = [];
        foreach ([
            ['oportunidad', $id('oportunidades', 'numero', 'OP-2026-0020'), null, 'El ganador ofertó 18 % menos con cámaras sin certificar', 'precio', 'Con municipalidades distritales, cotizar también una opción de cámaras de gama media y explicar en la propuesta por qué la certificación importa.', 'Cámaras corporales', 4],
            ['oportunidad', $id('oportunidades', 'numero', 'OP-2026-0029'), null, 'El cliente ya tenía otro proveedor de confianza', 'relacion_cliente', 'Antes de cotizar a un agroexportador, preguntar quién le da hoy el servicio y visitar al gerente de planta, no solo a compras.', null, 1],
            ['licitacion', $id('licitaciones', 'nomenclatura', 'AS-SM-21-2025-MPVN-1'), null, 'Nos descalificaron por la experiencia del residente', 'requisitos_bases', 'Leer el perfil del personal clave de las bases el primer día y, si no lo tenemos, conseguir el CV antes de armar la propuesta.', 'Personal clave', 3],
            ['compras', $id('ordenes', 'codigo', 'OC-2026-0027'), null, 'Importaciones Andinas entrega los domos 3 semanas tarde', 'entrega_atrasada', 'Pedirle los domos con 4 semanas de holgura o partir la orden con otro proveedor; anotar la fecha prometida en el seguimiento.', 'Cámara IP domo 4 MP', 2],
            ['compras', null, DB::table('parties')->where('razon_social', 'Redes y Fibra del Pacífico S.A.C.')->value('id'), 'Un lote de fibra llegó con atenuación alta', 'calidad_material', 'Pedir el reporte de prueba OTDR de cada bobina antes de pagar y probar una muestra al recibir.', 'Fibra óptica monomodo', 1],
            ['postventa', $id('tickets_postventa', 'codigo', 'TK-0009'), null, 'Los domos de 4 MP fallan con la humedad de la costa', 'falla_equipo', 'En zonas costeras, presupuestar domos IP67 con calefactor o una caja estanca; revisar los sellos en cada mantenimiento.', 'Cámara IP domo 4 MP', 2],
        ] as [$origen, $origenId, $party, $titulo, $causa, $hacer, $sobre, $usada]) {
            if ($origenId === null && $party === null) {
                continue;
            }
            $leccion = $s->crear($u, $origen, $origenId, $titulo, $causa, null, $hacer, $sobre, $party === null ? null : (int) $party);
            DB::table('lecciones')->where('id', $leccion)->update(['usada' => $usada]);
            $creadas[$origen.($origenId ?? 'p')] = $leccion;
        }

        // La IA ya sugirió: en una oportunidad abierta de un cliente que compara precios y en la licitación que se prepara.
        foreach ([
            ['oportunidad', $id('oportunidades', 'numero', 'OP-2026-0006'), $creadas['oportunidad'.$id('oportunidades', 'numero', 'OP-2026-0020')] ?? null, 'La IA vio: CCTV para un cliente que compara por precio, como las cámaras corporales que perdimos por 18 %', 9.0],
            ['licitacion', $id('licitaciones', 'nomenclatura', 'LP-SM-4-2026-MPVN-2'), $creadas['licitacion'.$id('licitaciones', 'nomenclatura', 'AS-SM-21-2025-MPVN-1')] ?? null, 'La IA vio: la misma municipalidad pide residente con 3 años en videovigilancia, como la vez que nos descalificaron', 9.5],
        ] as [$tipo, $contexto, $leccion, $motivo, $puntos]) {
            if ($contexto !== null && $leccion !== null) {
                DB::table('leccion_sugerencias')->insert(['leccion_id' => $leccion, 'contexto_tipo' => $tipo, 'contexto_id' => $contexto, 'origen' => 'ia', 'motivo' => $motivo, 'puntaje' => $puntos, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
