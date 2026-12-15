<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Compras\Models\Herramienta;
use App\Modules\Erp\Compras\Services\HerramientasService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * MV-028: las herramientas de la demo, unas en obra (una atrasada), otras en el almacén y una en mantenimiento.
 * Observación 23.5 (MV-204): antes, sus categorías con su ícono de trazo (Manuales sin ícono, para ver ese caso) y
 * Fibra óptica, que no estaba en la lista fija. Idempotente.
 */
final class HerramientasSeeder extends Seeder
{
    private const string TRAZO = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">';

    /** código => [nombre, dibujo del ícono (nulo: sin ícono)] */
    private const array CATEGORIAS = [
        'ELECTRICAS' => ['Eléctricas', '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>'],
        'TRABAJO_EN_ALTURA' => ['Trabajo en altura', '<path d="M8 3v18M16 3v18M8 7h8M8 12h8M8 17h8"/>'],
        'VEHICULOS' => ['Vehículos', '<path d="M3 16V8a1 1 0 0 1 1-1h10v9M14 10h4l3 3v3h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>'],
        'MEDICION_Y_PRUEBA' => ['Medición y prueba', '<path d="M4 17a8 8 0 1 1 16 0"/><path d="m12 17 4-5"/><circle cx="12" cy="17" r="1.5"/>'],
        'MANUALES' => ['Manuales', null],
        'FIBRA_OPTICA' => ['Fibra óptica', '<path d="M3 8c4 0 4 4 9 4s5-4 9-4"/><path d="M3 14c4 0 4 4 9 4s5-4 9-4"/><circle cx="21" cy="8" r="1.2"/><circle cx="21" cy="14" r="1.2"/>'],
    ];

    public function run(): void
    {
        $this->categorias();

        if (Herramienta::query()->exists()) {
            // La fusionadora de la demo pasa a Fibra óptica, que antes no existía.
            Herramienta::query()->where('nombre', 'Fusionadora de fibra')->update(['categoria_id' => $this->categoria('FIBRA_OPTICA')]);

            return;
        }

        $s = app(HerramientasService::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $proyectos = DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('e.codigo', 'en_ejecucion')->orderBy('p.id')->pluck('p.id')->all();
        $gente = DB::table('colaboradores')->where('es_activo', true)->orderBy('id')->pluck('id')->all();

        $lista = [
            ['Taladro percutor', 'ELECTRICAS', 'Bosch GSB 18V-50', 'BSH-22871', 0, -20, 10],
            ['Escalera telescópica 6 m', 'TRABAJO_EN_ALTURA', 'Werner D1520', null, 1, -12, 18],
            ['Camioneta 4x4', 'VEHICULOS', 'Toyota Hilux 2023', 'BXQ-482', 0, -30, -3],
            ['Telurómetro', 'MEDICION_Y_PRUEBA', 'Fluke 1625-2', 'FLK-77120', 2, -8, 6],
            ['Multímetro de pinza', 'MEDICION_Y_PRUEBA', 'Fluke 376 FC', 'FLK-55410', 3, -5, 9],
            ['Certificadora de cableado', 'MEDICION_Y_PRUEBA', 'Fluke DSX-5000', 'FLK-90233', 1, -15, -2],
            ['Arnés y línea de vida', 'TRABAJO_EN_ALTURA', 'MSA V-Form', null, null, 0, 0],
            ['Amoladora angular', 'ELECTRICAS', 'Makita GA4530', 'MKT-30112', null, 0, 0],
            ['Escalera tijera 2,4 m', 'TRABAJO_EN_ALTURA', 'Little Giant', null, null, 0, 0],
            ['Fusionadora de fibra', 'FIBRA_OPTICA', 'Fujikura 90S', 'FJK-11872', 'mantenimiento', -40, 0],
        ];

        foreach ($lista as $i => [$nombre, $tipo, $marca, $serie, $donde, $salio, $vuelve]) {
            $h = $s->registrar($nombre, $this->categoria($tipo), $marca, $serie);

            if (is_int($donde) && isset($proyectos[$donde % max(count($proyectos), 1)]) && $gente !== []) {
                $s->enviarAObra($h->id, $proyectos[$donde % count($proyectos)], $gente[$i % count($gente)], $hoy->addDays($salio), $hoy->addDays($vuelve), null, 'Para la obra');
            } elseif ($donde === 'mantenimiento' && $proyectos !== [] && $gente !== []) {
                $s->enviarAObra($h->id, $proyectos[0], $gente[0], $hoy->addDays($salio), $hoy->addDays($salio + 20), null);
                $s->devolver($h->id, $hoy->addDays(-3), true, null, 'Calibración del arco');
            }
        }
    }

    /** Crea las que falten y pone el ícono de la demo a las que no tienen (no pisa uno subido a mano). */
    private function categorias(): void
    {
        foreach (self::CATEGORIAS as $codigo => [$nombre, $dibujo]) {
            $fila = DB::table('categorias_herramienta')->where('codigo', $codigo)->first(['id', 'icono_svg']);
            $svg = $dibujo === null ? null : self::TRAZO.$dibujo.'</svg>';

            if ($fila === null) {
                DB::table('categorias_herramienta')->insert(['codigo' => $codigo, 'nombre' => $nombre, 'es_activa' => true, 'icono_svg' => $svg,
                    'icono_archivo' => $svg === null ? null : mb_strtolower($codigo).'.svg', 'icono_subido_en' => $svg === null ? null : now(), 'created_at' => now(), 'updated_at' => now()]);
            } elseif ($fila->icono_svg === null && $svg !== null) {
                DB::table('categorias_herramienta')->where('id', $fila->id)->update(['icono_svg' => $svg, 'icono_archivo' => mb_strtolower($codigo).'.svg', 'icono_subido_en' => now()]);
            }
        }
    }

    private function categoria(string $codigo): int
    {
        return (int) DB::table('categorias_herramienta')->where('codigo', $codigo)->value('id');
    }
}
