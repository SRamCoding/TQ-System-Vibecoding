<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\MargenDelProyecto;
use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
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
                $tono = $actual >= $esperado ? 'verde' : ($actual >= $esperado * 0.85 ? 'ambar' : 'coral');

                return [...$base, 'medible' => true, 'actual' => (string) $actual, 'barra' => $meta > 0 ? min(100, $actual / $meta * 100) : 0, 'marca' => round($fraccion * 100, 1), 'tono' => $tono,
                    'nota' => number_format($meta > 0 ? $actual / $meta * 100 : 0, 0).' % de la meta · lo esperado a hoy '.number_format($fraccion * 100, 0).' %'];
            }
            if ($m->clave === 'margen') {
                $actual = $m->linea === null ? $delAnio['final'] : ($porTipo[$m->linea]['margen'] ?? null);
                $tono = MargenDelProyecto::tono($actual, (string) $m->valor);

                return [...$base, 'medible' => $actual !== null, 'actual' => $actual, 'barra' => $actual === null ? 0 : max(0, min(100, (float) $actual / max(0.1, $meta) * 100)), 'marca' => 100, 'tono' => $tono,
                    'nota' => $actual === null ? 'Sin proyectos de este tipo en el año' : ((float) $actual < $meta ? 'faltan '.number_format($meta - (float) $actual, 1).' puntos' : 'meta alcanzada')];
            }
            $tono = $dias === null ? '' : ($dias <= $meta ? 'verde' : ($dias <= $meta + 15 ? 'ambar' : 'coral'));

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
    public function guardar(User $u, int $anio, string $clave, string $valor, ?int $linea, ?int $sede, string $motivo): void
    {
        if (! $u->can(self::PERMISO_FIJAR)) {
            throw new RuntimeException('Solo Gerencia fija las metas del año.');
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
