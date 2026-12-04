<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Observación 16.2.6 (MV-145): el historial de cada regla del negocio: qué valor cambió, de cuánto a cuánto, quién, cuándo y por qué. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglas_cambios', function (Blueprint $t): void {
            $t->id();
            $t->string('regla', 80);
            $t->string('parametro', 120);
            $t->string('antes', 200)->nullable();
            $t->string('despues', 200);
            $t->string('motivo', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['regla', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_cambios');
    }
};
