<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 17.2 (MV-154): la foto de la proyección de caja que se guarda al empezar cada mes. «Esperado» de un mes es
 * lo que decía la foto de ese mes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_proyecciones', function (Blueprint $t): void {
            $t->id();
            $t->char('foto', 7)->comment('Mes en que se tomó la foto (Y-m)');
            $t->char('mes', 7)->comment('Mes proyectado (Y-m)');
            $t->decimal('entra', 14, 2);
            $t->decimal('sale', 14, 2);
            $t->decimal('saldo', 14, 2)->comment('Saldo proyectado al cierre del mes');
            $t->timestampTz('created_at')->nullable();
            $t->unique(['foto', 'mes']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_proyecciones');
    }
};
