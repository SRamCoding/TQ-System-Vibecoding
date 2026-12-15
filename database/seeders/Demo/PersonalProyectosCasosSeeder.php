<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Personal\Models\TareoLinea;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Erp\Personal\Services\TareoService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 22.7 (MV-199): los casos de Personal en proyectos mirado desde el proyecto. La Red de datos del Gobierno
 * Regional queda con cinco personas esta semana: Raúl, con la habilitación incompleta, no cuadra (asignado 100 %, tareó
 * 0 h la semana pasada) y Diana entra esta semana con su habilitación por vencer y sin horas hoy; Milagros tareó menos el lunes. Milagros queda
 * repartida entre la Red y el Colegio Los Andes, que está por empezar (04/01) con Luis también asignado. La Plaza de
 * Armas sigue en ejecución sin personal esta semana. Idempotente.
 */
final class PersonalProyectosCasosSeeder extends Seeder
{
    public function run(): void
    {
        $red = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0001')->value('id');
        $colegio = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0004')->value('id');
        $id = fn (string $nombre): int => (int) DB::table('colaboradores')->where('nombres', 'like', $nombre.'%')->value('id');
        $diana = $id('Diana Paz');
        if ($red === 0 || $colegio === 0 || $diana === 0) {
            return;
        }
        $lunes = CarbonImmutable::parse(Calendario::hoy())->startOfWeek();
        $asignar = function (int $persona, int $proyecto, int $pct, string $desde, ?string $hasta = null): void {
            if (! DB::table('asignaciones')->where('colaborador_id', $persona)->where('proyecto_id', $proyecto)->where('desde', $desde)->exists()) {
                DB::table('asignaciones')->insert(['colaborador_id' => $persona, 'proyecto_id' => $proyecto, 'porcentaje' => $pct, 'desde' => $desde, 'hasta' => $hasta, 'created_at' => now(), 'updated_at' => now()]);
            }
        };

        // Diana: habilitación completa que vence pronto, su jornada de eventual y 100 % en la Red desde esta semana.
        if (! DB::table('colaborador_documentos')->where('colaborador_id', $diana)->where('tipo', 'sctr')->exists()) {
            $p = app(PersonasService::class);
            $p->documento($diana, 'emo', 'Examen médico ocupacional', 'Clínica del Norte', '2027-09-30');
            $p->documento($diana, 'induccion', 'Inducción de seguridad', 'Techquk', null);
            $p->documento($diana, 'certificacion', 'Trabajos en altura', 'Centro de Capacitación Valle Norte', '2027-08-31');
            $p->documento($diana, 'sctr', 'SCTR salud y pensión', 'Seguros del Norte', $lunes->addDays(24)->toDateString());
        }
        DB::table('colaboradores')->where('id', $diana)->update(['jornada' => json_encode(['lu' => '8', 'ma' => '8', 'mi' => '8', 'ju' => '8', 'vi' => '8', 'sa' => '0', 'do' => '0'])]);
        $asignar($diana, $red, 100, $lunes->toDateString());

        // Su línea en el tareo de esta semana: el lunes completo, hoy todavía sin horas.
        $tareo = app(PersonalService::class)->semana($red, $lunes);
        if (! TareoLinea::query()->where('tareo_id', $tareo->id)->where('colaborador_id', $diana)->exists()) {
            $partida = (int) DB::table('partidas_control')->where('proyecto_id', $red)->where('codigo', 'PC-03.03')->value('id');
            app(TareoService::class)->nuevaFila($tareo->id, $diana, $partida);
        }
        $linea = (int) TareoLinea::query()->where('tareo_id', $tareo->id)->where('colaborador_id', $diana)->value('id');
        TareoLinea::query()->whereKey($linea)->update(['lu' => '8', 'ma' => '0', 'mi' => '0', 'ju' => '0', 'vi' => '0', 'sa' => '0', 'do' => '0', 'de_jornada' => false]);

        // Milagros tareó menos de lo asignado el lunes: su celda sale en coral.
        TareoLinea::query()->where('tareo_id', $tareo->id)->where('colaborador_id', $id('Milagros'))->update(['lu' => '2', 'de_jornada' => false]);

        // El Colegio Los Andes, por empezar el 04/01: Milagros (repartida con la Red) y Luis.
        $asignar($id('Milagros'), $colegio, 40, '2027-01-04', '2027-03-26');
        $asignar($id('Luis Vela'), $colegio, 100, '2027-01-04', '2027-03-26');
    }
}
