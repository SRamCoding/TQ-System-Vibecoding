<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Presupuestos\Services\DineroDelProyecto;
use App\Modules\Erp\Tableros\Services\MetasEmpresa;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 16.2.2 (MV-140, con el margen en dos tiempos de MV-141): «¿Cuánto se ganó?». Cada proyecto con su tipo de
 * negocio (la línea de solución de su oportunidad), su tipo de entidad (el nivel de gobierno de la cuenta, o
 * «Privado»), su año (el de su inicio), lo vendido, el costo real, el margen «hoy → al terminar» y por qué se fue el
 * margen: del presupuestado al real (o proyectado), causa por causa.
 */
final class ResultadosGerencia
{
    /** @var array<int, array<string, mixed>> */
    private array $memo = [];

    public static function anio(): int
    {
        return (int) CarbonImmutable::parse(Calendario::hoy())->year;
    }

    public function metaMargen(int $anio): ?string
    {
        return app(MetasEmpresa::class)->valor($anio, 'margen');
    }

    /**
     * Los proyectos con venta (no internos), cada uno con su margen y su causa principal. Los que van a perder primero.
     *
     * @return list<array<string, mixed>>
     */
    public function proyectos(): array
    {
        $meta = $this->metaMargen(self::anio());
        $filas = DB::table('proyectos as pr')->join('estados as e', 'e.id', '=', 'pr.estado_id')->join('parties as p', 'p.id', '=', 'pr.party_id')
            ->leftJoin('cuentas as c', 'c.party_id', '=', 'p.id')->leftJoin('niveles_gobierno as n', 'n.id', '=', 'c.nivel_gobierno_id')
            ->leftJoin('oportunidades as o', 'o.id', '=', 'pr.oportunidad_id')->leftJoin('lineas_solucion as l', 'l.id', '=', 'o.linea_solucion_id')
            ->where('pr.es_interno', false)->orderBy('pr.codigo')
            ->get(['pr.id', 'pr.codigo', 'pr.nombre', 'pr.fecha_inicio', 'e.codigo as estado', 'e.nombre as estado_nombre', 'p.razon_social as cliente', 'n.nombre as nivel', 'l.id as linea_id', 'l.nombre as linea']);

        $lista = [];
        foreach ($filas as $f) {
            $r = app(FinanzasService::class)->resultado((int) $f->id);
            if ($r['vendido'] === null) {
                continue;
            }
            $m = app(MargenDelProyecto::class)->de((int) $f->id, $meta);
            if ($m['estado'] === 'sin_datos') {
                continue;
            }
            $causas = $this->causas((int) $f->id, $m);
            $lista[] = ['id' => (int) $f->id, 'codigo' => (string) $f->codigo, 'nombre' => (string) $f->nombre, 'cliente' => (string) $f->cliente,
                'estado' => $m['estado'], 'estado_nombre' => (string) $f->estado_nombre, 'tipo' => (string) ($f->linea ?? 'Otro'), 'entidad' => (string) ($f->nivel ?? 'Privado'),
                'anio' => $f->fecha_inicio === null ? null : (int) CarbonImmutable::parse($f->fecha_inicio)->year,
                'vendido' => (string) $r['vendido'], 'costo' => (string) $r['costo'], 'margen' => $m,
                'pierde' => $m['final'] !== null && (float) $m['final'] < 0, 'bajo' => $m['final'] !== null && $meta !== null && (float) $m['final'] >= 0 && (float) $m['final'] < (float) $meta,
                'sobre' => $m['final'] !== null && $meta !== null && (float) $m['final'] >= (float) $meta,
                'se_fue' => collect($causas['filas'])->filter(fn (array $c): bool => (float) $c['monto'] > 0)->sortByDesc(fn (array $c): float => (float) $c['monto'])->first()];
        }
        usort($lista, fn (array $a, array $b): int => [(float) ($a['margen']['final'] ?? 0)] <=> [(float) ($b['margen']['final'] ?? 0)]);

        return $lista;
    }

