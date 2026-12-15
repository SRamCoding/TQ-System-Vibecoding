<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 23.5 (MV-204): la categoría de una herramienta deja de ser la lista fija del código y pasa a una lista
 * propia en Directorio y catálogos › Listas, cada una con su ícono SVG (como las líneas de solución, MV-195). Las
 * herramientas que ya existían pasan de su tipo a la categoría equivalente.
 */
return new class extends Migration
{
    /** El tipo fijo de antes => [código, nombre] de su categoría. */
    private const array DE_TIPO = [
        'electrica' => ['ELECTRICAS', 'Eléctricas'],
        'altura' => ['TRABAJO_EN_ALTURA', 'Trabajo en altura'],
        'vehiculo' => ['VEHICULOS', 'Vehículos'],
        'medicion' => ['MEDICION_Y_PRUEBA', 'Medición y prueba'],
        'manual' => ['MANUALES', 'Manuales'],
    ];

    public function up(): void
    {
        Schema::create('categorias_herramienta', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('nombre', 80);
            $table->boolean('es_activa')->default(true);
            $table->text('icono_svg')->nullable();
            $table->string('icono_archivo', 120)->nullable();
            $table->timestamp('icono_subido_en')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        $ids = [];
        foreach (self::DE_TIPO as $tipo => [$codigo, $nombre]) {
            $ids[$tipo] = DB::table('categorias_herramienta')->insertGetId(['codigo' => $codigo, 'nombre' => $nombre, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('herramientas', function (Blueprint $table): void {
            $table->foreignId('categoria_id')->nullable()->after('nombre')->constrained('categorias_herramienta');
        });

        foreach ($ids as $tipo => $id) {
            DB::table('herramientas')->where('tipo', $tipo)->update(['categoria_id' => $id]);
        }

        DB::table('herramientas')->whereNull('categoria_id')->update(['categoria_id' => $ids['manual']]);

        Schema::table('herramientas', function (Blueprint $table): void {
            $table->dropColumn('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('herramientas', function (Blueprint $table): void {
            $table->string('tipo', 30)->default('manual');
        });

        foreach (self::DE_TIPO as $tipo => [$codigo]) {
            DB::table('herramientas')->whereIn('categoria_id', DB::table('categorias_herramienta')->where('codigo', $codigo)->select('id'))->update(['tipo' => $tipo]);
        }

        Schema::table('herramientas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('categoria_id');
        });

        Schema::dropIfExists('categorias_herramienta');
    }
};
