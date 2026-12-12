<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Observación 21.6 (MV-183): el gasto directo de la empresa deja `gastos_demo` (provisional) y queda en su tabla
 * definitiva, con el origen de cada uno (compra, fondo, campaña, postventa, registro en Finanzas o almacén) y el enlace
 * al documento que lo originó. Lo comprometido y lo ejecutado (= lo pagado) viven en la fila; la imputación al centro
 * de costo la lleva el documento de origen (o el gasto mismo cuando no hay otro documento: Finanzas, campaña, almacén).
 * Los fondos y sus gastos admiten la empresa (sin proyecto): sede, rubro y centro de costo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos_empresa', function (Blueprint $table): void {
            $table->id();
            $table->string('numero', 20)->unique();
            $table->string('origen', 20)->index(); // compra | fondo | campania | postventa | finanzas | almacen
            $table->string('documento_tipo', 30)->nullable();
            $table->unsignedBigInteger('documento_id')->nullable();
            $table->string('documento_codigo', 60)->nullable();
            $table->string('documento_url', 255)->nullable();
            $table->foreignId('sede_id')->nullable()->index()->constrained('party_sedes');
            $table->foreignId('rubro_id')->index()->constrained('rubros_empresa');
            $table->foreignId('centro_costo_id')->nullable()->index()->constrained('centros_costo');
            $table->string('descripcion', 200);
            $table->string('proveedor', 150);
            $table->date('fecha')->index();
            $table->decimal('comprometido', 14, 2);
            $table->decimal('ejecutado', 14, 2)->default(0);
            $table->string('motivo_exceso', 300)->nullable();
            $table->string('comprobante_ruta', 255)->nullable();
            $table->boolean('leido_por_ia')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['documento_tipo', 'documento_id']);
        });
        DB::statement("ALTER TABLE gastos_empresa ADD CONSTRAINT gastos_empresa_origen_check CHECK (origen IN ('compra', 'fondo', 'campania', 'postventa', 'finanzas', 'almacen'))");
        DB::statement('ALTER TABLE gastos_empresa ADD CONSTRAINT gastos_empresa_montos_check CHECK (comprometido >= 0 AND ejecutado >= 0 AND ejecutado <= comprometido)');

        // Lo de gastos_demo pasa aquí: las campañas por su vínculo, el ajuste de inventario a Almacén y el resto, que se
        // escribía a mano en Presupuesto de la empresa, como registro en Finanzas. Su imputación se muda con él.
        $campanias = DB::table('campania_gastos')->pluck('gasto_id')->flip();
        $mermas = DB::table('rubros_empresa')->where('nombre', 'Mermas y ajustes de inventario')->value('id');
        $porDefecto = DB::table('rubros_empresa')->where('es_por_defecto', true)->value('id');
        $mapa = [];

        foreach (DB::table('gastos_demo as g')->leftJoin('imputaciones as i', fn ($j) => $j->on('i.origen_id', '=', 'g.id')->where('i.origen_type', 'gasto_demo'))
            ->where('g.es_gasto_directo', true)->orderBy('g.id')->get(['g.*', 'i.id as imp', 'i.monto_comprometido', 'i.monto_ejecutado']) as $n => $g) {
            $origen = isset($campanias[$g->id]) ? 'campania' : ((int) $g->rubro_id === (int) $mermas ? 'almacen' : 'finanzas');
            $id = DB::table('gastos_empresa')->insertGetId([
                'numero' => sprintf('GE-%s-%04d', substr((string) $g->fecha, 0, 4), $n + 1), 'origen' => $origen, 'documento_codigo' => $g->numero,
                'sede_id' => $g->sede_id, 'rubro_id' => $g->rubro_id ?? $porDefecto, 'centro_costo_id' => $g->centro_costo_id, 'descripcion' => $g->descripcion,
                'proveedor' => $g->proveedor, 'fecha' => $g->fecha, 'comprometido' => $g->monto_comprometido ?? $g->monto, 'ejecutado' => $g->monto_ejecutado ?? 0,
                'motivo_exceso' => $g->motivo_exceso, 'created_by' => $g->created_by, 'created_at' => $g->created_at, 'updated_at' => $g->updated_at,
            ]);
            $mapa[$g->id] = $id;

            if ($g->imp !== null) {
                DB::table('imputaciones')->where('id', $g->imp)->update(['origen_type' => 'gasto_empresa', 'origen_id' => $id]);
            }
        }

        Schema::table('campania_gastos', fn (Blueprint $table) => $table->dropForeign(['gasto_id']));
        foreach ($mapa as $viejo => $nuevo) {
            DB::table('campania_gastos')->where('gasto_id', $viejo)->update(['gasto_id' => $nuevo]);
        }
        Schema::table('campania_gastos', fn (Blueprint $table) => $table->foreign('gasto_id')->references('id')->on('gastos_empresa'));
        DB::table('gastos_demo')->where('es_gasto_directo', true)->delete();

        Schema::table('gastos_demo', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sede_id');
            $table->dropConstrainedForeignId('rubro_id');
            $table->dropConstrainedForeignId('centro_costo_id');
            $table->dropColumn(['es_gasto_directo', 'motivo_exceso']);
        });

        // Fondos de la empresa (caja chica de la oficina): sin proyecto, con su sede; sus gastos van a un rubro y un centro.
        DB::statement('ALTER TABLE fondos ALTER COLUMN proyecto_id DROP NOT NULL');
        Schema::table('fondos', fn (Blueprint $table) => $table->foreignId('sede_id')->nullable()->constrained('party_sedes'));
        DB::statement('ALTER TABLE fondo_gastos ALTER COLUMN partida_control_id DROP NOT NULL');
        Schema::table('fondo_gastos', function (Blueprint $table): void {
            $table->foreignId('rubro_id')->nullable()->constrained('rubros_empresa');
            $table->foreignId('centro_costo_id')->nullable()->constrained('centros_costo');
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás de los datos (modo rápido): se reconstruye con migrate:fresh.
        Schema::table('fondo_gastos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('rubro_id');
            $table->dropConstrainedForeignId('centro_costo_id');
        });
        Schema::table('fondos', fn (Blueprint $table) => $table->dropConstrainedForeignId('sede_id'));
        Schema::table('gastos_demo', function (Blueprint $table): void {
            $table->foreignId('sede_id')->nullable()->constrained('party_sedes');
            $table->foreignId('rubro_id')->nullable()->constrained('rubros_empresa');
            $table->foreignId('centro_costo_id')->nullable()->constrained('centros_costo');
            $table->boolean('es_gasto_directo')->default(false);
            $table->string('motivo_exceso', 300)->nullable();
        });
        Schema::table('campania_gastos', fn (Blueprint $table) => $table->dropForeign(['gasto_id']));
        Schema::dropIfExists('gastos_empresa');
    }
};
