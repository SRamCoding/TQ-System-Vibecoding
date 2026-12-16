<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Models\OrdenLinea;
use App\Modules\Erp\Compras\Models\Requerimiento;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 23.7 (MV-206): lo que muestran las dos portadas de Abastecer, cada una con su pregunta.
 * Requerimientos: qué pidió la obra y cuánto falta (cada requerimiento junta sus órdenes, sin fusionarlas, y resume
 * cada producto: pedido, ordenado, recibido y falta, con sus avisos). Órdenes: qué le pedimos a cada proveedor y en qué
 * va (con su versión y la que está por aprobar). Los filtros van en la columna de la izquierda (MV-199), el primero el
 * proyecto, con «Gasto directo» (lo que no es de un proyecto).
 */
final class TableroAbastecerService
{
    /** Los estados de la orden como los ve la portada (la orden en borrador es la versión 1 por aprobar). */
    public const array ESTADOS_ORDEN = ['borrador' => 'Por aprobar', 'aprobada' => 'Aprobada', 'recibida_parcial' => 'Recibida en parte', 'recibida' => 'Recibida', 'anulada' => 'Anulada'];

    public const array ESTADOS_ORDEN_POR_DEFECTO = ['borrador', 'aprobada', 'recibida_parcial'];

    public const array ESTADOS_REQ_POR_DEFECTO = ['borrador', 'por_aprobar', 'aprobado'];

    public const array TONO_ORDEN = VersionesOrdenService::TONO_ORDEN;

    /** @var array<int, array<string, mixed>> */
    private array $filas = [];

    // ── Órdenes ──────────────────────────────────────────────────────────────────────────────────────────────────

    /** Cada orden como fila de la portada (con su versión, la que está en curso, su entrega y cuánto se recibió). */
    public function filaOrden(Orden $o): array
    {
        if (isset($this->filas[$o->id])) {
            return $this->filas[$o->id];
        }

        $total = array_reduce($o->lineas->all(), fn (string $t, OrdenLinea $l): string => bcadd($t, (string) $l->subtotal, 2), '0.00');
        $recibido = array_reduce($o->lineas->all(), fn (string $t, OrdenLinea $l): string => bcadd($t, bcmul((string) min((float) $l->cantidad_recibida, (float) $l->cantidad), (string) $l->precio_unitario, 2), 2), '0.00');
        $curso = DB::table('orden_versiones')->where('orden_id', $o->id)->whereIn('estado', ['borrador', 'por_aprobar'])->orderByDesc('numero')->first(['numero', 'estado']);
        $entrega = app(AbastecerService::class)->entrega($o);
        $req = $o->requerimiento_id === null ? null : DB::table('requerimientos')->where('id', $o->requerimiento_id)->first(['id', 'codigo', 'descripcion']);

        return $this->filas[$o->id] = [
            'id' => $o->id, 'codigo' => $o->codigo, 'version' => (int) $o->version, 'curso' => $curso === null ? null : ['numero' => (int) $curso->numero, 'estado' => $curso->estado],
            'proveedor' => $o->proveedor_nombre, 'proveedor_id' => $o->proveedor_party_id, 'req' => $req, 'proyecto_id' => $o->proyecto_id, 'estado' => $o->estado,
            'etiqueta' => self::ESTADOS_ORDEN[$o->estado] ?? $o->estado, 'tono' => self::TONO_ORDEN[$o->estado] ?? 'gris', 'total' => $total,
            'pct' => bccomp($total, '0', 2) > 0 ? (int) round((float) bcdiv($recibido, $total, 4) * 100) : 0, 'entrega' => $entrega, 'vencida' => $entrega['estado'] === 'atrasada',
            'pactada' => $o->entrega_pactada, 'que' => $o->lineas->pluck('descripcion')->take(3)->implode(', '), 'mia' => (int) $o->created_by === (int) auth()->id(),
            'nota' => $curso === null ? null : "versión {$curso->numero} ".($curso->estado === 'por_aprobar' ? 'por aprobar' : 'en borrador'),
            'anio' => (int) $o->fecha?->format('Y'), 'buscable' => mb_strtolower($o->codigo.' '.$o->proveedor_nombre.' '.($req?->codigo ?? '').' '.($req?->descripcion ?? '').' '.$o->lineas->pluck('descripcion')->implode(' ')),
        ];
    }

