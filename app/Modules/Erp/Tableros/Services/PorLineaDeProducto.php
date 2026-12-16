<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Crm\Cotizaciones\Services\CotizacionesService;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Services\LineasSolucionService;
use Illuminate\Support\Str;

/**
 * Observación 23.1 (MV-200, D4): la sección «Por línea de producto» de «Así va Techquk». Sale de los renglones de las
 * cotizaciones aceptadas en el año (cada renglón guardó su línea como foto, D5):
 * - el margen por línea de producto: venta sin IGV, costo y margen de los renglones de cada línea;
 * - la mezcla de lo vendido: por línea de la oportunidad, de cada S/ 100 vendidos, cuánto fue de cada línea de producto
 *   («de cada S/ 100 vendidos en Videovigilancia, S/ 18 fueron de Redes y cableado»).
 * Cada cifra abre su «De dónde sale» con los renglones que la forman (claves `plp-m-<línea>` y `plp-x-<oportunidad>-<línea>`).
 */
final class PorLineaDeProducto
{
    /** @var array<int, list<array<string, mixed>>> */
    private array $cache = [];

    /** @return list<array<string, mixed>> */
    private function renglones(int $anio): array
    {
        return $this->cache[$anio] ??= app(CotizacionesService::class)->renglonesAceptados($anio);
    }

    private function nombre(int $lineaId): string
    {
        return (string) preg_replace('/ \(desactivada\)$/', '', app(LineasSolucionService::class)->opciones($lineaId)[$lineaId] ?? '—');
    }

    private static function pct(string $parte, string $total, int $dec = 1): string
    {
        return bccomp($total, '0', 2) === 0 ? '0' : bcdiv(bcmul($parte, '100', 6), $total, $dec);
    }

    /**
     * @return array{margen: list<array{linea_id: int, linea: string, venta: string, costo: string, margen: string, pct: string, renglones: int}>,
     *     mezcla: list<array{linea_id: int, linea: string, venta: string, partes: list<array{linea_id: int, linea: string, venta: string, por100: string, propia: bool}>}>,
     *     total: string, cotizaciones: int}
     */
    public function datos(int $anio): array
    {
        $filas = $this->renglones($anio);
        $porLinea = [];
        $porOp = [];

        foreach ($filas as $f) {
            $l = $f['linea_id'];
            $porLinea[$l] ??= ['venta' => '0', 'costo' => '0', 'renglones' => 0];
            $porLinea[$l]['venta'] = bcadd($porLinea[$l]['venta'], $f['venta'], 2);
            $porLinea[$l]['costo'] = bcadd($porLinea[$l]['costo'], $f['costo'], 2);
            $porLinea[$l]['renglones']++;
            $porOp[$f['linea_oportunidad_id']][$l] = bcadd($porOp[$f['linea_oportunidad_id']][$l] ?? '0', $f['venta'], 2);
        }

        $margen = [];

        foreach ($porLinea as $l => $x) {
            $m = bcsub($x['venta'], $x['costo'], 2);
            $margen[] = ['linea_id' => $l, 'linea' => $this->nombre($l), 'venta' => $x['venta'], 'costo' => $x['costo'], 'margen' => $m, 'pct' => self::pct($m, $x['venta']), 'renglones' => $x['renglones']];
        }

        usort($margen, fn (array $a, array $b): int => bccomp($b['venta'], $a['venta'], 2));
        $mezcla = [];

        foreach ($porOp as $op => $partes) {
            $total = array_reduce($partes, fn (string $t, string $v): string => bcadd($t, $v, 2), '0');
            $lista = [];

            foreach ($partes as $l => $v) {
                $lista[] = ['linea_id' => $l, 'linea' => $this->nombre($l), 'venta' => $v, 'por100' => self::pct($v, $total, 0), 'propia' => $l === $op];
            }

            // La propia primero; las demás, de mayor a menor.
            usort($lista, fn (array $a, array $b): int => [$b['propia'], (float) $b['venta']] <=> [$a['propia'], (float) $a['venta']]);
            $mezcla[] = ['linea_id' => $op, 'linea' => $this->nombre($op), 'venta' => $total, 'partes' => $lista];
        }

        usort($mezcla, fn (array $a, array $b): int => bccomp($b['venta'], $a['venta'], 2));

        return ['margen' => $margen, 'mezcla' => $mezcla, 'total' => array_reduce($margen, fn (string $t, array $m): string => bcadd($t, $m['venta'], 2), '0'),
            'cotizaciones' => count(array_unique(array_column($filas, 'cotizacion_id')))];
    }

