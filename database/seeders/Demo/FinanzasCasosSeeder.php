<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Models\FondoGasto;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 13.7 (MV-125): los casos de Finanzas en tarjetas.
 * - Por pagar: una factura que vence esta semana (F007-00012874 de Caja Valle Norte, a 3 días), una con el cruce que no
 *   cuadra (Importaciones Andinas cobra 20 cámaras domo y la guía recibió 18, PRY-2026-0003) y dos pagadas este mes con
 *   su número de operación; las vencidas ya venían de la demo.
 * - Caja y bancos: la compra de equipos de red para PRY-2026-0001 (S/ 896,800.00, vence el 16/02/2027) deja el saldo
 *   proyectado negativo en febrero; los dos pagos de este mes quedan por conciliar en Banco Norte (además de Caja).
 * - Fondos: el de Julio Chávez queda por rendir con tres gastos por aprobar.
 * - Para el contador: octubre exportado (sus tres libros) y noviembre pendiente.
 * Idempotente.
 */
final class FinanzasCasosSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::query()->where('es_sistema', false)->orderBy('id')->firstOrFail();
        auth()->setUser($dev);
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        $this->porVencer($hoy);
        $this->noCuadra($hoy, $dev);
        $this->pagadasEsteMes($hoy);
        $this->compraGrande($hoy, $dev);
        $this->fondoPorRendir($hoy);
        $this->contador($hoy, $dev);
    }

    private function porVencer(CarbonImmutable $hoy): void
    {
        Comprobante::query()->where('clase', 'compra')->where('serie_numero', 'F007-00012874')->where('estado', 'por_programar')
            ->update(['vencimiento' => $hoy->addDays(3)->toDateString()]);
    }

    /** Una orden de 20 cámaras de la que llegaron 18 y una factura por las 20: el cruce no cuadra. */
    private function noCuadra(CarbonImmutable $hoy, User $dev): void
    {
        if (Comprobante::query()->where('serie_numero', 'F002-00001190')->exists()) {
            return;
        }
        $o = $this->orden('Importaciones Andinas de Seguridad S.A.C.', 'PRY-2026-0003', 'Cámara domo IP 4 MP', 'NIU', '20', '429.00', $dev);
        if ($o === null) {
            return;
        }
        app(ComprasService::class)->recibir($o->id, [$o->lineas()->value('id') => '18'], $hoy->subDays(6), 'T002-0871');
        $c = app(FinanzasService::class)->registrarCompra($o->id, 'F002-00001190', '20699500055', $hoy->subDays(5), 10, '8580.00', 'xml');
        $c->update(['sunat_detalle' => 'La guía recibió 18 de 20 cámaras: la factura cobra 20']);
    }

    private function pagadasEsteMes(CarbonImmutable $hoy): void
    {
        if (Comprobante::query()->where('clase', 'compra')->whereNotNull('operacion')->exists()) {
            return;
        }
        $t = app(TesoreriaService::class);
        foreach (Comprobante::query()->where('clase', 'compra')->where('estado', 'programado')->where(fn ($q) => $q->whereNull('cruce')->orWhere('cruce', '!=', 'diferencia'))->orderBy('saldo')->limit(2)->pluck('id') as $i => $id) {
            $t->pagar((int) $id, (string) (48213 + $i * 77), $hoy->subDays(2 - $i));
        }
    }

    /** La compra de equipos de red que vence en febrero de 2027: el saldo proyectado de ese mes queda negativo. */
    private function compraGrande(CarbonImmutable $hoy, User $dev): void
    {
        if (Comprobante::query()->where('serie_numero', 'F001-00007731')->exists()) {
            return;
        }
        $o = $this->orden('Distribuidora Tecnológica del Norte S.A.C.', 'PRY-2026-0001', 'Switches de núcleo, enlaces de fibra y equipos de red de la segunda etapa', 'GLB', '1', '760000.00', $dev);
        if ($o === null) {
            return;
        }
        app(ComprasService::class)->recibir($o->id, [$o->lineas()->value('id') => '1'], $hoy, 'T001-2290');
        app(FinanzasService::class)->registrarCompra($o->id, 'F001-00007731', '20699500047', $hoy, 75, null, 'xml');
    }

    private function orden(string $proveedor, string $proyecto, string $item, string $unidad, string $cantidad, string $precio, User $dev): ?Orden
    {
        $p = DB::table('proyectos')->where('codigo', $proyecto)->value('id');
        $partida = DB::table('partidas_control')->where('proyecto_id', $p)->where('es_hoja', true)->where('es_gastos_generales', false)->orderBy('id')->value('id');
        if ($p === null || $partida === null) {
            return null;
        }
        $compras = app(ComprasService::class);
        $o = $compras->ordenDirecta('bien_proyecto', DB::table('parties')->where('razon_social', $proveedor)->value('id'), $proveedor, (int) $p, '30 días', [[
            'descripcion' => $item, 'unidad_medida_id' => (int) DB::table('unidades_medida')->where('codigo', $unidad)->value('id'), 'cantidad' => $cantidad, 'precio_unitario' => $precio, 'partida_control_id' => (int) $partida,
        ]]);
        $compras->aprobarOrden($o->id, 'Compra prevista en el plan de compras del proyecto.', $dev);

        return $o->refresh();
    }

    private function fondoPorRendir(CarbonImmutable $hoy): void
    {
        $fondo = DB::table('fondos')->where('codigo', 'REN-2026-0001')->where('estado', 'abierto')->first();
        if ($fondo === null || FondoGasto::query()->where('fondo_id', $fondo->id)->where('descripcion', 'like', 'Alquiler de andamio%')->exists()) {
            return;
        }
        $partida = (int) FondoGasto::query()->where('fondo_id', $fondo->id)->value('partida_control_id');
        $f = app(FinanzasService::class);
        $f->registrarGasto($fondo->id, $hoy->subDays(4), 'Alquiler de andamio (2 días)', 'Recibo 000318', '180.00', $partida);
        $f->registrarGasto($fondo->id, $hoy->subDays(2), 'Ferretería: canaletas y tornillos', 'Boleta B004-11872', '145.90', $partida, true);
    }

    private function contador(CarbonImmutable $hoy, User $dev): void
    {
        $octubre = $hoy->startOfMonth()->subMonths(2)->format('Y-m');
        if (DB::table('exportaciones_contador')->where('mes', $octubre)->exists()) {
            return;
        }
        $cuando = $hoy->startOfMonth()->subMonth()->addDays(4)->setTime(10, 30);
        foreach (['ventas', 'compras', 'caja'] as $i => $libro) {
            DB::table('exportaciones_contador')->insert(['mes' => $octubre, 'libro' => $libro, 'user_id' => $dev->id, 'created_at' => $cuando->addMinutes($i)]);
        }
    }
}
