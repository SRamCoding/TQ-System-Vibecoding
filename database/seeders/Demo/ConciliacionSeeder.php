<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Finanzas\Services\ConciliacionService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 26.6 (MV-244): el estado de cuenta de hoy para ver la conciliación llena. Sus movimientos se cruzan con
 * lo que ya existe (el saldo sigue al del estado de cuenta de noviembre): el depósito de la F001-00000016 (la de la ficha de la factura), un abono de Agroexportadora, el pago
 * programado a Importaciones Andinas, la planilla de noviembre, un cobro parcial de Supermercados La Canasta, el ITF y
 * la comisión, y una transferencia del Hotel Mirador por su factura rechazada por SUNAT. Además, dos detracciones en el
 * Banco de la Nación. Se lee con el mismo importador que usa «Subir estado de cuenta».
 */
final class ConciliacionSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('extractos_bancarios')->where('archivo', 'estado-cuenta-banco-norte-17dic.csv')->exists()
            || ! DB::table('comprobantes')->where('serie_numero', 'F001-00000016')->exists()) {
            return;
        }

        $f16 = DB::table('comprobantes')->where('serie_numero', 'F001-00000016')->first(['ruc', 'detraccion']);
        $f24 = DB::table('comprobantes')->where('serie_numero', 'F001-00000024')->first(['detraccion']);
        $hotel = DB::table('comprobantes')->where('serie_numero', 'F002-00000108')->value('ruc');
        $netoPlanilla = bcadd((string) DB::table('planilla_lineas')->where('planilla_id', DB::table('planillas')->where('periodo', '2026-11')->value('id'))->sum('neto'), '0', 2);
        $andinas = DB::table('comprobantes')->where('serie_numero', 'F001-00004081')->first(['id', 'saldo']);

        // El pago a Importaciones Andinas estaba programado para ayer.
        if ($andinas !== null) {
            DB::table('comprobantes')->where('id', $andinas->id)->update(['estado' => 'programado', 'pago_programado' => '2026-12-16']);
        }

        $coma = fn (string $m): string => str_replace('.', ',', $m);
        $norte = [
            ['17/12/2026', "ABONO TRANSF MEF {$f16->ruc} GOB REG VALLE NORTE", '0091502', '', '216921,56'],
            ['17/12/2026', 'ITF', '', '8,42', ''],
            ['17/12/2026', 'COMISION MANTENIMIENTO CTA', '', '35,00', ''],
            ['16/12/2026', 'DEP EFECTIVO AGROEXPORTADORA VALLE FERTIL SAC', '0091433', '', '11800,00'],
            ['16/12/2026', 'PAGO PROV IMPORTACIONES ANDINAS DE SEGURIDAD', '0091420', $coma((string) ($andinas->saldo ?? '20886.00')), ''],
            ['16/12/2026', 'PAGO HABERES LOTE 0412', '0091418', $coma($netoPlanilla), ''],
            ['16/12/2026', 'TRANSF INTERB SUPERMERCADOS LA CANASTA', '0091411', '', '15000,00'],
            ['16/12/2026', "ABONO TRANSF {$hotel}", '0091407', '', '12980,00'],
        ];
        $nacion = [
            ['17/12/2026', 'ABONO DETRACCION GOB REG VALLE NORTE', '7731', '', $coma((string) $f16->detraccion)],
            ['16/12/2026', 'ABONO DETRACCION MUNI LOS LAURELES', '7729', '', $coma((string) ($f24->detraccion ?? '2208.00'))],
        ];

        $this->importar('estado-cuenta-banco-norte-17dic.csv', 'Banco Norte', FinanzasService::CUENTAS[0], $norte, '1448067.95');
        $this->importar('estado-cuenta-banco-nacion-17dic.csv', 'Banco de la Nación', FinanzasService::CUENTAS[2], $nacion, '48215.30');
    }

    /** @param  list<list<string>>  $filas */
    private function importar(string $archivo, string $banco, string $cuenta, array $filas, string $saldo): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($ruta, "Fecha;Descripción;Nro. Operación;Cargo;Abono\n".implode("\n", array_map(fn (array $f): string => implode(';', $f), $filas)));
        $r = app(ConciliacionService::class)->importar($ruta, $archivo, $banco, $cuenta, $saldo, '2026-12-17');
        unlink($ruta);
        DB::table('extractos_bancarios')->where('id', $r['extracto'])->update(['created_at' => '2026-12-17 08:12:00',
            'created_by' => DB::table('users')->where('email', 'dev@techquk.test')->value('id')]);
    }
}
