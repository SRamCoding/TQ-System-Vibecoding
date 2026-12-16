<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Models\CuadroComparativo;
use App\Modules\Erp\Compras\Models\Requerimiento;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Services\NumeracionService;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): comprar a tiempo. Juntar requerimientos de varias obras en un cuadro,
 * la reposición automática del Almacén Central, el seguimiento de entregas (atrasadas y por vencer, llamadas y nuevas
 * fechas), la recomendación del cuadro comparativo y el plan de compras desde el presupuesto.
 */
final class AbastecerService
{
    public const PARAMETRO_AVISO = 'compras.aviso_entrega_dias';

    public const PARAMETRO_REPOSICION = 'compras.reposicion_factor_minimo';

    public const PARAMETRO_PLAZO = 'compras.plazo_habitual_dias';

    private function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    // ── Juntar requerimientos de varias obras ────────────────────────────────────────────────────────────────────

    /**
     * Otras obras con requerimientos aprobados que piden el mismo ítem en el mismo mes, aún sin comprar.
     *
     * @return list<array{producto_id: int, producto: string, unidad: string, total: string, partes: list<array{linea_id: int, requerimiento: string, requerimiento_id: int, proyecto: ?string, cantidad: string, propia: bool}>}>
     */
    public function juntables(int $reqId): array
    {
        $req = Requerimiento::query()->findOrFail($reqId);

        if ($req->estado !== 'aprobado') {
            return [];
        }

        $mes = ($req->fecha_necesidad ?? CarbonImmutable::parse($req->aprobado_at ?? $req->created_at));
        $base = fn () => DB::table('requerimiento_lineas as l')->join('requerimientos as r', 'r.id', '=', 'l.requerimiento_id')->leftJoin('proyectos as p', 'p.id', '=', 'l.proyecto_id')
            ->where('r.estado', 'aprobado')->where('l.atencion', 'compra')->where('l.estado', 'pendiente')->whereNotNull('l.producto_id');
        $propias = $base()->where('r.id', $reqId)->get(['l.id', 'l.producto_id', 'l.cantidad', 'l.proyecto_id', 'p.nombre as proyecto_nombre']);
        $grupos = [];

        foreach ($propias as $propia) {
            $otras = $base()->where('r.id', '!=', $reqId)->where('l.producto_id', $propia->producto_id)
                ->whereRaw("date_trunc('month', coalesce(r.fecha_necesidad, r.aprobado_at::date)) = ?", [$mes->startOfMonth()->toDateString()])
                ->where(fn ($q) => $q->whereNull('l.proyecto_id')->orWhere('l.proyecto_id', '!=', $propia->proyecto_id ?? 0))
                ->get(['l.id', 'l.cantidad', 'r.codigo', 'r.id as rid', 'p.codigo as proyecto', 'p.nombre as proyecto_nombre']);

            if ($otras->isEmpty()) {
                continue;
            }

            $producto = DB::table('productos as p')->leftJoin('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')->where('p.id', $propia->producto_id)->first(['p.descripcion', 'u.codigo']);
            $partes = [['linea_id' => (int) $propia->id, 'requerimiento' => $req->codigo, 'requerimiento_id' => $req->id, 'proyecto' => $propia->proyecto_nombre ?? 'Almacén Central', 'cantidad' => (string) $propia->cantidad, 'propia' => true]];

            foreach ($otras as $o) {
                $partes[] = ['linea_id' => (int) $o->id, 'requerimiento' => $o->codigo, 'requerimiento_id' => (int) $o->rid, 'proyecto' => $o->proyecto_nombre ?? 'Almacén Central', 'cantidad' => (string) $o->cantidad, 'propia' => false];
            }

            $grupos[] = ['producto_id' => (int) $propia->producto_id, 'producto' => (string) $producto->descripcion, 'unidad' => (string) $producto->codigo,
                'total' => array_reduce($partes, fn (string $s, array $p): string => bcadd($s, $p['cantidad'], 3), '0'), 'partes' => $partes];
        }

        return $grupos;
    }

