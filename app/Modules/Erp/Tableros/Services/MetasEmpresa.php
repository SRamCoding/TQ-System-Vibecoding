<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\MargenDelProyecto;
use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use App\Modules\Nucleo\Tiempo\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 16.2.3 (MV-142): las metas del año que fija Gerencia: ventas (S/), margen (%) y días de cobro,
 * generales o por tipo de negocio (línea de solución) o por sede. La portada de Techquk, «¿Cuánto se ganó?» y
 * Cobranzas las leen de aquí. Cada cambio queda en su historial con su motivo.
 */
final class MetasEmpresa
{
    public const string PERMISO_FIJAR = 'erp.metas.fijar';

    public const array CLAVES = ['ventas' => 'Ventas del año', 'margen' => 'Margen al cierre', 'cobranza' => 'Días de cobro'];

    /** La meta del año (general si no se da tipo de negocio ni sede), o null si Gerencia no la fijó. */
    public function valor(int $anio, string $clave, ?int $linea = null, ?int $sede = null): ?string
    {
        $v = DB::table('metas_empresa')->where('anio', $anio)->where('clave', $clave)
            ->when($linea === null, fn ($q) => $q->whereNull('linea_solucion_id'), fn ($q) => $q->where('linea_solucion_id', $linea))
            ->when($sede === null, fn ($q) => $q->whereNull('sede_id'), fn ($q) => $q->where('sede_id', $sede))->value('valor');

        return $v === null ? null : (string) $v;
    }

    /** Si las tres metas generales del año están fijadas. */
    public function fijadas(int $anio): bool
    {
        return DB::table('metas_empresa')->where('anio', $anio)->whereNull('linea_solucion_id')->whereNull('sede_id')->distinct()->count('clave') >= count(self::CLAVES);
    }

    /**
     * Las metas del año con su avance contra lo esperado a la fecha: {id, clave, titulo, ambito, meta, actual, esperado,
     * barra (0..100), marca (0..100, lo esperado), tono, nota, medible}.
     *
     * @return list<array<string, mixed>>
     */
    public function conAvance(int $anio): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $fraccion = $anio < $hoy->year ? 1.0 : ($anio > $hoy->year ? 0.0 : $hoy->dayOfYear / ($hoy->isLeapYear() ? 366 : 365));
        $rg = app(ResultadosGerencia::class);
        $proyectos = $rg->proyectos();
        $delAnio = $rg->delAnio($anio, $proyectos);
        $porTipo = collect($rg->porGrupo(array_values(array_filter($proyectos, fn (array $p): bool => $p['estado'] === 'en_marcha' || $p['anio'] === $anio)), 'tipo', null))->keyBy('grupo');
        $dias = app(CobranzaService::class)->diasPromedio();
        $filas = DB::table('metas_empresa as m')->leftJoin('lineas_solucion as l', 'l.id', '=', 'm.linea_solucion_id')->leftJoin('party_sedes as s', 's.id', '=', 'm.sede_id')
            ->where('m.anio', $anio)->orderByRaw('m.linea_solucion_id is not null, m.sede_id is not null')->orderByRaw("array_position(array['ventas','margen','cobranza']::varchar[], m.clave)")
            ->get(['m.*', 'l.nombre as linea', 's.nombre as sede', 's.ciudad']);

