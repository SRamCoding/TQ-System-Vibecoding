<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observaciones 22.2 y 22.5 (MV-194, MV-197): la hoja del subcontrato y sus cambios. El subcontrato guarda el RUC y el
 * contacto del subcontratista, su firma y su plazo, y su anulación o culminación; cada línea del alcance su descripción
 * propia (la partida de control es a dónde se imputa); cada valorización lo que valoriza de cada línea (para saber cuánto
 * se le paga por partida) y cuándo se pagó; y las adendas, con lo que suman o quitan por línea. `subcontratos.monto` es
 * el monto vigente (el original más las adendas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subcontratos', function (Blueprint $table): void {
            $table->string('ruc', 11)->nullable();
            $table->string('contacto', 150)->nullable();
            $table->date('fecha_firma')->nullable();
            $table->date('plazo_hasta')->nullable();
            $table->string('anulacion_motivo', 60)->nullable();
            $table->string('anulacion_detalle', 300)->nullable();
            $table->date('anulado_el')->nullable();
            $table->date('culminado_el')->nullable();
        });

        Schema::table('subcontrato_alcance', function (Blueprint $table): void {
            $table->string('descripcion', 200)->nullable();
        });

        Schema::table('subcontrato_valorizaciones', function (Blueprint $table): void {
            $table->jsonb('partidas')->nullable(); // id de la línea del alcance => monto valorizado en ella
            $table->date('pagada_el')->nullable();
        });

        Schema::create('subcontrato_adendas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subcontrato_id')->index()->constrained('subcontratos')->cascadeOnDelete();
            $table->smallInteger('numero');
            $table->date('fecha');
            $table->string('motivo', 60);
            $table->string('motivo_detalle', 300)->nullable();
            $table->decimal('monto', 14, 2); // lo que suma (o quita, negativo) al monto del subcontrato
            $table->timestamps();
            $table->unique(['subcontrato_id', 'numero']);
        });

        Schema::create('subcontrato_adenda_lineas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('adenda_id')->index()->constrained('subcontrato_adendas')->cascadeOnDelete();
            $table->foreignId('alcance_id')->constrained('subcontrato_alcance');
            $table->decimal('monto', 14, 2);
            $table->boolean('nueva')->default(false);
        });

        // Lo que ya existe: la firma es el día del alta; cada valorización se reparte entre las líneas en proporción; la
        // pagada, pagada el día de su último cambio.
        DB::statement('UPDATE subcontratos SET fecha_firma = created_at::date WHERE fecha_firma IS NULL');
        DB::statement("UPDATE subcontratos SET culminado_el = COALESCE(conformidad_fecha, updated_at::date) WHERE estado = 'terminado' AND culminado_el IS NULL");
        DB::statement("UPDATE subcontrato_valorizaciones SET pagada_el = updated_at::date WHERE estado = 'pagada' AND pagada_el IS NULL");

        foreach (DB::table('subcontrato_valorizaciones')->whereNull('partidas')->get(['id', 'subcontrato_id', 'avance_pct']) as $v) {
            $lineas = DB::table('subcontrato_alcance')->where('subcontrato_id', $v->subcontrato_id)->get(['id', 'monto']);
            $reparto = [];

            foreach ($lineas as $l) {
                $reparto[(string) $l->id] = bcadd(bcdiv(bcmul((string) $l->monto, (string) $v->avance_pct, 6), '100', 6), '0.005', 2);
            }

            DB::table('subcontrato_valorizaciones')->where('id', $v->id)->update(['partidas' => json_encode($reparto)]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subcontrato_adenda_lineas');
        Schema::dropIfExists('subcontrato_adendas');
        Schema::table('subcontrato_valorizaciones', fn (Blueprint $t) => $t->dropColumn(['partidas', 'pagada_el']));
        Schema::table('subcontrato_alcance', fn (Blueprint $t) => $t->dropColumn('descripcion'));
        Schema::table('subcontratos', fn (Blueprint $t) => $t->dropColumn(['ruc', 'contacto', 'fecha_firma', 'plazo_hasta', 'anulacion_motivo', 'anulacion_detalle', 'anulado_el', 'culminado_el']));
    }
};
