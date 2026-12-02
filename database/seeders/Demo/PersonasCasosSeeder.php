<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Oportunidades\Services\DatosOportunidad;
use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Erp\Personal\Services\PersonalClaveService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Erp\Presupuestos\Models\Insumo;
use App\Modules\Erp\Presupuestos\Models\PartidaDePresupuesto;
use App\Modules\Erp\Presupuestos\Models\Presupuesto;
use App\Modules\Erp\Presupuestos\Services\ArmadoPresupuestoService;
use App\Modules\Erp\Presupuestos\Services\DatosInsumo;
use App\Modules\Erp\Presupuestos\Services\DatosLineaApu;
use App\Modules\Erp\Presupuestos\Services\DatosPresupuesto;
use App\Modules\Erp\Presupuestos\Services\InsumosService;
use App\Modules\Erp\Proyectos\Services\DatosProyecto;
use App\Modules\Erp\Proyectos\Services\ProyectosService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Observación 11.4 (t7-personas, MV-116): los casos de Personas.
 * - Los insumos de mano de obra con su categoría (MO-TEC → Técnico, MO-AYU → Ayudante) y «Trabajos en altura» como
 *   certificación que pide la categoría Técnico; la habilitación de todos se recalcula.
 * - PRY-2026-0004, Colegio Los Andes del Norte, en preparación, arranca el 04/01/2027 con 2,652 h de técnicos y 672 h de
 *   ayudantes en su presupuesto: abre brecha de técnicos en enero y febrero.
 * - MV-117: PRY-2026-0005, control de acceso del Hotel Mirador del Valle, arranca el 01/02/2027 con 600 h de
 *   especialistas: la tarjeta «1 especialista» sin vacante. Elmer (la vacante cubierta) queda sin inducción.
 * - Milagros se libera de la Red de datos el 29/01/2027.
 * - OP-2026-0013 (CCTV perimetral, propuesta enviada, 50 %) con horas de mano de obra: demanda «probable».
 * - Vacante de 2 técnicos para la Red de datos, abierta, con Raúl contratado, Diego entrevistado, Iván postulante y Óscar
 *   descartado; la de ayudante, cubierta por Elmer (sin inducción).
 * - Raúl (contratado el 01/12) sin inducción ni «Trabajos en altura»: habilitación incompleta, no se le puede tarear.
 * - LIC-2026-0006 presenta el 09/12 con Julio y Marco como personal clave: el «Trabajos en altura» de Julio vence antes.
 * Idempotente: cada caso se arma solo si falta.
 */
final class PersonasCasosSeeder extends Seeder
{
    public function run(): void
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $dev = User::query()->where('es_sistema', false)->orderBy('id')->firstOrFail();
        auth()->setUser($dev);
        $id = fn (string $nombre): int => (int) DB::table('colaboradores')->where('nombres', 'like', $nombre.'%')->value('id');
        $personas = app(PersonasService::class);

        // Categorías de los insumos de mano de obra y certificaciones que pide cada categoría.
        DB::table('insumos')->where('codigo', 'MO-TEC')->update(['categoria_costo_hora_id' => DB::table('categorias_personal')->where('codigo', 'TEC')->value('id')]);
        DB::table('insumos')->where('codigo', 'MO-AYU')->update(['categoria_costo_hora_id' => DB::table('categorias_personal')->where('codigo', 'AYU')->value('id')]);
        DB::table('categorias_personal')->where('codigo', 'TEC')->whereNull('certificaciones')->update(['certificaciones' => json_encode(['Trabajos en altura'], JSON_UNESCAPED_UNICODE)]);

        // Milagros tenía la fecha escrita sin documentos: se le ponen los suyos para que siga habilitada.
        $milagros = $id('Milagros');

