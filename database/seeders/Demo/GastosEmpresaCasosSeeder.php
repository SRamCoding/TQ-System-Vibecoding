<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Presupuestos\Services\RubrosEmpresaService;
use App\Modules\Nucleo\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Observación 21.6 (MV-183): gastos directos de diciembre que entran por cada camino real, para ver los orígenes en el
 * panel de cada rubro: la caja chica de la Oficina Lima (Fondos), una orden de licencias imputada al centro de costo
 * (Compras), un recibo de internet por pagar (Finanzas) y la visita fuera de garantía del TK-0002 (Postventa).
 * Idempotente: no repite lo que ya está.
 */
final class GastosEmpresaCasosSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::query()->where('email', 'dev@techquk.test')->first() ?? User::query()->orderBy('id')->first();
        auth()->login($dev);
        $finanzas = app(FinanzasService::class);
        $rubros = app(RubrosEmpresaService::class);
        $cc = fn (string $codigo): int => (int) DB::table('centros_costo')->where('codigo', $codigo)->value('id');
        $lima = DB::table('party_sedes')->where('nombre', 'Oficina Lima')->value('id');

        // Fondos: caja chica de la Oficina Lima, con tres gastos de movilidad aprobados.
        if ($lima !== null && ! DB::table('fondos')->whereNull('proyecto_id')->where('sede_id', $lima)->exists()) {
            $fondo = $finanzas->crearFondo(null, 'caja_chica', 'Lucía Paredes Ríos (asistente Lima)', '1500.00', CarbonImmutable::parse('2026-12-01'), (int) $lima);
            foreach ([['2026-12-03', 'Taxis a la reunión con el GORE Lima', 'B002-004411', '96.50'], ['2026-12-05', 'Movilidad a la visita técnica de Surco', 'B001-118230', '142.00'],
                ['2026-12-09', 'Pasaje a Huacho por la entrega de la red', 'B003-000871', '180.00']] as [$dia, $desc, $comp, $monto]) {
                $g = $finanzas->registrarGasto((int) $fondo->id, CarbonImmutable::parse($dia), $desc, $comp, $monto, null, false, $rubros->idDe('Movilidad y viáticos'), $cc('ADM'));
                $finanzas->aprobarGasto((int) $g->id, 'Viajes de diciembre por la cartera del GORE Lima.');
            }
        }

        // Compras: la renovación de las licencias de diseño, por una orden imputada al centro de costo Administración.
        if (! DB::table('orden_lineas')->where('descripcion', 'Renovación de licencias de software de diseño (CAD), diciembre')->exists()) {
            $compras = app(ComprasService::class);
            $unidad = (int) DB::table('unidades_medida')->where('codigo', 'GLB')->value('id');
            $orden = $compras->ordenDirecta('servicio_puntual', null, 'Nube Andina S.A.C.', null, 'Contado', [[
                'descripcion' => 'Renovación de licencias de software de diseño (CAD), diciembre', 'unidad_medida_id' => $unidad, 'cantidad' => '1', 'precio_unitario' => '1980.00',
                'centro_costo_id' => $cc('ADM'),
            ]], CarbonImmutable::parse('2026-12-04'));
            $compras->aprobarOrden($orden->id, 'Renovación anual adelantada al cierre del año.', $dev);
        }

        // Finanzas: el internet de la sede principal, registrado y por pagar.
        if (! DB::table('gastos_empresa')->where('descripcion', 'Internet de la sede principal · diciembre')->exists()) {
            $finanzas->registrarGastoEmpresa((int) DB::table('party_sedes')->where('nombre', 'Sede principal Valle Norte')->value('id') ?: null, $rubros->idDe('Internet y telefonía'), $cc('ADM'),
                'Red Andina Telecom S.A.', null, 'factura', 'F004-0081234', 'Internet de la sede principal · diciembre', CarbonImmutable::parse('2026-12-05'), '700.00',
                'Se pasó del presupuesto del mes (demo)', diasParaPagar: 15);
        }

        // MV-186: un gasto que entró sin saber su rubro: queda «por clasificar» en «A vigilar» de Mien.
        if (! DB::table('gastos_empresa')->where('descripcion', 'Recarga de extintores de la oficina')->exists()) {
            $finanzas->registrarGastoEmpresa(null, $rubros->porDefecto(), $cc('ADM'), 'Extintores del Norte E.I.R.L.', null, 'boleta', 'B001-0004410', 'Recarga de extintores de la oficina',
                CarbonImmutable::parse('2026-12-10'), '360.00', 'Se registró sin saber el rubro (demo)', diasParaPagar: 7);
        }

        // Postventa: la visita al TK-0002 (garantía vencida) va a gasto directo de Operaciones.
        $ticket = DB::table('tickets_postventa')->where('codigo', 'TK-0002')->first(['id', 'garantia']);
        if ($ticket !== null && $ticket->garantia === 'vencida' && ! DB::table('gastos_empresa')->where('origen', 'postventa')->exists()) {
            try {
                $campo = app(CampoService::class);
                $visita = $campo->programar((int) $ticket->id, CarbonImmutable::parse('2026-12-07 09:00'), 'Jorge Ríos', 'Municipalidad, centro de monitoreo');
                $campo->empezar($visita);
                $campo->cerrar($visita, '3', '45.00', 'La cámara PTZ tenía el conector de red sulfatado.', false, null);
            } catch (Throwable) {
                // Si el ticket ya no admite visitas, la demo sigue sin este caso.
            }
        }
    }
}
