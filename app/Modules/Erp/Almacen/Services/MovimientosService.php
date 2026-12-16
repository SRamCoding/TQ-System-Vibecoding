<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Services;

use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 24.9 (MV-215): la bitácora del almacén. Sale de `movimientos_almacen` (el mismo kardex, de todos los ítems y
 * almacenes): qué se movió, de dónde a dónde, con qué documento, quién y por cuánto al costo promedio. Una transferencia,
 * que en el kardex son dos líneas, aquí es una sola. Las reservas no mueven nada y no salen.
 */
final class MovimientosService
{
    /** grupo => [nombre, signo, tono, tipos del kardex] */
    public const array GRUPOS = [
        'recepcion' => ['Recepción', '+', 'verde', ['ingreso']],
        'despacho' => ['Despacho a obra', '−', 'coral', ['salida']],
        'devolucion' => ['Devolución de obra', '+', 'verde', ['devolucion_obra']],
        'transferencia' => ['Transferencia', '⇄', 'gris', ['transferencia_salida', 'transferencia_entrada']],
        'consumo' => ['Consumo en obra', '−', 'coral', ['consumo']],
        'ajuste' => ['Ajuste por conteo', '±', 'ambar', ['ajuste_ingreso', 'ajuste_salida']],
        'proveedor' => ['Devolución al proveedor', '−', 'coral', ['devolucion_proveedor']],
        'venta' => ['Venta de material', '−', 'coral', ['venta']],
        'kit' => ['Armado de kit', '±', 'gris', ['kit_armado', 'kit_componente', 'kit_desarmado', 'kit_componente_vuelve']],
        'postventa' => ['Postventa', '±', 'gris', ['postventa', 'respaldo_prestado', 'respaldo_vuelve']],
    ];

    public const array PERIODOS = ['hoy' => 'Hoy', 'semana' => 'Semana', 'mes' => 'Mes'];

