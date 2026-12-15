<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Services;

use App\Modules\Erp\Proyectos\Services\PortadaProyectos;
use App\Modules\Erp\Proyectos\Services\ProyectosService;
use App\Modules\Nucleo\Models\LineaSolucion;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 22.7 (MV-199): Personal en proyectos mirado desde el proyecto. La columna de filtros (proyecto de elección
 * única con su aviso, semana, avisos, categoría y estado del proyecto), la cabecera del proyecto elegido con sus cuatro
 * cifras y las tarjetas de las personas de ese proyecto. Una sola consulta de asignaciones para las cuatro semanas del
 * tablero; las cuentas de cada filtro salen de la misma lista que se pinta.
 */
final class PersonalEnProyectosService
{
    /** Estados del proyecto que se pueden filtrar; los dos primeros vienen marcados (regla 21.2: lo cerrado se consulta aquí). */
    public const array ESTADOS = ['ejecucion' => 'En ejecución', 'por_empezar' => 'Por empezar', 'cerrados' => 'Cerrados'];

    public const array ESTADOS_DE_ENTRADA = ['ejecucion', 'por_empezar'];

    /** Avisos de una persona: [etiqueta, tono]. Coral: no cuadra o habilitación incompleta; ámbar: sobreasignado o por vencer. */
    public const array AVISOS = ['no_cuadra' => ['No cuadra', 'coral'], 'incompleta' => ['Habilitación incompleta', 'coral'],
        'sobre' => ['Sobreasignados', 'ambar'], 'por_vencer' => ['Habilitación por vencer', 'ambar']];

    /** Días antes del vencimiento de la habilitación en que la persona pasa a «por vencer». */
    public const int DIAS_POR_VENCER = 30;

    /** Un proyecto «por empezar» entra a la lista si arranca dentro de estas semanas y ya tiene gente asignada. */
    public const int SEMANAS_POR_EMPEZAR = 4;

    /** @return list<CarbonImmutable> esta semana y las tres siguientes (las barritas de cada tarjeta) */
    public function semanas(): array
    {
        return app(PersonalService::class)->semanasDelTablero();
    }

    /**
     * Todo lo que pinta la pantalla.
     *
     * @param  array{proyecto: ?int, semana: string, avisos: list<string>, categorias: list<string>, estados: list<string>, buscar: string}  $f
     * @return array<string, mixed>
     */
    public function vista(array $f): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $semanas = $this->semanas();
        $lunes = CarbonImmutable::parse($f['semana'])->startOfWeek();
        $desde = $semanas[0];
        $hasta = $semanas[3]->addDays(6);

        // Las asignaciones vigentes en algún día de las cuatro semanas (y la semana elegida, si es la pasada).
        $inicio = $lunes->lt($desde) ? $lunes : $desde;
        $filas = DB::table('asignaciones as a')->join('colaboradores as c', 'c.id', '=', 'a.colaborador_id')->where('c.es_activo', true)
            ->where('a.desde', '<=', $hasta->toDateString())->where(fn ($q) => $q->whereNull('a.hasta')->orWhere('a.hasta', '>=', $inicio->toDateString()))
            ->get(['a.colaborador_id', 'a.proyecto_id', 'a.porcentaje', 'a.desde', 'a.hasta']);
        $vigenteEn = fn (object $a, CarbonImmutable $l): bool => $a->desde <= $l->addDays(6)->toDateString() && ($a->hasta === null || $a->hasta >= $l->toDateString());
        $pct = function (int $persona, ?int $proyecto, CarbonImmutable $l) use ($filas, $vigenteEn): int {
            return (int) $filas->filter(fn (object $a): bool => (int) $a->colaborador_id === $persona && ($proyecto === null || (int) $a->proyecto_id === $proyecto) && $vigenteEn($a, $l))->sum('porcentaje');
        };

