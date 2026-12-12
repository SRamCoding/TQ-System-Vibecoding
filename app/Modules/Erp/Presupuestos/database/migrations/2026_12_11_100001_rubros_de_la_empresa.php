<?php

declare(strict_types=1);

use App\Modules\Erp\Presupuestos\Services\RubrosEmpresaService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Observación 21.9 (MV-186): los rubros del presupuesto de la empresa pasan de texto libre a un catálogo con su ícono.
 * Las líneas y los gastos directos guardan la llave del rubro; los textos de hoy pasan a su equivalente (los que eran
 * el mismo escrito distinto se unifican; «Servicios (luz, agua, internet, telefonía)» va entero a «Luz y agua», porque
 * no se puede saber la parte de cada uno).
 */
return new class extends Migration
{
    private const array EQUIVALENTES = [
        'alquiler y mantenimiento de local' => 'Alquiler de local',
        'servicios (luz, agua, internet, telefonia)' => 'Luz y agua',
        'seguros' => 'Seguros generales',
        'ajustes de inventario' => 'Mermas y ajustes de inventario',
    ];

    public function up(): void
    {
        Schema::create('rubros_empresa', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120)->unique();
            $table->string('grupo', 40)->nullable();
            $table->string('descripcion', 200)->nullable();
            $table->string('icono', 30)->default('billetera');
            $table->integer('orden')->default(0);
            $table->boolean('es_activo')->default(true);
            $table->boolean('es_por_defecto')->default(false);
            $table->timestamps();
        });

        app(RubrosEmpresaService::class)->asegurarCatalogo();
        $rubros = app(RubrosEmpresaService::class);
        $id = fn (?string $texto): int => $rubros->idDe(self::EQUIVALENTES[mb_strtolower(Str::ascii(trim((string) $texto)))] ?? (string) $texto);

        foreach (['presupuesto_empresa_lineas', 'gastos_demo'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table): void {
                $table->foreignId('rubro_id')->nullable()->index()->constrained('rubros_empresa');
            });

            foreach (DB::table($tabla)->whereNotNull('rubro')->distinct()->pluck('rubro') as $texto) {
                DB::table($tabla)->where('rubro', $texto)->update(['rubro_id' => $id($texto)]);
            }
        }

        Schema::table('presupuesto_empresa_lineas', function (Blueprint $table): void {
            $table->dropUnique(['presupuesto_empresa_id', 'sede_id', 'rubro']);
        });
        DB::statement('ALTER TABLE presupuesto_empresa_lineas ALTER COLUMN rubro_id SET NOT NULL');
        Schema::table('presupuesto_empresa_lineas', function (Blueprint $table): void {
            $table->dropColumn('rubro');
            $table->unique(['presupuesto_empresa_id', 'sede_id', 'rubro_id']);
        });
        Schema::table('gastos_demo', fn (Blueprint $table) => $table->dropColumn('rubro'));
    }

    public function down(): void
    {
        foreach (['presupuesto_empresa_lineas', 'gastos_demo'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table): void {
                $table->string('rubro', 60)->nullable();
            });
            DB::statement("UPDATE {$tabla} t SET rubro = LEFT(r.nombre, 60) FROM rubros_empresa r WHERE r.id = t.rubro_id");
            Schema::table($tabla, fn (Blueprint $table) => $table->dropConstrainedForeignId('rubro_id'));
        }
        Schema::dropIfExists('rubros_empresa');
    }
};
