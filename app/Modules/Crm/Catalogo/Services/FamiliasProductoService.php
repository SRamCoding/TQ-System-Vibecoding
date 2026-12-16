<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Models\Producto;
use App\Modules\Nucleo\Services\LineasSolucionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observaciones 19, punto 7: las familias del catálogo, en árbol de dos niveles (familia › subfamilia). Se crean,
 * renombran, ordenan y desactivan desde el panel «Familias» del Catálogo de productos. Una familia con ítems nunca se
 * borra: se desactiva, deja de ofrecerse en el formulario de un ítem y sus ítems la siguen mostrando.
 *
 * Observación 23.1 (MV-200): un solo árbol Línea › Familia › Subfamilia. Las líneas se crean solo en Listas › Líneas de
 * solución (Núcleo); aquí se crean familias dentro de una línea que ya existe y activa. Cambiar una familia de línea
 * mueve en la misma operación sus subfamilias y la línea de todos sus ítems. Rama fija «Otra › General».
 */
final readonly class FamiliasProductoService
{
    /**
     * El árbol completo, en su orden, con cuántos ítems activos tiene cada una (la familia suma los de sus subfamilias)
     * y cuántos ítems tiene en total, descontinuados incluidos (para saber si se puede borrar).
     *
     * MV-200: cada familia con su línea (`linea_id`, `linea`, `linea_activa`), por línea (activas primero, «Otra» al final).
     *
     * @return list<array{id: int, codigo: string, nombre: string, es_activa: bool, activos: int, items: int, linea_id: int, linea: string, linea_activa: bool, hijas: list<array{id: int, codigo: string, nombre: string, es_activa: bool, activos: int, items: int}>}>
     */
    public function arbol(): array
    {
        $lineas = DB::table('lineas_solucion')->get(['id', 'codigo', 'nombre', 'es_activa'])->keyBy('id');
        $cuentas = Producto::query()->whereNotNull('familia_producto_id')->groupBy('familia_producto_id')
            ->selectRaw('familia_producto_id AS f, COUNT(*) FILTER (WHERE es_activo) AS activos, COUNT(*) AS items')
            ->get()->keyBy('f');
        $todas = FamiliaProducto::query()->orderBy('orden')->orderBy('codigo')->get();
        $fila = fn (FamiliaProducto $f): array => ['id' => $f->id, 'codigo' => $f->codigo, 'nombre' => $f->nombre, 'es_activa' => $f->es_activa,
            'activos' => (int) ($cuentas[$f->id]->activos ?? 0), 'items' => (int) ($cuentas[$f->id]->items ?? 0)];
        $arbol = [];

        foreach ($todas->whereNull('parent_id') as $padre) {
            $hijas = $todas->where('parent_id', $padre->id)->map($fila)->values()->all();
            $raiz = $fila($padre);
            $raiz['activos'] += array_sum(array_column($hijas, 'activos'));
            $raiz['items'] += array_sum(array_column($hijas, 'items'));
            $l = $lineas[$padre->linea_solucion_id];
            $arbol[] = [...$raiz, 'linea_id' => (int) $l->id, 'linea' => (string) $l->nombre, 'linea_activa' => (bool) $l->es_activa, 'linea_otra' => $l->codigo === LineasSolucionService::CODIGO_OTRA, 'hijas' => $hijas];
        }

        // MV-200: agrupadas por línea; dentro de la línea, en su orden.
        $pos = array_flip(array_column($arbol, 'id'));
        usort($arbol, fn (array $a, array $b): int => [! $a['linea_activa'], $a['linea_otra'], Str::ascii($a['linea']), $pos[$a['id']]]
            <=> [! $b['linea_activa'], $b['linea_otra'], Str::ascii($b['linea']), $pos[$b['id']]]);

        return $arbol;
    }

    /**
     * Las del selector «Familia» de un ítem, como «Línea › Familia › Subfamilia» (MV-200): las subfamilias y las
     * familias sin subfamilias, activas y de una línea activa, más la que el ítem ya tiene (con «(desactivada)» si su
     * línea o su rama lo está). MV-193: con `$soloDe`, solo las de esa familia (el alta desde la ventana de una familia).
     *
     * @return array<int, string>
     */
    public function opcionesFormulario(?int $actual = null, ?int $soloDe = null): array
    {
        $opciones = [];

        foreach ($this->arbol() as $padre) {
            if ($soloDe !== null && $padre['id'] !== $soloDe) {
                continue;
            }

            $hojas = $padre['hijas'] === [] ? [[...$padre, 'nombre' => null]] : $padre['hijas'];

            foreach ($hojas as $hija) {
                $viva = $padre['linea_activa'] && $padre['es_activa'] && $hija['es_activa'];

                if ($viva || $hija['id'] === $actual) {
                    $opciones[$hija['id']] = "{$padre['linea']} › {$padre['nombre']}".($hija['nombre'] === null ? '' : " › {$hija['nombre']}").($viva ? '' : ' (desactivada)');
                }
            }
        }

        return $opciones;
    }

    /** Las familias donde se puede colgar una subfamilia nueva: las activas de una línea activa. @return array<int, string> */
    public function familiasActivas(): array
    {
        $opciones = [];

        foreach ($this->arbol() as $f) {
            if ($f['es_activa'] && $f['linea_activa']) {
                $opciones[$f['id']] = "{$f['linea']} › {$f['nombre']}";
            }
        }

        return $opciones;
    }

    /** MV-200: la línea de una familia o subfamilia (la que toman sus ítems). */
    public function lineaDe(int $familiaId): int
    {
        return (int) ($this->familia($familiaId)->linea_solucion_id);
    }

    /** MV-200: la rama fija «Otra › General» (se crea si falta): para lo que no encaja en ninguna línea. */
    public function general(): int
    {
        $otra = (int) DB::table('lineas_solucion')->where('codigo', LineasSolucionService::CODIGO_OTRA)->value('id');
        $id = FamiliaProducto::query()->whereNull('parent_id')->where('linea_solucion_id', $otra)->where('nombre', 'General')->value('id');

        return $id !== null ? (int) $id : (int) FamiliaProducto::query()->create(['nombre' => 'General', 'codigo' => FamiliaProducto::query()->where('codigo', 'OTR-GEN')->exists() ? $this->codigoNuevo('General', null) : 'OTR-GEN', 'es_activa' => true, 'linea_solucion_id' => $otra])->id;
    }

    /**
     * MV-200: una familia de primer nivel pide su línea (activa); una subfamilia, su familia (y toma la línea de ella).
     */
    public function crear(string $nombre, ?int $padreId = null, ?int $lineaId = null): FamiliaProducto
    {
        $nombre = $this->limpio($nombre);

        if ($padreId === null) {
            $linea = $lineaId === null ? null : DB::table('lineas_solucion')->where('id', $lineaId)->first(['id', 'nombre', 'es_activa']);

            if ($linea === null) {
                throw new FamiliaRechazada('Una familia cuelga de una línea de solución: elígela.');
            }

            if (! $linea->es_activa) {
                throw new FamiliaRechazada("La línea «{$linea->nombre}» está desactivada: reactívala en Listas › Líneas de solución.");
            }
        }

        if ($padreId !== null) {
            $padre = FamiliaProducto::query()->find($padreId);

            if ($padre === null || $padre->parent_id !== null) {
                throw new FamiliaRechazada('Una subfamilia cuelga de una familia, no de otra subfamilia.');
            }

            if (! $padre->es_activa) {
                throw new FamiliaRechazada("«{$padre->nombre}» está desactivada: reactívala antes de crearle subfamilias.");
            }
        }

        $this->sinRepetir($nombre, $padreId, null, $lineaId);

        return FamiliaProducto::query()->create(['nombre' => $nombre, 'parent_id' => $padreId, 'es_activa' => true, 'linea_solucion_id' => $padreId === null ? $lineaId : null,
            'codigo' => $this->codigoNuevo($nombre, $padreId === null ? null : (string) ($padre->codigo ?? ''))]);
    }

    /**
     * MV-200: lleva una familia de primer nivel a otra línea (activa). En la misma operación sus subfamilias y todos sus
     * ítems (los de la familia y los de sus subfamilias) toman la línea nueva. Lo ya cotizado no se mueve (es foto).
     */
    public function cambiarLinea(int $id, int $lineaId): void
    {
        $familia = $this->familia($id);

        if ($familia->parent_id !== null) {
            throw new FamiliaRechazada('Una subfamilia va con su familia: cambia de línea la familia.');
        }

        $linea = DB::table('lineas_solucion')->where('id', $lineaId)->first(['id', 'nombre', 'es_activa']);

        if ($linea === null || ! $linea->es_activa) {
            throw new FamiliaRechazada('Elige una línea activa.');
        }

        if ((int) $familia->linea_solucion_id === $lineaId) {
            throw new FamiliaRechazada("«{$familia->nombre}» ya está en «{$linea->nombre}».");
        }

        $this->sinRepetir($familia->nombre, null, $familia->id, $lineaId);

        DB::transaction(function () use ($familia, $lineaId): void {
            $ids = [$familia->id, ...FamiliaProducto::query()->where('parent_id', $familia->id)->pluck('id')->map(fn ($v): int => (int) $v)->all()];
            FamiliaProducto::query()->whereKey($familia->id)->update(['linea_solucion_id' => $lineaId, 'orden' => (int) FamiliaProducto::query()->whereNull('parent_id')->where('linea_solucion_id', $lineaId)->max('orden') + 1]);
            FamiliaProducto::query()->where('parent_id', $familia->id)->update(['linea_solucion_id' => $lineaId]);
            Producto::query()->whereIn('familia_producto_id', $ids)->update(['linea_solucion_id' => $lineaId]);
        });
    }

    public function renombrar(int $id, string $nombre): void
    {
        $familia = $this->familia($id);
        $nombre = $this->limpio($nombre);
        $this->sinRepetir($nombre, $familia->parent_id, $familia->id, (int) $familia->linea_solucion_id);
        $familia->update(['nombre' => $nombre]);
    }

    /** Sube (-1) o baja (+1) un lugar entre sus hermanas. */
    public function mover(int $id, int $sentido): void
    {
        $familia = $this->familia($id);

        DB::transaction(function () use ($familia, $sentido): void {
            // MV-200: las familias se ordenan dentro de su línea.
            $hermanas = FamiliaProducto::query()->where('parent_id', $familia->parent_id)->when($familia->parent_id === null, fn ($q) => $q->where('linea_solucion_id', $familia->linea_solucion_id))->orderBy('orden')->orderBy('codigo')->lockForUpdate()->pluck('id')->all();
            $i = array_search($familia->id, $hermanas, true);
            $j = $i + ($sentido < 0 ? -1 : 1);

            if ($i === false || ! isset($hermanas[$j])) {
                return;
            }

            [$hermanas[$i], $hermanas[$j]] = [$hermanas[$j], $hermanas[$i]];

            foreach ($hermanas as $n => $hermana) {
                FamiliaProducto::query()->whereKey($hermana)->update(['orden' => $n + 1]);
            }
        });
    }

    /** Deja de ofrecerse en el formulario de un ítem (con sus subfamilias, si es una familia); sus ítems la siguen mostrando. */
    public function desactivar(int $id): void
    {
        $familia = $this->familia($id);

        if (! $familia->es_activa) {
            throw new FamiliaRechazada("«{$familia->nombre}» ya está desactivada.");
        }

        $familia->update(['es_activa' => false]);
    }

    public function reactivar(int $id): void
    {
        $familia = $this->familia($id);

        if ($familia->es_activa) {
            throw new FamiliaRechazada("«{$familia->nombre}» ya está activa.");
        }

        if ($familia->padre !== null && ! $familia->padre->es_activa) {
            throw new FamiliaRechazada("Reactiva primero la familia «{$familia->padre->nombre}».");
        }

        $familia->update(['es_activa' => true]);
    }

    /** Solo una familia sin ningún ítem (ni descontinuado) y sin subfamilias; la que tiene ítems se desactiva. */
    public function borrar(int $id): void
    {
        $familia = $this->familia($id);

        if (Producto::query()->where('familia_producto_id', $familia->id)->exists()) {
            throw new FamiliaRechazada("«{$familia->nombre}» tiene ítems: no se borra, se desactiva.");
        }

        if (FamiliaProducto::query()->where('parent_id', $familia->id)->exists()) {
            throw new FamiliaRechazada("«{$familia->nombre}» tiene subfamilias: bórralas o desactívala.");
        }

        $familia->delete();
    }

    private function familia(int $id): FamiliaProducto
    {
        return FamiliaProducto::query()->find($id) ?? throw new FamiliaRechazada('Esa familia ya no existe.');
    }

    private function limpio(string $nombre): string
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre) ?? '');

        if ($nombre === '') {
            throw new FamiliaRechazada('La familia lleva nombre.');
        }

        return $nombre;
    }

    private function sinRepetir(string $nombre, ?int $padreId, ?int $salvo = null, ?int $lineaId = null): void
    {
        // MV-200: entre las familias de la misma línea, o entre las subfamilias de la misma familia.
        $repetida = FamiliaProducto::query()->where('parent_id', $padreId)->when($padreId === null, fn ($q) => $q->where('linea_solucion_id', $lineaId))->when($salvo !== null, fn ($q) => $q->whereKeyNot($salvo))
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->exists();

        if ($repetida) {
            throw new FamiliaRechazada("Ya hay una «{$nombre}» ".($padreId === null ? 'entre las familias de esa línea.' : 'en esa familia.'));
        }
    }

    /** «Energía» → «ENE»; «Energía › UPS y respaldo» → «ENE-UPS»; con número si ya existe. */
    private function codigoNuevo(string $nombre, ?string $codigoPadre): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($nombre)) ?: 'FAM', 0, 3));
        $base = substr(($codigoPadre === null ? '' : $codigoPadre.'-').$base, 0, 17);
        $codigo = $base;

        for ($n = 2; FamiliaProducto::query()->where('codigo', $codigo)->exists(); $n++) {
            $codigo = $base.$n;
        }

        return $codigo;
    }
}