    /** @return list<array<string, mixed>> todas las órdenes como filas, de la más nueva a la más vieja */
    public function ordenes(): array
    {
        return Orden::query()->with('lineas')->orderByDesc('id')->get()->map(fn (Orden $o): array => $this->filaOrden($o))->all();
    }

    /**
     * @param  array{proyecto: string, estados: list<string>, proveedor: ?int, avisos: list<string>, anio: ?int}  $f
     * @return list<array<string, mixed>>
     */
    public function filtrarOrdenes(array $filas, array $f, string $buscar, array $sin = []): array
    {
        $q = mb_strtolower(trim($buscar));

        return array_values(array_filter($filas, fn (array $r): bool => ($q === '' || str_contains($r['buscable'], $q))
            && (in_array('proyecto', $sin, true) || $this->deProyecto($r['proyecto_id'], $f['proyecto']))
            && (in_array('estado', $sin, true) || $f['estados'] === [] || in_array($r['estado'], $f['estados'], true))
            && ($f['proveedor'] === null || (int) $r['proveedor_id'] === $f['proveedor'])
            && ($f['anio'] === null || $r['anio'] === $f['anio'])
            && (in_array('avisos', $sin, true) || $this->conAvisos($r, $f['avisos']))));
    }

    /** Las opciones de la columna de filtros, con su cantidad (cada grupo cuenta con los demás filtros puestos). */
    public function opcionesOrdenes(array $filas, array $f, string $buscar): array
    {
        $porProyecto = $this->filtrarOrdenes($filas, $f, $buscar, ['proyecto']);
        $porEstado = $this->filtrarOrdenes($filas, $f, $buscar, ['estado']);
        $porAviso = $this->filtrarOrdenes($filas, $f, $buscar, ['avisos']);

        return [
            'proyectos' => $this->opcionesProyecto(array_column($porProyecto, 'proyecto_id'), array_column($filas, 'proyecto_id')),
            'estados' => array_map(fn (string $k, string $e): array => ['clave' => $k, 'etiqueta' => $e, 'tono' => self::TONO_ORDEN[$k], 'cantidad' => count(array_filter($porEstado, fn (array $r): bool => $r['estado'] === $k))], array_keys(self::ESTADOS_ORDEN), self::ESTADOS_ORDEN),
            'avisos' => [
                ['clave' => 'vencida', 'etiqueta' => 'Entrega vencida', 'tono' => 'coral', 'cantidad' => count(array_filter($porAviso, fn (array $r): bool => $r['vencida']))],
                ['clave' => 'version', 'etiqueta' => 'Con versión por aprobar', 'tono' => 'ambar', 'cantidad' => count(array_filter($porAviso, fn (array $r): bool => $r['curso'] !== null || $r['estado'] === 'borrador'))],
                ['clave' => 'mias', 'etiqueta' => 'Solo mías', 'tono' => null, 'cantidad' => count(array_filter($porAviso, fn (array $r): bool => $r['mia']))],
            ],
            'proveedores' => collect($filas)->filter(fn (array $r): bool => $r['proveedor_id'] !== null)->mapWithKeys(fn (array $r): array => [$r['proveedor_id'] => $r['proveedor']])->sort()->all(),
            'anios' => collect($filas)->pluck('anio')->filter()->unique()->sortDesc()->values()->all(),
        ];
    }

    // ── Requerimientos ───────────────────────────────────────────────────────────────────────────────────────────

