<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Models;

use Illuminate\Database\Eloquent\Model;

/** Observación 23.6 (MV-205): una línea de una versión; `orden_linea_id` la une a la línea viva de la orden (vacío si es nueva). */
class OrdenVersionLinea extends Model
{
    protected $table = 'orden_version_lineas';

    protected $fillable = ['version_id', 'orden_linea_id', 'requerimiento_linea_id', 'producto_id', 'descripcion', 'unidad_medida_id', 'cantidad', 'precio_unitario', 'subtotal', 'partida_control_id', 'centro_costo_id'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3', 'precio_unitario' => 'decimal:4', 'subtotal' => 'decimal:2'];
    }
}