        // Los proyectos de la columna, con su estado de filtro.
        $proyectos = [];
        foreach (DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_ejecucion', 'en_preparacion', 'cerrado'])
            ->orderBy('p.codigo')->get(['p.id', 'p.codigo', 'p.nombre', 'p.fecha_inicio', 'p.fecha_fin_prevista', 'e.codigo as estado']) as $p) {
            $estado = match ($p->estado) {
                'en_ejecucion' => 'ejecucion',
                'en_preparacion' => 'por_empezar',
                default => 'cerrados',
            };
            $gente = $filas->where('proyecto_id', $p->id)->filter(fn (object $a): bool => $a->desde <= $hasta->toDateString() && ($a->hasta === null || $a->hasta >= $desde->toDateString()))->pluck('colaborador_id')->unique();
            $estaSemana = $filas->where('proyecto_id', $p->id)->filter(fn (object $a): bool => $vigenteEn($a, $lunes))->pluck('colaborador_id')->unique();
            // Por empezar: solo si arranca dentro de cuatro semanas y ya tiene gente.
            if ($estado === 'por_empezar' && ($gente->isEmpty() || $p->fecha_inicio > $desde->addWeeks(self::SEMANAS_POR_EMPEZAR)->toDateString())) {
                continue;
            }
            $proyectos[(int) $p->id] = ['id' => (int) $p->id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'estado' => $estado, 'inicio' => $p->fecha_inicio, 'fin' => $p->fecha_fin_prevista,
                'personas' => $gente->map(fn ($id): int => (int) $id)->values()->all(), 'esta_semana' => $estaSemana->count()];
        }
        $cuentaEstados = array_map(fn (string $e): int => count(array_filter($proyectos, fn (array $p): bool => $p['estado'] === $e)), array_combine(array_keys(self::ESTADOS), array_keys(self::ESTADOS)));
        $estados = $f['estados'] === [] ? self::ESTADOS_DE_ENTRADA : $f['estados'];
        $visibles = array_filter($proyectos, fn (array $p): bool => in_array($p['estado'], $estados, true) || $p['id'] === $f['proyecto']);
        $elegido = $f['proyecto'] !== null && isset($proyectos[$f['proyecto']]) ? $proyectos[$f['proyecto']] : null;

        // Las personas: las del proyecto elegido o las de todos los visibles.
        $ids = $elegido !== null ? $elegido['personas'] : array_values(array_unique(array_merge(...array_values(array_map(fn (array $p): array => $p['personas'], $visibles)) ?: [[]])));
        $gente = DB::table('colaboradores as c')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')->whereIn('c.id', $ids ?: [0])->orderBy('c.nombres')->get(['c.*', 'k.nombre as categoria']);
        $nombreCorto = fn (int $id): string => self::corto((string) ($proyectos[$id]['nombre'] ?? DB::table('proyectos')->where('id', $id)->value('nombre')));
        $pasadaLunes = $hoy->startOfWeek()->subWeek();
        $personas = [];
        foreach ($gente as $c) {
            $id = (int) $c->id;
            $aqui = $pct($id, $elegido['id'] ?? null, $lunes);
            $total = $pct($id, null, $lunes);
            $otros = [];
            foreach ($filas->where('colaborador_id', $id)->filter(fn (object $a): bool => $vigenteEn($a, $lunes) && (int) $a->proyecto_id !== ($elegido['id'] ?? 0))->groupBy('proyecto_id') as $pid => $as) {
                $otros[] = '+ '.(int) $as->sum('porcentaje').' % en '.$nombreCorto((int) $pid);
            }
            $pie = $elegido === null
                ? ($total === 0 ? 'Sin asignar esta semana' : ($total < 100 ? '+ '.(100 - $total).' % sin asignar' : 'Asignado completo'))
                : ($otros !== [] ? implode(' · ', $otros) : ($aqui === 0 ? 'Sin asignar esta semana' : ($total < 100 ? '+ '.(100 - $total).' % sin asignar' : 'Solo en este proyecto')));
            $pa = $this->pasada($c, $pasadaLunes, $elegido['id'] ?? null);
            ['asignado' => $paAsig, 'tareado' => $paTar, 'no_cuadra' => $noCuadra] = $pa;
            $habil = $c->habilitado_hasta === null ? null : CarbonImmutable::parse($c->habilitado_hasta);
            $incompleta = $habil === null || $habil->lt($hoy);
            $porVencer = ! $incompleta && $habil->year < 2099 && $habil->lte($hoy->addDays(self::DIAS_POR_VENCER));
            $faltan = $incompleta ? app(PersonasService::class)->faltantes($id) : [];
            $hab = $incompleta
                ? 'Habilitación incompleta · '.($habil !== null && $habil->lt($hoy) ? 'vencida el '.$habil->format('d/m/Y') : (in_array('SCTR', $faltan, true) ? 'sin SCTR' : 'falta '.mb_strtolower($faltan[0] ?? 'un requisito')))
                : ($habil->year >= 2099 ? 'Habilitado' : 'Habilitado hasta '.$habil->format('d/m/Y'));
            $barras = array_map(function (CarbonImmutable $l) use ($pct, $id): array {
                $t = $pct($id, null, $l);

                return ['etiqueta' => 'Sem '.str_pad((string) $l->isoWeek(), 2, '0', STR_PAD_LEFT), 'total' => $t, 'tono' => $t === 0 ? 'libre' : ($t > 100 ? 'sobre' : 'normal')];
            }, $this->semanas());
            $avisos = array_keys(array_filter(['no_cuadra' => $noCuadra, 'incompleta' => $incompleta, 'sobre' => $total > 100, 'por_vencer' => $porVencer]));
            $personas[] = ['id' => $id, 'nombres' => $c->nombres, 'categoria' => $c->categoria, 'categoria_id' => (int) $c->categoria_id,
                'vinculo' => $c->vinculo === 'planilla' ? 'planilla' : 'eventual', 'avatar' => PersonalService::avatar($c),
                'hab' => $hab, 'hab_tono' => $incompleta ? 'coral' : ($porVencer ? 'ambar' : 'verde'),
                'pct' => $elegido === null ? $total : $aqui, 'total' => $total, 'semanas' => $barras, 'pie' => $pie, 'avisos' => $avisos,
                'pasada' => $paAsig === 0 && ($paTar ?? 0) === 0 ? 'Sem '.$pasadaLunes->isoWeek().' · sin asignación'
                    : 'Sem '.$pasadaLunes->isoWeek().' · asignado '.$paAsig.' % · tareó '.($paTar === null ? $pa['horas'].' h' : $paTar.' %').($noCuadra ? ' · no cuadra' : ''),
                'pasada_tono' => $noCuadra ? 'coral' : '',
                'jornada' => TareoService::totalJornada(TareoService::jornadaDe($c))];
        }

