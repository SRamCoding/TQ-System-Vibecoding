<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 10.4 (ficha t6-postventa, MV-111): la postventa completa. Visitas preventivas y correctivas con lista de
 * chequeo, fotos, materiales, firma y costo (que se carga al proyecto); planes de mantenimiento y plantillas de chequeo;
 * QR por serie; portal del cliente; encuesta al cerrar el ticket; RMA con equipo de respaldo; la sugerencia de la IA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_chequeo', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 100)->unique(); // tipo de equipo o sistema
            $table->json('items');
            $table->timestamps();
        });
        Schema::create('planes_mantenimiento', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('cuenta_id')->constrained('cuentas');
            $table->foreignId('proyecto_id')->nullable()->constrained('proyectos');
            $table->string('alcance', 200);
            $table->smallInteger('frecuencia_meses');
            $table->string('modalidad', 12); // incluido | por_visita | suscripcion
            $table->decimal('precio', 14, 2)->nullable();
            $table->foreignId('plantilla_id')->constrained('plantillas_chequeo');
            $table->string('lugar', 150);
            $table->string('tecnico', 150);
            $table->date('proxima');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::table('visitas_tecnicas', function (Blueprint $table): void {
            $table->unsignedBigInteger('ticket_id')->nullable()->change();
            $table->foreignId('plan_id')->nullable()->index()->constrained('planes_mantenimiento');
            $table->string('tipo', 12)->default('correctiva'); // correctiva | preventiva | instalacion
            $table->string('estado', 12)->default('cerrada'); // programada | en_curso | cerrada
            $table->timestampTz('programada_at')->nullable();
            $table->string('lugar', 150)->nullable();
            $table->string('titulo', 150)->nullable();
            $table->json('chequeo')->nullable(); // [{item, hecho, nota}]
            $table->text('hallazgos')->nullable();
            $table->json('fotos')->nullable(); // [{ruta, momento: antes|despues}]
            $table->text('firma')->nullable(); // la firma dibujada (imagen en data URL)
            $table->string('firmado_por', 120)->nullable();
            $table->decimal('movilidad', 14, 2)->default(0);
            $table->decimal('costo', 14, 2)->default(0);
            $table->boolean('en_garantia')->default(true);
            $table->string('informe', 20)->nullable();
        });
        Schema::create('visita_materiales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('visita_id')->index()->constrained('visitas_tecnicas')->cascadeOnDelete();
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 14, 3);
            $table->decimal('costo', 14, 2);
            $table->string('serie', 60)->nullable();
        });
        Schema::table('tickets_postventa', function (Blueprint $table): void {
            $table->string('origen', 10)->default('interno'); // interno | qr | portal
            $table->string('reporta', 150)->nullable();
            $table->string('foto_ruta', 300)->nullable();
            $table->text('sugerencia_ia')->nullable();
            $table->string('encuesta_token', 40)->nullable()->unique();
            $table->smallInteger('encuesta_nota')->nullable();
            $table->string('encuesta_comentario', 500)->nullable();
            $table->timestampTz('encuesta_at')->nullable();
            $table->string('cerrado_por', 150)->nullable();
            $table->string('accion_repetida', 20)->nullable(); // reclamar | cambiar (equipos que fallan seguido)
        });
        Schema::table('series', function (Blueprint $table): void {
            $table->string('qr', 16)->nullable()->unique();
            $table->boolean('es_respaldo')->default(false);
        });
        Schema::create('rmas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->index()->constrained('tickets_postventa');
            $table->foreignId('serie_id')->constrained('series');
            $table->string('fabricante', 120);
            $table->string('guia', 60)->nullable();
            $table->date('enviado');
            $table->date('en_reparacion')->nullable();
            $table->date('devuelto')->nullable();
            $table->string('resultado', 12)->nullable(); // reparado | reemplazado
            $table->foreignId('serie_nueva_id')->nullable()->constrained('series');
            $table->date('instalado')->nullable();
            $table->foreignId('respaldo_serie_id')->nullable()->constrained('series');
            $table->date('respaldo_prestado')->nullable();
            $table->date('respaldo_devuelto')->nullable();
            $table->timestamps();
        });
        Schema::create('portales_cliente', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cuenta_id')->unique()->constrained('cuentas');
            $table->string('token', 40)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portales_cliente');
        Schema::dropIfExists('rmas');
        Schema::table('series', fn (Blueprint $t) => $t->dropColumn(['qr', 'es_respaldo']));
        Schema::table('tickets_postventa', fn (Blueprint $t) => $t->dropColumn(['origen', 'reporta', 'foto_ruta', 'sugerencia_ia', 'encuesta_token', 'encuesta_nota', 'encuesta_comentario', 'encuesta_at', 'cerrado_por', 'accion_repetida']));
        Schema::dropIfExists('visita_materiales');
        Schema::table('visitas_tecnicas', function (Blueprint $t): void {
            $t->dropConstrainedForeignId('plan_id');
            $t->dropColumn(['tipo', 'estado', 'programada_at', 'lugar', 'titulo', 'chequeo', 'hallazgos', 'fotos', 'firma', 'firmado_por', 'movilidad', 'costo', 'en_garantia', 'informe']);
        });
        Schema::dropIfExists('planes_mantenimiento');
        Schema::dropIfExists('plantillas_chequeo');
    }
};
