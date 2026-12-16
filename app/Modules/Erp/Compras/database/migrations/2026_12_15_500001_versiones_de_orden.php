<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 23.6 (MV-205): la orden aprobada se modifica con una versión nueva (mismo número). La orden guarda el
 * número de su versión vigente; cada versión guarda sus datos y sus líneas, su estado (borrador, por aprobar, vigente,
 * reemplazada), su motivo, quién la aprobó y cuándo se envió al proveedor. La versión 1 de una orden de antes se crea
 * sola la primera vez que se modifica (copia de la orden).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordenes', function (Blueprint $table): void {
            $table->unsignedSmallInteger('version')->default(1);
        });

        Schema::create('orden_versiones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('orden_id')->index()->constrained('ordenes')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->string('estado', 20); // borrador | por_aprobar | vigente | reemplazada
            $table->string('motivo', 300)->nullable();
            $table->date('entrega_pactada')->nullable();
            $table->string('lugar_entrega', 150)->nullable();
            $table->string('forma_pago', 80)->nullable();
            $table->string('observacion', 300)->nullable();
            $table->string('motivo_exceso', 300)->nullable();
            $table->timestamp('enviada_aprobar_at')->nullable();
            $table->foreignId('aprobado_por')->nullable()->constrained('users');
            $table->timestamp('aprobado_at')->nullable();
            $table->timestamp('reemplazada_at')->nullable();
            $table->timestamp('enviada_proveedor_at')->nullable();
            $table->auditoria();
            $table->unique(['orden_id', 'numero']);
        });

        Schema::create('orden_version_lineas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('version_id')->index()->constrained('orden_versiones')->cascadeOnDelete();
            $table->foreignId('orden_linea_id')->nullable()->constrained('orden_lineas')->nullOnDelete();
            $table->foreignId('requerimiento_linea_id')->nullable()->constrained('requerimiento_lineas');
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->string('descripcion', 250);
            $table->foreignId('unidad_medida_id')->constrained('unidades_medida');
            $table->decimal('cantidad', 14, 3);
            $table->decimal('precio_unitario', 14, 4);
            $table->decimal('subtotal', 14, 2);
            $table->foreignId('partida_control_id')->nullable()->constrained('partidas_control');
            $table->foreignId('centro_costo_id')->nullable()->constrained('centros_costo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_version_lineas');
        Schema::dropIfExists('orden_versiones');
        Schema::table('ordenes', fn (Blueprint $table) => $table->dropColumn('version'));
    }
};
