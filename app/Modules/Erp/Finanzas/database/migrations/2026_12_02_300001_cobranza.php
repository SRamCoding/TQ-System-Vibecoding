<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 10.3 (ficha t5-finanzas, MV-110): cobrar sin que el dinero se trabe. En la factura de venta: el
 * expediente SIAF y sus fases, los descuentos de la entidad (retención del IGV, penalidad, garantía retenida), el
 * responsable de cobrarla, la nota de crédito o débito sobre otra factura y la cesión (factoring). Tablas: fases del
 * SIAF, requisitos para cobrar (y su plantilla por contrato), gestiones y compromisos, estados de cuenta del banco con
 * sus líneas para conciliar y las cesiones de factoring.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->string('expediente_siaf', 20)->nullable();
            $table->timestampTz('siaf_consultado_at')->nullable();
            $table->decimal('retencion', 14, 2)->default(0);
            $table->decimal('penalidad', 14, 2)->default(0);
            $table->string('penalidad_detalle', 200)->nullable();
            $table->decimal('garantia_retenida', 14, 2)->default(0);
            $table->string('garantia_estado', 12)->nullable(); // retenida | cobrada
            $table->date('garantia_cobrada')->nullable();
            $table->foreignId('responsable_user_id')->nullable()->constrained('users');
            $table->foreignId('referencia_id')->nullable()->constrained('comprobantes'); // la factura que una nota corrige
            $table->string('motivo_nota', 20)->nullable(); // anulacion | descuento | devolucion | correccion
            $table->boolean('cedida')->default(false);
        });
        Schema::create('siaf_fases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->index()->constrained('comprobantes')->cascadeOnDelete();
            $table->string('fase', 12); // conformidad | entregada | devengado | girado | pagado
            $table->date('fecha');
            $table->string('origen', 10)->default('manual'); // manual | consulta
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at')->nullable();
            $table->unique(['comprobante_id', 'fase']);
        });
        Schema::create('requisitos_plantilla', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contrato_id')->index()->constrained('contratos')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->smallInteger('orden');
        });
        Schema::create('factura_requisitos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->index()->constrained('comprobantes')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->string('estado', 10)->default('falta'); // falta | entregado
            $table->string('nota', 150)->nullable();
            $table->string('archivo_ruta', 300)->nullable();
            $table->date('entregado')->nullable();
            $table->smallInteger('orden');
        });
        Schema::create('cobranza_gestiones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->index()->constrained('comprobantes')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('tipo', 12); // llamada | correo | visita | nota | compromiso | recordatorio
            $table->string('nota', 300);
            $table->date('compromiso_fecha')->nullable();
            $table->decimal('compromiso_monto', 14, 2)->nullable();
            $table->string('compromiso_estado', 12)->nullable(); // pendiente | cumplido | incumplido
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at')->nullable();
        });
        Schema::create('extractos_bancarios', function (Blueprint $table): void {
            $table->id();
            $table->string('banco', 40);
            $table->string('cuenta', 60);
            $table->string('archivo', 200);
            $table->string('formato', 30);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at')->nullable();
        });
        Schema::create('extracto_lineas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('extracto_id')->index()->constrained('extractos_bancarios')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('descripcion', 200);
            $table->string('referencia', 60)->nullable();
            $table->decimal('monto', 14, 2);
            $table->string('huella', 64)->index(); // fecha + monto + descripción: lo ya conciliado no se vuelve a proponer
            $table->string('propuesta', 12); // coincide | probable | sin_factura | no_aplica
            $table->string('como', 120)->nullable();
            $table->string('destino', 12)->nullable(); // cobro | detraccion
            $table->foreignId('comprobante_id')->nullable()->constrained('comprobantes');
            $table->string('estado', 12)->default('por_revisar'); // por_revisar | conciliada | ignorada
        });
        Schema::create('factorings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comprobante_id')->unique()->constrained('comprobantes');
            $table->string('financiera', 120);
            $table->decimal('adelanto_pct', 5, 2);
            $table->decimal('tasa_mensual_pct', 5, 2);
            $table->smallInteger('plazo_dias');
            $table->decimal('monto', 14, 2);
            $table->decimal('adelanto', 14, 2);
            $table->decimal('costo', 14, 2);
            $table->date('fecha');
            $table->string('estado', 10)->default('vigente'); // vigente | cerrada
            $table->date('cerrada')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factorings');
        Schema::dropIfExists('extracto_lineas');
        Schema::dropIfExists('extractos_bancarios');
        Schema::dropIfExists('cobranza_gestiones');
        Schema::dropIfExists('factura_requisitos');
        Schema::dropIfExists('requisitos_plantilla');
        Schema::dropIfExists('siaf_fases');
        Schema::table('comprobantes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referencia_id');
            $table->dropConstrainedForeignId('responsable_user_id');
            $table->dropColumn(['expediente_siaf', 'siaf_consultado_at', 'retencion', 'penalidad', 'penalidad_detalle', 'garantia_retenida', 'garantia_estado', 'garantia_cobrada', 'motivo_nota', 'cedida']);
        });
    }
};
