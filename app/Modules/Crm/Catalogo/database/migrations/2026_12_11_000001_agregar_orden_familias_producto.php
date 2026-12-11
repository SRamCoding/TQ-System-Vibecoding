<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Observaciones 19, punto 7: las familias se ordenan a mano en el panel «Familias» del catálogo. Las que ya existen
 * toman el orden de su código, dentro de su padre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('familias_producto', function (Blueprint $table): void {
            $table->integer('orden')->default(0);
        });

        DB::statement('UPDATE familias_producto f SET orden = o.n FROM (SELECT id, ROW_NUMBER() OVER (PARTITION BY parent_id ORDER BY codigo) AS n FROM familias_producto) o WHERE o.id = f.id');
    }

    public function down(): void
    {
        Schema::table('familias_producto', function (Blueprint $table): void {
            $table->dropColumn('orden');
        });
    }
};
