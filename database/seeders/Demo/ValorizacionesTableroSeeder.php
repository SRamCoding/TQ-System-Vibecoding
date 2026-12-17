<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 26.7 (MV-245): Valorizaciones con un contrato en cada fase. El del Gobierno Regional (CONTR-2026-0001,
 * su valorización 3 es la F001-00000016 de la ficha de la factura y su depósito está en la Conciliación) tiene la 4
 * presentada y va atrasado, con la carta fianza de su adelanto; el del Hospital (CONTR-2025-0003) tiene su valorización
 * 3 de noviembre en borrador, que termina la obra; el de la Clínica sigue con la suya aprobada, la misma que está en
 * «Listo para facturar». El borrador se arma con el mismo cálculo de siempre.
 */
final class ValorizacionesTableroSeeder extends Seeder
{
    public function run(): void
    {
        $gr = Contrato::query()->where('codigo', 'CONTR-2026-0001')->first();
        $hosp = Contrato::query()->where('codigo', 'CONTR-2025-0003')->first();

        if ($gr === null || $hosp === null || DB::table('valorizaciones')->where('estado', 'presentada')->exists()) {
            return;
        }

        $s = app(ValorizacionesService::class);

        DB::transaction(function () use ($gr, $hosp, $s): void {
            DB::table('valorizaciones')->where('contrato_id', $gr->id)->where('estado', 'borrador')
                ->update(['estado' => 'presentada', 'presentada_at' => '2026-12-08 10:30:00']);

            if (! DB::table('contrato_garantias')->where('contrato_id', $gr->id)->where('tipo', 'adelanto')->exists()) {
                $adelanto = (string) (DB::table('contrato_adelantos')->where('contrato_id', $gr->id)->where('tipo', 'directo')->value('monto') ?? '0');
                DB::table('contrato_garantias')->insert(['contrato_id' => $gr->id, 'tipo' => 'adelanto', 'banco' => 'Banco Norte', 'numero' => 'CF-2026-00312',
                    'monto' => $adelanto, 'emision' => '2026-06-03', 'vencimiento' => '2027-01-31', 'estado' => 'vigente', 'created_at' => '2026-06-03 10:00:00', 'updated_at' => '2026-06-03 10:00:00']);
            }

            if (! DB::table('valorizaciones')->where('contrato_id', $hosp->id)->where('periodo', '2026-11')->exists()) {
                $acum = $s->acumulado($hosp->id);
                $avances = [];

                foreach ($s->partidasContractuales($hosp) as $p) {
                    $falta = bcsub('100', $acum[$p['codigo']] ?? '0', 2);

                    if (bccomp($falta, '0', 2) > 0) {
                        $avances[$p['codigo']] = $falta;
                    }
                }

                $v = $s->armar($hosp->id, '2026-11', $avances);
                DB::table('valorizaciones')->where('id', $v->id)->update(['created_at' => '2026-12-04 09:00:00']);
            }
        });
    }
}
