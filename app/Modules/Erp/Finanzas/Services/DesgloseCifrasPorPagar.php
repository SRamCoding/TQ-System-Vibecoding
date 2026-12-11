<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Filament\Pages\PorPagar;
use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Models\MovimientoCaja;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;

/**
 * Observación 19.3: de dónde sale cada cifra de Por pagar (vencido, vence esta semana, programado, pagado este mes). Las
 * mismas consultas que las cifras (`TesoreriaService::consultasPorPagar`): cómo se calcula, las facturas o pagos que la
 * forman (cada una abre el panel de su factura) y, si hay chip equivalente, «Ver en la lista».
 */
final readonly class DesgloseCifrasPorPagar
{
    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $consultas = app(TesoreriaService::class)->consultasPorPagar();
        if (! isset($consultas[$clave])) {
            return null;
        }
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $titulo = ['vencido' => 'Vencido', 'semana' => 'Vence esta semana', 'programado' => 'Programado', 'pagado' => 'Pagado este mes'][$clave];
        $como = match ($clave) {
            'vencido' => 'Suma de lo que falta pagar (saldo) de las facturas de proveedor sin pagar cuyo vencimiento ya pasó.',
            'semana' => 'Suma del saldo de las facturas de proveedor sin pagar que vencen de hoy a '.TesoreriaService::DIAS_SEMANA.' días.',
            'programado' => 'Suma del saldo de las facturas de proveedor que ya tienen fecha y cuenta de pago, pero aún no se pagan.',
            default => 'Suma de los pagos a proveedores que salieron del banco en '.$hoy->locale('es')->translatedFormat('F').'.',
        };

        $total = '0';
        $filas = [];
        if ($clave === 'pagado') {
            foreach ((clone $consultas['pagado'])->orderByDesc('monto')->get() as $m) {
                /** @var MovimientoCaja $m */
                $c = Comprobante::query()->find($m->comprobante_id);
                $total = bcadd($total, (string) $m->monto, 2);
                $filas[] = ['url' => PorPagar::getUrl(['factura' => $m->comprobante_id]), 'accion' => 'Ver factura', 'tono' => '',
                    'celdas' => [($c?->razon_social ?? '—').' · '.($c?->serie_numero ?? ''), $m->fecha->format('d/m/Y'), TesoreriaService::corta((string) $m->cuenta), Desglose::n($m->monto)]];
            }
            $cab = ['Proveedor · factura', 'Pagado el', 'Cuenta', 'Monto'];
        } else {
            foreach ((clone $consultas[$clave])->orderBy('vencimiento')->get() as $c) {
                /** @var Comprobante $c */
                $dias = (int) $hoy->diffInDays($c->vencimiento, false);
                $total = bcadd($total, (string) $c->saldo, 2);
                $filas[] = ['url' => PorPagar::getUrl(['factura' => $c->id]), 'accion' => 'Ver factura', 'tono' => $dias < 0 ? 'coral' : ($clave === 'semana' ? 'ambar' : ''),
                    'celdas' => [$c->razon_social.' · '.$c->serie_numero,
                        $clave === 'programado' ? 'paga el '.($c->pago_programado?->format('d/m/Y') ?? '—') : ($dias < 0 ? 'venció hace '.(-$dias).' d' : ($dias === 0 ? 'vence hoy' : 'en '.$dias.' d')),
                        $c->vencimiento->format('d/m/Y'), Desglose::n($c->saldo)]];
            }
            $cab = ['Proveedor · factura', $clave === 'programado' ? 'Pago' : 'Plazo', 'Vence', 'Saldo'];
        }
        $n = count($filas);
        $que = $clave === 'pagado' ? ($n === 1 ? 'pago' : 'pagos') : ($n === 1 ? 'factura' : 'facturas');

        $d = Desglose::de($titulo, 'S/ '.Desglose::n($total))
            ->cuenta($n.' '.$que.' · Σ '.($clave === 'pagado' ? 'monto pagado' : 'saldo').' = S/ '.Desglose::n($total))
            ->porque($como)
            ->filas($cab, $filas, ['Total', '', '', 'S/ '.Desglose::n($total)])
            ->alcance('solo facturas de proveedor', $clave === 'pagado' ? 'lo que salió del banco' : 'sin las pagadas', 'montos con IGV');
        $chip = ['vencido' => 'vencidas', 'semana' => 'por_vencer'][$clave] ?? null;
        if ($chip !== null) {
            $d->enLista(PorPagar::getUrl(['filtro' => $chip]));
        }

        return $d->arreglo();
    }
}