    /** Las órdenes de un requerimiento: las suyas y las que llevan alguna de sus líneas (un cuadro que juntó obras). */
    public function ordenesDe(Requerimiento $r): array
    {
        $lineas = $r->lineas->pluck('id')->all();

        return Orden::query()->with('lineas')->where(fn ($q) => $q->where('requerimiento_id', $r->id)->orWhereIn('id', OrdenLinea::query()->whereIn('requerimiento_linea_id', $lineas ?: [0])->select('orden_id')))
            ->orderBy('id')->get()->all();
    }

    /**
     * El requerimiento con sus órdenes y el resumen por producto sumando todas ellas: pedido, ordenado, recibido,
     * falta, la barra y los avisos de cada línea.
     *
     * @return array<string, mixed>
     */
    public function resumen(Requerimiento $r, string $proyecto = 'todos'): array
    {
        $todas = $r->lineas->sortBy('orden');
        $toca = array_values(array_unique($todas->pluck('proyecto_id')->all(), SORT_REGULAR));
        // MV-212: en la carpeta de un proyecto cuentan solo sus líneas (y las órdenes que las llevan).
        $solo = $proyecto !== 'todos' && count($toca) > 1;
        $suyasDeEl = $solo ? $todas->filter(fn (RequerimientoLinea $l): bool => $this->deProyecto($l->proyecto_id, $proyecto)) : $todas;
        $ordenes = $this->ordenesDe($r);

        if ($solo) {
            $ids = $suyasDeEl->pluck('id')->all();
            $ordenes = array_values(array_filter($ordenes, fn (Orden $o): bool => $o->lineas->whereIn('requerimiento_linea_id', $ids)->isNotEmpty()));
        }

        $filas = array_map(fn (Orden $o): array => $this->filaOrden($o), $ordenes);
        $porLinea = [];

        foreach ($ordenes as $o) {
            foreach ($o->lineas as $l) {
                if ($l->requerimiento_linea_id !== null && $o->estado !== 'anulada') {
                    $porLinea[$l->requerimiento_linea_id][] = ['o' => $o, 'l' => $l];
                }
            }
        }

        $lineas = [];
        [$estimado, $ordenadoMonto, $pesoOrd, $pesoRec] = ['0.00', '0.00', '0', '0'];

        foreach ($suyasDeEl as $rl) {
            $suyas = $porLinea[$rl->id] ?? [];
            $pedido = (string) $rl->cantidad;
            $despacho = $rl->atencion === 'despacho';
            $ordenado = $despacho ? $pedido : array_reduce($suyas, fn (string $t, array $x): string => bcadd($t, (string) $x['l']->cantidad, 3), '0');
            $recibido = $despacho ? ($rl->estado === 'despachada' ? $pedido : '0') : array_reduce($suyas, fn (string $t, array $x): string => bcadd($t, (string) $x['l']->cantidad_recibida, 3), '0');
            $falta = bccomp($recibido, $pedido, 3) >= 0 ? '0' : bcsub($pedido, $recibido, 3);
            $monto = bcmul($pedido, (string) $rl->precio_estimado, 2);
            $estimado = bcadd($estimado, $monto, 2);
            $ordenadoMonto = bcadd($ordenadoMonto, array_reduce($suyas, fn (string $t, array $x): string => bcadd($t, (string) $x['l']->subtotal, 2), '0'), 2);
            $pOrd = bccomp($pedido, '0', 3) > 0 ? min(1.0, (float) $ordenado / (float) $pedido) : 0.0;
            $pRec = bccomp($pedido, '0', 3) > 0 ? min(1.0, (float) $recibido / (float) $pedido) : 0.0;
            $pesoOrd = bcadd($pesoOrd, bcmul($monto, (string) $pOrd, 4), 4);
            $pesoRec = bcadd($pesoRec, bcmul($monto, (string) $pRec, 4), 4);

            $avisos = $this->avisosDeLinea($rl, $suyas, $pedido, $ordenado);
            $quedo = match (true) {
                bccomp($falta, '0', 3) === 0 => ['Completo', 'verde'],
                $despacho => [$rl->estado === 'reservada' ? 'Reservado en almacén' : 'Del almacén', 'acento'],
                bccomp($ordenado, '0', 3) === 0 => [$rl->estado === 'en_cuadro' ? 'En cuadro comparativo' : 'Por comprar', 'gris'],
                bccomp($recibido, '0', 3) > 0 || bccomp($ordenado, $pedido, 3) < 0 => ['En parte', 'ambar'],
                default => ['Con orden', 'acento'],
            };

            $lineas[] = ['id' => $rl->id, 'proyecto_id' => $rl->proyecto_id, 'descripcion' => $rl->descripcion, 'unidad' => (string) DB::table('unidades_medida')->where('id', $rl->unidad_medida_id)->value('codigo'),
                'pedido' => $pedido, 'ordenado' => $ordenado, 'recibido' => $recibido, 'falta' => $falta, 'pOrd' => (int) round($pOrd * 100), 'pRec' => (int) round($pRec * 100),
                'avisos' => $avisos, 'quedo' => $quedo, 'despacho' => $despacho, 'producto_id' => $rl->producto_id, 'partida_control_id' => $rl->partida_control_id, 'centro_costo_id' => $rl->centro_costo_id,
                'ordenes' => array_values(array_unique(array_map(fn (array $x): string => $x['o']->codigo, $suyas))),
                'sinOrden' => ! $despacho && bccomp($ordenado, $pedido, 3) < 0];
        }

        $proveedores = array_values(array_unique(array_filter(array_column($filas, 'proveedor_id'))));

        $tambien = array_map(fn (?int $p): string => $p === null ? 'gasto directo' : (string) DB::table('proyectos')->where('id', $p)->value('codigo'),
            $solo ? array_values(array_filter($toca, fn (?int $p): bool => ! $this->deProyecto($p, $proyecto))) : []);

        return ['r' => $r, 'toca' => $toca, 'tambien' => $tambien, 'donde' => app(ComprasService::class)->proyectosDe($r), 'ordenes' => $filas, 'lineas' => $lineas, 'estimado' => $estimado, 'ordenadoMonto' => $ordenadoMonto,
            'pctOrdenado' => bccomp($estimado, '0', 2) > 0 ? (int) round((float) bcdiv($pesoOrd, $estimado, 4) * 100) : 0,
            'pctRecibido' => bccomp($estimado, '0', 2) > 0 ? (int) round((float) bcdiv($pesoRec, $estimado, 4) * 100) : 0,
            'porOrdenar' => count(array_filter($lineas, fn (array $l): bool => $l['sinOrden'])),
            'porAprobar' => count(array_filter($filas, fn (array $o): bool => $o['curso'] !== null || $o['estado'] === 'borrador')),
            'vencida' => count(array_filter($filas, fn (array $o): bool => $o['vencida'])) > 0, 'proveedores' => $proveedores,
            'completo' => $lineas !== [] && count(array_filter($lineas, fn (array $l): bool => bccomp($l['falta'], '0', 3) > 0)) === 0,
            'buscable' => mb_strtolower($r->codigo.' '.$r->descripcion.' '.implode(' ', array_column($lineas, 'descripcion')).' '.implode(' ', array_column($filas, 'codigo')))];
    }

