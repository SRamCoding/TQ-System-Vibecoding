<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Models;

use Illuminate\Database\Eloquent\Model;

/** Observación 10.3 (MV-110): la venta de una factura; su costo financiero se imputa al proyecto. */
class Factoring extends Model
{
    protected $table = 'factorings';

    protected $guarded = ['id'];

    public $timestamps = false;
}
