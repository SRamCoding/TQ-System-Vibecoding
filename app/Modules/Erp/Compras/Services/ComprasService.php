<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Crm\Catalogo\Services\CatalogoService;
use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Models\Almacen;
use App\Modules\Erp\Compras\Models\CotizacionProveedor;
use App\Modules\Erp\Compras\Models\CuadroComparativo;
use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Models\OrdenLinea;
use App\Modules\Erp\Compras\Models\Recepcion;
use App\Modules\Erp\Compras\Models\Requerimiento;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use App\Modules\Erp\Compras\Models\TipoCompra;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Erp\Presupuestos\Services\RubrosEmpresaService;
use App\Modules\Nucleo\Imputacion\CentroDeCosto;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Services\NumeracionService;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * MVP rápido (ficha t3-compras): el flujo 2, de la necesidad al costo. El requerimiento declara tipo de compra e
 * imputación por línea; al aprobarse, lo que hay en almacén se reserva (y se atenderá con despacho) y lo demás va a
 * Compras. El cuadro comparativo deja escrita la decisión y su motivo; la orden compromete el costo en cada partida al
 * aprobarse (el exceso exige motivo); la recepción en obra (o la conformidad del servicio) lo ejecuta.
 */
final readonly class ComprasService
{
    public const string PERMISO_VER = 'erp.compras.ver';

    public const string PERMISO_REQUERIR = 'erp.compras.requerir';

    public const string PERMISO_APROBAR = 'erp.compras.aprobar';

    public const string PERMISO_COMPRAR = 'erp.compras.comprar';

    /** MV-145: aprobar órdenes desde el monto de Gerencia (regla «Una orden de compra mayor a … la aprueba …»). */
    public const string PERMISO_APROBAR_GERENCIA = 'erp.compras.aprobar-gerencia';

    /** MV-212: los códigos de los proyectos que toca un requerimiento (la tabla va con el alias `r`), para las consultas de otras pantallas. */
    public const string SQL_PROYECTOS = "(SELECT string_agg(DISTINCT pl.codigo, ' · ' ORDER BY pl.codigo) FROM requerimiento_lineas rl JOIN proyectos pl ON pl.id = rl.proyecto_id WHERE rl.requerimiento_id = r.id)";

    public const array ESTADOS_REQ = ['borrador' => 'Borrador', 'por_aprobar' => 'Por aprobar', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado', 'atendido' => 'Atendido'];

    public const array ESTADOS_ORDEN = ['borrador' => 'Borrador', 'aprobada' => 'Aprobada', 'recibida_parcial' => 'Recibida parcial', 'recibida' => 'Recibida', 'anulada' => 'Anulada'];

    /**
     * MV-212: el proyecto va en cada línea (`proyecto_id`; si la línea no lo trae, toma el «por defecto»). La cabecera
     * guarda el proyecto solo cuando todas las líneas son del mismo; si toca varios, queda vacía.
     *
     * @param  list<array{tipo: string, proyecto_id?: ?int, producto_id?: ?int, descripcion: string, unidad_medida_id: int, cantidad: string, precio_estimado?: ?string, partida_control_id?: ?int, motivo_id?: ?int}>  $lineas
     */
    public function crearRequerimiento(?int $proyectoId, string $descripcion, ?CarbonImmutable $necesidad, array $lineas, User $quien, ?string $origen = null): Requerimiento
    {
        if ($lineas === []) {
            throw new RuntimeException('El requerimiento lleva al menos una línea.');
        }

        $deLinea = fn (array $l): ?int => array_key_exists('proyecto_id', $l) ? $l['proyecto_id'] : $proyectoId;
        $toca = array_values(array_unique(array_map($deLinea, $lineas), SORT_REGULAR));

        foreach (array_values($lineas) as $i => $l) {
            $partida = $l['partida_control_id'] ?? null;

            if ($partida !== null && (int) DB::table('partidas_control')->where('id', $partida)->value('proyecto_id') !== (int) $deLinea($l)) {
                throw new RuntimeException('La partida de la línea '.($i + 1).' no es de su proyecto.');
            }
        }

        $cabecera = count($toca) === 1 ? $toca[0] : null;

        return DB::transaction(function () use ($cabecera, $deLinea, $descripcion, $necesidad, $lineas, $quien, $origen): Requerimiento {
            $req = Requerimiento::query()->create([
                'codigo' => $this->numero('requerimiento', 'REQ'), 'proyecto_id' => $cabecera, 'solicitante_user_id' => $quien->id,
                'descripcion' => trim($descripcion), 'fecha_necesidad' => $necesidad?->toDateString(), 'estado' => 'borrador', 'origen' => $origen,
            ]);

            foreach (array_values($lineas) as $i => $l) {
                $precio = $l['precio_estimado'] ?? null;

                if ($precio === null && ($l['producto_id'] ?? null) !== null) {
                    $vigente = app(CatalogoService::class)->precioVigente((int) $l['producto_id']);
                    $precio = $vigente?->costo ?? $vigente?->precio;
                }

                $req->lineas()->create([
                    'proyecto_id' => $deLinea($l),
                    'tipo_compra_id' => $this->tipo($l['tipo'])->id, 'producto_id' => $l['producto_id'] ?? null, 'descripcion' => trim($l['descripcion']),
                    'unidad_medida_id' => $l['unidad_medida_id'], 'cantidad' => $l['cantidad'], 'precio_estimado' => $precio ?? '0',
                    'partida_control_id' => $l['partida_control_id'] ?? null, 'motivo_id' => $l['motivo_id'] ?? null, 'orden' => $i + 1,
                    'centro_costo_id' => $l['centro_costo_id'] ?? null,
                ]);
            }

            return $req;
        });
    }

    /**
     * MV-212: los proyectos que toca el requerimiento, en el orden de sus líneas, y si lleva gasto directo.
     *
     * @return array{proyectos: list<object{id: int, codigo: string, nombre: string}>, directo: bool, corto: string, largo: string}
     */
    public function proyectosDe(Requerimiento $req): array
    {
        $ids = $req->lineas->pluck('proyecto_id')->unique();
        $filas = DB::table('proyectos')->whereIn('id', $ids->filter()->all() ?: [0])->orderBy('codigo')->get(['id', 'codigo', 'nombre'])->all();
        $directo = $filas === [] || $ids->contains(null);
        $y = $directo && $filas !== [] ? ' · y gasto directo' : '';

        return ['proyectos' => $filas, 'directo' => $directo,
            'corto' => match (count($filas)) {
                0 => 'Sin proyecto · gasto directo', 1 => $filas[0]->codigo.$y, default => count($filas).' proyectos: '.implode(' · ', array_column($filas, 'codigo')).$y
            },
            'largo' => match (count($filas)) {
                0 => 'Sin proyecto · gasto directo o Almacén Central', 1 => $filas[0]->codigo.' · '.$filas[0]->nombre.$y,
                default => count($filas).' proyectos: '.implode(' · ', array_map(fn (object $p): string => $p->codigo.' '.Str::limit($p->nombre, 38), $filas)).$y
            }];
    }

    /** Lo que hay disponible del producto en el almacén central (stock menos reservado). */
    public function stockDisponible(int $productoId): string
    {
        $s = DB::table('stock')->join('almacenes', 'almacenes.id', '=', 'stock.almacen_id')->where('almacenes.tipo', 'central')->where('producto_id', $productoId)->first(['cantidad', 'reservado']);

        return $s === null ? '0.000' : bcsub((string) $s->cantidad, (string) $s->reservado, 3);
    }

    /**
     * Cómo queda cada partida con el requerimiento (v4: «PC-04 quedaría al 91 % con la grúa»).
     *
     * @return array<int, array{proyecto: string, codigo: string, nombre: string, presupuestado: string, comprometido: string, este: string, porcentaje: ?string, excede: bool}>
     */
    public function vistaPrevia(Requerimiento $req): array
    {
        $porPartida = [];

        foreach ($req->lineas as $l) {
            if ($l->partida_control_id !== null) {
                $porPartida[$l->partida_control_id] = bcadd($porPartida[$l->partida_control_id] ?? '0', bcmul((string) $l->cantidad, (string) $l->precio_estimado, 2), 2);
            }
        }

        $resultado = [];

        foreach ($porPartida as $partidaId => $monto) {
            $s = app(PartidasService::class)->saldo($partidaId);
            $p = DB::table('partidas_control as c')->join('proyectos as y', 'y.id', '=', 'c.proyecto_id')->where('c.id', $partidaId)->first(['c.codigo', 'c.nombre', 'c.es_no_presupuestado', 'y.codigo as proyecto', 'y.nombre as proyecto_nombre']);
            $total = bcadd($s->comprometido, $monto, 2);
            $resultado[$partidaId] = [
                'proyecto' => $p->proyecto, 'proyecto_nombre' => $p->proyecto_nombre,
                'codigo' => $p->codigo, 'nombre' => $p->nombre, 'presupuestado' => $s->presupuestado, 'comprometido' => $s->comprometido, 'este' => $monto,
                'porcentaje' => bccomp($s->presupuestado, '0', 2) > 0 ? bcmul(bcdiv($total, $s->presupuestado, 6), '100', 0) : null,
                'excede' => ! $p->es_no_presupuestado && bccomp($monto, $s->disponible, 2) > 0,
            ];
        }

        uasort($resultado, fn (array $a, array $b): int => [$a['proyecto'], $a['codigo']] <=> [$b['proyecto'], $b['codigo']]);

        return $resultado;
    }

    public function enviar(int $reqId): Requerimiento
    {
        $req = $this->req($reqId, ['borrador', 'rechazado']);
        $sin = $req->lineas->filter(fn (RequerimientoLinea $l): bool => $l->partida_control_id === null && $l->centro_costo_id === null)->pluck('orden')->all();

        if ($sin !== []) {
            throw new RuntimeException('No se puede enviar: la línea '.implode(', ', $sin).' no tiene imputación.');
        }

        $req->update(['estado' => 'por_aprobar']);

        return $req;
    }

    /** Aprueba: el exceso exige motivo; lo que hay en almacén se reserva (comprometido a su costo) y lo demás va a Compras. */
    public function aprobar(int $reqId, ?string $motivoExceso, User $quien): Requerimiento
    {
        return DB::transaction(function () use ($reqId, $motivoExceso, $quien): Requerimiento {
            $req = $this->req($reqId, ['por_aprobar']);
            $excesos = array_filter($this->vistaPrevia($req), fn (array $p): bool => $p['excede']);

            if ($excesos !== [] && trim((string) $motivoExceso) === '') {
                throw new RuntimeException('Excede '.implode(', ', array_column($excesos, 'codigo')).': registra el motivo; nadie autoriza un sobrecosto sin saberlo.');
            }

            foreach ($req->lineas as $l) {
                if ($l->proyecto_id !== null && $l->producto_id !== null && $l->tipo->es_bien && bccomp($this->stockDisponible($l->producto_id), (string) $l->cantidad, 3) >= 0) {
                    $central = Almacen::query()->where('tipo', 'central')->firstOrFail();
                    $stock = DB::table('stock')->where('almacen_id', $central->id)->where('producto_id', $l->producto_id)->lockForUpdate()->first();
                    DB::table('stock')->where('id', $stock->id)->update(['reservado' => bcadd((string) $stock->reservado, (string) $l->cantidad, 3)]);
                    $l->update(['atencion' => 'despacho', 'estado' => 'reservada', 'precio_estimado' => $stock->costo_promedio]);
                    $this->movimiento($central->id, $l->producto_id, 'reserva', (string) $l->cantidad, (string) $stock->costo_promedio, $req->codigo, $l->proyecto_id);
                    $this->comprometer($l, bcadd(bcmul((string) $l->cantidad, (string) $stock->costo_promedio, 4), '0.005', 2));
                } else {
                    $l->update(['atencion' => 'compra', 'estado' => 'pendiente']);
                }
            }

            $req->update(['estado' => 'aprobado', 'motivo_exceso' => $excesos === [] ? null : $motivoExceso, 'aprobado_por' => $quien->id, 'aprobado_at' => Calendario::ahora()]);

            // Observación 10.2: lo reservado puede dejar el almacén bajo el mínimo.
            foreach ($req->lineas->where('estado', 'reservada') as $l) {
                app(AbastecerService::class)->reponer((int) $l->producto_id);
            }

            return $req->refresh();
        });
    }

    public function rechazar(int $reqId, string $comentario): void
    {
        if (trim($comentario) === '') {
            throw new RuntimeException('Rechazar exige comentario.');
        }

        $this->req($reqId, ['por_aprobar'])->update(['estado' => 'rechazado', 'comentario_rechazo' => trim($comentario)]);
    }

    /** Despacha a obra lo reservado: sale del almacén y el costo pasa a ejecutado. */
    public function despachar(int $lineaId, CarbonImmutable $fecha, array $series = []): void
    {
        DB::transaction(function () use ($lineaId, $fecha, $series): void {
            $l = RequerimientoLinea::query()->with('requerimiento')->lockForUpdate()->findOrFail($lineaId);

            if ($l->estado !== 'reservada') {
                throw new RuntimeException('Esa línea no está reservada en almacén.');
            }

            $central = Almacen::query()->where('tipo', 'central')->firstOrFail();
            // Observación 10.1: los ítems con serie dicen cuáles salen; el kardex lleva la salida con su saldo.
            $series = array_values(array_filter(array_map('trim', $series)));

            $hay = app(AlmacenService::class)->seriesEn($central->id, (int) $l->producto_id);

            if (DB::table('productos')->where('id', $l->producto_id)->value('requiere_serie') && ($hay !== [] || $series !== []) && count(array_unique($series)) !== (int) $l->cantidad) {
                throw new RuntimeException('Este ítem va con serie: elige la serie de cada unidad ('.(int) $l->cantidad.').');
            }

            app(AlmacenService::class)->aplicar($central->id, (int) $l->producto_id, 'salida', (string) $l->cantidad, null, 'Despacho '.$l->requerimiento->codigo,
                $l->proyecto_id, $fecha, ['partida_control_id' => $l->partida_control_id, 'series' => $series]);
            $stock = DB::table('stock')->where('almacen_id', $central->id)->where('producto_id', $l->producto_id)->first();
            DB::table('stock')->where('id', $stock->id)->update(['reservado' => bcsub((string) $stock->reservado, (string) $l->cantidad, 3)]);

            foreach ($series as $serie) {
                app(PostventaService::class)->moverSerie($serie, ['almacen_id' => null, 'proyecto_id' => $l->proyecto_id, 'estado' => 'despachada', 'despacho' => $fecha->toDateString()],
                    'despachada', 'Despachada a '.DB::table('proyectos')->where('id', $l->proyecto_id)->value('codigo').' · '.(DB::table('partidas_control')->where('id', $l->partida_control_id)->value('codigo') ?? ''), $l->requerimiento->codigo, $fecha);
            }
            app(ImputacionService::class)->mover($l, MomentoImputacion::Ejecutado, (string) app(ImputacionService::class)->de($l)?->monto_comprometido);
            $l->update(['estado' => 'despachada']);
            $this->cerrarSiAtendido($l->requerimiento);
        });
    }

    public function crearCuadro(int $reqId): CuadroComparativo
    {
        return DB::transaction(function () use ($reqId): CuadroComparativo {
            $req = $this->req($reqId, ['aprobado']);
            $lineas = $req->lineas->filter(fn (RequerimientoLinea $l): bool => $l->atencion === 'compra' && $l->estado === 'pendiente');

            if ($lineas->isEmpty()) {
                throw new RuntimeException('No quedan líneas por comprar.');
            }

            $cuadro = CuadroComparativo::query()->create(['codigo' => $this->numero('cuadro_comparativo', 'CC'), 'requerimiento_id' => $req->id, 'estado' => 'abierto']);
            $lineas->each->update(['estado' => 'en_cuadro', 'cuadro_id' => $cuadro->id]);

            return $cuadro;
        });
    }

    /** @param  array<int, string>  $precios  línea del requerimiento => precio unitario */
    public function agregarCotizacion(int $cuadroId, int $proveedorPartyId, int $plazoDias, string $formaPago, ?string $evaluacion, array $precios, ?string $condiciones = null, ?string $pdf = null): CotizacionProveedor
    {
        $cuadro = CuadroComparativo::query()->findOrFail($cuadroId);

        if ($cuadro->estado !== 'abierto') {
            throw new RuntimeException('El cuadro ya se adjudicó.');
        }

        return DB::transaction(function () use ($cuadro, $proveedorPartyId, $plazoDias, $formaPago, $evaluacion, $precios, $condiciones, $pdf): CotizacionProveedor {
            // MV-027: la oferta de proveedor lleva su numeración propia (OFP-001).
            $siguiente = (int) DB::table('cuadro_cotizaciones')->count() + 1;
            $c = $cuadro->cotizaciones()->create(['codigo' => sprintf('OFP-%03d', $siguiente), 'proveedor_party_id' => $proveedorPartyId, 'plazo_dias' => $plazoDias, 'forma_pago' => $formaPago, 'evaluacion' => $evaluacion,
                'condiciones' => $condiciones, 'pdf_ruta' => $pdf, 'respondida_at' => Calendario::ahora()]);

            foreach ($precios as $lineaId => $precio) {
                $c->precios()->create(['requerimiento_linea_id' => $lineaId, 'precio_unitario' => $precio]);
            }

            return $c;
        });
    }

    /** Adjudica con motivo obligatorio: la orden hereda líneas, imputaciones y los precios elegidos. */
    public function adjudicar(int $cuadroId, int $cotizacionId, string $motivo, ?string $lugar, ?CarbonImmutable $entrega, User $quien): Orden
    {
        if (trim($motivo) === '') {
            throw new RuntimeException('El motivo es obligatorio: dentro de seis meses alguien va a preguntar por qué se le compró a ese proveedor.');
        }

        return DB::transaction(function () use ($cuadroId, $cotizacionId, $motivo, $lugar, $entrega): Orden {
            $cuadro = CuadroComparativo::query()->lockForUpdate()->findOrFail($cuadroId);
            $cot = CotizacionProveedor::query()->with('precios')->findOrFail($cotizacionId);
            $req = Requerimiento::query()->findOrFail($cuadro->requerimiento_id);
            $cuadro->update(['estado' => 'adjudicado', 'cotizacion_elegida_id' => $cot->id, 'motivo' => trim($motivo)]);
            $lineas = [];

            foreach ($cot->precios as $p) {
                $l = RequerimientoLinea::query()->with('tipo')->findOrFail($p->requerimiento_linea_id);
                $lineas[] = ['requerimiento_linea_id' => $l->id, 'producto_id' => $l->producto_id, 'descripcion' => $l->descripcion, 'unidad_medida_id' => $l->unidad_medida_id,
                    'cantidad' => (string) $l->cantidad, 'precio_unitario' => (string) $p->precio_unitario, 'partida_control_id' => $l->partida_control_id, 'motivo_id' => $l->motivo_id, 'tipo' => $l->tipo,
                    'centro_costo_id' => $l->centro_costo_id, 'proyecto_id' => $l->proyecto_id];
                $l->update(['estado' => 'ordenada']);
            }

            $tipo = $lineas[0]['tipo'];
            // Observación 10.2: un cuadro que junta obras da una sola orden; cada línea sigue en su proyecto y partida.
            $proyectos = array_values(array_unique(array_column($lineas, 'proyecto_id')));
            DB::table('solicitudes_oferta')->where('cuadro_id', $cuadro->id)->whereNull('respondida_at')->update(['vence_at' => Calendario::ahora()]);

            return $this->guardarOrden($tipo, $cot->proveedor_party_id, (string) DB::table('parties')->where('id', $cot->proveedor_party_id)->value('razon_social'),
                $req->id, $cuadro->id, count($proyectos) === 1 ? $proyectos[0] : null, $cot->forma_pago, $lugar ?? ($proyectos === [null] ? 'Almacén Central' : null), $entrega ?? Calendario::ahora()->addDays($cot->plazo_dias), $lineas);
        });
    }

    /**
     * Una orden sin requerimiento ni cuadro (servicios recurrentes, la comisión de una carta fianza, compras menores).
     *
     * @param  list<array{descripcion: string, unidad_medida_id: int, cantidad: string, precio_unitario: string, partida_control_id?: ?int, centro_costo_id?: ?int, motivo_id?: ?int, comentario?: ?string, producto_id?: ?int}>  $lineas
     */
    public function ordenDirecta(string $tipo, ?int $proveedorPartyId, string $proveedorNombre, ?int $proyectoId, ?string $formaPago, array $lineas, ?CarbonImmutable $entrega = null): Orden
    {
        return DB::transaction(fn (): Orden => $this->guardarOrden($this->tipo($tipo), $proveedorPartyId, $proveedorNombre, null, null, $proyectoId, $formaPago, null, $entrega, $lineas));
    }

    /** Lo que excede cada partida si se aprueba la orden: [código => exceso]. */
    public function excesos(Orden $orden): array
    {
        $porPartida = [];

        foreach ($orden->lineas as $l) {
            if ($l->partida_control_id !== null) {
                $porPartida[$l->partida_control_id] = bcadd($porPartida[$l->partida_control_id] ?? '0', (string) $l->subtotal, 2);
            }
        }

        $excesos = [];

        foreach ($porPartida as $partidaId => $monto) {
            $p = DB::table('partidas_control')->where('id', $partidaId)->first(['codigo', 'es_no_presupuestado']);
            $disponible = app(PartidasService::class)->saldo($partidaId)->disponible;

            if (! $p->es_no_presupuestado && bccomp($monto, $disponible, 2) > 0) {
                $excesos[$p->codigo] = bcsub($monto, $disponible, 2);
            }
        }

        // Observación 21.6 (MV-183): lo que va a gasto directo (centro de costo) se controla con el saldo de la empresa.
        $directo = array_reduce($orden->lineas->all(), fn (string $t, $l): string => $l->partida_control_id === null && $l->centro_costo_id !== null && $l->producto_id === null ? bcadd($t, (string) $l->subtotal, 2) : $t, '0');
        if (bccomp($directo, '0', 2) > 0 && ($c = app(PresupuestoEmpresaService::class)->control(null, Calendario::ahora(), $directo))['excede']) {
            $excesos['el presupuesto de la empresa del mes'] = $c['exceso'];
        }

        return $excesos;
    }

    /** Al aprobarse, el monto de cada línea pasa a comprometido en su partida (o centro de costo). El exceso exige motivo. */
    public function aprobarOrden(int $ordenId, ?string $motivoExceso, User $quien): Orden
    {
        return DB::transaction(function () use ($ordenId, $motivoExceso, $quien): Orden {
            $orden = Orden::query()->with('lineas')->lockForUpdate()->findOrFail($ordenId);

            if ($orden->estado !== 'borrador') {
                throw new RuntimeException("La orden {$orden->codigo} ya está ".mb_strtolower(self::ESTADOS_ORDEN[$orden->estado]).'.');
            }

            // MV-145: quién aprueba según el monto (sin IGV): desde el de Gerencia, solo Gerencia; desde el del jefe, el jefe
            // del proyecto de la orden o Gerencia.
            $total = array_reduce($orden->lineas->all(), fn (string $a, $l): string => bcadd($a, (string) $l->subtotal, 2), '0');
            $this->revisarAprobador($orden->codigo, $total, $orden->proyecto_id, $quien);

            $excesos = $this->excesos($orden);

            if ($excesos !== [] && trim((string) $motivoExceso) === '') {
                throw new RuntimeException(implode(', ', array_map(fn (string $c, string $m): string => "excede {$c} en S/ ".number_format((float) $m, 2), array_keys($excesos), $excesos)).': la aprobación exige motivo.');
            }

            foreach ($orden->lineas as $l) {
                $this->comprometer($l, (string) $l->subtotal);
            }

            $orden->update(['estado' => 'aprobada', 'motivo_exceso' => $excesos === [] ? null : $motivoExceso, 'aprobado_por' => $quien->id, 'aprobado_at' => Calendario::ahora()]);

            // Observación 21.6 (MV-183): lo imputado a un centro de costo es gasto directo de la empresa (comprometido: la
            // orden; ejecutado: su pago). Un gasto por centro de costo y rubro (el rubro, por las palabras de la línea).
            $rubros = app(RubrosEmpresaService::class);
            $grupos = [];
            foreach ($orden->lineas as $l) {
                // Lo que tiene producto del catálogo entra al almacén (es stock, no gasto: se imputa al despacharse).
                if ($l->partida_control_id === null && $l->centro_costo_id !== null && $l->producto_id === null) {
                    $k = $l->centro_costo_id.'-'.$rubros->sugerirPara((string) $l->descripcion);
                    $grupos[$k] = ['cc' => (int) $l->centro_costo_id, 'rubro' => (int) explode('-', $k)[1], 'monto' => bcadd($grupos[$k]['monto'] ?? '0', (string) $l->subtotal, 2),
                        'desc' => $grupos[$k]['desc'] ?? (string) $l->descripcion];
                }
            }
            foreach ($grupos as $g) {
                app(PresupuestoEmpresaService::class)->registrarGasto('compra', ['tipo' => 'orden', 'id' => $orden->id, 'codigo' => $orden->codigo, 'url' => '/ordenes/'.$orden->id],
                    null, $g['rubro'], $g['cc'], Calendario::ahora(), $g['monto'], '0', $g['desc'], (string) $orden->proveedor_nombre, $motivoExceso ?? 'Aprobada en Compras');
            }

            return $orden->refresh();
        });
    }

    /**
     * MV-145: quién firma una orden según su monto (sin IGV): desde el de Gerencia, solo Gerencia; desde el del jefe, el
     * jefe del proyecto de la orden o Gerencia; debajo, quien aprueba en Compras. Observación 23.6 (MV-205): la misma
     * regla firma cada versión.
     *
     * @return array{clave: string, rol: string, desde: ?string}
     */
    public function firmante(string $total, ?int $proyectoId): array
    {
        $parametros = app(ParametrosService::class);

        if (bccomp($total, $parametros->decimal('compras.orden_aprueba_gerencia_desde'), 2) > 0) {
            return ['clave' => 'gerencia', 'rol' => 'Gerencia', 'desde' => $parametros->decimal('compras.orden_aprueba_gerencia_desde')];
        }

        if (bccomp($total, $parametros->decimal('compras.orden_aprueba_jefe_desde'), 2) > 0) {
            return ['clave' => 'jefe', 'rol' => 'Jefatura del proyecto', 'desde' => $parametros->decimal('compras.orden_aprueba_jefe_desde')];
        }

        return ['clave' => 'compras', 'rol' => 'Aprobación de Compras', 'desde' => null];
    }

    /** MV-145: rechaza si quien aprueba no es el firmante que pide el monto. */
    public function revisarAprobador(string $codigo, string $total, ?int $proyectoId, User $quien): void
    {
        $f = $this->firmante($total, $proyectoId);
        $esGerencia = $quien->can(self::PERMISO_APROBAR_GERENCIA);

        if (! $esGerencia && $f['clave'] === 'gerencia') {
            throw new RuntimeException("La orden {$codigo} pasa de S/ ".number_format((float) $f['desde'], 0).': la aprueba Gerencia.');
        }

        if (! $esGerencia && $f['clave'] === 'jefe' && (int) DB::table('proyectos')->where('id', $proyectoId)->value('jefe_proyecto_user_id') !== (int) $quien->id) {
            throw new RuntimeException("La orden {$codigo} pasa de S/ ".number_format((float) $f['desde'], 0).': la aprueba el jefe del proyecto.');
        }
    }

    /**
     * Recepción en obra o conformidad del servicio: el costo de lo recibido pasa a ejecutado. En almacén (sin
     * imputación a proyecto), entra al stock a su costo.
     *
     * @param  array<int, string>  $cantidades  línea de la orden => cantidad recibida
     */
    public function recibir(int $ordenId, array $cantidades, CarbonImmutable $fecha, ?string $guia, string $lugar = 'obra', ?string $observacion = null, array $series = [], ?string $problema = null, array $productos = []): Recepcion
    {
        return DB::transaction(function () use ($ordenId, $cantidades, $fecha, $guia, $lugar, $observacion, $series, $problema, $productos): Recepcion {
            $orden = Orden::query()->with('lineas')->lockForUpdate()->findOrFail($ordenId);

            if (! in_array($orden->estado, ['aprobada', 'recibida_parcial'], true)) {
                throw new RuntimeException('Solo se recibe una orden aprobada.');
            }

            $rec = Recepcion::query()->create(['codigo' => $this->numero('recepcion', 'REC'), 'orden_id' => $orden->id, 'fecha' => $fecha->toDateString(), 'guia' => $guia, 'lugar' => $lugar, 'observacion' => $observacion,
                // MV-163: si llegó con problema (atrasada, incompleta, mala calidad), la orden pregunta qué aprendimos.
                'problema' => in_array($problema, ['atrasada', 'incompleta', 'calidad'], true) ? $problema : null]);

            foreach ($orden->lineas as $l) {
                $cantidad = (string) ($cantidades[$l->id] ?? '0');

                if (bccomp($cantidad, '0', 3) <= 0) {
                    continue;
                }

                if (bccomp(bcadd((string) $l->cantidad_recibida, $cantidad, 3), (string) $l->cantidad, 3) > 0) {
                    throw new RuntimeException("{$l->descripcion}: se recibe más de lo pedido.");
                }

                DB::table('recepcion_lineas')->insert(['recepcion_id' => $rec->id, 'orden_linea_id' => $l->id, 'cantidad' => $cantidad]);
                // MV-230: la línea escrita a mano queda ligada al producto que se dijo al recibir.
                if ($l->producto_id === null && $lugar === 'almacen' && isset($productos[$l->id])) {
                    $l->update(['producto_id' => $productos[$l->id]]);
                }

                $l->update(['cantidad_recibida' => bcadd((string) $l->cantidad_recibida, $cantidad, 3)]);

                if ($lugar === 'almacen' && $l->producto_id !== null) {
                    // Observación 10.1: los ítems con serie piden la serie de cada unidad (única en el sistema; Postventa).
                    $suyas = array_values(array_filter(array_map('trim', (array) ($series[$l->id] ?? []))));

                    if (DB::table('productos')->where('id', $l->producto_id)->value('requiere_serie')) {
                        if (count(array_unique($suyas)) !== (int) $cantidad) {
                            throw new RuntimeException("{$l->descripcion}: va con serie; escribe una serie por unidad (".(int) $cantidad.').');
                        }

                        app(PostventaService::class)->ingresar((int) $l->producto_id, $suyas, $orden->id, $fecha, 'Almacén Central'.($guia ? " · guía {$guia}" : ''));
                    }

                    $this->ingresoStock((int) $l->producto_id, $cantidad, (string) $l->precio_unitario, $orden->codigo, $fecha, $guia, $suyas);
                }

                if ($l->partida_control_id !== null || $l->centro_costo_id !== null) {
                    $ejecutado = bccomp($l->cantidad_recibida, (string) $l->cantidad, 3) === 0
                        ? bcsub((string) $l->subtotal, (string) app(ImputacionService::class)->de($l)?->monto_ejecutado, 2)
                        : bcadd(bcmul($cantidad, (string) $l->precio_unitario, 4), '0.005', 2);
                    app(ImputacionService::class)->mover($l, MomentoImputacion::Ejecutado, $ejecutado);
                }
            }

            $completa = $orden->lineas->every(fn (OrdenLinea $l): bool => bccomp((string) $l->refresh()->cantidad_recibida, (string) $l->cantidad, 3) === 0);
            $orden->update(['estado' => $completa ? 'recibida' : 'recibida_parcial']);

            return $rec;
        });
    }

    /** MVP rápido: el pago de lo ejecutado (hasta que Tesorería pague de verdad, tramo 5). */
    public function pagar(int $ordenId): void
    {
        app(PresupuestoEmpresaService::class)->pagado('orden', $ordenId);
        foreach (Orden::query()->findOrFail($ordenId)->lineas as $l) {
            $imp = app(ImputacionService::class)->de($l);
            $falta = $imp === null ? '0' : bcsub((string) $imp->monto_ejecutado, (string) $imp->monto_pagado, 2);

            if (bccomp($falta, '0', 2) > 0) {
                app(ImputacionService::class)->mover($l, MomentoImputacion::Pagado, $falta);
            }
        }
    }

    /** Observación 10.1: entra al Almacén Central por una orden (nunca sin orden), con su línea en el kardex. */
    public function ingresoStock(int $productoId, string $cantidad, string $costo, string $documento, CarbonImmutable $fecha, ?string $guia = null, array $series = []): void
    {
        $almacen = app(AlmacenService::class);
        $almacen->aplicar($almacen->central(), $productoId, 'ingreso', $cantidad, $costo, $documento, null, $fecha, ['referencia' => $guia ? "Guía {$guia}" : null, 'series' => $series]);
    }

    /** @param  list<array<string, mixed>>  $lineas */
    private function guardarOrden(TipoCompra $tipo, ?int $proveedorPartyId, string $proveedorNombre, ?int $reqId, ?int $cuadroId, ?int $proyectoId, ?string $formaPago, ?string $lugar, ?CarbonImmutable $entrega, array $lineas): Orden
    {
        $clase = $tipo->es_bien ? 'compra' : 'servicio';
        $orden = Orden::query()->create([
            'codigo' => $this->numero('orden', $clase === 'compra' ? 'OC' : 'OS'), 'clase' => $clase, 'tipo_compra_id' => $tipo->id,
            'proveedor_party_id' => $proveedorPartyId, 'proveedor_nombre' => $proveedorNombre, 'requerimiento_id' => $reqId, 'cuadro_id' => $cuadroId,
            'proyecto_id' => $proyectoId, 'estado' => 'borrador', 'fecha' => Calendario::hoy(), 'entrega_pactada' => $entrega?->toDateString(),
            'lugar_entrega' => $lugar, 'forma_pago' => $formaPago, 'entrega_original' => $entrega?->toDateString(),
        ]);

        foreach ($lineas as $l) {
            // Observación 10.2: si hay acuerdo de precio vigente con ese proveedor para el ítem, el precio se aplica solo.
            $acuerdo = $proveedorPartyId !== null && ($l['producto_id'] ?? null) !== null ? app(PreciosService::class)->acuerdo($proveedorPartyId, (int) $l['producto_id']) : null;

            if ($acuerdo !== null) {
                $l['precio_unitario'] = (string) $acuerdo->precio;
            }

            $orden->lineas()->create([
                'requerimiento_linea_id' => $l['requerimiento_linea_id'] ?? null, 'producto_id' => $l['producto_id'] ?? null, 'descripcion' => $l['descripcion'],
                'unidad_medida_id' => $l['unidad_medida_id'], 'cantidad' => $l['cantidad'], 'precio_unitario' => $l['precio_unitario'],
                'subtotal' => bcadd(bcmul((string) $l['cantidad'], (string) $l['precio_unitario'], 4), '0.005', 2),
                'partida_control_id' => $l['partida_control_id'] ?? null, 'centro_costo_id' => $l['centro_costo_id'] ?? null,
                'motivo_id' => $l['motivo_id'] ?? null, 'comentario' => $l['comentario'] ?? null, 'acuerdo_precio_id' => $acuerdo?->id,
            ]);
        }

        return $orden;
    }

    /** El monto comprometido de una línea (de orden o de requerimiento) en su partida o centro de costo. */
    public function comprometer(Model $linea, string $monto): void
    {
        $partidaId = $linea->getAttribute('partida_control_id');
        $destino = $partidaId !== null
            ? app(PartidasService::class)->destino((int) $partidaId, $linea->getAttribute('motivo_id'), $linea->getAttribute('comentario') ?? ($linea->getAttribute('motivo_id') === null ? null : $linea->getAttribute('descripcion')))
            : new CentroDeCosto((int) $linea->getAttribute('centro_costo_id'));
        $imputaciones = app(ImputacionService::class);
        $imputaciones->destinar($linea, $destino, Calendario::ahora(), 'PEN');
        $imputaciones->mover($linea, MomentoImputacion::Comprometido, $monto);
    }

    private function cerrarSiAtendido(Requerimiento $req): void
    {
        if ($req->lineas()->whereNotIn('estado', ['despachada', 'ordenada'])->doesntExist()) {
            $req->update(['estado' => 'atendido']);
        }
    }

    private function movimiento(int $almacenId, int $productoId, string $tipo, string $cantidad, string $costo, string $documento, ?int $proyectoId, ?CarbonImmutable $fecha = null): void
    {
        DB::table('movimientos_almacen')->insert(['almacen_id' => $almacenId, 'producto_id' => $productoId, 'tipo' => $tipo, 'cantidad' => $cantidad, 'costo_unitario' => $costo,
            'documento' => $documento, 'proyecto_id' => $proyectoId, 'fecha' => ($fecha ?? Calendario::ahora())->toDateString(), 'created_by' => auth()->id() ?? 1, 'created_at' => now()]);
    }

    private function tipo(string $codigo): TipoCompra
    {
        return TipoCompra::query()->where('codigo', $codigo)->first() ?? throw new RuntimeException("Tipo de compra desconocido: {$codigo}.");
    }

    /** @param  list<string>  $estados */
    private function req(int $id, array $estados): Requerimiento
    {
        $req = Requerimiento::query()->with('lineas.tipo')->lockForUpdate()->findOrFail($id);

        if (! in_array($req->estado, $estados, true)) {
            throw new RuntimeException("El requerimiento {$req->codigo} está ".mb_strtolower(self::ESTADOS_REQ[$req->estado]).'.');
        }

        return $req;
    }

    private function numero(string $tipo, string $serie): string
    {
        return app(NumeracionService::class)->siguiente($tipo, new FormatoNumeracion($serie), Calendario::ahora());
    }
}
