<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 25.9: que la portada de Cobranzas por cliente se vea llena, con cada caso del lienzo. Una municipalidad
 * agente de retención con tres facturas (devengada hace 6 días, una sin el informe del área usuaria), una cartera vía
 * consorcio recién conforme, una entidad trabada por el acta de conformidad, y privados: uno que prometió pagar el viernes,
 * uno con la promesa incumplida, uno que todavía no vence, uno en dólares; y lo cobrado este mes. Datos inventados,
 * fechas contadas desde hoy. Idempotente.
 */
final class CobranzaClientesSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('comprobantes')->where('serie_numero', 'F002-00000101')->exists() || ! DB::table('contratos')->where('codigo', 'CONTR-2024-0003')->exists()) {
            return;
        }

        DB::transaction(fn () => $this->sembrar());
    }

    private function sembrar(): void
    {
        $dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();
        auth()->setUser($dev);
        $fin = app(FinanzasService::class);
        $cob = app(CobranzaService::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $h = fn (int $dias): CarbonImmutable => $hoy->subDays($dias);
        $contrato = fn (string $codigo): int => (int) DB::table('contratos')->where('codigo', $codigo)->value('id');
        $motivo = fn (string $codigo): ?int => DB::table('motivos_no_pago')->where('codigo', $codigo)->value('id');
        $fases = function (Comprobante $c, array $fechas, string $expediente) use ($cob): void {
            $cob->expediente($c->id, $expediente);

            foreach ($fechas as $fase => $f) {
                $cob->marcarFase($c->id, $fase, $f);
            }
        };
        $requisitos = function (Comprobante $c, array $faltan = []): void {
            foreach (DB::table('factura_requisitos')->where('comprobante_id', $c->id)->get() as $r) {
                $falta = isset($faltan[$r->nombre]);
                DB::table('factura_requisitos')->where('id', $r->id)->update(['estado' => $falta ? 'falta' : 'entregado',
                    'entregado' => $falta ? null : $c->emision->addDay()->toDateString(), 'nota' => $faltan[$r->nombre] ?? null]);
            }
        };
        $emitir = fn (string $codigo, string $subtotal, CarbonImmutable $emision): Comprobante => $fin->facturarContrato($contrato($codigo), $subtotal, $emision);
        // Los privados (sin contrato) con su propia serie, como las facturas que se emiten fuera de un contrato.
        $privada = function (int $n, string $ruc, CarbonImmutable $emision, int $credito, string $total, string $moneda = 'PEN', string $tc = '1'): Comprobante {
            $subtotal = bcdiv($total, '1.18', 2);

            return Comprobante::query()->create(['clase' => 'venta', 'tipo' => 'factura', 'serie_numero' => 'F002-'.str_pad((string) $n, 8, '0', STR_PAD_LEFT), 'ruc' => $ruc,
                'razon_social' => DB::table('parties')->where('numero_documento', $ruc)->value('razon_social'), 'emision' => $emision->toDateString(),
                'vencimiento' => $emision->addDays($credito)->toDateString(), 'subtotal' => $subtotal, 'igv' => bcsub($total, $subtotal, 2), 'total' => $total,
                'origen' => 'emitido', 'estado' => 'por_cobrar', 'saldo' => $total, 'moneda' => $moneda, 'tipo_cambio' => $tc, 'responsable_user_id' => auth()->id()]);
        };

        // ── Municipalidad Distrital de Los Laureles: agente de retención, tres facturas por cobrar ───────────────────
        DB::table('parties')->where('numero_documento', '20699100031')->update(['es_agente_retencion' => true]);
        DB::table('contratos')->where('codigo', 'CONTR-2024-0003')->update(['unidad_ejecutora' => '301287']);

        // Lo cobrado este año (para «Cobrado este año» y «Paga en promedio»), y una cobrada este mes.
        foreach ([[280, 62, '38000.00'], [190, 58, '44500.00'], [70, 61, '26800.00']] as [$hace, $tarda, $sub]) {
            $c = $emitir('CONTR-2024-0003', $sub, $h($hace));
            $requisitos($c);
            $fases($c, ['conformidad' => $h($hace + 3), 'entregada' => $h($hace - 1), 'devengado' => $h($hace - $tarda + 12), 'girado' => $h($hace - $tarda + 3), 'pagado' => $h($hace - $tarda)], '000'.(3100 + $hace));
            $fin->cobrar($c->id, $h($hace - $tarda));
        }

        $l1 = $emitir('CONTR-2024-0003', '46779.66', $h(72));
        $cob->descuentos($l1->id, '828.00', 'Penalidad por 4 días de atraso', false);
        $fases($l1, ['conformidad' => $h(76), 'entregada' => $h(71), 'devengado' => $h(6)], '0004812');
        $requisitos($l1);
        $l2 = $emitir('CONTR-2024-0003', '20000.00', $h(23));
        $fases($l2, ['conformidad' => $h(27), 'entregada' => $h(22)], '0005377');
        $requisitos($l2, ['Informe de valorización' => 'lo firma el área usuaria']);
        $l3 = $emitir('CONTR-2024-0003', '14915.25', $h(15));
        $fases($l3, ['conformidad' => $h(19), 'entregada' => $h(14)], '0005519');
        $requisitos($l3);
        $cob->gestionar($l2->id, 'visita', 'Se entregó en mesa de partes la carpeta de la valorización, sin el informe del área usuaria.', $h(22), motivo: $motivo('falta_conformidad'), proximo: $h(15));
        $cob->gestionar($l1->id, 'correo', 'Se envió el estado de cuenta con las 3 facturas a Logística y Tesorería.', $h(13));
        $cob->gestionar($l1->id, 'llamada', 'Logística: el devengado ya salió; Tesorería de la municipalidad gira el jueves.', $hoy, motivo: $motivo('tramite_interno'), proximo: $hoy->addDays(7));

        // ── Hospital Regional vía Consorcio Salud Digital Norte: conformidad recién registrada ────────────────────────
        $k1 = $emitir('CONTR-2026-0002', '22500.00', $h(21));
        $fases($k1, ['conformidad' => $h(3)], '0005602');
        $requisitos($k1);

        // ── Municipalidad Provincial de Valle Norte: trabada, falta el acta de conformidad firmada ───────────────────
        $m1 = $emitir('CONTR-2026-0003', '73728.81', $h(75));
        $cob->expediente($m1->id, '0003391');
        $requisitos($m1, ['Acta de conformidad' => 'falta la firma del área usuaria']);
        $cob->gestionar($m1->id, 'correo', 'Correo al área usuaria pidiendo el acta firmada; responde que el gerente está de viaje.', $h(9), motivo: $motivo('falta_conformidad'), proximo: $h(2));

        // ── Privados ──────────────────────────────────────────────────────────────────────────────────────────────
        // Agroexportadora Valle Fértil: dos facturas; prometió pagar el viernes.
        $a1 = $privada(101, '20699400018', $h(38), 30, '11800.00');
        $privada(102, '20699400018', $h(20), 30, '7080.00');
        $cob->gestionar($a1->id, 'llamada', 'Administración: esperan el cobro de una exportación para pagar.', $h(5), motivo: $motivo('sin_liquidez'));
        $viernes = $hoy->next(CarbonImmutable::FRIDAY);
        $cob->gestionar($a1->id, 'compromiso', 'Prometió pagar la factura más antigua el viernes.', $h(2), $viernes, '11800.00');

        // Supermercados La Canasta: vencida hace más de 60 días, con la promesa incumplida.
        $s1 = $privada(103, '20699200051', $h(96), 30, '28500.00');
        $cob->gestionar($s1->id, 'llamada', 'Contabilidad pide unos días: cierran el mes con atraso.', $h(20), motivo: $motivo('sin_liquidez'));
        $cob->gestionar($s1->id, 'compromiso', 'Dijo que pagaba el viernes sin falta.', $h(10), $h(6), '28500.00');

        // Hotel Mirador del Valle: todavía no vence, sin gestión.
        $privada(104, '20699200086', $h(26), 30, '9440.00');

        // Minera Cerro Azul: en dólares, todavía no vence.
        $u1 = $privada(105, '20699200043', $h(12), 30, '1450.00', 'USD', '3.7200');
        $cob->gestionar($u1->id, 'correo', 'Se envió la factura y la guía firmada a cuentas por pagar.', $h(2));

        // Lo cobrado este mes de privados.
        foreach ([[106, '20699200078', 40, '6490.00', 10], [107, '20699200060', 35, '15340.00', 3]] as [$n, $ruc, $hace, $total, $cobro]) {
            $fin->cobrar($privada($n, $ruc, $h($hace), 30, $total)->id, $h($cobro));
        }
    }
}
