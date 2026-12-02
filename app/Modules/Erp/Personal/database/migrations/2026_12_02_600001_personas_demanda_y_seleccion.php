<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Observación 11.4 (ficha t7-personas, MV-116): las certificaciones que pide cada categoría para habilitar a alguien,
 * el CV de cada persona, el seguimiento de cada candidato (CV, entrevista, quién entrevistó, motivo de descarte) y el
 * personal clave elegido para el requisito de una licitación.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias_personal', function (Blueprint $table): void {
            $table->json('certificaciones')->nullable(); // list<string>: los nombres que debe tener vigentes
        });

        Schema::table('colaboradores', function (Blueprint $table): void {
            $table->string('cv_ruta', 300)->nullable();
        });

        Schema::table('candidatos', function (Blueprint $table): void {
            $table->string('cv_ruta', 300)->nullable();
            $table->date('entrevista')->nullable();
            $table->string('entrevistador', 150)->nullable();
            $table->string('motivo_descarte', 100)->nullable();
        });

        Schema::table('vacantes', function (Blueprint $table): void {
            $table->date('cubierta_el')->nullable();
        });

        Schema::create('licitacion_personal_clave', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('licitacion_documento_id')->index()->constrained('licitacion_documentos')->cascadeOnDelete();
            $table->foreignId('colaborador_id')->constrained('colaboradores');
            $table->timestamps();
            $table->unique(['licitacion_documento_id', 'colaborador_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licitacion_personal_clave');
        Schema::table('vacantes', fn (Blueprint $t) => $t->dropColumn('cubierta_el'));
        Schema::table('candidatos', fn (Blueprint $t) => $t->dropColumn(['cv_ruta', 'entrevista', 'entrevistador', 'motivo_descarte']));
        Schema::table('colaboradores', fn (Blueprint $t) => $t->dropColumn('cv_ruta'));
        Schema::table('categorias_personal', fn (Blueprint $t) => $t->dropColumn('certificaciones'));
    }
};
