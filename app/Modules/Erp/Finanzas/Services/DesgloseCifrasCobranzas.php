<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Filament\Pages\Cobranzas;
use App\Modules\Erp\Finanzas\Filament\Pages\FichaFactura;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 19.3: de dónde sale cada cifra de Cobranzas (por cobrar, vencido, garantías retenidas, cobrarás este mes,
 * días promedio de cobro). El mismo cálculo que las cifras (`CobranzaService::cifras` y sus consultas): cómo se calcula,
 * las facturas que la forman (cada una abre su ficha) y, para «Vencido», «Ver en la lista» con el filtro de vencidas.
 */
final readonly class DesgloseCifrasCobranzas
{
    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $s = app(CobranzaService::class);
        $c = $s->cifras();
        $hoy = CarbonImmutable::parse(Calendario::hoy())->locale('es');
        $ficha = fn (int $id): string => FichaFactura::getUrl(['comprobante' => $id]);

        return match ($clave) {
            'por_cobrar', 'vencido', 'mes' => $this->deFacturas($clave, $c, $hoy, $ficha),
            'garantias' => $this->garantias($s, $c, $ficha),
            'dias' => $this->dias($s, $c, $ficha),
            'debe', 'vencida', 'semana', 'cobrado' => $this->deCartera($clave, $hoy, $ficha),
            default => null,
        };
    }

    private function deFacturas(string $clave, array $c, CarbonImmutable $hoy, \Closure $ficha): array
    {
        $filas = array_values(array_filter($c['filas'], fn (array $f): bool => match ($clave) {
            'vencido' => $f['tramo'] !== 'al_dia',
            'mes' => $f['espera']->isSameMonth($hoy),
            default => true,
        }));
        usort($filas, fn (array $a, array $b): int => bccomp((string) $b['saldo'], (string) $a['saldo'], 2));
        $total = array_reduce($filas, fn (string $t, array $f): string => bcadd($t, (string) $f['saldo'], 2), '0.00');
        $valor = ['por_cobrar' => $c['por_cobrar'], 'vencido' => $c['vencido'], 'mes' => $c['mes']['este']][$clave];
        $n = count($filas);
        $mes = $hoy->translatedFormat('F');

        $d = Desglose::de(['por_cobrar' => 'Por cobrar', 'vencido' => 'Vencido', 'mes' => 'Cobrarás en '.$mes][$clave], 'S/ '.Desglose::n($valor))
            ->cuenta($n.' '.($n === 1 ? 'factura' : 'facturas').' · Σ saldo = S/ '.Desglose::n($total))
            ->porque(match ($clave) {
                'por_cobrar' => 'Suma de lo que falta cobrar (saldo) de las facturas emitidas que aún no se cobran.',
                'vencido' => 'Suma del saldo de las facturas por cobrar cuyo vencimiento ya pasó.',
                default => 'Suma del saldo de las facturas que se espera cobrar en '.$mes.': por su fase del SIAF (girado: 3 días; devengado: 15), su compromiso de pago o, si no hay nada, su vencimiento.',
            }, $clave === 'mes' ? 'En '.$hoy->addMonthNoOverflow()->translatedFormat('F').' se espera S/ '.Desglose::n($c['mes']['siguiente']).'.' : '')
            ->filas(['Cliente · factura', 'Vence', $clave === 'mes' ? 'Se espera' : 'Atraso', 'Saldo'], array_map(fn (array $f): array => [
                'url' => $ficha($f['id']), 'accion' => 'Ver ficha', 'tono' => $f['atraso'] > 0 ? 'coral' : '',
                'celdas' => [mb_strimwidth((string) $f['razon_social'], 0, 34, '…').' · '.$f['serie_numero'], CarbonImmutable::parse($f['vencimiento'])->format('d/m/Y'),
                    $clave === 'mes' ? $f['espera']->format('d/m/Y') : ($f['atraso'] > 0 ? $f['atraso'].' días' : 'al día'), Desglose::n($f['saldo'])],
            ], $filas), ['Total', '', '', 'S/ '.Desglose::n($total)])
            ->alcance('facturas emitidas por cobrar', 'sin notas de crédito', 'montos con IGV');
        if ($clave === 'vencido') {
            $d->enLista(Cobranzas::getUrl(['tramo' => 'vencido']));
        }

        return $d->arreglo();
    }

    private function garantias(CobranzaService $s, array $c, \Closure $ficha): array
    {
        $filas = $s->consultaGarantias()->orderByDesc('garantia_retenida')->get(['id', 'razon_social', 'serie_numero', 'emision', 'garantia_retenida'])
            ->map(fn (object $f): array => ['url' => $ficha((int) $f->id), 'accion' => 'Ver ficha', 'tono' => '',
                'celdas' => [mb_strimwidth((string) $f->razon_social, 0, 34, '…').' · '.$f->serie_numero, CarbonImmutable::parse($f->emision)->format('d/m/Y'), Desglose::n($f->garantia_retenida)]])->all();
        $n = count($filas);

        return Desglose::de('Garantías retenidas', 'S/ '.Desglose::n($c['garantias']))
            ->cuenta($n.' '.($n === 1 ? 'factura' : 'facturas').' con garantía retenida · Σ = S/ '.Desglose::n($c['garantias']))
            ->porque('Lo que el cliente se queda de cada factura como garantía (fiel cumplimiento); se devuelve al terminar la obra.')
            ->filas(['Cliente · factura', 'Emitida', 'Retenido'], $filas, ['Total', '', 'S/ '.Desglose::n($c['garantias'])])
            ->alcance('solo garantías aún retenidas', 'montos en soles')->arreglo();
    }

    private function dias(CobranzaService $s, array $c, \Closure $ficha): array
    {
        $filas = DB::query()->fromSub($s->consultaDiasCobro()->addSelect('c.id'), 't')->join('comprobantes as x', 'x.id', '=', 't.id')
            ->orderByDesc('t.d')->get(['t.id', 't.d', 'x.razon_social', 'x.serie_numero', 'x.emision', 'x.total'])
            ->map(fn (object $f): array => ['url' => $ficha((int) $f->id), 'accion' => 'Ver ficha', 'tono' => (int) $f->d > $c['meta'] ? 'coral' : '',
                'celdas' => [mb_strimwidth((string) $f->razon_social, 0, 34, '…').' · '.$f->serie_numero, CarbonImmutable::parse($f->emision)->format('d/m/Y'), Desglose::n($f->total), (int) $f->d.' días']])->all();
        $n = count($filas);

        return Desglose::de('Días promedio de cobro', $c['dias'] === null ? '—' : $c['dias'].' días')
            ->cuenta($n === 0 ? 'Sin facturas cobradas en 12 meses' : 'Σ días de cada factura ÷ '.$n.' '.($n === 1 ? 'factura' : 'facturas').' = '.$c['dias'].' días · meta '.$c['meta'])
            ->porque('Por cada factura cobrada en los últimos 12 meses, los días desde que se emitió hasta su primer cobro; luego, el promedio.',
                $c['dias'] !== null && $c['dias'] > $c['meta'] ? 'Está '.($c['dias'] - $c['meta']).' días sobre la meta.' : '')
            ->filas(['Cliente · factura', 'Emitida', 'Total', 'Tardó'], $filas)
            ->alcance('emitidas en los últimos 12 meses y ya cobradas', 'sin notas de crédito', 'meta de «Metas del año»')->arreglo();
    }

    /**
     * Observación 25.9: la franja del dinero de la portada por cliente (CarteraClientesService, el mismo cálculo): nos
     * deben, ya vencieron, entra esta semana y cobrado este mes. Los dólares cuentan en soles al tipo de cambio de la factura.
     */
    private function deCartera(string $clave, CarbonImmutable $hoy, \Closure $ficha): array
    {
        $cartera = app(CarteraClientesService::class);

        if ($clave === 'cobrado') {
            $filas = $cartera->cobrosDelMes();
            $total = array_reduce($filas, fn (string $t, array $f): string => bcadd($t, (string) $f['monto'], 2), '0.00');

            return Desglose::de('Cobrado este mes', 'S/ '.Desglose::n($total))
                ->cuenta(count($filas).' '.(count($filas) === 1 ? 'abono' : 'abonos').' · Σ = S/ '.Desglose::n($total))
                ->porque('Suma de los abonos de facturas de venta que entraron a la cuenta desde el 1 de '.$hoy->translatedFormat('F').' hasta hoy.')
                ->filas(['Cliente · factura', 'Fecha', 'Abono'], array_map(fn (array $f): array => ['url' => $ficha((int) $f['id']), 'accion' => 'Ver ficha', 'tono' => '',
                    'celdas' => [mb_strimwidth((string) $f['razon_social'], 0, 34, '…').' · '.$f['serie_numero'], CarbonImmutable::parse($f['fecha'])->format('d/m/Y'), Desglose::n($f['monto'])]], $filas), ['Total', '', 'S/ '.Desglose::n($total)])
                ->alcance('abonos en caja', 'montos en soles')->arreglo();
        }

        $fin = $hoy->endOfWeek()->toDateString();
        $todas = $cartera->facturasAbiertas();
        $filas = array_values(array_filter($todas, fn (array $f): bool => match ($clave) {
            'vencida' => $f['vencida'],
            'semana' => ($f['publico'] && $f['hecho'] === 3) || ($f['promesa'] !== null && $f['promesa']->compromiso_fecha <= $fin),
            default => true,
        }));
        $monto = fn (array $f): string => $clave === 'semana' && ! ($f['publico'] && $f['hecho'] === 3) ? bcadd((string) ($f['promesa']->compromiso_monto ?? $f['soles']), '0', 2) : $f['soles'];
        usort($filas, fn (array $a, array $b): int => bccomp($monto($b), $monto($a), 2));
        $total = array_reduce($filas, fn (string $t, array $f): string => bcadd($t, $monto($f), 2), '0.00');
        $n = count($filas);

        return Desglose::de(['debe' => 'Nos deben', 'vencida' => 'Ya vencieron', 'semana' => 'Entra esta semana'][$clave], 'S/ '.Desglose::n($total))
            ->cuenta($n.' '.($n === 1 ? 'factura' : 'facturas').' · Σ = S/ '.Desglose::n($total))
            ->porque(match ($clave) {
                'debe' => 'Suma del saldo de las facturas emitidas que aún no se cobran (las de dólares, en soles al tipo de cambio de la factura).',
                'vencida' => 'Suma del saldo de las facturas por cobrar cuyo vencimiento ya pasó.',
                default => 'Lo que el Estado ya giró (llega en 1 a 3 días) y las promesas de pago con fecha hasta el domingo, por el monto prometido.',
            })
            ->filas(['Cliente · factura', 'Siguiente paso', 'Monto'], array_map(fn (array $f): array => ['url' => $ficha($f['id']), 'accion' => 'Ver ficha', 'tono' => $f['tono'] === 'coral' ? 'coral' : '',
                'celdas' => [mb_strimwidth($f['razon_social'], 0, 34, '…').' · '.$f['serie'], $f['paso'], Desglose::n($monto($f))]], $filas), ['Total', '', 'S/ '.Desglose::n($total)])
            ->alcance('facturas emitidas por cobrar', 'sin notas de crédito', 'montos con IGV, en soles')->arreglo();
    }
}
