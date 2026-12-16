<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Observación 24.7 (MV-213): «Ahora no» oculta lo que sugiere el sistema hasta la semana siguiente o hasta que cambie. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sugerencias_ocultas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->date('semana');
            $table->string('huella', 64);
            $table->timestamps();
            $table->unique(['user_id', 'proyecto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugerencias_ocultas');
    }
};
