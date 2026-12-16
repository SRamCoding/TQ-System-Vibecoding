<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\ConciliacionService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 10.3 (ficha t5-finanzas, MV-110): que se vea cada caso de la cobranza. Facturas en cada fase del SIAF (una
 * girada, con su aviso en Mien), una con un requisito que falta, una con penalidad y garantía retenida, gestiones y un
 * compromiso vencido, deuda en todos los tramos de antigüedad, un cliente agente de retención, un estado de cuenta del
 * banco para conciliar, una nota de crédito y una factura cedida (factoring). Idempotente.
 */
final class CobranzaCasosSeeder extends Seeder
{
    public function run(): void
    {
        $this->casos();

        // MV-227: por qué no pagan, en las gestiones que lo dicen (también en una base que ya tenía los casos).
        foreach (['falta el panel fotográfico' => 'observada', 'el informe vuelve observado' => 'observada', 'promete conformidad' => 'falta_conformidad', 'pagará en dos partes' => 'sin_liquidez'] as $nota => $motivo) {
            DB::table('cobranza_gestiones')->whereNull('motivo_no_pago_id')->where('nota', 'like', "%{$nota}%")->update(['motivo_no_pago_id' => DB::table('motivos_no_pago')->where('codigo', $motivo)->value('id')]);
        }
    }

