<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 26.3 (MV-242): Facturas emitidas. Cada factura dice su estado en SUNAT (aceptada, con observaciones,
 * rechazada, anulada) con el motivo que devolvió, y de dónde sale (valorización, hito con conformidad, servicio
 * mensual, venta directa, adicional, adelanto). Lo facturable que no es una valorización ni una venta de material
 * (hitos con su acta, adicionales, adelantos, servicios mensuales programados) espera su factura en `facturables`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->string('estado_sunat', 20)->default('aceptada');
            $table->string('sunat_motivo', 300)->nullable();
            $table->string('origen_tipo', 20)->nullable();
            $table->string('origen_detalle', 200)->nullable();
            $table->unsignedBigInteger('facturable_id')->nullable();
        });

        Schema::create('facturables', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo', 20); // hito | adicional | adelanto | servicio
            $table->string('ruc', 15)->nullable();
            $table->string('cliente', 200);
            $table->foreignId('contrato_id')->nullable()->constrained('contratos');
            $table->foreignId('proyecto_id')->nullable()->constrained('proyectos');
            $table->string('nombre', 120); // «Hito 2 · instalación de cámaras»
            $table->string('desde_texto', 200); // «Acta de conformidad del 12 de diciembre»
            $table->date('desde');
            $table->date('programada_para')->nullable(); // un servicio mensual que todavía no toca facturar
            $table->decimal('total', 14, 2); // con IGV
            $table->decimal('facturado', 14, 2)->default(0);
            $table->string('estado', 20)->default('listo'); // listo | programada | facturado
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturables');
        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->dropColumn(['estado_sunat', 'sunat_motivo', 'origen_tipo', 'origen_detalle', 'facturable_id']);
        });
    }
};
