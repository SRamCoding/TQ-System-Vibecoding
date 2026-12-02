<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Models;

use Illuminate\Database\Eloquent\Model;

/** Observación 10.4 (MV-111): una visita del técnico; su costo se imputa (al proyecto si está en garantía). */
class VisitaTecnica extends Model
{
    protected $table = 'visitas_tecnicas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha' => 'immutable_date', 'programada_at' => 'immutable_datetime', 'chequeo' => 'array', 'fotos' => 'array', 'en_garantia' => 'boolean'];
    }
}
