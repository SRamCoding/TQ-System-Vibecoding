<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Models;

use Illuminate\Database\Eloquent\Model;

/** Observación 22.5 (MV-197): lo que una adenda suma (o quita) en una línea del alcance; `nueva` si la línea nació con ella. */
class SubcontratoAdendaLinea extends Model
{
    protected $table = 'subcontrato_adenda_lineas';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['nueva' => 'boolean'];
    }
}
