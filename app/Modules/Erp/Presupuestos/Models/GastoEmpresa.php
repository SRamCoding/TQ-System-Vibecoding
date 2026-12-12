<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Observación 21.6 (MV-183): un gasto directo de la empresa (sin proyecto), con su origen (compra, fondo, campaña,
 * postventa, Finanzas o almacén), el documento que lo originó, su sede, rubro y centro de costo, lo comprometido y lo
 * ejecutado (= lo pagado). Lo crea y lo mueve solo `PresupuestoEmpresaService`.
 *
 * @property int $id
 * @property string $numero
 * @property string $origen
 * @property string $comprometido
 * @property string $ejecutado
 */
class GastoEmpresa extends Model
{
    protected $table = 'gastos_empresa';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'comprometido' => 'decimal:2', 'ejecutado' => 'decimal:2', 'leido_por_ia' => 'boolean'];
    }
}
