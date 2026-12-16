<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Observación 23.1 (MV-200, D5): cada renglón de la cotización guarda su línea de solución como foto, igual que su
 * precio y su costo. Los que ya están: los del catálogo toman la de su producto; los libres y los del presupuesto, la
 * de la oportunidad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizacion_lineas', function ($table): void {
            $table->foreignId('linea_solucion_id')->nullable()->index()->constrained('lineas_solucion');
        });

        DB::statement('UPDATE cotizacion_lineas l SET linea_solucion_id = p.linea_solucion_id FROM productos p WHERE p.id = l.producto_id');
        DB::statement('UPDATE cotizacion_lineas l SET linea_solucion_id = o.linea_solucion_id FROM cotizaciones c JOIN oportunidades o ON o.id = c.oportunidad_id WHERE c.id = l.cotizacion_id AND l.linea_solucion_id IS NULL');
        DB::statement('ALTER TABLE cotizacion_lineas ALTER COLUMN linea_solucion_id SET NOT NULL');
    }

    public function down(): void
    {
        Schema::table('cotizacion_lineas', function ($table): void {
            $table->dropConstrainedForeignId('linea_solucion_id');
        });
    }
};
