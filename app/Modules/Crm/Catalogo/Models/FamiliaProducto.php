<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * MVP rápido (t1-catalogo): una familia del catálogo. Observación 23.1 (MV-200): cuelga de una línea de solución, en un
 * solo árbol Línea › Familia › Subfamilia («Videovigilancia › Cámaras › Domo»); la subfamilia lleva la de su familia.
 */
class FamiliaProducto extends Model
{
    protected $table = 'familias_producto';

    protected $fillable = ['parent_id', 'codigo', 'nombre', 'es_activa', 'orden', 'linea_solucion_id'];

    protected function casts(): array
    {
        return ['es_activa' => 'boolean', 'orden' => 'integer'];
    }

    /** Observaciones 19.7: una familia nueva va al final de su padre, si nadie dijo otro orden. */
    protected static function booted(): void
    {
        static::creating(function (FamiliaProducto $f): void {
            if ((int) $f->orden === 0) {
                $f->orden = (int) self::query()->where('parent_id', $f->parent_id)->max('orden') + 1;
            }

            // MV-200: la subfamilia lleva la línea de su familia (copiada; el servicio la mantiene al cambiarla de rama).
            // Atajo: una familia de primer nivel creada sin línea (sembradores viejos) cae en «Otra»; las pantallas la piden.
            if ($f->parent_id !== null) {
                $f->linea_solucion_id = self::query()->whereKey($f->parent_id)->value('linea_solucion_id');
            }

            $f->linea_solucion_id ??= DB::table('lineas_solucion')->where('codigo', 'OTRA')->value('id');
        });
    }

    /** @return BelongsTo<FamiliaProducto, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<FamiliaProducto, $this> */
    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** «Cámaras › Domo» (sin la línea). */
    public function ruta(): string
    {
        return $this->padre === null ? $this->nombre : "{$this->padre->nombre} › {$this->nombre}";
    }

    /** MV-200: «Videovigilancia › Cámaras › Domo», con la línea delante. */
    public function rutaConLinea(): string
    {
        return DB::table('lineas_solucion')->where('id', $this->linea_solucion_id)->value('nombre').' › '.$this->ruta();
    }
}
