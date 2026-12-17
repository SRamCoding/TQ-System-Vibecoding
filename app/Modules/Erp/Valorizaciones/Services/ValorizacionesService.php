<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Services;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Finanzas\Services\CarteraClientesService;
use App\Modules\Erp\Finanzas\Services\FacturasEmitidasService;
use App\Modules\Erp\Presupuestos\Services\FormulaPolinomicaService;
use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Erp\Valorizaciones\Models\Subcontrato;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoAlcance;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoValorizacion;
use App\Modules\Erp\Valorizaciones\Models\Valorizacion;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Services\NumeracionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * MVP rápido (ficha t4-valorizaciones, flujo 10): la valorización se arma desde el avance por partida: metrado ejecutado
 * por precio contractual, más el reajuste con los índices del mes, menos la amortización de los adelantos, menos la
 * retención si la hay, menos las penalidades del periodo. El subcontrato es lo mismo en la dirección contraria.
 */
final readonly class ValorizacionesService
{
    public const string PERMISO_VER = 'erp.valorizaciones.ver';

    public const string PERMISO_GESTIONAR = 'erp.valorizaciones.gestionar';

    /** Observación 26.7 (MV-245): las cinco fases de una valorización, como la tira de 25.9. */
    public const array FASES = ['Borrador', 'Presentada', 'Aprobada', 'Facturada', 'Cobrada'];

    /** Cuántas fases lleva hechas cada estado (−1: en borrador; 4: cobrada, todas hechas). */
    public const array HECHAS = ['borrador' => -1, 'presentada' => 1, 'aprobada' => 2, 'facturada' => 3, 'cobrada' => 4];

    public const array ESTADOS = ['borrador' => 'Borrador', 'presentada' => 'Presentada', 'aprobada' => 'Aprobada, por facturar', 'facturada' => 'Facturada', 'cobrada' => 'Cobrada'];

    public const array RITMOS = ['adelantada' => ['Adelantada', '#16A34A'], 'a_tiempo' => ['A tiempo', '#0891B2'], 'atrasada' => ['Atrasada', '#C2362B']];

    /** Días que tiene la entidad para aprobar una valorización presentada (supuesto del MVP). */
    public const int DIAS_APROBACION = 15;

    /** El precio contractual (sin IGV) de cada partida del presupuesto vigente: su parcial × (venta ÷ costo directo). */
    public function partidasContractuales(Contrato $c): array
    {
        $pre = DB::table('presupuestos')->where('proyecto_id', $c->proyecto_id)->where('es_vigente', true)->first();

        if ($pre === null || bccomp((string) $pre->costo_directo, '0', 2) === 0) {
            return [];
        }

        $venta = bcdiv(app(ContratosService::class)->montoVigente($c), '1.18', 6);
        $factor = bcdiv($venta, (string) $pre->costo_directo, 8);

        return DB::table('presupuesto_partidas')->where('presupuesto_id', $pre->id)->orderBy('codigo')->get(['codigo', 'descripcion', 'parcial'])
            ->map(fn (object $p): array => ['codigo' => $p->codigo, 'descripcion' => $p->descripcion, 'total' => bcadd(bcmul((string) $p->parcial, $factor, 4), '0.005', 2)])->all();
    }

    /** Lo ya valorizado de cada partida (porcentaje acumulado de las valorizaciones aprobadas, también las ya facturadas). */
    public function acumulado(int $contratoId): array
    {
        return DB::table('valorizacion_lineas as l')->join('valorizaciones as v', 'v.id', '=', 'l.valorizacion_id')->where('v.contrato_id', $contratoId)->where('v.estado', '<>', 'borrador')
            ->groupBy('l.codigo')->selectRaw('l.codigo, SUM(l.porcentaje) AS pct')->pluck('pct', 'codigo')->map(fn ($v) => (string) $v)->all();
    }

    public function registrarAdelanto(int $contratoId, string $tipo, string $monto, string $porcentaje, string $fecha): void
    {
        DB::table('contrato_adelantos')->insert(['contrato_id' => $contratoId, 'tipo' => $tipo, 'monto' => $monto, 'porcentaje' => $porcentaje, 'fecha' => $fecha, 'created_at' => now()]);
    }

    /** Cuánto queda por amortizar de los adelantos de un tipo. */
    public function porAmortizar(int $contratoId, string $tipo): string
    {
        $dado = (string) (DB::table('contrato_adelantos')->where('contrato_id', $contratoId)->where('tipo', $tipo)->sum('monto') ?: '0');
        $col = $tipo === 'directo' ? 'amortizacion_directo' : 'amortizacion_materiales';
        // Observación 26.7: lo amortizado cuenta desde que la valorización deja el borrador (también presentada y facturada).
        $amortizado = (string) (DB::table('valorizaciones')->where('contrato_id', $contratoId)->where('estado', '<>', 'borrador')->sum($col) ?: '0');

        return bcsub($dado, $amortizado, 2);
    }

    /**
     * Arma la valorización del periodo con el avance de cada partida (porcentaje del periodo).
     *
     * @param  array<string, string>  $avances  código de partida => porcentaje del periodo
     */
    public function armar(int $contratoId, string $periodo, array $avances, string $amortizacionMateriales = '0', string $retencionPct = '0'): Valorizacion
    {
        return DB::transaction(function () use ($contratoId, $periodo, $avances, $amortizacionMateriales, $retencionPct): Valorizacion {
            $c = Contrato::query()->lockForUpdate()->findOrFail($contratoId);

            if (DB::table('valorizaciones')->where('contrato_id', $c->id)->where('estado', 'borrador')->exists()) {
                throw new RuntimeException('Ya hay una valorización en borrador: apruébala antes de armar otra.');
            }

            $acumulado = $this->acumulado($c->id);
            $lineas = [];
            $avance = '0';

            foreach ($this->partidasContractuales($c) as $p) {
                $pct = (string) ($avances[$p['codigo']] ?? '0');

                if (bccomp($pct, '0', 2) <= 0) {
                    continue;
                }

                if (bccomp(bcadd($acumulado[$p['codigo']] ?? '0', $pct, 2), '100', 2) > 0) {
                    throw new RuntimeException("La partida {$p['codigo']} pasaría el 100 % valorizado.");
                }

                $monto = bcadd(bcdiv(bcmul($p['total'], $pct, 6), '100', 6), '0.005', 2);
                $lineas[] = [...$p, 'porcentaje' => $pct, 'monto' => $monto];
                $avance = bcadd($avance, $monto, 2);
            }

            $pre = DB::table('presupuestos')->where('proyecto_id', $c->proyecto_id)->where('es_vigente', true)->value('id');
            $base = $c->fecha_firma?->subMonth()->format('Y-m') ?? $c->fecha_inicio->subMonth()->format('Y-m');

            try {
                $factor = app(FormulaPolinomicaService::class)->factor((int) $pre, $base, $periodo)['k'];
            } catch (Throwable) {
                $factor = '1.0000';
            }

            $reajuste = app(FormulaPolinomicaService::class)->reajuste($avance, $factor);
            $pctDirecto = (string) (DB::table('contrato_adelantos')->where('contrato_id', $c->id)->where('tipo', 'directo')->value('porcentaje') ?? '0');
            $directo = bcadd(bcdiv(bcmul($avance, $pctDirecto, 6), '100', 6), '0.005', 2);
            $directo = bccomp($directo, $this->porAmortizar($c->id, 'directo'), 2) > 0 ? $this->porAmortizar($c->id, 'directo') : $directo;
            $materiales = bccomp($amortizacionMateriales, $this->porAmortizar($c->id, 'materiales'), 2) > 0 ? $this->porAmortizar($c->id, 'materiales') : $amortizacionMateriales;
            $retencion = bcadd(bcdiv(bcmul($avance, $retencionPct, 6), '100', 6), '0.005', 2);
            [$y, $m] = explode('-', $periodo);
            $penalidad = (string) (DB::table('contrato_penalidades')->where('contrato_id', $c->id)->whereYear('fecha', (int) $y)->whereMonth('fecha', (int) $m)->sum('monto') ?: '0');
            $neto = bcsub(bcsub(bcsub(bcsub(bcadd($avance, $reajuste, 2), $directo, 2), $materiales, 2), $retencion, 2), $penalidad, 2);

            $v = Valorizacion::query()->create([
                'contrato_id' => $c->id, 'numero' => (int) DB::table('valorizaciones')->where('contrato_id', $c->id)->max('numero') + 1, 'periodo' => $periodo, 'periodo_base' => $base,
                'avance' => $avance, 'factor' => $factor, 'reajuste' => $reajuste, 'amortizacion_directo' => $directo, 'amortizacion_materiales' => $materiales,
                'retencion' => $retencion, 'penalidad' => bcadd($penalidad, '0', 2), 'neto' => $neto, 'estado' => 'borrador',
            ]);

            foreach ($lineas as $l) {
                $v->lineas()->create(['codigo' => $l['codigo'], 'descripcion' => mb_substr($l['descripcion'], 0, 250), 'total' => $l['total'], 'porcentaje' => $l['porcentaje'], 'monto' => $l['monto']]);
            }

            return $v;
        });
    }

    /** Aprueba: queda lista para su comprobante por el neto (flujo 4, tramo 5). */
    public function aprobar(int $valorizacionId): void
    {
        Valorizacion::query()->whereKey($valorizacionId)->whereIn('estado', ['borrador', 'presentada'])->update(['estado' => 'aprobada', 'aprobada_at' => Calendario::ahora()]);
    }

    /** Observación 26.7 (MV-245): el borrador se presenta a la entidad; desde ese día corre su plazo para aprobarla. */
    public function presentar(int $valorizacionId): void
    {
        $n = Valorizacion::query()->whereKey($valorizacionId)->where('estado', 'borrador')->update(['estado' => 'presentada', 'presentada_at' => Calendario::ahora()]);

        if ($n === 0) {
            throw new RuntimeException('Solo se presenta una valorización en borrador.');
        }
    }

    /**
     * Observación 26.7 (MV-245, lienzo `cobranzas/Valorizaciones.dc.html`): la portada. Una tarjeta por contrato que
     * valoriza (los vigentes o culminados con al menos una valorización), con su avance frente a lo programado a hoy y la
     * valorización del mes (la última) con su tira de fases y el siguiente paso; los filtros y las cuatro cifras.
     *
     * @param  array{estado?: ?string, ritmos?: list<string>, lineas?: list<string>, buscar?: string}  $f
     * @return array<string, mixed>
     */
    public function tablero(array $f = []): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $todos = [];

        foreach (Contrato::query()->whereIn('estado', ['vigente', 'culminado'])->whereIn('id', DB::table('valorizaciones')->select('contrato_id'))->orderBy('codigo')->get() as $c) {
            $todos[] = $this->resumen($c, $hoy);
        }

        $buscar = mb_strtolower(trim((string) ($f['buscar'] ?? '')));
        $pasa = fn (array $t, array $sin = []): bool => (in_array('estado', $sin, true) || ($f['estado'] ?? null) === null || $t['estado'] === $f['estado'])
            && (in_array('ritmos', $sin, true) || ($f['ritmos'] ?? []) === [] || in_array($t['ritmo'], $f['ritmos'], true))
            && (in_array('lineas', $sin, true) || ($f['lineas'] ?? []) === [] || in_array((string) $t['linea_id'], $f['lineas'], true))
            && ($buscar === '' || str_contains(mb_strtolower($t['codigo'].' '.$t['entidad'].' '.$t['obra']), $buscar));
        $cuenta = fn (string $campo, string $sin): array => array_count_values(array_map(fn (array $t): string => (string) $t[$campo], array_filter($todos, fn (array $t): bool => $pasa($t, [$sin]))));
        $lineas = [];

        foreach ($todos as $t) {
            if ($t['linea_id'] !== null) {
                $lineas[(string) $t['linea_id']] = $t['linea'];
            }
        }

        asort($lineas);
        $vals = DB::table('valorizaciones as v')->join('contratos as c', 'c.id', '=', 'v.contrato_id')->whereIn('c.estado', ['vigente', 'culminado'])->get(['v.*']);
        $aprobadas = $vals->where('estado', 'aprobada');
        $presentadas = $vals->where('estado', 'presentada');
        $vence = $presentadas->map(fn ($v) => CarbonImmutable::parse($v->presentada_at ?? $v->updated_at)->addDays(self::DIAS_APROBACION))->sort()->first();
        $conAdelanto = 0;
        $porAmortizar = '0';

        foreach (DB::table('contrato_adelantos')->distinct()->pluck('contrato_id') as $id) {
            $x = bcadd($this->porAmortizar((int) $id, 'directo'), $this->porAmortizar((int) $id, 'materiales'), 2);

            if (bccomp($x, '0', 2) > 0) {
                $porAmortizar = bcadd($porAmortizar, $x, 2);
                $conAdelanto++;
            }
        }

        $conIgv = fn ($col): string => array_reduce($col->all(), fn (string $a, $v): string => bcadd($a, $this->conIgv((string) $v->neto), 2), '0');

        return [
            'tarjetas' => array_values(array_filter($todos, fn (array $t): bool => $pasa($t))),
            'total' => count($todos),
            'cuentas' => ['estado' => $cuenta('estado', 'estado'), 'ritmo' => $cuenta('ritmo', 'ritmos'), 'linea' => $cuenta('linea_id', 'lineas')],
            'lineas' => $lineas,
            'cifras' => [
                'aprobadas' => $conIgv($aprobadas), 'nAprobadas' => $aprobadas->count(),
                'presentadas' => $conIgv($presentadas), 'nPresentadas' => $presentadas->count(), 'vence' => $vence,
                'borradores' => $vals->where('estado', 'borrador')->count(), 'hasta' => $hoy->addMonthNoOverflow()->startOfMonth()->addDays(4),
                'porAmortizar' => $porAmortizar, 'conAdelanto' => $conAdelanto,
            ],
        ];
    }

    /** El neto con IGV: lo que dice la factura (el mismo cálculo de «Listo para facturar»). */
    public function conIgv(string $neto): string
    {
        return bcadd($neto, bcadd(bcmul($neto, '0.18', 4), '0.005', 2), 2);
    }

    /** La venta sin IGV del contrato: la base del avance. */
    private function venta(Contrato $c): string
    {
        return bcdiv(app(ContratosService::class)->montoVigente($c), '1.18', 2);
    }

    /** Lo que debería llevar a una fecha: el plazo transcurrido, en línea recta (no hay cronograma valorizado). */
    private function programado(Contrato $c, CarbonImmutable $al): float
    {
        $inicio = CarbonImmutable::parse($c->fecha_inicio);
        $dias = max(1, (int) $c->plazo_dias);

        return round(max(0, min(100, $inicio->diffInDays($al, false) / $dias * 100)), 1);
    }

    /** @return array{0: string, 1: float} el ritmo (adelantada, a_tiempo, atrasada) y la diferencia en puntos */
    public static function ritmo(float $avance, float $plazo): array
    {
        $d = round($avance - $plazo, 1);

        return [$d > 2 ? 'adelantada' : ($d < -2 ? 'atrasada' : 'a_tiempo'), $d];
    }

    /** El estado que se ve: una facturada cuya factura ya se cobró es «cobrada». */
    private function estadoDe(object $v): array
    {
        $f = DB::table('comprobantes')->where('valorizacion_id', $v->id)->where('clase', 'venta')->where('tipo', 'factura')->where('estado', '<>', 'anulado')->orderByDesc('id')->first(['id', 'serie_numero', 'estado', 'total', 'saldo']);
        $cobro = $f === null ? null : DB::table('movimientos_caja')->where('comprobante_id', $f->id)->where('tipo', 'ingreso')->max('fecha');

        return [$v->estado === 'facturada' && $f !== null && $f->estado === 'cobrado' ? 'cobrada' : $v->estado, $f, $cobro];
    }

    /**
     * La frase del siguiente paso y su tono (verde, ámbar, coral, turquesa), como en Cobranzas.
     *
     * @return array{0: string, 1: string}
     */
    private function paso(object $v, string $estado, ?object $f, ?string $cobro, string $ritmo, CarbonImmutable $hoy): array
    {
        $hace = function ($d) use ($hoy): string {
            $n = (int) CarbonImmutable::parse($d)->startOfDay()->diffInDays($hoy);

            return $n === 0 ? 'hoy' : ($n === 1 ? 'ayer' : "hace {$n} días");
        };
        $riesgo = $ritmo === 'atrasada' ? '. La obra va atrasada: riesgo de penalidad' : '';

        return match ($estado) {
            'borrador' => [($v->avance > 0 ? 'Borrador listo: revisa y preséntalo a la entidad' : 'Borrador: falta cargar el avance de sus partidas').$riesgo, $riesgo === '' ? 'tq' : 'mal'],
            'presentada' => (function () use ($v, $hoy, $hace, $riesgo): array {
                $desde = CarbonImmutable::parse($v->presentada_at ?? $v->updated_at);
                $vence = $desde->addDays(self::DIAS_APROBACION);

                return ['Presentada '.$hace($desde).': la entidad tiene hasta el '.FacturasEmitidasService::fechaLarga($vence).' para aprobarla'.$riesgo,
                    $riesgo !== '' ? 'mal' : ($vence->lessThan($hoy) ? 'warn' : 'tq')];
            })(),
            'aprobada' => ['Aprobada '.($v->aprobada_at ? $hace($v->aprobada_at) : '').': ya está en «Listo para facturar»', 'ok'],
            'facturada' => (function () use ($f): array {
                $c = $f === null ? null : app(CarteraClientesService::class)->deFactura((int) $f->id);

                return ['Facturada ('.($f->serie_numero ?? '—').')'.($c === null ? '' : ' · '.mb_lcfirst($c['paso'])),
                    ['verde' => 'ok', 'ambar' => 'warn', 'coral' => 'mal'][$c['tono'] ?? ''] ?? 'tq'];
            })(),
            'cobrada' => ['Cobrada'.($cobro ? ' el '.FacturasEmitidasService::fechaLarga($cobro) : ''), 'ok'],
            default => ['', 'tq'],
        };
    }

    /** @return array<string, mixed> la tarjeta de un contrato */
    private function resumen(Contrato $c, CarbonImmutable $hoy): array
    {
        $venta = $this->venta($c);
        $vals = DB::table('valorizaciones')->where('contrato_id', $c->id)->orderBy('numero')->get();
        $avance = $venta > 0 ? round((float) bcdiv(bcmul((string) $vals->sum('avance'), '100', 4), $venta, 4), 1) : 0.0;
        $plazo = $this->programado($c, $hoy);
        [$ritmo, $d] = self::ritmo($avance, $plazo);
        $ultima = $vals->last();
        [$estado, $f, $cobro] = $this->estadoDe($ultima);
        [$paso, $tono] = $this->paso($ultima, $estado, $f, $cobro, $ritmo, $hoy);
        $op = DB::table('oportunidades')->where('id', $c->oportunidad_id)->value('linea_solucion_id');

        return [
            'id' => $c->id, 'codigo' => $c->codigo, 'entidad' => (string) DB::table('parties')->where('id', $c->cliente_party_id)->value('razon_social'),
            'obra' => (string) (DB::table('proyectos')->where('id', $c->proyecto_id)->value('nombre') ?? $c->objeto), 'monto' => app(ContratosService::class)->montoVigente($c),
            'avance' => $avance, 'plazo' => $plazo, 'ritmo' => $ritmo, 'puntos' => abs($d),
            'linea_id' => $op, 'linea' => $op === null ? null : DB::table('lineas_solucion')->where('id', $op)->value('nombre'),
            'val' => 'Valorización '.$ultima->numero.' · '.FacturasEmitidasService::mes(CarbonImmutable::parse($ultima->periodo.'-01')).(in_array($estado, ['borrador'], true) && (float) $ultima->neto <= 0 ? '' : ' · S/ '.number_format((float) $this->conIgv((string) $ultima->neto), 2)),
            'estado' => $estado === 'cobrada' ? 'facturada' : $estado, 'estadoReal' => $estado, 'hechas' => self::HECHAS[$estado] ?? -1, 'paso' => $paso, 'tono' => $tono,
        ];
    }

    /**
     * Observación 26.7 (MV-245, lienzo `cobranzas/FichaContratoVal.dc.html`): la ficha del contrato. Cabecera, cuatro
     * cifras, la curva «Avance frente al plazo» mes a mes y las valorizaciones (la más reciente primero) con su avance
     * por partida y «Del avance al neto». Lee lo que `armar` ya calculó: aquí no se recalcula nada.
     *
     * @return array<string, mixed>
     */
    public function ficha(int $contratoId): ?array
    {
        $c = Contrato::query()->find($contratoId);

        if ($c === null) {
            return null;
        }

        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $r = $this->resumen($c, $hoy);
        $venta = $this->venta($c);
        $monto = $r['monto'];
        $valorizado = bcdiv(bcmul($monto, (string) $r['avance'], 4), '100', 2);
        $vals = DB::table('valorizaciones')->where('contrato_id', $c->id)->orderBy('numero')->get();
        $inicio = CarbonImmutable::parse($c->fecha_inicio);
        $fin = $inicio->addDays((int) $c->plazo_dias);
        $adelanto = (string) (DB::table('contrato_adelantos')->where('contrato_id', $c->id)->where('tipo', 'directo')->sum('monto') ?: '0');
        $fianza = DB::table('contrato_garantias')->where('contrato_id', $c->id)->where('tipo', 'adelanto')->orderByDesc('vencimiento')->value('vencimiento');
        $cobrado = '0';
        $nCobradas = 0;
        $lista = [];
        $previo = [];
        $acum = '0';

        foreach ($vals as $v) {
            [$estado, $f, $cobro] = $this->estadoDe($v);
            [$paso, $tono] = $this->paso($v, $estado, $f, $cobro, $r['ritmo'], $hoy);

            if ($f !== null) {
                $cobrado = bcadd($cobrado, bcsub((string) $f->total, (string) $f->saldo, 2), 2);
                $nCobradas += $estado === 'cobrada' ? 1 : 0;
            }

            $acum = bcadd($acum, (string) $v->avance, 2);
            $partidas = [];

            foreach (DB::table('valorizacion_lineas')->where('valorizacion_id', $v->id)->orderBy('codigo')->get() as $l) {
                $partidas[] = ['nombre' => $l->codigo.' · '.$l->descripcion, 'precio' => (string) $l->total, 'antes' => $previo[$l->codigo] ?? '0', 'mes' => (string) $l->porcentaje, 'monto' => (string) $l->monto];
                $previo[$l->codigo] = bcadd($previo[$l->codigo] ?? '0', (string) $l->porcentaje, 2);
            }

            $neto = (string) $v->neto;
            $escalera = [['Avance del mes', (string) $v->avance, '']];
            $escalera[] = ['Reajuste (K = '.rtrim(rtrim(number_format((float) $v->factor, 4, '.', ''), '0'), '.').')', (string) $v->reajuste, bccomp((string) $v->reajuste, '0', 2) >= 0 ? '+' : '−'];
            $pctDirecto = DB::table('contrato_adelantos')->where('contrato_id', $c->id)->where('tipo', 'directo')->value('porcentaje');

            foreach ([['amortizacion_directo', 'Amortización del adelanto'.($pctDirecto ? ' ('.rtrim(rtrim((string) $pctDirecto, '0'), '.').' %)' : '')], ['amortizacion_materiales', 'Amortización de materiales'], ['retencion', 'Retención de garantía']] as [$col, $txt]) {
                if (bccomp((string) $v->{$col}, '0', 2) > 0) {
                    $escalera[] = [$txt, (string) $v->{$col}, '−'];
                }
            }

            $escalera[] = ['Penalidad', (string) $v->penalidad, bccomp((string) $v->penalidad, '0', 2) > 0 ? '−' : ''];
            $escalera[] = ['Neto (sin IGV)', $neto, '='];
            $escalera[] = ['IGV (18 %)', bcsub($this->conIgv($neto), $neto, 2), '+'];

            $lista[] = [
                'id' => $v->id, 'numero' => $v->numero, 'nombre' => 'Valorización '.$v->numero.' · '.FacturasEmitidasService::mes(CarbonImmutable::parse($v->periodo.'-01')),
                'periodo' => $v->periodo, 'pct' => $venta > 0 ? round((float) bcdiv(bcmul((string) $v->avance, '100', 4), $venta, 4), 1) : 0,
                'acum' => $venta > 0 ? round((float) bcdiv(bcmul($acum, '100', 4), $venta, 4), 1) : 0, 'estado' => $estado, 'hechas' => self::HECHAS[$estado] ?? -1,
                'paso' => $paso, 'tono' => $tono, 'neto' => $this->conIgv($neto), 'partidas' => $partidas, 'escalera' => $escalera, 'factura' => $f,
            ];
        }

        // La curva: por mes desde el inicio hasta el fin del plazo, lo que debería llevar y lo que lleva (acumulado).
        $curva = [];
        $mes = $inicio->startOfMonth();
        $acumMes = '0';

        while ($mes->lessThanOrEqualTo($fin->startOfMonth()) && count($curva) < 24) {
            $finMes = $mes->endOfMonth()->startOfDay();
            $acumMes = bcadd($acumMes, (string) $vals->where('periodo', $mes->format('Y-m'))->sum('avance'), 2);
            $llega = $mes->lessThanOrEqualTo($hoy->startOfMonth());
            $curva[] = ['mes' => mb_convert_case(mb_substr(FacturasEmitidasService::mes($mes), 0, 3), MB_CASE_TITLE), 'anio' => $mes->year,
                'plan' => $this->programado($c, $finMes->greaterThan($fin) ? $fin : $finMes), 'real' => $llega && $venta > 0 ? round((float) bcdiv(bcmul($acumMes, '100', 4), $venta, 4), 1) : null];
            $mes = $mes->addMonthNoOverflow();
        }

        $siguiente = $vals->isEmpty() ? $hoy->startOfMonth() : CarbonImmutable::parse($vals->last()->periodo.'-01')->addMonthNoOverflow();

        return [
            'contrato' => $c, 'r' => $r, 'proyecto_id' => $c->proyecto_id, 'firma' => $c->fecha_firma, 'fin' => $fin,
            'monto' => $monto, 'valorizado' => $valorizado, 'faltan' => bcsub($monto, $valorizado, 2),
            'adelanto' => $adelanto, 'porAmortizar' => $this->porAmortizar($c->id, 'directo'), 'fianza' => $fianza,
            'cobrado' => $cobrado, 'nCobradas' => $nCobradas, 'nVals' => $vals->count(),
            'curva' => $curva, 'vals' => array_reverse($lista), 'siguiente' => $siguiente,
            'hayBorrador' => $vals->contains(fn ($v) => $v->estado === 'borrador'),
        ];
    }

    /**
     * @param  array<int, string>|list<array{partida: int, monto: string, descripcion?: ?string}>  $alcance  partida => monto, o
     *                                                                                                       las líneas con su descripción propia (observación 22.2: dos líneas pueden imputarse a la misma partida)
     * @param  array{ruc?: ?string, contacto?: ?string, fecha_firma?: ?string, plazo_hasta?: ?string}  $datos
     */
    public function crearSubcontrato(int $proyectoId, string $subcontratista, string $objeto, string $adelantoPct, string $retencionPct, array $alcance, array $datos = []): Subcontrato
    {
        $lineas = array_is_list($alcance) && is_array($alcance[0] ?? null) ? $alcance
            : array_map(fn (int $partida, string $monto): array => ['partida' => $partida, 'monto' => $monto], array_keys($alcance), array_values($alcance));

        return DB::transaction(function () use ($proyectoId, $subcontratista, $objeto, $adelantoPct, $retencionPct, $lineas, $datos): Subcontrato {
            $total = array_reduce($lineas, fn (string $s, array $l): string => bcadd($s, (string) $l['monto'], 2), '0');
            $sc = Subcontrato::query()->create([
                'codigo' => app(NumeracionService::class)->siguiente('subcontrato', new FormatoNumeracion('SUBCONTR'), Calendario::ahora()), 'proyecto_id' => $proyectoId,
                'subcontratista' => $subcontratista, 'objeto' => $objeto, 'monto' => $total, 'adelanto_pct' => $adelantoPct, 'retencion_pct' => $retencionPct,
                'ruc' => $datos['ruc'] ?? null, 'contacto' => $datos['contacto'] ?? null, 'fecha_firma' => $datos['fecha_firma'] ?? Calendario::hoy(), 'plazo_hasta' => $datos['plazo_hasta'] ?? null,
            ]);

            foreach ($lineas as $l) {
                $this->comprometerLinea($sc, (int) $l['partida'], (string) $l['monto'], $l['descripcion'] ?? null);
            }

            return $sc;
        });
    }

    /** Observación 22.5: una línea nueva del alcance con su destino (la partida, vía Presupuestos) y su monto comprometido. */
    public function comprometerLinea(Subcontrato $sc, int $partidaId, string $monto, ?string $descripcion = null): SubcontratoAlcance
    {
        $a = $sc->alcance()->create(['partida_control_id' => $partidaId, 'monto' => $monto, 'descripcion' => $descripcion === null || trim($descripcion) === '' ? null : mb_substr(trim($descripcion), 0, 200)]);
        $imputaciones = app(ImputacionService::class);
        $imputaciones->destinar($a, app(PartidasService::class)->destino($partidaId), Calendario::ahora(), 'PEN');
        $imputaciones->mover($a, MomentoImputacion::Comprometido, bcadd($monto, '0', 2));

        return $a;
    }

    /**
     * La valorización del subcontratista por su avance del periodo: amortiza el adelanto y retiene la garantía. Con
     * `$porLinea` (línea del alcance => monto) se valoriza cada línea por su cuenta y el avance sale de la suma; sin él,
     * cada línea avanza el mismo porcentaje. Guarda lo valorizado de cada línea (observación 22.2).
     *
     * @param  array<int, string>|null  $porLinea
     */
    public function valorizarSubcontrato(int $subcontratoId, string $periodo, string $avancePct, ?array $porLinea = null): SubcontratoValorizacion
    {
        $sc = Subcontrato::query()->with('alcance')->findOrFail($subcontratoId);

        if ($sc->estado !== 'en_ejecucion') {
            throw new RuntimeException("{$sc->codigo} no está en ejecución: ya no recibe valorizaciones.");
        }

        if ($porLinea === null) {
            $porLinea = [];

            foreach ($sc->alcance as $a) {
                $porLinea[$a->id] = bcadd(bcdiv(bcmul((string) $a->monto, $avancePct, 6), '100', 6), '0.005', 2);
            }
        }

        $monto = array_reduce($porLinea, fn (string $s, string $m): string => bcadd($s, $m, 2), '0.00');
        $previo = (string) ($sc->valorizaciones()->sum('monto') ?: '0');

        if (bccomp(bcadd($previo, $monto, 2), (string) $sc->monto, 2) > 0) {
            throw new RuntimeException('El avance pasaría el 100 %.');
        }

        $avance = bccomp((string) $sc->monto, '0', 2) === 0 ? '0' : bcadd(bcdiv(bcmul($monto, '100', 6), (string) $sc->monto, 6), '0.005', 2);
        $amort = bcadd(bcdiv(bcmul($monto, (string) $sc->adelanto_pct, 6), '100', 6), '0.005', 2);
        $ret = bcadd(bcdiv(bcmul($monto, (string) $sc->retencion_pct, 6), '100', 6), '0.005', 2);

        return $sc->valorizaciones()->create(['numero' => $sc->valorizaciones()->count() + 1, 'periodo' => $periodo, 'avance_pct' => $avance, 'monto' => $monto,
            'amortizacion' => $amort, 'retencion' => $ret, 'neto' => bcsub(bcsub($monto, $amort, 2), $ret, 2), 'estado' => 'por_aprobar', 'partidas' => array_map('strval', $porLinea)]);
    }

    /** Aprobada, pasa a ejecutado en las partidas del alcance (lo valorizado en cada línea) y a cuentas por pagar por el neto. */
    public function aprobarSubcontrato(int $valorizacionId): void
    {
        DB::transaction(function () use ($valorizacionId): void {
            $v = SubcontratoValorizacion::query()->lockForUpdate()->findOrFail($valorizacionId);

            if ($v->estado !== 'por_aprobar') {
                throw new RuntimeException('Esa valorización ya se aprobó.');
            }

            $sc = Subcontrato::query()->with('alcance')->findOrFail($v->subcontrato_id);
            $reparto = (array) ($v->partidas ?? []);

            foreach ($sc->alcance as $a) {
                $monto = $v->partidas !== null ? bcadd((string) ($reparto[$a->id] ?? '0'), '0', 2) : bcadd(bcdiv(bcmul((string) $a->monto, (string) $v->avance_pct, 6), '100', 6), '0.005', 2);

                if (bccomp($monto, '0', 2) > 0) {
                    app(ImputacionService::class)->mover($a, MomentoImputacion::Ejecutado, $monto);
                }
            }

            $v->update(['estado' => 'aprobada']);
        });
    }

    public function retencionAcumulada(int $subcontratoId): string
    {
        return bcadd((string) (SubcontratoValorizacion::query()->where('subcontrato_id', $subcontratoId)->whereIn('estado', ['aprobada', 'pagada'])->sum('retencion') ?: '0'), '0', 2);
    }
}
