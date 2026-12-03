<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 13.7 (MV-125): Finanzas en tarjetas.
 * - comprobantes: el orden en que Tesorería quiere pagar lo «por programar» (arrastrando), la cuenta con que se programó
 *   el pago y el número de operación del banco al pagarlo.
 * - fondo_gastos: la foto de la nota o el comprobante.
 * - exportaciones_contador: cada vez que se descarga un libro de un mes para el contador (quién y cuándo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->integer('orden_pago')->nullable();
            $table->string('cuenta_pago', 60)->nullable();
            $table->string('operacion', 40)->nullable();
        });

        Schema::table('fondo_gastos', function (Blueprint $table): void {
            $table->string('foto_ruta', 255)->nullable();
        });

        Schema::create('exportaciones_contador', function (Blueprint $table): void {
            $table->id();
            $table->char('mes', 7)->index(); // AAAA-MM
            $table->string('libro', 10); // ventas | compras | caja
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestampTz('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exportaciones_contador');
        Schema::table('fondo_gastos', fn (Blueprint $t) => $t->dropColumn('foto_ruta'));
        Schema::table('comprobantes', fn (Blueprint $t) => $t->dropColumn(['orden_pago', 'cuenta_pago', 'operacion']));
    }
};
