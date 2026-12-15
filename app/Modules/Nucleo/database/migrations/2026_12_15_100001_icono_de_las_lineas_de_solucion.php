<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Observación 22.3 (MV-195): cada línea de solución con su ícono subido en SVG. Se guarda el texto del SVG en la misma
 * fila (atajo: en el repo original va como adjunto y saneado), con el nombre del archivo y cuándo se subió.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lineas_solucion', function (Blueprint $table): void {
            $table->text('icono_svg')->nullable();
            $table->string('icono_archivo', 120)->nullable();
            $table->timestampTz('icono_subido_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lineas_solucion', function (Blueprint $table): void {
            $table->dropColumn(['icono_svg', 'icono_archivo', 'icono_subido_en']);
        });
    }
};
