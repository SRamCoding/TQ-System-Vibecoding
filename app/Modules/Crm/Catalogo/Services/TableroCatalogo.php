<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Todos los productos con su familia, su precio vigente y sus avisos (sin precio, precio viejo, sin código del Estado): un
 * solo cálculo (MV-193) para la lista de Almacén › Productos (MV-229), que le suma el stock.
 *
 * Un precio es «viejo» cuando el vigente rige desde hace más de 90 días; un ítem sin precio no cuenta como viejo. El código
 * del Estado solo se pide a los bienes (los servicios no lo llevan).
 */
final readonly class TableroCatalogo
{
    public const int DIAS_PRECIO_VIEJO = 90;

    /**
     * Todos los ítems, con su familia, su precio vigente y sus avisos.
     *
     * @return list<array<string, mixed>>
     */
    public function items(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        return DB::table('productos as p')
            ->leftJoin('familias_producto as f', 'f.id', '=', 'p.familia_producto_id')
            ->leftJoin('familias_producto as fp', 'fp.id', '=', 'f.parent_id')
            ->join('lineas_solucion as l', 'l.id', '=', 'p.linea_solucion_id')
            ->leftJoin('producto_precios as pp', fn ($j) => $j->on('pp.producto_id', '=', 'p.id')->where('pp.es_vigente', true))
            ->join('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')
            ->orderBy('p.codigo')
            ->get(['p.id', 'p.codigo', 'p.descripcion', 'p.marca', 'p.modelo', 'p.es_activo', 'p.es_servicio', 'p.cubso_id', 'p.familia_producto_id', 'p.requiere_serie', 'p.es_kit', 'p.foto_ruta', 'u.abreviatura as und',
                'f.nombre as fam', 'f.parent_id', 'fp.nombre as padre', 'p.linea_solucion_id', 'l.nombre as linea', 'pp.precio', 'pp.vigente_desde', 'pp.margen_objetivo'])
            ->map(function (object $p) use ($hoy): array {
                $dias = $p->vigente_desde === null ? null : (int) CarbonImmutable::parse($p->vigente_desde)->diffInDays($hoy, false);

                return [
                    'id' => (int) $p->id, 'codigo' => (string) $p->codigo, 'descripcion' => (string) $p->descripcion,
                    'marca' => trim(($p->marca ?? '').' '.($p->modelo ?? '')),
                    'es_activo' => (bool) $p->es_activo, 'es_servicio' => (bool) $p->es_servicio,
                    'familia_id' => $p->familia_producto_id === null ? null : (int) $p->familia_producto_id,
                    'raiz_id' => $p->familia_producto_id === null ? null : (int) ($p->parent_id ?? $p->familia_producto_id),
                    'sub' => (string) ($p->fam ?? 'Sin familia'),
                    // MV-200: la ruta completa del árbol, con la línea delante.
                    'und' => $p->es_kit ? 'kit' : (string) $p->und, 'con_serie' => (bool) $p->requiere_serie, 'es_kit' => (bool) $p->es_kit, 'foto' => FichaProductoService::urlFoto((int) $p->id, $p->foto_ruta),
                    'linea_id' => (int) $p->linea_solucion_id, 'linea' => (string) $p->linea,
                    'ruta' => $p->linea.' › '.($p->fam === null ? 'Sin familia' : ($p->padre === null ? $p->fam : "{$p->padre} › {$p->fam}")),
                    'precio' => $p->precio === null ? null : bcadd((string) $p->precio, '0', 2),
                    'desde' => $p->vigente_desde, 'dias' => $dias,
                    'margen' => $p->margen_objetivo === null ? null : rtrim(rtrim((string) $p->margen_objetivo, '0'), '.'),
                    'sin_precio' => $p->precio === null,
                    'viejo' => $p->precio !== null && $dias !== null && $dias > self::DIAS_PRECIO_VIEJO,
                    'sin_cubso' => ! $p->es_servicio && $p->cubso_id === null,
                ];
            })->all();
    }

    /** «hace 45 días», «hoy», «desde mañana». */
    public static function hace(?int $dias): string
    {
        return match (true) {
            $dias === null => '',
            $dias === 0 => 'desde hoy',
            $dias < 0 => 'desde dentro de '.abs($dias).(abs($dias) === 1 ? ' día' : ' días'),
            default => 'hace '.$dias.($dias === 1 ? ' día' : ' días'),
        };
    }
}
