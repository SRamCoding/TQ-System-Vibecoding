<?php

declare(strict_types=1);

use App\Modules\Nucleo\Models\MotivoNoPago;
use App\Modules\Nucleo\Models\TipoGestion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Observación 25.9: las listas de cobranza con los nombres del lienzo de la ficha del cliente. Tipos: Llamada, Correo,
 * Visita, Promesa de pago, Reclamo («Nota» queda inactiva). Motivos: Trámite interno de la entidad, Falta un requisito,
 * Sin presupuesto o sin saldo, Cambio de funcionario, Factura observada, Problema de liquidez («Reclamo por el trabajo»
 * queda inactivo: ahora es un tipo de gestión). Lo ya anotado conserva su elemento.
 */
return new class extends Migration
{
    public function up(): void
    {
        $autor = DB::table('users')->orderBy('id')->value('id');

        foreach (['tipos_gestion' => [TipoGestion::INICIALES, ['nota']], 'motivos_no_pago' => [MotivoNoPago::INICIALES, ['reclamo']]] as $tabla => [$iniciales, $inactivos]) {
            foreach ($iniciales as $codigo => $nombre) {
                if (DB::table($tabla)->where('codigo', $codigo)->exists()) {
                    DB::table($tabla)->where('codigo', $codigo)->update(['nombre' => $nombre, 'es_activo' => true]);
                } elseif ($autor !== null) {
                    DB::table($tabla)->insert(['codigo' => $codigo, 'nombre' => $nombre, 'created_by' => $autor, 'created_at' => now(), 'updated_at' => now()]);
                }
            }

            DB::table($tabla)->whereIn('codigo', $inactivos)->update(['es_activo' => false]);
        }
    }

    public function down(): void {}
};
