<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Services;

use App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages\ListarContratos;
use App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages\VerContrato;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de Contratos (vigentes, monto vigente, penalidad en riesgo, cartas
 * fianza a 30 días, garantizado con bancos). Las mismas tarjetas y consultas que `TableroContratos::cifras()`: cómo se
 * calcula, los contratos o cartas fianza que la forman (cada uno abre la ficha del contrato) y, si hay chip
 * equivalente, «Ver en la lista».
 */
final readonly class DesgloseCifrasContratos
{
    public function __construct(private TableroContratos $tablero) {}

    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $tarjetas = $this->tablero->tarjetas();
        $cf = $this->tablero->cifras($tarjetas);
        $fila = fn (array $t, string $monto, string $otra, string $tono = ''): array => ['monto' => (float) $monto, 'url' => VerContrato::getUrl(['record' => $t['id']]), 'accion' => 'Ver ficha', 'tono' => $tono,
            'celdas' => [$t['codigo'].' · '.mb_strimwidth((string) $t['objeto'], 0, 34, '…'), mb_strimwidth($t['cliente'], 0, 26, '…'), Desglose::n($monto), $otra]];

        switch ($clave) {
            case 'vigentes':
            case 'monto':
                $lista = array_values(array_filter($tarjetas, fn (array $t): bool => $t['estado'] === 'vigente'));
                $filas = array_map(fn (array $t): array => $fila($t, (string) $t['monto'], $t['plazo_texto'], $t['vencido'] ? 'coral' : ''), $lista);
                $d = Desglose::de($clave === 'vigentes' ? 'Contratos vigentes' : 'Monto vigente', $clave === 'vigentes' ? $cf['vigentes'] : 'S/ '.Desglose::n($cf['monto']))
                    ->cuenta(count($lista).' contratos vigentes · Σ monto vigente = S/ '.Desglose::n($cf['monto']))
                    ->porque($clave === 'vigentes' ? 'Se cuentan los contratos en estado vigente (sin borradores, culminados ni anulados).' : 'Suma del monto vigente de cada contrato vigente: el monto firmado más sus adendas.')
                    ->enLista(ListarContratos::getUrl(['filtro' => 'vigentes']));
                $cab = ['Contrato', 'Cliente', 'Monto vigente', 'Plazo'];
                $total = $cf['monto'];
                break;
            case 'riesgo':
                $lista = array_values(array_filter($tarjetas, fn (array $t): bool => bccomp((string) $t['riesgo'], '0', 2) > 0));
                $filas = array_map(fn (array $t): array => $fila($t, (string) $t['riesgo'], abs((int) $t['restan']).' días × S/ '.Desglose::n($t['diaria']), 'coral'), $lista);
                $d = Desglose::de('Penalidad en riesgo', 'S/ '.Desglose::n($cf['riesgo']))
                    ->cuenta(count($lista).' contratos vencidos · Σ (días de atraso × penalidad diaria, hasta el tope) = S/ '.Desglose::n($cf['riesgo']))
                    ->porque('Lo que el cliente podría descontar por atraso: por cada contrato vigente que pasó su fecha de fin, los días de atraso por la penalidad diaria, sin pasar el tope menos lo ya aplicado.')
                    ->enLista(ListarContratos::getUrl(['filtro' => 'vencidos']));
                $cab = ['Contrato', 'Cliente', 'En riesgo', 'Atraso'];
                $total = $cf['riesgo'];
                break;
            case 'fianzas':
            case 'garantizado':
                $consulta = $this->tablero->garantiasVivas();
                if ($clave === 'fianzas') {
                    $consulta->where('g.vencimiento', '<=', CarbonImmutable::parse(Calendario::hoy())->addDays(30)->toDateString());
                }
                $hoy = CarbonImmutable::parse(Calendario::hoy());
                $garantias = $consulta->orderBy('g.vencimiento')->get(['g.tipo', 'g.banco', 'g.numero', 'g.monto', 'g.vencimiento', 'c.id', 'c.codigo']);
                $total = bcadd((string) $garantias->reduce(fn (string $s, object $g): string => bcadd($s, (string) $g->monto, 2), '0'), '0', 2);
                $filas = $garantias->map(function (object $g) use ($hoy): array {
                    $dias = (int) $hoy->diffInDays(CarbonImmutable::parse($g->vencimiento), false);

                    return ['monto' => (float) $g->monto, 'url' => VerContrato::getUrl(['record' => $g->id]), 'accion' => 'Ver contrato', 'tono' => $dias <= 30 ? 'ambar' : '',
                        'celdas' => [$g->codigo.' · '.ucfirst(str_replace('_', ' ', (string) $g->tipo)), $g->banco.($g->numero ? ' '.$g->numero : ''), Desglose::n($g->monto), CarbonImmutable::parse($g->vencimiento)->format('d/m/Y').' ('.($dias < 0 ? 'venció' : 'en '.$dias.' días').')']];
                })->all();
                $d = Desglose::de($clave === 'fianzas' ? 'Cartas fianza a 30 días' : 'Garantizado con bancos', $clave === 'fianzas' ? $cf['fianzas'] : 'S/ '.Desglose::n($cf['garantizado']))
                    ->cuenta(count($filas).' cartas fianza · Σ monto = S/ '.Desglose::n($total))
                    ->porque($clave === 'fianzas' ? 'Las cartas fianza vigentes o renovadas de contratos abiertos que vencen en los próximos 30 días (o ya vencieron): hay que renovarlas o liberarlas.'
                        : 'Suma de las cartas fianza vigentes o renovadas de los contratos que siguen abiertos: lo que los bancos garantizan por Techquk.');
                $cab = ['Carta fianza', 'Banco', 'Monto', 'Vence'];
                break;
            default:
                return null;
        }

        usort($filas, fn (array $a, array $b): int => $b['monto'] <=> $a['monto']);

        return $d->filas($cab, array_map(fn (array $f): array => array_diff_key($f, ['monto' => 0]), $filas), ['Total', '', 'S/ '.Desglose::n($total), ''])
            ->alcance('sin contratos anulados', 'montos en soles')->arreglo();
    }
}
