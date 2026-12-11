<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Services;

use App\Modules\Erp\Valorizaciones\Filament\Pages\Subcontratos;
use App\Modules\Nucleo\Cifras\Desglose;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de Subcontratos (vigentes, comprometido, por aprobar, por pagar,
 * retenciones). Sale de los mismos estados y la misma suma que la fila de cifras (`SubcontratosService::estados()` y
 * `cifras()`): cómo se calcula, los subcontratos o valorizaciones que la forman (cada uno abre su ficha) y, si hay chip
 * equivalente, «Ver en la lista».
 */
final readonly class DesgloseCifrasSubcontratos
{
    public function __construct(private SubcontratosService $subcontratos) {}

    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $estados = $this->subcontratos->estados();
        $cf = $this->subcontratos->cifras($estados);
        $vigentes = array_values(array_filter($estados, fn (array $e): bool => ! $e['terminado']));
        $nombre = fn (array $e): string => $e['codigo'].' · '.mb_strimwidth((string) $e['subcontratista'], 0, 34, '…');
        $fila = fn (array $e, string $monto, string $otra, string $tono = ''): array => ['monto' => (float) $monto, 'url' => Subcontratos::urlFicha((int) $e['id']), 'accion' => 'Ver ficha', 'tono' => $tono,
            'celdas' => [$nombre($e), $e['proyecto'] ?: '—', Desglose::n($monto), $otra]];

        switch ($clave) {
            case 'vigentes':
            case 'comprometido':
                $filas = array_map(fn (array $e): array => $fila($e, $e['monto'], number_format((float) $e['avance'], 0).' %', $e['alarma'] ? 'ambar' : ''), $vigentes);
                $d = Desglose::de($clave === 'vigentes' ? 'Subcontratos vigentes' : 'Comprometido', $clave === 'vigentes' ? (string) $cf['vigentes'] : 'S/ '.Desglose::n($cf['comprometido']))
                    ->cuenta(count($vigentes).' subcontratos sin terminar · Σ monto = S/ '.Desglose::n($cf['comprometido']))
                    ->porque($clave === 'vigentes' ? 'Se cuentan los subcontratos que todavía no están terminados (sin la retención liberada).' : 'Suma del monto contratado de los subcontratos que todavía no están terminados.');
                $cab = ['Subcontrato', 'Proyecto', 'Monto', 'Avance'];
                $total = $cf['comprometido'];
                break;
            case 'por_aprobar':
                $filas = [];
                foreach ($estados as $e) {
                    foreach ($e['pendientes'] as $v) {
                        $filas[] = ['monto' => (float) $v['neto'], 'url' => Subcontratos::urlFicha((int) $e['id']), 'accion' => 'Ver ficha', 'tono' => $v['dias'] > 7 ? 'ambar' : '',
                            'celdas' => [$nombre($e).' · val. '.$v['numero'], $e['proyecto'] ?: '—', Desglose::n($v['neto']), $v['dias'].' días esperando']];
                    }
                }
                $d = Desglose::de('Por aprobar', $cf['por_aprobar_cantidad'].' · S/ '.Desglose::n($cf['por_aprobar']))
                    ->cuenta($cf['por_aprobar_cantidad'].' valorizaciones por aprobar · Σ neto = S/ '.Desglose::n($cf['por_aprobar']))
                    ->porque('Las valorizaciones que el subcontratista presentó y nadie aprobó todavía; se suma su neto (monto menos amortización del adelanto y retención).')
                    ->enLista(Subcontratos::getUrl(['filtro' => 'por_aprobar']));
                $cab = ['Valorización', 'Proyecto', 'Neto', 'Esperando'];
                $total = $cf['por_aprobar'];
                break;
            case 'por_pagar':
                $con = array_values(array_filter($estados, fn (array $e): bool => bccomp($e['por_pagar'], '0', 2) > 0));
                $filas = array_map(fn (array $e): array => $fila($e, $e['por_pagar'], 'pagado S/ '.Desglose::n($e['pagado'], 0)), $con);
                $d = Desglose::de('Por pagar', 'S/ '.Desglose::n($cf['por_pagar']))
                    ->cuenta(count($con).' subcontratos · Σ por pagar = S/ '.Desglose::n($cf['por_pagar']))
                    ->porque('El neto de las valorizaciones ya aprobadas que todavía no se pagan, más la retención liberada que falta devolver.')
                    ->enLista(Subcontratos::getUrl(['filtro' => 'por_pagar']));
                $cab = ['Subcontrato', 'Proyecto', 'Por pagar', 'Ya pagado'];
                $total = $cf['por_pagar'];
                break;
            case 'retenciones':
                $con = array_values(array_filter($estados, fn (array $e): bool => bccomp($e['retencion'], '0', 2) !== 0));
                $filas = array_map(fn (array $e): array => $fila($e, $e['retencion'], $e['retencion_pct'].' % retenido'), $con);
                $d = Desglose::de('Retenciones por devolver', 'S/ '.Desglose::n($cf['retenciones']))
                    ->cuenta(count($con).' subcontratos · Σ (retenido en valorizaciones aprobadas o pagadas − liberado) = S/ '.Desglose::n($cf['retenciones']))
                    ->porque('De cada valorización aprobada se guarda un porcentaje como garantía; se devuelve al terminar el subcontrato con su conformidad.');
                $cab = ['Subcontrato', 'Proyecto', 'Retenido', 'Porcentaje'];
                $total = $cf['retenciones'];
                break;
            default:
                return null;
        }

        usort($filas, fn (array $a, array $b): int => $b['monto'] <=> $a['monto']);

        return $d->filas($cab, array_map(fn (array $f): array => array_diff_key($f, ['monto' => 0]), $filas), ['Total', '', 'S/ '.Desglose::n($total), ''])
            ->alcance('montos en soles')->arreglo();
    }
}
