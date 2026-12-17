<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Crm\Catalogo\Models\PrecioProducto;
use App\Modules\Crm\Catalogo\Models\Producto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** MV-229: lo que es un producto, para su ficha única (Almacén › Productos), con su foto y su ficha técnica. */
final readonly class FichaProductoService
{
    public const string DISCO = 'local';

    /** @return array<string, mixed> */
    public function de(int $id): array
    {
        $p = Producto::query()->with(['unidadMedida', 'familia', 'precios'])->findOrFail($id);
        $v = $p->precios->first(fn (PrecioProducto $x): bool => (bool) $x->es_vigente);
        $linea = DB::table('lineas_solucion')->where('id', $p->linea_solucion_id)->first(['nombre', 'es_activa']);

        return [
            'id' => $p->id, 'codigo' => $p->codigo, 'descripcion' => $p->descripcion, 'corta' => $p->descripcion_corta, 'marca' => trim(($p->marca ?? '').' '.($p->modelo ?? '')),
            'und' => $p->unidadMedida->abreviatura, 'unidad' => $p->unidadMedida->nombre, 'es_servicio' => $p->es_servicio, 'requiere_serie' => $p->requiere_serie, 'es_activo' => $p->es_activo,
            'linea' => $linea->nombre.($linea->es_activa ? '' : ' (desactivada)'), 'linea_id' => $p->linea_solucion_id, 'familia' => $p->familia->ruta(),
            'cubso' => $p->cubso_id === null ? null : (string) DB::table('cubso')->where('id', $p->cubso_id)->selectRaw("codigo || ' · ' || descripcion AS t")->value('t'),
            'ficha_tecnica' => $p->ficha_tecnica, 'pdf' => $p->ficha_tecnica_ruta === null ? null : "/productos/{$p->id}/ficha-tecnica", 'foto' => self::urlFoto($p->id, $p->foto_ruta),
            'precio' => $v === null ? null : ['precio' => (string) $v->precio, 'costo' => $v->costo_referencial, 'margen' => $v->margen_objetivo, 'desde' => $v->vigente_desde],
            'historia' => $p->precios->map(fn (PrecioProducto $x): array => ['desde' => $x->vigente_desde->format('d/m/Y'), 'hasta' => $x->vigente_hasta === null ? null : CarbonImmutable::parse($x->vigente_hasta)->format('d/m/Y'), 'precio' => (string) $x->precio,
                'costo' => $x->costo_referencial, 'margen' => $x->margen_objetivo, 'origen' => $x->origen === 'carga' ? 'Carga masiva' : 'Manual', 'vigente' => (bool) $x->es_vigente])->all(),
        ];
    }

    /** La dirección de la foto (con su nombre, para que el navegador note el cambio), o null. */
    public static function urlFoto(int $id, ?string $ruta): ?string
    {
        return $ruta === null ? null : "/productos/{$id}/foto?v=".substr(md5($ruta), 0, 8);
    }

    /** Guarda la foto (`foto_ruta`) o el PDF (`ficha_tecnica_ruta`) y borra el anterior. */
    public function guardarArchivo(int $id, string $columna, string $contenido, string $extension): void
    {
        $p = Producto::query()->findOrFail($id);
        $anterior = $p->getAttribute($columna);
        $ruta = "productos/{$id}-".($columna === 'foto_ruta' ? 'foto' : 'ficha').'-'.bin2hex(random_bytes(4)).'.'.$extension;
        Storage::disk(self::DISCO)->put($ruta, $contenido);
        $p->forceFill([$columna => $ruta])->save();

        if ($anterior !== null) {
            Storage::disk(self::DISCO)->delete($anterior);
        }
    }
}
