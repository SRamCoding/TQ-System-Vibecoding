<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** MV-112 (ficha t5-finanzas): el código de la unidad ejecutora de la entidad, para consultar el expediente SIAF en el MEF. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', fn (Blueprint $t) => $t->string('unidad_ejecutora', 6)->nullable());
    }

    public function down(): void
    {
        Schema::table('contratos', fn (Blueprint $t) => $t->dropColumn('unidad_ejecutora'));
    }
};
