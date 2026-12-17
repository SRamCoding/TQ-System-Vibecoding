<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 26.7 (MV-245): la valorización pasa por Borrador → Presentada → Aprobada → Facturada → Cobrada. Se guarda
 * cuándo se presentó a la entidad (la entidad tiene un plazo para aprobarla desde ese día).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('valorizaciones', function (Blueprint $table): void {
            $table->timestampTz('presentada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('valorizaciones', function (Blueprint $table): void {
            $table->dropColumn('presentada_at');
        });
    }
};
