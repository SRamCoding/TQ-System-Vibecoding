<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 11.4.1 (t7-personas, MV-116): la demanda de personas de verdad, por categoría y por mes (este y los dos
 * siguientes). Suma (a) las horas de mano de obra del presupuesto vigente de cada proyecto en preparación o en ejecución,
 * repartidas por igual entre su inicio y su fin (insumo de mano de obra → su categoría); un proyecto sin horas de mano de
 * obra en su presupuesto pide lo que tiene asignado; (b) las asignaciones dicen quién se libera y cuándo; (c) las
 * oportunidades abiertas, con sus horas por la probabilidad de su etapa, aparte («probable»). Lo compara con las horas
 * de la gente activa de cada categoría (su jornada; 192 h al mes sin jornada) y da la brecha en personas.
 */
final readonly class DemandaService
{
    /** Meses que mira la demanda: el actual y los siguientes. */
    public const int MESES = 3;

    /** Lo probable de una oportunidad arranca el mes siguiente a su cierre estimado y dura estos meses (supuesto). */
    public const int MESES_PROBABLE = 2;

    public const string SIN_CATEGORIA = 'Sin categoría';

    /** @return list<CarbonImmutable> el primer día de cada mes que se mira */
    public function meses(): array
    {
        $uno = CarbonImmutable::parse(Calendario::hoy())->startOfMonth();

        return array_map(fn (int $i): CarbonImmutable => $uno->addMonths($i), range(0, self::MESES - 1));
    }

    /**
     * @return array{meses: list<string>, filas: list<array<string, mixed>>, avisos: list<string>, cifras: array{activos: int, libres: int, faltan: int, vacantes: int}}
     */
    public function demanda(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $meses = $this->meses();
        $categorias = DB::table('categorias_personal')->orderBy('id')->pluck('nombre', 'id')->all();
        $personas = DB::table('colaboradores')->where('es_activo', true)->get();
        $celdas = [];
        $avisos = [];

        $celda = function (int $cat, int $m) use (&$celdas): array {
            return $celdas[$cat][$m] ??= ['necesita' => '0', 'hay' => '0', 'probable' => '0', 'fuentes' => [], 'proyectos' => []];
        };
        $sumar = function (int $cat, int $m, string $campo, string $horas, ?string $fuente = null, ?int $proyecto = null, ?string $desde = null, bool $porAsignacion = false) use (&$celdas, $celda): void {
            $celdas[$cat][$m] = $celda($cat, $m);
            $c = &$celdas[$cat][$m];
            $c[$campo] = bcadd($c[$campo], $horas, 2);

            if ($fuente !== null) {
                $c['fuentes'][] = $fuente;
            }

            if ($proyecto !== null) {
                $p = &$c['proyectos'][$proyecto];
                $p ??= ['horas' => '0', 'desde' => $desde, 'asignacion' => $porAsignacion];
                $p['horas'] = bcadd($p['horas'], $horas, 2);
                unset($p);
            }

            unset($c);
        };

        // La gente que hay: las horas de cada persona activa en el mes, según su jornada.
        foreach ($personas as $p) {
            foreach ($meses as $i => $ms) {
                $sumar((int) $p->categoria_id, $i, 'hay', $this->horasEnRango($p, $this->desde($ms, $p->ingreso), $this->hasta($ms->endOfMonth(), $p->salida)));
            }
        }

        // (a) Los proyectos en preparación o en ejecución.
        $proyectos = DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_preparacion', 'en_ejecucion'])
            ->where('p.fecha_fin_prevista', '>=', $meses[0]->toDateString())->where('p.fecha_inicio', '<=', end($meses)->endOfMonth()->toDateString())
            ->orderBy('p.fecha_inicio')->get(['p.id', 'p.codigo', 'p.fecha_inicio', 'p.fecha_fin_prevista']);

        foreach ($proyectos as $y) {
            $inicio = CarbonImmutable::parse($y->fecha_inicio);
            $fin = CarbonImmutable::parse($y->fecha_fin_prevista);
            $horas = $this->horasManoDeObra(fn ($q) => $q->where('pr.proyecto_id', $y->id)->where('pr.es_vigente', true));

            if ($horas === []) {
                // Sin horas de mano de obra en su presupuesto: pide lo que tiene asignado.
                foreach ($this->asignacionesDe($y->id) as $a) {
                    foreach ($meses as $i => $ms) {
                        $h = $this->horasAsignadas($a, $ms);

                        if (bccomp($h, '0', 2) > 0) {
                            $sumar((int) $a->categoria_id, $i, 'necesita', $h, null, (int) $y->id, $ms->toDateString(), true);
                        }
                    }
                }

                continue;
            }

            $dias = max(1, (int) $inicio->diffInDays($fin) + 1);

            foreach ($horas as $cat => $total) {
                if ($cat === 0) {
                    $avisos[] = "{$y->codigo} tiene horas de mano de obra con un insumo sin categoría: se cuentan aparte en «".self::SIN_CATEGORIA.'».';
                }

                foreach ($meses as $i => $ms) {
                    $desde = $inicio->max($ms);
                    $hasta = $fin->min($ms->endOfMonth());

                    if ($hasta->lt($desde)) {
                        continue;
                    }

                    $h = bcdiv(bcmul($total, (string) ((int) $desde->diffInDays($hasta) + 1), 4), (string) $dias, 2);
                    $que = $inicio->gte($ms) ? 'arranca el '.$inicio->format('d/m') : ($fin->lte($ms->endOfMonth()) ? 'termina el '.$fin->format('d/m') : 'sigue');
                    $sumar((int) $cat, $i, 'necesita', $h, "{$y->codigo} {$que} · ".self::horas($h), (int) $y->id, $desde->toDateString());
                }
            }
        }

        // (b) Quién se libera (o entra) en cada mes: las asignaciones que terminan o empiezan.
        foreach (DB::table('asignaciones as a')->join('colaboradores as c', 'c.id', '=', 'a.colaborador_id')->join('proyectos as p', 'p.id', '=', 'a.proyecto_id')->where('c.es_activo', true)
            ->where(fn ($q) => $q->whereBetween('a.hasta', [$meses[0]->toDateString(), end($meses)->endOfMonth()->toDateString()])->orWhereBetween('a.desde', [$meses[0]->toDateString(), end($meses)->endOfMonth()->toDateString()]))
            ->orderBy('a.desde')->get(['a.*', 'c.nombres', 'c.categoria_id', 'p.codigo']) as $a) {
            $nombre = explode(' ', (string) $a->nombres)[0];

            foreach ($meses as $i => $ms) {
                if ($a->hasta !== null && CarbonImmutable::parse($a->hasta)->between($ms, $ms->endOfMonth())) {
                    $celdas[$a->categoria_id][$i] = $celda((int) $a->categoria_id, $i);
                    $celdas[$a->categoria_id][$i]['fuentes'][] = "{$nombre} se libera de {$a->codigo} el ".CarbonImmutable::parse($a->hasta)->format('d/m');
                }

                if (CarbonImmutable::parse($a->desde)->between($ms, $ms->endOfMonth()) && CarbonImmutable::parse($a->desde)->gt($hoy)) {
                    $celdas[$a->categoria_id][$i] = $celda((int) $a->categoria_id, $i);
                    $celdas[$a->categoria_id][$i]['fuentes'][] = "{$nombre} entra a {$a->codigo} el ".CarbonImmutable::parse($a->desde)->format('d/m');
                }
            }
        }

        // (c) Lo probable: las oportunidades abiertas con horas de mano de obra en su presupuesto, por su probabilidad.
        $portada = app(PortadaOportunidades::class);
        $probables = [];

        foreach (DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->whereIn('e.codigo', array_map(fn (EtapaAbierta $x): string => $x->value, EtapaAbierta::cases()))
            ->get(['o.id', 'o.numero', 'o.nombre', 'o.fecha_cierre_estimada', 'e.codigo']) as $o) {
            $pre = DB::table('presupuestos')->where('oportunidad_id', $o->id)->whereNull('proyecto_id')->max('id');
            $horas = $pre === null ? [] : $this->horasManoDeObra(fn ($q) => $q->where('pr.id', $pre));

            if ($horas === []) {
                continue;
            }

            $prob = $portada->probabilidad(EtapaAbierta::from($o->codigo));
            $cierre = CarbonImmutable::parse($o->fecha_cierre_estimada ?? $hoy)->max($hoy);
            $arranca = $cierre->addMonthNoOverflow()->startOfMonth();

            foreach ($horas as $cat => $total) {
                $porMes = bcdiv(bcmul($total, (string) $prob, 4), (string) (100 * self::MESES_PROBABLE), 2);
                // Para las tarjetas (11.4.3): lo que pediría si se gana, sin ponderar, en personas por mes.
                $probables[] = ['oportunidad_id' => (int) $o->id, 'numero' => $o->numero, 'nombre' => $o->nombre, 'probabilidad' => $prob, 'categoria_id' => (int) $cat,
                    'personas' => max(1, (int) round((float) $total / self::MESES_PROBABLE / PersonasService::HORAS_MES)), 'arranca' => $arranca->toDateString(), 'horas' => $total];

                foreach ($meses as $i => $ms) {
                    if ($ms->gte($arranca) && $ms->lt($arranca->addMonths(self::MESES_PROBABLE))) {
                        $sumar((int) $cat, $i, 'probable', $porMes, "Probable: {$o->numero} ({$prob} %) · ".self::horas($porMes));
                    }
                }
            }
        }

        // Las vacantes abiertas que ya cubren parte de la brecha.
        $vacantes = DB::table('vacantes as v')->where('v.estado', 'abierta')
            ->selectRaw('v.categoria_id, v.desde, v.cantidad - (SELECT COUNT(*) FROM candidatos c WHERE c.vacante_id = v.id AND c.estado = ?) AS pendientes', ['contratado'])->get();

        $filas = [];
        $usadas = array_keys($celdas);
        $orden = array_keys($categorias);

        if (in_array(0, $usadas, true)) {
            $orden[] = 0;
        }

        foreach ($orden as $cat) {
            $activos = $personas->where('categoria_id', $cat)->count();

            if ($activos === 0 && ! isset($celdas[$cat])) {
                continue;
            }

            // MV-173: quiénes están libres (no solo cuántos), para el «De dónde sale» de «Libres hoy».
            $libres = $personas->where('categoria_id', $cat)->filter(fn (object $p): bool => app(PersonalService::class)->dedicacion((int) $p->id, $hoy) === 0);
            $fila = ['categoria_id' => (int) $cat, 'categoria' => $categorias[$cat] ?? self::SIN_CATEGORIA, 'activos' => $activos,
                'libres' => $libres->count(), 'libres_quienes' => $libres->map(fn (object $p): array => ['id' => (int) $p->id, 'nombres' => (string) $p->nombres])->values()->all(), 'meses' => []];

            foreach ($meses as $i => $ms) {
                $c = $celdas[$cat][$i] ?? ['necesita' => '0', 'hay' => '0', 'probable' => '0', 'fuentes' => [], 'proyectos' => []];
                $falta = bcsub($c['necesita'], $c['hay'], 2);
                $brecha = max(0, (int) round((float) $falta / PersonasService::HORAS_MES));
                $conProbable = max(0, (int) round((float) bcadd($falta, $c['probable'], 2) / PersonasService::HORAS_MES));
                $enVacante = (int) $vacantes->where('categoria_id', $cat)->where('desde', '<=', $ms->endOfMonth()->toDateString())->sum('pendientes');
                // La brecha se atribuye al proyecto que la pide por su presupuesto (el de más horas); los que solo piden lo asignado,
                // después: su gente ya está puesta.
                uasort($c['proyectos'], fn (array $a, array $b): int => [$a['asignacion'], -(float) $a['horas']] <=> [$b['asignacion'], -(float) $b['horas']]);
                $principal = array_key_first($c['proyectos']);
                $fila['meses'][] = [
                    'necesita' => self::personas($c['necesita']), 'hay' => self::personas($c['hay']), 'probable' => self::personas($c['probable']),
                    'brecha' => $brecha, 'probables' => max(0, $conProbable - $brecha), 'en_vacante' => $enVacante, 'fuentes' => $c['fuentes'],
                    'proyecto_id' => $principal, 'desde' => $principal === null ? $ms->toDateString() : max($c['proyectos'][$principal]['desde'], $hoy->toDateString()),
                    'horas_proyecto' => $principal === null ? '0' : $c['proyectos'][$principal]['horas'], 'mes' => $ms->toDateString(),
                ];
            }

            $filas[] = $fila;
        }

        return [
            'meses' => array_map(fn (CarbonImmutable $m): string => ucfirst($m->locale('es')->translatedFormat('F Y')), $meses),
            'filas' => $filas,
            'avisos' => array_values(array_unique($avisos)),
            'probables' => $probables,
            'cifras' => [
                'activos' => $personas->count(),
                'libres' => array_sum(array_column($filas, 'libres')),
                'faltan' => array_sum(array_map(fn (array $f): int => $f['meses'][0]['brecha'], $filas)),
                'faltan_90' => array_sum(array_map(fn (array $f): int => max(array_column($f['meses'], 'brecha')), $filas)),
                'vacantes' => DB::table('vacantes')->where('estado', 'abierta')->count(),
            ],
        ];
    }

    /** Horas en personas (192 h = 1), con un decimal. */
    public static function personas(string $horas): string
    {
        return number_format((float) $horas / PersonasService::HORAS_MES, 1);
    }

    public static function horas(string $h): string
    {
        return number_format((float) $h, 0, '.', ',').' h';
    }

    /**
     * Las horas de mano de obra de un presupuesto, por categoría (0 = el insumo no tiene categoría).
     *
     * @return array<int, string>
     */
    private function horasManoDeObra(\Closure $donde): array
    {
        $q = DB::table('apu_insumos as ai')->join('insumos as i', 'i.id', '=', 'ai.insumo_id')->join('presupuesto_partidas as pp', 'pp.id', '=', 'ai.presupuesto_partida_id')
            ->join('presupuestos as pr', 'pr.id', '=', 'pp.presupuesto_id')->where('i.tipo', 'mano_obra');
        $donde($q);

        return $q->groupByRaw('COALESCE(i.categoria_costo_hora_id, 0)')->selectRaw('COALESCE(i.categoria_costo_hora_id, 0) AS cat, SUM(ai.cantidad * pp.metrado) AS h')
            ->pluck('h', 'cat')->filter(fn ($h): bool => (float) $h > 0)->map(fn ($h): string => bcadd((string) $h, '0', 2))->all();
    }

    /** @return list<object> */
    private function asignacionesDe(int $proyectoId): array
    {
        return DB::table('asignaciones as a')->join('colaboradores as c', 'c.id', '=', 'a.colaborador_id')->where('a.proyecto_id', $proyectoId)->where('c.es_activo', true)
            ->get(['a.*', 'c.categoria_id', 'c.jornada', 'c.vinculo', 'c.ingreso', 'c.salida'])->all();
    }

    private function horasAsignadas(object $a, CarbonImmutable $ms): string
    {
        $desde = $this->desde($ms, $a->desde);
        $hasta = $this->hasta($ms->endOfMonth(), $a->hasta);

        return bcdiv(bcmul($this->horasEnRango($a, $desde, $hasta), (string) $a->porcentaje, 4), '100', 2);
    }

    /** Las horas de trabajo de una persona entre dos fechas: su jornada semanal por los días (192 h al mes sin jornada). */
    private function horasEnRango(object $c, CarbonImmutable $desde, CarbonImmutable $hasta): string
    {
        if ($hasta->lt($desde)) {
            return '0';
        }

        $dias = (string) ((int) $desde->diffInDays($hasta) + 1);
        $semana = TareoService::totalJornada(TareoService::jornadaDe($c));

        return bccomp($semana, '0', 1) > 0
            ? bcdiv(bcmul($semana, $dias, 4), '7', 2)
            : bcdiv(bcmul((string) PersonasService::HORAS_MES, $dias, 4), (string) $desde->daysInMonth, 2);
    }

    private function desde(CarbonImmutable $inicio, ?string $fecha): CarbonImmutable
    {
        return $fecha === null ? $inicio : $inicio->max(CarbonImmutable::parse($fecha));
    }

    private function hasta(CarbonImmutable $fin, ?string $fecha): CarbonImmutable
    {
        return $fecha === null ? $fin : $fin->min(CarbonImmutable::parse($fecha));
    }
}
