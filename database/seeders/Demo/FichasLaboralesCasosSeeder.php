<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Models\Party;
use App\Modules\Nucleo\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Observación 13.4 (t7-personas, MV-119): los casos de Fichas laborales.
 * - Un jefe de proyecto sin permiso de planilla (jefe.demo@techquk.test, clave de la fábrica): entra a Fichas laborales
 *   y no ve sueldos, ni régimen, ni liquidaciones.
 * Idempotente.
 */
final class FichasLaboralesCasosSeeder extends Seeder
{
    public function run(): void
    {
        $this->jefeSinPlanilla();
    }

    private function jefeSinPlanilla(): void
    {
        $rol = Role::findOrCreate('jefe-proyecto-demo', 'web');
        $rol->syncPermissions(Permission::query()->where('guard_name', 'web')->whereNotIn('name', [PersonasService::PERMISO_PLANILLA])->pluck('name')->all());
        if (User::query()->where('email', 'jefe.demo@techquk.test')->exists()) {
            return;
        }
        $persona = Party::factory()->create(['numero_documento' => '00000022', 'nombres' => 'Martín', 'apellidos' => 'Arévalo Quiroz', 'razon_social' => 'Arévalo Quiroz Martín']);
        User::factory()->create(['party_id' => $persona->id, 'name' => 'Martín Arévalo Quiroz', 'email' => 'jefe.demo@techquk.test', 'es_activo' => true])->assignRole($rol);
    }
}
