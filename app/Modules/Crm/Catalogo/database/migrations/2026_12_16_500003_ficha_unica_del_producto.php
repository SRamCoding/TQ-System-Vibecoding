<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** MV-229: la ficha única del producto suma su foto y su ficha técnica (texto y, si hay, el PDF del fabricante). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->text('ficha_tecnica')->nullable();
            $table->string('ficha_tecnica_ruta', 255)->nullable();
            $table->string('foto_ruta', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn(['ficha_tecnica', 'ficha_tecnica_ruta', 'foto_ruta']);
        });
    }
};