    /** La nube «De dónde sale» de una cifra de la sección. */
    public function desglose(int $anio, string $clave): ?array
    {
        $p = explode('-', $clave);
        $n = fn ($v): string => Desglose::n($v, 2);
        $filas = $this->renglones($anio);

        if (($p[1] ?? '') === 'm' && isset($p[2])) {
            $l = (int) $p[2];
            $rs = array_values(array_filter($filas, fn (array $f): bool => $f['linea_id'] === $l));
            $venta = array_reduce($rs, fn (string $t, array $f): string => bcadd($t, $f['venta'], 2), '0');
            $costo = array_reduce($rs, fn (string $t, array $f): string => bcadd($t, $f['costo'], 2), '0');
            $m = bcsub($venta, $costo, 2);
            usort($rs, fn (array $a, array $b): int => bccomp($b['venta'], $a['venta'], 2));

            return Desglose::de('Margen de '.$this->nombre($l), self::pct($m, $venta).' %')
                ->cuenta('( '.$n($venta).' − '.$n($costo).' ) ÷ '.$n($venta).' = '.self::pct($m, $venta).' %')
                ->termino('Venta sin IGV', 'S/ '.$n($venta), 'Cotizaciones · '.(count($rs) === 1 ? '1 renglón' : count($rs).' renglones').' de '.$this->nombre($l).' en las aceptadas de '.$anio, '/cotizaciones')
                ->termino('Costo', 'S/ '.$n($costo), 'Cotizaciones · cantidad × costo unitario de cada renglón', signo: '−')
                ->porque(Desglose::resultado($m).' en lo que se vendió de '.$this->nombre($l).', se haya vendido en la oportunidad que sea.',
                    Desglose::quePesaMas(collect($rs)->groupBy('cotizacion')->map(fn ($g): float => (float) $g->sum(fn (array $f): float => (float) $f['venta']))->all(), 'de la venta'))
                ->filas(['Cotización · renglón', 'Venta', 'Costo', 'Margen'], array_map(fn (array $f): array => ['celdas' => [$f['cotizacion'].' · '.Str::limit($f['descripcion'], 40), $n($f['venta']), $n($f['costo']),
                    self::pct(bcsub($f['venta'], $f['costo'], 2), $f['venta']).' %'], 'url' => '/cotizaciones/'.$f['cotizacion_id']], $rs), ['Total', $n($venta), $n($costo), self::pct($m, $venta).' %'])
                ->alcance('Sin IGV', 'cotizaciones aceptadas en '.$anio, 'la línea de cada renglón es la que tenía su producto al cotizarse', 'en dólares, al tipo de cambio de la cotización')->arreglo();
        }

        if (($p[1] ?? '') === 'x' && isset($p[2], $p[3])) {
            $op = (int) $p[2];
            $l = (int) $p[3];
            $deOp = array_values(array_filter($filas, fn (array $f): bool => $f['linea_oportunidad_id'] === $op));
            $total = array_reduce($deOp, fn (string $t, array $f): string => bcadd($t, $f['venta'], 2), '0');
            $rs = array_values(array_filter($deOp, fn (array $f): bool => $f['linea_id'] === $l));
            $parte = array_reduce($rs, fn (string $t, array $f): string => bcadd($t, $f['venta'], 2), '0');
            usort($rs, fn (array $a, array $b): int => bccomp($b['venta'], $a['venta'], 2));
            $por100 = self::pct($parte, $total, 0);

            return Desglose::de($this->nombre($l).' en lo vendido de '.$this->nombre($op), 'S/ '.$por100.' de cada S/ 100')
                ->cuenta($n($parte).' ÷ '.$n($total).' × 100 = '.self::pct($parte, $total).' %')
                ->termino('Renglones de '.$this->nombre($l), 'S/ '.$n($parte), 'Cotizaciones · '.(count($rs) === 1 ? '1 renglón' : count($rs).' renglones'), '/cotizaciones')
                ->termino('Todo lo vendido en oportunidades de '.$this->nombre($op), 'S/ '.$n($total), 'Cotizaciones · '.count(array_unique(array_column($deOp, 'cotizacion_id'))).' aceptadas en '.$anio, '/cotizaciones', signo: '÷')
                ->porque($l === $op ? 'Es lo que se vendió de la misma línea de la oportunidad.' : 'Se vendió en oportunidades de '.$this->nombre($op).', pero el producto es de '.$this->nombre($l).': la venta cuenta para '.$this->nombre($op).' y su margen, para '.$this->nombre($l).'.')
                ->filas(['Cotización · renglón', 'Venta sin IGV'], array_map(fn (array $f): array => ['celdas' => [$f['cotizacion'].' · '.Str::limit($f['descripcion'], 48), $n($f['venta'])], 'url' => '/cotizaciones/'.$f['cotizacion_id']], $rs), ['Total', $n($parte)])
                ->alcance('Sin IGV', 'cotizaciones aceptadas en '.$anio, 'línea de la oportunidad contra línea del renglón')->arreglo();
        }

        return null;
    }
}