    /** @return list<array<string, mixed>> los requerimientos, cada uno con su resumen (sin los de reposición en borrador del almacén) */
    public function requerimientos(string $proyecto = 'todos'): array
    {
        return Requerimiento::query()->with(['lineas', 'solicitante'])->orderByDesc('id')->get()->map(fn (Requerimiento $r): array => $this->resumen($r, $r->lineas->contains(fn (RequerimientoLinea $l): bool => $this->deProyecto($l->proyecto_id, $proyecto)) ? $proyecto : 'todos'))->all();
    }

    /** @param  array{proyecto: string, estados: list<string>, avance: list<string>, proveedor: ?int, avisos: list<string>, anio: ?int}  $f */
    public function filtrarRequerimientos(array $todos, array $f, string $buscar, array $sin = []): array
    {
        $q = mb_strtolower(trim($buscar));

        return array_values(array_filter($todos, fn (array $x): bool => ($q === '' || str_contains($x['buscable'], $q))
            && (in_array('proyecto', $sin, true) || $this->tocaProyecto($x['toca'], $f['proyecto']))
            && (in_array('estado', $sin, true) || $f['estados'] === [] || in_array($x['r']->estado, $f['estados'], true))
            && (in_array('avance', $sin, true) || $f['avance'] === [] || (in_array('sin_ordenar', $f['avance'], true) && $x['porOrdenar'] > 0 && $x['r']->estado === 'aprobado') || (in_array('completo', $f['avance'], true) && $x['completo']))
            && ($f['proveedor'] === null || in_array($f['proveedor'], $x['proveedores'], false))
            && ($f['anio'] === null || (int) $x['r']->created_at?->format('Y') === $f['anio'])
            && (in_array('avisos', $sin, true) || $f['avisos'] === [] || (in_array('vencida', $f['avisos'], true) && $x['vencida']) || (in_array('version', $f['avisos'], true) && $x['porAprobar'] > 0))));
    }

