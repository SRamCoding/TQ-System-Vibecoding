<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): Abastecer. Solicitudes de oferta con enlace único, acuerdos de precio,
 * seguimiento de entregas (llamadas y nuevas fechas), comentarios sobre el proveedor, requerimientos de reposición (sin
 * proyecto: van al Almacén Central con su centro de costo), cuadros que juntan requerimientos de varias obras y el
 * inicio previsto de cada partida para el plan de compras.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requerimientos', function (Blueprint $table): void {
            $table->unsignedBigInteger('proyecto_id')->nullable()->change();
            $table->string('origen', 20)->nullable(); // reposicion | plan
        });
        Schema::table('requerimiento_lineas', function (Blueprint $table): void {
            $table->foreignId('centro_costo_id')->nullable()->constrained('centros_costo');
            $table->foreignId('cuadro_id')->nullable()->index()->constrained('cuadros_comparativos');
        });
        Schema::table('cuadro_cotizaciones', function (Blueprint $table): void {
            $table->string('condiciones', 300)->nullable();
            $table->string('pdf_ruta', 300)->nullable();
            $table->timestampTz('respondida_at')->nullable();
        });
        Schema::create('solicitudes_oferta', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cuadro_id')->index()->constrained('cuadros_comparativos')->cascadeOnDelete();
            $table->foreignId('proveedor_party_id')->constrained('parties');
            $table->string('token', 64)->unique();
            $table->timestampTz('enviada_at');
            $table->timestampTz('vence_at');
            $table->timestampTz('recordada_at')->nullable();
            $table->smallInteger('envios')->default(0);
            $table->timestampTz('respondida_at')->nullable();
            $table->foreignId('cotizacion_id')->nullable()->constrained('cuadro_cotizaciones')->nullOnDelete();
            $table->auditoria();
        });
        Schema::table('ordenes', function (Blueprint $table): void {
            $table->date('entrega_original')->nullable();
        });
        Schema::create('orden_seguimientos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('orden_id')->index()->constrained('ordenes')->cascadeOnDelete();
            $table->string('tipo', 20); // llamada | nueva_fecha
            $table->string('nota', 300)->nullable();
            $table->date('fecha_anterior')->nullable();
            $table->date('fecha_nueva')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at')->nullable();
        });
        Schema::create('proveedor_comentarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('party_id')->index()->constrained('parties');
            $table->string('comentario', 500);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampTz('created_at')->nullable();
        });
        Schema::create('acuerdos_precio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proveedor_party_id')->constrained('parties');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('precio', 14, 4);
            $table->date('vigente_desde');
            $table->date('vigente_hasta');
            $table->string('nota', 200)->nullable();
            $table->boolean('activo')->default(true);
            $table->auditoria();
            $table->index(['producto_id', 'proveedor_party_id']);
        });
        Schema::table('orden_lineas', function (Blueprint $table): void {
            $table->foreignId('acuerdo_precio_id')->nullable()->constrained('acuerdos_precio');
        });
        Schema::table('partidas_control', function (Blueprint $table): void {
            $table->date('inicio_previsto')->nullable();
        });

        DB::statement('UPDATE ordenes SET entrega_original = entrega_pactada WHERE entrega_original IS NULL');
        // Las líneas que ya estaban en un cuadro quedan en el cuadro de su requerimiento.
        DB::statement("UPDATE requerimiento_lineas l SET cuadro_id = c.id FROM cuadros_comparativos c WHERE c.requerimiento_id = l.requerimiento_id AND l.estado IN ('en_cuadro', 'ordenada') AND l.atencion = 'compra' AND l.cuadro_id IS NULL");
    }

    public function down(): void
    {
        Schema::table('partidas_control', fn (Blueprint $t) => $t->dropColumn('inicio_previsto'));
        Schema::table('orden_lineas', fn (Blueprint $t) => $t->dropConstrainedForeignId('acuerdo_precio_id'));
        Schema::dropIfExists('acuerdos_precio');
        Schema::dropIfExists('proveedor_comentarios');
        Schema::dropIfExists('orden_seguimientos');
        Schema::table('ordenes', fn (Blueprint $t) => $t->dropColumn('entrega_original'));
        Schema::dropIfExists('solicitudes_oferta');
        Schema::table('cuadro_cotizaciones', fn (Blueprint $t) => $t->dropColumn(['condiciones', 'pdf_ruta', 'respondida_at']));
        Schema::table('requerimiento_lineas', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('cuadro_id');
            $t->dropConstrainedForeignId('centro_costo_id');
        });
        Schema::table('requerimientos', fn (Blueprint $t) => $t->dropColumn('origen'));
    }
};
