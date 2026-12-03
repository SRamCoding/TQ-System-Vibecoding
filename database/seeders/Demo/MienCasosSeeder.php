<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Finanzas\Models\FondoGasto;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Models\Party;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Observación 14.1 (MV-126): los casos de Mien.
 * - El usuario de desarrollo (todos los roles) tiene tres citas hoy en su agenda (9:00, 11:30 y 16:00) y un grupo de
 *   gastos de fondos por aprobar (REN-2026-0001 con al menos tres): con eso y lo que ya trae la demo ve pendientes de
 *   muchos módulos, urgentes y agrupados, sus cifras por rol y sus alertas a vigilar.
 * - Lucía Paredes Ríos (sin.pendientes@techquk.test, clave de la fábrica) no tiene permisos de ningún módulo: entra a
 *   Mien y ve «Nada pendiente para hoy».
 * Idempotente (las citas se ponen en el día de hoy cada vez que corre).
 */
final class MienCasosSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::query()->where('es_sistema', false)->orderBy('id')->firstOrFail();
        auth()->setUser($dev);
        $this->agendaDeHoy($dev);
        $this->gastosPorAprobar();
        $this->sinPendientes();
    }

    private function agendaDeHoy(User $dev): void
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $cuenta = fn (string $nombre): ?int => DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('p.razon_social', 'like', $nombre.'%')->value('c.id');
        foreach ([[9, 0, 'reunion', 'Reunión de obra · PRY-2026-0001', 'Gobierno Regional'], [11, 30, 'visita', 'Visita técnica · Hotel Mirador', 'Hotel Mirador'], [16, 0, 'llamada', 'Llamada por el cobro de la valorización 3', 'Municipalidad Provincial']] as [$h, $m, $tipo, $asunto, $cliente]) {
            DB::table('actividades')->where('asunto', $asunto)->where('responsable_user_id', $dev->id)->delete();
            DB::table('actividades')->insert(['tipo' => $tipo, 'cuenta_id' => $cuenta($cliente), 'asunto' => $asunto, 'fecha' => $hoy->setTime($h, $m)->toDateTimeString(), 'es_realizada' => false,
                'responsable_user_id' => $dev->id, 'version' => 1, 'created_by' => $dev->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function gastosPorAprobar(): void
    {
        $fondo = DB::table('fondos')->where('codigo', 'REN-2026-0001')->where('estado', 'abierto')->first();
        if ($fondo === null) {
            return;
        }
        $partida = (int) FondoGasto::query()->where('fondo_id', $fondo->id)->value('partida_control_id');
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        foreach ([['Peajes Trujillo – Chao (ida y vuelta)', 'Boleta B010-00231', '64.00'], ['Agua y refrigerios de la cuadrilla', 'Boleta B002-01188', '38.50'], ['Cinta aislante y precintos', 'Boleta B011-04431', '27.90']] as $i => [$que, $comp, $monto]) {
            if (! FondoGasto::query()->where('fondo_id', $fondo->id)->where('descripcion', $que)->exists()) {
                app(FinanzasService::class)->registrarGasto($fondo->id, $hoy->subDays(3 - $i), $que, $comp, $monto, $partida);
            }
        }
    }

    private function sinPendientes(): void
    {
        if (User::query()->where('email', 'sin.pendientes@techquk.test')->exists()) {
            return;
        }
        $rol = Role::findOrCreate('sin-modulos-demo', 'web');
        $rol->syncPermissions([]);
        $persona = Party::factory()->create(['numero_documento' => '00000023', 'nombres' => 'Lucía', 'apellidos' => 'Paredes Ríos', 'razon_social' => 'Paredes Ríos Lucía']);
        User::factory()->create(['party_id' => $persona->id, 'name' => 'Lucía Paredes Ríos', 'email' => 'sin.pendientes@techquk.test', 'es_activo' => true])->assignRole($rol);
    }
}
