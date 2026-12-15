<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** MV-028: una herramienta propia y dónde está. El estado es texto (atajo del MVP). Su categoría, de la lista (MV-204). */
class Herramienta extends Model
{
    protected $fillable = ['codigo', 'nombre', 'categoria_id', 'marca_modelo', 'serie', 'estado', 'almacen_id', 'proyecto_id', 'colaborador_id', 'salio', 'debe_volver', 'foto_ruta', 'calibracion_vence', 'baja_el'];

    protected function casts(): array
    {
        return ['salio' => 'date', 'debe_volver' => 'date', 'calibracion_vence' => 'date', 'baja_el' => 'date'];
    }

    /** @return HasMany<HerramientaMovimiento, $this> */
    public function movimientos(): HasMany
    {
        return $this->hasMany(HerramientaMovimiento::class);
    }
}
