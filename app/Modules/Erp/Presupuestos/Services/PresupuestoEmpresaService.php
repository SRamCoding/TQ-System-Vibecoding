<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

use App\Modules\Erp\Presupuestos\Models\GastoEmpresa;
use App\Modules\Nucleo\Iconos\Icono;
use App\Modules\Nucleo\Imputacion\CentroDeCosto;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Tiempo\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (ficha t2-presupuesto-empresa, plan 2.13): lo que la empresa gasta fuera de los proyectos se presupuesta
 * por sede y mes, y ese presupuesto controla el gasto directo como el árbol controla el de un proyecto: saldo antes de
 * gastar, comprometido, ejecutado, el exceso con motivo, alertas al 75, 90 y 100 % y traspasos con motivo.
 */
final readonly class PresupuestoEmpresaService
{
    public const string PERMISO_VER = 'erp.presupuesto-empresa.ver';

    public const string PERMISO_GESTIONAR = 'erp.presupuesto-empresa.gestionar';

    public const array UMBRALES = [75, 90, 100];

    /** Observación 21.6 (MV-183): por dónde entra el gasto directo. */
    public const array ORIGENES = ['compra' => 'Compra', 'fondo' => 'Fondo', 'campania' => 'Campaña', 'postventa' => 'Postventa', 'finanzas' => 'Finanzas', 'almacen' => 'Almacén'];

    /** @return array<int|string, string> id de sede (o 'empresa') => nombre */
    public function sedes(): array
    {
        $partyId = app(EmpresaService::class)->ficha()?->id;
        $sedes = $partyId === null ? [] : DB::table('party_sedes')->where('party_id', $partyId)->where('es_activa', true)->orderBy('id')->pluck('nombre', 'id')->all();

        return $sedes + ['empresa' => 'Empresa (de todas las sedes)'];
    }

    public function crear(int $anio, ?int $copiarDe = null, string $ajustePct = '0'): int
    {
        self::exigirAnioAbierto($anio);

        return DB::transaction(function () use ($anio, $copiarDe, $ajustePct): int {
            $id = DB::table('presupuestos_empresa')->insertGetId(['anio' => $anio, 'estado' => 'borrador', 'created_by' => auth()->id() ?? 1, 'created_at' => now()]);

            if ($copiarDe !== null) {
                $factor = bcadd('1', bcdiv($ajustePct, '100', 6), 6);

                foreach (DB::table('presupuesto_empresa_lineas')->where('presupuesto_empresa_id', $copiarDe)->get() as $l) {
                    $fila = ['presupuesto_empresa_id' => $id, 'sede_id' => $l->sede_id, 'rubro_id' => $l->rubro_id, 'nota' => $ajustePct === '0' ? $l->nota : "Copia del año anterior con {$ajustePct} % de ajuste", 'created_at' => now()];

                    foreach (range(1, 12) as $m) {
                        $fila[sprintf('m%02d', $m)] = bcadd(bcmul((string) $l->{sprintf('m%02d', $m)}, $factor, 6), '0.005', 2);
                    }

                    DB::table('presupuesto_empresa_lineas')->insert($fila);
                }
            }

            return $id;
        });
    }

    /**
     * @param  int|string  $rubro  el id del rubro (MV-186) o su nombre en el catálogo
     * @param  array<int, string>  $meses  mes (1..12) => monto
     */
    public function guardarLinea(int $presupuestoId, ?int $sedeId, int|string $rubro, array $meses, ?string $nota): void
    {
        $rubroId = is_int($rubro) ? $rubro : app(RubrosEmpresaService::class)->idDe($rubro);
        $this->exigirBorrador($presupuestoId);
        $fila = ['nota' => $nota, 'updated_at' => now()];

        foreach (range(1, 12) as $m) {
            $monto = (string) ($meses[$m] ?? '0');

            if (bccomp($monto, '0', 2) < 0) {
                throw new RuntimeException('Los montos no pueden ser negativos.');
            }

            $fila[sprintf('m%02d', $m)] = $monto;
        }

        DB::table('presupuesto_empresa_lineas')->updateOrInsert(['presupuesto_empresa_id' => $presupuestoId, 'sede_id' => $sedeId, 'rubro_id' => $rubroId], $fila + ['created_at' => now()]);
    }

    public function aprobar(int $presupuestoId): void
    {
        $this->exigirBorrador($presupuestoId);
        DB::table('presupuestos_empresa')->where('id', $presupuestoId)->update(['estado' => 'aprobado', 'aprobado_at' => now(), 'updated_at' => now()]);
    }

    /** Mueve saldo presupuestado de una línea y mes a otra, con motivo. No se puede dejar en negativo lo que se mueve. */
    public function traspasar(int $desdeLinea, int $desdeMes, int $haciaLinea, int $haciaMes, string $monto, string $motivo): void
    {
        if (trim($motivo) === '' || bccomp($monto, '0', 2) <= 0) {
            throw new RuntimeException('El traspaso pide un monto mayor que cero y su motivo.');
        }

        DB::transaction(function () use ($desdeLinea, $desdeMes, $haciaLinea, $haciaMes, $monto, $motivo): void {
            $desde = DB::table('presupuesto_empresa_lineas')->lockForUpdate()->find($desdeLinea);
            self::exigirAnioAbierto((int) DB::table('presupuestos_empresa')->where('id', $desde?->presupuesto_empresa_id ?? 0)->value('anio'));
            $col = sprintf('m%02d', $desdeMes);

            if (bccomp((string) $desde->{$col}, $monto, 2) < 0) {
                throw new RuntimeException('La línea de origen no tiene ese saldo en ese mes.');
            }

            DB::table('presupuesto_empresa_lineas')->where('id', $desdeLinea)->update([$col => bcsub((string) $desde->{$col}, $monto, 2)]);
            DB::table('presupuesto_empresa_lineas')->where('id', $haciaLinea)->increment(sprintf('m%02d', $haciaMes), (float) $monto);
            DB::table('presupuesto_empresa_traspasos')->insert(['desde_linea_id' => $desdeLinea, 'desde_mes' => $desdeMes, 'hacia_linea_id' => $haciaLinea, 'hacia_mes' => $haciaMes,
                'monto' => $monto, 'motivo' => trim($motivo), 'created_by' => auth()->id() ?? 1, 'created_at' => now()]);
        });
    }

    /** Lo presupuestado, comprometido y ejecutado (= pagado) de una sede en un mes, y su saldo. */
    public function saldo(int $anio, ?int $sedeId, int $mes): array
    {
        $presupuestado = (string) (DB::table('presupuesto_empresa_lineas as l')->join('presupuestos_empresa as p', 'p.id', '=', 'l.presupuesto_empresa_id')
            ->where('p.anio', $anio)->where('p.estado', 'aprobado')->where(fn ($q) => $sedeId === null ? $q->whereNull('l.sede_id') : $q->where('l.sede_id', $sedeId))
            ->sum(sprintf('l.m%02d', $mes)) ?: '0');
        $gastos = DB::table('gastos_empresa')->whereYear('fecha', $anio)->whereMonth('fecha', $mes)
            ->where(fn ($q) => $sedeId === null ? $q->whereNull('sede_id') : $q->where('sede_id', $sedeId))
            ->selectRaw('COALESCE(SUM(comprometido), 0) AS comprometido, COALESCE(SUM(ejecutado), 0) AS ejecutado')->first();

        return [
            'presupuestado' => bcadd($presupuestado, '0', 2), 'comprometido' => bcadd((string) $gastos->comprometido, '0', 2), 'ejecutado' => bcadd((string) $gastos->ejecutado, '0', 2),
            'saldo' => bcsub($presupuestado, (string) $gastos->comprometido, 2),
        ];
    }

    /**
     * Observación 21.6 (MV-183): el control de la sede en el mes, el mismo para los seis caminos. Sin presupuesto
     * aprobado ese año, no hay control. Con presupuesto, un gasto que pasa el saldo de la sede en el mes exige motivo.
     *
     * @return array{controla: bool, saldo: string, excede: bool, exceso: string}
     */
    public function control(?int $sedeId, CarbonImmutable $fecha, string $monto): array
    {
        $anio = (int) $fecha->format('Y');

        if (! DB::table('presupuestos_empresa')->where('anio', $anio)->where('estado', 'aprobado')->exists()) {
            return ['controla' => false, 'saldo' => '0.00', 'excede' => false, 'exceso' => '0.00'];
        }

        $s = $this->saldo($anio, $sedeId, (int) $fecha->format('n'));
        $excede = bccomp($monto, $s['saldo'], 2) > 0;

        return ['controla' => true, 'saldo' => $s['saldo'], 'excede' => $excede, 'exceso' => $excede ? bcsub($monto, bccomp($s['saldo'], '0', 2) > 0 ? $s['saldo'] : '0', 2) : '0.00'];
    }

    /**
     * Observación 21.6 (MV-183): la única entrada del gasto directo. La llaman los caminos por donde se mueve la plata:
     * Compras (al aprobar la orden), Fondos (al aprobar el gasto de un fondo de la empresa), Campañas, Postventa (la visita
     * fuera de garantía), Almacén (la merma de un conteo) y el registro de un pago suelto en Finanzas. Si pasa el saldo
     * de la sede en el mes, exige motivo. `$exigirPresupuesto` (Finanzas y Campañas, que crean el gasto aquí): sin
     * presupuesto aprobado en ese mes no se carga (D4). `$imputar`: el gasto lleva su propia imputación al centro de
     * costo cuando el origen no tiene otro documento que la lleve (Finanzas, Campañas, Almacén).
     *
     * @param  array{tipo?: ?string, id?: ?int, codigo?: ?string, url?: ?string}  $documento
     */
    public function registrarGasto(string $origen, array $documento, ?int $sedeId, int|string $rubro, ?int $centroCostoId, CarbonImmutable $fecha, string $comprometido, string $ejecutado,
        string $descripcion, string $proveedor, ?string $motivoExceso = null, bool $imputar = false, bool $exigirPresupuesto = false, ?string $comprobante = null, bool $leidoPorIa = false): GastoEmpresa
    {
        if (! array_key_exists($origen, self::ORIGENES)) {
            throw new RuntimeException("Origen de gasto desconocido: {$origen}.");
        }

        $rubroId = is_int($rubro) ? $rubro : app(RubrosEmpresaService::class)->idDe($rubro);
        $c = $this->control($sedeId, $fecha, $comprometido);

        if ($exigirPresupuesto && bccomp($this->saldo((int) $fecha->format('Y'), $sedeId, (int) $fecha->format('n'))['presupuestado'], '0', 2) <= 0) {
            throw new RuntimeException('Esa sede no tiene presupuesto aprobado en '.$fecha->translatedFormat('F Y').': primero hay que presupuestarlo.');
        }

        if ($c['excede'] && ($motivoExceso === null || trim($motivoExceso) === '')) {
            throw new RuntimeException('El gasto pasa el saldo de la sede en el mes (S/ '.number_format((float) $c['saldo'], 2).'): escribe el motivo del exceso.');
        }

        if ($imputar && $centroCostoId === null) {
            throw new RuntimeException('El gasto directo necesita su centro de costo.');
        }

        $ejecutado = bccomp($ejecutado, $comprometido, 2) > 0 ? $comprometido : $ejecutado;

        return DB::transaction(function () use ($origen, $documento, $sedeId, $rubroId, $centroCostoId, $fecha, $comprometido, $ejecutado, $descripcion, $proveedor, $c, $motivoExceso, $imputar, $comprobante, $leidoPorIa): GastoEmpresa {
            $n = (int) DB::table('gastos_empresa')->whereYear('fecha', (int) $fecha->format('Y'))->count() + 1;
            while (DB::table('gastos_empresa')->where('numero', $numero = sprintf('GE-%s-%04d', $fecha->format('Y'), $n))->exists()) {
                $n++;
            }
            $gasto = GastoEmpresa::query()->create([
                'numero' => $numero, 'origen' => $origen, 'documento_tipo' => $documento['tipo'] ?? null, 'documento_id' => $documento['id'] ?? null,
                'documento_codigo' => $documento['codigo'] ?? null, 'documento_url' => $documento['url'] ?? null, 'sede_id' => $sedeId, 'rubro_id' => $rubroId,
                'centro_costo_id' => $centroCostoId, 'descripcion' => mb_substr($descripcion, 0, 200), 'proveedor' => mb_substr($proveedor, 0, 150), 'fecha' => $fecha->toDateString(),
                'comprometido' => $comprometido, 'ejecutado' => $ejecutado, 'motivo_exceso' => $c['excede'] ? mb_substr(trim((string) $motivoExceso), 0, 300) : null,
                'comprobante_ruta' => $comprobante, 'leido_por_ia' => $leidoPorIa, 'created_by' => auth()->id(),
            ]);

            if ($imputar) {
                $imputaciones = app(ImputacionService::class);
                $imputaciones->destinar($gasto, new CentroDeCosto((int) $centroCostoId), $fecha, 'PEN');
                $imputaciones->mover($gasto, MomentoImputacion::Comprometido, $comprometido);

                if (bccomp($ejecutado, '0', 2) > 0) {
                    $imputaciones->mover($gasto, MomentoImputacion::Ejecutado, $ejecutado);
                    $imputaciones->mover($gasto, MomentoImputacion::Pagado, $ejecutado);
                }
            }

            return $gasto;
        });
    }

    /**
     * Ejecutado = lo pagado: cuando Tesorería paga el documento de origen, el gasto suma lo pagado (sin pasar lo
     * comprometido). Sin monto, se paga todo lo que falta. Si el gasto lleva su propia imputación, la mueve también.
     */
    public function pagado(string $documentoTipo, int $documentoId, ?string $monto = null): void
    {
        DB::transaction(function () use ($documentoTipo, $documentoId, $monto): void {
            $restante = $monto;

            foreach (GastoEmpresa::query()->where('documento_tipo', $documentoTipo)->where('documento_id', $documentoId)->lockForUpdate()->orderBy('id')->get() as $g) {
                $falta = bcsub((string) $g->comprometido, (string) $g->ejecutado, 2);
                $paga = $restante === null || bccomp($restante, $falta, 2) > 0 ? $falta : $restante;

                if (bccomp($paga, '0', 2) <= 0) {
                    continue;
                }

                $g->update(['ejecutado' => bcadd((string) $g->ejecutado, $paga, 2)]);
                $restante = $restante === null ? null : bcsub($restante, $paga, 2);
                $imputaciones = app(ImputacionService::class);

                if ($imputaciones->de($g) !== null) {
                    $imputaciones->mover($g, MomentoImputacion::Ejecutado, $paga);
                    $imputaciones->mover($g, MomentoImputacion::Pagado, $paga);
                }
            }
        });
    }

    /**
     * Observación 21.9.6 (MV-186): los gastos que cayeron en el rubro por defecto («Otros gastos de la empresa») están por
     * clasificar: aparecen en «A vigilar» de Mien hasta que alguien los pasa a su rubro.
     *
     * @return list<array{id: int, numero: string, descripcion: string, proveedor: string, fecha: string, monto: string, origen: string, sugerido: int}>
     */
    public function porClasificar(): array
    {
        $rubros = app(RubrosEmpresaService::class);

        return DB::table('gastos_empresa')->where('rubro_id', $rubros->porDefecto())->orderByDesc('fecha')->get()
            ->map(fn (object $g): array => ['id' => (int) $g->id, 'numero' => (string) $g->numero, 'descripcion' => (string) $g->descripcion, 'proveedor' => (string) $g->proveedor,
                'fecha' => CarbonImmutable::parse($g->fecha)->format('d/m/Y'), 'monto' => (string) $g->comprometido, 'origen' => self::ORIGENES[$g->origen] ?? $g->origen,
                'sugerido' => $rubros->sugerirPara((string) $g->descripcion)])->all();
    }

    /** Pasa un gasto a su rubro (desde «por clasificar»). */
    public function reclasificar(int $gastoId, int $rubroId): void
    {
        if (! DB::table('rubros_empresa')->where('id', $rubroId)->where('es_activo', true)->exists()) {
            throw new RuntimeException('Ese rubro no existe o está desactivado.');
        }

        GastoEmpresa::query()->whereKey($gastoId)->firstOrFail()->update(['rubro_id' => $rubroId]);
    }

    /** Observación 21.11 (MV-188): lo gastado (comprometido) por la empresa en el año, de todos los caminos. */
    public function gastadoDelAnio(int $anio): string
    {
        return bcadd((string) (DB::table('gastos_empresa')->whereYear('fecha', $anio)->sum('comprometido') ?: '0'), '0', 2);
    }

    /**
     * Lo gastado por la empresa en el año por rubro (de todos los caminos, tenga o no línea presupuestada).
     *
     * @return list<array{rubro_id: int, rubro: string, icono: string, gastado: string, gastos: int}>
     */
    public function gastadoPorRubro(int $anio): array
    {
        return DB::table('gastos_empresa as g')->join('rubros_empresa as r', 'r.id', '=', 'g.rubro_id')->whereYear('g.fecha', $anio)
            ->groupBy('r.id', 'r.nombre', 'r.icono')->selectRaw('r.id, r.nombre, r.icono, SUM(g.comprometido) AS gastado, COUNT(*) AS n')->orderByDesc('gastado')->get()
            ->map(fn (object $r): array => ['rubro_id' => (int) $r->id, 'rubro' => (string) $r->nombre, 'icono' => Icono::de($r->icono)->value,
                'gastado' => bcadd((string) $r->gastado, '0', 2), 'gastos' => (int) $r->n])->all();
    }

    /**
     * El comparativo por sede y mes: presupuestado, comprometido, ejecutado, variación y % de consumo, con el umbral
     * alcanzado (75, 90 o 100 %).
     *
     * @return list<array{sede: string, mes: int, presupuestado: string, comprometido: string, ejecutado: string, variacion: string, consumo: ?string, umbral: ?int}>
     */
    public function comparativo(int $anio, int $hastaMes): array
    {
        $filas = [];

        foreach ($this->sedes() as $id => $nombre) {
            for ($m = 1; $m <= $hastaMes; $m++) {
                $s = $this->saldo($anio, $id === 'empresa' ? null : (int) $id, $m);
                $consumo = bccomp($s['presupuestado'], '0', 2) > 0 ? bcmul(bcdiv($s['comprometido'], $s['presupuestado'], 6), '100', 1) : null;
                $umbral = null;

                foreach (self::UMBRALES as $u) {
                    if ($consumo !== null && bccomp($consumo, (string) $u, 1) >= 0) {
                        $umbral = $u;
                    }
                }

                $filas[] = ['sede' => $nombre, 'mes' => $m, ...$s, 'variacion' => bcsub($s['presupuestado'], $s['comprometido'], 2), 'consumo' => $consumo, 'umbral' => $umbral];
            }
        }

        return $filas;
    }

    /**
     * Observación 16.2.4 (MV-143): cada línea (rubro y sede) del año con lo presupuestado y lo gastado (comprometido) en
     * el año y mes a mes, el % usado y su tono: coral si pasó el 100 %, ámbar desde el 95 %, gris si no.
     *
     * @return list<array{id: int, rubro: string, rubro_id: int, icono: string, sede_id: ?int, sede: string, ciudad: string, presupuestado: string, gastado: string, pct: float, tono: string, meses: list<array{mes: int, presupuestado: string, gastado: string}>}>
     */
    public function porLinea(int $anio): array
    {
        $pres = DB::table('presupuestos_empresa')->where('anio', $anio)->first();
        if ($pres === null) {
            return [];
        }
        $sedes = $this->sedes();
        $ciudades = DB::table('party_sedes')->pluck('ciudad', 'id')->all();
        $gastos = DB::table('gastos_empresa as g')->whereYear('g.fecha', $anio)
            ->selectRaw('g.sede_id, g.rubro_id, EXTRACT(MONTH FROM g.fecha)::int AS mes, SUM(g.comprometido) AS gastado, SUM(g.ejecutado) AS ejecutado, COUNT(*) AS n')
            ->groupBy('g.sede_id', 'g.rubro_id', 'mes')->get();

        return DB::table('presupuesto_empresa_lineas as l')->join('rubros_empresa as r', 'r.id', '=', 'l.rubro_id')->where('l.presupuesto_empresa_id', $pres->id)
            ->orderByRaw('l.sede_id NULLS LAST')->orderBy('r.orden')->select('l.*', 'r.nombre as rubro', 'r.icono')->get()
            ->map(function (object $l) use ($sedes, $ciudades, $gastos): array {
                $meses = [];
                $tp = '0';
                $tg = '0';
                $te = '0';
                $n = 0;
                for ($m = 1; $m <= 12; $m++) {
                    $p = bcadd((string) $l->{sprintf('m%02d', $m)}, '0', 2);
                    $x = $gastos->first(fn ($x): bool => (int) $x->rubro_id === (int) $l->rubro_id && (int) $x->mes === $m && (int) $x->sede_id === (int) $l->sede_id && ($x->sede_id === null) === ($l->sede_id === null));
                    $g = bcadd((string) ($x->gastado ?? '0'), '0', 2);
                    $meses[] = ['mes' => $m, 'presupuestado' => $p, 'gastado' => $g, 'ejecutado' => bcadd((string) ($x->ejecutado ?? '0'), '0', 2)];
                    $tp = bcadd($tp, $p, 2);
                    $tg = bcadd($tg, $g, 2);
                    $te = bcadd($te, (string) ($x->ejecutado ?? '0'), 2);
                    $n += (int) ($x->n ?? 0);
                }
                $pct = bccomp($tp, '0', 2) > 0 ? round((float) $tg / (float) $tp * 100, 1) : 0.0;

                return ['id' => (int) $l->id, 'rubro' => (string) $l->rubro, 'rubro_id' => (int) $l->rubro_id, 'icono' => Icono::de($l->icono)->value, 'sede_id' => $l->sede_id === null ? null : (int) $l->sede_id, 'sede' => $sedes[$l->sede_id ?? 'empresa'] ?? '—',
                    'ciudad' => $l->sede_id === null ? 'Empresa' : (string) ($ciudades[$l->sede_id] ?? $sedes[$l->sede_id] ?? '—'), 'presupuestado' => $tp, 'gastado' => $tg, 'ejecutado' => $te, 'gastos' => $n, 'pct' => $pct,
                    'tono' => $pct > 100 ? 'coral' : ($pct >= 95 ? 'ambar' : ''), 'meses' => $meses];
            })->all();
    }

    /**
     * Los gastos directos de una línea (rubro y sede) en el año, del más reciente al más antiguo, con su origen y su
     * documento (Observación 21.8: los cinco últimos van al panel; «Ver los N» abre todos).
     *
     * @return list<array{id: int, fecha: string, dia: string, numero: string, descripcion: string, proveedor: string, monto: string, ejecutado: string, exceso: ?string, origen: string, origen_nombre: string, documento: ?string, url: ?string}>
     */
    public function gastosDeLinea(int $lineaId, int $anio): array
    {
        $l = DB::table('presupuesto_empresa_lineas')->find($lineaId);

        return $l === null ? [] : $this->gastos($anio, ['rubro' => (int) $l->rubro_id, 'sede' => $l->sede_id === null ? 'empresa' : (int) $l->sede_id]);
    }

    /**
     * Los gastos directos del año, filtrados por rubro, sede ('empresa' = sin sede), origen y mes.
     *
     * @param  array{rubro?: ?int, sede?: int|string|null, origen?: ?string, mes?: ?int}  $filtro
     * @return list<array<string, mixed>>
     */
    public function gastos(int $anio, array $filtro = []): array
    {
        return DB::table('gastos_empresa as g')->join('rubros_empresa as r', 'r.id', '=', 'g.rubro_id')->whereYear('g.fecha', $anio)
            ->when(($filtro['rubro'] ?? null) !== null, fn ($q) => $q->where('g.rubro_id', $filtro['rubro']))
            ->when(($filtro['sede'] ?? null) !== null, fn ($q) => $filtro['sede'] === 'empresa' ? $q->whereNull('g.sede_id') : $q->where('g.sede_id', (int) $filtro['sede']))
            ->when(($filtro['origen'] ?? null) !== null, fn ($q) => $q->where('g.origen', $filtro['origen']))
            ->when(($filtro['mes'] ?? null) !== null, fn ($q) => $q->whereMonth('g.fecha', (int) $filtro['mes']))
            ->orderByDesc('g.fecha')->orderByDesc('g.id')->get(['g.*', 'r.nombre as rubro', 'r.icono'])
            ->map(fn ($g): array => ['id' => (int) $g->id, 'fecha' => CarbonImmutable::parse($g->fecha)->format('d/m/Y'), 'dia' => CarbonImmutable::parse($g->fecha)->format('d/m'),
                'numero' => (string) $g->numero, 'descripcion' => (string) $g->descripcion, 'proveedor' => (string) $g->proveedor, 'rubro' => (string) $g->rubro,
                'monto' => (string) $g->comprometido, 'ejecutado' => (string) $g->ejecutado, 'exceso' => $g->motivo_exceso, 'origen' => (string) $g->origen,
                'origen_nombre' => self::ORIGENES[$g->origen] ?? $g->origen, 'documento' => $g->documento_codigo, 'url' => $g->documento_url,
                'comprobante' => $g->comprobante_ruta, 'rubro_id' => (int) $g->rubro_id, 'sede_id' => $g->sede_id === null ? null : (int) $g->sede_id])->all();
    }

    /** @return list<array{fecha: string, sentido: string, otra: string, mes: int, monto: string, motivo: string}> los traspasos que salieron o entraron a una línea */
    public function traspasosDeLinea(int $lineaId): array
    {
        $sedes = $this->sedes();
        $nombre = fn (int $id): string => ($l = DB::table('presupuesto_empresa_lineas as l')->join('rubros_empresa as r', 'r.id', '=', 'l.rubro_id')->where('l.id', $id)->first(['l.sede_id', 'r.nombre'])) === null
            ? '—' : ($sedes[$l->sede_id ?? 'empresa'] ?? '—').' · '.$l->nombre;

        return DB::table('presupuesto_empresa_traspasos')->where('desde_linea_id', $lineaId)->orWhere('hacia_linea_id', $lineaId)->orderByDesc('created_at')->get()
            ->map(fn ($t): array => ['fecha' => CarbonImmutable::parse($t->created_at)->format('d/m/Y'), 'sentido' => (int) $t->desde_linea_id === $lineaId ? 'sale' : 'entra',
                'otra' => $nombre((int) $t->desde_linea_id === $lineaId ? (int) $t->hacia_linea_id : (int) $t->desde_linea_id), 'mes' => (int) ((int) $t->desde_linea_id === $lineaId ? $t->desde_mes : $t->hacia_mes),
                'monto' => (string) $t->monto, 'motivo' => (string) $t->motivo])->all();
    }

    /** Observación 21.2 (MV-179): el presupuesto de un año ya cerrado se ve pero no se edita. */
    private static function exigirAnioAbierto(int $anio): void
    {
        if (Periodo::cerrado($anio)) {
            throw new RuntimeException("El año {$anio} ya cerró: su presupuesto se ve pero no se cambia.");
        }
    }

    private function exigirBorrador(int $presupuestoId): void
    {
        self::exigirAnioAbierto((int) DB::table('presupuestos_empresa')->where('id', $presupuestoId)->value('anio'));
        if (DB::table('presupuestos_empresa')->where('id', $presupuestoId)->value('estado') !== 'borrador') {
            throw new RuntimeException('El presupuesto aprobado ya no se edita: los cambios van por traspasos.');
        }
    }
}
