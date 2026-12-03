<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Models\Party;
use App\Modules\Nucleo\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Observación 13.4 (t7-personas, MV-119): los casos de Fichas laborales.
 * - Un jefe de proyecto sin permiso de planilla (jefe.demo@techquk.test, clave de la fábrica): entra a Fichas laborales
 *   y no ve sueldos, ni régimen, ni liquidaciones, ni la pestaña Pagos del panel, ni la pestaña Planilla.
 * - MV-124: Julio Chávez ganaba S/ 2,200.00 desde su ingreso y sube a S/ 2,400.00 el 01/10/2026 (aumento por
 *   desempeño); las planillas de agosto y septiembre de 2026 se calculan con su sueldo de entonces y se cierran: con la
 *   de octubre (cerrada) tiene tres boletas, y la de noviembre en cálculo.
 * Idempotente.
 */
final class FichasLaboralesCasosSeeder extends Seeder
{
    public function run(): void
    {
        $this->jefeSinPlanilla();
        $this->historiaDeSueldos();
        $this->julioConAumento();
    }

    /** Con la base recién sembrada la migración no encontró a nadie: cada persona con sueldo y sin historia arranca con su ingreso. */
    private function historiaDeSueldos(): void
    {
        foreach (DB::table('colaboradores as c')->whereNotNull('c.remuneracion')->whereNotExists(fn ($q) => $q->from('colaborador_remuneraciones as h')->whereColumn('h.colaborador_id', 'c.id'))->get(['c.id', 'c.remuneracion', 'c.regimen', 'c.ingreso', 'c.created_at']) as $c) {
            DB::table('colaborador_remuneraciones')->insert(['colaborador_id' => $c->id, 'desde' => $c->ingreso ?? substr((string) $c->created_at, 0, 10), 'remuneracion' => $c->remuneracion,
                'regimen' => $c->regimen ?? 'onp', 'motivo' => 'Ingreso', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function julioConAumento(): void
    {
        $julio = (int) DB::table('colaboradores')->where('nombres', 'like', 'Julio Chávez%')->value('id');
        if ($julio === 0 || DB::table('colaborador_remuneraciones')->where('colaborador_id', $julio)->where('desde', '2026-10-01')->exists()) {
            return;
        }
        auth()->setUser(User::query()->where('es_sistema', false)->orderBy('id')->firstOrFail());
        $personas = app(PersonasService::class);
        $ingreso = (string) DB::table('colaboradores')->where('id', $julio)->value('ingreso');
        DB::table('colaborador_remuneraciones')->where('colaborador_id', $julio)->where('desde', $ingreso)->update(['remuneracion' => '2200.00', 'motivo' => 'Ingreso']);
        $personas->cambiarRemuneracion($julio, '2400.00', 'onp', CarbonImmutable::parse('2026-10-01'), 'Aumento por desempeño');

        foreach (['2026-08', '2026-09'] as $periodo) {
            if (DB::table('planillas')->where('periodo', $periodo)->exists()) {
                continue;
            }
            $personas->cerrarPlanilla($personas->calcularPlanilla($periodo));
        }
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
