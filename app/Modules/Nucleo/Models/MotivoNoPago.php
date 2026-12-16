<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Models;

use App\Modules\Nucleo\Models\Concerns\ConAuditoria;
use App\Modules\Nucleo\Models\Concerns\ElementoCatalogo;
use App\Modules\Nucleo\Models\Concerns\EsCatalogo;
use Illuminate\Database\Eloquent\Model;

/**
 * MV-227: por qué el cliente todavía no paga. Lo usa la gestión de cobranza.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $es_activo
 * @property int $version
 */
class MotivoNoPago extends Model implements ElementoCatalogo
{
    use ConAuditoria, EsCatalogo;

    public const array INICIALES = ['sin_presupuesto' => 'Sin presupuesto o calendario de pagos', 'falta_conformidad' => 'Falta la conformidad', 'observada' => 'Factura o expediente observado', 'cambio_autoridades' => 'Cambio de autoridades', 'sin_liquidez' => 'El cliente no tiene liquidez', 'reclamo' => 'Reclamo por el trabajo'];

    protected $table = 'motivos_no_pago';

    protected $fillable = ['codigo', 'nombre', 'es_activo'];

    protected function casts(): array
    {
        return ['es_activo' => 'boolean'];
    }
}
