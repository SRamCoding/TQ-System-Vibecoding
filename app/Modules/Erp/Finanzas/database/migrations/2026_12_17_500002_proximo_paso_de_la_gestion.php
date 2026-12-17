<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Observación 25.9: si la gestión no es una promesa de pago, la fecha es la del próximo paso («Próximo paso el»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cobranza_gestiones', function (Blueprint $table): void {
            $table->date('proximo_fecha')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cobranza_gestiones', function (Blueprint $table): void {
            $table->dropColumn('proximo_fecha');
        });
    }
};
