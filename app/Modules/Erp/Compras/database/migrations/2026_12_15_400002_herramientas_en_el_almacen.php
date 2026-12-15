<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 23.4 (MV-203): las herramientas pasan a Almacén › Herramientas. Cada una sabe en qué almacén descansa
 * cuando está disponible (el Central o uno de obra), lleva su foto, la fecha en que vence su calibración o inspección y
 * la fecha en que se dio de baja. Las que estaban en el almacén quedan en el Almacén Central.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('herramientas', function (Blueprint $table): void {
            $table->foreignId('almacen_id')->nullable()->after('estado')->constrained('almacenes');
            $table->string('foto_ruta', 255)->nullable();
            $table->date('calibracion_vence')->nullable();
            $table->date('baja_el')->nullable();
        });

        $central = DB::table('almacenes')->where('tipo', 'central')->value('id');

        if ($central !== null) {
            DB::table('herramientas')->where('estado', 'en_almacen')->update(['almacen_id' => $central]);
        }
    }

    public function down(): void
    {
        Schema::table('herramientas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('almacen_id');
            $table->dropColumn(['foto_ruta', 'calibracion_vence', 'baja_el']);
        });
    }
};
