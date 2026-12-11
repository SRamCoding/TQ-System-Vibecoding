<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** MVP rápido (t1-catalogo): una familia del catálogo («Videovigilancia › Cámaras»). */
class FamiliaProducto extends Model
{
    protected $table = 'familias_producto';

    protected $fillable = ['parent_id', 'codigo', 'nombre', 'es_activa', 'orden'];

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

    /** «Videovigilancia › Cámaras». */
    public function ruta(): string
    {
        return $this->padre === null ? $this->nombre : "{$this->padre->nombre} › {$this->nombre}";
    }
}
