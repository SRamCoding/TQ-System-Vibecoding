<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Services;

use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Models\HitoContrato;
use App\Modules\Nucleo\Models\LineaSolucion;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 6.11 (ficha t2-contratos): lo que muestran las tarjetas de `/contratos`, sus cinco cifras, sus filtros, el
 * calendario de vencimientos y los avisos de Mien. Todo sale de `ContratosService` (monto y plazo vigentes, penalidad
 * diaria, tope, avance valorizado): la tarjeta, la ficha y el tablero del proyecto dicen los mismos números.
 */
final readonly class TableroContratos
{
    /** Más de estos puntos de avance detrás del tiempo: «atrasado». */
    public const int PUNTOS_ATRASO = 10;

    /**
     * Observación 22.2 (MV-194): los filtros en una columna a la izquierda. Estado (por defecto, los tres primeros),
     * Avisos (los de las cintas), Línea de solución, Cliente y Año (MV-179).
     */
    public const array ESTADOS_FILTRO = ['por_completar' => 'Por completar', 'vigentes' => 'Vigentes', 'culminados' => 'Culminados', 'anulados' => 'Anulados'];

    public const array ESTADOS_POR_DEFECTO = ['por_completar', 'vigentes', 'culminados'];

    /** Clave del aviso => [etiqueta del filtro, tono de su punto]. */
    public const array AVISOS_FILTRO = ['vencido' => ['Plazo vencido', 'coral'], 'penalidad' => ['Con penalidad', 'coral'], 'atrasado' => ['Atrasados', 'ambar'], 'fianza' => ['Fianza por vencer', 'ambar']];

    /** Una carta fianza a estos días o menos avisa en ámbar; a 30 o menos (o vencida), en coral. */
    public const int DIAS_FIANZA = 60;

    /** Observación 21.2 (MV-179): sin chip elegido se ve lo vivo (por completar y vigentes). */
    public const array ESTADOS_VIVOS = ['borrador', 'vigente'];

    public const array ORDENES = ['urgencia' => 'Urgencia', 'monto' => 'Monto', 'dias' => 'Días restantes', 'atraso' => 'Atraso', 'cliente' => 'Cliente'];

    private const array MESES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public function __construct(private ContratosService $contratos) {}

    /**
     * Una tarjeta por contrato (sin los anulados; con ellos, para la lista con el chip «Anulados», MV-179).
     *
     * @return list<array<string, mixed>>
     */
    public function tarjetas(bool $conAnulados = false): array
    {
        $contratos = Contrato::query()->with(['cliente', 'hitos'])->when(! $conAnulados, fn ($q) => $q->where('estado', '!=', 'anulado'))->orderBy('codigo')->get();
        $lineas = $this->lineas($contratos->pluck('oportunidad_id')->filter()->map(fn ($o): int => (int) $o)->unique()->values()->all());

        return $contratos->map(fn (Contrato $c): array => $this->tarjeta($c, $lineas))->all();
    }

    /**
     * MV-194: la línea de solución de cada oportunidad (por el servicio de Oportunidades) con su nombre.
     *
     * @param  list<int>  $oportunidades
     * @return array<int, array{id: int, nombre: string}> oportunidad => línea
     */
    public function lineas(array $oportunidades): array
    {
        $porOportunidad = app(OportunidadesService::class)->lineasDeSolucion($oportunidades);
        $nombres = LineaSolucion::query()->whereKey(array_values(array_unique($porOportunidad)))->pluck('nombre', 'id');

        return array_map(fn (int $l): array => ['id' => $l, 'nombre' => (string) ($nombres[$l] ?? '')], $porOportunidad);
    }

    /**
     * @param  array<int, array{id: int, nombre: string}>|null  $lineas  las de `lineas()`; sin ellas, se buscan
     * @return array<string, mixed>
     */
    public function tarjeta(Contrato $c, ?array $lineas = null): array
    {
        $lineas ??= $c->oportunidad_id === null ? [] : $this->lineas([(int) $c->oportunidad_id]);
        $linea = $c->oportunidad_id === null ? null : ($lineas[(int) $c->oportunidad_id] ?? null);
        $s = $this->contratos;
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $vigente = $c->estado === 'vigente';
        $cerrado = in_array($c->estado, ['culminado', 'liquidado', 'resuelto'], true);
        $restan = $s->diasRestantes($c);
        $tiempo = $cerrado ? '100.0' : $s->tiempoPct($c);
        $avance = $s->avancePct($c);
        // MV-194: un contrato vigente sin valorizaciones lleva 0 % de avance contra su plazo (puede ir «atrasado»).
        $atraso = $avance === null && ! $vigente ? null : self::entero(bcsub($tiempo, $avance ?? '0', 1));
        $aplicada = $s->penalidadAplicada($c);
        $riesgo = $s->penalidadEnRiesgo($c);
        $fianza = $this->fianza($c, $hoy);

        $t = [
            // MV-179: el año del filtro «Periodo», el de su firma (si no tiene, el de su alta).
            'id' => $c->id, 'codigo' => $c->codigo, 'anio' => (int) ($c->fecha_firma ?? $c->created_at)->format('Y'), 'numero_entidad' => $c->numero_entidad, 'objeto' => $c->objeto,
            'cliente' => (string) $c->cliente?->razon_social, 'cliente_id' => $c->cliente_party_id,
            'estado' => $c->estado, 'estado_etiqueta' => Contrato::ESTADOS[$c->estado], 'estado_color' => Contrato::COLORES[$c->estado],
            'monto' => $s->montoVigente($c), 'tiene_adendas' => $c->adendas()->exists(),
            'plazo' => $s->plazoVigente($c), 'fin' => $s->fin($c), 'restan' => $restan, 'vencido' => $vigente && $restan < 0,
            'tiempo_pct' => $tiempo, 'plazo_texto' => $this->textoPlazo($c->estado, $restan, $aplicada),
            'avance_pct' => $avance, 'atraso' => $atraso, 'atrasado' => $vigente && $atraso !== null && $atraso > self::PUNTOS_ATRASO,
            'hitos' => $this->hitos($c, $hoy), 'diaria' => $s->penalidadDiaria($c), 'tope' => $s->tope($c), 'aplicada' => $aplicada, 'riesgo' => $riesgo,
            'con_penalidad' => bccomp($aplicada, '0', 2) > 0 || bccomp($riesgo, '0', 2) > 0,
            'fianza' => $fianza, 'fianza_30' => ! $cerrado && $fianza['dias'] !== null && $fianza['dias'] <= 30,
            // MV-194: la hoja: su línea de solución, la firma al pie, su grupo y sus avisos en cintas.
            'linea_id' => $linea['id'] ?? null, 'linea' => $linea['nombre'] ?? null,
            'firma' => $c->fecha_firma === null ? 'Sin firmar' : 'Firmado el '.$c->fecha_firma->format('d/m/Y'),
            'grupo' => match (true) {
                $c->estado === 'borrador' => 'por_completar', $c->estado === 'vigente' => 'vigentes', $c->estado === 'anulado' => 'anulados', default => 'culminados'
            },
        ];
        $t['avisos'] = $this->avisosDeCinta($t);

        return $t;
    }

    /**
     * Observación 22.2 (MV-194): los avisos de la hoja, en cintas sobre su membrete (pieza de MV-174), de más grave a
     * menos. Solo los vigentes: borrador, al día, culminado y anulado van sin cinta.
     *
     * @param  array<string, mixed>  $t  una tarjeta de `tarjeta()`
     * @return list<array{clave: string, texto: string, corto: string, tono: string}>
     */
    public function avisosDeCinta(array $t): array
    {
        if ($t['estado'] !== 'vigente') {
            return [];
        }

        $d = $t['fianza']['dias'];
        $fianza = $d !== null && $d <= self::DIAS_FIANZA
            ? ['clave' => 'fianza', 'texto' => $d < 0 ? 'FIANZA VENCIDA' : 'FIANZA POR VENCER', 'corto' => 'FIANZA', 'tono' => $d <= 30 ? 'coral' : 'ambar'] : null;
        $avisos = array_values(array_filter([
            $t['vencido'] ? ['clave' => 'vencido', 'texto' => 'PLAZO VENCIDO', 'corto' => 'VENCIDO', 'tono' => 'coral'] : null,
            bccomp((string) $t['aplicada'], '0', 2) > 0 ? ['clave' => 'penalidad', 'texto' => 'CON PENALIDAD', 'corto' => 'PENALIDAD', 'tono' => 'coral'] : null,
            $t['atrasado'] ? ['clave' => 'atrasado', 'texto' => 'ATRASADO', 'corto' => 'ATRASADO', 'tono' => 'ambar'] : null,
            $fianza,
        ]));
        usort($avisos, fn (array $a, array $b): int => ($a['tono'] === 'coral' ? 0 : 1) <=> ($b['tono'] === 'coral' ? 0 : 1));

        return $avisos;
    }

    /**
     * MV-194: los filtros de la columna izquierda. `$f` = ['estados' => [...], 'avisos' => [...], 'lineas' => [...],
     * 'clientes' => [...], 'anios' => [...]] (dentro de un grupo basta una opción; entre grupos, todas). `$salvo` deja
     * fuera un grupo, para contar sus opciones con los demás filtros puestos.
     *
     * @param  list<array<string, mixed>>  $tarjetas  con `avisos` ya puestos
     * @param  array<string, list<int|string>>  $f
     * @return list<array<string, mixed>>
     */
    public function filtrar(array $tarjetas, array $f, string $buscar = '', ?string $salvo = null): array
    {
        $buscar = mb_strtolower(trim($buscar));
        $en = fn (string $grupo, mixed $valor): bool => $grupo === $salvo || ($f[$grupo] ?? []) === [] || in_array($valor, $f[$grupo], false);

        return array_values(array_filter($tarjetas, fn (array $t): bool => $en('estados', $t['grupo'])
            && ($salvo === 'avisos' || ($f['avisos'] ?? []) === [] || array_intersect(array_column($t['avisos'], 'clave'), $f['avisos']) !== [])
            && $en('lineas', $t['linea_id']) && $en('clientes', $t['cliente_id']) && $en('anios', $t['anio'])
            && ($buscar === '' || str_contains(mb_strtolower($t['codigo'].' '.$t['numero_entidad'].' '.$t['objeto'].' '.$t['cliente']), $buscar))));
    }

    /**
     * Las opciones de cada grupo de filtros con su cantidad (con los demás filtros puestos).
     *
     * @param  list<array<string, mixed>>  $tarjetas
     * @param  array<string, list<int|string>>  $f
     * @return array<string, array<int|string, array{etiqueta: string, cantidad: int, tono?: string}>>
     */
    public function opciones(array $tarjetas, array $f, string $buscar = ''): array
    {
        $cuenta = fn (string $grupo, callable $clave): array => array_count_values(array_map(fn ($v): string => (string) $v,
            array_merge(...array_map(fn (array $t): array => (array) $clave($t), $this->filtrar($tarjetas, $f, $buscar, $grupo)) ?: [[]])));
        $n = ['estados' => $cuenta('estados', fn (array $t) => $t['grupo']), 'avisos' => $cuenta('avisos', fn (array $t) => array_column($t['avisos'], 'clave')),
            'lineas' => $cuenta('lineas', fn (array $t) => $t['linea_id'] ?? []), 'clientes' => $cuenta('clientes', fn (array $t) => $t['cliente_id']), 'anios' => $cuenta('anios', fn (array $t) => $t['anio'])];
        $lineas = collect($tarjetas)->filter(fn (array $t): bool => $t['linea_id'] !== null)->pluck('linea', 'linea_id')->sort()->all();
        $clientes = collect($tarjetas)->pluck('cliente', 'cliente_id')->all();
        // Los clientes, los de más contratos primero (los que se ven sin «Ver los N clientes»).
        uksort($clientes, fn ($a, $b): int => [-($n['clientes'][(string) $a] ?? 0), $clientes[$a]] <=> [-($n['clientes'][(string) $b] ?? 0), $clientes[$b]]);
        $anios = array_unique(array_column($tarjetas, 'anio'));
        rsort($anios);
        $op = fn (array $etiquetas, string $grupo): array => array_map(fn (string $e, int|string $k): array => ['etiqueta' => $e, 'cantidad' => $n[$grupo][(string) $k] ?? 0], $etiquetas, array_keys($etiquetas));

        return [
            'estados' => array_combine(array_keys(self::ESTADOS_FILTRO), $op(self::ESTADOS_FILTRO, 'estados')),
            'avisos' => array_combine(array_keys(self::AVISOS_FILTRO), array_map(fn (array $o, array $a): array => $o + ['tono' => $a[1]], $op(array_combine(array_keys(self::AVISOS_FILTRO), array_column(self::AVISOS_FILTRO, 0)), 'avisos'), self::AVISOS_FILTRO)),
            'lineas' => array_combine(array_keys($lineas), $op($lineas, 'lineas')) ?: [],
            'clientes' => array_combine(array_keys($clientes), $op($clientes, 'clientes')) ?: [],
            'anios' => array_combine($anios, $op(array_combine($anios, array_map('strval', $anios)), 'anios')) ?: [],
        ];
    }

    /**
     * Las cinco cifras de arriba: vigentes, monto vigente, penalidad en riesgo, cartas fianza a 30 días y lo garantizado.
     *
     * @param  list<array<string, mixed>>  $tarjetas
     * @return array<string, string>
     */
    public function cifras(array $tarjetas): array
    {
        $vigentes = array_filter($tarjetas, fn (array $t): bool => $t['estado'] === 'vigente');
        $suma = fn (array $lista, string $campo): string => array_reduce($lista, fn (string $total, array $t): string => bcadd($total, (string) $t[$campo], 2), '0.00');
        $hasta = CarbonImmutable::parse(Calendario::hoy())->addDays(30)->toDateString();
        $garantias = $this->garantiasVivas();

        return [
            'vigentes' => (string) count($vigentes),
            'monto' => $suma($vigentes, 'monto'),
            'riesgo' => $suma($tarjetas, 'riesgo'),
            'fianzas' => (string) (clone $garantias)->where('g.vencimiento', '<=', $hasta)->count(),
            'garantizado' => bcadd((string) ((clone $garantias)->sum('g.monto') ?: '0'), '0', 2),
        ];
    }

    /**
     * Las cartas fianza vivas (vigentes o renovadas) de contratos que siguen abiertos: de aquí salen «Cartas fianza a 30
     * días» y «Garantizado con bancos», y su «De dónde sale» (MV-173).
     */
    public function garantiasVivas(): Builder
    {
        return DB::table('contrato_garantias as g')->join('contratos as c', 'c.id', '=', 'g.contrato_id')->whereNotIn('c.estado', ['anulado', 'culminado', 'liquidado', 'resuelto'])
            ->whereIn('g.estado', ['vigente', 'renovada']);
    }

    /**
     * Ordena las tarjetas. Urgencia: borradores, vencidos (el más atrasado primero), carta fianza a 30 días, por días
     * restantes y, al final, los culminados.
     *
     * @param  list<array<string, mixed>>  $tarjetas
     * @return list<array<string, mixed>>
     */
    public function ordenar(array $tarjetas, string $orden): array
    {
        $cerrado = fn (array $t): int => in_array($t['estado'], ['borrador', 'vigente'], true) ? 0 : 1;

        usort($tarjetas, match ($orden) {
            'monto' => fn (array $a, array $b): int => bccomp((string) $b['monto'], (string) $a['monto'], 2),
            'dias' => fn (array $a, array $b): int => [$cerrado($a), $a['restan']] <=> [$cerrado($b), $b['restan']],
            'atraso' => fn (array $a, array $b): int => [$a['atraso'] === null ? 1 : 0, -($a['atraso'] ?? 0), $cerrado($a)] <=> [$b['atraso'] === null ? 1 : 0, -($b['atraso'] ?? 0), $cerrado($b)],
            'cliente' => fn (array $a, array $b): int => [mb_strtolower($a['cliente']), $a['codigo']] <=> [mb_strtolower($b['cliente']), $b['codigo']],
            default => fn (array $a, array $b): int => $this->urgencia($a) <=> $this->urgencia($b),
        });

        return $tarjetas;
    }

    /**
     * @param  array<string, mixed>  $t
     * @return array{int, int, string}
     */
    private function urgencia(array $t): array
    {
        return match (true) {
            $t['estado'] === 'borrador' => [0, $t['restan'], $t['codigo']],
            $t['vencido'] => [1, $t['restan'], $t['codigo']],
            $t['estado'] === 'vigente' && $t['fianza_30'] => [2, (int) $t['fianza']['dias'], $t['codigo']],
            $t['estado'] === 'vigente' => [3, $t['restan'], $t['codigo']],
            $t['estado'] === 'anulado' => [5, -$t['id'], $t['codigo']],
            default => [4, -$t['id'], $t['codigo']],
        };
    }

    /**
     * El calendario de vencimientos: fin de plazo de los contratos vigentes y vencimiento de las cartas fianza vigentes,
     * en columnas: Vencidos, Esta semana, las tres siguientes y luego por mes.
     *
     * @return list<array{clave: string, titulo: string, items: list<array<string, mixed>>}>
     */
    public function calendario(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $finSemana = $hoy->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();
        $columnas = ['vencidos' => ['clave' => 'vencidos', 'titulo' => 'Vencidos', 'items' => []], 'semana-0' => ['clave' => 'semana-0', 'titulo' => 'Esta semana', 'items' => []]];

        for ($n = 1; $n <= 3; $n++) {
            $desde = $finSemana->addDays(1 + 7 * ($n - 1));
            $columnas["semana-{$n}"] = ['clave' => "semana-{$n}", 'titulo' => 'Semana del '.$desde->format('d/m'), 'items' => []];
        }

        $eventos = [];

        foreach (Contrato::query()->with('garantias')->whereIn('estado', ['vigente', 'borrador', 'culminado'])->get() as $c) {
            if ($c->estado === 'vigente') {
                $eventos[] = ['tipo' => 'fin', 'fecha' => $this->contratos->fin($c), 'contrato_id' => $c->id, 'codigo' => $c->codigo, 'texto' => 'Fin de plazo', 'monto' => $this->contratos->montoVigente($c)];
            }

            foreach ($c->garantias->whereIn('estado', ['vigente', 'renovada']) as $g) {
                $eventos[] = ['tipo' => 'fianza', 'fecha' => $g->vencimiento, 'contrato_id' => $c->id, 'codigo' => $c->codigo, 'texto' => 'Carta fianza · '.$g->banco, 'monto' => bcadd((string) $g->monto, '0', 2)];
            }
        }

        usort($eventos, fn (array $a, array $b): int => [$a['fecha']->toDateString(), $a['codigo']] <=> [$b['fecha']->toDateString(), $b['codigo']]);

        foreach ($eventos as $e) {
            $f = $e['fecha'];
            $e['dias'] = (int) $hoy->diffInDays($f, false);
            $e['cuando'] = $e['dias'] < 0 ? 'venció hace '.self::dias(-$e['dias']) : ($e['dias'] === 0 ? 'vence hoy' : $f->format('d/m/Y'));

            if ($f->lt($hoy)) {
                $clave = 'vencidos';
            } elseif ($f->lte($finSemana)) {
                $clave = 'semana-0';
            } elseif ($f->lte($finSemana->addDays(21))) {
                $clave = 'semana-'.(intdiv((int) $finSemana->diffInDays($f) - 1, 7) + 1);
            } else {
                $clave = $f->format('Y-m');
                $columnas[$clave] ??= ['clave' => $clave, 'titulo' => self::MESES[(int) $f->format('n')].' '.$f->format('Y'), 'items' => []];
            }

            $columnas[$clave]['items'][] = $e;
        }

        return array_values($columnas);
    }

    /**
     * Los avisos para Mien: carta fianza a 30 días, contrato que vence en 7 días (o ya venció) y contrato atrasado
     * contra su plazo.
     *
     * @return array{fianzas: list<array<string, mixed>>, plazos: list<array<string, mixed>>, atrasos: list<array<string, mixed>>}
     */
    public function avisos(): array
    {
        $avisos = ['fianzas' => [], 'plazos' => [], 'atrasos' => []];

        foreach ($this->ordenar($this->tarjetas(), 'urgencia') as $t) {
            $url = '/contratos/'.$t['id'];

            if ($t['fianza_30'] && $t['estado'] !== 'borrador') {
                $d = (int) $t['fianza']['dias'];
                $avisos['fianzas'][] = ['texto' => "La carta fianza de {$t['codigo']} ".($d < 0 ? 'venció hace '.self::dias(-$d) : ($d === 0 ? 'vence hoy' : 'vence en '.self::dias($d))),
                    'nota' => $t['fianza']['banco'].' · S/ '.number_format((float) $t['fianza']['monto'], 2), 'url' => $url, 'tono' => $d < 0 ? 'danger' : 'warning'];
            }

            if ($t['estado'] === 'vigente' && $t['restan'] <= 7) {
                $avisos['plazos'][] = ['texto' => $t['restan'] < 0 ? "El contrato {$t['codigo']} venció hace ".self::dias(-$t['restan']) : "El contrato {$t['codigo']} vence en ".self::dias($t['restan']),
                    'nota' => bccomp($t['riesgo'], '0', 2) > 0 ? 'Penalidad en riesgo S/ '.number_format((float) $t['riesgo'], 2) : null, 'url' => $url, 'tono' => $t['restan'] < 0 ? 'danger' : 'warning'];
            }

            if ($t['atrasado']) {
                $avisos['atrasos'][] = ['texto' => "{$t['codigo']} va atrasado {$t['atraso']} puntos contra su plazo", 'nota' => "Plazo {$t['tiempo_pct']} % · avance {$t['avance_pct']} %", 'url' => $url, 'tono' => 'warning'];
            }
        }

        return $avisos;
    }

    public static function dias(int $n): string
    {
        return $n === 1 ? '1 día' : "{$n} días";
    }

    /** Redondeo al entero, mitad hacia arriba, sin pasar por float. */
    public static function entero(string $x): int
    {
        return (int) (str_starts_with($x, '-') ? bcsub($x, '0.5', 0) : bcadd($x, '0.5', 0));
    }

    private function textoPlazo(string $estado, int $restan, string $aplicada = '0'): string
    {
        return match (true) {
            $estado === 'borrador' => 'Por activar · '.self::dias(max(0, $restan)).' de plazo',
            // MV-194: el culminado dice si terminó a tiempo o con penalidad.
            $estado === 'culminado' => bccomp($aplicada, '0', 2) > 0 ? 'Culminado con penalidad aplicada' : 'Culminado a tiempo',
            $estado !== 'vigente' => Contrato::ESTADOS[$estado],
            $restan < 0 => 'vencido hace '.self::dias(-$restan),
            $restan === 0 => 'vence hoy',
            default => ($restan === 1 ? '1 día restante' : "{$restan} días restantes"),
        };
    }

    /**
     * El semáforo de la carta fianza: verde vigente, ámbar a 60 días o menos, coral a 30 o menos o vencida (MV-194),
     * gris sin carta.
     *
     * @return array{tono: string, texto: string, dias: ?int, banco: ?string, monto: ?string, vence: ?string}
     */
    private function fianza(Contrato $c, CarbonImmutable $hoy): array
    {
        $g = $this->contratos->fianzaVigente($c);

        if ($g === null) {
            $solicitada = $c->garantias()->where('estado', 'solicitada')->exists();

            return ['tono' => 'gris', 'texto' => $solicitada ? 'Carta fianza solicitada' : 'Sin carta fianza', 'dias' => null, 'banco' => null, 'monto' => null, 'vence' => null];
        }

        $d = (int) $hoy->diffInDays($g->vencimiento, false);

        // MV-194: ámbar a 60 días o menos; coral a 30 o menos o vencida (reemplaza «coral solo vencida» de 18.4).
        return ['tono' => $d <= 30 ? 'coral' : ($d <= self::DIAS_FIANZA ? 'ambar' : 'verde'),
            'texto' => 'Carta fianza '.($d < 0 ? 'vencida hace '.self::dias(-$d) : ($d <= 60 ? 'vence en '.self::dias($d) : 'vence el '.$g->vencimiento->format('d/m/Y'))),
            'dias' => $d, 'banco' => $g->banco, 'monto' => bcadd((string) $g->monto, '0', 2), 'vence' => $g->vencimiento->format('d/m/Y')];
    }

    /**
     * Los hitos sobre una línea del inicio al fin, con su posición en % y si están cumplidos, vencidos o por venir.
     *
     * @return array{puntos: list<array<string, mixed>>, hoy: ?int, proximo: ?string}
     */
    private function hitos(Contrato $c, CarbonImmutable $hoy): array
    {
        $hitos = $c->hitos;
        $inicio = $hitos->map(fn (HitoContrato $h): CarbonImmutable => $h->fecha_prevista)->push($c->fecha_inicio)->min();
        $fin = $hitos->map(fn (HitoContrato $h): CarbonImmutable => $h->fecha_prevista)->push($this->contratos->fin($c))->max();
        $total = max(1, (int) $inicio->diffInDays($fin));
        $pos = fn (CarbonImmutable $f): int => intdiv(max(0, min($total, (int) $inicio->diffInDays($f, false))) * 100, $total);
        $cortos = ['Firma del contrato' => 'Firma', 'Entrega de equipos' => 'Entrega', 'Instalación' => 'Instalación', 'Conformidad' => 'Conformidad'];
        $proximo = $hitos->first(fn (HitoContrato $h): bool => $h->fecha_real === null);

        return [
            'puntos' => $hitos->map(fn (HitoContrato $h): array => ['nombre' => $h->nombre, 'corto' => $cortos[$h->nombre] ?? $h->nombre, 'pos' => $pos($h->fecha_prevista),
                'fecha' => $h->fecha_prevista->format('d/m/Y'),
                'estado' => $h->fecha_real !== null ? 'cumplido' : ($h->fecha_prevista->lt($hoy) ? 'vencido' : 'pendiente')])->values()->all(),
            'hoy' => in_array($c->estado, ['borrador', 'vigente'], true) && $hoy->gte($inicio) ? $pos($hoy) : null,
            'proximo' => $proximo === null ? null : ($cortos[$proximo->nombre] ?? $proximo->nombre).' · '.$proximo->fecha_prevista->format('d/m'),
        ];
    }
}
