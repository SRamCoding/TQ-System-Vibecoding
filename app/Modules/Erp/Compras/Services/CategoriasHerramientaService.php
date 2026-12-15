<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Models\CategoriaHerramienta;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 23.5 (MV-204): la lista de categorías de herramienta, en Directorio y catálogos › Listas, igual que las
 * líneas de solución (MV-195): cada una se activa o desactiva y lleva su ícono SVG (hasta 100 KB, pintado como máscara
 * en un solo color). La validación del SVG y la máscara son las mismas del servicio de líneas. Sin ícono, la tarjeta de
 * la herramienta muestra solo su nombre, más grande.
 */
final class CategoriasHerramientaService
{
    /**
     * Las categorías para la pantalla de Listas: `filtro` activas | desactivadas | todas, activas primero y por nombre,
     * con cuántas herramientas tiene cada una.
     *
     * @return list<object{id: int, nombre: string, activa: bool, svg: ?string, herramientas: int}>
     */
    public function listado(string $filtro = 'activas'): array
    {
        $usos = DB::table('herramientas')->selectRaw('categoria_id, count(*) n')->groupBy('categoria_id')->pluck('n', 'categoria_id')->all();

        return CategoriaHerramienta::query()
            ->when($filtro === 'activas', fn ($q) => $q->where('es_activa', true))
            ->when($filtro === 'desactivadas', fn ($q) => $q->where('es_activa', false))
            ->orderByDesc('es_activa')->orderBy('nombre')
            ->get(['id', 'nombre', 'es_activa', 'icono_svg'])
            ->map(fn (CategoriaHerramienta $c): object => (object) [
                'id' => (int) $c->id, 'nombre' => $c->nombre, 'activa' => (bool) $c->es_activa, 'svg' => $c->icono_svg,
                'herramientas' => (int) ($usos[$c->id] ?? 0),
            ])->all();
    }

    /** @return array{activas: int, desactivadas: int, todas: int} */
    public function cuentas(): array
    {
        $activas = CategoriaHerramienta::query()->where('es_activa', true)->count();
        $todas = CategoriaHerramienta::query()->count();

        return ['activas' => $activas, 'desactivadas' => $todas - $activas, 'todas' => $todas];
    }

    /**
     * Para el selector de la herramienta: las activas por nombre, más la que la herramienta ya tiene aunque esté
     * desactivada (si no, el formulario no guarda).
     *
     * @return array<int, string>
     */
    public function opciones(?int $actual = null): array
    {
        return CategoriaHerramienta::query()
            ->where(fn ($q) => $q->where('es_activa', true)->when($actual !== null, fn ($q) => $q->orWhere('id', $actual)))
            ->orderBy('nombre')->get(['id', 'nombre', 'es_activa'])
            ->mapWithKeys(fn (CategoriaHerramienta $c): array => [(int) $c->id => $c->es_activa ? $c->nombre : "{$c->nombre} (desactivada)"])->all();
    }

    /** @return array<int, array{nombre: string, svg: ?string}> todas, por id: lo que pinta la portada de herramientas */
    public function todas(): array
    {
        return CategoriaHerramienta::query()->orderBy('nombre')->get(['id', 'nombre', 'icono_svg'])
            ->mapWithKeys(fn (CategoriaHerramienta $c): array => [(int) $c->id => ['nombre' => $c->nombre, 'svg' => $c->icono_svg]])->all();
    }

    /** @return array{nombre: string, activa: bool, icono_svg: ?string, icono_archivo: ?string, icono_subido_en: ?string, version: int} */
    public function datos(int $id): array
    {
        $c = CategoriaHerramienta::query()->findOrFail($id);

        return [
            'nombre' => $c->nombre, 'activa' => (bool) $c->es_activa, 'icono_svg' => $c->icono_svg, 'icono_archivo' => $c->icono_archivo,
            'icono_subido_en' => $c->getAttribute('icono_subido_en')?->format('d/m/Y'), 'version' => (int) $c->version,
        ];
    }

    /** Crea (`$id` nulo) o cambia una categoría. El ícono: el texto del SVG, o nulo para quitarlo. */
    public function guardar(?int $id, string $nombre, bool $activa, ?string $svg, ?string $archivo, ?int $version = null): int
    {
        $nombre = trim($nombre);

        if ($nombre === '' || mb_strlen($nombre) > 80) {
            throw new RuntimeException('El nombre va de 1 a 80 caracteres.');
        }

        try {
            $svg = $svg === null || trim($svg) === '' ? null : app(LineasSolucionService::class)->validarSvg($svg);
        } catch (ErrorDeNegocio $e) {
            throw new RuntimeException($e->getMessage());
        }

        return DB::transaction(function () use ($id, $nombre, $activa, $svg, $archivo, $version): int {
            $repetida = CategoriaHerramienta::query()->whereRaw('lower(unaccent(nombre)) = lower(unaccent(?))', [$nombre])->when($id !== null, fn ($q) => $q->whereKeyNot($id))->exists();

            if ($repetida) {
                throw new RuntimeException("Ya hay una categoría «{$nombre}».");
            }

            if ($id === null) {
                $base = mb_substr(Str::upper(Str::slug($nombre, '_')), 0, 26) ?: 'CATEGORIA';
                $codigo = $base;

                for ($i = 2; CategoriaHerramienta::query()->where('codigo', $codigo)->exists(); $i++) {
                    $codigo = $base.'_'.$i;
                }

                $c = new CategoriaHerramienta(['codigo' => $codigo]);
            } else {
                $c = CategoriaHerramienta::query()->lockForUpdate()->findOrFail($id);

                if ($version !== null && (int) $c->version !== $version) {
                    throw new RuntimeException('Alguien cambió esta categoría mientras la editabas. Ciérrala y vuelve a abrirla.');
                }

                $c->version++;
            }

            // Desactivar no toca a las herramientas que ya la tienen: solo deja de ofrecerse al registrar una nueva.
            $c->nombre = $nombre;
            $c->es_activa = $activa;

            if ($svg !== $c->icono_svg) {
                $c->icono_svg = $svg;
                $c->icono_archivo = $svg === null ? null : mb_substr(trim((string) $archivo) ?: 'icono.svg', 0, 120);
                $c->setAttribute('icono_subido_en', $svg === null ? null : Calendario::ahora());
            }

            $c->save();

            return (int) $c->id;
        });
    }

    /** El ícono de una categoría listo para la página, en `currentColor` (máscara); nulo si no tiene. */
    public static function icono(?string $svg, int $px = 24): ?HtmlString
    {
        if ($svg === null) {
            return null;
        }

        return new HtmlString(LineasSolucionService::estilos().'<span class="tq-linea-icono" aria-hidden="true" style="width:'.$px.'px;height:'.$px.'px;'.LineasSolucionService::mascara($svg).'"></span>');
    }
}
