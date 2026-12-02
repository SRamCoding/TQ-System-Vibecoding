<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observación 10.1 (ficha t3-compras, MV-108): el almacén completo. Kardex (saldo y costo promedio en cada movimiento),
 * stock mínimo y máximo y lo dañado por almacén, kits con su receta, series de Postventa con su almacén y su historia,
 * conteos físicos, consumos en obra (imputados a su partida), devoluciones de obra (bajan el costo del proyecto),
 * devoluciones al proveedor (nota de crédito pendiente) y ventas de material. Nunca hay ingreso sin orden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock', function (Blueprint $table): void {
            $table->decimal('stock_minimo', 14, 3)->nullable();
            $table->decimal('stock_maximo', 14, 3)->nullable();
            $table->decimal('danado', 14, 3)->default(0);
        });

        Schema::table('movimientos_almacen', function (Blueprint $table): void {
            $table->string('tipo', 30)->change();
            $table->decimal('saldo', 14, 3)->nullable();
            $table->decimal('costo_promedio', 14, 4)->nullable();
            $table->foreignId('partida_control_id')->nullable()->constrained('partidas_control');
            $table->string('referencia', 60)->nullable();
            $table->string('motivo', 300)->nullable();
            $table->json('series')->nullable();
            $table->index(['producto_id', 'almacen_id']);
        });

        Schema::table('productos', function (Blueprint $table): void {
            $table->boolean('es_kit')->default(false);
        });

        Schema::create('kit_componentes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kit_producto_id')->index()->constrained('productos')->cascadeOnDelete();
            $table->foreignId('componente_producto_id')->constrained('productos');
            $table->decimal('cantidad', 14, 3);
            $table->timestamps();
        });

        Schema::table('series', function (Blueprint $table): void {
            $table->foreignId('almacen_id')->nullable()->constrained('almacenes');
            $table->string('instalada_por', 150)->nullable();
        });

        Schema::create('serie_eventos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('serie_id')->index()->constrained('series')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('evento', 30);
            $table->string('detalle', 300);
            $table->string('documento', 60)->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('conteos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->date('fecha');
            $table->string('estado', 20)->default('en_curso'); // en_curso | por_aprobar | cerrado
            $table->decimal('ajuste_total', 14, 2)->nullable();
            $table->foreignId('aprobado_por')->nullable()->constrained('users');
            $table->timestampTz('cerrado_at')->nullable();
            $table->auditoria();
        });

        Schema::create('conteo_lineas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conteo_id')->index()->constrained('conteos')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('sistema', 14, 3);
            $table->decimal('contado', 14, 3)->nullable();
            $table->decimal('costo', 14, 4);
            $table->string('motivo', 200)->nullable();
        });

        Schema::create('consumos_obra', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30);
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->foreignId('proyecto_id')->index()->constrained('proyectos');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 14, 3);
            $table->decimal('costo_unitario', 14, 4);
            $table->foreignId('partida_control_id')->constrained('partidas_control');
            $table->foreignId('requerimiento_linea_id')->nullable()->constrained('requerimiento_lineas');
            $table->date('fecha');
            $table->auditoria();
        });

        Schema::create('devoluciones_obra', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30);
            $table->foreignId('proyecto_id')->index()->constrained('proyectos');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 14, 3);
            $table->string('estado', 10); // bueno | danado
            $table->decimal('costo_unitario', 14, 4);
            $table->foreignId('partida_control_id')->nullable()->constrained('partidas_control');
            $table->json('series')->nullable();
            $table->date('fecha');
            $table->auditoria();
        });

        Schema::create('devoluciones_proveedor', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30);
            $table->foreignId('orden_id')->constrained('ordenes');
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 14, 3);
            $table->decimal('costo_unitario', 14, 4);
            $table->decimal('monto', 14, 2);
            $table->string('motivo', 300);
            $table->json('series')->nullable();
            $table->string('estado', 12)->default('pendiente'); // pendiente | registrada
            $table->string('nota_credito', 40)->nullable();
            $table->date('fecha');
            $table->auditoria();
        });

        Schema::create('ventas_material', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 30);
            $table->foreignId('cuenta_id')->nullable()->constrained('cuentas');
            $table->string('cliente', 200);
            $table->foreignId('almacen_id')->constrained('almacenes');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad', 14, 3);
            $table->decimal('costo_unitario', 14, 4);
            $table->decimal('precio_unitario', 14, 4);
            $table->string('estado', 12)->default('por_facturar'); // por_facturar | facturada
            $table->date('fecha');
            $table->auditoria();
        });

        // El kardex de lo que ya había: saldo y promedio de cada movimiento, en orden.
        $saldos = [];

        foreach (DB::table('movimientos_almacen')->orderBy('fecha')->orderBy('id')->get() as $m) {
            $k = "{$m->almacen_id}-{$m->producto_id}";
            [$saldo, $prom] = $saldos[$k] ?? ['0', '0'];

            if ($m->tipo === 'ingreso') {
                $nuevo = bcadd($saldo, (string) $m->cantidad, 3);
                $prom = bccomp($nuevo, '0', 3) === 0 ? (string) $m->costo_unitario : bcdiv(bcadd(bcmul($saldo, $prom, 6), bcmul((string) $m->cantidad, (string) $m->costo_unitario, 6), 6), $nuevo, 4);
                $saldo = $nuevo;
            } elseif ($m->tipo === 'salida') {
                $saldo = bcsub($saldo, (string) $m->cantidad, 3);
            }

            $saldos[$k] = [$saldo, $prom];
            DB::table('movimientos_almacen')->where('id', $m->id)->update(['saldo' => $saldo, 'costo_promedio' => $prom]);
        }

        DB::table('series')->whereIn('estado', ['en_almacen'])->whereNull('almacen_id')->update(['almacen_id' => DB::table('almacenes')->where('tipo', 'central')->value('id')]);
    }

    public function down(): void
    {
        foreach (['ventas_material', 'devoluciones_proveedor', 'devoluciones_obra', 'consumos_obra', 'conteo_lineas', 'conteos', 'serie_eventos', 'kit_componentes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
