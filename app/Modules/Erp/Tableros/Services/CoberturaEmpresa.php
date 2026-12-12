<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Nucleo\Cifras\Desglose;
use Illuminate\Support\Str;

/**
 * Observación 21.11 (MV-188): «Cobertura de la empresa»: ¿los gastos generales que cobran los proyectos del año alcanzan
 * para lo que cuesta mantener la empresa? Suma la partida de gastos generales (presupuestada y ejecutada) de los
 * proyectos del año (los mismos de las cifras de arriba, `ResultadosGerencia::delAnio()`) contra lo gastado en el
 * presupuesto de la empresa ese año (`PresupuestoEmpresaService::gastadoPorRubro()`, todos los gastos directos del año).
 * Cobertura = gastos generales presupuestados ÷ gasto de la empresa.
 */
final class CoberturaEmpresa
{
    /**
     * @return array{anio: int, gg_presupuestado: string, gg_ejecutado: string, gasto: string, pct: ?string, cubre: bool,
     *     proyectos: list<array{id: int, codigo: string, nombre: string, presupuestado: string, ejecutado: string}>,
     *     rubros: list<array{rubro: string, gastado: string}>}
     */
    public function de(int $anio): array
    {
        $rg = app(ResultadosGerencia::class);
        $a = $rg->delAnio($anio, $rg->proyectos());
        $proyectos = [];
        $pres = '0';
        $ejec = '0';
        foreach ($a['proyectos'] as $p) {
            $gg = array_values(array_filter($p['margen']['partidas'] ?? [], fn (array $pt): bool => str_contains(mb_strtolower($pt['nombre']), 'gastos generales')));
            $gp = array_reduce($gg, fn (string $x, array $pt): string => bcadd($x, (string) $pt['presupuestado'], 2), '0');
            $ge = array_reduce($gg, fn (string $x, array $pt): string => bcadd($x, (string) $pt['ejecutado'], 2), '0');
            $pres = bcadd($pres, $gp, 2);
            $ejec = bcadd($ejec, $ge, 2);
            $proyectos[] = ['id' => (int) $p['id'], 'codigo' => (string) $p['codigo'], 'nombre' => (string) $p['nombre'], 'presupuestado' => $gp, 'ejecutado' => $ge];
        }
        usort($proyectos, fn (array $x, array $y): int => (float) $y['presupuestado'] <=> (float) $x['presupuestado']);

        $rubros = [];
        // MV-183: lo gastado por la empresa sale de la tabla definitiva de gastos directos, de todos sus caminos.
        foreach (app(PresupuestoEmpresaService::class)->gastadoPorRubro($anio) as $r) {
            $rubros[$r['rubro']] = $r['gastado'];
        }
        arsort($rubros);
        $gasto = array_reduce($rubros, fn (string $x, string $g): string => bcadd($x, $g, 2), '0');
        $pct = bccomp($gasto, '0', 2) > 0 ? bcmul(bcdiv($pres, $gasto, 6), '100', 1) : null;

        return ['anio' => $anio, 'gg_presupuestado' => $pres, 'gg_ejecutado' => $ejec, 'gasto' => $gasto, 'pct' => $pct, 'cubre' => $pct !== null && bccomp($pct, '100', 1) >= 0,
            'proyectos' => $proyectos, 'rubros' => array_map(fn (string $r, string $g): array => ['rubro' => $r, 'gastado' => $g], array_keys($rubros), array_values($rubros))];
    }

    /** La cifra para la fila de arriba de «Así va Techquk» (el formato de `AsiVaTechquk::cifras()`). */
    public function cifra(int $anio): array
    {
        $c = $this->de($anio);
        $pct = $c['pct'];

        return ['clave' => 'cobertura', 'titulo' => 'Cobertura de la empresa', 'valor' => $pct === null ? '—' : number_format((float) $pct, 0).' %',
            'barra' => $pct === null ? 0 : min(100, (float) $pct), 'tono' => $pct === null ? '' : ($c['cubre'] ? 'verde' : 'coral'),
            'nota' => $pct === null ? 'sin gasto de la empresa en '.$anio : ($c['cubre'] ? 'los proyectos cubren lo que cuesta la empresa' : 'los proyectos cubren el '.number_format((float) $pct, 0).' % de lo que cuesta la empresa')];
    }

    /** @return array<string, mixed> «De dónde sale»: los proyectos y lo que aporta cada uno, y los rubros de la empresa. */
    public function desglose(int $anio): array
    {
        $c = $this->de($anio);
        $n = fn ($v): string => Desglose::n($v, 0);
        $d = Desglose::de('Cobertura de la empresa', $c['pct'] === null ? '—' : number_format((float) $c['pct'], 1).' %')
            ->cuenta('Gastos generales de los proyectos '.$n($c['gg_presupuestado']).' ÷ gasto de la empresa '.$n($c['gasto']).' = '.($c['pct'] === null ? '—' : Desglose::n($c['pct'], 1).' %'))
            ->termino('Gastos generales presupuestados', 'S/ '.$n($c['gg_presupuestado']), 'Partida «Gastos generales» de '.count($c['proyectos']).' proyectos del año · lo que cobran para cubrir la empresa', '/techquk#margen-por-proyecto')
            ->termino('Gasto de la empresa', 'S/ '.$n($c['gasto']), 'Presupuesto de la empresa · lo gastado en '.$anio.' en '.count($c['rubros']).' rubros', '/presupuesto-empresa', signo: '÷')
            ->termino('Gastos generales ejecutados', 'S/ '.$n($c['gg_ejecutado']), 'lo ya gastado de esa partida en los mismos proyectos (aparte de la cuenta)');
        $falta = bcsub($c['gasto'], $c['gg_presupuestado'], 2);
        $d->porque($c['pct'] === null ? 'La empresa no registra gasto en '.$anio.': no hay contra qué comparar.'
            : ($c['cubre'] ? 'Los gastos generales de los proyectos alcanzan para mantener la empresa y sobran '.Desglose::corto(bcmul($falta, '-1', 2)).'.'
                : 'Faltan '.Desglose::corto($falta).' para cubrir lo que cuesta la empresa: aunque los proyectos ganen, la empresa pierde esa diferencia.'),
            Desglose::quePesaMas(array_combine(array_column($c['rubros'], 'rubro'), array_map('floatval', array_column($c['rubros'], 'gastado'))) ?: [], 'del gasto de la empresa'));
        $filas = array_map(fn (array $p): array => ['celdas' => ['Proyecto · '.$p['codigo'].' · '.Str::limit($p['nombre'], 30), $n($p['presupuestado']), $n($p['ejecutado'])], 'url' => "/proyectos/{$p['id']}?pestana=partidas-de-control::tab"], $c['proyectos']);
        foreach ($c['rubros'] as $r) {
            $filas[] = ['celdas' => ['Empresa · '.$r['rubro'], '', $n($r['gastado'])], 'url' => '/presupuesto-empresa'];
        }

        return $d->filas(['Proyecto o rubro', 'GG presupuestado', 'Ejecutado o gastado'], $filas, ['Proyectos · empresa', $n($c['gg_presupuestado']), $n($c['gasto'])])
            ->alcance('Sin IGV', "proyectos del año {$anio} (los de las cifras de arriba)", 'gasto de la empresa = lo gastado en sus líneas, como en su pantalla', 'verde desde 100 %, rojo debajo')->arreglo();
    }
}
