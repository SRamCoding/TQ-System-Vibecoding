<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Observación 18.7 (MV-163): al registrar una recepción se puede marcar su problema; si lo tiene, se pregunta qué aprendimos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recepciones', function (Blueprint $t): void {
            $t->string('problema', 20)->nullable()->after('observacion')->comment('atrasada, incompleta, calidad');
        });
    }

    public function down(): void
    {
        Schema::table('recepciones', fn (Blueprint $t) => $t->dropColumn('problema'));
    }
};
