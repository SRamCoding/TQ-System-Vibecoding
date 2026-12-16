<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Models;

use App\Modules\Nucleo\Models\Concerns\ConAuditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Observación 23.6 (MV-205): una versión de la orden (borrador, por aprobar, vigente o reemplazada). */
class OrdenVersion extends Model
{
    use ConAuditoria;

    protected $table = 'orden_versiones';

    protected $fillable = ['orden_id', 'numero', 'estado', 'motivo', 'entrega_pactada', 'lugar_entrega', 'forma_pago', 'observacion', 'motivo_exceso', 'enviada_aprobar_at', 'aprobado_por', 'aprobado_at', 'reemplazada_at', 'enviada_proveedor_at'];

    protected function casts(): array
    {
        return ['entrega_pactada' => 'immutable_date', 'enviada_aprobar_at' => 'immutable_datetime', 'aprobado_at' => 'immutable_datetime', 'reemplazada_at' => 'immutable_datetime', 'enviada_proveedor_at' => 'immutable_datetime'];
    }

    /** @return HasMany<OrdenVersionLinea, $this> */
    public function lineas(): HasMany
    {
        return $this->hasMany(OrdenVersionLinea::class, 'version_id')->orderBy('id');
    }

    /** @return BelongsTo<Orden, $this> */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }
}