        // Cuentas de los filtros sobre la lista del proyecto (antes de filtrar por aviso y categoría).
        $buscar = mb_strtolower(trim($f['buscar']));
        $base = array_values(array_filter($personas, fn (array $p): bool => $buscar === '' || str_contains(mb_strtolower($p['nombres']), $buscar)));
        $cuentaAvisos = array_map(fn (string $k): int => count(array_filter($base, fn (array $p): bool => in_array($k, $p['avisos'], true))), array_combine(array_keys(self::AVISOS), array_keys(self::AVISOS)));
        $categorias = [];
        foreach ($base as $p) {
            $categorias[$p['categoria_id']] ??= ['nombre' => $p['categoria'], 'n' => 0];
            $categorias[$p['categoria_id']]['n']++;
        }
        uasort($categorias, fn (array $a, array $b): int => $b['n'] <=> $a['n'] ?: strcmp($a['nombre'], $b['nombre']));
        $tarjetas = array_values(array_filter($base, fn (array $p): bool => ($f['avisos'] === [] || array_intersect($f['avisos'], $p['avisos']) !== [])
            && ($f['categorias'] === [] || in_array((string) $p['categoria_id'], $f['categorias'], true))));

        // Cada proyecto de la columna, con su aviso en texto de color.
        $columna = [];
        foreach ($visibles as $p) {
            $noCuadran = 0;
            if ($p['personas'] !== [] && $p['estado'] !== 'cerrados') {
                foreach (DB::table('colaboradores')->whereIn('id', $p['personas'])->get() as $c) {
                    $noCuadran += $this->pasada($c, $pasadaLunes, $p['id'])['no_cuadra'] ? 1 : 0;
                }
            }
            [$nota, $tono] = match (true) {
                $noCuadran > 0 => [$noCuadran.' no cuadra', 'coral'],
                $p['inicio'] > $hoy->toDateString() && $p['estado'] !== 'cerrados' => ['empieza el '.CarbonImmutable::parse($p['inicio'])->format('d/m'), 'acento'],
                $p['estado'] === 'ejecucion' && $p['esta_semana'] === 0 => ['sin personal esta semana', 'ambar'],
                default => ['', ''],
            };
            $columna[] = ['id' => $p['id'], 'codigo' => $p['codigo'], 'nombre' => self::corto($p['nombre']), 'completo' => $p['nombre'], 'n' => count($p['personas']), 'nota' => $nota, 'tono' => $tono, 'estado' => $p['estado']];
        }

