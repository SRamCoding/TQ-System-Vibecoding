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
 * Observación 23.4 (MV-203): Almacén › Herramientas. Completa la demo: algunas con foto (dibujos de la demo), una de
 * categoría sin ícono (Manuales), dos atrasadas, calibraciones vencida y por vencer, una en el almacén de obra y una de baja.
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

    /** Observación 23.4: los dibujos que hacen de foto en la demo (los del lienzo Herramientas.dc.html). */
    private const array FOTOS = [
        'taladro' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180"><rect width="240" height="180" fill="#E3EEF2"/><ellipse cx="120" cy="150" rx="78" ry="8" fill="#C9DAE0"/><rect x="64" y="52" width="104" height="40" rx="14" fill="#0E7490"/><rect x="168" y="62" width="22" height="20" rx="4" fill="#334155"/><rect x="190" y="69" width="26" height="6" rx="2" fill="#94A3B8"/><path d="M92 92 L84 140 H118 L116 92 Z" fill="#0F172A"/><rect x="78" y="134" width="46" height="16" rx="5" fill="#334155"/><circle cx="92" cy="72" r="6" fill="#67E8F9"/></svg>',
        'fusion' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180"><rect width="240" height="180" fill="#E8ECF4"/><ellipse cx="120" cy="152" rx="84" ry="8" fill="#CBD3E1"/><rect x="50" y="70" width="140" height="76" rx="12" fill="#F8FAFC" stroke="#334155" stroke-width="3"/><rect x="62" y="30" width="60" height="44" rx="6" fill="#1E293B"/><rect x="68" y="36" width="48" height="32" rx="3" fill="#38BDF8"/><path d="M74 52 h36" stroke="#E0F2FE" stroke-width="2"/><rect x="134" y="88" width="44" height="12" rx="3" fill="#F59E0B"/><rect x="62" y="88" width="44" height="12" rx="3" fill="#F59E0B"/><path d="M30 94 H62 M178 94 H212" stroke="#F59E0B" stroke-width="2"/><circle cx="150" cy="124" r="7" fill="#0E7490"/><circle cx="170" cy="124" r="7" fill="#334155"/></svg>',
        'escalera' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180"><rect width="240" height="180" fill="#EEF0E6"/><ellipse cx="120" cy="164" rx="60" ry="6" fill="#D6D9C8"/><path d="M96 14 L84 164 M144 14 L156 164" stroke="#94A3B8" stroke-width="8" stroke-linecap="round"/><path d="M94 36 H146 M92 62 H148 M90 88 H150 M88 114 H152 M86 140 H154" stroke="#CBD5E1" stroke-width="6" stroke-linecap="round"/><rect x="80" y="158" width="14" height="8" rx="2" fill="#F97316"/><rect x="146" y="158" width="14" height="8" rx="2" fill="#F97316"/></svg>',
        'probador' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180"><rect width="240" height="180" fill="#F1ECE6"/><ellipse cx="120" cy="158" rx="56" ry="7" fill="#DCD3C9"/><rect x="80" y="22" width="80" height="132" rx="14" fill="#FBBF24"/><rect x="88" y="30" width="64" height="116" rx="9" fill="#1E293B"/><rect x="96" y="40" width="48" height="40" rx="4" fill="#86EFAC"/><path d="M102 64 l8 -10 l8 6 l10 -14 l8 8" stroke="#166534" stroke-width="2.5" fill="none"/><circle cx="120" cy="108" r="14" fill="#334155" stroke="#64748B" stroke-width="3"/><circle cx="100" cy="134" r="4" fill="#DC2626"/><circle cx="140" cy="134" r="4" fill="#0F172A"/></svg>',
    ];

    public function run(): void
    {
        $this->categorias();

        if (Herramienta::query()->exists()) {
            // La fusionadora de la demo pasa a Fibra óptica, que antes no existía.
            Herramienta::query()->where('nombre', 'Fusionadora de fibra')->update(['categoria_id' => $this->categoria('FIBRA_OPTICA')]);
            $this->completar();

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

        $this->completar();
    }

    /**
     * Observación 23.4 (MV-203): las que faltan para ver la portada completa, las fechas relativas a hoy (dos atrasadas,
     * las demás a tiempo), las calibraciones, la de baja y las fotos. Idempotente: busca por nombre.
     */
    private function completar(): void
    {
        $s = app(HerramientasService::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $gente = DB::table('colaboradores')->where('es_activo', true)->orderBy('id')->pluck('id')->all();
        $deObra = DB::table('almacenes')->where('tipo', 'obra')->whereNotNull('proyecto_id')->orderBy('id')->pluck('proyecto_id')->all();

        $nuevas = [
            // nombre, categoría, marca, serie, a qué proyecto con almacén de obra (índice) o null, días fuera, días para volver
            ['Ponchadora RJ45', 'MANUALES', 'Klein Tools VDV226', null, null, 0, 0],
            ['OTDR', 'FIBRA_OPTICA', 'EXFO MaxTester 715D', 'EXF-40218', null, 0, 0],
            ['Probador de cámaras IP', 'MEDICION_Y_PRUEBA', 'Hikvision DS-MP2', 'HKV-3381', null, 0, 0],
            ['Rotomartillo SDS Plus', 'ELECTRICAS', 'DeWalt D25133', 'DWT-77810', 0, -6, 8],
            ['Juego de destornilladores aislados', 'MANUALES', 'Wera Kraftform', null, 1, -12, 10],
            ['Generador eléctrico 3 kW', 'ELECTRICAS', 'Honda EU30is', 'HND-5521', null, 0, 0],
        ];

        foreach ($nuevas as $i => [$nombre, $tipo, $marca, $serie, $obra, $salio, $vuelve]) {
            if (Herramienta::query()->where('nombre', $nombre)->exists()) {
                continue;
            }

            $h = $s->registrar($nombre, $this->categoria($tipo), $marca, $serie);

            if ($obra !== null && isset($deObra[$obra]) && $gente !== []) {
                $s->enviarAObra($h->id, (int) $deObra[$obra], (int) $gente[($i + 3) % count($gente)], $hoy->addDays($salio), $hoy->addDays($vuelve), null, 'Para la obra');
            }
        }

        // La de baja (sin operación propia todavía: se marca aquí).
        Herramienta::query()->where('nombre', 'Generador eléctrico 3 kW')->where('estado', 'en_almacen')
            ->update(['estado' => 'baja', 'almacen_id' => null, 'baja_el' => $hoy->subDays(13)->toDateString()]);

        // Las que están en obra, con fechas relativas a hoy: solo la camioneta y la certificadora quedan atrasadas.
        $fechas = ['Taladro percutor' => [-9, 5], 'Escalera telescópica 6 m' => [-3, 11], 'Camioneta 4x4' => [-25, -4], 'Telurómetro' => [-8, 6],
            'Multímetro de pinza' => [-5, 9], 'Certificadora de cableado' => [-15, -2], 'Rotomartillo SDS Plus' => [-6, 8], 'Juego de destornilladores aislados' => [-12, 10]];
        foreach ($fechas as $nombre => [$salio, $vuelve]) {
            $h = Herramienta::query()->where('nombre', $nombre)->where('estado', 'en_obra')->first();
            if ($h === null) {
                continue;
            }
            $h->update(['salio' => $hoy->addDays($salio)->toDateString(), 'debe_volver' => $hoy->addDays($vuelve)->toDateString()]);
            DB::table('herramienta_movimientos')->where('herramienta_id', $h->id)->where('tipo', 'salida')->orderByDesc('id')->limit(1)
                ->update(['fecha' => $hoy->addDays($salio)->toDateString(), 'debe_volver' => $hoy->addDays($vuelve)->toDateString()]);
        }

        // Calibración o inspección: una vencida, dos por vencer y una lejos (sin aviso).
        $calibracion = ['Fusionadora de fibra' => -4, 'Multímetro de pinza' => 10, 'Arnés y línea de vida' => 20, 'Telurómetro' => 120, 'OTDR' => 200];
        foreach ($calibracion as $nombre => $dias) {
            Herramienta::query()->where('nombre', $nombre)->whereNull('calibracion_vence')->update(['calibracion_vence' => $hoy->addDays($dias)->toDateString()]);
        }

        // Las fotos de la demo (dibujos, no fotos reales).
        $fotos = ['Taladro percutor' => 'taladro', 'Fusionadora de fibra' => 'fusion', 'Escalera telescópica 6 m' => 'escalera', 'Probador de cámaras IP' => 'probador', 'Rotomartillo SDS Plus' => 'taladro'];
        foreach ($fotos as $nombre => $dibujo) {
            $h = Herramienta::query()->where('nombre', $nombre)->whereNull('foto_ruta')->first();
            if ($h !== null) {
                $s->cambiarFoto($h->id, self::FOTOS[$dibujo], 'svg');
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
