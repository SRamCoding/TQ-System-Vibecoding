<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observaciones 19, punto 7: las familias del catálogo, en árbol de dos niveles (familia › subfamilia). Se crean,
 * renombran, ordenan y desactivan desde el panel «Familias» del Catálogo de productos. Una familia con ítems nunca se
 * borra: se desactiva, deja de ofrecerse en el formulario de un ítem y sus ítems la siguen mostrando.
 */
final readonly class FamiliasProductoService
{
    /**
     * El árbol completo, en su orden, con cuántos ítems activos tiene cada una (la familia suma los de sus subfamilias)
     * y cuántos ítems tiene en total, descontinuados incluidos (para saber si se puede borrar).
     *
     * @return list<array{id: int, codigo: string, nombre: string, es_activa: bool, activos: int, items: int, hijas: list<array{id: int, codigo: string, nombre: string, es_activa: bool, activos: int, items: int}>}>
     */
    public function arbol(): array
    {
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
            $arbol[] = [...$raiz, 'hijas' => $hijas];
        }

        return $arbol;
    }

    /** Las del selector «Familia» de un ítem: subfamilias activas de familias activas, más la que el ítem ya tiene. @return array<int, string> */
    public function opcionesFormulario(?int $actual = null): array
    {
        $opciones = [];

        foreach ($this->arbol() as $padre) {
            foreach ($padre['hijas'] as $hija) {
                if (($padre['es_activa'] && $hija['es_activa']) || $hija['id'] === $actual) {
                    $opciones[$hija['id']] = "{$padre['nombre']} › {$hija['nombre']}".($padre['es_activa'] && $hija['es_activa'] ? '' : ' (desactivada)');
                }
            }
        }

        return $opciones;
    }

    /** Las familias donde se puede colgar una subfamilia nueva: las activas. @return array<int, string> */
    public function familiasActivas(): array
    {
        return FamiliaProducto::query()->whereNull('parent_id')->where('es_activa', true)->orderBy('orden')->orderBy('codigo')->pluck('nombre', 'id')->all();
    }

    /** El selector en árbol del filtro: familia y, debajo, sus subfamilias; las desactivadas también (sus ítems siguen ahí). @return array<string, string> */
    public function opcionesFiltro(): array
    {
        $opciones = [];

        foreach ($this->arbol() as $padre) {
            $opciones[(string) $padre['id']] = $padre['nombre'].($padre['es_activa'] ? '' : ' (desactivada)')." · {$padre['activos']}";

            foreach ($padre['hijas'] as $hija) {
                $opciones[(string) $hija['id']] = "\u{2003}› {$hija['nombre']}".($hija['es_activa'] ? '' : ' (desactivada)')." · {$hija['activos']}";
            }
        }

        return $opciones;
    }

    /** La familia y sus subfamilias: elegir una familia en el filtro incluye las suyas. @return list<int> */
    public function conSubfamilias(int $id): array
    {
        return [$id, ...FamiliaProducto::query()->where('parent_id', $id)->pluck('id')->map(fn ($v): int => (int) $v)->all()];
    }

    public function crear(string $nombre, ?int $padreId = null): FamiliaProducto
    {
        $nombre = $this->limpio($nombre);

        if ($padreId !== null) {
            $padre = FamiliaProducto::query()->find($padreId);

            if ($padre === null || $padre->parent_id !== null) {
                throw new FamiliaRechazada('Una subfamilia cuelga de una familia, no de otra subfamilia.');
            }

            if (! $padre->es_activa) {
                throw new FamiliaRechazada("«{$padre->nombre}» está desactivada: reactívala antes de crearle subfamilias.");
            }
        }

        $this->sinRepetir($nombre, $padreId);

        return FamiliaProducto::query()->create(['nombre' => $nombre, 'parent_id' => $padreId, 'es_activa' => true,
            'codigo' => $this->codigoNuevo($nombre, $padreId === null ? null : (string) ($padre->codigo ?? ''))]);
    }

    public function renombrar(int $id, string $nombre): void
    {
        $familia = $this->familia($id);
        $nombre = $this->limpio($nombre);
        $this->sinRepetir($nombre, $familia->parent_id, $familia->id);
        $familia->update(['nombre' => $nombre]);
    }

    /** Sube (-1) o baja (+1) un lugar entre sus hermanas. */
    public function mover(int $id, int $sentido): void
    {
        $familia = $this->familia($id);

        DB::transaction(function () use ($familia, $sentido): void {
            $hermanas = FamiliaProducto::query()->where('parent_id', $familia->parent_id)->orderBy('orden')->orderBy('codigo')->lockForUpdate()->pluck('id')->all();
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

    private function sinRepetir(string $nombre, ?int $padreId, ?int $salvo = null): void
    {
        $repetida = FamiliaProducto::query()->where('parent_id', $padreId)->when($salvo !== null, fn ($q) => $q->whereKeyNot($salvo))
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->exists();

        if ($repetida) {
            throw new FamiliaRechazada("Ya hay una «{$nombre}» ".($padreId === null ? 'entre las familias.' : 'en esa familia.'));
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