    /** «Juntar en un cuadro»: un solo cuadro (y luego una sola orden); cada línea sigue en su proyecto y partida. */
    public function juntar(int $reqId): CuadroComparativo
    {
        return DB::transaction(function () use ($reqId): CuadroComparativo {
            $grupos = $this->juntables($reqId);

            if ($grupos === []) {
                throw new RuntimeException('No hay otras obras que pidan lo mismo este mes.');
            }

            $req = Requerimiento::query()->lockForUpdate()->findOrFail($reqId);
            $cuadro = CuadroComparativo::query()->create(['codigo' => app(NumeracionService::class)->siguiente('cuadro_comparativo', new FormatoNumeracion('CC'), Calendario::ahora()),
                'requerimiento_id' => $req->id, 'estado' => 'abierto']);
            $ids = [];

            foreach ($grupos as $g) {
                foreach ($g['partes'] as $p) {
                    $ids[] = $p['linea_id'];
                }
            }

            // Lo demás que este requerimiento compra va al mismo cuadro.
            $ids = array_merge($ids, DB::table('requerimiento_lineas')->where('requerimiento_id', $req->id)->where('atencion', 'compra')->where('estado', 'pendiente')->pluck('id')->all());
            DB::table('requerimiento_lineas')->whereIn('id', array_unique($ids))->where('estado', 'pendiente')->update(['estado' => 'en_cuadro', 'cuadro_id' => $cuadro->id]);

            return $cuadro;
        });
    }

    /**
     * Los proveedores para pedir ofertas: con rol de proveedor o a los que ya se les compró o cotizó.
     *
     * @param  list<int>  $menos
     * @return array<int, string>
     */
    public function proveedores(array $menos = []): array
    {
        $ids = DB::table('party_roles as r')->join('roles_party as t', 't.id', '=', 'r.rol_party_id')->where('t.codigo', 'proveedor')->pluck('r.party_id')
            ->merge(DB::table('ordenes')->whereNotNull('proveedor_party_id')->pluck('proveedor_party_id'))
            ->merge(DB::table('cuadro_cotizaciones')->pluck('proveedor_party_id'))->unique()->diff($menos)->all();

        return DB::table('parties')->whereIn('id', $ids)->orderBy('razon_social')->pluck('razon_social', 'id')->all();
    }

    // ── Reposición automática ───────────────────────────────────────────────────────────────────────────────────

    /**
     * Si el ítem quedó bajo su mínimo en el Almacén Central (contando lo que ya viene en órdenes), arma un requerimiento
     * de reposición en borrador para volver al máximo (o al mínimo por el factor del parámetro). No se duplica.
     */
    public function reponer(int $productoId): ?Requerimiento
    {
        $central = DB::table('almacenes')->where('tipo', 'central')->value('id');
        $s = DB::table('stock')->where('almacen_id', $central)->where('producto_id', $productoId)->first();

        if ($s === null || $s->stock_minimo === null || bccomp((string) $s->stock_minimo, '0', 3) <= 0) {
            return null;
        }

        $abierto = DB::table('requerimiento_lineas as l')->join('requerimientos as r', 'r.id', '=', 'l.requerimiento_id')->where('r.origen', 'reposicion')
            ->whereIn('r.estado', ['borrador', 'por_aprobar', 'aprobado'])->where('l.producto_id', $productoId)->exists();

        if ($abierto) {
            return null;
        }

        $enCamino = (string) (DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->whereNull('o.proyecto_id')->whereIn('o.estado', ['borrador', 'aprobada', 'recibida_parcial'])
            ->where('l.producto_id', $productoId)->sum(DB::raw('l.cantidad - l.cantidad_recibida')) ?: '0');
        $proyectado = bcadd(bcsub(bcsub((string) $s->cantidad, (string) $s->reservado, 3), (string) $s->danado, 3), $enCamino, 3);

        if (bccomp($proyectado, (string) $s->stock_minimo, 3) >= 0) {
            return null;
        }

        $meta = $s->stock_maximo !== null ? (string) $s->stock_maximo : bcmul((string) $s->stock_minimo, (string) app(ParametrosService::class)->entero(self::PARAMETRO_REPOSICION), 3);
        $cantidad = bcsub($meta, $proyectado, 3);

        if (bccomp($cantidad, '0', 3) <= 0) {
            return null;
        }

        $p = DB::table('productos')->where('id', $productoId)->first(['descripcion', 'unidad_medida_id']);
        $quien = auth()->user() instanceof User ? auth()->user() : User::query()->orderBy('id')->firstOrFail();
        $precio = app(PreciosService::class)->ultimo($productoId)['precio'] ?? (string) $s->costo_promedio;

        return app(ComprasService::class)->crearRequerimiento(null, "Reposición automática: {$p->descripcion} bajó a ".rtrim(rtrim($proyectado, '0'), '.').' (mínimo '.rtrim(rtrim((string) $s->stock_minimo, '0'), '.').')',
            $this->hoy()->addDays(7), [['tipo' => 'bien_empresa', 'producto_id' => $productoId, 'descripcion' => (string) $p->descripcion, 'unidad_medida_id' => (int) $p->unidad_medida_id,
                'cantidad' => $cantidad, 'precio_estimado' => $precio, 'centro_costo_id' => (int) DB::table('centros_costo')->where('codigo', 'SUM')->value('id')]], $quien, 'reposicion');
    }