    /**
     * Del margen presupuestado al real (terminado) o al proyectado (en marcha): cada causa con lo que se llevó del
     * margen (positivo) o lo que sumó (negativo, ahorro o adenda). Las causas suman exactamente la diferencia.
     *
     * @param  array<string, mixed>  $m  MargenDelProyecto::de()
     * @return array{presupuestado: string, presupuestado_pct: ?string, final: string, final_pct: ?string, diferencia: string, filas: list<array{nombre: string, monto: string, tipo: string}>}
     */
    public function causas(int $proyectoId, array $m): array
    {
        $d = app(DineroDelProyecto::class)->de($proyectoId);
        $ventaPres = (string) ($d['venta'] ?? '0');
        $presTotal = array_reduce($m['partidas'], fn (string $a, array $p): string => bcadd($a, $p['presupuestado'], 2), '0');
        $margenPres = bcsub($ventaPres, $presTotal, 2);
        $terminado = $m['estado'] === 'terminado';
        $t = $m['terminos'];
        $venta = $terminado ? (string) $t['facturado'] : (string) $t['venta'];
        $margenFinal = $terminado ? (string) $t['margen'] : (string) $t['margen_final'];
        $filas = [];
        $sumaPartidas = '0';
        foreach ($m['partidas'] as $p) {
            $usado = $terminado ? $p['ejecutado'] : bcadd($p['ejecutado'], $p['por_gastar'], 2);
            $sumaPartidas = bcadd($sumaPartidas, $usado, 2);
            $dif = bcsub($usado, $p['presupuestado'], 2);
            if (bccomp($dif, '0', 2) !== 0) {
                $gg = str_contains(mb_strtolower($p['nombre']), 'gastos generales');
                $filas[] = ['nombre' => ($gg ? 'Gastos generales' : $p['codigo'].' '.$p['nombre']), 'monto' => $dif, 'tipo' => bccomp($dif, '0', 2) > 0 ? ($gg ? 'gastos' : 'partida') : 'ahorro'];
            }
        }
        $pen = $terminado ? (string) $t['penalidades'] : (string) $t['penalidades_proyectadas'];
        if (bccomp($pen, '0', 2) !== 0) {
            $filas[] = ['nombre' => $terminado ? 'Penalidad' : 'Penalidad (proyectada)', 'monto' => $pen, 'tipo' => 'penalidad'];
        }
        $adenda = bcsub($venta, $ventaPres, 2);
        if (bccomp($adenda, '0', 2) !== 0) {
            $filas[] = ['nombre' => $terminado ? 'Lo facturado contra la venta presupuestada' : 'Adendas (venta vigente contra la presupuestada)', 'monto' => bcmul($adenda, '-1', 2), 'tipo' => 'adenda'];
        }
        // Lo que queda (costo sin partida, redondeos): para que las causas sumen exacto.
        $resto = bcsub(bcsub($margenPres, $margenFinal, 2), array_reduce($filas, fn (string $a, array $f): string => bcadd($a, $f['monto'], 2), '0'), 2);
        if (bccomp($resto, '0', 2) !== 0) {
            $filas[] = ['nombre' => 'Costo fuera de las partidas', 'monto' => $resto, 'tipo' => bccomp($resto, '0', 2) > 0 ? 'partida' : 'ahorro'];
        }
        usort($filas, fn (array $a, array $b): int => abs((float) $b['monto']) <=> abs((float) $a['monto']));

        return ['presupuestado' => $margenPres, 'presupuestado_pct' => bccomp($ventaPres, '0', 2) > 0 ? bcmul(bcdiv($margenPres, $ventaPres, 6), '100', 1) : null,
            'final' => $margenFinal, 'final_pct' => $m['final'], 'diferencia' => bcsub($margenFinal, $margenPres, 2), 'filas' => $filas, 'venta_pres' => $ventaPres, 'costo_pres' => $presTotal];
    }

