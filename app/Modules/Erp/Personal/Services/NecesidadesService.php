<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Services;

use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 11.4.3 (t7-personas, MV-117): Demanda y selección en tarjetas. Cada tarjeta es una necesidad de gente
 * (una categoría, para un proyecto u oportunidad, desde una fecha) que sale del cálculo de demanda (DemandaService);
 * la vacante vive dentro de su tarjeta. Cuatro estados: «sin_vacante» (brecha sin vacante abierta), «buscando»
 * (vacante abierta), «probable» (de una oportunidad abierta) y «cubierta» (vacante completa).
 */
final readonly class NecesidadesService
{
    public const array ESTADOS = ['sin_vacante' => 'Sin cubrir', 'buscando' => 'Buscando', 'probable' => 'Probables', 'cubierta' => 'Cubiertas'];

    /** El ícono de cada categoría en su tarjeta. */
    private const array ICONOS = ['TEC' => 'heroicon-o-wrench-screwdriver', 'AYU' => 'heroicon-o-wrench', 'ESP' => 'heroicon-o-star', 'JEF' => 'heroicon-o-briefcase', 'DES' => 'heroicon-o-code-bracket'];

    /**
     * @return array{tarjetas: list<array<string, mixed>>, cifras: array<string, int>, avisos: list<string>}
     */
    public function tarjetas(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $d = app(DemandaService::class)->demanda();
        $categorias = DB::table('categorias_personal')->get(['id', 'codigo', 'nombre'])->keyBy('id');
        $proyectos = DB::table('proyectos')->get(['id', 'codigo', 'nombre'])->keyBy('id');
        $abiertas = DB::table('vacantes')->where('estado', 'abierta')->orderBy('desde')->get();
        $usadas = [];
        $tarjetas = [];

        // Las brechas del cálculo de demanda, una por categoría y proyecto (la del mes con más brecha; desde el primero).
        $brechas = [];

        foreach ($d['filas'] as $f) {
            foreach ($f['meses'] as $m) {
                if ($m['brecha'] < 1 || $m['proyecto_id'] === null) {
                    continue;
                }

                $b = &$brechas[$f['categoria_id'].'-'.$m['proyecto_id']];
                $b ??= ['categoria_id' => $f['categoria_id'], 'proyecto_id' => (int) $m['proyecto_id'], 'cantidad' => 0, 'necesarias' => 0, 'desde' => $m['desde'], 'fuentes' => []];
                $b['cantidad'] = max($b['cantidad'], $m['brecha']);
                $b['necesarias'] = max($b['necesarias'], (int) round((float) $m['horas_proyecto'] / PersonasService::HORAS_MES), $m['brecha']);
                $b['fuentes'] = array_values(array_unique([...$b['fuentes'], ...array_filter($m['fuentes'], fn (string $x): bool => ! str_starts_with($x, 'Probable'))]));
                unset($b);
            }
        }

        foreach ($brechas as $clave => $b) {
            $vacante = $abiertas->first(fn (object $v): bool => (int) $v->categoria_id === $b['categoria_id'] && (int) $v->proyecto_id === $b['proyecto_id']);

            if ($vacante !== null) {
                $usadas[] = $vacante->id;
                $t = $this->deVacante($vacante, $categorias, $proyectos, $hoy, $b['fuentes']);
                // Si la brecha pide más de lo que busca la vacante, lo que falta queda a la vista con su «Abrir vacante».
                $t['extra'] = max(0, $b['cantidad'] - ($t['necesarias'] - $t['cubiertos']));
                $t['desde_brecha'] = $b['desde'];
                $tarjetas[] = $t;

                continue;
            }

            $libera = collect($b['fuentes'])->first(fn (string $x): bool => str_contains($x, 'se libera'));
            $tarjetas[] = $this->base("brecha-{$clave}", 'sin_vacante', $categorias[$b['categoria_id']] ?? null, $b['cantidad'], $proyectos[$b['proyecto_id']] ?? null, $hoy, $b['desde']) + [
                'proyecto_id' => $b['proyecto_id'], 'necesarias' => $b['necesarias'], 'cubiertos' => $b['necesarias'] - $b['cantidad'],
                'motivo' => $libera ?? ($b['fuentes'][0] ?? 'Lo pide el presupuesto del proyecto'), 'fuentes' => $b['fuentes'],
            ];
        }

        // Las vacantes abiertas que no salen de una brecha (de oficina o de un proyecto sin horas en su presupuesto).
        foreach ($abiertas->whereNotIn('id', $usadas) as $v) {
            $tarjetas[] = $this->deVacante($v, $categorias, $proyectos, $hoy, []);
        }

        foreach ($d['probables'] as $p) {
            $arranca = CarbonImmutable::parse($p['arranca']);
            $tarjetas[] = $this->base("probable-{$p['oportunidad_id']}-{$p['categoria_id']}", 'probable', $categorias[$p['categoria_id']] ?? null, $p['personas'], null, $hoy, $p['arranca']);
            $tarjetas[array_key_last($tarjetas)] = [...$tarjetas[array_key_last($tarjetas)], ...[
                'origen' => "Oportunidad · {$p['nombre']} ({$p['probabilidad']} %)", 'oportunidad_id' => $p['oportunidad_id'], 'necesarias' => $p['personas'], 'cubiertos' => 0,
                'mes' => ucfirst($arranca->locale('es')->translatedFormat('F')),
                'fuentes' => ["{$p['numero']} · ".DemandaService::horas($p['horas'])." de {$this->plural($categorias[$p['categoria_id']]->nombre ?? DemandaService::SIN_CATEGORIA, 2)} en su presupuesto, repartidas en ".DemandaService::MESES_PROBABLE.' meses desde '.$arranca->locale('es')->translatedFormat('F')],
            ]];
        }

        foreach (DB::table('vacantes')->where('estado', 'cubierta')->orderByDesc('cubierta_el')->get() as $v) {
            $tarjetas[] = $this->deVacante($v, $categorias, $proyectos, $hoy, []);
        }

        $vacio = ['extra' => 0, 'desde_brecha' => null, 'vacante_id' => null, 'proyecto_id' => null, 'oportunidad_id' => null, 'dias_abierta' => 0, 'embudo' => null, 'cubierta_por' => [], 'motivo' => null, 'mes' => null, 'perfil' => null, 'fuentes' => []];
        $tarjetas = array_map(fn (array $t): array => $t + $vacio, $tarjetas);
        $orden = ['sin_vacante' => 0, 'buscando' => 1, 'probable' => 2, 'cubierta' => 3];
        usort($tarjetas, fn (array $a, array $b): int => [$orden[$a['estado']], $a['estado'] === 'buscando' ? -$a['dias_abierta'] : $a['desde']]
            <=> [$orden[$b['estado']], $b['estado'] === 'buscando' ? -$b['dias_abierta'] : $b['desde']]);

        return [
            'tarjetas' => $tarjetas,
            'cifras' => ['faltan' => $d['cifras']['faltan'], 'faltan_90' => $d['cifras']['faltan_90'], 'vacantes' => $d['cifras']['vacantes'], 'libres' => $d['cifras']['libres']],
            'avisos' => $d['avisos'],
        ];
    }

    /** «2 técnicos», «1 especialista», «3 jefes de proyecto». */
    public function plural(string $categoria, int $n): string
    {
        $palabras = explode(' ', mb_strtolower($categoria));

        if ($n !== 1) {
            $palabras[0] .= preg_match('/[aeiouáéó]$/u', $palabras[0]) ? 's' : 'es';
        }

        return implode(' ', $palabras);
    }

    /** @param  list<string>  $fuentes */
    private function deVacante(object $v, $categorias, $proyectos, CarbonImmutable $hoy, array $fuentes): array
    {
        $cands = DB::table('candidatos')->where('vacante_id', $v->id)->get();
        $contratados = $cands->where('estado', 'contratado');
        $cubierta = $v->estado === 'cubierta';
        $cierre = $cubierta ? CarbonImmutable::parse($v->cubierta_el ?? $v->updated_at) : $hoy;

        return $this->base("vacante-{$v->id}", $cubierta ? 'cubierta' : 'buscando', $categorias[$v->categoria_id] ?? null, (int) $v->cantidad, $v->proyecto_id ? ($proyectos[$v->proyecto_id] ?? null) : null, $hoy, $v->desde) + [
            'vacante_id' => (int) $v->id, 'proyecto_id' => $v->proyecto_id ? (int) $v->proyecto_id : null, 'necesarias' => (int) $v->cantidad, 'cubiertos' => $contratados->count(),
            'dias_abierta' => (int) CarbonImmutable::parse($v->created_at)->startOfDay()->diffInDays($cierre->startOfDay()), 'perfil' => $v->perfil,
            'embudo' => ['postulantes' => $cands->count(), 'entrevistados' => $cands->whereIn('estado', ['entrevistado', 'contratado'])->count(), 'contratados' => $contratados->count()],
            // Quién la cubrió y qué le falta de su habilitación (MV-116).
            'cubierta_por' => $contratados->map(function (object $c): array {
                $id = DB::table('colaboradores')->where('dni', $c->dni)->value('id');

                return ['nombre' => $c->nombres, 'faltan' => $id === null ? [] : app(PersonasService::class)->faltantes((int) $id)];
            })->values()->all(),
            'fuentes' => $fuentes,
        ];
    }

    private function base(string $clave, string $estado, ?object $categoria, int $cantidad, ?object $proyecto, CarbonImmutable $hoy, string $desde): array
    {
        $inicio = CarbonImmutable::parse($desde);

        return ['clave' => $clave, 'estado' => $estado, 'categoria_id' => $categoria?->id, 'categoria' => $categoria->nombre ?? DemandaService::SIN_CATEGORIA,
            'icono' => $estado === 'cubierta' ? 'heroicon-o-check-badge' : (self::ICONOS[$categoria->codigo ?? ''] ?? 'heroicon-o-user'), 'cantidad' => $cantidad,
            'titulo' => $cantidad.' '.$this->plural($categoria->nombre ?? DemandaService::SIN_CATEGORIA, $cantidad),
            'origen' => $proyecto === null ? 'Para la empresa' : "{$proyecto->codigo} · ".Str::limit($proyecto->nombre, 42),
            'desde' => $inicio->toDateString(), 'desde_texto' => $inicio->format('d/m'), 'dias_para' => (int) $hoy->diffInDays($inicio, false)];
    }
}
