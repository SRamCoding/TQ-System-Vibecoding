<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 24.3 (MV-209): los casos de la portada de Acuerdos de precio que faltaban: uno vencido (que sí se usó), uno
 * terminado con su motivo, uno recién firmado sin usar y uno que no ahorra nada. Idempotente: si el acuerdo ya está, no lo
 * repite. Solo agrega acuerdos y marca la línea de orden que se compró a ese precio.
 */
final class AcuerdosPortadaSeeder extends Seeder
{
    public function run(): void
    {
        $quien = (int) User::query()->where('email', 'dev@techquk.test')->value('id');
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $fin = $hoy->subMonth()->endOfMonth()->startOfDay();
        // [producto, proveedor, precio, desde, hasta, nota, motivo de fin]
        $casos = [
            ['CAM-D4M', 'Importaciones Andinas de Seguridad S.A.C.', '820.00', $fin->subMonths(6)->startOfMonth(), $fin, 'Precio por campaña de medio año.', null],
            ['ENL-PTP', 'Redes y Fibra del Pacífico S.A.C.', '3990.00', $hoy->subMonths(4)->startOfMonth(), $hoy->addMonths(2)->startOfMonth(), null, 'mejor precio en otro proveedor'],
            ['AP-WIFI6', 'Distribuidora Tecnológica del Norte S.A.C.', '640.00', $hoy->startOfMonth(), $hoy->startOfMonth()->addMonths(6)->subDay(), 'Incluye su licencia del primer año.', null],
            ['NVR-32', 'Distribuidora Tecnológica del Norte S.A.C.', '13980.00', $hoy->subMonth()->startOfMonth(), $hoy->addMonths(4)->startOfMonth()->subDay(), null, null],
        ];

        foreach ($casos as [$codigo, $proveedor, $precio, $desde, $hasta, $nota, $motivo]) {
            $producto = DB::table('productos')->where('codigo', $codigo)->value('id');
            $party = DB::table('parties')->where('razon_social', $proveedor)->value('id');

            if ($producto === null || $party === null || DB::table('acuerdos_precio')->where('producto_id', $producto)->where('proveedor_party_id', $party)->exists()) {
                continue;
            }

            $id = DB::table('acuerdos_precio')->insertGetId(['producto_id' => $producto, 'proveedor_party_id' => $party, 'precio' => $precio, 'vigente_desde' => $desde->toDateString(), 'vigente_hasta' => $hasta->toDateString(),
                'nota' => $nota, 'activo' => $motivo === null, 'motivo_fin' => $motivo, 'terminado_el' => $motivo === null ? null : $hoy->subMonth()->startOfMonth()->toDateString(), 'terminado_por' => $motivo === null ? null : $quien,
                'created_by' => $quien, 'created_at' => $desde]);

            // La compra que ya se hizo a ese precio con ese proveedor mientras el acuerdo estaba vigente.
            if ($codigo === 'CAM-D4M') {
                DB::table('orden_lineas')->where('producto_id', $producto)->whereNull('acuerdo_precio_id')->where('precio_unitario', $precio)
                    ->whereIn('orden_id', DB::table('ordenes')->where('proveedor_party_id', $party)->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->pluck('id'))->update(['acuerdo_precio_id' => $id]);
            }
        }
    }
}