    /** Las reposiciones armadas solas que esperan que alguien las mande a aprobación. */
    public function reposicionesEnBorrador(): array
    {
        return DB::table('requerimientos')->where('origen', 'reposicion')->where('estado', 'borrador')->orderBy('id')->get(['id', 'codigo', 'descripcion'])->map(fn (object $r): array => (array) $r)->all();
    }

    // ── Entregas ────────────────────────────────────────────────────────────────────────────────────────────────

    /**
     * El estado de la entrega de una orden: atrasada (N días), vence pronto, a tiempo o recibida (a tiempo o con atraso).
     *
     * @return array{estado: string, texto: string, dias: int, tono: string, necesita: ?CarbonImmutable}
     */
    public function entrega(object $orden): array
    {
        $pactada = $orden->entrega_pactada === null ? null : CarbonImmutable::parse($orden->entrega_pactada);
        $necesita = $orden->requerimiento_id === null ? null : DB::table('requerimientos')->where('id', $orden->requerimiento_id)->value('fecha_necesidad');
        $necesita = $necesita === null ? null : CarbonImmutable::parse($necesita);

        if ($pactada === null || in_array($orden->estado, ['borrador', 'anulada'], true)) {
            return ['estado' => 'sin', 'texto' => '—', 'dias' => 0, 'tono' => 'gray', 'necesita' => $necesita];
        }

        if ($orden->estado === 'recibida') {
            $recibida = DB::table('recepciones')->where('orden_id', $orden->id)->max('fecha');
            $original = CarbonImmutable::parse($orden->entrega_original ?? $orden->entrega_pactada);
            $dias = $recibida === null ? 0 : max(0, (int) $original->diffInDays(CarbonImmutable::parse($recibida), false));

            return ['estado' => 'recibida', 'texto' => $dias === 0 ? 'recibida a tiempo' : "recibida con {$dias} ".($dias === 1 ? 'día' : 'días').' de atraso', 'dias' => $dias, 'tono' => $dias === 0 ? 'success' : 'gray', 'necesita' => $necesita];
        }

        $dias = (int) $this->hoy()->diffInDays($pactada, false);

        if ($dias < 0) {
            return ['estado' => 'atrasada', 'texto' => -$dias.' '.(-$dias === 1 ? 'día' : 'días').' de atraso', 'dias' => -$dias, 'tono' => 'danger', 'necesita' => $necesita];
        }

        if ($dias <= app(ParametrosService::class)->entero(self::PARAMETRO_AVISO)) {
            return ['estado' => 'por_vencer', 'texto' => $dias === 0 ? 'vence hoy' : "vence en {$dias} ".($dias === 1 ? 'día' : 'días'), 'dias' => $dias, 'tono' => 'warning', 'necesita' => $necesita];
        }

        return ['estado' => 'en_plazo', 'texto' => "en plazo · {$dias} días", 'dias' => $dias, 'tono' => 'info', 'necesita' => $necesita];
    }

