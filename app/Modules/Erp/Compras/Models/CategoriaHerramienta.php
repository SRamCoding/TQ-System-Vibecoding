<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Observación 23.5 (MV-204): una categoría de herramienta (Eléctricas, Trabajo en altura…), con su ícono SVG opcional.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $es_activa
 * @property ?string $icono_svg
 * @property ?string $icono_archivo
 * @property int $version
 */
class CategoriaHerramienta extends Model
{
    protected $table = 'categorias_herramienta';

    protected $fillable = ['codigo', 'nombre', 'es_activa', 'icono_svg', 'icono_archivo', 'icono_subido_en', 'version'];

    protected function casts(): array
    {
        return ['es_activa' => 'boolean', 'icono_subido_en' => 'datetime'];
    }
}
