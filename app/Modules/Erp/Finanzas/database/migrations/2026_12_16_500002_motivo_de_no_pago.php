<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** MV-227: la gestión de cobranza toma su tipo de la lista y puede decir por qué no pagan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cobranza_gestiones', function (Blueprint $table): void {
            $table->string('tipo', 20)->change();
            $table->foreignId('motivo_no_pago_id')->nullable()->index()->constrained('motivos_no_pago');
        });
    }

    public function down(): void
    {
        Schema::table('cobranza_gestiones', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('motivo_no_pago_id');
        });
    }
};