    /** Las órdenes atrasadas o por vencer, para Mien y la lista. */
    public function entregasEnRiesgo(): array
    {
        $r = [];

        foreach (DB::table('ordenes')->whereIn('estado', ['aprobada', 'recibida_parcial'])->whereNotNull('entrega_pactada')->orderBy('entrega_pactada')->get() as $o) {
            $e = $this->entrega($o);

            if (in_array($e['estado'], ['atrasada', 'por_vencer'], true)) {
                $r[] = ['orden' => $o, 'entrega' => $e, 'que' => (string) DB::table('orden_lineas')->where('orden_id', $o->id)->orderBy('id')->value('descripcion'),
                    'obra' => $o->proyecto_id === null ? null : DB::table('proyectos')->where('id', $o->proyecto_id)->value('nombre')];
            }
        }

        return $r;
    }

    public function llamar(int $ordenId, string $nota): void
    {
        if (trim($nota) === '') {
            throw new RuntimeException('Anota qué dijo el proveedor.');
        }

        DB::table('orden_seguimientos')->insert(['orden_id' => $ordenId, 'tipo' => 'llamada', 'nota' => trim($nota), 'created_by' => auth()->id(), 'created_at' => now()]);
        DB::table('ordenes')->where('id', $ordenId)->update(['seguimiento' => mb_substr('Llamada '.$this->hoy()->format('d/m').': '.trim($nota), 0, 300)]);
    }

    /** Una nueva fecha pactada, con motivo. La fecha original se guarda: el atraso cuenta para la calificación. */
    public function nuevaFecha(int $ordenId, CarbonImmutable $fecha, string $motivo): void
    {
        if (trim($motivo) === '') {
            throw new RuntimeException('El motivo de la nueva fecha es obligatorio.');
        }

        $o = DB::table('ordenes')->where('id', $ordenId)->first();

        if (! in_array($o->estado, ['aprobada', 'recibida_parcial'], true)) {
            throw new RuntimeException('Solo se reprograma una orden por recibir.');
        }

        DB::table('orden_seguimientos')->insert(['orden_id' => $ordenId, 'tipo' => 'nueva_fecha', 'nota' => trim($motivo), 'fecha_anterior' => $o->entrega_pactada,
            'fecha_nueva' => $fecha->toDateString(), 'created_by' => auth()->id(), 'created_at' => now()]);
        DB::table('ordenes')->where('id', $ordenId)->update(['entrega_pactada' => $fecha->toDateString(), 'entrega_original' => $o->entrega_original ?? $o->entrega_pactada]);
    }

    public function seguimientos(int $ordenId): array
    {
        return DB::table('orden_seguimientos as s')->leftJoin('users as u', 'u.id', '=', 's.created_by')->where('s.orden_id', $ordenId)->orderByDesc('s.id')
            ->get(['s.*', 'u.name'])->map(fn (object $s): array => (array) $s)->all();
    }

    // ── El cuadro comparativo ───────────────────────────────────────────────────────────────────────────────────

