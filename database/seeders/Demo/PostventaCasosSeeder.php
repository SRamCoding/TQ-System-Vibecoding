<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Postventa\Services\ServicioService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 10.4 (ficha t6-postventa, MV-111): que se vea cada caso de la postventa. Visitas en garantía cargadas a tres
 * proyectos (la clínica pierde margen), planes de mantenimiento (uno vencido) con un informe hecho y su ticket de
 * hallazgo, el día de un técnico, la camioneta como almacén, un portal de cliente, encuestas (una con nota baja), un RMA
 * en curso con equipo de respaldo prestado, dos equipos que fallan una y otra vez y tickets con su solución y la
 * sugerencia de la IA ya puesta. Idempotente.
 */
final class PostventaCasosSeeder extends Seeder
{
    private const string RIOS = 'Jorge Ríos';

    private const string CHAVEZ = 'Técnico Julio Chávez';

    public function run(): void
    {
        if (DB::table('plantillas_chequeo')->exists() || ! DB::table('series')->where('serie', 'CAM-24A-0153')->exists()) {
            return;
        }

        try {
            DB::transaction(fn () => $this->sembrar());
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    private function en(string $momento, callable $paso): mixed
    {
        $m = CarbonImmutable::parse($momento, 'America/Lima');
        Carbon::setTestNow($m);
        CarbonImmutable::setTestNow($m);

        return $paso();
    }

    private function sembrar(): void
    {
        $dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();
        auth()->setUser($dev);
        $campo = app(CampoService::class);
        $pv = app(PostventaService::class);
        $sv = app(ServicioService::class);
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $serie = fn (string $s): object => DB::table('series')->where('serie', $s)->first();
        $proy = fn (string $c): int => (int) DB::table('proyectos')->where('codigo', $c)->value('id');
        $cuenta = fn (string $razon): int => (int) DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('p.razon_social', $razon)->value('c.id');
        $firma = $this->firma();

        // ── Plantillas de chequeo ────────────────────────────────────────────────────────────────────────────────
        $cctv = $campo->guardarPlantilla(null, 'CCTV (cámaras y grabación)', ['Limpieza de lentes y carcasas', 'Revisión de grabación de 30 días', 'Firmware de cámaras', 'Visión nocturna (IR)', 'Fuentes PoE y UPS', 'Ajuste de encuadres']);
        $red = $campo->guardarPlantilla(null, 'Red de datos (racks)', ['Limpieza y orden de racks', 'Temperatura del cuarto de datos', 'Estado de switches y puertos', 'Respaldo de configuración', 'Prueba de UPS']);
        $campo->guardarPlantilla(null, 'Correctivo de cámara', ['Revisar alimentación PoE', 'Revisar IR y sensor', 'Probar grabación', 'Cambiar cámara si no responde']);

        // ── La camioneta de soporte (un almacén que se mueve) con conectores ────────────────────────────────────
        $alm = app(AlmacenService::class);
        $camioneta = (int) DB::table('almacenes')->insertGetId(['codigo' => 'ALM-MOV-01', 'nombre' => 'Camioneta de soporte', 'tipo' => 'movil', 'created_at' => now(), 'updated_at' => now()]);
        $prod = fn (string $c): int => (int) DB::table('productos')->where('codigo', $c)->value('id');
        $alm->transferir($alm->central(), $camioneta, $prod('CAM-D4M'), '1', 'T001-00510', ['CAM-24A-0091'], $hoy->subDays(3));
        $alm->transferir($alm->central(), $camioneta, $prod('CAB-UTP6'), '1', 'T001-00510', [], $hoy->subDays(3));

        // Equipos de respaldo: dos cámaras del almacén.
        DB::table('series')->whereIn('serie', ['CAM-24A-0160', 'CAM-24A-0161'])->update(['es_respaldo' => true]);

        // ── Soluciones anteriores y fallas repetidas: la cámara CAM-24A-0153 de la plaza (4 fallas) ─────────────
        $plaza = $cuenta('Municipalidad Provincial de Valle Norte');
        $historia = [
            ['2026-06-18 08:10', 'CAM-24A-0153', 'Imagen intermitente en la noche.', 'Se cambió la fuente PoE del poste.', 5, 'Muy rápido, gracias.'],
            ['2026-08-05 10:30', 'CAM-24A-0153', 'Se apaga por las noches.', 'Fuente PoE del poste dañada por humedad: cambiada y sellada.', 4, null],
            ['2026-10-02 09:00', 'CAM-24A-0153', 'Sin video desde la madrugada.', 'Conector RJ45 sulfatado: rehecho.', 2, 'Tuvimos que llamar dos veces para saber la hora.'],
            ['2026-07-11 15:20', 'CAM-24A-0154', 'La imagen sale negra de noche.', 'Sensor IR dañado: se cambió la cámara.', 5, null],
            ['2026-09-21 11:00', 'CAM-24A-0107', 'No graba de noche.', 'Se cambió la fuente PoE del poste.', 4, 'Bien, pero llegaron tarde.'],
        ];

        foreach ($historia as [$cuando, $s, $reclamo, $solucion, $nota, $comentario]) {
            $t = $this->en($cuando, fn () => $pv->abrir($plaza, $s, '', $reclamo, 'alta', $dev->id, CarbonImmutable::parse($cuando, 'America/Lima')));
            $v = $this->en(CarbonImmutable::parse($cuando)->addHours(3)->format('Y-m-d H:i'), fn () => $campo->programar($t, CarbonImmutable::parse($cuando, 'America/Lima')->addHours(3), self::RIOS, null));
            $this->en(CarbonImmutable::parse($cuando)->addHours(6)->format('Y-m-d H:i'), fn () => $campo->cerrar($v, '2.5', '25.00', $solucion, true, $solucion));
            $sv->responderEncuesta((string) DB::table('tickets_postventa')->where('id', $t)->value('encuesta_token'), $nota, $comentario);
        }

        // El NVR de la clínica: tres fallas en seis meses (se decide «cambiar equipo»).
        $clinica = $cuenta('Clínica del Norte S.A.C.');

        foreach ([['2026-07-02 09:00', 'Se reinicia solo.', 'Se actualizó el firmware.'], ['2026-09-14 16:00', 'Pierde la grabación del fin de semana.', 'Disco 2 con sectores dañados: cambiado.'], ['2026-11-08 08:30', 'Se reinicia solo otra vez.', 'Fuente interna recalentada: se limpió; recomendar cambio.']] as [$cuando, $reclamo, $sol]) {
            $t = $this->en($cuando, fn () => $pv->abrir($clinica, 'NV32R4410221180', '', $reclamo, 'media', $dev->id, CarbonImmutable::parse($cuando, 'America/Lima')));
            $v = $this->en(CarbonImmutable::parse($cuando)->addHours(20)->format('Y-m-d H:i'), fn () => $campo->programar($t, CarbonImmutable::parse($cuando, 'America/Lima')->addHours(20), self::CHAVEZ, null));
            // Visitas largas: la clínica pierde margen con la postventa.
            $this->en(CarbonImmutable::parse($cuando)->addHours(26)->format('Y-m-d H:i'), fn () => $campo->cerrar($v, '9', '80.00', $sol, true, $sol));
            $sv->responderEncuesta((string) DB::table('tickets_postventa')->where('id', $t)->value('encuesta_token'), 4, null);
        }

        // Hospital y Gobierno Regional: visitas en garantía más chicas.
        foreach ([['Hospital Regional de Valle Norte', 'PRY-2025-0003', 'SW48K9930190917', '2026-10-20 10:00', 'Puertos del switch de emergencia caen.', 'Se cambió el módulo SFP.', '6'],
            ['Gobierno Regional de Valle Norte', 'PRY-2026-0001', null, '2026-11-12 09:00', 'El enlace del tercer piso se corta.', 'Se reorientó la antena y se rehízo el conector.', '4']] as [$razon, $codigo, $s, $cuando, $reclamo, $sol, $horas]) {
            $t = $this->en($cuando, fn () => $pv->abrir($cuenta($razon), $s, 'Enlace inalámbrico del tercer piso', $reclamo, 'media', $dev->id, CarbonImmutable::parse($cuando, 'America/Lima')));
            DB::table('tickets_postventa')->where('id', $t)->update(['proyecto_id' => $proy($codigo), 'garantia' => 'vigente', 'estado' => 'abierto']);
            $v = $this->en(CarbonImmutable::parse($cuando)->addHours(5)->format('Y-m-d H:i'), fn () => $campo->programar($t, CarbonImmutable::parse($cuando, 'America/Lima')->addHours(5), self::CHAVEZ, null));
            $this->en(CarbonImmutable::parse($cuando)->addHours(10)->format('Y-m-d H:i'), fn () => $campo->cerrar($v, $horas, '40.00', $sol, true, $sol));
            $sv->responderEncuesta((string) DB::table('tickets_postventa')->where('id', $t)->value('encuesta_token'), 5, 'Muy buena atención.');
        }

        // ── Planes de mantenimiento: la municipalidad (incluido, con su informe), el hotel (por visita) y la clínica (vencido)
        $pm = $this->en('2026-09-02 08:00', fn () => $campo->crearPlan($plaza, $proy('PRY-2026-0003'), '48 cámaras · centro de monitoreo', 3, 'incluido', null, $cctv, 'Plaza de Armas y centro de monitoreo', self::RIOS, CarbonImmutable::parse('2026-09-02')));
        $vp = (int) DB::table('visitas_tecnicas')->where('plan_id', $pm)->value('id');
        $this->en('2026-09-02 12:30', function () use ($campo, $vp, $firma): void {
            foreach ([0, 1, 2, 4, 5] as $i) {
                $campo->chequear($vp, $i, true);
            }

            $campo->chequear($vp, 3, false, 'Cámara P-17 sin visión nocturna');
            $campo->firmar($vp, $firma, 'Ing. Rosa Quispe · Gerencia de Seguridad Ciudadana');
            $campo->cerrar($vp, '6', '30.00', 'Cámara P-17 sin visión nocturna: se abre ticket.', false, null, true);
        });
        $this->en('2026-07-15 10:00', fn () => $campo->crearPlan($cuenta('Hotel Mirador del Valle S.A.C.'), null, '22 cámaras · control de acceso', 6, 'por_visita', '1200.00', $cctv, 'Hotel Mirador del Valle', self::CHAVEZ, $hoy->addDays(44)));
        $this->en('2026-06-01 10:00', fn () => $campo->crearPlan($clinica, $proy('PRY-2025-0002'), 'Red de datos · 3 racks', 6, 'suscripcion', null, $red, 'Clínica del Norte, sótano', self::CHAVEZ, $hoy->subDays(5)));
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        // ── El RMA en curso de la cámara CAM-24A-0153 (el ticket abierto) con su respaldo, y la sugerencia de la IA
        $abierto = (int) DB::table('tickets_postventa')->where('serie_id', $serie('CAM-24A-0153')->id)->whereNotIn('estado', ['resuelto', 'cerrado'])->orderBy('id')->value('id');
        DB::table('tickets_postventa')->where('id', $abierto)->update(['prioridad' => 'alta', 'vence_at' => Calendario::ahora()->addHours(6),
            'sugerencia_ia' => 'Revisa primero el voltaje PoE en el poste: en este modelo, 3 de 5 fallas parecidas fueron la fuente; si el IR sigue sin encender, es el sensor y va al fabricante.']);
        $rma = $sv->enviarRma($abierto, 'Distribuidor del fabricante', 'GR-0099812', $hoy->subDays(7));
        $sv->pasoRma($rma, 'en_reparacion', $hoy->subDays(4));
        $sv->prestarRespaldo($rma, (int) $serie('CAM-24A-0160')->id, $hoy->subDays(7));

        // ── El día de hoy de Jorge Ríos: el preventivo de la municipalidad (en curso), el correctivo y una instalación
        $prev = (int) DB::table('visitas_tecnicas')->where('plan_id', $pm)->where('estado', 'programada')->value('id');
        DB::table('visitas_tecnicas')->where('id', $prev)->update(['estado' => 'en_curso']);
        $campo->chequear($prev, 0, true);
        $campo->programar($abierto, CarbonImmutable::parse(Calendario::hoy().' 14:00', 'America/Lima'), self::RIOS, 'Plaza de Armas, poste P-17');
        DB::table('visitas_tecnicas')->insert(['tipo' => 'instalacion', 'estado' => 'programada', 'fecha' => Calendario::hoy(), 'programada_at' => CarbonImmutable::parse(Calendario::hoy().' 16:30', 'America/Lima'),
            'tecnico' => self::RIOS, 'horas' => 0, 'materiales' => 0, 'lugar' => 'Hotel Mirador del Valle, recepción', 'titulo' => 'Instalación de 2 cámaras',
            'chequeo' => json_encode([['item' => 'Fijar soportes', 'hecho' => false, 'nota' => null], ['item' => 'Configurar en el grabador', 'hecho' => false, 'nota' => null]], JSON_UNESCAPED_UNICODE),
            'en_garantia' => false, 'created_at' => now(), 'updated_at' => now()]);

        // Lo que se decidió sobre el NVR de la clínica, y el portal de la municipalidad.
        $sv->decidirRepetido((int) $serie('NV32R4410221180')->id, 'cambiar');
        $sv->portalDe($plaza);
    }

    /** Una firma dibujada (PNG en data URL) para la demo. */
    private function firma(): string
    {
        $img = imagecreatetruecolor(300, 110);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $tinta = imagecolorallocate($img, 31, 35, 40);
        imagesetthickness($img, 3);
        $x0 = 20;
        $y0 = 70;

        for ($x = 20; $x < 280; $x += 6) {
            $y = (int) (60 + 25 * sin($x / 18) * cos($x / 47));
            imageline($img, $x0, $y0, $x, $y, $tinta);
            [$x0, $y0] = [$x, $y];
        }

        ob_start();
        imagepng($img);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }
}
