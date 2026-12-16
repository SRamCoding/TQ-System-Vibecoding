<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 22.1 (MV-193): la portada del Catálogo de productos en tarjetas por familia. Un solo cálculo de los avisos
 * de cada ítem (sin precio, precio viejo, sin código del Estado) alimenta las cifras de arriba, los avisos sumados de cada
 * tarjeta, el encabezado y los renglones de la ventana de una familia y el «De dónde sale» de cada cifra: por eso cuadran.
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
     * @return list<array{id: int, codigo: string, descripcion: string, marca: string, es_activo: bool, es_servicio: bool, familia_id: ?int, raiz_id: ?int, sub: string, linea_id: int, linea: string, ruta: string, precio: ?string, desde: ?string, dias: ?int, margen: ?string, sin_precio: bool, viejo: bool, sin_cubso: bool}>
     */
    public function items(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        return DB::table('productos as p')
            ->leftJoin('familias_producto as f', 'f.id', '=', 'p.familia_producto_id')
            ->leftJoin('familias_producto as fp', 'fp.id', '=', 'f.parent_id')
            ->join('lineas_solucion as l', 'l.id', '=', 'p.linea_solucion_id')
            ->leftJoin('producto_precios as pp', fn ($j) => $j->on('pp.producto_id', '=', 'p.id')->where('pp.es_vigente', true))
            ->orderBy('p.codigo')
            ->get(['p.id', 'p.codigo', 'p.descripcion', 'p.marca', 'p.modelo', 'p.es_activo', 'p.es_servicio', 'p.cubso_id', 'p.familia_producto_id',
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

    /** MV-200: solo los ítems de una línea (o todos, sin línea). @param  list<array<string, mixed>>  $items  @return list<array<string, mixed>> */
    public static function deLinea(array $items, ?int $linea): array
    {
        return $linea === null ? $items : array_values(array_filter($items, fn (array $i): bool => $i['linea_id'] === $linea));
    }

    /** @param  list<array<string, mixed>>  $items  @return list<array<string, mixed>> */
    public static function activos(array $items): array
    {
        return array_values(array_filter($items, fn (array $i): bool => $i['es_activo']));
    }

    /**
     * Las cinco cifras de arriba, de los ítems activos (descontinuados aparte).
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{activos: int, familias: int, sin_precio: int, viejos: int, sin_cubso: int, descontinuados: int}
     */
    public function cifras(array $items): array
    {
        $activos = self::activos($items);
        $vivas = DB::table('familias_producto')->whereNull('parent_id')->where('es_activa', true)->pluck('id')->map(fn ($v): int => (int) $v)->all();

        return [
            'activos' => count($activos),
            'familias' => count(array_intersect($vivas, array_unique(array_column($activos, 'raiz_id')))),
            ...self::avisos($activos),
            'descontinuados' => count($items) - count($activos),
        ];
    }

    /**
     * Cuántos avisos de cada tipo hay en un grupo de ítems activos: el mismo cálculo para las cifras, las tarjetas y la ventana.
     *
     * @param  list<array<string, mixed>>  $activos
     * @return array{sin_precio: int, viejos: int, sin_cubso: int}
     */
    public static function avisos(array $activos): array
    {
        return [
            'sin_precio' => count(array_filter($activos, fn (array $i): bool => $i['sin_precio'])),
            'viejos' => count(array_filter($activos, fn (array $i): bool => $i['viejo'])),
            'sin_cubso' => count(array_filter($activos, fn (array $i): bool => $i['sin_cubso'])),
        ];
    }

    /**
     * Los avisos sumados en texto de color: «2 sin precio» (coral), «2 precios viejos» y «1 sin código del Estado» (ámbar).
     *
     * @param  array{sin_precio: int, viejos: int, sin_cubso: int}  $a
     * @return list<array{texto: string, tono: string}>
     */
    public static function textosAvisos(array $a): array
    {
        return array_values(array_filter([
            $a['sin_precio'] > 0 ? ['texto' => "{$a['sin_precio']} sin precio", 'tono' => 'coral'] : null,
            $a['viejos'] > 0 ? ['texto' => $a['viejos'].($a['viejos'] === 1 ? ' precio viejo' : ' precios viejos'), 'tono' => 'ambar'] : null,
            $a['sin_cubso'] > 0 ? ['texto' => "{$a['sin_cubso']} sin código del Estado", 'tono' => 'ambar'] : null,
        ]));
    }

    /**
     * Una tarjeta por familia de primer nivel, en el orden de las familias (MV-172). Si hay ítems activos sin familia, al
     * final una tarjeta «Sin familia» (id 0) para que no se pierdan.
     *
     * MV-200: cada tarjeta con su línea (`linea_id`, `linea`, `linea_activa`), agrupadas por línea: las activas por
     * nombre, «Otra» al final y las desactivadas después; dentro de la línea, en el orden de sus familias. Con
     * `$linea`, solo las de esa línea.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{id: int, nombre: string, es_activa: bool, subfamilias: list<array{id: int, nombre: string, es_activa: bool, activos: int}>, activos: int, avisos: array{sin_precio: int, viejos: int, sin_cubso: int}, textos: list<array{texto: string, tono: string}>, con_avisos: bool}>
     */
    public function familias(array $items, ?int $linea = null): array
    {
        $activos = self::activos($items);
        $todas = DB::table('familias_producto as f')->join('lineas_solucion as l', 'l.id', '=', 'f.linea_solucion_id')
            ->orderBy('l.es_activa', 'desc')->orderByRaw("(l.codigo = 'OTRA') ASC")->orderBy('l.nombre')->orderBy('f.orden')->orderBy('f.codigo')
            ->get(['f.id', 'f.parent_id', 'f.nombre', 'f.es_activa', 'f.linea_solucion_id', 'l.nombre as linea', 'l.es_activa as linea_activa']);
        $tarjetas = [];

        foreach ($todas->whereNull('parent_id') as $f) {
            if ($linea !== null && (int) $f->linea_solucion_id !== $linea) {
                continue;
            }

            $suyos = array_values(array_filter($activos, fn (array $i): bool => $i['raiz_id'] === (int) $f->id));
            $subs = $todas->where('parent_id', $f->id)->map(fn (object $s): array => ['id' => (int) $s->id, 'nombre' => (string) $s->nombre, 'es_activa' => (bool) $s->es_activa,
                'activos' => count(array_filter($suyos, fn (array $i): bool => $i['familia_id'] === (int) $s->id))])->values()->all();
            $tarjetas[] = [...$this->tarjeta((int) $f->id, (string) $f->nombre, (bool) $f->es_activa, $subs, $suyos),
                'linea_id' => (int) $f->linea_solucion_id, 'linea' => (string) $f->linea, 'linea_activa' => (bool) $f->linea_activa];
        }

        $sinFamilia = array_values(array_filter($activos, fn (array $i): bool => $i['familia_id'] === null));
        if ($sinFamilia !== []) {
            $tarjetas[] = [...$this->tarjeta(0, 'Sin familia', true, [], $sinFamilia), 'linea_id' => 0, 'linea' => 'Sin línea', 'linea_activa' => true];
        }

        return $tarjetas;
    }

    /** La ventana de una familia: su tarjeta y sus renglones (activos, por urgencia). @return array<string, mixed>|null */
    public function familia(int $id, ?array $items = null): ?array
    {
        $items ??= $this->items();
        $tarjeta = collect($this->familias($items))->firstWhere('id', $id);

        if ($tarjeta === null) {
            return null;
        }

        $renglones = self::porUrgencia(array_filter(self::activos($items), fn (array $i): bool => $id === 0 ? $i['familia_id'] === null : $i['raiz_id'] === $id));

        return [...$tarjeta, 'renglones' => $renglones];
    }

    /**
     * El buscador de la portada: los ítems activos que coinciden (de cualquier familia), por urgencia, y las familias de
     * primer nivel cuyo nombre (o el de una subfamilia) coincide.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{renglones: list<array<string, mixed>>, familias: list<array<string, mixed>>}
     */
    public function buscar(string $texto, array $items, ?int $linea = null): array
    {
        $t = mb_strtolower(trim($texto));

        return [
            'renglones' => self::porUrgencia(array_filter(self::activos($items), fn (array $i): bool => self::coincide($i, $t))),
            'familias' => array_values(array_filter($this->familias($items, $linea), fn (array $f): bool => str_contains(mb_strtolower($f['linea'].' '.$f['nombre'].' '.implode(' ', array_column($f['subfamilias'], 'nombre'))), $t))),
        ];
    }

    /** @param  array<string, mixed>  $i */
    public static function coincide(array $i, string $texto): bool
    {
        return $texto === '' || str_contains(mb_strtolower($i['codigo'].' '.$i['descripcion'].' '.$i['marca'].' '.$i['ruta']), $texto);
    }

    /**
     * Primero los sin precio, luego los de precio viejo (el más viejo primero) y luego el resto, del precio más viejo al
     * más nuevo: como los viejos son los de más días, basta ordenar por días, de más a menos.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function porUrgencia(array $items): array
    {
        $items = array_values($items);
        usort($items, fn (array $a, array $b): int => [$b['sin_precio'], $b['dias'] ?? 0, $a['descripcion']] <=> [$a['sin_precio'], $a['dias'] ?? 0, $b['descripcion']]);

        return $items;
    }

    /** El aviso de un renglón: «Sin precio · sin código del Estado», «Precio viejo»… y su tono. @return array{texto: string, tono: string} */
    public static function avisoDe(array $i): array
    {
        $partes = array_values(array_filter([$i['sin_precio'] ? 'sin precio' : null, $i['viejo'] ? 'precio viejo' : null, $i['sin_cubso'] ? 'sin código del Estado' : null]));

        return ['texto' => $partes === [] ? '' : ucfirst(implode(' · ', $partes)), 'tono' => $i['sin_precio'] ? 'coral' : 'ambar'];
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

    /**
     * @param  list<array{id: int, nombre: string, es_activa: bool, activos: int}>  $subs
     * @param  list<array<string, mixed>>  $suyos
     * @return array<string, mixed>
     */
    private function tarjeta(int $id, string $nombre, bool $activa, array $subs, array $suyos): array
    {
        $avisos = self::avisos($suyos);

        return ['id' => $id, 'nombre' => $nombre, 'es_activa' => $activa, 'subfamilias' => $subs, 'activos' => count($suyos),
            'avisos' => $avisos, 'textos' => self::textosAvisos($avisos), 'con_avisos' => array_sum($avisos) > 0];
    }
}
