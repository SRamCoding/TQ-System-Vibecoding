<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Observación 18.5 (MV-159): se quitan «Barra de módulos» y «Ancho de la barra». Todos parten con la barra lateral
 * visible (el defecto de `navegacion.barra_lateral`); desde ahí, la flecha recuerda lo que cada uno elija.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('preferencias_usuario')->whereIn('clave', ['navegacion.barra_modulos', 'navegacion.ancho_barra'])->delete();
    }

    public function down(): void
    {
        DB::table('preferencias_usuario')->where('clave', 'navegacion.barra_lateral')->delete();
    }
};
