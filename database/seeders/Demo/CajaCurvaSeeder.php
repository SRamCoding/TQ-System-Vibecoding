<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\ProyeccionCaja;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 17.2 (MV-154): datos de demo de la curva de caja.
 * 1. Cobros y pagos de junio a octubre que dejan creíble el saldo de cada cierre (suman cero: el saldo de hoy no cambia).
 * 2. La foto del 1 de diciembre (la proyección de ese día).
 * 3. Una orden de compra grande aprobada el 3 de diciembre (después de la foto), que deja febrero bajo el colchón.
 * 4. Las fotos de junio a noviembre: lo esperado de cada mes (dos peores, uno igual de cerca y tres mejores que lo real).
 * Inventados. Se puede correr más de una vez.
 */
final class CajaCurvaSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('caja_proyecciones')->exists()) {
            return;
        }
        $cuenta = FinanzasService::CUENTAS[0];
        $mov = [
            ['2026-06-12', 'ingreso', '700000.00', 'Adelanto directo CONTR-2026-0001 · Gobierno Regional (carta fianza de adelanto)'],
            ['2026-07-20', 'egreso', '700000.00', 'Pago a proveedores · equipos de red y cableado, lote 1 (CONTR-2026-0001)'],
            ['2026-08-25', 'ingreso', '200000.00', 'Cobro de valorizaciones atrasadas · Hospital Regional (CONTR-2025-0003)'],
            ['2026-09-10', 'egreso', '200000.00', 'Pago de subcontratos y planilla de agosto'],
            ['2026-09-26', 'ingreso', '150000.00', 'Cobro de valorización · Hospital Regional (CONTR-2025-0003)'],
            ['2026-10-15', 'egreso', '150000.00', 'Pago a proveedores · licencias y servidores (CONTR-2025-0003)'],
        ];
        foreach ($mov as [$fecha, $tipo, $monto, $concepto]) {
            DB::table('movimientos_caja')->insert(['fecha' => $fecha, 'tipo' => $tipo, 'cuenta' => $cuenta, 'monto' => $monto, 'concepto' => $concepto, 'conciliado' => true, 'created_at' => $fecha.' 10:00:00', 'updated_at' => $fecha.' 10:00:00']);
        }

        $caja = app(ProyeccionCaja::class);
        $caja->guardarFoto('2026-12');
        DB::table('caja_proyecciones')->where('foto', '2026-12')->update(['created_at' => '2026-12-01 00:30:00']);

        // La orden grande del 3 de diciembre: servidores, almacenamiento y licencias del hospital, dentro de lo disponible.
        $proveedor = DB::table('parties')->where('id', 46)->exists() ? 46 : (int) DB::table('ordenes')->value('proveedor_party_id');
        $orden = DB::table('ordenes')->insertGetId(['codigo' => 'OC-2026-0048', 'clase' => 'compra', 'tipo_compra_id' => 1, 'proveedor_party_id' => $proveedor,
            'proveedor_nombre' => (string) DB::table('parties')->where('id', $proveedor)->value('razon_social'), 'proyecto_id' => 6, 'estado' => 'aprobada', 'fecha' => '2026-12-03',
            'entrega_pactada' => '2027-01-15', 'entrega_original' => '2027-01-15', 'lugar_entrega' => 'Hospital Regional, almacén de TI', 'forma_pago' => 'Crédito 30 días',
            'aprobado_por' => 2, 'aprobado_at' => '2026-12-03 11:00:00-05', 'created_by' => 2, 'created_at' => '2026-12-03 11:00:00-05', 'updated_by' => 2, 'updated_at' => '2026-12-03 11:00:00-05']);
        foreach ([[50, 'Ampliación del almacenamiento SAN, 2 bandejas de 24 discos', '115000.00'], [52, 'Computadoras para la segunda etapa de consultorios (lote de 26)', '78000.00'],
            [45, 'Licencias adicionales del sistema hospitalario (40 usuarios)', '60000.00'], [46, 'Migración de datos del archivo clínico histórico', '40000.00']] as [$partida, $desc, $monto]) {
            $linea = DB::table('orden_lineas')->insertGetId(['orden_id' => $orden, 'descripcion' => $desc, 'unidad_medida_id' => 1, 'cantidad' => '1.000', 'precio_unitario' => $monto, 'subtotal' => $monto,
                'partida_control_id' => $partida, 'cantidad_recibida' => '0.000', 'created_at' => '2026-12-03 11:00:00', 'updated_at' => '2026-12-03 11:00:00']);
            DB::table('imputaciones')->insert(['origen_type' => 'orden_linea', 'origen_id' => $linea, 'fecha' => '2026-12-03', 'moneda_id' => 1, 'tipo_cambio' => '1.0000', 'monto_comprometido' => $monto,
                'monto_ejecutado' => '0.00', 'monto_pagado' => '0.00', 'proyecto_id' => 6, 'partida_control_id' => $partida, 'excede_partida' => false, 'created_by' => 2, 'updated_by' => 2,
                'created_at' => '2026-12-03 11:00:00-05', 'updated_at' => '2026-12-03 11:00:00-05']);
        }

        // Lo esperado de junio a noviembre: lo real ± una diferencia (positiva: se esperaba más de lo que hubo).
        $diferencias = ['2026-06' => '25000', '2026-07' => '-30000', '2026-08' => '60000', '2026-09' => '-20000', '2026-10' => '40000', '2026-11' => '-15000'];
        foreach (array_keys($diferencias) as $mes) {
            DB::table('caja_proyecciones')->insert(['foto' => $mes, 'mes' => $mes, 'entra' => '0', 'sale' => '0', 'saldo' => '0', 'created_at' => $mes.'-01 00:30:00']);
        }
        foreach ((new ProyeccionCaja)->serie() as $m) {
            if (isset($diferencias[$m['mes']])) {
                DB::table('caja_proyecciones')->where('foto', $m['mes'])->where('mes', $m['mes'])->update(['entra' => $m['entra'], 'sale' => $m['sale'],
                    'saldo' => bcadd((string) $m['real'], $diferencias[$m['mes']], 2)]);
            }
        }
    }
}