    public function opcionesRequerimientos(array $todos, array $f, string $buscar): array
    {
        $porProyecto = $this->filtrarRequerimientos($todos, $f, $buscar, ['proyecto']);
        $porEstado = $this->filtrarRequerimientos($todos, $f, $buscar, ['estado']);
        $porAvance = $this->filtrarRequerimientos($todos, $f, $buscar, ['avance']);
        $porAviso = $this->filtrarRequerimientos($todos, $f, $buscar, ['avisos']);
        $tonos = ['borrador' => 'gris', 'por_aprobar' => 'ambar', 'aprobado' => 'acento', 'atendido' => 'verde', 'rechazado' => 'gris'];

        return [
            'proyectos' => $this->opcionesProyecto(array_merge([], ...array_column($porProyecto, 'toca')), array_merge([], ...array_column($todos, 'toca')), count($porProyecto)),
            'estados' => array_map(fn (string $k, string $e): array => ['clave' => $k, 'etiqueta' => $e, 'tono' => $tonos[$k], 'cantidad' => count(array_filter($porEstado, fn (array $x): bool => $x['r']->estado === $k))], array_keys(ComprasService::ESTADOS_REQ), ComprasService::ESTADOS_REQ),
            'avance' => [
                ['clave' => 'sin_ordenar', 'etiqueta' => 'Con productos sin ordenar', 'cantidad' => count(array_filter($porAvance, fn (array $x): bool => $x['porOrdenar'] > 0 && $x['r']->estado === 'aprobado'))],
                ['clave' => 'completo', 'etiqueta' => 'Completo', 'cantidad' => count(array_filter($porAvance, fn (array $x): bool => $x['completo']))],
            ],
            'avisos' => [
                ['clave' => 'vencida', 'etiqueta' => 'Entrega vencida', 'tono' => 'coral', 'cantidad' => count(array_filter($porAviso, fn (array $x): bool => $x['vencida']))],
                ['clave' => 'version', 'etiqueta' => 'Orden con versión por aprobar', 'tono' => 'ambar', 'cantidad' => count(array_filter($porAviso, fn (array $x): bool => $x['porAprobar'] > 0))],
            ],
            'proveedores' => DB::table('parties')->whereIn('id', array_merge([0], ...array_map(fn (array $x): array => $x['proveedores'], $todos)))->orderBy('razon_social')->pluck('razon_social', 'id')->all(),
            'anios' => collect($todos)->map(fn (array $x): int => (int) $x['r']->created_at?->format('Y'))->filter()->unique()->sortDesc()->values()->all(),
        ];
    }

