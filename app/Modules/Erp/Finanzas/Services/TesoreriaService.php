<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Models\Fondo;
use App\Modules\Erp\Finanzas\Models\FondoGasto;
use App\Modules\Erp\Finanzas\Models\MovimientoCaja;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 13.7 (MV-125): lo que muestran y hacen las cinco cajas de Finanzas, el camino del dinero que sale:
 * llega la factura → se programa → se paga → se concilia con el banco → va al contador. Lo que mueve dinero sigue en
 * FinanzasService (programar, pagar, fondos, conciliar, flujo); aquí se arma lo que ve Tesorería.
 */
final readonly class TesoreriaService
{
    /** Días hasta los que una factura «vence esta semana». */
    public const int DIAS_SEMANA = 7;

    /** Un fondo abierto hace más de estos días se marca en coral. */
    public const int DIAS_FONDO = 15;

    /** Un servicio cuyo contrato vence en menos de estos días se marca en ámbar (en coral solo si ya venció: observación 18.4). */
    public const int DIAS_SERVICIO = 30;

    private static function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    /**
     * Por pagar: las cuatro cifras y el tablero de tres columnas.
     *
     * @return array{cifras: array<string, array{monto: string, n: int}>, columnas: array<string, list<array<string, mixed>>>}
     */
    public function porPagar(): array
    {
        $hoy = self::hoy();
        $q = $this->consultasPorPagar();
        $cifra = fn ($q, string $campo = 'saldo'): array => ['monto' => bcadd((string) ((clone $q)->sum($campo) ?: '0'), '0', 2), 'n' => (clone $q)->count()];

        $tarjetas = fn ($q) => $q->get()->map(fn (Comprobante $c): array => $this->tarjetaFactura($c, $hoy))->all();

        return [
            'cifras' => ['vencido' => $cifra($q['vencido']), 'semana' => $cifra($q['semana']), 'programado' => $cifra($q['programado']), 'pagado' => $cifra($q['pagado'], 'monto')],
            'columnas' => [
                'por_programar' => $tarjetas(Comprobante::query()->where('clase', 'compra')->where('estado', 'por_programar')->orderByRaw('orden_pago IS NULL')->orderBy('orden_pago')->orderBy('vencimiento')),
                'programado' => $tarjetas(Comprobante::query()->where('clase', 'compra')->where('estado', 'programado')->orderBy('pago_programado')),
                'pagado' => $tarjetas(Comprobante::query()->where('clase', 'compra')->where('estado', 'pagado')->where('updated_at', '>=', $hoy->subDays(30))->orderByDesc('updated_at')),
            ],
        ];
    }

    /**
     * Observación 19.3: las consultas de las cuatro cifras de Por pagar (vencido, semana y programado sobre facturas de
     * compra, sumando su saldo; pagado sobre los egresos del mes, sumando su monto). Las usan las cifras y su «De dónde sale».
     *
     * @return array{vencido: Builder, semana: Builder, programado: Builder, pagado: Builder}
     */
    public function consultasPorPagar(): array
    {
        $hoy = self::hoy();
        $abiertas = Comprobante::query()->where('clase', 'compra')->whereIn('estado', ['por_programar', 'programado']);

        return [
            'vencido' => (clone $abiertas)->where('vencimiento', '<', $hoy->toDateString()),
            'semana' => (clone $abiertas)->whereBetween('vencimiento', [$hoy->toDateString(), $hoy->addDays(self::DIAS_SEMANA)->toDateString()]),
            'programado' => Comprobante::query()->where('clase', 'compra')->where('estado', 'programado'),
            'pagado' => MovimientoCaja::query()->where('tipo', 'egreso')->whereNotNull('comprobante_id')->whereYear('fecha', $hoy->year)->whereMonth('fecha', $hoy->month)
                ->whereIn('comprobante_id', Comprobante::query()->where('clase', 'compra')->select('id')),
        ];
    }

    /** @return array<string, mixed> */
    private function tarjetaFactura(Comprobante $c, CarbonImmutable $hoy): array
    {
        $dias = (int) $hoy->diffInDays($c->vencimiento, false);
        $pry = $c->proyecto_id === null ? null : DB::table('proyectos')->where('id', $c->proyecto_id)->first(['codigo', 'nombre']);

        return ['id' => (int) $c->id, 'proveedor' => $c->razon_social, 'numero' => $c->serie_numero, 'estado' => $c->estado,
            'proyecto' => $pry === null ? 'Gasto directo' : $pry->codigo.' · '.mb_strimwidth((string) $pry->nombre, 0, 32, '…'),
            'moneda' => $c->moneda, 'monto' => (string) ($c->estado === 'pagado' ? $c->total : $c->saldo), 'dias' => $dias, 'vence' => $c->vencimiento->format('d/m/Y'),
            'tono' => match (true) {
                $c->estado === 'pagado' => 'verde', $c->estado === 'programado' => 'azul', $dias < 0 => 'coral', $dias <= self::DIAS_SEMANA => 'ambar', default => 'gris'
            },
            'no_cuadra' => $c->cruce === 'diferencia', 'cruce_detalle' => $c->sunat_detalle,
            'pago' => $c->pago_programado?->format('d/m').($c->cuenta_pago ? ' · '.self::corta($c->cuenta_pago) : ''),
            'operacion' => $c->operacion, 'pagado_el' => $c->estado === 'pagado' ? (string) (MovimientoCaja::query()->where('comprobante_id', $c->id)->where('tipo', 'egreso')->max('fecha') ?? '') : null];
    }

    /** «Banco Norte · cuenta corriente» → «Banco Norte». */
    public static function corta(string $cuenta): string
    {
        return explode(' · ', $cuenta)[0];
    }

    /** Lo que Tesorería ordenó arrastrando dentro de «Por programar» (de arriba abajo). */
    public function reordenar(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            foreach (array_values($ids) as $i => $id) {
                Comprobante::query()->whereKey((int) $id)->where('estado', 'por_programar')->update(['orden_pago' => $i + 1]);
            }
        });
    }

    /** Pasa a Programado: con la fecha y la cuenta del pago. */
    public function programar(int $id, CarbonImmutable $fecha, string $cuenta): void
    {
        if (! in_array($cuenta, FinanzasService::CUENTAS, true)) {
            throw new RuntimeException('Elige una cuenta.');
        }
        app(FinanzasService::class)->programar($id, $fecha);
        Comprobante::query()->whereKey($id)->where('estado', 'programado')->update(['cuenta_pago' => $cuenta]);
    }

    /** Vuelve a «Por programar» (sin fecha ni cuenta). */
    public function desprogramar(int $id): void
    {
        Comprobante::query()->whereKey($id)->where('estado', 'programado')->update(['estado' => 'por_programar', 'pago_programado' => null, 'cuenta_pago' => null]);
    }

    /** Pasa a Pagado: sale de la cuenta programada (o la primera) con el número de operación del banco. */
    public function pagar(int $id, string $operacion, CarbonImmutable $fecha): void
    {
        $operacion = trim($operacion);
        if ($operacion === '') {
            throw new RuntimeException('Falta el número de operación.');
        }
        DB::transaction(function () use ($id, $operacion, $fecha): void {
            $c = Comprobante::query()->findOrFail($id);
            app(FinanzasService::class)->pagar($id, $fecha, $c->cuenta_pago ?? FinanzasService::CUENTAS[0]);
            $c->refresh()->update(['operacion' => $operacion]);
            $mov = MovimientoCaja::query()->where('comprobante_id', $id)->where('tipo', 'egreso')->latest('id')->first();
            $mov?->update(['concepto' => mb_substr($mov->concepto.' · op. '.$operacion, 0, 250)]);
        });
    }

    /**
     * El panel de una factura de proveedor: datos, cruce de tres vías por línea (orden, recibido, facturado), guías,
     * notas de crédito y su pago.
     *
     * @return array<string, mixed>
     */
    public function factura(int $id): array
    {
        $c = Comprobante::query()->findOrFail($id);
        $orden = $c->orden_id === null ? null : DB::table('ordenes')->find($c->orden_id);
        $lineas = $orden === null ? [] : DB::table('orden_lineas')->where('orden_id', $orden->id)->orderBy('id')
            ->get(['descripcion', 'cantidad', 'cantidad_recibida', 'precio_unitario', 'subtotal'])->map(fn (object $l): array => (array) $l)->all();
        $pry = $c->proyecto_id === null ? null : DB::table('proyectos')->where('id', $c->proyecto_id)->first(['codigo', 'nombre']);

        return [
            'c' => $c, 'tarjeta' => $this->tarjetaFactura($c, self::hoy()), 'proyecto' => $pry === null ? 'Gasto directo' : "{$pry->codigo} · {$pry->nombre}",
            'orden' => $orden?->codigo, 'lineas' => $lineas,
            'guias' => $orden === null ? [] : DB::table('recepciones')->where('orden_id', $orden->id)->orderBy('fecha')->get(['codigo', 'guia', 'fecha'])->map(fn (object $r): array => (array) $r)->all(),
            'notas' => Comprobante::query()->where('referencia_id', $c->id)->get(['serie_numero', 'total', 'motivo_nota'])->map(fn (Comprobante $n): array => $n->only(['serie_numero', 'total', 'motivo_nota']))->all(),
            'pagos' => MovimientoCaja::query()->where('comprobante_id', $c->id)->orderBy('fecha')->get(['fecha', 'cuenta', 'monto', 'concepto'])->map(fn ($m): array => $m->only(['fecha', 'cuenta', 'monto', 'concepto']))->all(),
        ];
    }

    /**
     * Caja y bancos: una tarjeta por cuenta con su saldo de hoy (lo que entró menos lo que salió) y lo que falta conciliar.
     *
     * @return list<array{cuenta: string, nombre: string, detalle: string, saldo: string, por_conciliar: int}>
     */
    public function cuentas(): array
    {
        return array_map(function (string $cuenta): array {
            $q = $this->movimientosAlDia($cuenta);
            $ing = (string) ((clone $q)->where('tipo', 'ingreso')->sum('monto') ?: '0');
            $egr = (string) ((clone $q)->where('tipo', 'egreso')->sum('monto') ?: '0');
            [$nombre, $detalle] = array_pad(explode(' · ', $cuenta, 2), 2, '');

            return ['cuenta' => $cuenta, 'nombre' => $nombre, 'detalle' => $detalle, 'saldo' => bcsub($ing, $egr, 2),
                'por_conciliar' => MovimientoCaja::query()->where('cuenta', $cuenta)->where('conciliado', false)->count()];
        }, FinanzasService::CUENTAS);
    }

    /** Observación 19.3: los movimientos de una cuenta hasta hoy, los que forman su saldo (tarjeta y «De dónde sale»). */
    public function movimientosAlDia(string $cuenta): Builder
    {
        return MovimientoCaja::query()->where('cuenta', $cuenta)->where('fecha', '<=', self::hoy()->toDateString());
    }

    /**
     * Observación 19.3: las cuatro cifras de Fondos y rendiciones, con los fondos que forman cada una (para su «De dónde
     * sale»). Recibe lo de `fondos()`.
     *
     * @param  list<array<string, mixed>>  $fondos
     * @return array<string, array<string, mixed>>
     */
    public function cifrasFondos(array $fondos): array
    {
        $hoy = self::hoy();
        $abiertos = array_values(array_filter($fondos, fn (array $f): bool => $f['estado'] !== 'rendido'));
        $porRendir = array_values(array_filter($fondos, fn (array $f): bool => $f['estado'] === 'por_rendir'));
        $tarde = array_values(array_filter($abiertos, fn (array $f): bool => $f['tarde']));
        $rendidosMes = Fondo::query()->where('estado', 'rendido')->whereYear('updated_at', $hoy->year)->whereMonth('updated_at', $hoy->month)->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $rendidos = array_values(array_filter($fondos, fn (array $f): bool => in_array($f['id'], $rendidosMes, true)));
        $suma = fn (array $lista, string $campo): string => array_reduce($lista, fn (string $t, array $f): string => bcadd($t, (string) $f[$campo], 2), '0.00');

        return [
            'abierto' => ['monto' => $suma($abiertos, 'monto'), 'n' => count($abiertos), 'fondos' => $abiertos],
            'por_rendir' => ['n' => count($porRendir), 'gastos' => array_sum(array_column($fondos, 'por_aprobar')), 'fondos' => $porRendir],
            'tarde' => ['n' => count($tarde), 'quien' => $tarde === [] ? null : $tarde[0]['responsable'].' · '.$tarde[0]['dias'].' días', 'fondos' => $tarde],
            'rendido' => ['monto' => $suma($rendidos, 'gastado'), 'n' => count($rendidosMes), 'fondos' => $rendidos],
        ];
    }

    /**
     * El gráfico del flujo: los meses del flujo de FinanzasService (12 atrás y 6 adelante) con el saldo acumulado de
     * todas las cuentas; el primer mes proyectado en que el saldo queda negativo se marca.
     *
     * @return list<array{mes: string, etiqueta: string, ingresos: float, egresos: float, saldo: float, proyectado: bool, negativo: bool}>
     */
    public function grafico(): array
    {
        // MV-154: la misma línea de tiempo y la misma proyección que la curva de caja (ProyeccionCaja).
        $marcado = false;
        $meses = [];
        foreach (app(ProyeccionCaja::class)->serie() as $m) {
            $saldo = (float) ($m['real'] ?? $m['proyectado']);
            $proyectado = $m['tipo'] !== 'pasado';
            $negativo = ! $marcado && $proyectado && $saldo < 0;
            $marcado = $marcado || $negativo;
            $meses[] = ['mes' => $m['mes'], 'etiqueta' => CarbonImmutable::parse($m['mes'].'-01')->locale('es')->isoFormat('MMM YY'), 'ingresos' => (float) $m['entra'],
                'egresos' => (float) $m['sale'], 'saldo' => $saldo, 'proyectado' => $proyectado, 'negativo' => $negativo];
        }

        return $meses;
    }

    /** @return list<array<string, mixed>> los movimientos de una cuenta, por conciliar o conciliados (los últimos 60) */
    public function movimientos(string $cuenta, bool $conciliados): array
    {
        return MovimientoCaja::query()->where('cuenta', $cuenta)->where('conciliado', $conciliados)->orderByDesc('fecha')->orderByDesc('id')->limit(60)->get()
            ->map(function (MovimientoCaja $m): array {
                $con = match (true) {
                    $m->comprobante_id !== null => (($c = Comprobante::query()->find($m->comprobante_id)) ? "{$c->serie_numero} · ".($c->clase === 'venta' ? 'cobro' : 'pago') : 'Comprobante'),
                    $m->fondo_id !== null => (string) (Fondo::query()->whereKey($m->fondo_id)->value('codigo') ?? 'Fondo'),
                    default => 'Sin documento',
                };

                return ['id' => (int) $m->id, 'fecha' => CarbonImmutable::parse($m->fecha)->format('d/m'), 'concepto' => $m->concepto, 'con' => $con,
                    'monto' => (string) $m->monto, 'egreso' => $m->tipo === 'egreso', 'conciliado' => (bool) $m->conciliado];
            })->all();
    }

    /**
     * Fondos y rendiciones: una tarjeta por fondo. Estado: «rendido»; «por rendir» si tiene gastos por aprobar; si no,
     * «abierto». Lo gastado no cuenta los gastos observados.
     *
     * @return list<array<string, mixed>>
     */
    public function fondos(): array
    {
        $hoy = self::hoy();

        return Fondo::query()->orderByRaw("estado = 'rendido'")->orderBy('entregado')->get()->map(function (Fondo $f) use ($hoy): array {
            $gastos = FondoGasto::query()->where('fondo_id', $f->id);
            $gastado = bcadd((string) ((clone $gastos)->where('estado', '!=', 'observado')->sum('monto') ?: '0'), '0', 2);
            $porAprobar = (clone $gastos)->where('estado', 'por_aprobar')->count();
            $fin = $f->estado === 'rendido' ? CarbonImmutable::parse((string) ((clone $gastos)->max('fecha') ?? $f->entregado)) : $hoy;
            $dias = (int) CarbonImmutable::parse($f->entregado)->diffInDays($fin);
            $estado = $f->estado === 'rendido' ? 'rendido' : ($porAprobar > 0 ? 'por_rendir' : 'abierto');
            $pry = DB::table('proyectos')->where('id', $f->proyecto_id)->first(['codigo', 'nombre']);

            return ['id' => (int) $f->id, 'codigo' => $f->codigo, 'responsable' => $f->responsable, 'tipo' => $f->tipo,
                // Observación 21.6 (MV-183): un fondo sin proyecto es de la empresa (su sede, o «Empresa»).
                'proyecto' => $pry ? $pry->codigo.' · '.mb_strimwidth((string) $pry->nombre, 0, 34, '…') : 'Empresa · '.(DB::table('party_sedes')->where('id', $f->sede_id)->value('nombre') ?? 'todas las sedes'),
                'proyecto_id' => $f->proyecto_id === null ? null : (int) $f->proyecto_id,
                'monto' => (string) $f->monto, 'gastado' => $gastado, 'saldo' => bcsub((string) $f->monto, $gastado, 2), 'por_aprobar' => $porAprobar,
                'pct' => (float) $f->monto > 0 ? min(100, (int) round((float) $gastado / (float) $f->monto * 100)) : 0, 'dias' => $dias,
                'entregado' => CarbonImmutable::parse($f->entregado)->format('d/m/Y'), 'estado' => $estado,
                'tono' => ['rendido' => 'verde', 'por_rendir' => 'ambar', 'abierto' => 'azul'][$estado], 'tarde' => $estado !== 'rendido' && $dias > self::DIAS_FONDO];
        })->all();
    }

    /** @return list<array<string, mixed>> los gastos de un fondo, para su panel */
    public function gastos(int $fondoId): array
    {
        return FondoGasto::query()->where('fondo_id', $fondoId)->orderBy('fecha')->orderBy('id')->get()->map(fn (FondoGasto $g): array => [
            'id' => (int) $g->id, 'fecha' => CarbonImmutable::parse($g->fecha)->format('d/m/Y'), 'descripcion' => $g->descripcion, 'comprobante' => $g->comprobante,
            'monto' => (string) $g->monto, 'estado' => $g->estado, 'ia' => (bool) $g->leido_por_ia, 'foto' => $g->foto_ruta === null ? null : '/finanzas/gastos/'.$g->id.'/foto',
        ])->all();
    }

    public function observarGasto(int $gastoId): void
    {
        FondoGasto::query()->whereKey($gastoId)->where('estado', 'por_aprobar')->update(['estado' => 'observado', 'updated_at' => now()]);
    }

    /**
     * Servicios recurrentes: una tarjeta por servicio con su monto del periodo, su próximo pago (el día de su inicio, en
     * el mes siguiente a su última orden; si no tiene, este mes) y cuántos días le quedan al contrato.
     *
     * @return list<array<string, mixed>>
     */
    public function servicios(): array
    {
        $hoy = self::hoy();

        return DB::table('servicios_vigencia as s')->leftJoin('proyectos as p', 'p.id', '=', 's.proyecto_id')->orderBy('s.hasta')->get(['s.*', 'p.codigo as pry'])->map(function (object $s) use ($hoy): array {
            $desde = CarbonImmutable::parse($s->desde);
            $paso = $s->periodicidad === 'anual' ? 12 : 1;
            $base = $s->ultima_orden ? CarbonImmutable::parse($s->ultima_orden)->startOfMonth()->addMonths($paso) : ($desde->greaterThan($hoy) ? $desde->startOfMonth() : $hoy->startOfMonth());
            if ($s->periodicidad === 'anual' && ! $s->ultima_orden) {
                $base = $desde->setYear($hoy->year)->startOfMonth();
                $base = $base->lessThan($hoy->startOfMonth()) ? $base->addYear() : $base;
            }
            $proximo = $base->setDay(min($desde->day, $base->daysInMonth));
            $hasta = CarbonImmutable::parse($s->hasta);
            $dias = (int) $hoy->diffInDays($hasta, false);
            $sinMas = $s->periodicidad === 'unico' && $s->ultima_orden;

            return ['id' => (int) $s->id, 'descripcion' => $s->descripcion, 'proveedor' => $s->proveedor, 'tipo' => $s->tipo, 'proyecto' => $s->pry,
                'monto' => (string) $s->monto_periodo, 'periodicidad' => $s->periodicidad, 'proximo' => $sinMas || $proximo->greaterThan($hasta) ? null : $proximo->format('d/m/Y'),
                'este_mes' => ! $sinMas && $proximo->lessThanOrEqualTo($hasta) && $proximo->format('Y-m') === $hoy->format('Y-m'),
                'hasta' => $hasta->format('d/m/Y'), 'dias' => $dias, 'ultima_orden' => $s->ultima_orden ? CarbonImmutable::parse($s->ultima_orden)->format('d/m/Y') : null,
                'tono' => $dias < 0 ? 'coral' : ($dias < 60 ? 'ambar' : 'azul')];
        })->all();
    }

    /**
     * Para el contador: los últimos seis meses cerrados, con cuántas ventas, compras y movimientos y sus totales; su
     * estado (exportado si se bajaron sus tres libros: cuándo y quién) y lo que conviene revisar antes de exportar.
     *
     * @return list<array<string, mixed>>
     */
    public function mesesContador(): array
    {
        $hoy = self::hoy();
        $meses = [];

        for ($i = 1; $i <= 6; $i++) {
            $m = $hoy->startOfMonth()->subMonths($i);
            [$y, $n] = [$m->year, $m->month];
            $comp = fn (string $clase) => Comprobante::query()->where('clase', $clase)->where('estado', '!=', 'anulado')->whereYear('emision', $y)->whereMonth('emision', $n);
            $movs = MovimientoCaja::query()->whereYear('fecha', $y)->whereMonth('fecha', $n);
            $exportes = DB::table('exportaciones_contador as e')->leftJoin('users as u', 'u.id', '=', 'e.user_id')->where('e.mes', $m->format('Y-m'))->orderByDesc('e.created_at')->get(['e.libro', 'e.created_at', 'u.name']);
            $completo = $exportes->pluck('libro')->unique()->count() === 3;
            $ultimo = $exportes->first();
            $sinConciliar = (clone $movs)->where('conciliado', false)->count();
            $sinXml = $comp('compra')->where('origen', '!=', 'xml')->count();

            $meses[] = ['mes' => $m->format('Y-m'), 'nombre' => ucfirst($m->locale('es')->isoFormat('MMMM YYYY')),
                'ventas' => ['n' => $comp('venta')->count(), 'total' => bcadd((string) ($comp('venta')->sum('total') ?: '0'), '0', 2)],
                'compras' => ['n' => $comp('compra')->count(), 'total' => bcadd((string) ($comp('compra')->sum('total') ?: '0'), '0', 2)],
                'movimientos' => ['n' => (clone $movs)->count()],
                'exportado' => $completo, 'exportado_el' => $completo && $ultimo ? CarbonImmutable::parse($ultimo->created_at)->setTimezone('America/Lima')->format('d/m') : null,
                'exportado_por' => $completo ? ($ultimo->name ?? 'alguien') : null, 'libros' => $exportes->pluck('libro')->unique()->values()->all(),
                'avisos' => array_values(array_filter([
                    $sinConciliar > 0 ? ($sinConciliar === 1 ? '1 movimiento sin conciliar' : "{$sinConciliar} movimientos sin conciliar") : null,
                    $sinXml > 0 ? ($sinXml === 1 ? '1 factura de compra sin XML' : "{$sinXml} facturas de compra sin XML") : null,
                ]))];
        }

        return $meses;
    }

    public function registrarExportacion(string $mes, string $libro): void
    {
        DB::table('exportaciones_contador')->insert(['mes' => $mes, 'libro' => $libro, 'user_id' => auth()->id(), 'created_at' => now()]);
    }
}
