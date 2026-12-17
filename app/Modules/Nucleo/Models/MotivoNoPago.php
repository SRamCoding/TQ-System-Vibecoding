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

    public const array INICIALES = ['tramite_interno' => 'Trámite interno de la entidad', 'falta_conformidad' => 'Falta un requisito', 'sin_presupuesto' => 'Sin presupuesto o sin saldo', 'cambio_autoridades' => 'Cambio de funcionario', 'observada' => 'Factura observada', 'sin_liquidez' => 'Problema de liquidez'];

    protected $table = 'motivos_no_pago';

    protected $fillable = ['codigo', 'nombre', 'es_activo'];

    protected function casts(): array
    {
        return ['es_activo' => 'boolean'];
    }
}
