<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 10.1 (ficha t3-compras, MV-108): que se vea cada caso del almacén, por el camino de verdad. Todo entra
 * por una orden (nunca hay ingreso sin orden): cámaras y switches con su serie, y las piezas de un kit. Luego: dos
 * almacenes de obra, un despacho con series, cámaras instaladas (una con ticket de ayuda), una devolución de obra que
 * bajó el costo del proyecto, una transferencia con guía, un consumo en obra, un kit armado, un conteo cerrado y otro
 * en curso, una devolución al proveedor con su nota de crédito pendiente y una venta. Idempotente.
 */
final class AlmacenCasosSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->sembrar());
    }

    private function sembrar(): void
    {
        if (DB::table('series')->where('serie', 'CAM-24A-0091')->exists() || ! DB::table('proyectos')->where('codigo', 'PRY-2026-0003')->exists()) {
            return;
        }

        $dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();
        auth()->setUser($dev);
        $c = app(ComprasService::class);
        $a = app(AlmacenService::class);
        $pv = app(PostventaService::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $prod = fn (string $codigo): int => (int) DB::table('productos')->where('codigo', $codigo)->value('id');
        $und = (int) DB::table('unidades_medida')->where('codigo', 'NIU')->value('id') ?: (int) DB::table('productos')->where('codigo', 'CAM-D4M')->value('unidad_medida_id');
        $sum = (int) DB::table('centros_costo')->where('codigo', 'SUM')->value('id');
        $plaza = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0003')->value('id');
        $red = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0001')->value('id');
        $pc = fn (int $proyecto, string $codigo): int => (int) DB::table('partidas_control')->where('proyecto_id', $proyecto)->where('codigo', $codigo)->value('id');
        $proveedor = DB::table('parties')->where('razon_social', 'Proveedor Andino S.A.C.')->first(['id', 'razon_social']);

        // Las piezas del kit de cimentación (productos nuevos del catálogo).
        $piezas = [['PER-ANC34', 'Perno de anclaje 3/4"', '12.50'], ['PLA-BASE30', 'Plancha base 30 × 30 cm', '68.00'], ['CEM-BOL', 'Cemento (bolsa de 42.5 kg)', '29.90']];

        // MV-200: todo ítem en una familia y con la línea de ella (los postes, en Videovigilancia).
        $postes = DB::table('familias_producto')->where('codigo', 'VV-POS')->first(['id', 'linea_solucion_id']);

        foreach ($piezas as [$codigo, $descripcion]) {
            if (! DB::table('productos')->where('codigo', $codigo)->exists()) {
                DB::table('productos')->insert(['codigo' => $codigo, 'descripcion' => $descripcion, 'unidad_medida_id' => $und, 'requiere_serie' => false, 'es_servicio' => false, 'es_activo' => true,
                    'familia_producto_id' => $postes->id, 'linea_solucion_id' => $postes->linea_solucion_id,
                    'version' => 1, 'created_by' => $dev->id, 'created_at' => now()]);
            }
        }

        // Una orden al almacén, recibida con las series de cada equipo.
        $series = [
            'CAM-D4M' => ['CAM-24A-0091', 'CAM-24A-0107', 'CAM-24A-0153', 'CAM-24A-0154', 'CAM-24A-0160', 'CAM-24A-0161'],
            'SW-24P' => ['SW-PO-5511', 'SW-PO-5512', 'SW-PO-5513', 'SW-PO-5514'],
        ];
        $lineas = [
            ['CAM-D4M', '6', '850.00'], ['SW-24P', '4', '3104.20'], ['PER-ANC34', '40', '12.50'], ['PLA-BASE30', '10', '68.00'], ['CEM-BOL', '30', '29.90'],
        ];
        $orden = DB::transaction(fn () => $c->ordenDirecta('bien_proyecto', $proveedor?->id, $proveedor->razon_social ?? 'Proveedor Andino S.A.C.', null, 'Crédito 30 días',
            array_map(fn (array $l): array => ['producto_id' => $prod($l[0]), 'descripcion' => (string) DB::table('productos')->where('codigo', $l[0])->value('descripcion'), 'unidad_medida_id' => $und,
                'cantidad' => $l[1], 'precio_unitario' => $l[2], 'centro_costo_id' => $sum], $lineas), $hoy->subDays(40)));
        $c->aprobarOrden($orden->id, null, $dev);
        $orden->refresh()->load('lineas');
        $porProducto = $orden->lineas->keyBy('producto_id');
        $c->recibir($orden->id, $orden->lineas->mapWithKeys(fn ($l): array => [$l->id => (string) $l->cantidad])->all(), $hoy->subDays(36), '001-3321', 'almacen', null,
            [$porProducto[$prod('CAM-D4M')]->id => $series['CAM-D4M'], $porProducto[$prod('SW-24P')]->id => $series['SW-24P']]);

        // Mínimos: el switch queda bajo el mínimo; el cable, con mínimo y máximo.
        $central = $a->central();
        $a->limites($central, $prod('SW-24P'), '5', '8');
        $a->limites($central, $prod('CAB-UTP6'), '3', '10');

        // Un requerimiento de la Plaza de Armas: 4 cámaras desde el almacén, despachadas con su serie.
        $req = $c->crearRequerimiento($plaza, 'Cámaras para la segunda cuadra de la plaza', $hoy->subDays(30), [
            ['tipo' => 'bien_proyecto', 'producto_id' => $prod('CAM-D4M'), 'descripcion' => 'Cámara IP domo 4 MP', 'unidad_medida_id' => $und, 'cantidad' => '4', 'precio_estimado' => '850.00', 'partida_control_id' => $pc($plaza, 'PC-01.01')],
        ], $dev);
        $c->enviar($req->id);
        $c->aprobar($req->id, 'Cámaras adicionales pedidas por la municipalidad.', $dev);
        $c->despachar((int) $req->lineas()->value('id'), $hoy->subDays(28), ['CAM-24A-0091', 'CAM-24A-0107', 'CAM-24A-0153', 'CAM-24A-0154']);

        foreach (['CAM-24A-0153' => 'Poste P-17, lado norte de la plaza', 'CAM-24A-0154' => 'Poste P-18, lado norte de la plaza', 'CAM-24A-0107' => 'Poste P-21, esquina con jirón Lima'] as $s => $lugar) {
            $pv->instalar($s, $plaza, $hoy->subDays(24), $lugar);
            DB::table('series')->where('serie', $s)->update(['instalada_por' => 'Técnico Julio Chávez']);
        }

        // Una cámara instalada con ticket de ayuda.
        $cuenta = (int) DB::table('proyectos as p')->join('cuentas as c', 'c.party_id', '=', 'p.party_id')->where('p.id', $plaza)->value('c.id');

        if ($cuenta > 0) {
            $pv->abrir($cuenta, 'CAM-24A-0153', 'Cámara IP domo 4 MP · poste P-17', 'No graba de noche: la imagen sale negra después de las 7 p. m.', 'media', $dev->id, $hoy->subDays(4));
        }

        // Devolución de obra: la cámara que no se instaló vuelve en buen estado; baja el costo del proyecto.
        $a->devolucionObra($plaza, $central, $prod('CAM-D4M'), '1', 'bueno', ['CAM-24A-0091'], $hoy->startOfMonth());

        // Almacenes de obra: la Plaza de Armas y la red del Gobierno Regional.
        $obraPlaza = $a->crearAlmacenObra($plaza);
        $obraRed = $a->crearAlmacenObra($red);
        $a->transferir($central, $obraPlaza, $prod('HDD-8T'), '4', 'T001-00482', [], $hoy->subDays(10));
        $a->transferir($central, $obraRed, $prod('SW-24P'), '1', 'T001-00491', ['SW-PO-5512'], $hoy->subDays(8));
        $a->consumir($obraPlaza, $prod('HDD-8T'), '2', $pc($plaza, 'PC-03'), [], $hoy->subDays(5));

        // Kit de cimentación: receta y 4 kits armados.
        $kit = $prod('CIM-KIT');
        $a->guardarReceta($kit, [['id' => $prod('PER-ANC34'), 'cantidad' => '4'], ['id' => $prod('PLA-BASE30'), 'cantidad' => '1'], ['id' => $prod('CEM-BOL'), 'cantidad' => '3']]);
        $a->armar($central, $kit, '4', false, $hoy->subDays(9));

        // Devolución al proveedor: un switch llegó fallado; la nota de crédito queda pendiente en Finanzas.
        $a->devolverProveedor((int) $porProducto[$prod('SW-24P')]->id, $central, '1', 'Llegó fallado: no enciende el puerto 12.', ['SW-PO-5514'], $hoy->subDays(3));

        // Venta de material: 2 cajas de cable a un hotel.
        $hotel = DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('p.razon_social', 'Hotel Mirador del Valle S.A.C.')->first(['c.id', 'p.razon_social']);
        $a->vender($hotel?->id, $hotel->razon_social ?? 'Hotel Mirador del Valle S.A.C.', $central, $prod('CAB-UTP6'), '2', '520.00', [], $hoy->subDays(2));

        // Un conteo cerrado el mes pasado (diferencia chica, sin aprobación) y uno en curso ahora.
        $cerrado = $a->abrirConteo($central, $hoy->subMonth()->setDay(12));
        DB::table('conteos')->where('id', $cerrado)->update(['fecha' => $hoy->subMonth()->setDay(12)->toDateString()]);

        foreach (DB::table('conteo_lineas')->where('conteo_id', $cerrado)->get() as $l) {
            $merma = DB::table('productos')->where('id', $l->producto_id)->value('codigo') === 'CAB-UTP6';
            $a->anotar((int) $l->id, $merma ? bcsub((string) $l->sistema, '1', 3) : (string) $l->sistema, $merma ? 'Caja abierta usada en una visita técnica' : null);
        }

        $a->cerrarConteo($cerrado, $dev);
        $enCurso = $a->abrirConteo($central, $hoy);

        foreach (DB::table('conteo_lineas as l')->join('productos as p', 'p.id', '=', 'l.producto_id')->where('l.conteo_id', $enCurso)->orderBy('p.codigo')->limit(3)->get(['l.id', 'l.sistema', 'p.codigo']) as $i => $l) {
            $a->anotar((int) $l->id, $i === 1 ? bcadd((string) $l->sistema, '1', 3) : (string) $l->sistema, $i === 1 ? 'Sin registrar: revisar' : null);
        }
    }
}
