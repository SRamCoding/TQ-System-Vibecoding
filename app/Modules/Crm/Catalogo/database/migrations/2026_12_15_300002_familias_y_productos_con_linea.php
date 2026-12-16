<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Observación 23.1 (MV-200, D2 y D3): un solo árbol Línea › Familia › Subfamilia. Cada familia cuelga de una línea de
 * solución (las subfamilias llevan la de su familia, copiada: atajo, ver la ficha) y todo producto tiene familia y la
 * línea de su familia, las dos obligatorias. Lo que ya está se reparte aquí mismo, sin borrar nada:
 * - una familia de primer nivel va a la línea que se llama como ella (o que empieza igual); si no hay, a «Otra»;
 * - se asegura la rama fija «Otra › General» y ahí van los productos que no tenían familia;
 * - cada producto toma la línea de su familia.
 * El reparto fino de la demo (partir familias que mezclan negocios) lo hace `CatalogoLineasCasosSeeder`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('familias_producto', function ($table): void {
            $table->foreignId('linea_solucion_id')->nullable()->index()->constrained('lineas_solucion');
        });

        $otra = $this->otra();

        if ($otra !== null) {
            $lineas = DB::table('lineas_solucion')->get(['id', 'codigo', 'nombre']);
            $normal = fn (string $t): string => mb_strtolower(trim(Str::ascii($t)));

            foreach (DB::table('familias_producto')->whereNull('parent_id')->get(['id', 'nombre']) as $f) {
                $nombre = $normal($f->nombre);
                $linea = $lineas->first(fn (object $l): bool => $normal($l->nombre) === $nombre)
                    ?? $lineas->first(fn (object $l): bool => $nombre !== '' && (str_starts_with($normal($l->nombre), $nombre) || str_starts_with($nombre, $normal($l->nombre))));
                DB::table('familias_producto')->where('id', $f->id)->update(['linea_solucion_id' => $linea->id ?? $otra]);
            }

            DB::statement('UPDATE familias_producto h SET linea_solucion_id = p.linea_solucion_id FROM familias_producto p WHERE h.parent_id = p.id');

            $general = $this->general($otra);
            DB::table('productos')->whereNull('familia_producto_id')->update(['familia_producto_id' => $general]);

            DB::statement('UPDATE productos p SET linea_solucion_id = f.linea_solucion_id FROM familias_producto f WHERE f.id = p.familia_producto_id');
        }

        DB::statement('ALTER TABLE familias_producto ALTER COLUMN linea_solucion_id SET NOT NULL');
        DB::statement('ALTER TABLE productos ALTER COLUMN familia_producto_id SET NOT NULL');
        DB::statement('ALTER TABLE productos ALTER COLUMN linea_solucion_id SET NOT NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS productos_linea_solucion_id_index ON productos (linea_solucion_id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE productos ALTER COLUMN linea_solucion_id DROP NOT NULL');
        DB::statement('ALTER TABLE productos ALTER COLUMN familia_producto_id DROP NOT NULL');
        Schema::table('familias_producto', function ($table): void {
            $table->dropConstrainedForeignId('linea_solucion_id');
        });
    }

    /** La línea «Otra»; si hay datos y no existe, se crea (siempre debería estar: la siembra el núcleo). */
    private function otra(): ?int
    {
        $id = DB::table('lineas_solucion')->where('codigo', 'OTRA')->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        if (! DB::table('familias_producto')->exists() && ! DB::table('productos')->exists()) {
            return null;
        }

        return (int) DB::table('lineas_solucion')->insertGetId(['codigo' => 'OTRA', 'nombre' => 'Otra', 'es_activa' => true, 'version' => 1,
            'created_by' => DB::table('users')->orderBy('id')->value('id'), 'created_at' => now()]);
    }

    /** La familia fija «Otra › General». */
    private function general(int $otra): int
    {
        $id = DB::table('familias_producto')->whereNull('parent_id')->where('codigo', 'OTR-GEN')->value('id');

        return $id !== null ? (int) $id : (int) DB::table('familias_producto')->insertGetId(['codigo' => 'OTR-GEN', 'nombre' => 'General', 'parent_id' => null, 'es_activa' => true,
            'orden' => (int) DB::table('familias_producto')->whereNull('parent_id')->max('orden') + 1, 'linea_solucion_id' => $otra, 'created_at' => now(), 'updated_at' => now()]);
    }
};
