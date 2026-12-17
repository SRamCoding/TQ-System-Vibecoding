<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Services;

use App\Modules\Erp\Almacen\Models\ConsumoObra;
use App\Modules\Erp\Almacen\Models\DevolucionObra;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Presupuestos\Services\DineroDelProyecto;
use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Services\NumeracionService;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.1 (ficha t3-compras, MV-108): el almacén. Todo movimiento pasa por `aplicar()`, que actualiza el stock
 * del almacén (cantidad y costo promedio ponderado en cada entrada) y deja la línea del kardex con su saldo y su
 * promedio. No hay ingreso sin orden (lo hace Compras al recibir). El costo pasa al proyecto al despachar desde el
 * central o al consumir en una obra; la devolución de obra lo saca de la misma partida, al costo con que salió.
 */
final class AlmacenService
{
    public const string PERMISO_VER = 'erp.compras.ver';

    /** Un permiso por movimiento (observación 10.1). */
    public const array PERMISOS = [
        'almacen.devolucion-obra' => 'Registrar devoluciones de obra',
        'almacen.transferir' => 'Transferir entre almacenes',
        'almacen.consumir' => 'Consumir material en obra',
        'almacen.contar' => 'Hacer conteos físicos',
        'almacen.aprobar-ajuste' => 'Aprobar ajustes de inventario grandes',
        'almacen.kits' => 'Armar y desarmar kits',
        'almacen.devolver-proveedor' => 'Devolver al proveedor',
        'almacen.vender' => 'Vender material',
        'almacen.crear-almacen' => 'Crear almacenes de obra',
        'almacen.stock-minimo' => 'Cambiar el stock mínimo y máximo',
    ];

    /** Parámetro: el ajuste de un conteo que pasa este monto lo aprueba alguien con permiso. */
    public const string PARAMETRO_APROBACION = 'almacen.ajuste_con_aprobacion';

    /** Lo que entra (suma a la cantidad) y lo que sale. Reserva y liberación no mueven la cantidad (no van al kardex). */
    public const array ENTRADAS = ['ingreso', 'devolucion_obra', 'transferencia_entrada', 'ajuste_ingreso', 'kit_armado', 'kit_componente_vuelve', 'respaldo_vuelve'];

    public const array SALIDAS = ['salida', 'consumo', 'transferencia_salida', 'ajuste_salida', 'kit_componente', 'kit_desarmado', 'devolucion_proveedor', 'venta', 'postventa', 'respaldo_prestado'];

    public const array NOMBRES = [
        'ingreso' => 'Ingreso por orden', 'salida' => 'Despacho a obra', 'consumo' => 'Consumo en obra', 'devolucion_obra' => 'Devolución de obra',
        'transferencia_salida' => 'Transferencia (sale)', 'transferencia_entrada' => 'Transferencia (entra)', 'ajuste_ingreso' => 'Ajuste por inventario (+)',
        'ajuste_salida' => 'Ajuste por inventario (−)', 'kit_armado' => 'Kit armado', 'kit_componente' => 'Componente a un kit', 'kit_desarmado' => 'Kit desarmado',
        'kit_componente_vuelve' => 'Componente de un kit desarmado', 'devolucion_proveedor' => 'Devolución al proveedor', 'venta' => 'Venta de material',
        'postventa' => 'Usado en postventa', 'respaldo_prestado' => 'Equipo de respaldo prestado', 'respaldo_vuelve' => 'Equipo de respaldo devuelto',
    ];

    public function central(): int
    {
        return (int) DB::table('almacenes')->where('tipo', 'central')->value('id');
    }

    /** MV-229: cuántos productos hay, con o sin stock (la cifra de la pestaña «Productos»): los activos y los que aún tienen stock. */
    public function cuantosProductos(): int
    {
        return (int) DB::table('productos as p')->where(fn ($q) => $q->where('p.es_activo', true)->orWhereExists(fn ($s) => $s->from('stock')->whereColumn('producto_id', 'p.id')->where('cantidad', '>', 0)))->count();
    }

    /**
     * Los almacenes con el valor de su stock.
     *
     * @return list<array{id: int, nombre: string, tipo: string, proyectoId: ?int, valor: string}>
     */
    public function almacenes(): array
    {
        $items = DB::table('stock')->where('cantidad', '>', 0)->groupBy('almacen_id')->selectRaw('almacen_id, count(*) AS n')->pluck('n', 'almacen_id');
        $valores = DB::table('stock')->groupBy('almacen_id')->selectRaw('almacen_id, COALESCE(SUM(cantidad * costo_promedio), 0) AS v')->pluck('v', 'almacen_id');

        return DB::table('almacenes')->orderByRaw("tipo <> 'central'")->orderBy('id')->get()
            ->map(fn (object $a): array => ['id' => (int) $a->id, 'items' => (int) ($items[$a->id] ?? 0), 'nombre' => $a->nombre, 'tipo' => $a->tipo, 'proyectoId' => $a->proyecto_id === null ? null : (int) $a->proyecto_id,
                'valor' => bcadd((string) ($valores[$a->id] ?? '0'), '0', 2)])->all();
    }