    /**
     * Observación 21.13 (MV-190): el detalle de un proyecto en «Margen por proyecto»: las tres cifras (vendido sin IGV,
     * costo a hoy con su avance, costo al cierre), la frase que explica y «Del margen presupuestado al real» en puntos
     * de margen: la primera fila es el margen presupuestado, la última el margen al cierre y en medio cada causa que lo
     * movió, de la que más resta a la que más suma. Los puntos de cada causa son su monto sobre la venta presupuestada;
     * lo que cambia por vender distinto de lo presupuestado (otra base) va en la fila de la venta, así las filas suman
     * exactamente del presupuestado al cierre.
     *
     * @param  array<string, mixed>  $p  una fila de proyectos()
     * @return array<string, mixed>
     */
    public function detalle(array $p): array
    {
        $m = $p['margen'];
        $c = $this->causas((int) $p['id'], $m);
        $terminado = $m['estado'] === 'terminado';
        $t = $m['terminos'];
        $costoHoy = (string) $t['costo'];
        $costoCierre = $terminado ? $costoHoy : bcadd($costoHoy, (string) $t['por_gastar'], 2);
        $base = (string) $c['venta_pres'];
        $pres = $c['presupuestado_pct'] === null ? null : (float) $c['presupuestado_pct'];
        $fin = $c['final_pct'] === null ? null : (float) $c['final_pct'];
        $filas = [];
        foreach ($c['filas'] as $f) {
            $puntos = bccomp($base, '0', 2) > 0 ? -1 * round((float) $f['monto'] / (float) $base * 100, 1) : 0.0;
            $filas[] = ['nombre' => $f['nombre'], 'tipo' => $f['tipo'], 'monto' => $f['monto'], 'puntos' => $puntos,
                'motivo' => match ($f['tipo']) {
                    'partida' => 'gastó de más', 'gastos' => 'gastos generales de más', 'ahorro' => 'gastó de menos', 'penalidad' => 'penalidad', 'adenda' => (float) $f['monto'] < 0 ? 'se vende más que lo presupuestado' : 'se vende menos que lo presupuestado', default => ''
                }];
        }
        // Lo que no cuadra en puntos (la venta cambió de base): a la fila de la venta, o una fila propia.
        if ($pres !== null && $fin !== null) {
            $resto = round($fin - $pres - array_sum(array_column($filas, 'puntos')), 1);
            if (abs($resto) >= 0.1) {
                $i = array_search('adenda', array_column($filas, 'tipo'), true);
                if ($i !== false) {
                    $filas[$i]['puntos'] = round($filas[$i]['puntos'] + $resto, 1);
                } else {
                    $filas[] = ['nombre' => 'Venta distinta de la presupuestada', 'tipo' => 'adenda', 'monto' => '0', 'puntos' => $resto, 'motivo' => 'otra base para el margen'];
                }
            }
        }
        $filas = array_values(array_filter($filas, fn (array $f): bool => abs($f['puntos']) >= 0.05 || bccomp((string) $f['monto'], '0', 2) !== 0));
        usort($filas, fn (array $a, array $b): int => $a['puntos'] <=> $b['puntos']);

        // La frase: cómo va hoy, cómo va a cerrar contra lo presupuestado y en qué se va.
        $hoy = $m['hoy'] === null ? null : (float) $m['hoy'];
        $meta = $this->metaMargen(self::anio());
        $comoVa = $terminado ? 'Cerró' : ($hoy === null ? 'Todavía no hay avance valorizado' : ($hoy < 0 ? 'Hoy pierde' : ($meta !== null && $hoy < (float) $meta ? 'Hoy va bajo la meta' : 'Hoy va bien')));
        $frase = $comoVa;
        if ($pres !== null && $fin !== null) {
            $dif = round($fin - $pres, 1);
            $pt = fn (float $x): string => number_format(abs($x), abs($x) >= 10 ? 0 : 1).' '.(abs($x) === 1.0 ? 'punto' : 'puntos');
            $verbo = $terminado ? '' : ($comoVa === 'Hoy va bien' && $dif < 0 ? ', pero va a cerrar ' : ', y va a cerrar ');
            $frase .= $terminado
                ? ($dif < 0 ? ' '.$pt($dif).' por debajo de lo presupuestado' : ($dif > 0 ? ' '.$pt($dif).' por encima de lo presupuestado' : ' como se presupuestó')).' ('.number_format($pres, 1).' %).'
                : $verbo.($dif < 0 ? $pt($dif).' por debajo de lo presupuestado' : ($dif > 0 ? $pt($dif).' por encima de lo presupuestado' : 'como se presupuestó')).' ('.number_format($pres, 1).' %).';
            $restas = array_filter($filas, fn (array $f): bool => $f['puntos'] < 0);
            if ($restas !== []) {
                $mayor = reset($restas);
                $total = abs(array_sum(array_column($restas, 'puntos')));
                $frase .= ($total > 0 && abs($mayor['puntos']) / $total > 0.6 ? ' Casi todo se va en ' : ' Lo que más se lleva: ').mb_lcfirst(preg_replace('/^[A-Z]{1,4}-?[\d.]+\s+/u', '', $mayor['nombre']) ?? $mayor['nombre']).'.';
            }
        } else {
            $frase .= '.';
        }

        return ['vendido' => (string) $p['vendido'], 'costo_hoy' => $costoHoy, 'costo_cierre' => $costoCierre,
            'avance' => bccomp($costoCierre, '0', 2) > 0 ? round((float) $costoHoy / (float) $costoCierre * 100, 0) : null,
            'presupuestado' => $pres, 'final' => $fin, 'filas' => $filas, 'frase' => $frase, 'frase_tono' => $fin !== null && $fin < 0 ? 'coral' : 'azul',
            'terminado' => $terminado];
    }