    /** Desde cuándo cuenta el periodo: hoy, el lunes de esta semana o el primero del mes. */
    public static function desde(string $periodo): CarbonImmutable
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        return match ($periodo) {
            'hoy' => $hoy, 'semana' => $hoy->startOfWeek(), default => $hoy->startOfMonth()
        };
    }

    /** @return list<array<string, mixed>> los movimientos del periodo, lo más nuevo arriba */
    public function delPeriodo(string $periodo): array
    {
        $filas = DB::table('movimientos_almacen as m')->join('productos as p', 'p.id', '=', 'm.producto_id')->join('almacenes as a', 'a.id', '=', 'm.almacen_id')
            ->leftJoin('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')->leftJoin('proyectos as y', 'y.id', '=', 'm.proyecto_id')->leftJoin('users as q', 'q.id', '=', 'm.created_by')
            ->leftJoin('partidas_control as pc', 'pc.id', '=', 'm.partida_control_id')
            ->whereBetween('m.fecha', [self::desde($periodo)->toDateString(), Calendario::hoy()])->whereNotIn('m.tipo', ['reserva', 'liberacion'])
            ->orderByDesc('m.fecha')->orderByDesc('m.created_at')->orderByDesc('m.id')
            ->get(['m.*', 'p.codigo', 'p.descripcion', 'p.es_kit', 'u.abreviatura as und', 'a.nombre as almacen', 'a.proyecto_id as obra_id', 'y.codigo as proyecto', 'y.nombre as proyecto_nombre', 'q.name as quien', 'pc.codigo as partida']);
        $entradas = $filas->where('tipo', 'transferencia_entrada')->keyBy(fn (object $m): string => "{$m->documento}-{$m->producto_id}");
        $docs = $this->documentos($filas);
        $conteos = DB::table('conteo_lineas as l')->join('conteos as c', 'c.id', '=', 'l.conteo_id')->whereIn('c.codigo', $filas->whereIn('tipo', ['ajuste_ingreso', 'ajuste_salida'])->pluck('documento')->unique()->all() ?: [''])
            ->get(['c.codigo', 'l.producto_id', 'l.sistema', 'l.contado'])->keyBy(fn (object $l): string => "{$l->codigo}-{$l->producto_id}");
        $salida = [];

        foreach ($filas as $m) {
            if ($m->tipo === 'transferencia_entrada') {
                continue;
            }

            $grupo = $this->grupo($m->tipo);
            $otra = $m->tipo === 'transferencia_salida' ? $entradas->get("{$m->documento}-{$m->producto_id}") : null;
            $entra = in_array($m->tipo, AlmacenService::ENTRADAS, true);
            $doc = $docs[$m->documento] ?? ['texto' => $m->documento, 'url' => null, 'de' => null];
            $creado = CarbonImmutable::parse($m->created_at)->setTimezone('America/Lima');
            $series = $m->series === null ? [] : (array) json_decode((string) $m->series, true);
            $signo = self::GRUPOS[$grupo][1];
            $salida[] = [
                'id' => (int) $m->id, 'fecha' => (string) $m->fecha, 'hora' => $creado->toDateString() === (string) $m->fecha ? $creado->format('H:i') : null, 'grupo' => $grupo, 'nombre' => self::GRUPOS[$grupo][0], 'tono' => self::GRUPOS[$grupo][2],
                'signo' => $grupo === 'kit' || $grupo === 'postventa' ? ($entra ? '+' : '−') : $signo, 'codigo' => $m->codigo, 'producto_id' => (int) $m->producto_id, 'item' => $m->descripcion, 'und' => $m->es_kit ? 'kit' : $m->und,
                'ruta' => $this->ruta($m, $otra, $doc, $conteos->get("{$m->documento}-{$m->producto_id}")), 'cantidad' => (string) $m->cantidad, 'mas' => $grupo === 'transferencia' ? '' : ($entra ? '+' : '−'),
                'doc' => trim($doc['texto'].($m->referencia !== null && str_starts_with((string) $m->referencia, 'Guía') ? ' · '.mb_strtolower(mb_substr((string) $m->referencia, 0, 1)).mb_substr((string) $m->referencia, 1) : '')), 'url' => $doc['url'],
                'documento' => (string) $m->documento, 'quien' => (string) $m->quien, 'quien_id' => (int) $m->created_by, 'valor' => bcadd(bcmul((string) $m->cantidad, (string) $m->costo_unitario, 4), '0.005', 2),
                'almacenes' => array_values(array_unique(array_filter([(int) $m->almacen_id, $otra === null ? null : (int) $otra->almacen_id]))), 'almacen_id' => (int) $m->almacen_id,
                'proyectos' => array_values(array_unique(array_map('intval', array_filter([$m->proyecto_id, $m->obra_id, $otra?->obra_id])))), 'proyecto_id' => $m->proyecto_id === null ? null : (int) $m->proyecto_id, 'proyecto' => $m->proyecto,
                'entra' => $entra, 'series' => $series, 'motivo' => $m->motivo, 'inicial' => $m->documento === 'Inventario inicial',
                'buscable' => mb_strtolower(implode(' ', [$m->codigo, $m->descripcion, $m->documento, $m->referencia, $doc['de'], $m->proyecto, ...$series])),
            ];
        }

        return $salida;
    }

    private function grupo(string $tipo): string
    {
        foreach (self::GRUPOS as $clave => $g) {
            if (in_array($tipo, $g[3], true)) {
                return $clave;
            }
        }

        return 'postventa';
    }

    /** De dónde a dónde, en palabras. */
    private function ruta(object $m, ?object $otra, array $doc, ?object $conteo): string
    {
        $alm = Str::limit((string) $m->almacen, 46);
        $obra = $m->proyecto === null ? 'una obra' : 'obra '.$m->proyecto.' · '.Str::limit((string) $m->proyecto_nombre, 34);
        $n = fn (mixed $v): string => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');

        return match ($m->tipo) {
            'ingreso' => $m->documento === 'Inventario inicial' ? "Con lo que empezó · {$alm}" : ($doc['de'] ?? 'Proveedor')." → {$alm}",
            'salida' => "{$alm} → {$obra}",
            'devolucion_obra' => Str::ucfirst($obra)." → {$alm}".($m->motivo ? ' · '.mb_strtolower(mb_substr((string) $m->motivo, 0, 1)).mb_substr((string) $m->motivo, 1) : ''),
            'transferencia_salida' => "{$alm} → ".($otra === null ? 'otro almacén' : Str::limit((string) $otra->almacen, 46)),
            'consumo' => "{$alm} → instalado".($m->partida ? " · {$m->partida}" : ''),
            'ajuste_ingreso', 'ajuste_salida' => $alm.($conteo === null ? '' : " · contado {$n($conteo->contado)}, el sistema decía {$n($conteo->sistema)}"),
            'kit_armado' => "{$alm} · kit armado con sus piezas", 'kit_componente' => "{$alm} → dentro de un kit",
            'kit_desarmado' => "{$alm} · kit desarmado", 'kit_componente_vuelve' => "De un kit desarmado → {$alm}",
            'devolucion_proveedor' => "{$alm} → ".($doc['de'] ?? 'proveedor').($m->motivo ? ' · '.Str::limit((string) $m->motivo, 40) : ''),
            'venta' => "{$alm} → cliente ".$m->referencia,
            'respaldo_prestado' => "{$alm} → prestado a un cliente", 'respaldo_vuelve' => "Cliente → {$alm}", default => "{$alm} → servicio de postventa",
        };
    }

    /**
     * El documento de cada movimiento con su enlace: la orden, el requerimiento, el conteo, el ticket o la obra.
     *
     * @param  Collection<int, object>  $filas
     * @return array<string, array{texto: string, url: ?string, de: ?string}>
     */
    private function documentos(Collection $filas): array
    {
        $codigos = $filas->pluck('documento')->unique()->values();
        $limpio = fn (string $d): string => Str::after($d, 'Despacho ');
        $ordenes = DB::table('ordenes')->whereIn('codigo', $codigos->merge($filas->pluck('referencia')->filter())->all() ?: [''])->get(['id', 'codigo', 'proveedor_nombre'])->keyBy('codigo');
        $reqs = DB::table('requerimientos')->whereIn('codigo', $codigos->map($limpio)->all() ?: [''])->pluck('id', 'codigo');
        $conteos = DB::table('conteos')->whereIn('codigo', $codigos->all() ?: [''])->get(['id', 'codigo', 'fecha'])->keyBy('codigo');
        $tickets = DB::table('tickets_postventa')->whereIn('codigo', $codigos->all() ?: [''])->pluck('id', 'codigo');
        $salida = [];

        foreach ($filas as $m) {
            $d = (string) $m->documento;
            $orden = $ordenes[$d] ?? ($m->tipo === 'devolucion_proveedor' ? ($ordenes[$m->referencia] ?? null) : null);
            $salida[$d] ??= match (true) {
                $orden !== null => ['texto' => $d === $orden->codigo ? $d : "{$d} · {$orden->codigo}", 'url' => "/ordenes/{$orden->id}", 'de' => $orden->proveedor_nombre],
                isset($reqs[$limpio($d)]) => ['texto' => $limpio($d), 'url' => '/requerimientos/'.$reqs[$limpio($d)], 'de' => null],
                isset($conteos[$d]) => ['texto' => 'Conteo del '.CarbonImmutable::parse($conteos[$d]->fecha)->format('d/m').' · '.$d, 'url' => '/almacen/conteo/'.$conteos[$d]->id, 'de' => null],
                isset($tickets[$d]) => ['texto' => "Ticket {$d}", 'url' => '/postventa/ticket/'.$tickets[$d], 'de' => null],
                $m->tipo === 'devolucion_obra' => ['texto' => "Devolución {$d}", 'url' => "/proyectos/{$m->proyecto_id}", 'de' => null],
                $m->tipo === 'consumo' => ['texto' => "Consumo {$d}", 'url' => "/proyectos/{$m->proyecto_id}", 'de' => null],
                str_starts_with($m->tipo, 'transferencia') => ['texto' => "Transferencia {$d}", 'url' => null, 'de' => null],
                $m->tipo === 'venta' => ['texto' => "Venta {$d}", 'url' => null, 'de' => $m->referencia],
                str_starts_with($m->tipo, 'kit') => ['texto' => "Kit {$d}", 'url' => null, 'de' => null],
                default => ['texto' => $d, 'url' => null, 'de' => null],
            };
        }

        return $salida;
    }

    /**
     * La franja: lo que entró por recepciones, lo que salió a obras (despachos y consumos: lo que ya es costo del proyecto;
     * mandar material al almacén de la obra es una transferencia y no cuenta), lo que volvió y los ajustes por conteo.
     *
     * @param  list<array<string, mixed>>  $filas
     * @return array<string, mixed>
     */
    public function franja(array $filas): array
    {
        $de = fn (string ...$g): array => array_values(array_filter($filas, fn (array $f): bool => in_array($f['grupo'], $g, true) && ! $f['inicial']));
        $suma = fn (array $l): string => array_reduce($l, fn (string $t, array $f): string => bcadd($t, $f['valor'], 2), '0.00');
        $docs = fn (array $l): int => count(array_unique(array_map(fn (array $f): string => $f['doc'].$f['fecha'], $l)));
        $proyectos = fn (array $l): int => count(array_unique(array_filter(array_column($l, 'proyecto_id'))));
        [$entro, $salio, $volvio, $ajustes] = [$de('recepcion'), $de('despacho', 'consumo'), $de('devolucion'), $de('ajuste')];

        return ['entro' => ['filas' => $entro, 'monto' => $suma($entro), 'docs' => $docs($entro)],
            'salio' => ['filas' => $salio, 'monto' => $suma($salio), 'docs' => $docs($salio), 'proyectos' => $proyectos($salio)],
            'volvio' => ['filas' => $volvio, 'monto' => $suma($volvio), 'proyectos' => $proyectos($volvio)],
            'ajustes' => ['filas' => $ajustes, 'docs' => $docs($ajustes), 'monto' => array_reduce($ajustes, fn (string $t, array $f): string => $f['entra'] ? bcadd($t, $f['valor'], 2) : bcsub($t, $f['valor'], 2), '0.00')]];
    }

    /** «De dónde sale» de cada cifra de la franja. */
    public function desglose(string $clave, array $filas, string $alcance): ?array
    {
        $titulos = ['entro' => ['Entró', 'Todo lo que se recibió de un proveedor contra su orden, al precio de la orden. No cuenta el inventario con que empezó el almacén.'],
            'salio' => ['Salió a obras', 'Lo despachado desde el Almacén Central y lo consumido en el almacén de cada obra, al costo promedio: es lo que ya pasó al costo del proyecto. Mandar material al almacén de una obra es una transferencia y no cuenta aquí.'],
            'volvio' => ['Volvió de obras', 'Lo que sobró y volvió, al mismo costo con que salió; baja el costo de ese proyecto.'],
            'ajustes' => ['Ajustes por conteo', 'Lo que sobró menos lo que faltó al contar, al costo promedio.']];

        if (! isset($titulos[$clave])) {
            return null;
        }

        $f = $this->franja($filas)[$clave];
        $n = count($f['filas']);

        return Desglose::de($titulos[$clave][0], 'S/ '.Desglose::n($f['monto']))->cuenta($n.' '.($n === 1 ? 'movimiento' : 'movimientos').' · Σ (cantidad × costo) = S/ '.Desglose::n($f['monto']))->porque($titulos[$clave][1])
            ->filas(['Documento', 'Ítem', 'Fecha', 'Cantidad', 'Valor'], array_map(fn (array $m): array => ['url' => $m['url'] ?? '/almacen/item/'.$m['producto_id'], 'accion' => 'Abrir',
                'celdas' => [$m['doc'], $m['codigo'], CarbonImmutable::parse($m['fecha'])->format('d/m'), $m['mas'].rtrim(rtrim($m['cantidad'], '0'), '.').' '.$m['und'], ($clave === 'ajustes' && ! $m['entra'] ? '−' : '').Desglose::n($m['valor'])]], $f['filas']),
                ['Total', '', '', '', 'S/ '.Desglose::n($f['monto'])])->alcance($alcance, 'al costo del kardex', 'sin IGV')->arreglo();
    }
}
