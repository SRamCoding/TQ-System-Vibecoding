<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 18.7 (MV-163): lo aprendido cubre todo el ciclo. Cada lección tiene un origen (proyecto, oportunidad,
 * licitación, compras, postventa), el registro del que nació (`origen_id`: el proyecto, la oportunidad, la licitación,
 * la orden de compra o el ticket; en compras puede faltar si nace de la ficha del proveedor) y la ficha de Personas y
 * empresas a la que se refiere (cliente, entidad o proveedor). El proyecto deja de ser obligatorio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecciones', function (Blueprint $t): void {
            $t->string('origen', 20)->default('proyecto')->after('id')->comment('proyecto, oportunidad, licitacion, compras, postventa');
            $t->unsignedBigInteger('origen_id')->nullable()->after('origen');
            $t->foreignId('party_id')->nullable()->after('origen_id')->constrained('parties')->comment('Cliente, entidad o proveedor');
            $t->string('causa', 40)->change();
            $t->unsignedBigInteger('proyecto_id')->nullable()->change();
            $t->index(['origen', 'origen_id']);
        });
        DB::statement("UPDATE lecciones SET origen_id = proyecto_id, party_id = (SELECT party_id FROM proyectos WHERE proyectos.id = lecciones.proyecto_id) WHERE origen = 'proyecto'");
    }

    public function down(): void
    {
        Schema::table('lecciones', function (Blueprint $t): void {
            $t->dropIndex(['origen', 'origen_id']);
            $t->dropConstrainedForeignId('party_id');
            $t->dropColumn(['origen', 'origen_id']);
        });
    }
};