        return $filas->map(function ($m) use ($anio, $fraccion, $delAnio, $porTipo, $dias): array {
            $meta = (float) $m->valor;
            $ambito = $m->linea !== null ? (string) $m->linea : ($m->sede !== null ? 'Sede '.($m->ciudad ?: $m->sede) : 'Toda la empresa');
            $base = ['id' => (int) $m->id, 'clave' => (string) $m->clave, 'titulo' => self::CLAVES[$m->clave] ?? $m->clave, 'ambito' => $ambito, 'general' => $m->linea === null && $m->sede === null,
                'meta' => (string) $m->valor, 'linea_id' => $m->linea_solucion_id, 'sede_id' => $m->sede_id];
            if ($m->sede !== null) {
                return [...$base, 'medible' => false, 'actual' => null, 'barra' => 0, 'marca' => null, 'tono' => '', 'nota' => 'Sin medir: los proyectos todavía no tienen sede'];
            }
            if ($m->clave === 'ventas') {
                $actual = $m->linea === null ? (float) $delAnio['vendido'] : $this->vendidoDeLinea($anio, (int) $m->linea_solucion_id);
                $esperado = $meta * $fraccion;
                // Observación 18.4: ir bajo lo esperado no es una pérdida: ámbar, nunca coral.
                $tono = $actual >= $esperado ? 'verde' : 'ambar';

                return [...$base, 'medible' => true, 'actual' => (string) $actual, 'barra' => $meta > 0 ? min(100, $actual / $meta * 100) : 0, 'marca' => round($fraccion * 100, 1), 'tono' => $tono,
                    'nota' => number_format($meta > 0 ? $actual / $meta * 100 : 0, 0).' % de la meta · lo esperado a hoy '.number_format($fraccion * 100, 0).' %'];
            }
            if ($m->clave === 'margen') {
                $actual = $m->linea === null ? $delAnio['final'] : ($porTipo[$m->linea]['margen'] ?? null);
                $tono = MargenDelProyecto::tono($actual, (string) $m->valor);

                // MV-170: la barra la dibuja `gerencia.barra-margen` (el 0 al centro), no esta lista.
                // MV-176: la general lleva también el margen de hoy, para la flecha de tendencia.
                return [...$base, 'medible' => $actual !== null, 'actual' => $actual, 'hoy' => $m->linea === null ? $delAnio['hoy'] : null, 'barra' => null, 'marca' => null, 'tono' => $tono,
                    'nota' => $actual === null ? 'Sin proyectos de este tipo en el año' : ((float) $actual < $meta ? 'faltan '.number_format($meta - (float) $actual, 1).' puntos' : 'meta alcanzada')];
            }
            $tono = $dias === null ? '' : ($dias <= $meta ? 'verde' : 'ambar');

            return [...$base, 'medible' => $dias !== null, 'actual' => $dias === null ? null : (string) $dias, 'barra' => $dias === null ? 0 : min(100, $meta / max(1, $dias) * 100), 'marca' => 100, 'tono' => $tono,
                'nota' => $dias === null ? 'Todavía no hay cobros para medir' : ($dias <= $meta ? 'se cobra a tiempo' : 'se cobra '.($dias - (int) $meta).' días tarde')];
        })->all();
    }

    private function vendidoDeLinea(int $anio, int $linea): float
    {
        $ct = app(ContratosService::class);

        return (float) Contrato::query()->whereYear('fecha_firma', $anio)->whereNotIn('estado', ['anulado'])
            ->whereIn('oportunidad_id', DB::table('oportunidades')->where('linea_solucion_id', $linea)->select('id'))->get()
            ->reduce(fn (string $a, Contrato $c): string => bcadd($a, bcdiv((string) $ct->montoVigente($c), bcadd('1', bcdiv((string) $c->igv_pct, '100', 6), 6), 2), 2), '0');
    }

    /** Fija o cambia una meta; deja su historial. Solo quien tiene el permiso de fijar metas. */
    /**
     * MV-179: los años con datos en «Metas del año» (sus metas o proyectos que empezaron ese año), para el selector
     * «Años anteriores».
     *
     * @return list<int>
     */
    public function aniosConDatos(): array
    {
        return array_values(array_unique([...Periodo::aniosDe('metas_empresa', 'anio', esAnio: true), ...Periodo::aniosDe('proyectos', 'fecha_inicio')]));
    }

    public function guardar(User $u, int $anio, string $clave, string $valor, ?int $linea, ?int $sede, string $motivo): void
    {
        if (! $u->can(self::PERMISO_FIJAR)) {
            throw new RuntimeException('Solo Gerencia fija las metas del año.');
        }
        if (Periodo::cerrado($anio)) {
            // MV-179: un año ya cerrado se ve pero no se edita.
            throw new RuntimeException("El año {$anio} ya cerró: sus metas se ven pero no se cambian.");
        }
        if (! isset(self::CLAVES[$clave]) || bccomp($valor, '0', 2) <= 0) {
            throw new RuntimeException('La meta tiene que ser mayor que cero.');
        }
        DB::transaction(function () use ($u, $anio, $clave, $valor, $linea, $sede, $motivo): void {
            $q = DB::table('metas_empresa')->where('anio', $anio)->where('clave', $clave)
                ->when($linea === null, fn ($q) => $q->whereNull('linea_solucion_id'), fn ($q) => $q->where('linea_solucion_id', $linea))
                ->when($sede === null, fn ($q) => $q->whereNull('sede_id'), fn ($q) => $q->where('sede_id', $sede));
            $actual = (clone $q)->lockForUpdate()->first();
            if ($actual === null) {
                $id = DB::table('metas_empresa')->insertGetId(['anio' => $anio, 'clave' => $clave, 'valor' => $valor, 'linea_solucion_id' => $linea, 'sede_id' => $sede,
                    'created_by' => $u->id, 'updated_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
                $antes = null;
            } else {
                $id = (int) $actual->id;
                $antes = (string) $actual->valor;
                DB::table('metas_empresa')->where('id', $id)->update(['valor' => $valor, 'version' => $actual->version + 1, 'updated_by' => $u->id, 'updated_at' => now()]);
            }
            DB::table('metas_empresa_cambios')->insert(['meta_id' => $id, 'antes' => $antes, 'despues' => $valor, 'motivo' => $motivo, 'user_id' => $u->id, 'created_at' => now()]);
        });
    }

    /**
     * Observación 16.10 (MV-152): la meta sugerida para el año (con lo del año anterior), que el gerente acepta o cambia.
     * Ventas: el promedio entre lo vendido el año anterior y lo que hay en camino (oportunidades abiertas por su
     * probabilidad), redondeado a S/ 10,000. Margen: el mayor entre el margen real del año (al terminar) y la meta
     * anterior (no se baja la vara). Días de cobro: el promedio real de los últimos 12 meses.
     *
     * @return array{ventas: ?string, margen: ?string, cobranza: ?string}
     */
    public function sugerencias(int $anio): array
    {
        $d = $this->datosSugerencia($anio);

        return ['ventas' => $d['ventas'], 'margen' => $d['margen'], 'cobranza' => $d['dias'] === null ? null : (string) $d['dias']];
    }

    /** @return array<string, mixed> */
    private function datosSugerencia(int $anio): array
    {
        $base = $anio - 1;
        $rg = app(ResultadosGerencia::class);
        $delAnio = $rg->delAnio($base, $rg->proyectos());
        $abiertas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->leftJoin('cuentas as c', 'c.id', '=', 'o.cuenta_id')->leftJoin('parties as p', 'p.id', '=', 'c.party_id')
            ->whereIn('e.codigo', ['prospecto', 'calificada', 'propuesta_enviada', 'negociacion'])->orderByDesc('o.monto_estimado')
            ->get(['o.id', 'o.nombre', 'o.monto_estimado', 'e.codigo', 'e.nombre as etapa', DB::raw("coalesce(p.nombre_comercial, p.razon_social, trim(coalesce(p.nombres, '') || ' ' || coalesce(p.apellidos, ''))) as cliente")])
            ->map(function ($o): array {
                $e = EtapaAbierta::tryFrom((string) $o->codigo);
                $pct = $e === null ? 0 : app(PortadaOportunidades::class)->probabilidad($e);

                return ['id' => (int) $o->id, 'nombre' => (string) $o->nombre, 'cliente' => (string) ($o->cliente ?? ''), 'etapa' => (string) $o->etapa, 'monto' => (string) $o->monto_estimado, 'pct' => $pct,
                    'ponderado' => bcdiv(bcmul((string) $o->monto_estimado, (string) $pct, 4), '100', 2)];
            });
        $camino = $abiertas->reduce(fn (string $a, array $o): string => bcadd($a, $o['ponderado'], 2), '0');
        $vendido = (string) $delAnio['vendido'];
        $promedio = bcdiv(bcadd($vendido, $camino, 2), '2', 2);
        $ventas = bccomp($promedio, '0', 2) > 0 ? bcmul((string) round((float) $promedio / 10000), '10000', 2) : null;
        $real = $delAnio['final'];
        $metaAntes = $this->valor($base, 'margen');
        $margen = $real === null && $metaAntes === null ? null : number_format(max((float) ($real ?? -INF), (float) ($metaAntes ?? -INF)), 1, '.', '');
        $dias = app(CobranzaService::class)->diasPromedio();

        return compact('base', 'delAnio', 'abiertas', 'camino', 'vendido', 'promedio', 'ventas', 'real', 'metaAntes', 'margen', 'dias');
    }

    /** El «De dónde sale» de cada meta sugerida (la nube única). */
    public function desgloseSugerencia(int $anio, string $clave): ?array
    {
        $d = $this->datosSugerencia($anio);
        $n = fn ($v): string => Desglose::n($v, 0);
        $D = Desglose::class;
        $base = $d['base'];

        if ($clave === 'ventas') {
            return $D::de("Ventas sugeridas para {$anio}", $d['ventas'] === null ? '—' : 'S/ '.$n($d['ventas']))
                ->cuenta("({$n($d['vendido'])} + {$n($d['camino'])}) ÷ 2 = {$n($d['promedio'])} ≈ ".$n($d['ventas']))
                ->termino("Vendido en {$base}", 'S/ '.$n($d['vendido']), 'Contratos · '.$d['delAnio']['contratos']->count()." firmados o con buena pro en {$base}, sin IGV", '/techquk#margen-por-proyecto')
                ->termino('En camino, ponderado', 'S/ '.$n($d['camino']), 'Oportunidades · '.$d['abiertas']->count().' abiertas, cada una por la probabilidad de su etapa', '/oportunidades', signo: '+')
                ->porque(bccomp($d['camino'], $d['vendido'], 2) >= 0 ? 'Lo que hay en camino ('.$D::corto($d['camino']).') es más que lo vendido en '.$base.' ('.$D::corto($d['vendido']).'): la meta sube.' : 'Lo que hay en camino ('.$D::corto($d['camino']).') es menos que lo vendido en '.$base.' ('.$D::corto($d['vendido']).'): la meta baja.')
                ->filas(['Oportunidad', 'Etapa', 'Monto', '%', 'Ponderado'], $d['abiertas']->map(fn (array $o): array => ['celdas' => [Str::limit($o['nombre'], 34).($o['cliente'] !== '' ? ' · '.Str::limit($o['cliente'], 20) : ''), $o['etapa'], $n($o['monto']), $o['pct'].' %', $n($o['ponderado'])], 'url' => "/oportunidades/{$o['id']}"])->values()->all(),
                    ['Total en camino', '', '', '', $n($d['camino'])])
                ->alcance('Sin IGV', 'el promedio entre lo que se vendió y lo que viene', 'redondeado a S/ 10,000', 'el gerente la acepta o la cambia')->arreglo();
        }
        if ($clave === 'margen') {
            $r = $d['real'] === null ? '—' : $D::n($d['real'], 1).' %';
            $m = $d['metaAntes'] === null ? '—' : number_format((float) $d['metaAntes'], 1).' %';

            return $D::de("Margen sugerido para {$anio}", $d['margen'] === null ? '—' : number_format((float) $d['margen'], 1).' %')
                ->cuenta("el mayor entre {$r} y {$m} = ".($d['margen'] === null ? '—' : number_format((float) $d['margen'], 1).' %'))
                ->termino("Margen real de {$base}, al terminar", $r, "Margen por proyecto · los proyectos de {$base}, con lo que falta gastar", '/techquk#margen-por-proyecto')
                ->porque($d['real'] !== null && $d['metaAntes'] !== null && (float) $d['real'] < (float) $d['metaAntes'] ? "El margen real ({$r}) no llegó a la meta de {$base} ({$m}): se repite la meta, no se baja la vara." : "El margen real ({$r}) pasó la meta de {$base}: la meta sube a lo logrado.")
                ->termino("Meta de {$base}", $m, "Metas del año · fijada por Gerencia para {$base}", "/metas?anio={$base}", signo: 'o')
                ->alcance('Sin IGV', 'no se baja la vara: si el real no llegó a la meta, se repite la meta', 'el gerente la acepta o la cambia')->arreglo();
        }
        if ($clave === 'cobranza') {
            $hoy = CarbonImmutable::parse(Calendario::hoy());
            $filas = DB::table('comprobantes as c')->join('movimientos_caja as m', fn ($j) => $j->on('m.comprobante_id', '=', 'c.id')->where('m.tipo', '=', 'ingreso'))
                ->where('c.clase', 'venta')->where('c.estado', 'cobrado')->where('c.tipo', '!=', 'nota_credito')->where('c.emision', '>=', $hoy->subYear()->toDateString())
                ->groupBy('c.id', 'c.emision', 'c.serie_numero', 'c.razon_social')->selectRaw('c.id, c.serie_numero, c.razon_social, c.emision, min(m.fecha) as cobro, min(m.fecha) - c.emision as d')->orderByDesc('d')->get();

            return $D::de("Días de cobro sugeridos para {$anio}", $d['dias'] === null ? '—' : $d['dias'].' días')
                ->cuenta('Σ días de '.$filas->count().' facturas ÷ '.$filas->count().' = '.($d['dias'] ?? '—'))
                ->porque($filas->isEmpty() ? '' : 'La que más tardó: '.$filas->first()->serie_numero.', '.$filas->first()->d.' días; la que menos, '.$filas->last()->d.' días.')
                ->termino('Promedio real', ($d['dias'] ?? '—').' días', 'Cobranzas · de la emisión al primer cobro, facturas cobradas en los últimos 12 meses', '/cobranzas')
                ->filas(['Factura', 'Cliente', 'Emisión', 'Cobro', 'Días'], $filas->map(fn ($f): array => ['celdas' => [$f->serie_numero, Str::limit((string) $f->razon_social, 26), CarbonImmutable::parse($f->emision)->format('d/m/Y'), CarbonImmutable::parse($f->cobro)->format('d/m/Y'), (string) $f->d]])->all())
                ->alcance('Facturas de venta cobradas (sin notas de crédito)', 'emitidas en los últimos 12 meses', 'el gerente la acepta o la cambia')->arreglo();
        }

        return null;
    }

    /** @return list<array{cuando: string, quien: string, que: string, antes: ?string, despues: string, motivo: ?string, clave: string}> */
    public function historial(int $anio): array
    {
        return DB::table('metas_empresa_cambios as c')->join('metas_empresa as m', 'm.id', '=', 'c.meta_id')->leftJoin('users as u', 'u.id', '=', 'c.user_id')
            ->leftJoin('lineas_solucion as l', 'l.id', '=', 'm.linea_solucion_id')->leftJoin('party_sedes as s', 's.id', '=', 'm.sede_id')
            ->where('m.anio', $anio)->orderByDesc('c.created_at')->orderByDesc('c.id')
            ->get(['c.*', 'm.clave', 'u.name as quien', 'l.nombre as linea', 's.nombre as sede'])
            ->map(fn ($c): array => ['cuando' => CarbonImmutable::parse($c->created_at)->setTimezone('America/Lima')->format('d/m/Y H:i'), 'quien' => (string) ($c->quien ?? 'Sistema'),
                'que' => (self::CLAVES[$c->clave] ?? $c->clave).($c->linea ? ' · '.$c->linea : '').($c->sede ? ' · '.$c->sede : ''), 'antes' => $c->antes === null ? null : (string) $c->antes,
                'despues' => (string) $c->despues, 'motivo' => $c->motivo, 'clave' => (string) $c->clave])->all();
    }
}