    /**
     * Las cifras del año: vendido (contratos firmados en el año, sin IGV), costo real, margen «hoy → al cierre» y
     * cuántos van a perder. El margen del año junta los terminados del año (real) y los que están en marcha.
     *
     * @param  list<array<string, mixed>>  $proyectos
     * @return array<string, mixed>
     */
    public function delAnio(int $anio, array $proyectos): array
    {
        // MV-141: vendido del año = contratos firmados en el año; si todavía no se firma, la fecha de la buena pro de su
        // licitación.
        $contratos = Contrato::query()->whereNotIn('estado', ['anulado'])
            ->whereRaw("EXTRACT(YEAR FROM COALESCE(fecha_firma, (SELECT MAX(l.fecha_resultado) FROM licitaciones l WHERE l.oportunidad_id = contratos.oportunidad_id AND l.estado = 'buena_pro'))) = ?", [$anio])->get();
        $ct = app(ContratosService::class);
        $vendido = $contratos->reduce(fn (string $a, Contrato $c): string => bcadd($a, bcdiv((string) $ct->montoVigente($c), bcadd('1', bcdiv((string) $c->igv_pct, '100', 6), 6), 2), 2), '0');
        // Observación 21.3 (MV-180): un año ya pasado junta solo los proyectos que empezaron en él; los que siguen en marcha
        // cuentan en el año en curso (y en el siguiente, para sus metas).
        $enCurso = $anio >= self::anio();
        $delAnio = array_values(array_filter($proyectos, fn (array $p): bool => ($enCurso && $p['estado'] === 'en_marcha') || $p['anio'] === $anio));
        $hoyM = '0';
        $hoyB = '0';
        $finM = '0';
        $finB = '0';
        $costo = '0';
        foreach ($delAnio as $p) {
            $t = $p['margen']['terminos'];
            $costo = bcadd($costo, $p['costo'], 2);
            if ($p['estado'] === 'terminado') {
                $hoyM = bcadd($hoyM, $t['margen'], 2);
                $hoyB = bcadd($hoyB, $t['facturado'], 2);
                $finM = bcadd($finM, $t['margen'], 2);
                $finB = bcadd($finB, $t['facturado'], 2);
            } else {
                $hoyM = bcadd($hoyM, $t['margen_hoy'], 2);
                $hoyB = bcadd($hoyB, $t['valorizado'], 2);
                $finM = bcadd($finM, $t['margen_final'], 2);
                $finB = bcadd($finB, $t['venta'], 2);
            }
        }
        $pct = fn (string $a, string $b): ?string => bccomp($b, '0', 2) > 0 ? bcmul(bcdiv($a, $b, 6), '100', 1) : null;

        return ['vendido' => $vendido, 'contratos' => $contratos, 'costo' => $costo, 'proyectos' => $delAnio,
            'hoy' => $pct($hoyM, $hoyB), 'final' => $pct($finM, $finB), 'hoy_margen' => $hoyM, 'hoy_base' => $hoyB, 'final_margen' => $finM, 'final_base' => $finB,
            'van_a_perder' => count(array_filter($proyectos, fn (array $p): bool => $p['pierde'] && $p['estado'] === 'en_marcha'))];
    }

    /**
     * Las barras de la vista por grupo: margen al terminar ponderado por la venta de cada proyecto.
     *
     * @param  list<array<string, mixed>>  $proyectos
     * @return list<array{grupo: string, n: int, venta: string, margen: ?string, tono: string}>
     */
    public function porGrupo(array $proyectos, string $campo, ?string $meta): array
    {
        $grupos = [];
        foreach ($proyectos as $p) {
            $g = (string) ($p[$campo] ?? '—');
            $t = $p['margen']['terminos'];
            $base = $p['estado'] === 'terminado' ? $t['facturado'] : $t['venta'];
            $marg = $p['estado'] === 'terminado' ? $t['margen'] : $t['margen_final'];
            $grupos[$g] ??= ['grupo' => $g, 'n' => 0, 'venta' => '0', 'm' => '0'];
            $grupos[$g]['n']++;
            $grupos[$g]['venta'] = bcadd($grupos[$g]['venta'], (string) $base, 2);
            $grupos[$g]['m'] = bcadd($grupos[$g]['m'], (string) $marg, 2);
        }
        $lista = array_map(function (array $g) use ($meta): array {
            $pct = bccomp($g['venta'], '0', 2) > 0 ? bcmul(bcdiv($g['m'], $g['venta'], 6), '100', 1) : null;

            return ['grupo' => $g['grupo'], 'n' => $g['n'], 'venta' => $g['venta'], 'margen' => $pct, 'tono' => MargenDelProyecto::tono($pct, $meta)];
        }, array_values($grupos));
        usort($lista, fn (array $a, array $b): int => $campo === 'anio' ? $b['grupo'] <=> $a['grupo'] : (float) $b['venta'] <=> (float) $a['venta']);

        return $lista;
    }
}