    /**
     * La historia del requerimiento: creado, aprobado, sus órdenes aprobadas, las versiones (enviadas a aprobar,
     * aprobadas, enviadas al proveedor) y las recepciones; de la más nueva a la más vieja.
     *
     * @return list<array{fecha: CarbonImmutable, texto: string}>
     */
    public function historia(Requerimiento $r, array $ordenes): array
    {
        $h = [['fecha' => CarbonImmutable::parse($r->created_at), 'texto' => 'Requerimiento creado'.($r->solicitante ? ' por '.$r->solicitante->name : '')]];

        if ($r->aprobado_at !== null) {
            $h[] = ['fecha' => CarbonImmutable::parse($r->aprobado_at), 'texto' => 'Requerimiento aprobado'];
        }

        foreach ($ordenes as $o) {
            $h[] = ['fecha' => CarbonImmutable::parse($o->created_at), 'texto' => "Nació {$o->codigo} ({$o->proveedor_nombre})"];

            foreach (DB::table('orden_versiones')->where('orden_id', $o->id)->orderBy('numero')->get() as $v) {
                if ($v->numero === 1 && $v->aprobado_at !== null) {
                    $h[] = ['fecha' => CarbonImmutable::parse($v->aprobado_at), 'texto' => "{$o->codigo} aprobada"];
                }
                if ($v->numero > 1 && $v->enviada_aprobar_at !== null) {
                    $h[] = ['fecha' => CarbonImmutable::parse($v->enviada_aprobar_at), 'texto' => "Versión {$v->numero} de {$o->codigo} enviada a aprobar"];
                }
                if ($v->numero > 1 && $v->aprobado_at !== null) {
                    $h[] = ['fecha' => CarbonImmutable::parse($v->aprobado_at), 'texto' => "Versión {$v->numero} de {$o->codigo} aprobada"];
                }
                if ($v->enviada_proveedor_at !== null) {
                    $h[] = ['fecha' => CarbonImmutable::parse($v->enviada_proveedor_at), 'texto' => "Versión {$v->numero} de {$o->codigo} enviada al proveedor"];
                }
            }

            if (! DB::table('orden_versiones')->where('orden_id', $o->id)->where('numero', 1)->exists() && $o->aprobado_at !== null) {
                $h[] = ['fecha' => CarbonImmutable::parse($o->aprobado_at), 'texto' => "{$o->codigo} aprobada"];
            }

            foreach (DB::table('recepciones')->where('orden_id', $o->id)->orderBy('fecha')->get() as $rec) {
                $que = DB::table('recepcion_lineas as rl')->join('orden_lineas as l', 'l.id', '=', 'rl.orden_linea_id')->where('rl.recepcion_id', $rec->id)
                    ->get(['rl.cantidad', 'l.descripcion'])->map(fn (object $x): string => VersionesOrdenService::numero((string) $x->cantidad).' '.mb_strtolower($x->descripcion))->implode(', ');
                $h[] = ['fecha' => CarbonImmutable::parse($rec->fecha)->setTime(12, 0), 'texto' => "Recepción de {$o->codigo}: {$que}"];
            }
        }

        usort($h, fn (array $a, array $b): int => $b['fecha'] <=> $a['fecha']);

        return $h;
    }

