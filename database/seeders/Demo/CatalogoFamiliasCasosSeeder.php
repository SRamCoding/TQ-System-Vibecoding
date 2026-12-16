<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observaciones 19.7: los casos del panel «Familias» que la demo no tenía: una familia nueva sin ítems («Energía», con
 * una subfamilia vacía) y una subfamilia desactivada bajo «Redes».
 *
 * Observación 22.1 (MV-193): la portada en tarjetas por familia. Llena «Energía» y suma «Control de acceso» (todo
 * completo) y «Audio y perifoneo» (desactivada, con un ítem descontinuado); pone en su familia los ítems de obra que no
 * tenían; y deja las fechas de los precios para que se vean los casos: la mayoría actualizados hace menos de 90 días y
 * unos pocos viejos (el servidor de rack 2U a S/ 18,400.00 desde hace 150 días, la computadora con monitor de 22" a
 * S/ 2,150.00 desde hace 120 días…). Cada parte se puede correr de nuevo sin duplicar.
 */
final class CatalogoFamiliasCasosSeeder extends Seeder
{
    /** Los precios que quedan viejos a propósito: código => [días, precio o null para el actual, margen o null]. */
    private const array VIEJOS = [
        'SRV-R2U' => [150, '18400.00', '18.00'],
        'PC-ESC22' => [120, null, null],
        'CAM-TERM' => [200, null, null],
        'HDD-8T' => [130, null, null],
        'SV-INST' => [140, null, null],
        'SV-MPREV' => [110, null, null],
        'SV-HORA' => [96, null, null],
    ];

    public function run(): void
    {
        $this->casos19();
        $this->casos22();
        $this->preciosDeObra();
    }

    private function casos19(): void
    {
        $redes = DB::table('familias_producto')->whereNull('parent_id')->where('nombre', 'Redes')->value('id');

        if ($redes === null || DB::table('familias_producto')->whereNull('parent_id')->where('nombre', 'Energía')->exists()) {
            return;
        }

        $s = app(FamiliasProductoService::class);
        // MV-200: toda familia cuelga de una línea; nace en «Otra» y CatalogoLineasCasosSeeder la lleva a la suya.
        $energia = $s->crear('Energía', null, self::otra());
        $s->crear('UPS y estabilizadores', $energia->id);
        $s->desactivar($s->crear('Telefonía analógica', (int) $redes)->id);
    }

