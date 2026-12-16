<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Nucleo\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observaciones 24.8 y 24.9 (MV-214, MV-215): dos semanas de movimiento en el almacén, con su hora y quién los hizo: tres
 * recepciones, despachos a dos obras, transferencia, consumo, devolución (una pieza dañada), un conteo de obra con
 * diferencia y un kit. Todo por los servicios, para que el stock, el kardex y el costo de los proyectos cuadren. Idempotente.
 */
final class MovimientosAlmacenSeeder extends Seeder
{
    private const string GUIA = '001-4521';

    private User $dev;

    public function run(): void
    {
        if (DB::table('recepciones')->where('guia', self::GUIA)->exists() || DB::table('almacenes')->where('tipo', 'obra')->count() < 2) {
            return;
        }

        $this->dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();

        try {
            DB::transaction(fn () => $this->sembrar());
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
            auth()->setUser($this->dev);
        }
    }

    private function sembrar(): void
    {
        $c = app(ComprasService::class);
        $a = app(AlmacenService::class);
        $diego = User::query()->where('email', 'diego.salazar@techquk.test')->first() ?? $this->dev;
        $rosa = User::query()->where('email', 'rosa.quispe@techquk.test')->first() ?? $this->dev;
        $plaza = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0003')->value('id');
        $red = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0001')->value('id');
        $pc = fn (int $proyecto, string $codigo): int => (int) DB::table('partidas_control')->where('proyecto_id', $proyecto)->where('codigo', $codigo)->value('id');
        $obraRed = (int) DB::table('almacenes')->where('proyecto_id', $red)->value('id');
        $central = $a->central();
        $p = fn (string $codigo): int => (int) DB::table('productos')->where('codigo', $codigo)->value('id');
        $hoy = CarbonImmutable::today('America/Lima');

        $this->en($hoy->subDays(13), '09:20', $diego, fn () => $this->recibir('Redes y Fibra del Pacífico S.A.C.', self::GUIA, [
            ['CON-RJ45', '500', '0.85'], ['FO-MM12', '600', '5.90'], ['CAB-UTP6', '12', '398.00'], ['GAB-42U', '2', '2350.00'], ['AP-WIFI6', '8', '675.00', 'APW-26D-'],
        ]));
        $this->en($hoy->subDays(9), '08:50', $diego, fn () => $this->despachar($plaza, 'Cableado del centro de monitoreo', [['CON-RJ45', '100', $pc($plaza, 'PC-02.01'), []], ['CAB-UTP6', '3', $pc($plaza, 'PC-02.01'), []]]));
        $this->en($hoy->subDays(7), '10:15', $diego, fn () => $this->despachar($red, 'Puntos de acceso y fibra del primer piso', [
            ['AP-WIFI6', '4', $pc($red, 'PC-02.01'), ['APW-26D-001', 'APW-26D-002', 'APW-26D-003', 'APW-26D-004']], ['FO-MM12', '250', $pc($red, 'PC-01.01'), []],
        ]));
        $this->en($hoy->subDays(6), '15:40', $diego, fn () => $a->transferir($central, $obraRed, $p('CON-RJ45'), '120', 'T001-00523', [], $hoy->subDays(6)));
        $this->en($hoy->subDays(5), '17:05', $rosa, fn () => $a->consumir($obraRed, $p('CON-RJ45'), '60', $pc($red, 'PC-01.01'), [], $hoy->subDays(5)));
        $this->en($hoy->subDays(3), '11:30', $diego, function () use ($a, $red, $central, $p, $hoy): void {
            $a->devolucionObra($red, $central, $p('AP-WIFI6'), '1', 'danado', ['APW-26D-004'], $hoy->subDays(3));
            $a->devolucionObra($red, $central, $p('FO-MM12'), '40', 'bueno', [], $hoy->subDays(3));
        });
        $this->en($hoy->subDays(2), '16:20', $rosa, function () use ($a, $obraRed, $p, $rosa): void {
            $id = $a->abrirConteo($obraRed, CarbonImmutable::now()->startOfDay());

            foreach (DB::table('conteo_lineas')->where('conteo_id', $id)->get() as $l) {
                $falta = (int) $l->producto_id === $p('CON-RJ45');
                $a->anotar((int) $l->id, $falta ? bcsub((string) $l->sistema, '4', 3) : (string) $l->sistema, $falta ? 'Conectores malogrados al crimpar' : null);
            }

            $a->cerrarConteo($id, $rosa);
        });
        $this->en($hoy->subDay(), '09:05', $diego, fn () => $this->recibir('Importaciones Andinas de Seguridad S.A.C.', '002-1187', [['PER-ANC34', '40', '12.20'], ['CEM-BOL', '20', '30.50'], ['PLA-BASE30', '6', '69.00']]));
        $this->en($hoy->subDay(), '11:45', $diego, fn () => $a->armar($central, $p('CIM-KIT'), '2', false, $hoy->subDay()));
        $this->en($hoy, '08:10', $rosa, fn () => $a->consumir($obraRed, $p('CON-RJ45'), '24', $pc($red, 'PC-01.01'), [], $hoy));
        $this->en($hoy, '08:35', $diego, fn () => $this->recibir('Distribuidora Tecnológica del Norte S.A.C.', '001-7730', [['UPS-3K', '3', '3180.00', 'UPS-26L-'], ['FO-MM12', '200', '6.10']]));
        $this->en($hoy, '09:42', $diego, fn () => $this->despachar($plaza, 'Cable para las cámaras del jirón', [['CAB-UTP6', '2', $pc($plaza, 'PC-02.01'), []]]));
    }

