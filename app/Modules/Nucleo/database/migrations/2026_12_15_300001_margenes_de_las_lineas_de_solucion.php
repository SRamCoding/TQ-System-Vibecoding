<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Observación 23.1 (MV-200, D6): cada línea de solución puede tener su margen objetivo y su margen mínimo (opcionales,
 * de 0 a 99.99 %). Sin ellos, la cotización y el catálogo usan el parámetro global de hoy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lineas_solucion', function (Blueprint $table): void {
            $table->decimal('margen_objetivo', 5, 2)->nullable();
            $table->decimal('margen_minimo', 5, 2)->nullable();
        });

        DB::statement('ALTER TABLE lineas_solucion ADD CONSTRAINT lineas_solucion_margenes_check CHECK ((margen_objetivo IS NULL OR margen_objetivo BETWEEN 0 AND 99.99) AND (margen_minimo IS NULL OR margen_minimo BETWEEN 0 AND 99.99))');
    }

    public function down(): void
    {
        Schema::table('lineas_solucion', function (Blueprint $table): void {
            $table->dropColumn(['margen_objetivo', 'margen_minimo']);
        });
    }
};
