<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Observación 24.6 (MV-212): un requerimiento puede pedir para varios proyectos; el proyecto va en cada línea. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requerimiento_lineas', function (Blueprint $table): void {
            $table->foreignId('proyecto_id')->nullable()->after('requerimiento_id')->constrained('proyectos');
        });

        DB::statement('UPDATE requerimiento_lineas l SET proyecto_id = r.proyecto_id FROM requerimientos r WHERE r.id = l.requerimiento_id');
    }

    public function down(): void
    {
        Schema::table('requerimiento_lineas', fn (Blueprint $t) => $t->dropConstrainedForeignId('proyecto_id'));
    }
};
