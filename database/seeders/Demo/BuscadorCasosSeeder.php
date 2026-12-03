<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Nucleo\Models\Party;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 15.7 (MV-134): para que el buscador de arriba se vea lleno con lo que pidió Sebastián: «gore» encuentra
 * al Gobierno Regional (su nombre comercial) y lo suyo; «20481» encuentra a un proveedor por su RUC, sus facturas y
 * sus órdenes. Datos inventados. Se puede correr otra vez: deja lo mismo.
 */
final class BuscadorCasosSeeder extends Seeder
{
    public function run(): void
    {
        $gore = Party::query()->where('razon_social', 'Gobierno Regional de Valle Norte')->first();
        if ($gore !== null && $gore->nombre_comercial !== 'GORE Valle Norte') {
            $gore->nombre_comercial = 'GORE Valle Norte';
            $gore->save();
        }

        // Un proveedor con RUC que empieza en 20481 (dígito verificador válido): sus facturas y órdenes lo siguen.
        $proveedor = Party::query()->where('razon_social', 'Importaciones Andinas de Seguridad S.A.C.')->first();
        if ($proveedor !== null && $proveedor->numero_documento !== '20481562300') {
            $antes = $proveedor->numero_documento;
            $proveedor->numero_documento = '20481562300';
            $proveedor->persona_numero = '20481562300';
            $proveedor->save();
            DB::table('comprobantes')->where('ruc', $antes)->update(['ruc' => '20481562300']);
        }
    }
}