    /** Un almacén de obra para un proyecto en ejecución (uno por proyecto). */
    public function crearAlmacenObra(int $proyectoId): int
    {
        $existe = DB::table('almacenes')->where('proyecto_id', $proyectoId)->value('id');

        if ($existe !== null) {
            return (int) $existe;
        }

        $p = DB::table('proyectos')->where('id', $proyectoId)->first(['codigo', 'nombre']) ?? throw new RuntimeException('Ese proyecto no existe.');

        return (int) DB::table('almacenes')->insertGetId(['codigo' => 'OB-'.substr($p->codigo, -7), 'nombre' => 'Obra · '.mb_substr($p->nombre, 0, 100), 'tipo' => 'obra',
            'proyecto_id' => $proyectoId, 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * El corazón del kardex: mueve la cantidad del almacén y deja la línea con su saldo y su costo promedio. En una
     * entrada, el promedio se pondera con `$costo`; en una salida, sale al promedio vigente (lo devuelve).
     *
     * @param  array<string, mixed>  $extras  partida_control_id, referencia, motivo, series
     */
    public function aplicar(int $almacenId, int $productoId, string $tipo, string $cantidad, ?string $costo, string $documento, ?int $proyectoId, CarbonImmutable $fecha, array $extras = [], string $danado = '0'): string
    {
        if (bccomp($cantidad, '0', 3) <= 0) {
            throw new RuntimeException('La cantidad va mayor que cero.');
        }

        $s = DB::table('stock')->where('almacen_id', $almacenId)->where('producto_id', $productoId)->lockForUpdate()->first();
        $actual = (string) ($s->cantidad ?? '0');
        $promedio = (string) ($s->costo_promedio ?? '0');
        $entra = in_array($tipo, self::ENTRADAS, true);

        if ($entra) {
            $costo ??= $promedio;
            $nueva = bcadd($actual, $cantidad, 3);
            $promedio = bccomp($actual, '0', 3) <= 0 ? $costo : bcdiv(bcadd(bcmul($actual, $promedio, 6), bcmul($cantidad, $costo, 6), 6), $nueva, 4);
        } else {
            $disponible = bcsub(bcsub($actual, (string) ($s->reservado ?? '0'), 3), (string) ($s->danado ?? '0'), 3);
            $usaReservado = $tipo === 'salida';

            if (bccomp($usaReservado ? $actual : $disponible, $cantidad, 3) < 0) {
                $nombre = (string) DB::table('productos')->where('id', $productoId)->value('descripcion');

                throw new RuntimeException("No alcanza el stock de {$nombre}: hay ".rtrim(rtrim($usaReservado ? $actual : $disponible, '0'), '.').' disponible.');
            }

            $costo = $promedio;
            $nueva = bcsub($actual, $cantidad, 3);
        }

        DB::table('stock')->updateOrInsert(['almacen_id' => $almacenId, 'producto_id' => $productoId], [
            'cantidad' => $nueva, 'costo_promedio' => $promedio, 'danado' => bcadd((string) ($s->danado ?? '0'), $danado, 3), 'updated_at' => now(), 'created_at' => $s?->created_at ?? now(),
        ]);
        DB::table('movimientos_almacen')->insert([
            'almacen_id' => $almacenId, 'producto_id' => $productoId, 'tipo' => $tipo, 'cantidad' => $cantidad, 'costo_unitario' => $costo, 'documento' => mb_substr($documento, 0, 60),
            'proyecto_id' => $proyectoId, 'fecha' => $fecha->toDateString(), 'saldo' => $nueva, 'costo_promedio' => $promedio,
            'partida_control_id' => $extras['partida_control_id'] ?? null, 'referencia' => $extras['referencia'] ?? null, 'motivo' => $extras['motivo'] ?? null,
            'series' => isset($extras['series']) && $extras['series'] !== [] ? json_encode(array_values($extras['series'])) : null,
            'created_by' => auth()->id() ?? 1, 'created_at' => now(),
        ]);

        // Observación 10.2: si el Almacén Central quedó bajo el mínimo, se arma solo el requerimiento de reposición.
        if (! $entra && $almacenId === $this->central()) {
            app(AbastecerService::class)->reponer($productoId);
        }

        return $costo;
    }

    /**
     * La portada de un almacén (o de todos juntos, con null; MV-229): sus cifras y sus ítems.
     *
     * @return array{cifras: array<string, mixed>, items: list<array<string, mixed>>}
     */
    public function portada(?int $almacenId): array
    {
        return $almacenId !== null ? $this->cifras($this->itemsDeAlmacen($almacenId), $almacenId)
            : $this->cifras($this->juntar(DB::table('almacenes')->orderBy('id')->pluck('id')->map(fn ($id): array => $this->itemsDeAlmacen((int) $id))->all()), null);
    }

    /**
     * Los ítems de varios almacenes, uno por producto: se suma lo que hay, el costo promedio es el de todo y un aviso vale si lo
     * tiene en alguno.
     *
     * @param  list<list<array<string, mixed>>>  $porAlmacen
     * @return list<array<string, mixed>>
     */
    private function juntar(array $porAlmacen): array
    {
        $todos = [];

        foreach (array_merge(...$porAlmacen) as $i) {
            if (! isset($todos[$i['id']])) {
                $todos[$i['id']] = $i;

                continue;
            }

            $t = $todos[$i['id']];

            foreach (['stock', 'reservado', 'danado', 'disponible'] as $c) {
                $t[$c] = bcadd($t[$c], $i[$c], 3);
            }

            foreach (['valor', 'valorReservado'] as $c) {
                $t[$c] = bcadd($t[$c], $i[$c], 4);
            }

            $t['promedio'] = bccomp($t['stock'], '0', 3) > 0 ? bcdiv($t['valor'], $t['stock'], 4) : $t['promedio'];
            $t['minimo'] ??= $i['minimo'];
            $t['bajoMinimo'] = $t['bajoMinimo'] || $i['bajoMinimo'];
            $t['contarEsteMes'] = $t['contarEsteMes'] || $i['contarEsteMes'];
            $t['series'] += $i['series'];
            $todos[$i['id']] = $t;
        }

        return array_values($todos);
    }

    /** @return list<array<string, mixed>> */
    private function itemsDeAlmacen(int $almacenId): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $contados = DB::table('conteo_lineas as l')->join('conteos as c', 'c.id', '=', 'l.conteo_id')->where('c.almacen_id', $almacenId)->where('c.estado', 'cerrado')
            ->where('c.fecha', '>=', $hoy->subDays(90)->toDateString())->whereNotNull('l.contado')->pluck('l.producto_id')->flip();
        $series = DB::table('series')->where('almacen_id', $almacenId)->whereIn('estado', ['en_almacen', 'danada'])->groupBy('producto_id')->selectRaw('producto_id, count(*) as n')->pluck('n', 'producto_id');
        $kits = DB::table('kit_componentes')->groupBy('kit_producto_id')->selectRaw('kit_producto_id, count(*) as n')->pluck('n', 'kit_producto_id');

        return DB::table('stock as s')->join('productos as p', 'p.id', '=', 's.producto_id')->leftJoin('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')->leftJoin('lineas_solucion as ls', 'ls.id', '=', 'p.linea_solucion_id')
            ->where('s.almacen_id', $almacenId)->where(fn ($q) => $q->where('s.cantidad', '>', 0)->orWhereNotNull('s.stock_minimo'))->orderBy('p.codigo')
            ->get(['s.id', 's.producto_id', 'p.codigo', 'p.descripcion', 'p.requiere_serie', 'p.es_kit', 'p.linea_solucion_id', 'ls.nombre as linea', 'u.abreviatura as und', 's.cantidad', 's.reservado', 's.danado', 's.costo_promedio', 's.stock_minimo', 's.stock_maximo'])
            ->map(function (object $r) use ($contados, $series, $kits): array {
                $disponible = bcsub(bcsub((string) $r->cantidad, (string) $r->reservado, 3), (string) $r->danado, 3);

                return [
                    'id' => (int) $r->producto_id, 'codigo' => $r->codigo, 'descripcion' => $r->descripcion, 'und' => $r->es_kit ? 'kit' : $r->und, 'lineaId' => (int) $r->linea_solucion_id, 'linea' => (string) $r->linea,
                    'stock' => (string) $r->cantidad, 'reservado' => (string) $r->reservado, 'danado' => (string) $r->danado, 'disponible' => $disponible,
                    'promedio' => (string) $r->costo_promedio, 'minimo' => $r->stock_minimo === null ? null : (string) $r->stock_minimo, 'maximo' => $r->stock_maximo === null ? null : (string) $r->stock_maximo,
                    'valor' => bcmul((string) $r->cantidad, (string) $r->costo_promedio, 4), 'valorReservado' => bcmul((string) $r->reservado, (string) $r->costo_promedio, 4),
                    'bajoMinimo' => $r->stock_minimo !== null && bccomp($disponible, (string) $r->stock_minimo, 3) < 0,
                    'contarEsteMes' => ! isset($contados[$r->producto_id]) && bccomp((string) $r->cantidad, '0', 3) > 0,
                    'conSerie' => (bool) $r->requiere_serie, 'series' => (int) ($series[$r->producto_id] ?? 0), 'esKit' => (bool) $r->es_kit, 'componentes' => (int) ($kits[$r->producto_id] ?? 0),
                ];
            })->values()->all();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{cifras: array<string, mixed>, items: list<array<string, mixed>>}
     */
    private function cifras(array $items, ?int $almacenId): array
    {
        $valor = array_reduce($items, fn (string $t, array $i): string => bcadd($t, $i['valor'], 4), '0');
        $reservado = array_reduce($items, fn (string $t, array $i): string => bcadd($t, $i['valorReservado'], 4), '0');
        $devoluciones = $this->devolucionesDelMes();
        $ultimo = DB::table('conteos')->when($almacenId !== null, fn ($q) => $q->where('almacen_id', $almacenId))->where('estado', 'cerrado')->orderByDesc('fecha')->first(['id', 'fecha', 'ajuste_total']);

        return ['cifras' => [
            'valor' => bcadd($valor, '0', 2), 'reservado' => bcadd($reservado, '0', 2),
            'requerimientos' => (int) DB::table('requerimiento_lineas')->where('estado', 'reservada')->distinct()->count('requerimiento_id'),
            // MV-214: de los que están bajo el mínimo, cuántos ya tienen su reposición pedida.
            'enCamino' => (int) DB::table('requerimiento_lineas as l')->join('requerimientos as r', 'r.id', '=', 'l.requerimiento_id')->where('r.origen', 'reposicion')->whereIn('r.estado', ['borrador', 'por_aprobar', 'aprobado'])
                ->whereIn('l.producto_id', array_column(array_filter($items, fn (array $i): bool => $i['bajoMinimo']), 'id') ?: [0])->distinct()->count('l.producto_id'),
            'bajoMinimo' => count(array_filter($items, fn (array $i): bool => $i['bajoMinimo'])),
            'devoluciones' => bcadd((string) ((clone $devoluciones)->selectRaw('COALESCE(SUM(cantidad * costo_unitario), 0) AS v')->value('v')), '0', 2),
            'devolucionesProyectos' => (int) (clone $devoluciones)->distinct()->count('proyecto_id'),
            'ultimoConteo' => $ultimo === null ? null : ['id' => (int) $ultimo->id, 'fecha' => CarbonImmutable::parse($ultimo->fecha), 'diferencia' => (string) $ultimo->ajuste_total],
        ], 'items' => $items];
    }

    /** Observación 19.3: las devoluciones de obra del mes (la cifra de la portada y su «De dónde sale»). */
    public function devolucionesDelMes(): Builder
    {
        return DB::table('devoluciones_obra as d')->where('d.fecha', '>=', CarbonImmutable::parse(Calendario::hoy())->startOfMonth()->toDateString());
    }

    /**
     * El kardex de un ítem (en un almacén o en todos): fecha, tipo, documento, entrada, salida, saldo y costo promedio.
     *
     * @return list<array<string, mixed>>
     */
    public function kardex(int $productoId, ?int $almacenId = null): array
    {
        $almacenes = DB::table('almacenes')->pluck('nombre', 'id');

        return DB::table('movimientos_almacen')->where('producto_id', $productoId)->when($almacenId !== null, fn ($q) => $q->where('almacen_id', $almacenId))
            ->whereNotIn('tipo', ['reserva', 'liberacion'])->orderBy('fecha')->orderBy('id')->get()
            ->map(fn (object $m): array => [
                'fecha' => CarbonImmutable::parse($m->fecha)->format('d/m/Y'), 'tipo' => self::NOMBRES[$m->tipo] ?? $m->tipo, 'documento' => $m->documento, 'referencia' => $m->referencia,
                'almacen' => $almacenes[$m->almacen_id] ?? '—', 'entrada' => in_array($m->tipo, self::ENTRADAS, true) ? (string) $m->cantidad : null,
                'salida' => in_array($m->tipo, self::SALIDAS, true) ? (string) $m->cantidad : null, 'costo' => (string) $m->costo_unitario,
                'saldo' => $m->saldo === null ? null : (string) $m->saldo, 'promedio' => $m->costo_promedio === null ? null : (string) $m->costo_promedio,
                'motivo' => $m->motivo, 'series' => $m->series === null ? [] : (array) json_decode($m->series, true),
            ])->values()->all();
    }

    /** Stock mínimo y máximo de un ítem en un almacén (vacío: sin mínimo). */
    public function limites(int $almacenId, int $productoId, ?string $minimo, ?string $maximo): void
    {
        DB::table('stock')->updateOrInsert(['almacen_id' => $almacenId, 'producto_id' => $productoId],
            ['stock_minimo' => $minimo === null || $minimo === '' ? null : $minimo, 'stock_maximo' => $maximo === null || $maximo === '' ? null : $maximo, 'updated_at' => now()]);

        if ($almacenId === $this->central()) {
            app(AbastecerService::class)->reponer($productoId);
        }
    }

    /** Las series de un ítem que están en un almacén (para elegir al despachar, transferir, devolver o vender). */
    public function seriesEn(int $almacenId, int $productoId, bool $conDanadas = false): array
    {
        return DB::table('series')->where('almacen_id', $almacenId)->where('producto_id', $productoId)
            ->whereIn('estado', $conDanadas ? ['en_almacen', 'danada'] : ['en_almacen'])->orderBy('serie')->pluck('serie')->all();
    }

    /** Las series instaladas o despachadas a un proyecto (para devolverlas desde la obra). */
    public function seriesDelProyecto(int $proyectoId, int $productoId): array
    {
        return DB::table('series')->where('proyecto_id', $proyectoId)->where('producto_id', $productoId)->whereIn('estado', ['despachada', 'instalada'])->orderBy('serie')->pluck('serie')->all();
    }

    /**
     * Los ítems con serie piden la serie de cada unidad, de las que hay en ese lugar. El stock de antes de llevar series
     * (sin ninguna registrada en ese lugar) no las pide.
     *
     * @param  list<string>  $series
     * @param  list<string>  $disponibles
     */
    private function validarSeries(int $productoId, string $cantidad, array $series, array $disponibles): void
    {
        if (! DB::table('productos')->where('id', $productoId)->value('requiere_serie') || ($disponibles === [] && $series === [])) {
            return;
        }

        if (count(array_unique($series)) !== (int) $cantidad) {
            throw new RuntimeException('Este ítem va con serie: elige la serie de cada unidad ('.(int) $cantidad.').');
        }

        $ajenas = array_diff($series, $disponibles);

        if ($ajenas !== []) {
            throw new RuntimeException('La serie '.implode(', ', $ajenas).' no está en ese lugar.');
        }
    }

    /**
     * Lo que salió a una obra y de dónde (despachos del central y consumos de su almacén), con lo ya devuelto, para
     * devolver al mismo costo y a la misma partida. Lo más reciente primero.
     *
     * @return list<array{origen: object, costo: string, partida: ?int, cantidad: string}>
     */
    private function origenesEnObra(int $proyectoId, int $productoId): array
    {
        $origenes = [];

        foreach (DB::table('requerimiento_lineas as l')->join('requerimientos as r', 'r.id', '=', 'l.requerimiento_id')->where('l.proyecto_id', $proyectoId)
            ->where('l.producto_id', $productoId)->where('l.estado', 'despachada')->orderByDesc('l.id')->get(['l.id', 'l.cantidad', 'l.precio_estimado', 'l.partida_control_id']) as $l) {
            $origenes[] = ['modelo' => RequerimientoLinea::query()->find($l->id), 'costo' => (string) $l->precio_estimado, 'partida' => $l->partida_control_id === null ? null : (int) $l->partida_control_id, 'cantidad' => (string) $l->cantidad];
        }

        foreach (ConsumoObra::query()->where('proyecto_id', $proyectoId)->where('producto_id', $productoId)->orderByDesc('id')->get() as $c) {
            $origenes[] = ['modelo' => $c, 'costo' => (string) $c->costo_unitario, 'partida' => (int) $c->partida_control_id, 'cantidad' => (string) $c->cantidad];
        }

        return $origenes;
    }

    /** Lo despachado (o consumido) a la obra menos lo ya devuelto: el tope de una devolución. */
    public function devolvible(int $proyectoId, int $productoId): string
    {
        $salio = array_reduce($this->origenesEnObra($proyectoId, $productoId), fn (string $t, array $o): string => bcadd($t, $o['cantidad'], 3), '0');
        $devuelto = (string) DB::table('devoluciones_obra')->where('proyecto_id', $proyectoId)->where('producto_id', $productoId)->sum('cantidad');

        return bcsub($salio, $devuelto, 3);
    }

    /**
     * Cuánto baja el costo del proyecto con una devolución y cómo queda su margen (para la ventana).
     *
     * @return array{monto: string, costo: string, antes: ?string, despues: ?string}
     */
    public function impactoDevolucion(int $proyectoId, int $productoId, string $cantidad): array
    {
        $origen = $this->origenesEnObra($proyectoId, $productoId)[0] ?? null;
        $costo = $origen['costo'] ?? (string) (DB::table('stock')->where('almacen_id', $this->central())->where('producto_id', $productoId)->value('costo_promedio') ?? '0');
        $monto = bcadd(bcmul($cantidad, $costo, 4), '0.005', 2);
        $d = app(DineroDelProyecto::class)->de($proyectoId);
        $venta = $d['venta'] ?? null;
        $margen = $d['margen_proyectado'] ?? null;
        $pct = fn (?string $m): ?string => $venta === null || $m === null || bccomp((string) $venta, '0', 2) <= 0 ? null : bcmul(bcdiv($m, (string) $venta, 6), '100', 1);

        return ['monto' => $monto, 'costo' => $costo, 'antes' => $pct($margen), 'despues' => $margen === null ? null : $pct(bcadd($margen, $monto, 2))];
    }

    /**
     * 1. Devolución de obra: lo que sobró vuelve a un almacén al costo con que salió; el costo sale del proyecto en la
     * misma partida (baja su ejecutado y su comprometido). Lo dañado entra «dañado» (no disponible).
     *
     * @param  list<string>  $series
     * @return array{monto: string, antes: ?string, despues: ?string}
     */
    public function devolucionObra(int $proyectoId, int $almacenId, int $productoId, string $cantidad, string $estado, array $series, CarbonImmutable $fecha): array
    {
        return DB::transaction(function () use ($proyectoId, $almacenId, $productoId, $cantidad, $estado, $series, $fecha): array {
            if (bccomp($cantidad, $this->devolvible($proyectoId, $productoId), 3) > 0) {
                throw new RuntimeException('No se puede devolver más de lo despachado a esa obra (quedan '.rtrim(rtrim($this->devolvible($proyectoId, $productoId), '0'), '.').').');
            }

            $this->validarSeries($productoId, $cantidad, $series, $this->seriesDelProyecto($proyectoId, $productoId));
            $impacto = $this->impactoDevolucion($proyectoId, $productoId, $cantidad);
            $codigo = $this->numero('devolucion_obra', 'DEV');
            $falta = $cantidad;
            $partida = null;
            $imputaciones = app(ImputacionService::class);

            // El costo sale de los despachos más recientes primero, a su costo y en su partida.
            foreach ($this->origenesEnObra($proyectoId, $productoId) as $o) {
                if (bccomp($falta, '0', 3) <= 0) {
                    break;
                }

                $toma = bccomp($o['cantidad'], $falta, 3) < 0 ? $o['cantidad'] : $falta;
                $monto = bcadd(bcmul($toma, $o['costo'], 4), '0.005', 2);
                $imp = $imputaciones->de($o['modelo']);

                if ($imp !== null && bccomp($monto, '0', 2) > 0) {
                    $baja = bccomp((string) $imp->monto_ejecutado, $monto, 2) < 0 ? (string) $imp->monto_ejecutado : $monto;
                    $imputaciones->mover($o['modelo'], MomentoImputacion::Ejecutado, '-'.$baja);
                    $imputaciones->mover($o['modelo'], MomentoImputacion::Comprometido, '-'.(bccomp((string) $imp->refresh()->monto_comprometido, $baja, 2) < 0 ? (string) $imp->monto_comprometido : $baja));
                }

                $partida ??= $o['partida'];
                $falta = bcsub($falta, $toma, 3);
            }

            DevolucionObra::query()->create(['codigo' => $codigo, 'proyecto_id' => $proyectoId, 'almacen_id' => $almacenId, 'producto_id' => $productoId, 'cantidad' => $cantidad,
                'estado' => $estado, 'costo_unitario' => $impacto['costo'], 'partida_control_id' => $partida, 'series' => $series, 'fecha' => $fecha->toDateString()]);
            $this->aplicar($almacenId, $productoId, 'devolucion_obra', $cantidad, $impacto['costo'], $codigo, $proyectoId, $fecha,
                ['partida_control_id' => $partida, 'motivo' => $estado === 'danado' ? 'Vuelve dañado' : 'Sobró en la obra', 'series' => $series], $estado === 'danado' ? $cantidad : '0');

            foreach ($series as $s) {
                app(PostventaService::class)->moverSerie($s, ['almacen_id' => $almacenId, 'estado' => $estado === 'danado' ? 'danada' : 'en_almacen', 'instalada_en' => null],
                    'devuelta', 'Vuelve de la obra '.DB::table('proyectos')->where('id', $proyectoId)->value('codigo').($estado === 'danado' ? ' · dañada' : ''), $codigo, $fecha);
            }

            return $impacto;
        });
    }

    /**
     * 5. Transferir entre almacenes, con guía de remisión: el costo no cambia de proyecto (pasa al consumirse).
     *
     * @param  list<string>  $series
     */
    public function transferir(int $origenId, int $destinoId, int $productoId, string $cantidad, ?string $guia, array $series, CarbonImmutable $fecha): string
    {
        if ($origenId === $destinoId) {
            throw new RuntimeException('Elige dos almacenes distintos.');
        }

        return DB::transaction(function () use ($origenId, $destinoId, $productoId, $cantidad, $guia, $series, $fecha): string {
            $this->validarSeries($productoId, $cantidad, $series, $this->seriesEn($origenId, $productoId));
            $codigo = $this->numero('transferencia', 'TRA');
            $extras = ['referencia' => $guia === null || trim($guia) === '' ? null : 'Guía '.trim($guia), 'series' => $series];
            $costo = $this->aplicar($origenId, $productoId, 'transferencia_salida', $cantidad, null, $codigo, null, $fecha, $extras);
            $this->aplicar($destinoId, $productoId, 'transferencia_entrada', $cantidad, $costo, $codigo, null, $fecha, $extras);
            $destino = (string) DB::table('almacenes')->where('id', $destinoId)->value('nombre');

            foreach ($series as $s) {
                app(PostventaService::class)->moverSerie($s, ['almacen_id' => $destinoId], 'transferida', "Transferida a {$destino}".($extras['referencia'] ? " · {$extras['referencia']}" : ''), $codigo, $fecha);
            }

            return $codigo;
        });
    }

    /**
     * 5. Consumir en obra: sale del almacén de la obra y el costo cae en la partida del proyecto (comprometido y
     * ejecutado; si venía de un requerimiento, su comprometido ya estaba).
     *
     * @param  list<string>  $series
     */
    public function consumir(int $almacenId, int $productoId, string $cantidad, int $partidaId, array $series, CarbonImmutable $fecha, ?int $requerimientoLineaId = null): ConsumoObra
    {
        return DB::transaction(function () use ($almacenId, $productoId, $cantidad, $partidaId, $series, $fecha, $requerimientoLineaId): ConsumoObra {
            $proyectoId = DB::table('almacenes')->where('id', $almacenId)->value('proyecto_id') ?? throw new RuntimeException('Se consume desde el almacén de una obra.');

            if ((int) DB::table('partidas_control')->where('id', $partidaId)->value('proyecto_id') !== (int) $proyectoId) {
                throw new RuntimeException('Esa partida no es de este proyecto.');
            }

            $this->validarSeries($productoId, $cantidad, $series, $this->seriesEn($almacenId, $productoId));
            $codigo = $this->numero('consumo', 'CON');
            $costo = $this->aplicar($almacenId, $productoId, 'consumo', $cantidad, null, $codigo, (int) $proyectoId, $fecha, ['partida_control_id' => $partidaId, 'series' => $series]);
            $consumo = ConsumoObra::query()->create(['codigo' => $codigo, 'almacen_id' => $almacenId, 'proyecto_id' => $proyectoId, 'producto_id' => $productoId, 'cantidad' => $cantidad,
                'costo_unitario' => $costo, 'partida_control_id' => $partidaId, 'requerimiento_linea_id' => $requerimientoLineaId, 'fecha' => $fecha->toDateString()]);
            $monto = bcadd(bcmul($cantidad, $costo, 4), '0.005', 2);
            $imp = app(ImputacionService::class);
            $imp->destinar($consumo, app(PartidasService::class)->destino($partidaId, null, null), $fecha, 'PEN');
            $imp->mover($consumo, MomentoImputacion::Comprometido, $monto);
            $imp->mover($consumo, MomentoImputacion::Ejecutado, $monto);

            foreach ($series as $s) {
                app(PostventaService::class)->moverSerie($s, ['almacen_id' => null, 'proyecto_id' => $proyectoId, 'estado' => 'despachada', 'despacho' => $fecha->toDateString()],
                    'despachada', 'Consumida en la obra '.DB::table('proyectos')->where('id', $proyectoId)->value('codigo'), $codigo, $fecha);
            }

            return $consumo;
        });
    }

    /**
     * 6. Devolver al proveedor, contra su orden: sale del stock y queda una nota de crédito pendiente en Finanzas
     * (por cobrar al proveedor) hasta que se registre.
     *
     * @param  list<string>  $series
     */
    public function devolverProveedor(int $ordenLineaId, int $almacenId, string $cantidad, string $motivo, array $series, CarbonImmutable $fecha): int
    {
        if (trim($motivo) === '') {
            throw new RuntimeException('Escribe el motivo de la devolución.');
        }

        return DB::transaction(function () use ($ordenLineaId, $almacenId, $cantidad, $motivo, $series, $fecha): int {
            $l = DB::table('orden_lineas')->where('id', $ordenLineaId)->first() ?? throw new RuntimeException('Esa línea de orden no existe.');
            $devuelto = (string) DB::table('devoluciones_proveedor')->where('orden_id', $l->orden_id)->where('producto_id', $l->producto_id)->sum('cantidad');

            if (bccomp(bcadd($devuelto, $cantidad, 3), (string) $l->cantidad_recibida, 3) > 0) {
                throw new RuntimeException('No se puede devolver más de lo recibido con esa orden.');
            }

            $this->validarSeries((int) $l->producto_id, $cantidad, $series, $this->seriesEn($almacenId, (int) $l->producto_id, true));
            $orden = DB::table('ordenes')->where('id', $l->orden_id)->first(['codigo', 'proveedor_nombre']);
            $codigo = $this->numero('devolucion_proveedor', 'DVP');
            $costo = $this->aplicar($almacenId, (int) $l->producto_id, 'devolucion_proveedor', $cantidad, null, $codigo, null, $fecha, ['referencia' => $orden->codigo, 'motivo' => $motivo, 'series' => $series]);
            $id = (int) DB::table('devoluciones_proveedor')->insertGetId(['codigo' => $codigo, 'orden_id' => $l->orden_id, 'almacen_id' => $almacenId, 'producto_id' => $l->producto_id,
                'cantidad' => $cantidad, 'costo_unitario' => $costo, 'monto' => bcadd(bcmul($cantidad, (string) $l->precio_unitario, 4), '0.005', 2), 'motivo' => mb_substr($motivo, 0, 300),
                'series' => $series === [] ? null : json_encode($series), 'estado' => 'pendiente', 'fecha' => $fecha->toDateString(), 'created_by' => auth()->id() ?? 1, 'created_at' => now()]);

            foreach ($series as $s) {
                app(PostventaService::class)->moverSerie($s, ['almacen_id' => null, 'estado' => 'baja'], 'devuelta_proveedor', "Devuelta a {$orden->proveedor_nombre}: {$motivo}", $codigo, $fecha);
            }

            return $id;
        });
    }

    /** La nota de crédito del proveedor llegó: se registra y deja de estar pendiente. */
    public function registrarNotaCredito(int $devolucionId, string $numero): void
    {
        if (trim($numero) === '') {
            throw new RuntimeException('Escribe el número de la nota de crédito.');
        }

        DB::table('devoluciones_proveedor')->where('id', $devolucionId)->update(['estado' => 'registrada', 'nota_credito' => mb_substr(trim($numero), 0, 40)]);
    }

    /**
     * Las notas de crédito que esperamos de los proveedores (para Finanzas: por cobrar al proveedor).
     *
     * @return list<array<string, mixed>>
     */
    public function notasCreditoPendientes(): array
    {
        return DB::table('devoluciones_proveedor as d')->join('ordenes as o', 'o.id', '=', 'd.orden_id')->join('productos as p', 'p.id', '=', 'd.producto_id')
            ->where('d.estado', 'pendiente')->orderBy('d.fecha')->get(['d.id', 'd.codigo', 'd.fecha', 'd.monto', 'd.motivo', 'd.cantidad', 'o.codigo as orden', 'o.proveedor_nombre', 'p.descripcion'])
            ->map(fn (object $d): array => (array) $d)->all();
    }

    /**
     * 7. Vender material a un cliente: sale al costo promedio; queda registrada para facturar en el facturador.
     *
     * @param  list<string>  $series
     */
    public function vender(?int $cuentaId, string $cliente, int $almacenId, int $productoId, string $cantidad, string $precio, array $series, CarbonImmutable $fecha): array
    {
        return DB::transaction(function () use ($cuentaId, $cliente, $almacenId, $productoId, $cantidad, $precio, $series, $fecha): array {
            $this->validarSeries($productoId, $cantidad, $series, $this->seriesEn($almacenId, $productoId));
            $codigo = $this->numero('venta_material', 'VTA');
            $costo = $this->aplicar($almacenId, $productoId, 'venta', $cantidad, null, $codigo, null, $fecha, ['referencia' => mb_substr($cliente, 0, 60), 'series' => $series]);
            DB::table('ventas_material')->insert(['codigo' => $codigo, 'cuenta_id' => $cuentaId, 'cliente' => mb_substr($cliente, 0, 200), 'almacen_id' => $almacenId, 'producto_id' => $productoId,
                'cantidad' => $cantidad, 'costo_unitario' => $costo, 'precio_unitario' => $precio, 'estado' => 'por_facturar', 'fecha' => $fecha->toDateString(), 'created_by' => auth()->id() ?? 1, 'created_at' => now()]);

            foreach ($series as $s) {
                app(PostventaService::class)->moverSerie($s, ['almacen_id' => null, 'estado' => 'baja', 'instalada_en' => "Vendida a {$cliente}"], 'vendida', "Vendida a {$cliente}", $codigo, $fecha);
            }

            return self::margenVenta($cantidad, $costo, $precio) + ['codigo' => $codigo];
        });
    }

    /** @return array{costo: string, venta: string, margen: ?string} */
    public static function margenVenta(string $cantidad, string $costoUnitario, string $precioUnitario): array
    {
        $costo = bcadd(bcmul($cantidad, $costoUnitario, 4), '0.005', 2);
        $venta = bcadd(bcmul($cantidad, $precioUnitario, 4), '0.005', 2);

        return ['costo' => $costo, 'venta' => $venta, 'margen' => bccomp($venta, '0', 2) > 0 ? bcmul(bcdiv(bcsub($venta, $costo, 4), $venta, 6), '100', 1) : null];
    }

    /** 4. La receta de un kit (componentes y cantidades por kit). */
    public function receta(int $kitId): array
    {
        return DB::table('kit_componentes as k')->join('productos as p', 'p.id', '=', 'k.componente_producto_id')->leftJoin('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')
            ->where('k.kit_producto_id', $kitId)->orderBy('k.id')->get(['k.componente_producto_id as id', 'p.descripcion', 'u.abreviatura as und', 'k.cantidad'])
            ->map(fn (object $c): array => ['id' => (int) $c->id, 'descripcion' => $c->descripcion, 'und' => $c->und, 'cantidad' => (string) $c->cantidad])->all();
    }

    /** @param  list<array{id: int, cantidad: string}>  $componentes */
    public function guardarReceta(int $kitId, array $componentes): void
    {
        DB::transaction(function () use ($kitId, $componentes): void {
            DB::table('productos')->where('id', $kitId)->update(['es_kit' => $componentes !== []]);
            DB::table('kit_componentes')->where('kit_producto_id', $kitId)->delete();

            foreach ($componentes as $c) {
                DB::table('kit_componentes')->insert(['kit_producto_id' => $kitId, 'componente_producto_id' => $c['id'], 'cantidad' => $c['cantidad'], 'created_at' => now(), 'updated_at' => now()]);
            }
        });
    }

    /**
     * 4. Armar kits: descuenta los componentes y suma kits al costo de sus piezas. Desarmar hace lo inverso (los
     * componentes vuelven a su costo promedio).
     *
     * @return string el costo de cada kit
     */
    public function armar(int $almacenId, int $kitId, string $cantidad, bool $desarmar, CarbonImmutable $fecha): string
    {
        return DB::transaction(function () use ($almacenId, $kitId, $cantidad, $desarmar, $fecha): string {
            $receta = $this->receta($kitId);

            if ($receta === []) {
                throw new RuntimeException('Ese ítem no tiene receta de kit.');
            }

            $codigo = $this->numero('kit', $desarmar ? 'DKT' : 'KIT');
            $total = '0';

            if ($desarmar) {
                $this->aplicar($almacenId, $kitId, 'kit_desarmado', $cantidad, null, $codigo, null, $fecha);

                foreach ($receta as $c) {
                    $prom = (string) (DB::table('stock')->where('almacen_id', $almacenId)->where('producto_id', $c['id'])->value('costo_promedio') ?? '0');
                    $this->aplicar($almacenId, $c['id'], 'kit_componente_vuelve', bcmul($c['cantidad'], $cantidad, 3), $prom, $codigo, null, $fecha);
                }

                return (string) DB::table('stock')->where('almacen_id', $almacenId)->where('producto_id', $kitId)->value('costo_promedio');
            }

            foreach ($receta as $c) {
                $costo = $this->aplicar($almacenId, $c['id'], 'kit_componente', bcmul($c['cantidad'], $cantidad, 3), null, $codigo, null, $fecha);
                $total = bcadd($total, bcmul(bcmul($c['cantidad'], $cantidad, 3), $costo, 6), 6);
            }

            $unitario = bcdiv($total, $cantidad, 4);
            $this->aplicar($almacenId, $kitId, 'kit_armado', $cantidad, $unitario, $codigo, null, $fecha);

            return $unitario;
        });
    }

    /** 3. Abre un conteo físico del almacén con todo lo que tiene (lo del sistema y su costo). */
    public function abrirConteo(int $almacenId, CarbonImmutable $fecha): int
    {
        if (DB::table('conteos')->where('almacen_id', $almacenId)->whereIn('estado', ['en_curso', 'por_aprobar'])->exists()) {
            throw new RuntimeException('Ese almacén ya tiene un conteo abierto.');
        }

        return DB::transaction(function () use ($almacenId, $fecha): int {
            $id = (int) DB::table('conteos')->insertGetId(['codigo' => $this->numero('conteo', 'CNT'), 'almacen_id' => $almacenId, 'fecha' => $fecha->toDateString(), 'estado' => 'en_curso',
                'created_by' => auth()->id() ?? 1, 'created_at' => now()]);

            foreach (DB::table('stock')->where('almacen_id', $almacenId)->where('cantidad', '>', 0)->get(['producto_id', 'cantidad', 'costo_promedio']) as $s) {
                DB::table('conteo_lineas')->insert(['conteo_id' => $id, 'producto_id' => $s->producto_id, 'sistema' => $s->cantidad, 'costo' => $s->costo_promedio]);
            }

            return $id;
        });
    }

    /**
     * Un conteo con sus líneas, la diferencia de cada una (cantidad y soles) y el ajuste total.
     *
     * @return array<string, mixed>
     */
    public function conteo(int $conteoId): array
    {
        $c = DB::table('conteos as c')->join('almacenes as a', 'a.id', '=', 'c.almacen_id')->where('c.id', $conteoId)->first(['c.*', 'a.nombre as almacen']) ?? throw new RuntimeException('Ese conteo no existe.');
        $lineas = DB::table('conteo_lineas as l')->join('productos as p', 'p.id', '=', 'l.producto_id')->leftJoin('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')
            ->where('l.conteo_id', $conteoId)->orderBy('p.codigo')->get(['l.id', 'l.producto_id', 'p.codigo', 'p.descripcion', 'u.abreviatura as und', 'l.sistema', 'l.contado', 'l.costo', 'l.motivo'])
            ->map(function (object $l): array {
                $dif = $l->contado === null ? null : bcsub((string) $l->contado, (string) $l->sistema, 3);

                return [...(array) $l, 'diferencia' => $dif, 'soles' => $dif === null ? null : bcadd(bcmul($dif, (string) $l->costo, 4), bccomp($dif, '0', 3) < 0 ? '-0.005' : '0.005', 2)];
            })->values()->all();
        $total = array_reduce($lineas, fn (string $t, array $l): string => bcadd($t, $l['soles'] ?? '0', 2), '0.00');

        return ['id' => (int) $c->id, 'codigo' => $c->codigo, 'almacen' => $c->almacen, 'almacenId' => (int) $c->almacen_id, 'fecha' => CarbonImmutable::parse($c->fecha), 'estado' => $c->estado,
            'lineas' => $lineas, 'contadas' => count(array_filter($lineas, fn (array $l): bool => $l['contado'] !== null)), 'total' => $total,
            'limite' => (string) app(ParametrosService::class)->decimal(self::PARAMETRO_APROBACION)];
    }

    /** Guarda lo contado (y el motivo) de una línea: se puede guardar avance. */
    public function anotar(int $lineaId, ?string $contado, ?string $motivo): void
    {
        DB::table('conteo_lineas')->where('id', $lineaId)->update(['contado' => $contado === null || $contado === '' ? null : $contado, 'motivo' => $motivo === null || trim($motivo) === '' ? null : mb_substr(trim($motivo), 0, 200)]);
    }

    /**
     * Cerrar y ajustar: cada diferencia pide motivo. Si el ajuste total (en valor absoluto) pasa el parámetro, queda
     * por aprobar (Mien); si no, ajusta el stock en el acto.
     */
    public function cerrarConteo(int $conteoId, User $quien): string
    {
        $c = $this->conteo($conteoId);

        if ($c['estado'] !== 'en_curso') {
            throw new RuntimeException('Ese conteo ya no está en curso.');
        }

        $sinMotivo = array_filter($c['lineas'], fn (array $l): bool => $l['diferencia'] !== null && bccomp($l['diferencia'], '0', 3) !== 0 && ($l['motivo'] ?? null) === null);

        if ($sinMotivo !== []) {
            throw new RuntimeException('Falta el motivo de: '.implode(', ', array_slice(array_column($sinMotivo, 'descripcion'), 0, 3)).'.');
        }

        DB::table('conteos')->where('id', $conteoId)->update(['ajuste_total' => $c['total']]);

        if (bccomp(ltrim($c['total'], '-'), $c['limite'], 2) > 0) {
            DB::table('conteos')->where('id', $conteoId)->update(['estado' => 'por_aprobar']);

            return 'por_aprobar';
        }

        $this->ajustar($conteoId, $quien);

        return 'cerrado';
    }

    public function aprobarConteo(int $conteoId, User $quien): void
    {
        if (DB::table('conteos')->where('id', $conteoId)->value('estado') !== 'por_aprobar') {
            throw new RuntimeException('Ese conteo no espera aprobación.');
        }

        $this->ajustar($conteoId, $quien);
    }

    /** Ajusta el stock por las diferencias (ingreso o egreso por inventario) y lleva la pérdida a un gasto directo del almacén. */
    private function ajustar(int $conteoId, User $quien): void
    {
        DB::transaction(function () use ($conteoId, $quien): void {
            $c = $this->conteo($conteoId);
            $fecha = CarbonImmutable::parse(Calendario::hoy());
            $perdida = '0';

            foreach ($c['lineas'] as $l) {
                if ($l['diferencia'] === null || bccomp($l['diferencia'], '0', 3) === 0) {
                    continue;
                }

                $sube = bccomp($l['diferencia'], '0', 3) > 0;
                $this->aplicar($c['almacenId'], (int) $l['producto_id'], $sube ? 'ajuste_ingreso' : 'ajuste_salida', ltrim($l['diferencia'], '-'), $sube ? (string) $l['costo'] : null, $c['codigo'], null, $fecha, ['motivo' => $l['motivo']]);

                if (! $sube) {
                    $perdida = bcadd($perdida, ltrim((string) $l['soles'], '-'), 2);
                }
            }

            if (bccomp($perdida, '0', 2) > 0) {
                $centro = (int) DB::table('centros_costo')->where('codigo', 'SUM')->value('id');

                try {
                    app(PresupuestoEmpresaService::class)->registrarGasto('almacen', ['tipo' => 'conteo', 'id' => $conteoId, 'codigo' => $c['codigo']], null, 'Mermas y ajustes de inventario', $centro, $fecha,
                        $perdida, $perdida, "Ajuste del conteo {$c['codigo']} ({$c['almacen']})", 'Inventario', 'Ajuste de inventario por conteo físico', imputar: true);
                } catch (RuntimeException) {
                    // Sin presupuesto de empresa aprobado, el ajuste del stock igual queda en el kardex.
                }
            }

            DB::table('conteos')->where('id', $conteoId)->update(['estado' => 'cerrado', 'aprobado_por' => $quien->id, 'cerrado_at' => now()]);
        });
    }

    /** @return list<array<string, mixed>> los conteos por aprobar (Mien) */
    public function conteosPorAprobar(): array
    {
        return DB::table('conteos as c')->join('almacenes as a', 'a.id', '=', 'c.almacen_id')->where('c.estado', 'por_aprobar')->get(['c.id', 'c.codigo', 'c.ajuste_total', 'a.nombre'])
            ->map(fn (object $c): array => (array) $c)->all();
    }

    /**
     * Series: buscar por texto (en todo el sistema), con su ítem, dónde está, de qué proyecto es y su garantía.
     *
     * @return list<array<string, mixed>>
     */
    public function buscarSeries(string $texto, ?int $proyectoId = null): array
    {
        $texto = trim($texto);

        return DB::table('series as s')->join('productos as p', 'p.id', '=', 's.producto_id')->leftJoin('proyectos as pr', 'pr.id', '=', 's.proyecto_id')->leftJoin('almacenes as a', 'a.id', '=', 's.almacen_id')
            ->when($texto !== '', fn ($q) => $q->where('s.serie', 'ilike', "%{$texto}%"))->when($proyectoId !== null, fn ($q) => $q->where('s.proyecto_id', $proyectoId))
            ->orderBy('s.serie')->limit(50)->get(['s.id', 's.serie', 's.estado', 's.instalada_en', 's.instalada_por', 's.garantia_hasta', 's.garantia_fabricante_hasta', 'p.descripcion', 'p.marca', 'p.modelo', 'pr.codigo as proyecto', 'pr.nombre as proyecto_nombre', 'a.nombre as almacen'])
            ->map(fn (object $s): array => [...(array) $s, 'garantia' => app(PostventaService::class)->garantiaHasta($s)])->all();
    }

    private function numero(string $tipo, string $serie): string
    {
        return app(NumeracionService::class)->siguiente($tipo, new FormatoNumeracion($serie), Calendario::ahora());
    }
}