        if ($milagros > 0 && ! DB::table('colaborador_documentos')->where('colaborador_id', $milagros)->exists()) {
            foreach ([['sctr', 'SCTR salud y pensión', '2027-05-31'], ['emo', 'Examen médico ocupacional anual', '2027-07-20'], ['induccion', 'Inducción de seguridad en obra', null],
                ['certificacion', 'Certificación en cableado estructurado', '2028-06-30']] as [$tipo, $nombre, $vence]) {
                DB::table('colaborador_documentos')->insert(['colaborador_id' => $milagros, 'tipo' => $tipo, 'nombre' => $nombre, 'emisor' => null, 'vence' => $vence, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        foreach (DB::table('colaboradores')->pluck('id') as $c) {
            $personas->recalcularHabilitacion((int) $c);
        }

        // Raúl no tiene habilitación completa: sus líneas de las semanas abiertas no debieron rellenarse.
        DB::table('tareo_lineas')->where('colaborador_id', $id('Raúl'))->whereIn('tareo_id', DB::table('tareos')->where('estado', 'abierto')->pluck('id'))->delete();

        // Milagros se libera de la Red de datos a fin de enero.
        DB::table('asignaciones')->where('colaborador_id', $milagros)->where('proyecto_id', DB::table('proyectos')->where('codigo', 'PRY-2026-0001')->value('id'))->whereNull('hasta')->update(['hasta' => '2027-01-29']);

        $this->proyectoNuevo($dev);
        $this->proyectoDeEspecialistas($dev);
        $this->probable($dev);
        $this->vacantes($hoy, $dev);
        $this->cvs($id);
        $this->licitacion($hoy, $id);
    }

    /** PRY-2026-0004: el colegio, ganado el 27/11, arranca el 04/01/2027 con horas de técnicos y ayudantes en su presupuesto. */
    private function proyectoNuevo(User $dev): void
    {
        $nombre = 'Red de datos y videovigilancia del Colegio Los Andes del Norte';

        if (DB::table('proyectos')->where('nombre', $nombre)->exists()) {
            return;
        }

        $cuenta = DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('p.razon_social', 'like', 'Colegio Los Andes%')->first(['c.id', 'c.party_id']);

        if ($cuenta === null) {
            return;
        }

        $pen = (int) DB::table('monedas')->where('codigo', 'PEN')->value('id');
        $jefe = (int) (DB::table('proyectos')->where('codigo', 'PRY-2026-0003')->value('jefe_proyecto_user_id') ?? $dev->id);
        $o = app(OportunidadesService::class)->crear((int) $cuenta->id, new DatosOportunidad($nombre, '480 puntos de red y 48 cámaras en los tres pabellones.', '286000.00', $pen, CarbonImmutable::parse('2026-11-27'),
            (int) DB::table('lineas_solucion')->where('codigo', 'REDES')->value('id'), ejecutivoUserId: $dev->id, necesidadConfirmada: true, presupuestoConfirmado: true), [], $dev);
        // Atajo de la demo: la oportunidad se da por ganada directo en la tabla (sin cotización aceptada).
        DB::table('oportunidades')->where('id', $o->id)->update(['estado_id' => DB::table('estados')->where('documento_type', 'oportunidad')->where('codigo', 'ganada')->value('id'), 'fecha_cierre_real' => '2026-11-27']);
        $proyecto = app(ProyectosService::class)->crearDesdeOportunidad($o->id, new DatosProyecto($nombre, $jefe, CarbonImmutable::parse('2027-01-04'), CarbonImmutable::parse('2027-03-26'), (int) $cuenta->party_id), $dev);

        $pre = $this->presupuestoConManoDeObra($nombre, null, [
            ['01', 'PUNTOS DE RED', '01.01', 'Punto de red Cat6 certificado', 'NIU', '480', ['0.5', 'hora'], [['MO-TEC', '1'], ['MO-AYU', '0.5']]],
            ['02', 'VIDEOVIGILANCIA', '02.01', 'Instalación de cámara IP', 'NIU', '48', ['0.5', 'hora'], [['MO-TEC', '1'], ['MO-AYU', '1']]],
            ['03', 'GABINETES Y PUESTA EN MARCHA', '03.01', 'Gabinete de comunicaciones ordenado y rotulado', 'NIU', '12', ['1', 'jornada'], [['MO-TEC', '1'], ['MO-AYU', '1']]],
            ['03', 'GABINETES Y PUESTA EN MARCHA', '03.02', 'Certificación de la red y puesta en marcha', 'GLB', '1', ['0.002', 'hora'], [['MO-TEC', '3']]],
        ], $dev);
        app(ArmadoPresupuestoService::class)->traerAlProyecto($pre->id, $proyecto->id, $pre->refresh()->version, $dev);
    }

    /**
     * MV-117: PRY-2026-0005, control de acceso del Hotel Mirador del Valle, en preparación del 01/02 al 31/03/2027, con
     * 600 h de especialistas y 80 h de técnicos: abre «1 especialista» sin vacante (Milagros se libera el 29/01).
     */
    private function proyectoDeEspecialistas(User $dev): void
    {
        $nombre = 'Control de acceso y videoportería del Hotel Mirador del Valle';

        if (DB::table('proyectos')->where('nombre', $nombre)->exists()) {
            return;
        }

        $cuenta = DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('p.razon_social', 'like', 'Hotel Mirador%')->first(['c.id', 'c.party_id']);

        if ($cuenta === null) {
            return;
        }

        if (! DB::table('insumos')->where('codigo', 'MO-ESP')->exists()) {
            app(InsumosService::class)->crear(new DatosInsumo('MO-ESP', 'Especialista', Insumo::MANO_OBRA, (int) DB::table('unidades_medida')->where('codigo', 'HUR')->value('id')));
        }

        DB::table('insumos')->where('codigo', 'MO-ESP')->update(['categoria_costo_hora_id' => DB::table('categorias_personal')->where('codigo', 'ESP')->value('id')]);
        $pen = (int) DB::table('monedas')->where('codigo', 'PEN')->value('id');
        $jefe = (int) (DB::table('proyectos')->where('codigo', 'PRY-2026-0003')->value('jefe_proyecto_user_id') ?? $dev->id);
        $o = app(OportunidadesService::class)->crear((int) $cuenta->id, new DatosOportunidad($nombre, 'Lectoras en 40 puertas, videoportería y su integración con el sistema del hotel.', '148000.00', $pen, CarbonImmutable::parse('2026-11-30'),
            (int) DB::table('lineas_solucion')->where('codigo', 'REDES')->value('id'), ejecutivoUserId: $dev->id, necesidadConfirmada: true, presupuestoConfirmado: true), [], $dev);
        // Atajo de la demo, como el colegio: la oportunidad se da por ganada directo en la tabla.
        DB::table('oportunidades')->where('id', $o->id)->update(['estado_id' => DB::table('estados')->where('documento_type', 'oportunidad')->where('codigo', 'ganada')->value('id'), 'fecha_cierre_real' => '2026-11-30']);
        $proyecto = app(ProyectosService::class)->crearDesdeOportunidad($o->id, new DatosProyecto($nombre, $jefe, CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-03-31'), (int) $cuenta->party_id), $dev);
        $pre = $this->presupuestoConManoDeObra($nombre, null, [
            ['01', 'CONTROL DE ACCESO', '01.01', 'Lectora de proximidad instalada', 'NIU', '40', ['0.5', 'hora'], [['MO-TEC', '1']]],
            ['02', 'INTEGRACIÓN', '02.01', 'Configuración e integración con el sistema del hotel', 'GLB', '1', ['0.0025', 'hora'], [['MO-ESP', '1.5']]],
        ], $dev);
        app(ArmadoPresupuestoService::class)->traerAlProyecto($pre->id, $proyecto->id, $pre->refresh()->version, $dev);
    }

    /** OP-2026-0013: el CCTV perimetral de la planta, con su presupuesto (50 % por su etapa: demanda probable). */
    private function probable(User $dev): void
    {
        $o = DB::table('oportunidades')->where('numero', 'OP-2026-0013')->first(['id', 'nombre']);

        if ($o === null || DB::table('presupuestos')->where('oportunidad_id', $o->id)->exists()) {
            return;
        }

        $this->presupuestoConManoDeObra($o->nombre, $o->id, [
            ['01', 'CÁMARAS PERIMETRALES', '01.01', 'Instalación de cámara bullet perimetral', 'NIU', '64', ['0.25', 'hora'], [['MO-TEC', '1'], ['MO-AYU', '1']]],
            ['02', 'CANALIZACIÓN', '02.01', 'Tendido de fibra y canalización', 'MTR', '2400', ['10', 'hora'], [['MO-TEC', '1'], ['MO-AYU', '2']]],
        ], $dev);
    }

    /**
     * Un presupuesto con APU solo de mano de obra (las horas son lo que importa a la demanda).
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: array{0: string, 1: string}, 7: list<array{0: string, 1: string}>}>  $partidas
     */
    private function presupuestoConManoDeObra(string $nombre, ?int $oportunidadId, array $partidas, User $dev): Presupuesto
    {
        $armado = app(ArmadoPresupuestoService::class);
        $pre = $armado->crear(new DatosPresupuesto($nombre, (int) DB::table('monedas')->where('codigo', 'PEN')->value('id'), '10', '8', usaApu: true, oportunidadId: $oportunidadId), $dev);
        $precio = ['MO-TEC' => '18.00', 'MO-AYU' => '12.00', 'MO-ESP' => '35.00'];
        $titulos = [];

        foreach ($partidas as [$t, $titulo, $codigo, $desc, $und, $metrado, [$rend, $urend], $lineas]) {
            $titulos[$t] ??= $armado->agregarTitulo($pre->id, null, $t, $titulo)->id;
            $partida = $armado->agregarPartida($pre->id, $titulos[$t], $codigo, $desc, (int) DB::table('unidades_medida')->where('codigo', $und)->value('id'), $metrado, null, $rend, $urend);

            foreach ($lineas as [$insumo, $cuadrilla]) {
                $armado->agregarLineaApu($partida->id, new DatosLineaApu((int) DB::table('insumos')->where('codigo', $insumo)->value('id'), cuadrilla: $cuadrilla, precio: $precio[$insumo]),
                    PartidaDePresupuesto::query()->findOrFail($partida->id)->version);
            }
        }

        return $pre->refresh();
    }

    /** La vacante de técnicos sigue abierta con candidatos en cada paso; la de ayudante queda cubierta. */
    private function vacantes(CarbonImmutable $hoy, User $dev): void
    {
        $tec = DB::table('vacantes')->where('id', DB::table('candidatos')->where('nombres', 'like', 'Raúl Mendoza%')->value('vacante_id'))->first();

        if ($tec !== null && ! DB::table('candidatos')->where('vacante_id', $tec->id)->where('nombres', 'like', 'Iván%')->exists()) {
            DB::table('candidatos')->where('vacante_id', $tec->id)->where('nombres', 'like', 'Raúl%')->update(['entrevista' => '2026-11-24', 'entrevistador' => 'Marco Ruiz Ugaz']);
            DB::table('candidatos')->where('vacante_id', $tec->id)->where('nombres', 'like', 'Diego%')->update(['estado' => 'entrevistado', 'entrevista' => $hoy->subDay()->toDateString(), 'entrevistador' => 'Marco Ruiz Ugaz',
                'nota' => 'Tres años en redes; tiene trabajos en altura vigente. Pide 2,600.']);
            DB::table('candidatos')->where('vacante_id', $tec->id)->where('nombres', 'like', 'Óscar%')->update(['motivo_descarte' => 'certificacion']);
            app(PersonasService::class)->candidato((int) $tec->id, 'Iván Córdova Rentería', '42110022', 'Viene recomendado por Julio; por entrevistar.');
        }

        $ayu = DB::table('vacantes as v')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')->where('k.codigo', 'AYU')->whereNull('v.proyecto_id')->where('v.estado', 'abierta')->first(['v.id']);

        if ($ayu !== null) {
            $c = app(PersonasService::class)->candidato((int) $ayu->id, 'Elmer Sánchez Rojas', '43221133', 'Ayudante de instalaciones eléctricas, dos años.');
            DB::table('candidatos')->where('id', $c)->update(['estado' => 'entrevistado', 'entrevista' => '2026-11-26', 'entrevistador' => 'Marco Ruiz Ugaz']);
            $nuevo = app(PersonasService::class)->contratar($c, '1500.00', 'onp', CarbonImmutable::parse('2026-12-01'));
            DB::table('vacantes')->where('id', $ayu->id)->update(['cubierta_el' => '2026-11-30']);

            // MV-117: la cubierta de la demo muestra «falta Inducción de seguridad» (habilitación incompleta).
            foreach ([['sctr', 'SCTR salud y pensión', '2027-11-30'], ['emo', 'Examen médico de ingreso', '2027-11-25']] as [$tipo, $nombre, $vence]) {
                app(PersonasService::class)->documento($nuevo, $tipo, $nombre, null, $vence);
            }
        }
    }

    /** CV de demostración (un PDF corto) para Julio y para Diego. */
    private function cvs(\Closure $id): void
    {
        $pdf = fn (string $nombre, string $texto): string => Pdf::loadHTML("<h2>{$nombre}</h2><p>{$texto}</p><p style='color:#777'>CV de demostración.</p>")->output();
        $julio = $id('Julio');

        if ($julio > 0 && DB::table('colaboradores')->where('id', $julio)->value('cv_ruta') === null) {
            Storage::disk(PersonasService::DISCO_CV)->put('personal/cv/cv-julio-chavez.pdf', $pdf('Julio Chávez Sandoval', 'Técnico en redes y videovigilancia. Ocho años instalando CCTV y cableado estructurado en obras públicas y privadas.'));
            app(PersonasService::class)->cv('colaboradores', $julio, 'personal/cv/cv-julio-chavez.pdf');
        }

        $diego = (int) DB::table('candidatos')->where('nombres', 'like', 'Diego Paz%')->value('id');

        if ($diego > 0 && DB::table('candidatos')->where('id', $diego)->value('cv_ruta') === null) {
            Storage::disk(PersonasService::DISCO_CV)->put('personal/cv/cv-diego-paz.pdf', $pdf('Diego Paz Valderrama', 'Técnico en redes. Tres años en cableado estructurado y fibra óptica.'));
            app(PersonasService::class)->cv('candidatos', $diego, 'personal/cv/cv-diego-paz.pdf');
        }
    }

    /** LIC-2026-0006 presenta en una semana; su personal clave es Julio y Marco. */
    private function licitacion(CarbonImmutable $hoy, \Closure $id): void
    {
        $l = DB::table('licitaciones')->where('codigo', 'LIC-2026-0006')->first(['id', 'estado']);
        $doc = $l === null ? null : DB::table('licitacion_documentos')->where('licitacion_id', $l->id)->where('nombre', 'like', '%personal clave%')->value('id');

        if ($doc === null || DB::table('licitacion_personal_clave')->where('licitacion_documento_id', $doc)->exists()) {
            return;
        }

        foreach (['Integración de bases' => -1, 'Presentación de ofertas' => 7, 'Buena pro' => 14] as $etapa => $dias) {
            DB::table('licitacion_hitos')->where('licitacion_id', $l->id)->where('etapa', $etapa)->update(['fecha' => $hoy->addDays($dias)->toDateString(), 'es_cumplido' => $dias < 0]);
        }

        app(PersonalClaveService::class)->elegir((int) $doc, [$id('Julio'), $id('Marco')]);
    }
}
