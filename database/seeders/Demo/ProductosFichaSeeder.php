<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Catalogo\Services\FichaProductoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 25.8 (MV-229): la ficha única de los productos de la demo, con su foto (dibujos, no fotos reales) y su ficha
 * técnica. Idempotente: solo llena lo que está vacío.
 */
final class ProductosFichaSeeder extends Seeder
{
    private const array DIBUJOS = [
        'domo' => '<path d="M40 70h120v18H40z" fill="#CBD5E1"/><path d="M52 88a48 48 0 0 0 96 0z" fill="#334155"/><circle cx="100" cy="104" r="15" fill="#0F172A"/><circle cx="100" cy="104" r="7" fill="#38BDF8"/>',
        'bullet' => '<path d="M140 60v60h16V60z" fill="#94A3B8"/><rect x="40" y="76" width="106" height="40" rx="18" fill="#E2E8F0"/><circle cx="54" cy="96" r="17" fill="#1E293B"/><circle cx="54" cy="96" r="8" fill="#38BDF8"/>',
        'ptz' => '<path d="M76 40h48v22H76z" fill="#94A3B8"/><path d="M62 62h76v44H62z" fill="#E2E8F0"/><circle cx="100" cy="118" r="36" fill="#334155"/><circle cx="100" cy="122" r="15" fill="#0F172A"/><circle cx="100" cy="122" r="7" fill="#38BDF8"/>',
        'rack' => '<rect x="28" y="72" width="144" height="56" rx="6" fill="#334155"/><g fill="#0F172A"><rect x="38" y="84" width="26" height="32" rx="2"/><rect x="68" y="84" width="26" height="32" rx="2"/><rect x="98" y="84" width="26" height="32" rx="2"/></g><circle cx="146" cy="92" r="4" fill="#34D399"/><circle cx="146" cy="108" r="4" fill="#38BDF8"/>',
        'switch' => '<rect x="22" y="80" width="156" height="42" rx="6" fill="#475569"/><g fill="#0F172A"><rect x="32" y="90" width="12" height="10"/><rect x="48" y="90" width="12" height="10"/><rect x="64" y="90" width="12" height="10"/><rect x="80" y="90" width="12" height="10"/><rect x="96" y="90" width="12" height="10"/><rect x="112" y="90" width="12" height="10"/><rect x="32" y="104" width="12" height="10"/><rect x="48" y="104" width="12" height="10"/><rect x="64" y="104" width="12" height="10"/><rect x="80" y="104" width="12" height="10"/><rect x="96" y="104" width="12" height="10"/><rect x="112" y="104" width="12" height="10"/></g><circle cx="150" cy="101" r="4" fill="#34D399"/><circle cx="164" cy="101" r="4" fill="#FBBF24"/>',
        'ups' => '<rect x="62" y="34" width="76" height="132" rx="8" fill="#334155"/><rect x="76" y="50" width="48" height="28" rx="3" fill="#38BDF8"/><g stroke="#64748B" stroke-width="4"><path d="M76 110h48M76 122h48M76 134h48"/></g>',
        'cable' => '<circle cx="100" cy="100" r="62" fill="#2563EB"/><circle cx="100" cy="100" r="44" fill="none" stroke="#93C5FD" stroke-width="5"/><circle cx="100" cy="100" r="54" fill="none" stroke="#1D4ED8" stroke-width="4"/><circle cx="100" cy="100" r="26" fill="#EFF6FF"/>',
        'poste' => '<path d="M94 30h12v124H94z" fill="#94A3B8"/><path d="M106 44h44v8h-44z" fill="#94A3B8"/><rect x="140" y="52" width="22" height="12" rx="5" fill="#334155"/><path d="M70 154h60v14H70z" fill="#78716C"/>',
    ];

    /** código => [dibujo o null, ficha técnica] */
    private const array FICHAS = [
        'CAM-D4M' => ['domo', "Resolución: 4 MP (2560 × 1440)\nLente: 2.8 mm, 103°\nInfrarrojo: 30 m\nProtección: IP67, IK10\nAlimentación: PoE (802.3af), 6.5 W"],
        'CAM-B8M' => ['bullet', "Resolución: 8 MP (3840 × 2160)\nInfrarrojo: 60 m\nProtección: IP67, IK10\nAlimentación: PoE (802.3af), 9 W"],
        'CAM-PTZ4K' => ['ptz', "Resolución: 4K\nZoom óptico: 30x\nInfrarrojo: 200 m\nGiro: 360° continuo\nAlimentación: Hi-PoE, 50 W"],
        'NVR-16' => ['rack', "Canales: 16 IP\nDiscos: 4 SATA, hasta 10 TB cada uno\nSalida: HDMI 4K y VGA\nEntrada de red: 256 Mbps"],
        'NVR-32' => ['rack', "Canales: 32 IP\nDiscos: 8 SATA, RAID 0/1/5/10\nEntrada de red: 384 Mbps"],
        'SW-24P' => ['switch', "Puertos: 24 gigabit PoE+ y 4 SFP\nPotencia PoE: 370 W\nCapa: 2 administrable\nMontaje: rack de 19 pulgadas, 1 RU"],
        'SW-48P' => ['switch', "Puertos: 48 gigabit PoE+ y 4 SFP+\nPotencia PoE: 740 W\nMontaje: rack de 19 pulgadas, 1 RU"],
        'UPS-3K' => ['ups', "Potencia: 3 kVA / 2.7 kW\nTopología: en línea, doble conversión\nAutonomía: 8 min a media carga\nTensión: 220 V, 60 Hz"],
        'CAB-UTP6' => ['cable', "Categoría: 6, 23 AWG, cobre sólido\nCubierta: LSZH\nLargo: caja de 305 m\nCertificación: TIA-568.2-D"],
        'POS-9M' => ['poste', "Altura: 9 m\nMaterial: acero galvanizado\nBase: plancha de 30 × 30 cm con cuatro pernos de 3/4\""],
        'SRV-R2U' => ['rack', "Formato: 2 RU\nProcesador: 2 de 16 núcleos\nMemoria: 256 GB\nAlmacenamiento: 4 discos de estado sólido de 1.92 TB"],
        'HDD-8T' => [null, "Capacidad: 8 TB\nUso: videovigilancia, 24/7\nInterfaz: SATA 6 Gb/s"],
        'SV-MPREV' => [null, "Incluye: limpieza de lentes y carcasas, ajuste de conectores, revisión de grabación y un informe con fotos.\nNo incluye: repuestos."],
    ];

    public function run(): void
    {
        $s = app(FichaProductoService::class);

        foreach (self::FICHAS as $codigo => [$dibujo, $texto]) {
            $p = DB::table('productos')->where('codigo', $codigo)->first(['id', 'ficha_tecnica', 'foto_ruta']);

            if ($p === null) {
                continue;
            }

            if ($p->ficha_tecnica === null) {
                DB::table('productos')->where('id', $p->id)->update(['ficha_tecnica' => $texto]);
            }

            if ($dibujo !== null && $p->foto_ruta === null) {
                $s->guardarArchivo((int) $p->id, 'foto_ruta', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="400" height="400"><rect width="200" height="200" fill="#ECFEFF"/>'.self::DIBUJOS[$dibujo].'</svg>', 'svg');
            }
        }
    }
}
