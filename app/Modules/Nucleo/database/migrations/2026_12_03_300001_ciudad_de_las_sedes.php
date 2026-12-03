<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 15.9 (MV-136): la ciudad de cada sede, para «Tu día» de Mien («Tu día · Chiclayo · 12:32 · 28° ·
 * soleado»). El clima se consulta por las coordenadas de la sede; la ciudad es solo el nombre que se muestra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('party_sedes', function (Blueprint $table): void {
            $table->string('ciudad', 80)->nullable()->comment('Nombre de la ciudad para mostrar (MV-136)');
        });
    }

    public function down(): void
    {
        Schema::table('party_sedes', fn (Blueprint $table) => $table->dropColumn('ciudad'));
    }
};