        return ['hoy' => $hoy, 'lunes' => $lunes, 'semanas' => $semanas, 'proyectos' => $columna, 'todos' => count(array_unique(array_merge([], ...array_values(array_map(fn (array $p): array => $p['personas'], array_filter($visibles, fn (array $p): bool => in_array($p['estado'], $estados, true))))))), 'elegido' => $elegido,
            'estados' => $estados, 'cuentaEstados' => $cuentaEstados, 'cuentaAvisos' => $cuentaAvisos, 'categorias' => $categorias,
            'tarjetas' => $tarjetas, 'personasBase' => $base, 'visibles' => array_keys($visibles),
            'cabecera' => $this->cabecera($elegido, array_values($visibles), $personas, $lunes, $pasadaLunes, $hoy)];
    }

    /**
     * La cabecera: el proyecto elegido (o el resumen de todos) y sus cuatro cifras.
     *
     * @param  ?array<string, mixed>  $elegido
     * @param  list<array<string, mixed>>  $visibles
     * @param  list<array<string, mixed>>  $personas
     * @return array<string, mixed>
     */
    private function cabecera(?array $elegido, array $visibles, array $personas, CarbonImmutable $lunes, CarbonImmutable $pasada, CarbonImmutable $hoy): array
    {
        $tareo = app(TareoService::class);
        $proyectos = $elegido !== null ? [$elegido] : array_values(array_filter($visibles, fn (array $p): bool => $p['estado'] !== 'cerrados'));
        $horasAsig = '0';
        $enSemana = 0;
        $asigPasada = '0';
        $tarPasada = '0';
        $gastado = '0.00';
        $presupuestado = '0.00';
        $mes = '0.00';
        $detalle = [];
        $jornada = array_column($personas, 'jornada', 'id');

        foreach ($proyectos as $p) {
            $asignados = $tareo->asignados($p['id'], $lunes);
            $h = array_reduce(array_keys($asignados), fn (string $s, int $id): string => bcadd($s, bcdiv(bcmul((string) ($jornada[$id] ?? '48'), (string) $asignados[$id], 2), '100', 2), 2), '0');
            $asigP = $tareo->asignados($p['id'], $pasada);
            $hp = array_reduce(array_keys($asigP), fn (string $s, int $id): string => bcadd($s, $this->pasada(DB::table('colaboradores')->find($id), $pasada, $p['id'])['esperadas'], 2), '0');
            $tp = (string) (DB::table('tareo_lineas as l')->join('tareos as t', 't.id', '=', 'l.tareo_id')->where('t.proyecto_id', $p['id'])->where('t.semana', $pasada->toDateString())
                ->selectRaw('COALESCE(SUM(l.lu + l.ma + l.mi + l.ju + l.vi + l.sa + l.do), 0) AS h')->value('h') ?? '0');
            $m = $tareo->manoDeObra($p['id'], $lunes);
            $delMes = (string) (DB::table('tareo_lineas as l')->join('tareos as t', 't.id', '=', 'l.tareo_id')->where('t.proyecto_id', $p['id'])
                ->whereBetween('t.semana', [$lunes->startOfMonth()->startOfWeek()->toDateString(), $lunes->toDateString()])
                ->selectRaw('COALESCE(SUM((l.lu + l.ma + l.mi + l.ju + l.vi + l.sa + l.do) * l.costo_hora), 0) AS m')->value('m') ?? '0');
            $horasAsig = bcadd($horasAsig, $h, 2);
            $enSemana += count(array_filter($asignados, fn (int $x): bool => $x > 0));
            $asigPasada = bcadd($asigPasada, $hp, 2);
            $tarPasada = bcadd($tarPasada, $tp, 1);
            $gastado = bcadd($gastado, $m['gastado'], 2);
            $presupuestado = bcadd($presupuestado, $m['presupuestado'], 2);
            $mes = bcadd($mes, bcadd($delMes, '0', 2), 2);
            $detalle[] = ['id' => $p['id'], 'codigo' => $p['codigo'], 'nombre' => $p['nombre'], 'personas' => count($asignados), 'horas' => $h, 'asig_pasada' => $hp, 'tareado_pasada' => $tp,
                'gastado' => $m['gastado'], 'presupuestado' => $m['presupuestado'], 'mes' => bcadd($delMes, '0', 2)];
        }
        $noCuadran = count(array_filter($personas, fn (array $p): bool => in_array('no_cuadra', $p['avisos'], true)));
        $pctPasada = bccomp($asigPasada, '0', 2) > 0 ? (int) round((float) $tarPasada * 100 / (float) $asigPasada) : null;
        $limpio = fn (string $h): string => TareoService::limpio(bcadd($h, '0', 1));

        $c = ['semana' => 'Semana '.$lunes->isoWeek().' · '.$lunes->format('d/m').' al '.$lunes->addDays(6)->format('d/m'),
            'personas' => $elegido !== null ? count(array_filter($personas, fn (array $p): bool => $p['pct'] > 0)) : $enSemana,
            'horas' => $limpio($horasAsig), 'pasada_pct' => $pctPasada, 'pasada_texto' => $limpio($tarPasada).' de '.$limpio($asigPasada).' h'.($noCuadran > 0 ? ' · '.$noCuadran.' no cuadra' : ''),
            'pasada_mal' => $noCuadran > 0, 'gastado' => $gastado, 'presupuestado' => $presupuestado, 'mes' => $mes, 'detalle' => $detalle, 'semana_pasada' => $pasada];

        if ($elegido === null) {
            return [...$c, 'todos' => true, 'titulo' => 'Todos los proyectos', 'sub' => count($proyectos).' proyectos en ejecución y por empezar'];
        }

        $r = app(ProyectosService::class)->resumen($elegido['id']);
        $linea = app(PortadaProyectos::class)->lineaPorProyecto()[$elegido['id']] ?? null;
        $inicio = CarbonImmutable::parse($elegido['inicio']);
        $fin = CarbonImmutable::parse($elegido['fin']);
        $plazo = $fin->lte($inicio) ? 100 : max(0, min(100, (int) round($inicio->diffInDays($hoy, false) * 100 / $inicio->diffInDays($fin))));

        return [...$c, 'todos' => false, 'titulo' => $r->nombre, 'codigo' => $r->codigo, 'cliente' => explode(' · ', $r->clienteNombre)[0],
            'contrato' => $r->contratoId === null ? null : ['id' => $r->contratoId, 'codigo' => (string) DB::table('contratos')->where('id', $r->contratoId)->value('codigo')],
            'jefe' => (string) DB::table('users')->where('id', $r->jefeProyectoUserId)->value('name'), 'estado' => $r->estadoNombre, 'estado_codigo' => $r->estado,
            'linea' => $linea === null ? null : LineaSolucion::query()->whereKey($linea)->value('nombre'), 'plazo' => $plazo];
    }

    /**
     * Lo asignado contra lo tareado de una persona en una semana ya pasada (MV-114), en un proyecto o en todos. Lo
     * esperado es su jornada de los días que no fueron feriado por su dedicación; lo tareado se expresa como % de esa
     * jornada efectiva y «no cuadra» si se aparta DESVIO_TAREO puntos o más de lo asignado.
     *
     * @return array{asignado: int, tareado: ?int, horas: string, esperadas: string, no_cuadra: bool}
     */
    public function pasada(object $c, CarbonImmutable $lunes, ?int $proyecto): array
    {
        $tareo = app(TareoService::class);
        $feriados = $tareo->feriados($lunes);
        $jornada = TareoService::jornadaDe($c);
        $efectiva = array_reduce(array_keys($jornada), fn (string $s, string $d): string => isset($feriados[$d]) ? $s : bcadd($s, $jornada[$d], 1), '0');
        $asig = DB::table('asignaciones')->where('colaborador_id', $c->id)->when($proyecto !== null, fn ($q) => $q->where('proyecto_id', $proyecto))
            ->where('desde', '<=', $lunes->addDays(6)->toDateString())->where(fn ($q) => $q->whereNull('hasta')->orWhere('hasta', '>=', $lunes->toDateString()))->sum('porcentaje');
        $horas = (string) (DB::table('tareo_lineas as l')->join('tareos as t', 't.id', '=', 'l.tareo_id')->where('l.colaborador_id', $c->id)->where('t.semana', $lunes->toDateString())
            ->when($proyecto !== null, fn ($q) => $q->where('t.proyecto_id', $proyecto))->selectRaw('COALESCE(SUM(l.lu + l.ma + l.mi + l.ju + l.vi + l.sa + l.do), 0) AS h')->value('h') ?? '0');
        $tareado = bccomp($efectiva, '0', 1) > 0 ? (int) round((float) $horas * 100 / (float) $efectiva) : null;
        $asig = (int) $asig;

        return ['asignado' => $asig, 'tareado' => $tareado, 'horas' => TareoService::limpio($horas), 'esperadas' => bcdiv(bcmul($efectiva, (string) $asig, 2), '100', 2),
            'no_cuadra' => $tareado !== null && ($asig > 0 || $tareado > 0) && abs($tareado - $asig) >= PersonalService::DESVIO_TAREO];
    }

    /** El nombre corto de un proyecto para la columna y los pies: sin el tipo de obra delante cuando es largo. */
    public static function corto(string $nombre): string
    {
        return mb_strlen($nombre) <= 42 ? $nombre : mb_substr($nombre, 0, 40).'…';
    }
}
