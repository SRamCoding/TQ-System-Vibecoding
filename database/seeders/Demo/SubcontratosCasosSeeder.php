<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService;
use App\Modules\Erp\Valorizaciones\Services\SubcontratosService;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Enums\OrigenTipoCambio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\SeguridadService;
use App\Modules\Nucleo\Services\TipoCambioService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Observaciones 6, punto 12 (ficha t4-valorizaciones): los casos de Subcontratos, junto al SUBCONTR-2026-0001 del v4 (antes SC-2026-0001; MV-196) (que
 * sigue igual: val. 2 por aprobar y, con ella, la alarma «le pagas 75 %, cobraste 41 %»). Uno con saldo por pagar, uno
 * con la alarma sin nada pendiente, uno al 100 % listo para liberar la retención (sin valorizar al cliente) y uno terminado con la retención
 * devuelta. Además, el permiso de «Liberar retención» al rol `desarrollo`. Idempotente: si ya están, no hace nada.
 */
final class SubcontratosCasosSeeder extends Seeder
{
    public function run(): void
    {
        Permission::findOrCreate(SubcontratosService::PERMISO_LIBERAR, 'web');
        Role::query()->where('name', 'desarrollo')->first()?->givePermissionTo(SubcontratosService::PERMISO_LIBERAR);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Observación 22.5 (MV-197): los permisos de corregir, adenda, anular y culminar al rol `desarrollo`.
        foreach ([CambiosDeSubcontratoService::PERMISO_EDITAR, CambiosDeSubcontratoService::PERMISO_ADENDA, CambiosDeSubcontratoService::PERMISO_ANULAR, CambiosDeSubcontratoService::PERMISO_CULMINAR] as $permiso) {
            Permission::findOrCreate($permiso, 'web');
            Role::query()->where('name', 'desarrollo')->first()?->givePermissionTo($permiso);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (! DB::table('subcontratos')->exists()) {
            return;
        }

        if (! DB::table('subcontratos')->where('subcontratista', 'Enlaces y Torres del Pacífico S.A.C.')->exists()) {
            $this->casosDeLaRonda1();
        }

        if (! DB::table('subcontratos')->where('subcontratista', 'Instalaciones Andinas E.I.R.L.')->exists()) {
            $this->casosDeLaHoja();
        }

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }

    private function casosDeLaRonda1(): void
    {

        auth()->setUser(User::query()->where('es_sistema', false)->whereDoesntHave('roles', fn ($q) => $q->where('name', SeguridadService::ROL_GERENCIA_GENERAL))->orderBy('id')->firstOrFail());
        $v = app(ValorizacionesService::class);
        $pc = fn (int $proyecto, string $codigo): int => (int) DB::table('partidas_control')->where('proyecto_id', $proyecto)->where('codigo', $codigo)->value('id');
        $p8 = (int) DB::table('proyectos')->where('nombre', 'like', 'Red de datos y enlaces%')->value('id');
        $p6 = (int) DB::table('proyectos')->where('nombre', 'like', 'Sistema de información hospitalaria%')->value('id');
        $plaza = (int) DB::table('proyectos')->where('nombre', 'like', '%Plaza de Armas%')->value('id');

        // Valorizaciones: [periodo, avance %, día en que se registró, estado final].
        $caso = function (string $alta, int $proyecto, string $quien, string $objeto, string $adelanto, string $retencion, array $alcance, array $vals) use ($v): int {
            $sc = $this->en($alta, fn () => $v->crearSubcontrato($proyecto, $quien, $objeto, $adelanto, $retencion, $alcance));

            foreach ($vals as [$periodo, $avance, $dia, $estado]) {
                $this->en($dia, function () use ($v, $sc, $periodo, $avance, $estado): void {
                    $val = $v->valorizarSubcontrato($sc->id, $periodo, $avance);

                    if ($estado !== 'por_aprobar') {
                        $v->aprobarSubcontrato($val->id);
                    }

                    if ($estado === 'pagada') {
                        $val->update(['estado' => 'pagada']);
                    }
                });
            }

            return $sc->id;
        };

        // Con saldo por pagar: 55 % valorizado contra 70 % cobrado al cliente en la 02.01; la val. 2 aprobada, sin pagar
        // (15,000.00 − 3,000.00 − 750.00 = 11,250.00 por pagar).
        $caso('2026-08-10', $p8, 'Enlaces y Torres del Pacífico S.A.C.', 'Torres y radioenlaces a las sedes descentralizadas', '20', '5',
            [$pc($p8, 'PC-02.01') => '60000.00'], [['2026-09', '30', '2026-09-29', 'pagada'], ['2026-10', '25', '2026-10-30', 'aprobada']]);

        // La alarma sin nada pendiente: le pagas 65 % de la climatización y el UPS; al cliente se le cobró 30 % de la 03.01.
        $caso('2026-08-18', $p8, 'Climatización y Energía Andina S.A.C.', 'Climatización de precisión y UPS del centro de datos', '10', '5',
            [$pc($p8, 'PC-03.01') => '36000.00'], [['2026-09', '30', '2026-09-28', 'pagada'], ['2026-10', '35', '2026-10-29', 'pagada']]);

        // Al 100 % y listo para liberar la retención (160.00): sin valorizar al cliente (la Plaza de Armas aún no tiene
        // valorizaciones); la última aprobada queda por pagar.
        $caso('2026-10-05', $plaza, 'Cimentaciones Rápidas del Norte E.I.R.L.', 'Cimentación de los ocho postes de las cámaras', '0', '5',
            [$pc($plaza, 'PC-02.02') => '3200.00'], [['2026-10', '60', '2026-10-30', 'pagada'], ['2026-11', '40', '2026-11-18', 'aprobada']]);

        // Terminado con la retención devuelta: 45,000.00 sin adelanto, retención 5 % (2,250.00), conformidad del 15/07.
        $id = $caso('2026-04-20', $p6, 'Migraciones de Datos Clínicos S.A.C.', 'Migración de historias clínicas del sistema anterior', '0', '5',
            [$pc($p6, 'PC-01.02') => '45000.00'], [['2026-05', '50', '2026-05-29', 'pagada'], ['2026-06', '50', '2026-06-30', 'pagada']]);
        $this->en('2026-07-15', fn () => app(SubcontratosService::class)->liberarRetencion($id, CarbonImmutable::parse('2026-07-15'), 'Migración validada por el área de Estadística del hospital; sin observaciones.'));
        DB::table('subcontratos')->where('id', $id)->update(['retencion_pagada' => true]);
    }

    /**
     * Observaciones 22.2 y 22.5 (MV-194, MV-197). La hoja del pedido, con sus números: Instalaciones Andinas, 84,600.00
     * en la red de datos (CONTR-2026-0001), adelanto 10 % y retención 5 %; V-01 15 % y V-02 30 % pagadas, V-03 10 %
     * aprobada por pagar y V-04 20 % por aprobar (hace 4 días); por amortizar 6,133.50 y retenido 2,326.50; Canalizaciones
     * al 100 %, Tendido de cable al 80 % y Certificación sin avance. Además: uno sin valorizaciones (Editar y Anular), una
     * adenda que suma una partida al de climatización y uno anulado.
     */
    private function casosDeLaHoja(): void
    {
        auth()->setUser(User::query()->where('es_sistema', false)->whereDoesntHave('roles', fn ($q) => $q->where('name', SeguridadService::ROL_GERENCIA_GENERAL))->orderBy('id')->firstOrFail());
        $v = app(ValorizacionesService::class);
        $cambios = app(CambiosDeSubcontratoService::class);
        $pc = fn (int $proyecto, string $codigo): int => (int) DB::table('partidas_control')->where('proyecto_id', $proyecto)->where('codigo', $codigo)->value('id');
        $p8 = (int) DB::table('proyectos')->where('nombre', 'like', 'Red de datos y enlaces%')->value('id');
        $plaza = (int) DB::table('proyectos')->where('nombre', 'like', '%Plaza de Armas%')->value('id');

        $sc = $this->en('2026-07-22', fn () => $v->crearSubcontrato($p8, 'Instalaciones Andinas E.I.R.L.', 'Tendido de cableado y canalizaciones', '10', '5', [
            ['partida' => $pc($p8, 'PC-01.01'), 'monto' => '32400.00', 'descripcion' => 'Canalizaciones'],
            ['partida' => $pc($p8, 'PC-01.01'), 'monto' => '38700.00', 'descripcion' => 'Tendido de cable UTP Cat 6'],
            ['partida' => $pc($p8, 'PC-03.03'), 'monto' => '13500.00', 'descripcion' => 'Certificación de puntos'],
        ], ['ruc' => '20604417231', 'contacto' => 'L. Quispe, 974 210 336', 'fecha_firma' => '2026-07-22', 'plazo_hasta' => '2027-01-30']));
        $l = $sc->alcance()->orderBy('id')->pluck('id')->all();

        // [periodo, por línea, día de registro, estado final, pagada el]. El pedido descuenta 5 % de amortización y 5 % de
        // retención por valorización (neto 90 %): por amortizar 8,460.00 − 2,326.50 = 6,133.50 (supuesto en la ficha).
        foreach ([['2026-08', [$l[0] => '12690.00'], '2026-08-30', 'pagada', '2026-09-12'], ['2026-09', [$l[0] => '19710.00', $l[1] => '5670.00'], '2026-09-30', 'pagada', '2026-10-14'],
            ['2026-10', [$l[1] => '8460.00'], '2026-10-30', 'aprobada', null], ['2026-11', [$l[1] => '16920.00'], '2026-12-11', 'por_aprobar', null]] as [$periodo, $lineas, $dia, $estado, $pagada]) {
            $this->en($dia, function () use ($v, $sc, $periodo, $lineas, $estado, $pagada): void {
                $val = $v->valorizarSubcontrato($sc->id, $periodo, '0', $lineas);
                $amort = bcadd(bcdiv(bcmul((string) $val->monto, '5', 6), '100', 6), '0.005', 2);
                $val->update(['amortizacion' => $amort, 'neto' => bcsub(bcsub((string) $val->monto, $amort, 2), (string) $val->retencion, 2)]);

                if ($estado !== 'por_aprobar') {
                    $v->aprobarSubcontrato($val->id);
                }

                if ($estado === 'pagada') {
                    $val->update(['estado' => 'pagada', 'pagada_el' => $pagada]);
                }
            });
        }

        // Sin valorizaciones: se ven «Editar» y «Anular» en el menú ⋯.
        $this->en('2026-12-01', fn () => $v->crearSubcontrato($plaza, 'Señales y Tableros del Norte S.A.C.', 'Tableros eléctricos y puesta a tierra de los postes', '0', '5', [
            ['partida' => $pc($plaza, 'PC-02.02'), 'monto' => '3600.00', 'descripcion' => 'Tableros eléctricos en poste'],
            ['partida' => $pc($plaza, 'PC-02.03'), 'monto' => '1250.00', 'descripcion' => 'Pozos de puesta a tierra'],
        ], ['ruc' => '20611873402', 'contacto' => 'R. Valdivia, 951 337 820', 'fecha_firma' => '2026-12-01', 'plazo_hasta' => '2027-01-15']));

        // Una adenda que sumó una partida: la climatización suma la supresión de incendios del centro de datos.
        $clima = (int) DB::table('subcontratos')->where('subcontratista', 'Climatización y Energía Andina S.A.C.')->value('id');

        if ($clima > 0) {
            $this->en('2026-11-10', fn () => $cambios->registrarAdenda($clima, CarbonImmutable::parse('2026-11-10'), 'mayor_alcance', 'La entidad pidió supresión de incendios en el centro de datos.', [
                ['partida' => $pc($p8, 'PC-03.03'), 'descripcion' => 'Supresión de incendios del centro de datos', 'monto' => '9800.00'],
            ]));
        }

        // Anulado: la pintura del cuarto de equipos la hará el personal propio.
        $anulado = $this->en('2026-10-02', fn () => $v->crearSubcontrato($p8, 'Pinturas y Acabados Lambayeque E.I.R.L.', 'Pintura epóxica y señalización del cuarto de equipos', '0', '5', [
            ['partida' => $pc($p8, 'PC-03.03'), 'monto' => '2600.00', 'descripcion' => 'Pintura y señalización'],
        ], ['ruc' => '20605519987', 'fecha_firma' => '2026-10-02', 'plazo_hasta' => '2026-11-15']));
        $this->en('2026-10-20', fn () => $cambios->anular($anulado->id, 'personal_propio', 'La cuadrilla de Techquk la hace en la semana de pruebas.', CarbonImmutable::parse('2026-10-20')));
    }

    private function en(string $dia, callable $paso): mixed
    {
        $momento = CarbonImmutable::parse($dia, 'America/Lima')->setTime(10, 0);
        Carbon::setTestNow($momento);
        CarbonImmutable::setTestNow($momento);
        $tipos = app(TipoCambioService::class);

        if (! $tipos->hayDe($momento->startOfDay())) {
            $tipos->registrar('USD', $momento->startOfDay(), '3.7400', '3.7500', OrigenTipoCambio::Manual);
        }

        return $paso();
    }
}
