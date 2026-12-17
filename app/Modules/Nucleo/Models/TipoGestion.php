<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Models;

use App\Modules\Nucleo\Models\Concerns\ConAuditoria;
use App\Modules\Nucleo\Models\Concerns\ElementoCatalogo;
use App\Modules\Nucleo\Models\Concerns\EsCatalogo;
use Illuminate\Database\Eloquent\Model;

/**
 * MV-227: qué se hizo para cobrar una factura (llamada, correo, visita, compromiso…). Lo usa la gestión de cobranza.
 *
 * @property int $id
 * @property string $codigo
 * @property string $nombre
 * @property bool $es_activo
 * @property int $version
 */
class TipoGestion extends Model implements ElementoCatalogo
{
    use ConAuditoria, EsCatalogo;

    /** Con lo que nace (observación 25.9, lienzo de la ficha del cliente); el compromiso es del sistema: pide fecha y monto. */
    public const array INICIALES = ['llamada' => 'Llamada', 'correo' => 'Correo', 'visita' => 'Visita', 'compromiso' => 'Promesa de pago', 'reclamo' => 'Reclamo'];

    protected $table = 'tipos_gestion';

    protected $fillable = ['codigo', 'nombre', 'es_activo'];

    protected function casts(): array
    {
        return ['es_activo' => 'boolean'];
    }
}
