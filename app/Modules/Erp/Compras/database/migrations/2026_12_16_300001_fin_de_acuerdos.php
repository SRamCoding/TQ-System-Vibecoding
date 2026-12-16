<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Observación 24.3 (MV-209): un acuerdo de precio terminado dice cuándo, quién y por qué. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acuerdos_precio', function (Blueprint $table): void {
            $table->string('motivo_fin', 200)->nullable();
            $table->date('terminado_el')->nullable();
            $table->foreignId('terminado_por')->nullable()->constrained('users');
        });
    }

    public function down(): void
    {
        Schema::table('acuerdos_precio', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('terminado_por');
            $table->dropColumn(['motivo_fin', 'terminado_el']);
        });
    }
};
