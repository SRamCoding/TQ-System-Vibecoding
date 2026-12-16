<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\VersionesOrdenService;
use App\Modules\Nucleo\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observaciones 23.6 y 23.7 (MV-205, MV-206): un requerimiento de la red del Gobierno Regional repartido en tres
 * órdenes, para ver juntas sus órdenes y sus versiones. La de los puntos de acceso tiene su versión 2 aprobada (subió
 * de 20 a 24); la de los switches tiene la versión 2 por aprobar mientras la 1 sigue vigente con recepciones parciales
 * (cambia la fecha, baja el precio de los UPS, quita los conectores y suma un gabinete); la de los enlaces tiene la
 * entrega vencida; el firewall sigue sin orden y los pernos salen del almacén. Idempotente.
 */
final class OrdenesVersionesCasosSeeder extends Seeder
{
    public const string DESCRIPCION = 'Equipamiento de red del segundo y tercer piso';

    private const string A = 'Distribuidora Tecnológica del Norte S.A.C.';

    private const string B = 'Importaciones Andinas de Seguridad S.A.C.';

    private const string C = 'Redes y Fibra del Pacífico S.A.C.';

    public function run(): void
    {
        if (DB::table('requerimientos')->where('descripcion', self::DESCRIPCION)->exists() || ! DB::table('proyectos')->where('codigo', 'PRY-2026-0001')->exists()) {
            return;
        }

        try {
            DB::transaction(fn () => $this->sembrar());
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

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
        $v = app(VersionesOrdenService::class);
        $proyecto = (int) DB::table('proyectos')->where('codigo', 'PRY-2026-0001')->value('id');
        $pc = fn (string $codigo): int => (int) DB::table('partidas_control')->where('proyecto_id', $proyecto)->where('codigo', $codigo)->value('id');
        $prod = fn (string $codigo): object => DB::table('productos')->where('codigo', $codigo)->first(['id', 'descripcion', 'unidad_medida_id']);
        $prov = fn (string $razon): ?int => DB::table('parties')->where('razon_social', $razon)->value('id');
        $motivo = 'Cambio de alcance pedido por el cliente; se regulariza en el adicional de la red.';

        // El correlativo de las órdenes de 2026 alcanza al número más alto que ya existe (hay órdenes cargadas a mano).
        $mayor = (int) DB::table('ordenes')->where('codigo', 'like', 'OC-2026-%')->max(DB::raw('CAST(SUBSTRING(codigo FROM 9) AS INTEGER)'));
        DB::table('series_documento')->where('documento_type', 'orden')->where('serie', 'OC')->where('periodo', '2026')->where('ultimo_numero', '<', $mayor)->update(['ultimo_numero' => $mayor]);

        // ── El requerimiento de la obra (aprobado): siete productos; los pernos hay en el Central ─────────────────
        $pedido = [
            ['AP-WIFI6', '24', '690.00', 'PC-02.01'], ['SW-DIS48', '4', '9800.00', 'PC-01.02'], ['UPS-3K', '2', '3200.00', 'PC-03.01'],
            ['CAB-UTP6', '10', '520.00', 'PC-01.01'], ['GAB-42U', '2', '2400.00', 'PC-03.01'], ['ENL-PTP', '4', '3900.00', 'PC-02.01'],
            ['FW-NGFW', '1', '21000.00', 'PC-03.02'], ['PER-ANC34', '8', '12.50', 'PC-03.01'],
        ];
        $req = $this->en('2026-11-20 09:30', function () use ($c, $dev, $proyecto, $pedido, $prod, $pc, $motivo) {
            $r = $c->crearRequerimiento($proyecto, self::DESCRIPCION, CarbonImmutable::parse('2026-12-20'), array_map(fn (array $x): array => ['tipo' => 'bien_proyecto',
                'producto_id' => $prod($x[0])->id, 'descripcion' => $prod($x[0])->descripcion, 'unidad_medida_id' => $prod($x[0])->unidad_medida_id,
                'cantidad' => $x[1], 'precio_estimado' => $x[2], 'partida_control_id' => $pc($x[3])], $pedido), $dev);
            $c->enviar($r->id);
            $this->en('2026-11-21 11:00', fn () => $c->aprobar($r->id, $motivo, $dev));

            return $r->refresh();
        });
        $rl = fn (string $codigo): object => DB::table('requerimiento_lineas')->where('requerimiento_id', $req->id)->where('producto_id', $prod($codigo)->id)->first();
        $linea = fn (string $codigo, string $cantidad, string $precio, string $partida): array => ['requerimiento_linea_id' => $rl($codigo)->id, 'producto_id' => $prod($codigo)->id,
            'descripcion' => $prod($codigo)->descripcion, 'unidad_medida_id' => $prod($codigo)->unidad_medida_id, 'cantidad' => $cantidad, 'precio_unitario' => $precio, 'partida_control_id' => $pc($partida)];
        $ordenar = function (string $razon, array $lineas, string $entrega, string $lugar) use ($c, $dev, $req, $proyecto, $prov, $motivo): Orden {
            $o = $c->ordenDirecta('bien_proyecto', $prov($razon), $razon, $proyecto, 'Crédito 30 días', $lineas, CarbonImmutable::parse($entrega));
            $o->update(['requerimiento_id' => $req->id, 'lugar_entrega' => $lugar]);
            $c->aprobarOrden($o->id, $motivo, $dev);

            return $o->refresh();
        };

        // ── Tres órdenes, cada una con su proveedor ───────────────────────────────────────────────────────────────
        $lugar = 'Sede del Gobierno Regional, 2.º piso';
        $wifi = $this->en('2026-11-23 10:00', fn () => $ordenar(self::A, [$linea('AP-WIFI6', '20', '675.00', 'PC-02.01')], '2026-12-10', $lugar));
        $red = $this->en('2026-11-23 11:30', fn () => $ordenar(self::C, [
            $linea('SW-DIS48', '4', '9650.00', 'PC-01.02'), $linea('UPS-3K', '2', '3180.00', 'PC-03.01'), $linea('CAB-UTP6', '10', '498.00', 'PC-01.01'),
            ['producto_id' => $prod('CON-RJ45')->id, 'descripcion' => $prod('CON-RJ45')->descripcion, 'unidad_medida_id' => $prod('CON-RJ45')->unidad_medida_id,
                'cantidad' => '500', 'precio_unitario' => '0.85', 'partida_control_id' => $pc('PC-01.01')],
        ], '2026-12-12', $lugar));
        $enlaces = $this->en('2026-11-25 09:00', fn () => $ordenar(self::B, [$linea('ENL-PTP', '2', '3850.00', 'PC-02.01')], '2026-12-09', 'Azotea de la sede del Gobierno Regional'));

        DB::table('requerimiento_lineas')->whereIn('id', [$rl('AP-WIFI6')->id, $rl('SW-DIS48')->id, $rl('UPS-3K')->id, $rl('CAB-UTP6')->id, $rl('ENL-PTP')->id])
            ->update(['estado' => 'ordenada', 'atencion' => 'compra']);

        // ── Puntos de acceso: la versión 2 sube de 20 a 24 (aprobada y enviada al proveedor) ──────────────────────
        $this->en('2026-12-02 15:10', function () use ($v, $wifi): void {
            $datos = $v->formulario($wifi);
            $datos['motivo'] = 'Se suman cuatro puntos de acceso para el auditorio del tercer piso.';
            $datos['lineas'][0]['cantidad'] = '24';
            $nueva = $v->modificar($wifi->id, $datos);
            $v->enviarAAprobar($nueva->id);
        });
        $this->en('2026-12-03 09:20', function () use ($v, $wifi, $dev): void {
            $nueva = $v->enCurso($wifi->refresh());
            $v->aprobar($nueva->id, 'Los cuatro del auditorio entran en el adicional de la red.', $dev);
            $v->enviarAlProveedor($nueva->id);
        });
        $this->en('2026-12-10 16:00', fn () => $c->recibir($wifi->id, [$wifi->lineas()->value('id') => '12'], CarbonImmutable::parse('2026-12-10'), 'T001-4471', 'obra', 'Primera entrega: 12 de 24'));

        // ── Switches: recepción parcial con la versión 1 y la versión 2 por aprobar ───────────────────────────────
        $lineasRed = $red->lineas()->orderBy('id')->get();
        $this->en('2026-12-09 11:00', fn () => $c->recibir($red->id, [$lineasRed[0]->id => '2', $lineasRed[2]->id => '10'], CarbonImmutable::parse('2026-12-09'), 'T004-0918', 'obra', 'Llegaron 2 de los 4 switches y todo el cable'));
        $this->en('2026-12-12 17:40', function () use ($v, $red, $linea): void {
            $red->refresh();
            $datos = $v->formulario($red);
            $datos['motivo'] = 'El proveedor adelanta un gabinete y mejora el precio de los UPS; los conectores se compran aparte.';
            $datos['entrega_pactada'] = '2026-12-19';
            $datos['lineas'] = array_values(array_filter($datos['lineas'], fn (array $l): bool => ! str_contains($l['descripcion'], 'RJ45')));
            foreach ($datos['lineas'] as $i => $l) {
                if (str_contains($l['descripcion'], 'UPS')) {
                    $datos['lineas'][$i]['precio_unitario'] = '3050.00';
                }
            }
            $datos['lineas'][] = $linea('GAB-42U', '1', '2380.00', 'PC-03.01');
            $nueva = $v->modificar($red->id, $datos);
            $v->enviarAAprobar($nueva->id);
        });

        // La orden de los enlaces: vencida el 09/12, sin recepción (y su versión 1, para la historia).
        $v->vigente($enlaces);
    }
}
