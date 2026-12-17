<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Crm\Catalogo\Models\PrecioProducto;
use App\Modules\Crm\Catalogo\Models\Producto;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (ficha t1-catalogo): el catálogo comercial (CRM-06): altas de ítems, precios con vigencia (cada cambio
 * crea un registro; nunca se sobrescribe), código del Estado y la carga masiva de precios pegada desde Excel. Es el
 * mismo catálogo que usan cotizaciones, presupuestos, compras y almacén.
 */
final readonly class PreciosCatalogoService
{
    public const string PERMISO_VER = 'crm.catalogo.ver';

    public const string PERMISO_GESTIONAR = 'crm.catalogo.gestionar';

    /** @param  array{codigo: string, descripcion: string, descripcion_corta?: ?string, unidad_medida_id: int, familia_producto_id?: ?int, linea_solucion_id?: ?int, marca?: ?string, modelo?: ?string, cubso_id?: ?int, es_servicio?: bool, requiere_serie?: bool}  $datos */
    public function crear(array $datos, ?string $precio = null, ?string $costo = null, ?string $margen = null): Producto
    {
        $codigo = Producto::normalizarCodigo($datos['codigo']);

        if ($codigo === '' || trim($datos['descripcion']) === '') {
            throw new RuntimeException('El código y la descripción son obligatorios.');
        }

        if (Producto::query()->where('codigo', $codigo)->exists()) {
            throw new RuntimeException("Ya existe un ítem con el código {$codigo}.");
        }

        return DB::transaction(function () use ($datos, $codigo, $precio, $costo, $margen): Producto {
            // MV-200: todo ítem tiene familia (si no se dio, «Otra › General») y la línea es la de su familia, nunca a mano.
            $familias = app(FamiliasProductoService::class);
            $familia = isset($datos['familia_producto_id']) && $datos['familia_producto_id'] !== null ? (int) $datos['familia_producto_id'] : $familias->general();
            $linea = $familias->lineaDe($familia);
            $producto = Producto::query()->create([...$datos, 'codigo' => $codigo, 'es_activo' => true, 'familia_producto_id' => $familia, 'linea_solucion_id' => $linea]);
            // MV-200 (D6): sin margen escrito, el objetivo de su línea, si tiene; si no, como antes.
            $margen ??= app(LineasSolucionService::class)->margenes($linea)['objetivo'];

            if ($precio !== null) {
                $this->cambiarPrecio($producto->id, $precio, $costo, $margen, CarbonImmutable::parse(Calendario::hoy()));
            }

            return $producto;
        });
    }

    /**
     * MV-230: el alta corta, desde cualquier pantalla: nombre, familia y unidad. El código lo pone el sistema: el prefijo
     * que más usa su familia (o el final del código de ella) y el correlativo que sigue, «CAM-001».
     */
    public function crearRapido(string $nombre, int $familiaId, int $unidadId, bool $esServicio = false): Producto
    {
        return $this->crear(['codigo' => $this->codigoNuevo($familiaId), 'descripcion' => trim($nombre), 'familia_producto_id' => $familiaId, 'unidad_medida_id' => $unidadId, 'es_servicio' => $esServicio]);
    }

    private function codigoNuevo(int $familiaId): string
    {
        $prefijo = DB::table('productos')->where('familia_producto_id', $familiaId)->selectRaw("split_part(codigo, '-', 1) AS p, COUNT(*) AS n")->groupBy('p')->orderByDesc('n')->orderBy('p')->value('p')
            ?? collect(explode('-', (string) DB::table('familias_producto')->where('id', $familiaId)->value('codigo')))->last();
        $n = 1;

        while (Producto::query()->where('codigo', $codigo = sprintf('%s-%03d', mb_strtoupper(mb_substr((string) $prefijo, 0, 20)), $n))->exists()) {
            $n++;
        }

        return $codigo;
    }

    /**
     * MV-230: los productos activos que se parecen a ese nombre («¿es este?»), el más parecido primero.
     *
     * @return list<array{id: int, codigo: string, nombre: string, familia: string, unidad: string}>
     */
    public function parecidos(string $nombre, int $limite = 4): array
    {
        $nombre = trim($nombre);

        if (mb_strlen($nombre) < 3) {
            return [];
        }

        $t = 'lower(unaccent(p.descripcion))';
        $q = 'lower(unaccent(?))';

        return DB::table('productos as p')->join('familias_producto as f', 'f.id', '=', 'p.familia_producto_id')->join('unidades_medida as u', 'u.id', '=', 'p.unidad_medida_id')->where('p.es_activo', true)
            ->whereRaw("(similarity({$t}, {$q}) >= 0.25 OR strict_word_similarity({$q}, {$t}) >= 0.4 OR lower(p.codigo) = lower(?))", [$nombre, $nombre, $nombre])
            ->orderByRaw("GREATEST(similarity({$t}, {$q}), strict_word_similarity({$q}, {$t})) DESC", [$nombre, $nombre])->orderBy('p.codigo')->limit($limite)
            ->get(['p.id', 'p.codigo', 'p.descripcion', 'f.nombre as familia', 'u.abreviatura'])
            ->map(fn (object $p): array => ['id' => (int) $p->id, 'codigo' => $p->codigo, 'nombre' => $p->descripcion, 'familia' => $p->familia, 'unidad' => $p->abreviatura])->all();
    }

    /**
     * MV-200: los datos de un ítem que ya existe. La línea no se elige: sale de su familia (si se movió de familia, la de
     * la nueva). Lo ya cotizado con él no cambia (cada renglón guardó su línea).
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(int $productoId, array $datos): void
    {
        unset($datos['codigo'], $datos['linea_solucion_id']);

        if (array_key_exists('familia_producto_id', $datos) && $datos['familia_producto_id'] === null) {
            throw new RuntimeException('Todo ítem va en una familia: elígela.');
        }

        DB::transaction(function () use ($productoId, $datos): void {
            $producto = Producto::query()->lockForUpdate()->findOrFail($productoId);
            $producto->fill($datos);
            $producto->linea_solucion_id = app(FamiliasProductoService::class)->lineaDe((int) $producto->familia_producto_id);
            $producto->save();
        });
    }

    /** Un precio nuevo desde una fecha: el vigente se cierra el día anterior y queda en la historia. */
    public function cambiarPrecio(int $productoId, string $precio, ?string $costo, ?string $margen, CarbonImmutable $desde, string $origen = 'manual'): PrecioProducto
    {
        if (bccomp($precio, '0', 4) <= 0) {
            throw new RuntimeException('El precio va mayor que cero.');
        }

        if ($margen !== null && (bccomp($margen, '0', 2) < 0 || bccomp($margen, '100', 2) >= 0)) {
            throw new RuntimeException('El margen objetivo va de 0 a 99.99 %.');
        }

        return DB::transaction(function () use ($productoId, $precio, $costo, $margen, $desde, $origen): PrecioProducto {
            Producto::query()->lockForUpdate()->findOrFail($productoId);
            PrecioProducto::query()->where('producto_id', $productoId)->where('es_vigente', true)
                ->update(['es_vigente' => false, 'vigente_hasta' => $desde->subDay()->toDateString()]);

            return PrecioProducto::query()->create([
                'producto_id' => $productoId, 'moneda_id' => (int) DB::table('monedas')->where('codigo', 'PEN')->value('id'),
                'precio' => $precio, 'costo_referencial' => $costo, 'margen_objetivo' => $margen,
                'vigente_desde' => $desde->toDateString(), 'es_vigente' => true, 'origen' => $origen,
            ]);
        });
    }

    public function descontinuar(int $productoId, bool $descontinuado): void
    {
        Producto::query()->whereKey($productoId)->update(['es_activo' => ! $descontinuado]);
    }

    /**
     * Carga masiva pegada desde Excel: una fila por ítem, «código, precio, costo, margen» separados por tabulador,
     * punto y coma o coma (la primera fila puede ser el encabezado). Lo que no se entiende no se aplica y se informa.
     *
     * @return array{aplicados: int, errores: list<string>}
     */
    public function cargarPrecios(string $texto, CarbonImmutable $desde): array
    {
        $aplicados = 0;
        $errores = [];

        foreach (preg_split('/\R/', trim($texto)) ?: [] as $n => $linea) {
            if (trim($linea) === '') {
                continue;
            }

            $celdas = array_map('trim', str_contains($linea, "\t") ? explode("\t", $linea) : (str_contains($linea, ';') ? explode(';', $linea) : explode(',', $linea)));
            [$codigo, $precio, $costo, $margen] = array_pad($celdas, 4, '');
            $fila = $n + 1;

            if ($n === 0 && ! is_numeric(str_replace(',', '', $precio))) {
                continue;
            }

            $producto = Producto::query()->where('codigo', Producto::normalizarCodigo($codigo))->first();

            if ($producto === null) {
                $errores[] = "Fila {$fila}: no hay ningún ítem con el código «{$codigo}».";

                continue;
            }

            $num = fn (string $v): ?string => $v === '' ? null : (is_numeric($v) ? $v : null);

            if ($num($precio) === null) {
                $errores[] = "Fila {$fila}: el precio «{$precio}» no es un número.";

                continue;
            }

            try {
                $this->cambiarPrecio($producto->id, $precio, $num($costo), $num(rtrim($margen, ' %')), $desde, 'carga');
                $aplicados++;
            } catch (RuntimeException $e) {
                $errores[] = "Fila {$fila}: {$e->getMessage()}";
            }
        }

        return ['aplicados' => $aplicados, 'errores' => $errores];
    }
}
