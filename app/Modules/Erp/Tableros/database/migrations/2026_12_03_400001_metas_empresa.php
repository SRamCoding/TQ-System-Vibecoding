<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 16.2 (MV-138, MV-140): las metas del año que fija Gerencia. Una fila por año y meta (ventas en S/, margen
 * en %, cobranza en días), y, si Gerencia quiere, por tipo de negocio (línea de solución) o por sede. Cada cambio
 * queda en su historial. Las metas por vendedor y trimestre siguen en `metas_comerciales` (Oportunidades).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metas_empresa', function (Blueprint $t): void {
            $t->id();
            $t->unsignedSmallInteger('anio');
            $t->string('clave', 20)->comment('ventas (S/), margen (%), cobranza (días)');
            $t->decimal('valor', 14, 2);
            $t->foreignId('linea_solucion_id')->nullable()->constrained('lineas_solucion');
            $t->foreignId('sede_id')->nullable()->constrained('party_sedes');
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->foreignId('updated_by')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['anio', 'clave', 'linea_solucion_id', 'sede_id']);
        });
        Schema::create('metas_empresa_cambios', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('meta_id')->constrained('metas_empresa')->cascadeOnDelete();
            $t->decimal('antes', 14, 2)->nullable();
            $t->decimal('despues', 14, 2);
            $t->string('motivo', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metas_empresa_cambios');
        Schema::dropIfExists('metas_empresa');
    }
};
