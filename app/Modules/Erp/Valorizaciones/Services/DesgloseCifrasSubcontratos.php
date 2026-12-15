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
        if (preg_match('/^sc:(\d+):(\w+)$/', $clave, $m) === 1) {
            return $this->deLaFicha((int) $m[1], $m[2]);
        }

        $estados = $this->subcontratos->estados();
        $cf = $this->subcontratos->cifras($estados);
        $vigentes = array_values(array_filter($estados, fn (array $e): bool => $e['vigente']));
        $nombre = fn (array $e): string => $e['codigo'].' · '.mb_strimwidth((string) $e['subcontratista'], 0, 34, '…');
        $fila = fn (array $e, string $monto, string $otra, string $tono = ''): array => ['monto' => (float) $monto, 'url' => Subcontratos::urlFicha((int) $e['id']), 'accion' => 'Ver ficha', 'tono' => $tono,
            'celdas' => [$nombre($e), $e['proyecto'] ?: '—', Desglose::n($monto), $otra]];

        switch ($clave) {
            case 'vigentes':
            case 'comprometido':
                $filas = array_map(fn (array $e): array => $fila($e, $e['monto'], number_format((float) $e['avance'], 0).' %', $e['alarma'] ? 'ambar' : ''), $vigentes);
                $d = Desglose::de($clave === 'vigentes' ? 'Subcontratos vigentes' : 'Comprometido', $clave === 'vigentes' ? (string) $cf['vigentes'] : 'S/ '.Desglose::n($cf['comprometido']))
                    ->cuenta(count($vigentes).' subcontratos sin terminar · Σ monto = S/ '.Desglose::n($cf['comprometido']))
                    ->porque($clave === 'vigentes' ? 'Se cuentan los subcontratos en ejecución (ni terminados ni anulados).' : 'Suma del monto contratado de los subcontratos que todavía no están terminados.');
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
                    ->enLista(Subcontratos::getUrl(['avisos' => ['por_aprobar']]));
                $cab = ['Valorización', 'Proyecto', 'Neto', 'Esperando'];
                $total = $cf['por_aprobar'];
                break;
            case 'por_pagar':
                $con = array_values(array_filter($estados, fn (array $e): bool => bccomp($e['por_pagar'], '0', 2) > 0));
                $filas = array_map(fn (array $e): array => $fila($e, $e['por_pagar'], 'pagado S/ '.Desglose::n($e['pagado'], 0)), $con);
                $d = Desglose::de('Por pagar', 'S/ '.Desglose::n($cf['por_pagar']))
                    ->cuenta(count($con).' subcontratos · Σ por pagar = S/ '.Desglose::n($cf['por_pagar']))
                    ->porque('El neto de las valorizaciones ya aprobadas que todavía no se pagan, más la retención liberada que falta devolver.')
                    ->enLista(Subcontratos::getUrl(['avisos' => ['por_pagar']]));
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

    /**
     * Observación 22.2 (MV-194): las seis cifras de la ficha de un subcontrato, del mismo estado que su tarjeta: cada una
     * con su cuenta y las valorizaciones que la forman.
     *
     * @return array<string, mixed>|null
     */
    private function deLaFicha(int $id, string $cifra): ?array
    {
        $e = $this->subcontratos->estado($id);

        if ($e === null) {
            return null;
        }

        $s = fn (string $m): string => 'S/ '.Desglose::n($m);
        $vals = fn (array $estados): array => array_values(array_filter($e['valorizaciones'], fn (array $v): bool => in_array($v['estado'], $estados, true)));
        $filasVal = fn (array $lista, string $col = 'monto'): array => array_map(fn (array $v): array => ['celdas' => ['V-'.str_pad((string) $v['numero'], 2, '0', STR_PAD_LEFT).' · '.$v['periodo'], number_format((float) $v['avance_pct'], 2).' %', Desglose::n($v[$col])]], $lista);
        $cab = ['Valorización', 'Avance', 'Monto'];
        $d = match ($cifra) {
            'pagado' => Desglose::de('Pagado', $s($e['pagado']))->cuenta('Σ valorizado de las valorizaciones pagadas = '.$s($e['pagado']).' · '.number_format((float) $e['pagado_pct'], 0).' % de '.$s($e['monto']))
                ->porque('Lo valorizado (antes de amortización y retención) de cada valorización que ya se le pagó al subcontratista. Es el recuadro «PAGADO» y la capa turquesa clara de la barra.')
                ->filas($cab, $filasVal($vals(['pagada'])), ['Total', '', Desglose::n($e['pagado'])]),
            'por_pagar' => Desglose::de('Por pagar', $s($e['aprobado']))->cuenta('Σ valorizado aprobado sin pagar = '.$s($e['aprobado']).' · neto a pagar '.$s($e['neto_aprobado']))
                ->porque('Las valorizaciones aprobadas que aún no se pagan. Se le paga el neto: lo valorizado menos la amortización del adelanto y la retención. Es la capa turquesa oscura que asoma tras lo pagado.')
                ->filas(['Valorización', 'Avance', 'Valorizado', 'Neto'], array_map(fn (array $v): array => ['celdas' => ['V-'.str_pad((string) $v['numero'], 2, '0', STR_PAD_LEFT).' · '.$v['periodo'], number_format((float) $v['avance_pct'], 2).' %', Desglose::n($v['monto']), Desglose::n($v['neto'])]], $vals(['aprobada'])), ['Total', '', Desglose::n($e['aprobado']), Desglose::n($e['neto_aprobado'])]),
            'por_aprobar' => Desglose::de('Por aprobar', $s($e['por_aprobar']))->cuenta('Σ valorizado por aprobar = '.$s($e['por_aprobar']).' · neto '.$s($e['neto_por_aprobar']))
                ->porque('Lo que el subcontratista presentó y nadie aprobó todavía: la capa clara que asoma detrás en la barra.')
                ->filas($cab, $filasVal($vals(['por_aprobar'])), ['Total', '', Desglose::n($e['por_aprobar'])]),
            'por_ejecutar' => Desglose::de('Por ejecutar', $s($e['por_ejecutar']))->cuenta('Monto '.$s($e['monto']).' − pagado '.$s($e['pagado']).' − por pagar '.$s($e['aprobado']).' − por aprobar '.$s($e['por_aprobar']).' = '.$s($e['por_ejecutar']))
                ->porque('Lo del subcontrato que el subcontratista todavía no ha presentado.'),
            'por_amortizar' => Desglose::de('Adelanto por amortizar', $s($e['por_amortizar']))->cuenta('Adelanto '.$s($e['adelanto']).' ('.number_format((float) $e['adelanto_pct'], 0).' % de '.$s($e['monto']).') − amortizado '.$s($e['amortizado']).' = '.$s($e['por_amortizar']))
                ->porque('El adelanto se descuenta en cada valorización aprobada o pagada; lo que falta descontar queda aquí.')
                ->filas(['Valorización', 'Avance', 'Amortizado'], $filasVal($vals(['aprobada', 'pagada']), 'amortizacion'), ['Total', '', Desglose::n($e['amortizado'])]),
            'retenido' => Desglose::de('Retenido por devolver', $s($e['retencion']))->cuenta('Σ retención de las valorizaciones aprobadas o pagadas '.$s($e['retenido']).' − liberado '.$s($e['retencion_liberada']).' = '.$s($e['retencion']))
                ->porque('De cada valorización se guarda el '.number_format((float) $e['retencion_pct'], 0).' % como garantía; se devuelve con «Liberar retención», con el 100 % aprobado.')
                ->filas(['Valorización', 'Avance', 'Retenido'], $filasVal($vals(['aprobada', 'pagada']), 'retencion'), ['Total', '', Desglose::n($e['retenido'])]),
            default => null,
        };

        return $d?->alcance($e['codigo'], 'montos en soles')->arreglo();
    }
}
