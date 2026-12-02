<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\PreciosService;
use App\Modules\Erp\Compras\Services\SolicitudesOfertaService;
use App\Modules\Nucleo\Enums\Catalogo;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Parties\DatosParty;
use App\Modules\Nucleo\Parties\DocumentoIdentidad;
use App\Modules\Nucleo\Services\PartiesService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): que se vea cada caso de Abastecer. Tres proveedores con calificaciones
 * distintas (sus órdenes de los últimos 12 meses, atrasos y devoluciones), historial de precios de varios ítems, tres
 * acuerdos de precio, un cuadro que junta dos obras con dos ofertas llegadas por el enlace y una pendiente, cable de
 * fibra pedido por tres obras para juntar, una orden atrasada y otra que vence pronto, la reposición automática del
 * switch y el plan de compras del hospital. Idempotente.
 */
final class AbastecerCasosSeeder extends Seeder
{
    private const string A = 'Distribuidora Tecnológica del Norte S.A.C.';

    private const string B = 'Importaciones Andinas de Seguridad S.A.C.';

    private const string C = 'Redes y Fibra del Pacífico S.A.C.';

    public function run(): void
    {
        if (DB::table('acuerdos_precio')->exists() || ! DB::table('proyectos')->where('codigo', 'PRY-2026-0002')->exists()) {
            return;
        }

        try {
            DB::transaction(fn () => $this->sembrar());
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    /** Corre el paso como si fuera ese día (las fechas de las órdenes y solicitudes salen solas). */
    private function en(string $dia, callable $paso): mixed
    {
        $momento = CarbonImmutable::parse($dia, 'America/Lima');
        Carbon::setTestNow($momento);
        CarbonImmutable::setTestNow($momento);

        return $paso();
    }

    private function sembrar(): void
    {
        $dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();
        auth()->setUser($dev);
        $c = app(ComprasService::class);
        $ab = app(AbastecerService::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $prod = fn (string $codigo): object => DB::table('productos')->where('codigo', $codigo)->first(['id', 'descripcion', 'unidad_medida_id']);
        $proy = fn (string $codigo): int => (int) DB::table('proyectos')->where('codigo', $codigo)->value('id');
        $pc = fn (string $proyecto, string $codigo): int => (int) DB::table('partidas_control')->where('proyecto_id', $proy($proyecto))->where('codigo', $codigo)->value('id');
        $ope = (int) DB::table('centros_costo')->where('codigo', 'OPE')->value('id');
        $motivo = 'Cantidad pedida por el cliente; se regulariza en el adicional.';

        // ── Los tres proveedores: con su ficha y rol, y sus órdenes de siempre enlazadas ──────────────────────────
        $partes = app(PartiesService::class);
        $prov = [];

        foreach ([self::A => '2069950004', self::B => '2069950005', self::C => '2069950006'] as $razon => $base) {
            $prov[$razon] = $partes->registrar(new DatosParty(Catalogo::RUC, $base.DocumentoIdentidad::digitoVerificadorRuc($base), razonSocial: $razon), ['proveedor'])->id;
            DB::table('ordenes')->where('proveedor_nombre', $razon)->whereNull('proveedor_party_id')->update(['proveedor_party_id' => $prov[$razon]]);
        }

        $andino = (int) DB::table('parties')->where('razon_social', 'Proveedor Andino S.A.C.')->value('id');

        if ($andino > 0 && ! $partes->tieneRol($andino, 'proveedor')) {
            $partes->asignarRol($andino, 'proveedor', $hoy->subYear());
        }

        // Atrasos de entrega en sus órdenes del año (la última recepción después de la fecha pactada).
        $atrasar = function (string $razon, array $dias): void {
            $ordenes = DB::table('ordenes')->where('proveedor_nombre', $razon)->where('estado', 'recibida')->where('fecha', '>=', CarbonImmutable::parse(Calendario::hoy())->subYear()->toDateString())
                ->whereNotNull('entrega_pactada')->orderBy('fecha')->limit(count($dias))->get(['id', 'entrega_pactada']);

            foreach ($ordenes->values() as $i => $o) {
                $rec = DB::table('recepciones')->where('orden_id', $o->id)->orderByDesc('fecha')->value('id');
                DB::table('recepciones')->where('id', $rec)->update(['fecha' => CarbonImmutable::parse($o->entrega_pactada)->addDays($dias[$i])->toDateString()]);
            }
        };
        $atrasar(self::A, [3]);
        $atrasar(self::C, [2, 4]);

        // Devoluciones por fallas del año (ya con su nota de crédito registrada).
        $devolver = function (string $razon, int $cuantas) use ($prod, $dev): void {
            $ordenes = DB::table('ordenes')->where('proveedor_nombre', $razon)->where('estado', 'recibida')->where('fecha', '>=', CarbonImmutable::parse(Calendario::hoy())->subYear()->toDateString())
                ->orderByDesc('fecha')->limit($cuantas)->get(['id', 'codigo', 'fecha']);

            foreach ($ordenes->values() as $i => $o) {
                DB::table('devoluciones_proveedor')->insert(['codigo' => 'DVP-H'.str_pad((string) ($o->id), 3, '0', STR_PAD_LEFT), 'orden_id' => $o->id, 'almacen_id' => DB::table('almacenes')->where('tipo', 'central')->value('id'),
                    'producto_id' => $prod('CAM-D2M')->id, 'cantidad' => 1, 'costo_unitario' => '420.0000', 'monto' => '420.00', 'motivo' => ['Llegó sin imagen: falla de fábrica.', 'IR no enciende.', 'Carcasa rota en el transporte.'][$i % 3],
                    'estado' => 'registrada', 'nota_credito' => 'FC01-'.str_pad((string) (310 + $o->id), 6, '0', STR_PAD_LEFT), 'fecha' => CarbonImmutable::parse($o->fecha)->addDays(12)->toDateString(),
                    'created_by' => $dev->id, 'created_at' => now()]);
            }
        };
        $devolver(self::A, 1);
        $devolver(self::C, 2);

        // Los «saldos de compra» de la historia son compromisos abiertos hasta el cierre, no entregas: sin fecha pactada.
        $saldos = DB::table('ordenes as o')->where('o.estado', 'recibida_parcial')->whereNotExists(fn ($q) => $q->from('orden_lineas as l')->whereColumn('l.orden_id', 'o.id')->where('l.descripcion', 'not like', 'Saldo de compra:%'))->pluck('o.id');
        DB::table('ordenes')->whereIn('id', $saldos)->update(['entrega_pactada' => null, 'entrega_original' => null]);
        // Supuesto de la demo: las órdenes de la historia que nadie siguió (más de 60 días vencidas) quedan sin fecha pactada.
        DB::table('ordenes')->whereIn('estado', ['aprobada', 'recibida_parcial'])->where('entrega_pactada', '<', $hoy->subDays(60)->toDateString())->update(['entrega_pactada' => null, 'entrega_original' => null]);

        // ── Acuerdos de precio (desde enero: las órdenes con ese proveedor e ítem lo aplican solas) ──────────────
        $precios = app(PreciosService::class);
        $this->en('2026-01-15 10:00', function () use ($precios, $prov, $prod): void {
            $precios->crearAcuerdo($prov[self::B], $prod('SW-24P')->id, '3050.00', CarbonImmutable::parse('2026-01-15'), CarbonImmutable::parse('2027-12-31'), 'Precio por volumen anual.');
            $precios->crearAcuerdo($prov[self::A], $prod('FO-MM12')->id, '3.80', CarbonImmutable::parse('2026-01-15'), CarbonImmutable::parse('2027-06-30'), 'Incluye flete a obra.');
            $precios->crearAcuerdo($prov[self::C], $prod('CEM-BOL')->id, '28.50', CarbonImmutable::parse('2026-01-15'), CarbonImmutable::parse('2026-12-28'), null);
        });

        // ── Historial de precios: compras del año para mantenimiento (gasto directo de Operaciones) ───────────────
        $historia = [
            ['2026-03-10', self::C, 'CAM-B8M', '2', '1790.00', 7], ['2026-05-12', self::A, 'CAM-B8M', '2', '1875.00', 10], ['2026-07-14', self::B, 'CAM-B8M', '2', '1940.00', 6],
            ['2026-09-12', self::A, 'CAM-B8M', '2', '1890.00', 10], ['2026-06-20', self::B, 'FO-MM12', '300', '4.10', 5], ['2026-08-05', self::A, 'FO-MM12', '200', '3.80', 7],
            ['2026-09-18', self::A, 'FO-MM12', '300', '3.80', 7], ['2026-10-09', self::A, 'FO-MM12', '150', '3.80', 7], ['2026-04-22', self::C, 'CEM-BOL', '40', '28.50', 3],
            ['2026-08-27', self::C, 'CEM-BOL', '30', '28.50', 3], ['2026-05-30', self::B, 'SW-24P', '1', '3050.00', 8], ['2026-10-02', self::B, 'SW-24P', '1', '3050.00', 8],
        ];

        foreach ($historia as [$dia, $razon, $codigo, $cantidad, $precio, $plazo]) {
            $p = $prod($codigo);
            $orden = $this->en("{$dia} 10:00", fn () => $c->ordenDirecta('bien_proyecto', $prov[$razon], $razon, null, 'Crédito 30 días',
                [['producto_id' => $p->id, 'descripcion' => $p->descripcion, 'unidad_medida_id' => $p->unidad_medida_id, 'cantidad' => $cantidad, 'precio_unitario' => $precio, 'centro_costo_id' => $ope,
                    'comentario' => 'Reposición para mantenimiento']], CarbonImmutable::parse($dia)->addDays($plazo)));
            $this->en("{$dia} 11:00", fn () => $c->aprobarOrden($orden->id, null, $dev));
            $orden->refresh()->load('lineas');
            $this->en(CarbonImmutable::parse($dia)->addDays($plazo)->toDateString().' 15:00', fn () => $c->recibir($orden->id, [$orden->lineas[0]->id => $cantidad], CarbonImmutable::parse($dia)->addDays($plazo), 'T001-'.(1200 + $orden->id), 'obra', 'Para el taller de mantenimiento'));
        }

        // ── Un cuadro que junta dos obras: cámaras bullet para la Plaza de Armas y la Clínica ─────────────────────
        $b8m = $prod('CAM-B8M');
        $linea = fn (object $p, string $cantidad, string $precio, int $partida): array => ['tipo' => 'bien_proyecto', 'producto_id' => $p->id, 'descripcion' => $p->descripcion,
            'unidad_medida_id' => $p->unidad_medida_id, 'cantidad' => $cantidad, 'precio_estimado' => $precio, 'partida_control_id' => $partida];
        $aprobado = function (?int $proyecto, string $descripcion, string $necesita, array $lineas) use ($c, $dev, $motivo): int {
            $req = $c->crearRequerimiento($proyecto, $descripcion, CarbonImmutable::parse($necesita), $lineas, $dev);
            $c->enviar($req->id);
            $c->aprobar($req->id, $motivo, $dev);

            return $req->id;
        };
        [$plaza, $clinica] = $this->en('2026-11-26 09:30', fn () => [
            $aprobado($proy('PRY-2026-0003'), 'Cámaras bullet para el perímetro de la plaza', '2026-12-18', [$linea($b8m, '24', '1890.00', $pc('PRY-2026-0003', 'PC-01.01'))]),
            $aprobado($proy('PRY-2025-0002'), 'Cámaras bullet para el estacionamiento de la clínica', '2026-12-20', [$linea($b8m, '12', '1890.00', $pc('PRY-2025-0002', 'PC-01.03'))]),
        ]);
        $cuadro = $this->en('2026-11-27 10:00', fn () => $ab->juntar($plaza));
        $solicitudes = app(SolicitudesOfertaService::class);
        $this->en('2026-11-27 10:15', fn () => $solicitudes->pedir($cuadro->id, [$prov[self::A], $prov[self::B], $prov[self::C]], $hoy->addDays(2)->setTime(18, 0)));
        $token = fn (string $razon): string => (string) DB::table('solicitudes_oferta')->where('cuadro_id', $cuadro->id)->where('proveedor_party_id', $prov[$razon])->value('token');
        $clave = 'p'.$b8m->id;
        $this->en('2026-11-28 16:40', fn () => $solicitudes->responder($token(self::A), [$clave => '1860.00'], 10, 'Crédito 30 días · garantía 3 años · oferta válida 15 días', null));
        $this->en('2026-11-29 11:05', fn () => $solicitudes->responder($token(self::B), [$clave => '1915.00'], 6, 'Crédito 45 días · garantía 3 años · stock en Lima', null));

        // ── Cable de fibra que piden tres obras este mes: se puede juntar ──────────────────────────────────────────
        $fo = $prod('FO-MM12');
        $this->en('2026-11-30 09:00', function () use ($aprobado, $linea, $fo, $proy, $pc): void {
            $aprobado($proy('PRY-2026-0001'), 'Fibra para el enlace del tercer piso', '2026-12-15', [$linea($fo, '1200', '4.40', $pc('PRY-2026-0001', 'PC-01.01'))]);
            $aprobado($proy('PRY-2025-0003'), 'Fibra entre el centro de datos y emergencia', '2026-12-17', [$linea($fo, '800', '4.20', $pc('PRY-2025-0003', 'PC-03.02'))]);
            $aprobado($proy('PRY-2026-0003'), 'Fibra al centro de monitoreo', '2026-12-19', [$linea($fo, '300', '4.00', $pc('PRY-2026-0003', 'PC-02.01'))]);
        });

        // ── Entregas: una orden atrasada 4 días (con su llamada) y otra que vence en 2 ──────────────────────────────
        $nvr = $prod('NVR-32');
        $this->en('2026-11-16 09:00', function () use ($aprobado, $linea, $nvr, $proy, $pc, $c, $prov, $dev, $ab): void {
            $req = $aprobado($proy('PRY-2026-0001'), 'Grabador para el centro de monitoreo de la sede', '2026-12-05', [$linea($nvr, '1', '14200.00', $pc('PRY-2026-0001', 'PC-03.01'))]);
            $cuadro = $c->crearCuadro($req);
            $lineaId = (int) DB::table('requerimiento_lineas')->where('requerimiento_id', $req)->value('id');
            $oferta = $c->agregarCotizacion($cuadro->id, $prov[self::A], 12, 'Crédito 30 días', null, [$lineaId => '13980.00']);
            $orden = $c->adjudicar($cuadro->id, $oferta->id, 'Único con stock del modelo de 32 canales en el país.', 'Sede del Gobierno Regional, 3.er piso', CarbonImmutable::parse('2026-11-28'), $dev);
            $c->aprobarOrden($orden->id, 'Grabador indispensable para la entrega.', $dev);
            $this->en('2026-12-01 16:20', fn () => $ab->llamar($orden->id, 'Dice que el NVR está en aduana; confirma despacho para el jueves.'));
        });
        $d4m = $prod('CAM-D4M');
        $this->en('2026-11-24 10:00', function () use ($c, $prov, $d4m, $proy, $pc, $hoy, $dev): void {
            $orden = $c->ordenDirecta('bien_proyecto', $prov[self::B], self::B, $proy('PRY-2026-0003'), 'Crédito 45 días',
                [['producto_id' => $d4m->id, 'descripcion' => $d4m->descripcion, 'unidad_medida_id' => $d4m->unidad_medida_id, 'cantidad' => '6', 'precio_unitario' => '820.00', 'partida_control_id' => $pc('PRY-2026-0003', 'PC-01.01')]],
                $hoy->addDays(2));
            $c->aprobarOrden($orden->id, 'Cámaras de reemplazo para la segunda cuadra.', $dev);
        });

        // ── Reposición automática: el switch PoE está bajo su mínimo en el Almacén Central ──────────────────────────
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        $ab->reponer($prod('SW-24P')->id);

        // ── Plan de compras del hospital: los materiales del presupuesto y cuándo empieza cada partida ─────────────
        $hce = $proy('PRY-2026-0002');
        $presupuesto = (int) DB::table('presupuestos')->where('proyecto_id', $hce)->where('es_vigente', true)->value('id');
        $partida = fn (string $codigo): int => (int) DB::table('presupuesto_partidas')->where('presupuesto_id', $presupuesto)->where('codigo', $codigo)->value('id');
        $insumo = function (string $codigo) use ($prod, $dev): int {
            $p = $prod($codigo);

            return (int) (DB::table('insumos')->where('producto_id', $p->id)->value('id') ?? DB::table('insumos')->insertGetId(['codigo' => $codigo, 'nombre' => $p->descripcion, 'tipo' => 'material',
                'unidad_medida_id' => $p->unidad_medida_id, 'producto_id' => $p->id, 'es_sistema' => false, 'es_activo' => true, 'version' => 1, 'created_by' => $dev->id, 'created_at' => now()]));
        };

        foreach ([['02.01', 'SRV-R2U', '1', '78000.00'], ['02.01', 'HDD-8T', '4', '980.00'], ['03.01', 'TAB-10', '1', '1520.00'], ['03.02', 'IMP-PUL', '1', '2150.00']] as [$cod, $producto, $cantidad, $precio]) {
            DB::table('apu_insumos')->insert(['presupuesto_partida_id' => $partida($cod), 'insumo_id' => $insumo($producto), 'tipo_cantidad' => 'cantidad', 'cantidad_neta' => $cantidad, 'desperdicio_pct' => 0,
                'rendimiento_propio' => false, 'cantidad' => $cantidad, 'precio' => $precio, 'parcial' => bcmul($cantidad, $precio, 4), 'version' => 1, 'created_by' => $dev->id, 'created_at' => now()]);
        }

        foreach (['PC-02.01' => '2026-12-21', 'PC-03.01' => '2027-01-11', 'PC-03.02' => '2027-01-25'] as $codigo => $inicio) {
            $ab->inicioPartida($pc('PRY-2026-0002', $codigo), CarbonImmutable::parse($inicio));
        }
    }
}
