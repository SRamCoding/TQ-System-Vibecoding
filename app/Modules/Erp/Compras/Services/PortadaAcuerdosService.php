<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Filament\Pages\AcuerdosPrecio;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 24.3 (MV-209): la portada de Acuerdos de precio. Cada acuerdo con su estado, su vigencia en días, cuánto
 * se usó y si ya tiene uno que lo sigue; los filtros con su cantidad; y las cifras de la franja con su «De dónde sale».
 * MV-216: el ahorro de cada acuerdo frente al precio promedio de compra del ítem sin acuerdo (`promedios()`).
 * «Usado» y «comprado» cuentan solo órdenes aprobadas o recibidas (las de `PreciosService::historial`).
 */
final readonly class PortadaAcuerdosService
{
    public const int DIAS_PRONTO = 30;

    public const array COMPRADAS = ['aprobada', 'recibida_parcial', 'recibida'];

    public const array ESTADOS = ['vigente' => 'Vigente', 'vence_pronto' => 'Vence pronto', 'por_empezar' => 'Por empezar', 'vencido' => 'Vencido', 'terminado' => 'Terminado'];

    public const array AVISOS = ['vencen' => 'Vencen en 30 días', 'sin_usar' => 'Sin usar'];

    public const array ORDENES = ['vencen' => 'Vencen primero', 'ahorro' => 'Más ahorro', 'usados' => 'Más usados'];

    /**
     * MV-216: el precio promedio de compra de cada ítem con acuerdo. Es lo pagado entre las unidades en las órdenes de los
     * últimos 12 meses que no usaron un acuerdo; si no hay, el promedio de sus ofertas de esos 12 meses; si tampoco, nada
     * (y no se habla de ahorro).
     *
     * @return array<int, array{precio: string, de: string, n: int}>
     */
    public function promedios(): array
    {
        $desde = CarbonImmutable::parse(Calendario::hoy())->subYear()->toDateString();
        $items = DB::table('acuerdos_precio')->distinct()->pluck('producto_id')->all();
        $ofertas = DB::table('cuadro_precios as x')->join('cuadro_cotizaciones as q', 'q.id', '=', 'x.cotizacion_id')->join('requerimiento_lineas as l', 'l.id', '=', 'x.requerimiento_linea_id')
            ->whereIn('l.producto_id', $items)->where('x.precio_unitario', '>', 0)->whereRaw('coalesce(q.respondida_at, q.created_at) >= ?', [$desde])
            ->groupBy('l.producto_id')->selectRaw('l.producto_id as id, count(*) as n, round(avg(x.precio_unitario), 4) as precio')->get();
        $compras = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->whereIn('l.producto_id', $items)->whereNull('l.acuerdo_precio_id')->whereIn('o.estado', self::COMPRADAS)
            ->whereBetween('o.fecha', [$desde, Calendario::hoy()])->where('l.cantidad', '>', 0)->groupBy('l.producto_id')
            ->selectRaw('l.producto_id as id, count(distinct o.id) as n, round(sum(l.cantidad * l.precio_unitario) / sum(l.cantidad), 4) as precio')->get();
        $r = [];

        foreach (['ofertas' => $ofertas, 'compras' => $compras] as $de => $filas) {
            foreach ($filas as $f) {
                $r[(int) $f->id] = ['precio' => (string) $f->precio, 'de' => $de, 'n' => (int) $f->n];
            }
        }

        return $r;
    }

    /** @return list<array<string, mixed>> */
    public function tarjetas(): array
    {
        $promedios = $this->promedios();
        $ahorros = [];

        foreach ($this->compradas() as $l) {
            if ($l->ahorro !== null) {
                $ahorros[$l->acuerdo_precio_id] = bcadd($ahorros[$l->acuerdo_precio_id] ?? '0', $l->ahorro, 2);
            }
        }

        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $usos = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->whereNotNull('l.acuerdo_precio_id')->whereIn('o.estado', self::COMPRADAS)
            ->groupBy('l.acuerdo_precio_id')->selectRaw('l.acuerdo_precio_id as id, count(distinct o.id) as n, sum(l.subtotal) as monto')->get()->keyBy('id');
        $todos = DB::table('acuerdos_precio as a')->join('parties as p', 'p.id', '=', 'a.proveedor_party_id')->join('productos as pr', 'pr.id', '=', 'a.producto_id')
            ->leftJoin('unidades_medida as u', 'u.id', '=', 'pr.unidad_medida_id')->leftJoin('lineas_solucion as ls', 'ls.id', '=', 'pr.linea_solucion_id')->leftJoin('users as t', 't.id', '=', 'a.terminado_por')
            ->get(['a.*', 'p.razon_social as proveedor', 'pr.codigo', 'pr.descripcion as item', 'u.nombre as unidad', 'ls.id as linea_id', 'ls.nombre as linea', 't.name as termino']);

        return $todos->map(function (object $a) use ($hoy, $usos, $todos, $promedios, $ahorros): array {
            $desde = CarbonImmutable::parse($a->vigente_desde);
            $hasta = CarbonImmutable::parse($a->vigente_hasta);
            $quedan = (int) $hoy->diffInDays($hasta, false);
            $estado = match (true) {
                ! $a->activo => 'terminado',
                $quedan < 0 => 'vencido',
                $desde->gt($hoy) => 'por_empezar',
                $quedan <= self::DIAS_PRONTO => 'vence_pronto',
                default => 'vigente',
            };
            $sigue = $todos->first(fn (object $b): bool => $b->activo && $b->proveedor_party_id === $a->proveedor_party_id && $b->producto_id === $a->producto_id && $b->vigente_desde > $a->vigente_hasta);
            $dias = fn (int $n): string => $n.' '.($n === 1 ? 'día' : 'días');
            $prom = $promedios[$a->producto_id] ?? null;
            $total = max(1, (int) $desde->diffInDays($hasta));

            return [
                'id' => (int) $a->id, 'item' => (string) $a->item, 'codigo' => (string) $a->codigo, 'producto_id' => (int) $a->producto_id, 'proveedor' => (string) $a->proveedor, 'proveedor_id' => (int) $a->proveedor_party_id,
                'precio' => (string) $a->precio, 'unidad' => mb_strtolower((string) ($a->unidad ?? 'unidad')), 'nota' => $a->nota, 'linea_id' => $a->linea_id === null ? null : (int) $a->linea_id, 'linea' => $a->linea,
                'estado' => $estado, 'desde' => $desde, 'hasta' => $hasta, 'quedan' => $quedan,
                'pasado' => (int) max(0, min(100, round($desde->diffInDays($hoy, false) * 100 / $total))),
                'queda' => match ($estado) {
                    'terminado' => 'Terminado'.($a->termino === null ? '' : ' por '.$a->termino).($a->terminado_el === null ? '' : ' el '.CarbonImmutable::parse($a->terminado_el)->format('d/m/Y')).($a->motivo_fin === null ? '' : ' · '.$a->motivo_fin),
                    'vencido' => 'Venció hace '.$dias(-$quedan).($sigue === null ? ': las órdenes nuevas usan el último precio' : ''),
                    'por_empezar' => 'Empieza en '.$dias((int) $hoy->diffInDays($desde)),
                    'vence_pronto' => $quedan === 0 ? 'Vence hoy' : 'Vence en '.$dias($quedan),
                    default => 'Quedan '.$dias($quedan),
                },
                'renovado' => $sigue === null ? null : CarbonImmutable::parse($sigue->vigente_desde)->format('d/m/Y'),
                'usos' => (int) ($usos[$a->id]->n ?? 0), 'monto' => bcadd((string) ($usos[$a->id]->monto ?? '0'), '0', 2),
                'ahorro' => $ahorros[$a->id] ?? '0.00', 'promedio' => $prom,
                'menos' => $prom === null ? null : bcround(bcdiv(bcmul(bcsub($prom['precio'], (string) $a->precio, 4), '100', 4), $prom['precio'], 6), 1),
            ];
        })->all();
    }

    /**
     * Los que pasan los filtros, en su orden, y cada opción con su cantidad (sobre todos los acuerdos).
     *
     * @param  list<array<string, mixed>>  $tarjetas
     * @param  array{estado: string, proveedores: list<string>, lineas: list<string>, avisos: list<string>, buscar: string, orden: string}  $f
     * @return array<string, mixed>
     */
    public function filtrar(array $tarjetas, array $f): array
    {
        $aviso = fn (array $t, string $a): bool => $a === 'vencen' ? $t['estado'] === 'vence_pronto' : $t['usos'] === 0;
        $texto = Str::lower(Str::ascii(trim($f['buscar'])));
        $pasan = array_values(array_filter($tarjetas, fn (array $t): bool => ($f['estado'] === '' || $t['estado'] === $f['estado'])
            && ($f['proveedores'] === [] || in_array((string) $t['proveedor_id'], $f['proveedores'], true))
            && ($f['lineas'] === [] || in_array((string) $t['linea_id'], $f['lineas'], true))
            && ($f['avisos'] === [] || array_filter($f['avisos'], fn (string $a): bool => $aviso($t, $a)) !== [])
            && ($texto === '' || str_contains(Str::lower(Str::ascii($t['item'].' '.$t['codigo'].' '.$t['proveedor'])), $texto))));
        // Vencen primero: los que están corriendo por fecha de fin; luego los por empezar, los vencidos y los terminados.
        $grupo = ['vence_pronto' => 0, 'vigente' => 0, 'por_empezar' => 1, 'vencido' => 2, 'terminado' => 3];
        usort($pasan, fn (array $a, array $b): int => match ($f['orden']) {
            'ahorro' => [(float) $b['ahorro'], (float) $b['menos']] <=> [(float) $a['ahorro'], (float) $a['menos']],
            'usados' => [$b['usos'], (float) $b['monto']] <=> [$a['usos'], (float) $a['monto']],
            default => [$grupo[$a['estado']], $a['estado'] === 'vencido' ? -$a['quedan'] : $a['quedan']] <=> [$grupo[$b['estado']], $b['estado'] === 'vencido' ? -$b['quedan'] : $b['quedan']],
        });
        $n = fn (callable $c): int => count(array_filter($tarjetas, $c));
        $grupos = function (string $id, string $nombre) use ($tarjetas): array {
            $r = [];
            foreach ($tarjetas as $t) {
                if ($t[$id] !== null) {
                    $r[$t[$id]] = ['etiqueta' => $t[$nombre], 'cantidad' => ($r[$t[$id]]['cantidad'] ?? 0) + 1];
                }
            }
            uasort($r, fn (array $a, array $b): int => [$b['cantidad'], $a['etiqueta']] <=> [$a['cantidad'], $b['etiqueta']]);

            return $r;
        };
        $estados = ['' => ['etiqueta' => 'Todos', 'cantidad' => count($tarjetas)]];
        foreach (self::ESTADOS as $k => $e) {
            $c = $n(fn (array $t): bool => $t['estado'] === $k);
            if ($k !== 'por_empezar' || $c > 0) {
                $estados[$k] = ['etiqueta' => $e, 'cantidad' => $c];
            }
        }

        return ['tarjetas' => $pasan, 'estados' => $estados, 'proveedores' => $grupos('proveedor_id', 'proveedor'), 'lineas' => $grupos('linea_id', 'linea'),
            'avisos' => array_combine(array_keys(self::AVISOS), array_map(fn (string $k): array => ['etiqueta' => self::AVISOS[$k], 'cantidad' => $n(fn (array $t): bool => $aviso($t, $k))], array_keys(self::AVISOS)))];
    }

    /**
     * Las líneas de orden compradas este año con un acuerdo, cada una con su ahorro: (promedio de compra − precio pagado) ×
     * cantidad. Sin promedio, sin ahorro (null); si el acuerdo salió más caro, resta.
     *
     * @return list<object>
     */
    public function compradas(): array
    {
        $promedios = $this->promedios();

        return DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->join('acuerdos_precio as a', 'a.id', '=', 'l.acuerdo_precio_id')->join('productos as p', 'p.id', '=', 'a.producto_id')
            ->whereIn('o.estado', self::COMPRADAS)->where('o.fecha', '>=', CarbonImmutable::parse(Calendario::hoy())->startOfYear()->toDateString())->orderByDesc('l.subtotal')
            ->get(['l.cantidad', 'l.precio_unitario', 'l.subtotal', 'l.acuerdo_precio_id', 'a.producto_id', 'p.codigo as item_codigo', 'p.descripcion as item', 'o.id as orden_id', 'o.codigo', 'o.fecha', 'o.proveedor_nombre'])
            ->each(function (object $l) use ($promedios): void {
                $l->promedio = $promedios[$l->producto_id]['precio'] ?? null;
                $l->ahorro = $l->promedio === null ? null : bcround(bcmul(bcsub($l->promedio, (string) $l->precio_unitario, 4), (string) $l->cantidad, 7), 2);
            })->all();
    }

    /**
     * @param  list<array<string, mixed>>  $tarjetas
     * @return array<string, mixed>
     */
    public function resumen(array $tarjetas): array
    {
        $corren = array_filter($tarjetas, fn (array $t): bool => in_array($t['estado'], ['vigente', 'vence_pronto'], true));
        $lineas = $this->compradas();

        return ['vigentes' => count($corren), 'proveedores' => count(array_unique(array_column($corren, 'proveedor_id'))),
            'ahorro' => array_reduce($lineas, fn (string $t, object $l): string => bcadd($t, $l->ahorro ?? '0', 2), '0.00'),
            'comprado' => array_reduce($lineas, fn (string $t, object $l): string => bcadd($t, (string) $l->subtotal, 2), '0.00'), 'ordenes' => count(array_unique(array_map(fn (object $l): int => (int) $l->orden_id, $lineas))),
            'vencen' => count(array_filter($corren, fn (array $t): bool => $t['estado'] === 'vence_pronto')), 'anio' => CarbonImmutable::parse(Calendario::hoy())->year];
    }

    /** @return array<string, mixed>|null */
    public function desglose(string $clave): ?array
    {
        $tarjetas = $this->tarjetas();
        $r = $this->resumen($tarjetas);
        $acuerdos = fn (array $estados): array => array_values(array_map(fn (array $t): array => ['tono' => $t['estado'] === 'vence_pronto' ? 'ambar' : '', 'celdas' => [$t['item'], $t['proveedor'], Desglose::n($t['precio']), $t['hasta']->format('d/m/Y')]],
            array_filter($tarjetas, fn (array $t): bool => in_array($t['estado'], $estados, true))));
        $cab = ['Ítem', 'Proveedor', 'Precio', 'Hasta'];

        $conAhorro = array_values(array_filter($this->compradas(), fn (object $l): bool => $l->ahorro !== null));
        usort($conAhorro, fn (object $a, object $b): int => bccomp($b->ahorro, $a->ahorro, 2));

        $d = match ($clave) {
            'ahorro' => Desglose::de('Ahorrado con acuerdos en '.$r['anio'], 'S/ '.Desglose::n($r['ahorro']))->cuenta('Σ (precio promedio − precio del acuerdo) × cantidad = S/ '.Desglose::n($r['ahorro']))
                ->porque('El precio promedio es lo que se pagó por unidad en los últimos 12 meses en las órdenes de ese ítem sin acuerdo. Si no hubo, el promedio de sus ofertas; si tampoco, esa compra no entra.')
                ->filas(['Ítem', 'Orden', 'Cantidad', 'Promedio', 'Acuerdo', 'Ahorro'], array_map(fn (object $l): array => ['url' => '/ordenes/'.$l->orden_id, 'celdas' => [(string) $l->item_codigo, $l->codigo.' · '.CarbonImmutable::parse($l->fecha)->format('d/m'), Desglose::n($l->cantidad), Desglose::n($l->promedio), Desglose::n($l->precio_unitario), Desglose::n($l->ahorro)]], $conAhorro), ['Total', '', '', '', '', Desglose::n($r['ahorro'])]),
            'vigentes' => Desglose::de('Acuerdos vigentes', (string) $r['vigentes'])->cuenta($r['vigentes'].' acuerdos con '.$r['proveedores'].' proveedores')
                ->porque('Los que hoy se aplican solos al crear una orden: ya empezaron, no vencieron y nadie los terminó.')->filas($cab, $acuerdos(['vence_pronto', 'vigente'])),
            'vencen' => Desglose::de('Vencen en 30 días', (string) $r['vencen'])->cuenta($r['vencen'].' de '.$r['vigentes'].' vigentes')
                ->porque('Los vigentes cuya fecha de fin cae en los próximos 30 días. Si no se renuevan, las órdenes nuevas usan el último precio.')->filas($cab, $acuerdos(['vence_pronto']))->enLista(AcuerdosPrecio::getUrl(['estado' => 'vence_pronto'])),
            'comprado' => Desglose::de('Comprado con acuerdos en '.$r['anio'], 'S/ '.Desglose::n($r['comprado']))->cuenta('Σ líneas de '.$r['ordenes'].' órdenes = S/ '.Desglose::n($r['comprado']))
                ->porque('La suma de las líneas de orden de este año que tomaron el precio de un acuerdo. Solo órdenes aprobadas o recibidas.')
                ->filas(['Ítem', 'Orden', 'Cantidad', 'Precio', 'Total'], array_map(fn (object $l): array => ['url' => '/ordenes/'.$l->orden_id, 'celdas' => [(string) $l->item, $l->codigo.' · '.CarbonImmutable::parse($l->fecha)->format('d/m'), Desglose::n($l->cantidad), Desglose::n($l->precio_unitario), Desglose::n($l->subtotal)]], $this->compradas()), ['Total', '', '', '', Desglose::n($r['comprado'])]),
            default => null,
        };

        return $d?->alcance('montos en soles, sin IGV')->arreglo();
    }
}