    /**
     * Lo que muestra el cuadro: cada oferta con su total, plazo y calificación, las marcas «Mejor precio», «Mejor entrega»
     * y «Recomendada», las solicitudes pendientes y el último precio de cada ítem.
     *
     * @return array<string, mixed>
     */
    public function cuadro(int $cuadroId): array
    {
        $cuadro = CuadroComparativo::query()->with('cotizaciones.precios')->findOrFail($cuadroId);
        $solicitudes = app(SolicitudesOfertaService::class)->delCuadro($cuadroId);
        $grupos = app(SolicitudesOfertaService::class)->grupos($cuadroId);
        $precios = app(PreciosService::class);
        $proveedores = app(ProveedoresService::class);
        $cantidades = DB::table('requerimiento_lineas')->where('cuadro_id', $cuadroId)->pluck('cantidad', 'id');
        $ofertas = [];

        foreach ($cuadro->cotizaciones as $c) {
            $total = '0';

            foreach ($c->precios as $p) {
                $total = bcadd($total, bcmul((string) $p->precio_unitario, (string) ($cantidades[$p->requerimiento_linea_id] ?? '0'), 4), 4);
            }

            $porGrupo = [];

            foreach ($grupos as $clave => $g) {
                $precio = $c->precios->firstWhere('requerimiento_linea_id', $g['lineas'][0])?->precio_unitario;
                $porGrupo[$clave] = $precio === null ? null : bcadd((string) $precio, '0', 2);
            }

            $sol = collect($solicitudes)->firstWhere('cotizacion_id', $c->id);
            $ofertas[] = ['id' => $c->id, 'codigo' => $c->codigo, 'proveedor_id' => (int) $c->proveedor_party_id, 'proveedor' => (string) DB::table('parties')->where('id', $c->proveedor_party_id)->value('razon_social'),
                'total' => bcadd($total, '0.005', 2), 'plazo' => (int) $c->plazo_dias, 'forma_pago' => $c->forma_pago, 'condiciones' => $c->condiciones, 'pdf' => $c->pdf_ruta,
                'respondida' => $c->respondida_at, 'por_enlace' => $sol !== null, 'precios' => $porGrupo, 'calificacion' => $proveedores->calificacion((int) $c->proveedor_party_id),
                'elegida' => $cuadro->cotizacion_elegida_id === $c->id];
        }

        if ($ofertas !== []) {
            $minTotal = min(array_map(fn (array $o): float => (float) $o['total'], $ofertas));
            $minPlazo = min(array_column($ofertas, 'plazo'));

            foreach ($ofertas as &$o) {
                $o['mejor_precio'] = (float) $o['total'] === $minTotal;
                $o['mejor_entrega'] = $o['plazo'] === $minPlazo && count($ofertas) > 1;
                // Supuesto (ficha): la recomendación pesa precio 50 %, entrega 25 % y calificación 25 %.
                $o['puntaje'] = 0.5 * ($minTotal / max(0.01, (float) $o['total'])) + 0.25 * (max(1, $minPlazo) / max(1, $o['plazo'])) + 0.25 * (($o['calificacion']['estrellas'] ?? 3.0) / 5);
            }

            unset($o);
            $mejor = max(array_column($ofertas, 'puntaje'));

            foreach ($ofertas as &$o) {
                $o['recomendada'] = count($ofertas) > 1 && $o['puntaje'] === $mejor;
            }

            unset($o);
        }

        // El último precio pagado de cada ítem y si las ofertas de hoy están dentro de lo normal.
        $ultimos = [];
        $desvios = [];

        foreach ($grupos as $clave => $g) {
            $productoId = str_starts_with($clave, 'p') ? (int) substr($clave, 1) : null;
            $ultimos[$clave] = $productoId === null ? null : ['ultimo' => $precios->ultimo($productoId), 'historial' => array_slice($precios->historial($productoId, 5), 1)];

            foreach ($ofertas as $o) {
                $d = $o['precios'][$clave] === null ? null : $precios->desvio($o['precios'][$clave], $ultimos[$clave]['ultimo']['precio'] ?? null);

                if ($d !== null) {
                    $desvios[] = ['proveedor' => $o['proveedor'], 'item' => $g['descripcion'], 'desvio' => $d];
                }
            }
        }

        $maximo = $desvios === [] ? null : collect($desvios)->sortByDesc(fn (array $d): float => abs((float) $d['desvio']))->first();
        $pendientes = array_values(array_filter($solicitudes, fn (array $s): bool => $s['cotizacion_id'] === null));

        return ['cuadro' => $cuadro, 'grupos' => $grupos, 'ofertas' => $ofertas, 'solicitudes' => $solicitudes, 'pendientes' => $pendientes, 'ultimos' => $ultimos,
            'normal' => $maximo === null ? null : ['ok' => ! $precios->alerta($maximo['desvio']), 'max' => $maximo, 'umbral' => $precios->umbral(),
                'rango' => number_format(max(array_map(fn (array $d): float => abs((float) $d['desvio']), $desvios)), 0)],
            'requerimientos' => DB::table('requerimiento_lineas as l')->join('requerimientos as r', 'r.id', '=', 'l.requerimiento_id')->leftJoin('proyectos as p', 'p.id', '=', 'l.proyecto_id')
                ->where('l.cuadro_id', $cuadroId)->distinct()->get(['r.id', 'r.codigo', 'p.nombre'])->map(fn (object $r): array => (array) $r)->all()];
    }

