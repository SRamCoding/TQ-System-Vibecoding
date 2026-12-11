<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observaciones 19.7: los casos del panel «Familias» que la demo no tenía: una familia nueva sin ítems («Energía», con
 * una subfamilia vacía) y una subfamilia desactivada bajo «Redes». Se puede correr de nuevo sin duplicar.
 */
final class CatalogoFamiliasCasosSeeder extends Seeder
{
    public function run(): void
    {
        $redes = DB::table('familias_producto')->whereNull('parent_id')->where('nombre', 'Redes')->value('id');

        if ($redes === null || DB::table('familias_producto')->whereNull('parent_id')->where('nombre', 'Energía')->exists()) {
            return;
        }

        $s = app(FamiliasProductoService::class);
        $energia = $s->crear('Energía');
        $s->crear('UPS y estabilizadores', $energia->id);
        $s->desactivar($s->crear('Telefonía analógica', (int) $redes)->id);
    }
}