    /** Los avisos de una línea: «Sin orden todavía», «Faltan ordenar N», «Subió de 20 a 24 en la versión 2», entrega vencida. */
    private function avisosDeLinea(RequerimientoLinea $rl, array $suyas, string $pedido, string $ordenado): array
    {
        $avisos = [];

        if ($rl->atencion === 'compra' && $suyas === []) {
            $avisos[] = ['texto' => $rl->estado === 'en_cuadro' ? 'Sin orden todavía · en cuadro comparativo' : 'Sin orden todavía', 'tono' => 'ambar'];
        } elseif ($suyas !== [] && bccomp($ordenado, $pedido, 3) < 0) {
            $avisos[] = ['texto' => 'Faltan ordenar '.VersionesOrdenService::numero(bcsub($pedido, $ordenado, 3)), 'tono' => 'ambar'];
        }

        foreach ($suyas as $x) {
            $vl = DB::table('orden_version_lineas as vl')->join('orden_versiones as v', 'v.id', '=', 'vl.version_id')->where('vl.orden_linea_id', $x['l']->id)->where('v.numero', '>', 1)
                ->whereIn('v.estado', ['vigente', 'por_aprobar', 'borrador'])->orderByDesc('v.numero')->get(['vl.cantidad', 'v.numero', 'v.estado', 'v.orden_id']);

            foreach ($vl as $cambio) {
                $antes = DB::table('orden_version_lineas as vl')->join('orden_versiones as v', 'v.id', '=', 'vl.version_id')->where('v.orden_id', $cambio->orden_id)
                    ->where('v.numero', '<', $cambio->numero)->where('vl.orden_linea_id', $x['l']->id)->orderByDesc('v.numero')->value('vl.cantidad');

                if ($antes !== null && bccomp((string) $antes, (string) $cambio->cantidad, 3) !== 0) {
                    $sube = bccomp((string) $cambio->cantidad, (string) $antes, 3) > 0;
                    $avisos[] = ['texto' => ($cambio->estado === 'vigente' ? ($sube ? 'Subió' : 'Bajó') : ($sube ? 'Sube' : 'Baja')).' de '.VersionesOrdenService::numero((string) $antes).' a '.VersionesOrdenService::numero((string) $cambio->cantidad)
                        .' en la versión '.$cambio->numero.($cambio->estado === 'vigente' ? '' : ' (por aprobar)').' de '.$x['o']->codigo, 'tono' => 'acento'];
                    break;
                }
            }

            if ($this->filaOrden($x['o'])['vencida'] && bccomp((string) $x['l']->cantidad_recibida, (string) $x['l']->cantidad, 3) < 0) {
                $avisos[] = ['texto' => "Entrega vencida en {$x['o']->codigo} · ".$this->filaOrden($x['o'])['entrega']['texto'], 'tono' => 'coral'];
            }
        }

        return $avisos;
    }

    /** @param  list<?int>  $toca */
    private function tocaProyecto(array $toca, string $elegido): bool
    {
        return array_filter($toca, fn (?int $p): bool => $this->deProyecto($p, $elegido)) !== [] || $elegido === 'todos';
    }

    private function deProyecto(?int $proyectoId, string $elegido): bool
    {
        return $elegido === 'todos' || ($elegido === 'directo' ? $proyectoId === null : (int) $elegido === (int) $proyectoId && $proyectoId !== null);
    }

    /** @return list<array{clave: string, codigo: string, nombre: string, cantidad: int}> */
    private function opcionesProyecto(array $filtrados, array $todos, ?int $cuantos = null): array
    {
        $cuenta = array_count_values(array_map(fn (?int $p): string => $p === null ? 'directo' : (string) $p, $filtrados));
        $ids = array_values(array_unique(array_filter($todos, fn (?int $p): bool => $p !== null)));
        $proyectos = DB::table('proyectos')->whereIn('id', $ids ?: [0])->orderByDesc('codigo')->get(['id', 'codigo', 'nombre']);
        $op = [['clave' => 'todos', 'codigo' => 'Todos los proyectos', 'nombre' => '', 'cantidad' => $cuantos ?? count($filtrados)]];

        foreach ($proyectos as $p) {
            $op[] = ['clave' => (string) $p->id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'cantidad' => $cuenta[(string) $p->id] ?? 0];
        }

        if (in_array(null, $todos, true)) {
            $op[] = ['clave' => 'directo', 'codigo' => 'Gasto directo', 'nombre' => 'Sin proyecto: empresa y Almacén Central', 'cantidad' => $cuenta['directo'] ?? 0];
        }

        return $op;
    }

    private function conAvisos(array $r, array $avisos): bool
    {
        foreach ($avisos as $a) {
            if (($a === 'vencida' && ! $r['vencida']) || ($a === 'version' && $r['curso'] === null && $r['estado'] !== 'borrador') || ($a === 'mias' && ! $r['mia'])) {
                return false;
            }
        }

        return true;
    }
}