    // ── Plan de compras desde el presupuesto ────────────────────────────────────────────────────────────────────

    /**
     * Qué comprar y en qué semana para un proyecto: los materiales de los análisis de precios del presupuesto vigente
     * (metrado de la partida × cantidad del insumo), menos lo ya pedido, viendo lo que hay en almacén; la semana sale del
     * inicio previsto de la partida (o del inicio del proyecto) menos el plazo habitual de entrega del ítem.
     *
     * @return array{proyecto: object, filas: list<array<string, mixed>>, semanas: list<CarbonImmutable>, sinApu: bool}
     */
    public function plan(int $proyectoId): array
    {
        $proyecto = DB::table('proyectos')->where('id', $proyectoId)->first(['id', 'codigo', 'nombre', 'fecha_inicio']);
        $lunesHoy = $this->hoy()->startOfWeek();
        $filas = [];
        $consulta = DB::table('apu_insumos as a')->join('insumos as i', 'i.id', '=', 'a.insumo_id')->join('presupuesto_partidas as pp', 'pp.id', '=', 'a.presupuesto_partida_id')
            ->join('presupuestos as pr', 'pr.id', '=', 'pp.presupuesto_id')->join('partidas_control as pc', fn ($j) => $j->on('pc.origen_partida_id', '=', 'pp.id')->where('pc.proyecto_id', '=', $proyectoId))
            ->join('productos as p', 'p.id', '=', 'i.producto_id')->leftJoin('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')
            ->where('pr.proyecto_id', $proyectoId)->where('pr.es_vigente', true)->where('i.tipo', 'material')
            ->get(['p.id as producto_id', 'p.codigo', 'p.descripcion', 'u.codigo as und', 'pc.id as partida_id', 'pc.codigo as partida', 'pc.nombre as partida_nombre', 'pc.inicio_previsto',
                'pp.metrado', 'a.cantidad', 'a.precio']);

        foreach ($consulta as $r) {
            $necesita = bcmul((string) $r->metrado, (string) $r->cantidad, 3);
            $pedido = (string) (DB::table('requerimiento_lineas as l')->join('requerimientos as q', 'q.id', '=', 'l.requerimiento_id')->where('l.proyecto_id', $proyectoId)
                ->where('l.producto_id', $r->producto_id)->where('l.partida_control_id', $r->partida_id)->where('q.estado', '!=', 'rechazado')->sum('l.cantidad') ?: '0');
            $falta = bccomp($pedido, $necesita, 3) >= 0 ? '0' : bcsub($necesita, $pedido, 3);
            $almacen = app(ComprasService::class)->stockDisponible((int) $r->producto_id);
            $plazo = $this->plazoHabitual((int) $r->producto_id);
            $inicio = CarbonImmutable::parse($r->inicio_previsto ?? $proyecto->fecha_inicio);
            $limite = $inicio->subDays($plazo);
            $compra = $limite->startOfWeek();
            $precio = $this->precioPlan((int) $r->producto_id, (string) $r->precio);
            $comprar = bccomp($almacen, $falta, 3) >= 0 ? '0' : bcsub($falta, $almacen, 3);

            $filas[] = ['producto_id' => (int) $r->producto_id, 'codigo' => $r->codigo, 'descripcion' => $r->descripcion, 'und' => $r->und, 'partida_id' => (int) $r->partida_id,
                'partida' => $r->partida, 'partida_nombre' => $r->partida_nombre, 'necesita' => $necesita, 'pedido' => $pedido, 'falta' => $falta, 'almacen' => $almacen, 'comprar' => $comprar,
                'inicio' => $inicio, 'con_fecha_propia' => $r->inicio_previsto !== null, 'plazo' => $plazo, 'limite' => $limite, 'semana' => $compra->lt($lunesHoy) ? $lunesHoy : $compra, 'tarde' => $limite->lt($this->hoy()->startOfDay()),
                'precio' => $precio, 'monto' => bcadd(bcmul($falta, $precio, 4), '0.005', 2),
                'estado' => bccomp($falta, '0', 3) === 0 ? 'pedido' : (bccomp($comprar, '0', 3) === 0 ? 'almacen' : (bccomp($almacen, '0', 3) > 0 ? 'parte' : 'comprar'))];
        }

        usort($filas, fn (array $a, array $b): int => [$a['semana'], $a['partida']] <=> [$b['semana'], $b['partida']]);
        $semanas = [];

        for ($i = 0; $i < 8; $i++) {
            $semanas[] = $lunesHoy->addWeeks($i);
        }

        $ultima = collect($filas)->max('semana');

        while ($ultima !== null && end($semanas)->lt($ultima)) {
            $semanas[] = end($semanas)->addWeek();
        }

        return ['proyecto' => $proyecto, 'filas' => $filas, 'semanas' => $semanas, 'sinApu' => $consulta->isEmpty()];
    }

