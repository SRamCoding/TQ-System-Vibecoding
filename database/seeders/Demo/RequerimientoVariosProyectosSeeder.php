<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Nucleo\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 24.6 (MV-212): logística arma un solo pedido para varias obras; cada línea va a su proyecto y partida.
 * Uno aprobado (Plaza de Armas y Gobierno Regional) y uno por aprobar que además lleva gasto directo. Idempotente.
 */
final class RequerimientoVariosProyectosSeeder extends Seeder
{
    public const string APROBADO = 'Cable y gabinetes para la plaza y la sede regional';

    private const string POR_APROBAR = 'Herramienta menor y conectores para dos obras y el taller';

    public function run(): void
    {
        if (DB::table('requerimientos')->where('descripcion', self::APROBADO)->exists() || DB::table('proyectos')->whereIn('codigo', ['PRY-2026-0001', 'PRY-2026-0003'])->count() < 2) {
            return;
        }

        $dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();
        auth()->setUser($dev);
        $c = app(ComprasService::class);

        try {
            $this->en('2026-12-10 09:15', function () use ($c, $dev): void {
                $r = $c->crearRequerimiento(null, self::APROBADO, CarbonImmutable::parse('2026-12-29'), [
                    $this->linea('PRY-2026-0003', 'PC-02.01', 'CAB-UTP6', '6', '498.00'), $this->linea('PRY-2026-0003', 'PC-03', 'GAB-42U', '1', '2400.00'),
                    $this->linea('PRY-2026-0001', 'PC-01.01', 'CAB-UTP6', '14', '498.00'), $this->linea('PRY-2026-0001', 'PC-03.01', 'GAB-42U', '1', '2400.00'),
                ], $dev);
                $c->enviar($r->id);
                $this->en('2026-12-11 16:40', fn () => $c->aprobar($r->id, 'Precio por volumen: se compra de una vez para las dos obras.', $dev));
            });
            $this->en('2026-12-15 10:20', function () use ($c, $dev): void {
                $r = $c->crearRequerimiento(null, self::POR_APROBAR, CarbonImmutable::parse('2027-01-08'), [
                    $this->linea('PRY-2026-0003', 'PC-01.01', 'CON-RJ45', '200', '0.85'), $this->linea('PRY-2026-0001', 'PC-01.01', 'CON-RJ45', '400', '0.85'),
                    ['centro_costo_id' => (int) DB::table('centros_costo')->orderBy('id')->value('id'), 'proyecto_id' => null, 'tipo' => 'bien_empresa'] + $this->linea(null, null, 'CON-RJ45', '100', '0.85'),
                ], $dev);
                $c->enviar($r->id);
            });
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    /** @return array<string, mixed> */
    private function linea(?string $proyecto, ?string $partida, string $producto, string $cantidad, string $precio): array
    {
        $id = $proyecto === null ? null : (int) DB::table('proyectos')->where('codigo', $proyecto)->value('id');
        $p = DB::table('productos')->where('codigo', $producto)->first(['id', 'descripcion', 'unidad_medida_id']);

        return ['tipo' => 'bien_proyecto', 'proyecto_id' => $id, 'producto_id' => $p->id, 'descripcion' => $p->descripcion, 'unidad_medida_id' => $p->unidad_medida_id, 'cantidad' => $cantidad, 'precio_estimado' => $precio,
            'partida_control_id' => $id === null ? null : (int) DB::table('partidas_control')->where('proyecto_id', $id)->where('codigo', $partida)->value('id')];
    }

    private function en(string $momento, callable $paso): mixed
    {
        $t = CarbonImmutable::parse($momento, 'America/Lima');
        Carbon::setTestNow($t);
        CarbonImmutable::setTestNow($t);

        return $paso();
    }
}