    private function casos(): void
    {
        if (DB::table('siaf_fases')->exists() || ! DB::table('contratos')->where('codigo', 'CONTR-2026-0001')->exists()) {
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
        $d = fn (string $f): CarbonImmutable => CarbonImmutable::parse($f);
        $contrato = fn (string $codigo): int => (int) DB::table('contratos')->where('codigo', $codigo)->value('id');
        $factura = fn (string $serie): Comprobante => Comprobante::query()->where('clase', 'venta')->where('serie_numero', $serie)->firstOrFail();
        $fases = function (Comprobante $c, array $fechas, ?string $expediente = null) use ($cob, $d): void {
            $cob->expediente($c->id, $expediente);

            foreach ($fechas as $fase => $f) {
                $cob->marcarFase($c->id, $fase, $d($f));
            }

            DB::table('comprobantes')->where('id', $c->id)->update(['siaf_consultado_at' => now()->setTime(8, 0)]);
        };
        $entregar = function (Comprobante $c, array $faltan = [], array $notas = []): void {
            app(CobranzaService::class)->crearRequisitos($c->id);

            foreach (DB::table('factura_requisitos')->where('comprobante_id', $c->id)->get() as $r) {
                $falta = in_array($r->nombre, $faltan, true);
                DB::table('factura_requisitos')->where('id', $r->id)->update(['estado' => $falta ? 'falta' : 'entregado', 'entregado' => $falta ? null : $c->emision->addDays(2)->toDateString(),
                    'nota' => $notas[$r->nombre] ?? ($falta ? 'lo pide la entidad' : null)]);
            }
        };

        // MV-112: la unidad ejecutora de cada entidad (códigos de demo, inventados).
        foreach (['CONTR-2026-0001' => '300712', 'CONTR-2025-0003' => '400918', 'CONTR-2026-0003' => '301455'] as $codigo => $ue) {
            DB::table('contratos')->where('codigo', $codigo)->update(['unidad_ejecutora' => $ue]);
        }

        // La plantilla de requisitos del Gobierno Regional (el resto usa la de siempre).
        $cob->guardarPlantilla($contrato('CONTR-2026-0001'), ['Acta de conformidad', 'Informe de valorización', 'Guías de remisión', 'Panel fotográfico', 'Constancia de no adeudo (CCI)', 'Protocolo de pruebas firmado']);

        // ── Gobierno Regional (CONTR-2026-0001) ─────────────────────────────────────────────────────────────────────
        // F16 ya emitida (vence 2 nov): girada hace 2 días → aviso en Mien.
        $f16 = $factura('F001-00000016');
        $fases($f16, ['conformidad' => '2026-10-08', 'entregada' => '2026-10-09', 'devengado' => '2026-11-12', 'girado' => $hoy->subDays(2)->toDateString()], '0003977');
        $entregar($f16);
        $cob->gestionar($f16->id, 'llamada', 'Tesorería confirma que se giró; el abono llega en 48 horas.', $hoy->subDays(1));

        // Una factura nueva con penalidad (3 días de atraso) y garantía retenida del 10 %: devengada hace 6 días.
        DB::table('contrato_penalidades')->insert(['contrato_id' => $contrato('CONTR-2026-0001'), 'fecha' => '2026-11-08', 'dias_atraso' => 3, 'monto' => '1800.00',
            'motivo' => 'Entrega del segundo tramo de fibra con 3 días de atraso.', 'created_at' => now(), 'updated_at' => now()]);
        $g2 = $fin->facturarContrato($contrato('CONTR-2026-0001'), '200000.00', $d('2026-11-12'));
        $cob->descuentos($g2->id, '1800.00', 'Penalidad por 3 días de atraso', true);
        $fases($g2, ['conformidad' => '2026-11-14', 'entregada' => '2026-11-15', 'devengado' => $hoy->subDays(6)->toDateString()], '0004821');
        $entregar($g2, ['Panel fotográfico'], ['Acta de conformidad' => 'firmada 14 nov', 'Guías de remisión' => '3 adjuntas', 'Constancia de no adeudo (CCI)' => 'vigente']);
        $cob->gestionar($g2->id, 'nota', 'Factura entregada en mesa de partes.', $d('2026-11-15'));
        $cob->gestionar($g2->id, 'correo', 'Correo a la residencia: falta el panel fotográfico.', $d('2026-11-20'));
        $cob->gestionar($g2->id, 'llamada', 'Llamada a Tesorería: «lo giran esta semana».', $d('2026-11-22'));
        $cob->gestionar($g2->id, 'compromiso', 'Tesorería se compromete a girar.', $d('2026-11-22'), $hoy->addDays(5), $cob->desglose($g2->refresh())['llega']);

        // Una factura vencida hace 74 días, solo entregada: se vendió al banco (factoring).
        $g3 = $fin->facturarContrato($contrato('CONTR-2026-0001'), '60000.00', $d('2026-08-20'));
        DB::table('comprobantes')->where('id', $g3->id)->update(['vencimiento' => $hoy->subDays(74)->toDateString()]);
        $fases($g3, ['conformidad' => '2026-08-25', 'entregada' => '2026-08-27'], '0002214');
        $entregar($g3);
        $cob->ceder($g3->id, 'Factoring Andino S.A.', '90', '2.1', 60, $hoy->subDays(10), FinanzasService::CUENTAS[0]);

        // ── Hospital Regional (CONTR-2025-0003) ─────────────────────────────────────────────────────────────────────
        // F11 (vence 19 nov): pagada por la entidad; el abono está en el estado de cuenta para conciliar.
        $f11 = $factura('F001-00000011');
        $fases($f11, ['conformidad' => '2026-10-22', 'entregada' => '2026-10-23', 'devengado' => '2026-11-10', 'girado' => '2026-11-26', 'pagado' => '2026-11-30'], '0005102');
        $entregar($f11);

        // Una vencida hace más de 90 días, solo con conformidad, con un compromiso de pago incumplido.
        $h1 = $fin->facturarContrato($contrato('CONTR-2025-0003'), '150000.00', $d('2026-07-10'));
        $fases($h1, ['conformidad' => '2026-07-16'], '0001877');
        $entregar($h1, ['Informe de valorización'], ['Informe de valorización' => 'observado: rehacer el metrado de puntos de red']);
        $cob->gestionar($h1->id, 'visita', 'Visita a Logística: el informe vuelve observado; se rehace el metrado.', $d('2026-10-30'));
        $cob->gestionar($h1->id, 'compromiso', 'El jefe de Logística promete conformidad y pago a fin de mes.', $d('2026-11-10'), $d('2026-11-28'), '50000.00');

        // Una vencida hace 38 días, devengada.
        $h2 = $fin->facturarContrato($contrato('CONTR-2025-0003'), '120000.00', $d('2026-09-25'));
        $fases($h2, ['conformidad' => '2026-10-01', 'entregada' => '2026-10-02', 'devengado' => '2026-11-24'], '0004410');
        $entregar($h2);
        $cob->gestionar($h2->id, 'correo', 'Se envió la constancia de no adeudo actualizada.', $d('2026-11-18'));

        // ── Clínica del Norte (privada, agente de retención) ─────────────────────────────────────────────────────
        DB::table('parties')->where('numero_documento', '20699200027')->update(['es_agente_retencion' => true]);
        $f8 = $factura('F001-00000008');
        $f8->update(['retencion' => $cob->retencionQueCorresponde($f8)]);
        $cob->nota($f8->id, 'nota_credito', 'descuento', 'FC01-00000004', '1016.95', $d('2026-11-20'), 'Descuento por pronto pago');
        $cob->gestionar($f8->id, 'llamada', 'Administración pagará en dos partes; la primera esta semana.', $d('2026-11-25'));

        // ── El estado de cuenta del banco para conciliar ─────────────────────────────────────────────────────────
        app(ConciliacionService::class)->importar(database_path('seeders/Demo/archivos/estado-cuenta-banco-norte.csv'), 'estado-cuenta-banco-norte.csv', 'Banco Norte', FinanzasService::CUENTAS[0]);

        DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->whereNull('responsable_user_id')->update(['responsable_user_id' => $dev->id]);
    }
}