    /** El plazo de entrega habitual del ítem: el promedio de sus órdenes (pactada menos emisión) o de sus ofertas; si no hay, el parámetro. */
    public function plazoHabitual(int $productoId): int
    {
        $ordenes = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->where('l.producto_id', $productoId)->whereNotNull('o.entrega_original')
            ->selectRaw('avg(o.entrega_original - o.fecha) as d')->value('d');
        $ofertas = DB::table('cuadro_precios as cp')->join('cuadro_cotizaciones as c', 'c.id', '=', 'cp.cotizacion_id')->join('requerimiento_lineas as l', 'l.id', '=', 'cp.requerimiento_linea_id')
            ->where('l.producto_id', $productoId)->avg('c.plazo_dias');

        return (int) round((float) ($ordenes ?? $ofertas ?? app(ParametrosService::class)->entero(self::PARAMETRO_PLAZO)));
    }

    private function precioPlan(int $productoId, string $apu): string
    {
        $acuerdo = app(PreciosService::class)->acuerdosDe($productoId)[0]['precio'] ?? null;

        return bcadd((string) ($acuerdo ?? app(PreciosService::class)->ultimo($productoId)['precio'] ?? $apu), '0', 2);
    }

    /** «Crear requerimientos de la semana»: uno en borrador con lo que falta pedir de esa semana. */
    public function crearDeLaSemana(int $proyectoId, CarbonImmutable $lunes, User $quien): Requerimiento
    {
        $filas = array_filter($this->plan($proyectoId)['filas'], fn (array $f): bool => $f['semana']->isSameDay($lunes) && bccomp($f['falta'], '0', 3) > 0);

        if ($filas === []) {
            throw new RuntimeException('No queda nada por pedir esa semana.');
        }

        $semana = $lunes->isoWeek();
        $lineas = array_map(fn (array $f): array => ['tipo' => 'bien_proyecto', 'producto_id' => $f['producto_id'], 'descripcion' => $f['descripcion'],
            'unidad_medida_id' => (int) DB::table('productos')->where('id', $f['producto_id'])->value('unidad_medida_id'), 'cantidad' => $f['falta'], 'precio_estimado' => $f['precio'],
            'partida_control_id' => $f['partida_id']], array_values($filas));
        $necesita = collect($filas)->min('inicio');

        return app(ComprasService::class)->crearRequerimiento($proyectoId, "Plan de compras · semana {$semana}", $necesita, $lineas, $quien, 'plan');
    }

    /** El inicio previsto de una partida (el cronograma del plan). */
    public function inicioPartida(int $partidaId, ?CarbonImmutable $fecha): void
    {
        DB::table('partidas_control')->where('id', $partidaId)->update(['inicio_previsto' => $fecha?->toDateString()]);
    }
}