    /** @param  list<array{0: string, 1: string, 2: string, 3?: string}>  $items  código, cantidad, precio y, si lleva serie, su prefijo */
    private function recibir(string $proveedor, string $guia, array $items): void
    {
        $c = app(ComprasService::class);
        $sum = (int) DB::table('centros_costo')->where('codigo', 'SUM')->value('id');
        $hoy = CarbonImmutable::now()->startOfDay();
        $orden = $c->ordenDirecta('bien_empresa', DB::table('parties')->where('razon_social', $proveedor)->value('id'), $proveedor, null, 'Crédito 30 días', array_map(function (array $i) use ($sum): array {
            $p = DB::table('productos')->where('codigo', $i[0])->first(['id', 'descripcion', 'unidad_medida_id']);

            return ['producto_id' => $p->id, 'descripcion' => $p->descripcion, 'unidad_medida_id' => $p->unidad_medida_id, 'cantidad' => $i[1], 'precio_unitario' => $i[2], 'centro_costo_id' => $sum];
        }, $items), $hoy);
        $c->aprobarOrden($orden->id, 'Reposición del Almacén Central.', $this->dev);
        $orden = Orden::query()->with('lineas')->findOrFail($orden->id);
        $series = [];

        foreach ($items as $n => $i) {
            if (isset($i[3])) {
                $series[$orden->lineas[$n]->id] = array_map(fn (int $k): string => $i[3].sprintf('%03d', $k), range(1, (int) $i[1]));
            }
        }

        $c->recibir($orden->id, $orden->lineas->mapWithKeys(fn ($l): array => [$l->id => (string) $l->cantidad])->all(), $hoy, $guia, 'almacen', null, $series);
    }

    /** @param  list<array{0: string, 1: string, 2: int, 3: list<string>}>  $items  código, cantidad, partida y series */
    private function despachar(int $proyecto, string $para, array $items): void
    {
        $c = app(ComprasService::class);
        $hoy = CarbonImmutable::now()->startOfDay();
        $quien = auth()->user() instanceof User ? auth()->user() : $this->dev;
        $req = $c->crearRequerimiento($proyecto, $para, $hoy, array_map(function (array $i): array {
            $p = DB::table('productos')->where('codigo', $i[0])->first(['id', 'descripcion', 'unidad_medida_id']);

            return ['tipo' => 'bien_proyecto', 'producto_id' => (int) $p->id, 'descripcion' => $p->descripcion, 'unidad_medida_id' => $p->unidad_medida_id, 'cantidad' => $i[1], 'partida_control_id' => $i[2]];
        }, $items), $quien);
        $c->enviar($req->id);
        $c->aprobar($req->id, 'Pedido de obra atendido con stock del almacén.', $this->dev);

        foreach ($req->lineas()->get() as $n => $l) {
            $c->despachar($l->id, $hoy, $items[$n][3]);
        }
    }

    private function en(CarbonImmutable $dia, string $hora, User $quien, callable $paso): void
    {
        $t = $dia->setTimeFromTimeString($hora);
        Carbon::setTestNow($t);
        CarbonImmutable::setTestNow($t);
        auth()->setUser($quien);
        $paso();
    }
}
