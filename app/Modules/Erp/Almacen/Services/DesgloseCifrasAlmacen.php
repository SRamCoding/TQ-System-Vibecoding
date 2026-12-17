<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Services;

use App\Modules\Erp\Almacen\Filament\Pages\ConteoAlmacen;
use App\Modules\Erp\Almacen\Filament\Pages\FichaItem;
use App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\Pages\VerProyecto;
use App\Modules\Nucleo\Cifras\Desglose;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de la portada del Almacén (valor del stock, reservado para obras,
 * bajo el mínimo, devoluciones de obra del mes, último conteo). Sale del mismo cálculo que la fila de cifras
 * (`AlmacenService::portada`): cómo se calcula en palabras simples y lo que la forma; cada fila abre su ficha.
 */
final readonly class DesgloseCifrasAlmacen
{
    /** @return array<string, mixed>|null */
    public function de(string $clave, ?int $almacenId): ?array
    {
        $s = app(AlmacenService::class);
        $p = $s->portada($almacenId);
        $c = $p['cifras'];
        $nombre = $almacenId === null ? 'todos los almacenes' : collect($s->almacenes())->firstWhere('id', $almacenId)['nombre'] ?? 'el almacén';
        $item = fn (array $i): string => $i['codigo'].' · '.mb_strimwidth((string) $i['descripcion'], 0, 40, '…');
        $url = fn (array $i): string => FichaItem::getUrl(['producto' => $i['id'], 'a' => $almacenId]);
        $cant = fn (string $v, ?string $und): string => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.').' '.($und ?? '');

        return match ($clave) {
            'valor' => $this->porItem('Valor del stock', $c['valor'], $p['items'], 'stock', $item, $url, $cant,
                'Por cada ítem de '.$nombre.', lo que hay (stock) por su costo promedio, y la suma de todo.', $nombre),
            'reservado' => $this->porItem('Reservado para obras', $c['reservado'], $p['items'], 'reservado', $item, $url, $cant,
                'Lo apartado para requerimientos aprobados que aún no sale del almacén, por su costo promedio. Hay '.$c['requerimientos'].' '.($c['requerimientos'] === 1 ? 'requerimiento' : 'requerimientos').' con líneas reservadas (en todos los almacenes).', $nombre),
            'bajo-minimo' => $this->bajoMinimo($p['items'], $item, $url, $cant, $nombre),
            'devoluciones' => $this->devoluciones($s, $c),
            'conteo' => $this->conteo($s, $c),
            default => null,
        };
    }

    /** @param  list<array<string, mixed>>  $items */
    private function porItem(string $titulo, string $total, array $items, string $campo, callable $item, callable $url, callable $cant, string $como, string $nombre): array
    {
        $filas = [];
        foreach ($items as $i) {
            if (bccomp($i[$campo], '0', 3) <= 0) {
                continue;
            }
            $v = $i[$campo === 'stock' ? 'valor' : 'valorReservado'];
            $filas[] = ['v' => (float) $v, 'url' => $url($i), 'accion' => 'Ver ítem',
                'celdas' => [$item($i), $cant($i[$campo], $i['und']), Desglose::n($i['promedio']), Desglose::n(bcadd($v, '0', 2))]];
        }
        usort($filas, fn (array $a, array $b): int => $b['v'] <=> $a['v']);
        $n = count($filas);

        return Desglose::de($titulo, 'S/ '.Desglose::n($total))
            ->cuenta($n.' '.($n === 1 ? 'ítem' : 'ítems').' · Σ ('.($campo === 'stock' ? 'stock' : 'reservado').' × costo promedio) = S/ '.Desglose::n($total))
            ->porque($como)
            ->filas(['Ítem', $campo === 'stock' ? 'Stock' : 'Reservado', 'Costo prom.', 'Valor'], array_map(fn (array $f): array => array_diff_key($f, ['v' => 0]), $filas), ['Total', '', '', 'S/ '.Desglose::n($total)])
            ->alcance(($nombre === 'todos los almacenes' ? '' : 'solo ').$nombre, 'costo promedio ponderado', 'sin IGV')->arreglo();
    }

    /** @param  list<array<string, mixed>>  $items */
    private function bajoMinimo(array $items, callable $item, callable $url, callable $cant, string $nombre): array
    {
        $filas = [];
        foreach (array_filter($items, fn (array $i): bool => $i['bajoMinimo']) as $i) {
            $falta = bcsub((string) $i['minimo'], $i['disponible'], 3);
            $filas[] = ['url' => $url($i), 'accion' => 'Ver ítem', 'tono' => 'coral',
                'celdas' => [$item($i), $cant($i['disponible'], $i['und']), $cant((string) $i['minimo'], $i['und']), $cant($falta, $i['und'])]];
        }
        $n = count($filas);

        return Desglose::de('Bajo el mínimo', $n.' '.($n === 1 ? 'ítem' : 'ítems'))
            ->cuenta($n.' '.($n === 1 ? 'ítem tiene' : 'ítems tienen').' disponible < stock mínimo')
            ->porque('Disponible es lo que hay menos lo reservado para obras y lo dañado. Cuenta los ítems de '.$nombre.' cuyo disponible quedó por debajo del mínimo que se les puso.')
            ->filas(['Ítem', 'Disponible', 'Mínimo', 'Falta'], $filas)
            ->alcance(($nombre === 'todos los almacenes' ? '' : 'solo ').$nombre, 'solo ítems con mínimo definido')->arreglo();
    }

    /** @param  array<string, mixed>  $c */
    private function devoluciones(AlmacenService $s, array $c): array
    {
        $filas = $s->devolucionesDelMes()->join('productos as p', 'p.id', '=', 'd.producto_id')->join('proyectos as y', 'y.id', '=', 'd.proyecto_id')
            ->orderByDesc(DB::raw('d.cantidad * d.costo_unitario'))->get(['d.codigo', 'd.fecha', 'd.cantidad', 'd.costo_unitario', 'd.estado', 'd.proyecto_id', 'p.codigo as item', 'y.codigo as proyecto'])
            ->map(fn (object $d): array => ['url' => VerProyecto::getUrl(['record' => $d->proyecto_id]), 'accion' => 'Ver proyecto',
                'celdas' => [$d->codigo.' · '.$d->item, $d->proyecto, CarbonImmutable::parse($d->fecha)->format('d/m'), ($d->estado === 'danado' ? 'dañado' : 'bueno'), Desglose::n(bcmul((string) $d->cantidad, (string) $d->costo_unitario, 2))]])->all();

        return Desglose::de('Devoluciones de obra este mes', 'S/ '.Desglose::n($c['devoluciones']))
            ->cuenta(count($filas).' devoluciones de '.$c['devolucionesProyectos'].' '.($c['devolucionesProyectos'] === 1 ? 'proyecto' : 'proyectos').' · Σ (cantidad × costo unitario) = S/ '.Desglose::n($c['devoluciones']))
            ->porque('Lo que las obras devolvieron al almacén desde el primero del mes, a su costo. Cada devolución baja el costo del proyecto que la devuelve.')
            ->filas(['Devolución', 'Proyecto', 'Fecha', 'Estado', 'Monto'], $filas, ['Total', '', '', '', 'S/ '.Desglose::n($c['devoluciones'])])
            ->alcance('todos los almacenes', 'desde el 1 del mes')->arreglo();
    }

    /** @param  array<string, mixed>  $c */
    private function conteo(AlmacenService $s, array $c): array
    {
        if ($c['ultimoConteo'] === null) {
            return Desglose::de('Último conteo', '—')->porque('Este almacén todavía no tiene conteos cerrados.')->arreglo();
        }
        $k = $s->conteo($c['ultimoConteo']['id']);
        $url = ConteoAlmacen::getUrl(['conteo' => $k['id']]);
        $filas = [];
        foreach ($k['lineas'] as $l) {
            if ($l['diferencia'] === null || bccomp($l['diferencia'], '0', 3) === 0) {
                continue;
            }
            $filas[] = ['url' => $url, 'accion' => 'Ver conteo', 'tono' => bccomp($l['diferencia'], '0', 3) < 0 ? 'coral' : '', 'v' => abs((float) $l['soles']),
                'celdas' => [$l['codigo'].' · '.mb_strimwidth((string) $l['descripcion'], 0, 36, '…'), Desglose::n($l['sistema'], 0), Desglose::n($l['contado'], 0), Desglose::n($l['soles'])]];
        }
        usort($filas, fn (array $a, array $b): int => $b['v'] <=> $a['v']);

        return Desglose::de('Último conteo · '.$k['codigo'], $k['fecha']->format('d/m/Y'))
            ->cuenta($k['contadas'].' ítems contados · '.count($filas).' con diferencia · Σ (contado − sistema) × costo = S/ '.Desglose::n($c['ultimoConteo']['diferencia']))
            ->porque('El último conteo cerrado de '.$k['almacen'].': lo contado contra lo que decía el sistema; cada diferencia, por su costo, se ajustó en el stock.')
            ->filas(['Ítem', 'Sistema', 'Contado', 'Diferencia S/'], array_map(fn (array $f): array => array_diff_key($f, ['v' => 0]), $filas), ['Ajuste total', '', '', 'S/ '.Desglose::n($c['ultimoConteo']['diferencia'])])
            ->alcance('solo '.$k['almacen'])->arreglo();
    }
}
