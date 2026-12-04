<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 16.2.5 (MV-144): lo aprendido deja de ser texto suelto. Cada lección: título corto, causa de un catálogo
 * (Metrado, Plazo, Compras, Subcontrato, Cliente, Cobranza, Otro con texto), qué hacer la próxima vez, su proyecto y,
 * copiados de él, su tipo de negocio y tipo de entidad; cuántas veces se usó. Las sugerencias («la IA sugiere, la
 * persona decide») guardan a qué presupuesto o cotización se sugirió cada lección, de dónde salió la sugerencia y qué
 * hizo la persona (la vio, o «No aplica»).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecciones', function (Blueprint $t): void {
            $t->id();
            $t->string('titulo', 120);
            $t->string('causa', 20)->comment('metrado, plazo, compras, subcontrato, cliente, cobranza, otro');
            $t->string('causa_otro', 120)->nullable();
            $t->text('que_hacer');
            $t->foreignId('proyecto_id')->constrained('proyectos');
            $t->foreignId('linea_solucion_id')->nullable()->constrained('lineas_solucion');
            $t->string('tipo_entidad', 40)->nullable()->comment('Gobierno local, regional, nacional o Privado');
            $t->string('sobre', 200)->nullable()->comment('La partida o causa del margen de la que salió');
            $t->unsignedInteger('usada')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
        });
        Schema::create('leccion_sugerencias', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('leccion_id')->constrained('lecciones')->cascadeOnDelete();
            $t->string('contexto_tipo', 20)->comment('cotizacion o presupuesto');
            $t->unsignedBigInteger('contexto_id');
            $t->string('origen', 20)->comment('ia (sugerida por la IA) o parecido (mismo tipo de negocio y entidad, o partidas parecidas)');
            $t->string('motivo', 300)->nullable();
            $t->decimal('puntaje', 5, 2)->default(0);
            $t->string('estado', 20)->default('sugerida')->comment('sugerida, vista, no_aplica');
            $t->foreignId('resuelta_por')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['leccion_id', 'contexto_tipo', 'contexto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leccion_sugerencias');
        Schema::dropIfExists('lecciones');
    }
};
