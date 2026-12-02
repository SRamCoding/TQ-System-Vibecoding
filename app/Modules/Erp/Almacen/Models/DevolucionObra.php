<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Models;

use App\Modules\Nucleo\Models\Concerns\ConAuditoria;
use Illuminate\Database\Eloquent\Model;

/** Observación 10.1: lo que sobró en una obra y vuelve a un almacén; baja el costo del proyecto en su partida. */
final class DevolucionObra extends Model
{
    use ConAuditoria;

    protected $table = 'devoluciones_obra';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['series' => 'array'];
    }
}
