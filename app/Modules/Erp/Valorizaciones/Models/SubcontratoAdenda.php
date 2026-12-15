<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Observación 22.5 (MV-197): una adenda de subcontrato, con lo que suma o quita en cada línea del alcance. */
class SubcontratoAdenda extends Model
{
    protected $table = 'subcontrato_adendas';

    protected $guarded = ['id'];

    public function lineas(): HasMany
    {
        return $this->hasMany(SubcontratoAdendaLinea::class, 'adenda_id');
    }
}
