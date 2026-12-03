<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 13.4 (MV-124): la historia del sueldo de cada persona (desde cuándo, cuánto, qué régimen y por qué). El
 * sueldo vigente sigue en `colaboradores` para lo que ya lo lee; la planilla de un mes usa el que regía ese mes.
 * Arranca con una fila por persona: su sueldo de hoy desde su ingreso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colaborador_remuneraciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('colaborador_id')->constrained('colaboradores')->cascadeOnDelete();
            $table->date('desde');
            $table->decimal('remuneracion', 12, 2);
            $table->string('regimen', 10);
            $table->string('motivo', 200)->nullable();
            $table->timestamps();
            $table->unique(['colaborador_id', 'desde']);
        });

        foreach (DB::table('colaboradores')->whereNotNull('remuneracion')->get(['id', 'remuneracion', 'regimen', 'ingreso', 'created_at']) as $c) {
            DB::table('colaborador_remuneraciones')->insert(['colaborador_id' => $c->id, 'desde' => $c->ingreso ?? substr((string) $c->created_at, 0, 10),
                'remuneracion' => $c->remuneracion, 'regimen' => $c->regimen ?? 'onp', 'motivo' => 'Ingreso', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('colaborador_remuneraciones');
    }
};
