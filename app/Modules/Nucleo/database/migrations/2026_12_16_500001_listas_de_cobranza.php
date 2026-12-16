<?php

declare(strict_types=1);

use App\Modules\Nucleo\Models\MotivoNoPago;
use App\Modules\Nucleo\Models\TipoGestion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** MV-227: los tipos de gestión de cobranza (antes fijos en el código) y los motivos de no pago (configuración, no demo). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['tipos_gestion' => TipoGestion::INICIALES, 'motivos_no_pago' => MotivoNoPago::INICIALES] as $tabla => $iniciales) {
            Schema::create($tabla, function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 20)->unique();
                $table->string('nombre', 60);
                $table->boolean('es_activo')->default(true);
                $table->integer('version')->default(1);
                $table->auditoria();
            });

            // En una base nueva todavía no hay usuarios: los pone CatalogosSeeder.
            if (($autor = DB::table('users')->orderBy('id')->value('id')) === null) {
                continue;
            }

            foreach ($iniciales as $codigo => $nombre) {
                DB::table($tabla)->insert(['codigo' => $codigo, 'nombre' => $nombre, 'created_by' => $autor, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('motivos_no_pago');
        Schema::dropIfExists('tipos_gestion');
    }
};
