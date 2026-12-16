<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 24.7 (MV-213): «El sistema sugiere pedir · esta semana y la próxima». No calcula nada propio: toma el plan de
 * compras del proyecto (AbastecerService::plan) y se queda con lo que falta pedir cuya fecha límite cae hasta el fin de
 * la próxima semana. El sistema sugiere; una persona arma el requerimiento y lo envía.
 */
final class SugerenciasService
{
    /** @return list<array<string, mixed>> primero lo que va tarde, luego por fecha límite; al final lo que hay en almacén */
    public function de(int $proyectoId, AbastecerService $abastecer): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $hasta = $hoy->endOfWeek()->addWeek();
        $filas = [];

        foreach ($abastecer->plan($proyectoId)['filas'] as $f) {
            if (bccomp($f['falta'], '0', 3) <= 0 || $f['limite']->gt($hasta)) {
                continue;
            }

            $deAlmacen = $f['estado'] === 'almacen';
            $dias = $f['plazo'].' '.($f['plazo'] === 1 ? 'día' : 'días');
            [$tono, $motivo] = match (true) {
                $deAlmacen => ['almacen', 'Hay '.VersionesOrdenService::numero($f['almacen']).' en el Almacén Central: se despacha, no se compra'],
                $f['inicio']->lt($hoy) => ['tarde', 'Ya va tarde: la partida empezó el '.$f['inicio']->format('d/m')],
                $f['tarde'] => ['tarde', 'Ya va tarde: la partida empieza el '.$f['inicio']->format('d/m')." y el proveedor tarda {$dias}"],
                $f['limite']->lte($hoy->endOfWeek()) => ['pronto', 'Pedir antes del '.$f['limite']->format('d/m').': la partida empieza el '.$f['inicio']->format('d/m')." y el proveedor tarda {$dias}"],
                default => ['pronto', 'Pedir la próxima semana, antes del '.$f['limite']->format('d/m')],
            };
            $filas[] = ['clave' => $f['producto_id'].'-'.$f['partida_id'], 'cantidad' => $deAlmacen ? $f['falta'] : $f['comprar'], 'deAlmacen' => $deAlmacen, 'tono' => $tono, 'motivo' => $motivo,
                'nota' => $f['estado'] === 'parte' ? 'además hay '.VersionesOrdenService::numero($f['almacen']).' en el Almacén Central' : (bccomp($f['pedido'], '0', 3) > 0 ? 'ya se pidieron '.VersionesOrdenService::numero($f['pedido']) : 'está en el presupuesto, no en ningún requerimiento')] + $f;
        }

        $orden = ['tarde' => 0, 'pronto' => 1, 'almacen' => 2];
        usort($filas, fn (array $a, array $b): int => [$orden[$a['tono']], $a['limite'], $a['partida']] <=> [$orden[$b['tono']], $b['limite'], $b['partida']]);

        return $filas;
    }

    /** Qué se sugiere, en una huella: si cambia un material, su cantidad o su urgencia, lo oculto vuelve a salir. */
    private function huella(array $filas): string
    {
        return hash('sha256', implode('|', array_map(fn (array $f): string => $f['clave'].':'.$f['cantidad'].':'.$f['tono'], $filas)));
    }

    public function oculta(int $proyectoId, User $quien, array $filas): bool
    {
        return DB::table('sugerencias_ocultas')->where('user_id', $quien->id)->where('proyecto_id', $proyectoId)
            ->where('semana', CarbonImmutable::parse(Calendario::hoy())->startOfWeek()->toDateString())->where('huella', $this->huella($filas))->exists();
    }

    public function ahoraNo(int $proyectoId, User $quien, array $filas): void
    {
        DB::table('sugerencias_ocultas')->updateOrInsert(['user_id' => $quien->id, 'proyecto_id' => $proyectoId],
            ['semana' => CarbonImmutable::parse(Calendario::hoy())->startOfWeek()->toDateString(), 'huella' => $this->huella($filas), 'updated_at' => now(), 'created_at' => now()]);
    }

    /**
     * Las líneas para «Nuevo requerimiento»: cada material con su partida y cantidad ya puestas.
     *
     * @param  list<array<string, mixed>>  $filas
     * @return array{proyecto_id: int, descripcion: string, necesidad: string, lineas: list<array<string, mixed>>}
     */
    public function formulario(int $proyectoId, array $filas): array
    {
        $partidas = implode(', ', array_unique(array_column($filas, 'partida')));

        return ['proyecto_id' => $proyectoId, 'descripcion' => 'Materiales para '.$partidas, 'necesidad' => (string) collect($filas)->min('inicio')?->max(CarbonImmutable::parse(Calendario::hoy()))->toDateString(),
            'lineas' => array_map(fn (array $f): array => ['proyecto_id' => $proyectoId, 'tipo' => 'bien_proyecto', 'producto_id' => $f['producto_id'], 'descripcion' => $f['descripcion'],
                'unidad_medida_id' => (int) DB::table('productos')->where('id', $f['producto_id'])->value('unidad_medida_id'), 'cantidad' => VersionesOrdenService::numero($f['cantidad']), 'partida_control_id' => $f['partida_id'],
                'centro_costo_id' => null, 'precio_estimado' => $f['precio']], array_values($filas))];
    }

    /**
     * Para Mien: los proyectos vivos de la persona (jefe del proyecto, responsable de una partida o quien compra) con materiales por pedir.
     *
     * @return list<array{proyecto: object, porPedir: int, tarde: int, limite: ?CarbonImmutable}>
     */
    public function porPersona(User $u, AbastecerService $abastecer): array
    {
        $proyectos = DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_preparacion', 'en_ejecucion'])
            ->when(! $u->can(ComprasService::PERMISO_COMPRAR), fn ($c) => $c->where(fn ($q) => $q->where('p.jefe_proyecto_user_id', $u->id)->orWhereExists(fn ($s) => $s->from('partidas_control as c')->whereColumn('c.proyecto_id', 'p.id')->where('c.responsable_user_id', $u->id))))
            ->orderBy('p.codigo')->get(['p.id', 'p.codigo', 'p.nombre']);
        $salida = [];

        foreach ($proyectos as $p) {
            $filas = array_values(array_filter($this->de((int) $p->id, $abastecer), fn (array $f): bool => ! $f['deAlmacen']));
            $semana = array_filter($filas, fn (array $f): bool => $f['tono'] === 'tarde' || $f['limite']->lte(CarbonImmutable::parse(Calendario::hoy())->endOfWeek()));

            if ($semana !== []) {
                $salida[] = ['proyecto' => $p, 'porPedir' => count($semana), 'tarde' => count(array_filter($semana, fn (array $f): bool => $f['tono'] === 'tarde')), 'limite' => collect($semana)->min('limite')];
            }
        }

        return $salida;
    }
}
