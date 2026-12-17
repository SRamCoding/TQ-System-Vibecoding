<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\FacturasEmitidasService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 26.3: que Facturas emitidas se vea con cada caso del lienzo. Una factura rechazada por SUNAT (el aviso en
 * coral), una en dólares con observaciones, el servicio mensual de diciembre ya facturado, y lo listo para facturar que
 * no es una valorización ni una venta de material: un hito con su acta de conformidad, un adicional y el servicio de
 * enero «Programada». Las valorizaciones aprobadas y la venta de material por facturar ya vienen del demo. El estado en
 * SUNAT queda sembrado (no se llama a SUNAT). Datos inventados, fechas contadas desde hoy. Idempotente.
 */
final class FacturasEmitidasSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('facturables')->exists() || ! DB::table('contratos')->where('codigo', 'CONTR-2026-0003')->exists()) {
            return;
        }

        DB::transaction(fn () => $this->sembrar());
    }

    private function sembrar(): void
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $contrato = fn (string $codigo): object => DB::table('contratos')->where('codigo', $codigo)->first();
        $ruc = fn (string $razon): ?string => DB::table('parties')->where('razon_social', $razon)->value('numero_documento');
        $privada = function (string $serie, string $razon, CarbonImmutable $emision, string $total, array $extra) use ($ruc): void {
            $sub = bcdiv($total, '1.18', 2);
            Comprobante::query()->create($extra + ['clase' => 'venta', 'tipo' => 'factura', 'serie_numero' => $serie, 'ruc' => $ruc($razon), 'razon_social' => $razon,
                'emision' => $emision->toDateString(), 'vencimiento' => $emision->addDays(30)->toDateString(), 'subtotal' => $sub, 'igv' => bcsub($total, $sub, 2),
                'total' => $total, 'origen' => 'xml', 'estado' => 'por_cobrar', 'saldo' => $total, 'moneda' => 'PEN', 'tipo_cambio' => 1]);
        };

        // Rechazada por SUNAT: no existe como venta y no se cobra (no entra a Cobranzas).
        $privada('F002-00000108', 'Hotel Mirador del Valle S.A.C.', $hoy->subDays(8), '12980.00', ['estado' => 'anulado', 'saldo' => 0,
            'estado_sunat' => 'rechazada', 'sunat_motivo' => 'el RUC del cliente no coincide con el de la guía de remisión', 'origen_tipo' => 'hito',
            'origen_detalle' => 'Hito 1 · instalación de cámaras']);
        // El servicio mensual de diciembre, ya facturado.
        $privada('F002-00000109', 'Clínica del Norte S.A.C.', $hoy->subDays(5), '4720.00', ['origen_tipo' => 'servicio', 'origen_detalle' => 'Mantenimiento de diciembre']);
        // La de dólares, con observaciones de SUNAT.
        DB::table('comprobantes')->where('serie_numero', 'F002-00000105')->update(['estado_sunat' => 'observada',
            'sunat_motivo' => 'la descripción de una línea pasa los 250 caracteres', 'origen_tipo' => 'hito', 'origen_detalle' => 'Hito 2 · red de datos']);

        // Lo listo para facturar que espera su XML.
        $k10 = $contrato('CONTR-2026-0003');
        $k6 = $contrato('CONTR-2025-0003');
        $fila = fn (array $f): array => $f + ['programada_para' => null, 'created_at' => now(), 'updated_at' => now()];
        DB::table('facturables')->insert([
            $fila(['tipo' => 'hito', 'ruc' => $ruc('Municipalidad Provincial de Valle Norte'), 'cliente' => 'Municipalidad Provincial de Valle Norte', 'contrato_id' => $k10->id,
                'proyecto_id' => $k10->proyecto_id, 'nombre' => 'Hito 2', 'desde_texto' => 'Acta de conformidad del '.$this->fecha($hoy->subDays(5)), 'desde' => $hoy->subDays(5)->toDateString(),
                'total' => '24715.10', 'estado' => 'listo']),
            $fila(['tipo' => 'adicional', 'ruc' => $ruc('Hospital Regional de Valle Norte'), 'cliente' => 'Hospital Regional de Valle Norte', 'contrato_id' => $k6->id,
                'proyecto_id' => $k6->proyecto_id, 'nombre' => 'Adicional 1', 'desde_texto' => 'Aprobado por resolución el '.$this->fecha($hoy->subDays(9)).' · 12 puntos de red más',
                'desde' => $hoy->subDays(9)->toDateString(), 'total' => '17700.00', 'estado' => 'listo']),
            $fila(['tipo' => 'servicio', 'ruc' => $ruc('Clínica del Norte S.A.C.'), 'cliente' => 'Clínica del Norte S.A.C.', 'contrato_id' => null, 'proyecto_id' => null,
                'nombre' => 'Servicio mensual', 'desde_texto' => 'Mantenimiento de enero · se factura el 1 de enero', 'desde' => $hoy->toDateString(),
                'programada_para' => $hoy->addMonthNoOverflow()->startOfMonth()->toDateString(), 'total' => '4720.00', 'estado' => 'programada']),
        ]);
    }

    private function fecha(CarbonImmutable $d): string
    {
        return FacturasEmitidasService::fechaLarga($d);
    }
}