    private function casos22(): void
    {
        $energia = DB::table('familias_producto')->whereNull('parent_id')->where('nombre', 'Energía')->value('id');

        if ($energia === null || DB::table('productos')->where('codigo', 'CER-EM600')->exists()) {
            return;
        }

        $s = app(FamiliasProductoService::class);
        $sub = fn (string $padre, string $nombre): int => (int) (DB::table('familias_producto as f')->join('familias_producto as p', 'p.id', '=', 'f.parent_id')
            ->where('p.nombre', $padre)->where('f.nombre', $nombre)->value('f.id') ?? 0);
        $cubso = function (string $codigo, string $descripcion): int {
            DB::table('cubso')->insertOrIgnore(['codigo' => $codigo, 'descripcion' => $descripcion, 'unidad_medida_id' => 1, 'version_catalogo' => '2026', 'es_activo' => true,
                'created_by' => DB::table('users')->orderBy('id')->value('id'), 'created_at' => now(), 'updated_at' => now()]);

            return (int) DB::table('cubso')->where('codigo', $codigo)->value('id');
        };

        // Las familias nuevas y la subfamilia que faltaba en Energía (si ya están, se usan).
        $familia = function (string $nombre, ?int $padre = null) use ($s): int {
            $id = DB::table('familias_producto')->where('parent_id', $padre)->where('nombre', $nombre)->value('id');

            return $id === null ? $s->crear($nombre, $padre, $padre === null ? self::otra() : null)->id : (int) $id;
        };
        $tableros = $familia('Tableros eléctricos', (int) $energia);
        $acceso = $familia('Control de acceso');
        $lectores = $familia('Lectores biométricos', $acceso);
        $cerraduras = $familia('Cerraduras', $acceso);
        $audio = $familia('Audio y perifoneo');
        $parlantes = $familia('Parlantes', $audio);

        // Los ítems de obra que no tenían familia van con los postes; la tableta ya tiene su código del Estado.
        DB::table('productos')->whereNull('familia_producto_id')->update(['familia_producto_id' => $sub('Videovigilancia', 'Postes y accesorios')]);
        DB::table('productos')->where('codigo', 'TAB-10')->update(['cubso_id' => DB::table('cubso')->where('codigo', '43211507-00102')->value('id')]);

        $ups = $cubso('39121011-00005', 'Sistema de alimentación ininterrumpida (UPS)');
        $lector = $cubso('46171619-00008', 'Lector biométrico de control de acceso');
        $cerradura = $cubso('46171501-00003', 'Cerradura electromagnética');
        $servidor = (int) DB::table('cubso')->where('codigo', '43211501-00019')->value('id');

        // código, descripción, familia, marca, modelo, código del Estado, precio, margen, días desde que rige
        $nuevos = [
            ['SRV-NAS', 'Almacenamiento en red de 4 bahías', $sub('Cómputo', 'Servidores'), 'Nórdica', 'NS-4', $servidor, '3240.00', '24', 60],
            ['SRV-TOR', 'Servidor torre para sucursal', $sub('Cómputo', 'Servidores'), 'Nórdica', 'ST-110', $servidor, '7650.00', '20', 20],
            ['UPS-3K', 'UPS en línea de 3 kVA con baterías internas', $sub('Energía', 'UPS y estabilizadores'), 'Voltek', 'VK-OL3K', $ups, '4380.00', '24', 35],
            ['EST-5K', 'Estabilizador de tensión de 5 kVA', $sub('Energía', 'UPS y estabilizadores'), 'Voltek', 'VK-EST5', null, '1260.00', '26', 50],
            ['TAB-D12', 'Tablero de distribución empotrable de 12 polos', $tableros, 'Voltek', 'VK-TD12', null, null, null, 0],
            ['LEC-BIO', 'Lector biométrico de huella y rostro', $lectores, 'Accesa', 'AX-F2', $lector, '1180.00', '27', 25],
            ['CTRL-4P', 'Controlador de acceso de 4 puertas', $lectores, 'Accesa', 'AX-C4', $lector, '2890.00', '26', 15],
            ['CER-EM600', 'Cerradura electromagnética de 600 lb', $cerraduras, 'Accesa', 'AX-EM600', $cerradura, '340.00', '30', 40],
            ['PAR-TECHO6', 'Parlante de techo de 6" (modelo anterior)', $parlantes, 'Sonora', 'SN-CT6', null, '185.00', '30', 400],
        ];
        $precios = app(PreciosCatalogoService::class);
        foreach ($nuevos as [$codigo, $desc, $familia, $marca, $modelo, $cub, $precio, $margen, $dias]) {
            if (DB::table('productos')->where('codigo', $codigo)->exists()) {
                continue;
            }
            $p = $precios->crear(['codigo' => $codigo, 'descripcion' => $desc, 'unidad_medida_id' => 1, 'familia_producto_id' => $familia, 'marca' => $marca, 'modelo' => $modelo,
                'cubso_id' => $cub, 'es_servicio' => false, 'requiere_serie' => true], $precio, $precio === null ? null : bcmul($precio, '0.75', 2), $margen);
            if ($precio !== null) {
                $this->fechar($p->id, $dias);
            }
        }
        $precios->descontinuar((int) DB::table('productos')->where('codigo', 'PAR-TECHO6')->value('id'), true);
        $s->desactivar($audio);

        // Las fechas de los precios: los viejos a propósito y el resto actualizado en los últimos 90 días.
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $vigentes = DB::table('productos as p')->join('producto_precios as pp', fn ($j) => $j->on('pp.producto_id', '=', 'p.id')->where('pp.es_vigente', true))
            ->where('p.es_activo', true)->get(['p.id', 'p.codigo', 'pp.precio', 'pp.vigente_desde']);
        foreach ($vigentes as $v) {
            if (isset(self::VIEJOS[$v->codigo])) {
                [$dias, $precio, $margen] = self::VIEJOS[$v->codigo];
                if ($precio !== null && bccomp((string) $v->precio, $precio, 2) !== 0) {
                    $precios->cambiarPrecio((int) $v->id, $precio, bcmul($precio, '0.8', 2), $margen, $hoy->subDays($dias), 'manual');
                } else {
                    $this->fechar((int) $v->id, $dias);
                }
            } elseif (CarbonImmutable::parse($v->vigente_desde)->diffInDays($hoy) > 90) {
                $this->fechar((int) $v->id, 10 + ((int) $v->id * 7) % 75);
            }
        }
    }

    /** MV-200: la línea «Otra», donde nacen las familias de este sembrador antes de repartirse. */
    private static function otra(): int
    {
        return (int) DB::table('lineas_solucion')->where('codigo', 'OTRA')->value('id');
    }

    /** Los ítems de obra que llegaron sin precio (cemento, perno, plancha) llevan uno reciente: así su familia no se llena de avisos. */
    private function preciosDeObra(): void
    {
        $precios = app(PreciosCatalogoService::class);
        foreach (['CEM-BOL' => ['32.50', 38], 'PER-ANC34' => ['8.90', 38], 'PLA-BASE30' => ['46.00', 52]] as $codigo => [$precio, $dias]) {
            $id = DB::table('productos')->where('codigo', $codigo)->value('id');
            if ($id !== null && ! DB::table('producto_precios')->where('producto_id', $id)->exists()) {
                $precios->cambiarPrecio((int) $id, $precio, bcmul($precio, '0.8', 2), '25.00', CarbonImmutable::parse(Calendario::hoy())->subDays($dias));
            }
        }
    }

    /** Pone el precio vigente de un ítem desde hace `$dias` días; el anterior, si lo hay, se cierra el día antes. */
    private function fechar(int $productoId, int $dias): void
    {
        $desde = CarbonImmutable::parse(Calendario::hoy())->subDays($dias);
        DB::table('producto_precios')->where('producto_id', $productoId)->where('es_vigente', true)->update(['vigente_desde' => $desde->toDateString()]);
        $anterior = DB::table('producto_precios')->where('producto_id', $productoId)->where('es_vigente', false)->orderByDesc('vigente_desde')->first();
        if ($anterior !== null && $anterior->vigente_desde < $desde->toDateString()) {
            DB::table('producto_precios')->where('id', $anterior->id)->update(['vigente_hasta' => $desde->subDay()->toDateString()]);
        }
    }
}
