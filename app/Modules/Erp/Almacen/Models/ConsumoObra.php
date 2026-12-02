<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Models;

use App\Modules\Nucleo\Models\Concerns\ConAuditoria;
use Illuminate\Database\Eloquent\Model;

/** Observación 10.1: lo que se consume de un almacén de obra; su costo cae en la partida del proyecto (imputación). */
final class ConsumoObra extends Model
{
    use ConAuditoria;

    protected $table = 'consumos_obra';

    protected $guarded = [];

    public $timestamps = false;
}
