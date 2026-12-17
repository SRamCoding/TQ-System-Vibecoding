<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 26.6 (MV-244): la conciliación también lee los cargos (pagos a proveedores, planilla, comisiones) y
 * compara el saldo según el banco con el del sistema. El estado de cuenta guarda su saldo final y su fecha; cada línea
 * dice su pareja cuando no es un comprobante (una planilla, un gasto, un saldo a favor) y por qué se propuso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('extractos_bancarios', function (Blueprint $table): void {
            $table->decimal('saldo', 14, 2)->nullable();
            $table->date('saldo_fecha')->nullable();
        });
        Schema::table('extracto_lineas', function (Blueprint $table): void {
            $table->unsignedBigInteger('planilla_id')->nullable();
            $table->string('pareja', 200)->nullable();
            $table->string('porque', 200)->nullable();
            $table->timestamp('conciliada_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('extracto_lineas', function (Blueprint $table): void {
            $table->dropColumn(['planilla_id', 'pareja', 'porque', 'conciliada_at']);
        });
        Schema::table('extractos_bancarios', function (Blueprint $table): void {
            $table->dropColumn(['saldo', 'saldo_fecha']);
        });
    }
};
