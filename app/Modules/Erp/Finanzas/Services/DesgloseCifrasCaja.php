<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Filament\Pages\CajaBancos;
use App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura;
use App\Modules\Erp\Finanzas\Filament\Pages\Fondos;
use App\Modules\Erp\Finanzas\Filament\Pages\PorPagar;
use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Models\MovimientoCaja;
use App\Modules\Nucleo\Cifras\Desglose;

/**
 * Observación 19.3: de dónde sale el saldo de cada cuenta de Caja y bancos. La misma consulta que la tarjeta
 * (`TesoreriaService::movimientosAlDia`): lo que entró menos lo que salió hasta hoy, como boleta; los movimientos que lo
 * forman, los más recientes primero (cada uno abre su factura o su fondo), y «Ver en la lista» con la cuenta elegida.
 */
final readonly class DesgloseCifrasCaja
{
    /** @return array<string, mixed>|null */
    public function de(int $i): ?array
    {
        $t = app(TesoreriaService::class);
        $cuenta = $t->cuentas()[$i] ?? null;
        if ($cuenta === null) {
            return null;
        }
        $q = $t->movimientosAlDia($cuenta['cuenta']);
        $entro = (string) ((clone $q)->where('tipo', 'ingreso')->sum('monto') ?: '0');
        $salio = (string) ((clone $q)->where('tipo', 'egreso')->sum('monto') ?: '0');
        $nEntro = (clone $q)->where('tipo', 'ingreso')->count();
        $nSalio = (clone $q)->where('tipo', 'egreso')->count();

        $filas = (clone $q)->orderByDesc('fecha')->orderByDesc('id')->get()->map(function (MovimientoCaja $m): array {
            $c = $m->comprobante_id === null ? null : Comprobante::query()->find($m->comprobante_id);
            [$url, $accion] = match (true) {
                $c !== null && $c->clase === 'venta' => [FichaFactura::getUrl(['comprobante' => $c->id]), 'Ver factura'],
                $c !== null => [PorPagar::getUrl(['factura' => $c->id]), 'Ver factura'],
                $m->fondo_id !== null => [Fondos::getUrl(['fondo' => $m->fondo_id]), 'Ver fondo'],
                default => [null, null],
            };

            return ['url' => $url, 'accion' => $accion, 'tono' => $m->conciliado ? '' : 'ambar',
                'celdas' => [mb_strimwidth((string) $m->concepto, 0, 46, '…').($c && ! str_contains((string) $m->concepto, (string) $c->serie_numero) ? ' · '.$c->serie_numero : ''), $m->fecha->format('d/m/Y'),
                    $m->conciliado ? 'conciliado' : 'por conciliar', ($m->tipo === 'egreso' ? '− ' : '+ ').Desglose::n($m->monto)]];
        })->all();

        $d = Desglose::de($cuenta['nombre'].($cuenta['detalle'] ? ' · '.$cuenta['detalle'] : ''), ((float) $cuenta['saldo'] < 0 ? '− ' : '').'S/ '.Desglose::n(abs((float) $cuenta['saldo'])))
            ->boleta('Saldo de hoy', [
                ['nombre' => 'Entró', 'monto' => $entro, 'origen' => $nEntro.' '.($nEntro === 1 ? 'ingreso' : 'ingresos').' (cobros y abonos)'],
                ['nombre' => 'Salió', 'monto' => $salio, 'signo' => '−', 'origen' => $nSalio.' '.($nSalio === 1 ? 'egreso' : 'egresos').' (pagos y fondos)'],
            ], Desglose::resultado($cuenta['saldo'], 'Saldo', 'Saldo negativo'))
            ->porque('El saldo es todo lo que entró a esta cuenta menos todo lo que salió, hasta hoy.'
                .($cuenta['por_conciliar'] > 0 ? ' '.$cuenta['por_conciliar'].' '.($cuenta['por_conciliar'] === 1 ? 'movimiento aún no se cruza' : 'movimientos aún no se cruzan').' con el estado de cuenta del banco.' : ''))
            ->filas(['Movimiento', 'Fecha', 'Conciliación', 'Monto'], $filas)
            ->alcance('solo esta cuenta', 'movimientos con fecha hasta hoy', 'montos en soles')
            ->enLista(CajaBancos::getUrl(['cuenta' => $cuenta['cuenta']]), 'Ver sus movimientos');

        return $d->arreglo();
    }
}
