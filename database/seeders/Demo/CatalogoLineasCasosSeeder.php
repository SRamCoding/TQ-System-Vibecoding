<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Crm\Cotizaciones\Services\CalculoCotizacion;
use App\Modules\Crm\Cotizaciones\Services\LineaParaCalculo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 23.1 (MV-200): el catálogo de la demo en un solo árbol Línea › Familia › Subfamilia.
 *
 * - Las familias viejas que eran una línea con otro nombre («Videovigilancia», «Redes», «Cómputo», «Servicios») se
 *   deshacen: sus subfamilias pasan a ser familias de su línea y la vieja, vacía, se borra.
 * - Las que mezclaban negocios se parten: «Cómputo › Servidores» → «Centro de datos › Servidores de rack» (y el
 *   almacenamiento en red), y el servidor torre queda en «Cómputo y servidores › Servidores de sucursal».
 * - «Cámaras» y «Switches» ganan subfamilias (Domo, Bullet, PTZ…; PoE y Distribución).
 * - «Energía» pasa a línea activa; «Control de acceso» y «Audio y video» quedan desactivadas con ítems que las
 *   conservan; «Otra › General» lleva un ítem que no encaja en ninguna.
 * - Centro de datos tiene margen propio (objetivo 20 %, mínimo 15 %); las demás usan el global.
 * - Dos cotizaciones aceptadas de 2026 mezclan líneas (composición y mezcla de «Así va Techquk»): la de Videovigilancia
 *   de la Plaza de Armas suma dos switches PoE (Redes) y una UPS (Energía); la del hospital (Software), servidores de
 *   rack (Centro de datos), switches y UPS. Su total no cambia: el renglón del presupuesto cede lo que suman (atajo de
 *   demo, directo en la base).
 *
 * Los movimientos de rama se hacen directo en la base (atajo de demo: el servicio no ofrece «subir una subfamilia a
 * familia»). Idempotente.
 */
final class CatalogoLineasCasosSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->lineas();
            $this->arbol();
            $this->general();
            $this->mezclas();
        });
    }

    private function linea(string $codigo): int
    {
        return (int) DB::table('lineas_solucion')->where('codigo', $codigo)->value('id');
    }

    private function lineas(): void
    {
        DB::table('lineas_solucion')->where('codigo', 'ENERGIA')->where('es_activa', false)->update(['es_activa' => true, 'version' => DB::raw('version + 1')]);
        DB::table('lineas_solucion')->where('codigo', 'DATACENTER')->whereNull('margen_objetivo')->update(['margen_objetivo' => '20.00', 'margen_minimo' => '15.00', 'version' => DB::raw('version + 1')]);
    }

    private function arbol(): void
    {
        // [código de la familia vieja de primer nivel, línea a la que van sus subfamilias]
        foreach ([['VV', 'VIDEOVIGILANCIA'], ['RD', 'REDES'], ['CO', 'COMPUTO'], ['ENE', 'ENERGIA'], ['CON', 'CONTROL_ACCESOS']] as [$codigo, $linea]) {
            $this->deshacer($codigo, $linea);
        }

        // Servicios se reparte: instalación y mantenimiento a «Mantenimiento y soporte»; software a «Software y sistemas».
        $this->subir('SV-INS', 'MANTENIMIENTO');
        $this->subir('SV-MAN', 'MANTENIMIENTO');
        $this->subir('SV-SW', 'SOFTWARE');
        $this->borrarSiVacia('SV');

        // «Audio y perifoneo» (desactivada, con su ítem descontinuado) va a su línea, también desactivada.
        DB::table('familias_producto')->where('codigo', 'AUD')->update(['linea_solucion_id' => $this->linea('AUDIO_VIDEO')]);
        DB::table('familias_producto')->where('codigo', 'AUD-PAR')->update(['linea_solucion_id' => $this->linea('AUDIO_VIDEO')]);

        // Cómputo › Servidores se parte: el rack y el almacenamiento a Centro de datos; el servidor torre se queda.
        $rack = DB::table('familias_producto')->where('codigo', 'CO-SRV')->first(['id', 'nombre', 'linea_solucion_id']);

        if ($rack !== null && $rack->nombre === 'Servidores') {
            DB::table('familias_producto')->where('id', $rack->id)->update(['nombre' => 'Servidores de rack', 'linea_solucion_id' => $this->linea('DATACENTER'), 'parent_id' => null]);
            $almacenamiento = $this->familia('DC-ALM', 'Almacenamiento', 'DATACENTER');
            $sucursal = $this->familia('CO-SUC', 'Servidores de sucursal', 'COMPUTO');
            $this->mover('SRV-NAS', $almacenamiento);
            $this->mover('SRV-TOR', $sucursal);
        }

        // Subfamilias nuevas: las cámaras por tipo y los switches por uso.
        $this->partir('VV-CAM', [
            ['VV-CAM-DOM', 'Domo', ['CAM-D4M', 'CAM-D2M']],
            ['VV-CAM-BUL', 'Bullet', ['CAM-B8M']],
            ['VV-CAM-PTZ', 'PTZ', ['CAM-PTZ4K', 'CAM-PTZ2']],
            ['VV-CAM-ESP', 'Térmicas y de placas', ['CAM-TERM', 'CAM-LPR']],
        ]);
        $this->partir('RD-SW', [
            ['RD-SW-POE', 'PoE', ['SW-24P', 'SW-48P']],
            ['RD-SW-DIS', 'Distribución', ['SW-DIS48']],
        ]);

        // Cada ítem, con la línea de su familia.
        DB::statement('UPDATE productos p SET linea_solucion_id = f.linea_solucion_id FROM familias_producto f WHERE f.id = p.familia_producto_id AND p.linea_solucion_id <> f.linea_solucion_id');
    }

    /** La familia vieja de primer nivel: sus subfamilias suben a familias de `$linea` y ella se borra si queda vacía. */
    private function deshacer(string $codigo, string $linea): void
    {
        $vieja = DB::table('familias_producto')->whereNull('parent_id')->where('codigo', $codigo)->value('id');

        if ($vieja === null) {
            return;
        }

        foreach (DB::table('familias_producto')->where('parent_id', $vieja)->orderBy('orden')->pluck('codigo') as $hija) {
            $this->subir((string) $hija, $linea);
        }

        $this->borrarSiVacia($codigo);
    }

    private function subir(string $codigo, string $linea): void
    {
        $lineaId = $this->linea($linea);
        DB::table('familias_producto')->where('codigo', $codigo)->whereNotNull('parent_id')->update([
            'parent_id' => null, 'linea_solucion_id' => $lineaId,
            'orden' => (int) DB::table('familias_producto')->whereNull('parent_id')->where('linea_solucion_id', $lineaId)->max('orden') + 1,
        ]);
    }

    private function borrarSiVacia(string $codigo): void
    {
        $id = DB::table('familias_producto')->where('codigo', $codigo)->value('id');

        if ($id !== null && ! DB::table('familias_producto')->where('parent_id', $id)->exists() && ! DB::table('productos')->where('familia_producto_id', $id)->exists()) {
            DB::table('familias_producto')->where('id', $id)->delete();
        }
    }

    /** Una familia de primer nivel (o una subfamilia, con `$padre`) por su código; si no está, se crea. */
    private function familia(string $codigo, string $nombre, ?string $linea, ?int $padre = null): int
    {
        $id = DB::table('familias_producto')->where('codigo', $codigo)->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $lineaId = $padre === null ? $this->linea((string) $linea) : (int) DB::table('familias_producto')->where('id', $padre)->value('linea_solucion_id');

        return (int) DB::table('familias_producto')->insertGetId([
            'codigo' => $codigo, 'nombre' => $nombre, 'parent_id' => $padre, 'linea_solucion_id' => $lineaId, 'es_activa' => true,
            'orden' => (int) DB::table('familias_producto')->where('parent_id', $padre)->when($padre === null, fn ($q) => $q->where('linea_solucion_id', $lineaId))->max('orden') + 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** @param  list<array{string, string, list<string>}>  $subfamilias  [código, nombre, ítems] */
    private function partir(string $codigoFamilia, array $subfamilias): void
    {
        $familia = DB::table('familias_producto')->where('codigo', $codigoFamilia)->value('id');

        if ($familia === null) {
            return;
        }

        foreach ($subfamilias as [$codigo, $nombre, $items]) {
            $sub = $this->familia($codigo, $nombre, null, (int) $familia);

            foreach ($items as $item) {
                $this->mover($item, $sub);
            }
        }
    }

    private function mover(string $producto, int $familia): void
    {
        DB::table('productos')->where('codigo', $producto)->update(['familia_producto_id' => $familia]);
    }

    /** «Otra › General» con un ítem que no encaja en ninguna línea. */
    private function general(): void
    {
        if (DB::table('productos')->where('codigo', 'SEN-FOT')->exists()) {
            return;
        }

        $general = app(FamiliasProductoService::class)->general();
        app(PreciosCatalogoService::class)->crear(['codigo' => 'SEN-FOT', 'descripcion' => 'Letrero de señalización fotoluminiscente 20 × 30 cm', 'unidad_medida_id' => 1,
            'familia_producto_id' => $general, 'marca' => 'Señalpro', 'modelo' => 'SP-2030', 'es_servicio' => false, 'requiere_serie' => false], '28.00', '19.60', '30.00');
    }

    private function mezclas(): void
    {
        // Videovigilancia de la Plaza de Armas: los switches y la UPS salieron con un margen ajustado (8 %).
        $this->mezclar('OP-2026-0003', [['SW-24P', '2', '8'], ['UPS-3K', '1', '8']]);
        // Hospital (Software y sistemas): los servidores, los switches y las UPS a precio de catálogo.
        $this->mezclar('OP-2026-0002', [['SRV-R2U', '2', null], ['SW-48P', '6', null], ['UPS-3K', '4', null]]);
    }

    /**
     * Suma renglones del catálogo a la cotización aceptada de la oportunidad, sin cambiar su total: el renglón del
     * presupuesto cede su venta y su costo.
     *
     * @param  list<array{string, string, ?string}>  $renglones  [código, cantidad, margen buscado o null para el precio de catálogo]
     */
    private function mezclar(string $oportunidad, array $renglones): void
    {
        $c = DB::table('cotizaciones')->where('numero', 'like', $oportunidad.' · %')->where('es_aceptada', true)->first(['id', 'created_by', 'created_at']);

        if ($c === null || DB::table('cotizacion_lineas')->where('cotizacion_id', $c->id)->where('origen', 'catalogo')->exists()) {
            return;
        }

        $base = DB::table('cotizacion_lineas')->where('cotizacion_id', $c->id)->where('origen', 'presupuesto')->where('descuento_porcentaje', 0)->first();

        if ($base === null) {
            return;
        }

        $venta = '0';
        $costo = '0';
        $orden = (int) $base->orden;

        foreach ($renglones as [$codigo, $cantidad, $margen]) {
            $p = DB::table('productos as p')->join('producto_precios as pp', fn ($j) => $j->on('pp.producto_id', '=', 'p.id')->where('pp.es_vigente', true))
                ->where('p.codigo', $codigo)->first(['p.id', 'p.descripcion', 'p.unidad_medida_id', 'p.linea_solucion_id', 'pp.precio', 'pp.costo_referencial']);

            if ($p === null) {
                continue;
            }

            $precio = (string) $p->precio;
            $costoU = (string) ($p->costo_referencial ?? bcmul($precio, '0.75', 4));
            $descuento = '0';

            if ($margen !== null) {
                // El descuento que deja el renglón en el margen buscado: venta = costo ÷ (1 − margen).
                $objetivo = bcdiv(bcmul($cantidad, $costoU, 8), bcsub('1', bcdiv($margen, '100', 8), 8), 8);
                $descuento = CalculoCotizacion::redondear(bcmul(bcsub('1', bcdiv($objetivo, bcmul($cantidad, $precio, 8), 8), 8), '100', 8), 2);
            }

            $calc = CalculoCotizacion::linea(new LineaParaCalculo($cantidad, $precio, $descuento, $costoU));
            DB::table('cotizacion_lineas')->insert([
                'cotizacion_id' => $c->id, 'origen' => 'catalogo', 'producto_id' => $p->id, 'descripcion' => $p->descripcion, 'unidad_medida_id' => $p->unidad_medida_id,
                'cantidad' => $cantidad, 'precio_unitario' => $precio, 'descuento_porcentaje' => $descuento, 'costo_unitario' => $costoU,
                'subtotal' => $calc->subtotal, 'margen_porcentaje' => $calc->margenPct, 'orden' => ++$orden, 'version' => 1,
                'linea_solucion_id' => $p->linea_solucion_id, 'created_by' => $c->created_by, 'created_at' => $c->created_at,
            ]);
            $venta = bcadd($venta, $calc->subtotal, 2);
            $costo = bcadd($costo, $calc->costo, 2);
        }

        $precioBase = bcsub((string) $base->subtotal, $venta, 2);
        $costoBase = bcsub(bcmul((string) $base->cantidad, (string) $base->costo_unitario, 2), $costo, 2);
        DB::table('cotizacion_lineas')->where('id', $base->id)->update([
            'cantidad' => '1', 'precio_unitario' => $precioBase, 'costo_unitario' => $costoBase, 'subtotal' => $precioBase,
            'margen_porcentaje' => CalculoCotizacion::margen($precioBase, $costoBase),
        ]);
    }
}
