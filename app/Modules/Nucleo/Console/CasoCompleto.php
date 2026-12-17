<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Console;

use App\Modules\Crm\Cotizaciones\Enums\TipoRespaldo;
use App\Modules\Erp\Cierre\Services\CierreService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\ConciliacionService;
use App\Modules\Erp\Finanzas\Services\FacturasEmitidasService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Presupuestos\Services\DineroDelProyecto;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Enums\Catalogo;
use App\Modules\Nucleo\Enums\OrigenTipoCambio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Parties\DocumentoIdentidad;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Services\CatalogosService;
use App\Modules\Nucleo\Services\TipoCambioService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Observación 26.9 (MV-258): un caso de punta a punta creado con los botones. Recorre «Cámaras del parque central» de
 * la Municipalidad Distrital de Puerto Arena llamando a las acciones registradas (las mismas que ejecutan los botones),
 * como el usuario de desarrollo; donde una pantalla todavía no tiene su acción registrada, al servicio que esa pantalla
 * llama. Nunca inserta filas por debajo: si un paso falla aquí, fallaría en la pantalla.
 */
final class CasoCompleto extends Command
{
    public const string MARCA = 'CASO-DEMO';

    private const string RUC_BASE = '2060998877';

    protected $signature = 'demo:caso-completo {--de-nuevo : borra solo lo marcado CASO-DEMO y lo vuelve a crear}';

    protected $description = 'Recorre un caso de punta a punta (Puerto Arena, cámaras del parque central) con las acciones de los botones.';

    private User $dev;

    /** @var array<string, mixed> lo que va dejando cada paso */
    private array $c = [];

    /** @var list<array{n: int, ok: bool}> */
    private array $hechos = [];

    public function handle(EjecutorAcciones $acciones): int
    {
        if (! app()->environment('local')) {
            $this->error('Solo en la copia local: crea datos de demostración.');

            return self::FAILURE;
        }

        $this->dev = User::query()->where('email', 'dev@techquk.test')->firstOrFail();
        auth()->setUser($this->dev);
        // Sin llamadas reales a SUNAT en los datos de demo: el validador queda en su modo simulado (estado ya sembrado).
        config(['services.sunat.client_id' => '', 'services.sunat.client_secret' => '', 'services.sunat.ruc' => '']);

        if ($this->option('de-nuevo')) {
            $this->line('Borrando lo marcado '.self::MARCA.'…');
            $this->line('  '.$this->borrar());
        } elseif ($this->partyDe(self::RUC_BASE) !== null) {
            $this->warn('El caso ya existe. Usa --de-nuevo para borrarlo y crearlo otra vez; abajo, cómo quedó.');
            $this->c['party'] = $this->partyDe(self::RUC_BASE);
            $this->c['proyecto'] = (int) DB::table('proyectos')->where('party_id', $this->c['party'])->value('id') ?: null;
            $this->final();

            return self::SUCCESS;
        }

        $this->info('Caso de punta a punta · Municipalidad Distrital de Puerto Arena · «Cámaras del parque central»');
        $this->pasos($acciones);
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        $this->final();

        return self::SUCCESS;
    }

    private function pasos(EjecutorAcciones $a): void
    {
        $f = app(FinanzasService::class);
        $compras = app(ComprasService::class);
        $val = app(ValorizacionesService::class);

        $this->paso(1, 'Cuenta', '2026-08-03', function () use ($a): string {
            $ruc = self::ruc(self::RUC_BASE);
            $cuenta = $a->ejecutar('crm.cuentas.crear', ['ruc' => $ruc, 'es_publica' => true, 'razon_social' => 'Municipalidad Distrital de Puerto Arena',
                'nivel_gobierno_id' => (int) DB::table('niveles_gobierno')->where('nombre', 'Gobierno local')->value('id'), 'ejecutivo_user_id' => $this->dev->id,
                'origen_comercial_id' => (int) DB::table('origenes_comerciales')->where('nombre', 'Convocatoria pública')->value('id'),
                'notas' => self::MARCA.' · caso de punta a punta (demo:caso-completo)'], $this->dev);
            $this->c['cuenta'] = $cuenta->cuentaId ?? $cuenta->id ?? null;
            $this->c['party'] = $this->partyDe(self::RUC_BASE);
            $this->c['cuenta'] ??= (int) DB::table('cuentas')->where('party_id', $this->c['party'])->value('id');
            $contacto = $a->ejecutar('nucleo.parties.agregar-contacto', ['party_id' => $this->c['party'], 'nombres' => 'Gladys', 'apellidos' => 'Ramírez Ojeda',
                'cargo' => 'Gerente de Seguridad Ciudadana', 'telefono' => '987650012', 'email' => 'seguridad@puertoarena.example', 'es_decisor' => true, 'es_principal' => true], $this->dev);
            $this->c['contacto'] = is_object($contacto) ? ($contacto->id ?? null) : $contacto;
            $this->c['contacto'] ??= (int) DB::table('contactos')->where('party_id', $this->c['party'])->value('id');
            $a->ejecutar('nucleo.parties.editar-tributarios', ['party_id' => $this->c['party'], 'es_agente_retencion' => true, 'es_agente_percepcion' => false,
                'es_buen_contribuyente' => false, 'version' => $this->version('parties', $this->c['party'])], $this->dev);

            return "RUC {$ruc} · entidad pública · agente de retención · decisora Gladys Ramírez";
        });

        $this->paso(2, 'Oportunidad', '2026-08-05', function () use ($a): string {
            $this->exigir('cuenta', 1);
            $o = $a->ejecutar('crm.oportunidades.crear', ['cuenta_id' => $this->c['cuenta'], 'nombre' => 'Cámaras del parque central',
                'descripcion' => self::MARCA.' · 12 cámaras IP, grabador, red y energía para el parque central.', 'monto_estimado' => '67500.00',
                'moneda_id' => $this->pen(), 'fecha_cierre_estimada' => '2026-09-01', 'linea_solucion_id' => (int) DB::table('lineas_solucion')->where('codigo', 'VIDEOVIGILANCIA')->value('id'),
                'decisor_contacto_id' => $this->c['contacto']], $this->dev);
            $this->c['oportunidad'] = (int) ($o->id ?? DB::table('oportunidades')->where('nombre', 'Cámaras del parque central')->orderByDesc('id')->value('id'));
            $a->ejecutar('crm.oportunidades.oportunidad.calificar', ['oportunidad_id' => $this->c['oportunidad'], 'version' => $this->version('oportunidades', $this->c['oportunidad']),
                'necesidad_confirmada' => true, 'necesidad_detalle' => 'Reunión con la Gerencia de Seguridad Ciudadana.', 'presupuesto_confirmado' => true,
                'certificacion_presupuestal' => ['ruta' => $this->pdf('certificacion-presupuestal.pdf', 'Certificación de crédito presupuestario N.° 0412-2026 · S/ 79,650.00'), 'nombre' => 'certificacion-presupuestal.pdf'],
                'decisor_contacto_id' => $this->c['contacto']], $this->dev);

            return 'línea Videovigilancia · S/ 67,500.00 estimado · calificada';
        });

        $this->paso(3, 'Presupuesto de costo', '2026-08-12', function () use ($a): string {
            $this->exigir('oportunidad', 2);
            $p = $a->ejecutar('erp.presupuestos.crear-presupuesto', ['nombre' => 'Cámaras del parque central · '.self::MARCA, 'moneda_id' => $this->pen(),
                'gastos_generales_pct' => '0', 'utilidad_pct' => '25', 'igv_pct' => '18', 'usa_apu' => false, 'oportunidad_id' => $this->c['oportunidad']], $this->dev);
            $this->c['presupuesto'] = (int) $p->id;
            $glb = $this->unidad('GLB');

            foreach ([['01', 'Cámaras y grabación', '30000.00'], ['02', 'Red y energía', '12000.00'], ['03', 'Instalación y pruebas (mano de obra)', '9000.00'], ['04', 'Gastos generales', '3000.00']] as [$cod, $nom, $monto]) {
                $t = $a->ejecutar('erp.presupuestos.agregar-titulo-presupuesto', ['presupuesto_id' => $p->id, 'codigo' => $cod, 'nombre' => mb_strtoupper($nom)], $this->dev);
                $a->ejecutar('erp.presupuestos.agregar-partida-presupuesto', ['presupuesto_id' => $p->id, 'titulo_id' => $t->id, 'codigo' => "{$cod}.01", 'descripcion' => $nom,
                    'unidad_medida_id' => $glb, 'metrado' => '1', 'precio_unitario' => $monto], $this->dev);
            }

            $r = DB::table('presupuestos')->find($p->id);

            return 'costo S/ '.self::s($r->costo_directo).' (01 30,000.00 · 02 12,000.00 · 03 9,000.00 · gastos generales 3,000.00) · precio S/ '.self::s(bcadd((string) $r->costo_directo, (string) $r->utilidad, 2));
        });

        $this->paso(4, 'Cotización', '2026-08-19', function () use ($a): string {
            $this->exigir('presupuesto', 3);
            $c = $a->ejecutar('crm.cotizaciones.crear', ['oportunidad_id' => $this->c['oportunidad'], 'contacto_id' => $this->c['contacto'], 'dias_validez' => 30,
                'plazo_entrega_dias' => 90, 'garantia_meses' => 12, 'lugar_entrega' => 'Parque central de Puerto Arena'], $this->dev);
            $this->c['cotizacion'] = (int) $c->id;
            $a->ejecutar('crm.cotizaciones.enlazar-presupuesto', ['cotizacion_id' => $c->id, 'version' => $this->version('cotizaciones', $c->id), 'presupuesto_id' => $this->c['presupuesto'], 'descuento_porcentaje' => '0'], $this->dev);
            $a->ejecutar('crm.cotizaciones.cotizacion.emitir', ['cotizacion_id' => $c->id, 'version' => $this->version('cotizaciones', $c->id)], $this->dev);
            $a->ejecutar('crm.oportunidades.oportunidad.enviar_propuesta', ['oportunidad_id' => $this->c['oportunidad'], 'version' => $this->version('oportunidades', $this->c['oportunidad'])], $this->dev);
            $r = DB::table('cotizaciones')->find($c->id);

            return ($r->codigo ?? 'cotización').' emitida · S/ '.self::s($r->subtotal ?? '0').' sin IGV · margen '.self::pct(bcsub((string) $r->subtotal, '54000', 2), (string) $r->subtotal);
        });

        $this->paso(5, 'Aceptada y ganada', '2026-09-01', function () use ($a): string {
            $this->exigir('cotizacion', 4);
            $a->ejecutar('crm.oportunidades.oportunidad.negociar', ['oportunidad_id' => $this->c['oportunidad'], 'version' => $this->version('oportunidades', $this->c['oportunidad'])], $this->dev);
            $a->ejecutar('crm.cotizaciones.cotizacion.aceptar', ['cotizacion_id' => $this->c['cotizacion'], 'version' => $this->version('cotizaciones', $this->c['cotizacion']),
                'fecha_aceptacion' => '2026-09-01', 'respaldo_tipo' => TipoRespaldo::BuenaPro->value, 'respaldo_referencia' => 'AS-SM-07-2026-MDPA-1'], $this->dev);
            $a->ejecutar('crm.oportunidades.oportunidad.ganar', ['oportunidad_id' => $this->c['oportunidad'], 'version' => $this->version('oportunidades', $this->c['oportunidad']),
                'fecha_cierre_real' => '2026-09-01', 'jefe_proyecto_user_id' => $this->jefe(), 'fecha_inicio' => '2026-09-07', 'fecha_fin_prevista' => '2026-12-05'], $this->dev);
            $this->c['proyecto'] = (int) DB::table('proyectos')->where('oportunidad_id', $this->c['oportunidad'])->value('id') ?: null;
            $this->c['contrato'] = (int) DB::table('contratos')->where('proyecto_id', $this->c['proyecto'])->value('id') ?: null;
            $this->exigir('contrato', 5, 'ganar no creó el contrato');
            $k = DB::table('contratos')->find($this->c['contrato']);

            return 'proyecto '.DB::table('proyectos')->where('id', $this->c['proyecto'])->value('codigo').' · contrato S/ '.self::s($k->monto ?? $k->monto_con_igv ?? '0').' con IGV';
        });

        $this->paso(6, 'Partidas de control', '2026-09-07', function () use ($a): string {
            $this->exigir('proyecto', 5);
            $arbol = $a->ejecutar('erp.presupuestos.crear-arbol', ['proyecto_id' => $this->c['proyecto'], 'costo_presupuestado' => '54000.00'], $this->dev);
            $this->c['pc'] = [];

            foreach ([['PC-01', 'Cámaras y grabación', '30000.00', false], ['PC-02', 'Red y energía', '12000.00', false], ['PC-03', 'Instalación y pruebas', '9000.00', false], ['PC-04', 'Gastos generales', '3000.00', true]] as [$cod, $nom, $monto, $gg]) {
                $p = $a->ejecutar('erp.presupuestos.agregar-partida', ['arbol_id' => $arbol->id, 'codigo' => $cod, 'nombre' => $nom, 'responsable_user_id' => $this->jefe(), 'es_gastos_generales' => $gg], $this->dev);
                $a->ejecutar('erp.presupuestos.fijar-presupuestado', ['partida_id' => $p->id, 'monto' => $monto, 'version' => $this->version('partidas_control', $p->id)], $this->dev);
                $this->c['pc'][$cod] = (int) $p->id;
            }

            $a->ejecutar('erp.presupuestos.arbol.aprobar', ['documento_id' => $arbol->id, 'version' => $this->version('partida_arboles', $arbol->id)], $this->dev);

            return 'PC-01 30,000.00 · PC-02 12,000.00 · PC-03 9,000.00 · PC-04 3,000.00 · aprobado S/ 54,000.00';
        });

        $this->paso(7, 'Contrato y carta fianza', '2026-09-08', function (): string {
            $this->exigir('pc', 6);
            $s = app(ContratosService::class);
            $s->activar($this->c['contrato'], 'Contrato N.° 041-2026-MDPA', CarbonImmutable::parse('2026-09-08'), 'Por valorizaciones mensuales', 12, '10', '0.40');
            $s->registrarGarantia($this->c['contrato'], 'fiel_cumplimiento', 'Banco Norte', 'CF-2026-00777', '7965.00', CarbonImmutable::parse('2026-09-08'), CarbonImmutable::parse('2027-01-05'), '1200.00');

            return 'firmado el 08/09 · carta fianza S/ 7,965.00 (10 %) · comisión S/ 1,200.00 a gastos generales';
        }, servicio: true);

        $this->paso(8, 'Requerimientos', '2026-09-09', function () use ($compras): string {
            $this->exigir('pc', 6);
            $jefe = User::query()->findOrFail($this->jefe());
            $r1 = $compras->crearRequerimiento($this->c['proyecto'], self::MARCA.' · Cámaras y grabador', CarbonImmutable::parse('2026-09-25'), [
                ['tipo' => 'bien_proyecto', 'descripcion' => 'Cámara IP bullet 4 MP exterior', 'unidad_medida_id' => $this->unidad('NIU'), 'cantidad' => '12', 'precio_estimado' => '1850.00', 'partida_control_id' => $this->c['pc']['PC-01']],
                ['tipo' => 'bien_proyecto', 'descripcion' => 'Grabador NVR de 16 canales con discos', 'unidad_medida_id' => $this->unidad('NIU'), 'cantidad' => '1', 'precio_estimado' => '7100.00', 'partida_control_id' => $this->c['pc']['PC-01']],
            ], $jefe);
            $r2 = $compras->crearRequerimiento($this->c['proyecto'], self::MARCA.' · Red y energía', CarbonImmutable::parse('2026-09-25'), [
                ['tipo' => 'bien_proyecto', 'descripcion' => 'Red de fibra, postes, tableros y energía del parque', 'unidad_medida_id' => $this->unidad('GLB'), 'cantidad' => '1', 'precio_estimado' => '12400.00', 'partida_control_id' => $this->c['pc']['PC-02']],
            ], $jefe);

            foreach ([$r1, $r2] as $r) {
                $compras->enviar($r->id);
            }

            $compras->aprobar($r1->id, null, $this->dev);
            $compras->aprobar($r2->id, 'La red sube por el tablero que pidió la municipalidad: 3.3 % sobre la partida.', $this->dev);
            $this->c['req'] = [$r1->id, $r2->id];

            return 'equipos S/ 29,300.00 (12 × 1,850.00 + 7,100.00) · red S/ 12,400.00 · aprobados';
        }, servicio: true);

        $this->paso(9, 'Órdenes', '2026-09-12', function () use ($a, $compras): string {
            $this->exigir('req', 8);
            $prov = [];

            foreach (['vision' => ['Visión Segura del Sur S.A.C.', '2069960001'], 'enlace' => ['Enlace Total Perú S.A.C.', '2069960002'], 'redes' => ['Redes y Energía Arena E.I.R.L.', '2069960003']] as $k => [$razon, $base]) {
                $prov[$k] = $this->partyDe($base) ?? (int) $a->ejecutar('nucleo.parties.registrar', ['tipo_documento_id' => app(CatalogosService::class)->idPorCodigo(Catalogo::TiposDocumentoIdentidad, '6'),
                    'numero_documento' => self::ruc($base), 'razon_social' => $razon], $this->dev)->id;
            }

            $this->c['proveedores'] = $prov;
            [$r1, $r2] = $this->c['req'];
            $q1 = $compras->crearCuadro($r1);
            $l1 = DB::table('requerimiento_lineas')->where('requerimiento_id', $r1)->orderBy('id')->pluck('id')->all();
            $gana = $compras->agregarCotizacion($q1->id, $prov['vision'], 10, '30 días', '4.5', [$l1[0] => '1850.00', $l1[1] => '7100.00']);
            $compras->agregarCotizacion($q1->id, $prov['enlace'], 15, '30 días', '4.0', [$l1[0] => '1920.00', $l1[1] => '7300.00']);
            $o1 = $compras->adjudicar($q1->id, $gana->id, 'Menor precio y menor plazo.', 'Parque central de Puerto Arena', CarbonImmutable::parse('2026-09-25'), $this->dev);
            $q2 = $compras->crearCuadro($r2);
            $l2 = (int) DB::table('requerimiento_lineas')->where('requerimiento_id', $r2)->value('id');
            $c2 = $compras->agregarCotizacion($q2->id, $prov['redes'], 12, '30 días', '4.2', [$l2 => '12400.00']);
            $o2 = $compras->adjudicar($q2->id, $c2->id, 'Único proveedor con postes en la zona.', 'Parque central de Puerto Arena', CarbonImmutable::parse('2026-09-28'), $this->dev);
            $compras->aprobarOrden($o1->id, null, $this->dev);
            $compras->aprobarOrden($o2->id, 'Excede la partida 02 en 3.3 % por el tablero adicional que pidió la municipalidad.', $this->dev);
            $this->c['ordenes'] = [$o1->id, $o2->id];
            $sub = fn (int $id): string => (string) DB::table('orden_lineas')->where('orden_id', $id)->sum('subtotal');
            $comp = bcadd($this->saldo('comprometido', ['PC-01', 'PC-02']), '0', 2);

            return 'S/ '.self::s($sub($o1->id)).' y S/ '.self::s($sub($o2->id)).' · comprometido S/ '.self::s($comp);
        }, servicio: true);

        $this->paso(10, 'Recepción', '2026-09-26', function () use ($compras): string {
            $this->exigir('ordenes', 9);

            foreach ($this->c['ordenes'] as $i => $o) {
                $cant = DB::table('orden_lineas')->where('orden_id', $o)->pluck('cantidad', 'id')->map(fn ($c): string => (string) $c)->all();
                $compras->recibir($o, $cant, CarbonImmutable::parse('2026-09-2'.(6 + $i)), 'GR-01-00'.(4410 + $i), 'obra', 'Recibido completo en el parque.');
            }

            return 'todo recibido en obra · ejecutado S/ '.self::s($this->saldo('ejecutado', ['PC-01', 'PC-02']));
        }, servicio: true);

        $this->paso(11, 'Tareo', '2026-10-17', function (): string {
            $this->exigir('pc', 6);
            $cat = DB::table('categorias_personal')->where('costo_hora', '62.00')->value('id');

            if ($cat === null) {
                throw new \RuntimeException('Falta en el sistema: no hay categoría de personal de S/ 62.00 la hora (hay de 12.00 a 55.00) y no hay pantalla para crearla o cambiar su costo; 150 h × S/ 62.00 = S/ 9,300.00 no se puede tarear.');
            }

            $col = DB::table('colaboradores')->where('categoria_id', $cat)->where('habilitado_hasta', '>=', '2026-10-31')->value('id')
                ?? throw new \RuntimeException('No hay colaborador habilitado de esa categoría.');
            $s = app(PersonalService::class);
            $s->asignar((int) $col, $this->c['proyecto'], 100, CarbonImmutable::parse('2026-09-28'), CarbonImmutable::parse('2026-10-18'));

            foreach (['2026-09-28', '2026-10-05', '2026-10-12'] as $lunes) {
                $t = $s->semana($this->c['proyecto'], CarbonImmutable::parse($lunes));
                $s->tarear($t->id, (int) $col, $this->c['pc']['PC-03'], ['lu' => '10', 'ma' => '10', 'mi' => '10', 'ju' => '10', 'vi' => '10']);
                $s->cerrar($t->id, $this->dev);
            }

            return '150 h × S/ 62.00 · PC-03 ejecutado S/ '.self::s($this->saldo('ejecutado', ['PC-03']));
        }, servicio: true);

        $this->paso(12, 'Por pagar: facturas y pagos', '2026-10-02', function () use ($f): string {
            $this->exigir('ordenes', 9);
            $total = '0';

            foreach ($this->c['ordenes'] as $i => $o) {
                $ruc = (string) DB::table('parties')->where('id', DB::table('ordenes')->where('id', $o)->value('proveedor_party_id'))->value('numero_documento');
                $comp = $f->registrarCompra($o, 'F001-0000'.(3301 + $i), $ruc, CarbonImmutable::parse('2026-10-02'), 30);
                Carbon::setTestNow(CarbonImmutable::parse('2026-10-30 10:00', 'America/Lima'));
                CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-30 10:00', 'America/Lima'));
                $f->pagar($comp->id, CarbonImmutable::parse('2026-10-30'));
                $total = bcadd($total, (string) $comp->total, 2);
            }

            return 'dos facturas con IGV S/ '.self::s($total).' · pagadas el 30/10 · pagado PC-01 y PC-02 S/ '.self::s($this->saldo('pagado', ['PC-01', 'PC-02']));
        }, servicio: true);

        $this->paso(13, 'Gastos generales', '2026-10-20', function () use ($f): string {
            $this->exigir('pc', 6);
            $fondo = $f->crearFondo($this->c['proyecto'], 'rendicion', 'Rosa Quispe Herrera', '1600.00', CarbonImmutable::parse('2026-10-20'));
            $g = $f->registrarGasto($fondo->id, CarbonImmutable::parse('2026-10-24'), 'Movilidad del equipo al parque (cuatro semanas)', 'B001-000781', '1600.00', $this->c['pc']['PC-04']);
            $f->aprobarGasto($g->id);
            $f->rendir($fondo->id, CarbonImmutable::parse('2026-10-31'));

            return 'comisión de carta fianza S/ 1,200.00 + movilidad por rendición S/ 1,600.00 · PC-04 ejecutado S/ '.self::s($this->saldo('ejecutado', ['PC-04']));
        }, servicio: true);

        $this->paso(14, 'Valorización 1', '2026-10-31', function () use ($val): string {
            $this->exigir('contrato', 5);
            $v = $val->armar($this->c['contrato'], '2026-10', ['01.01' => '60', '02.01' => '60', '03.01' => '60', '04.01' => '60']);
            $val->presentar($v->id);
            $val->aprobar($v->id);
            $this->c['val1'] = $v->id;

            return '60 % · S/ '.self::s($v->neto).' sin IGV · S/ '.self::s($val->conIgv((string) $v->neto)).' con IGV · aprobada';
        }, servicio: true);

        $this->paso(15, 'Factura 1 por XML', '2026-11-03', fn (): string => $this->facturar('val1', 'F001-00000501', '2026-11-03'), servicio: true);
        $this->paso(16, 'Cobro 1 conciliado', '2026-11-28', fn (): string => $this->cobrar('fac1', '46356.30', '2026-11-28'), servicio: true);

        $this->paso(17, 'Valorización 2', '2026-11-30', function () use ($val): string {
            $this->exigir('val1', 14);
            $v = $val->armar($this->c['contrato'], '2026-11', ['01.01' => '40', '02.01' => '40', '03.01' => '40', '04.01' => '40']);
            $val->presentar($v->id);
            $val->aprobar($v->id);
            $this->c['val2'] = $v->id;

            return '40 % · S/ '.self::s($v->neto).' sin IGV · S/ '.self::s($val->conIgv((string) $v->neto)).' con IGV · aprobada';
        }, servicio: true);

        $this->paso(18, 'Factura 2 por XML', '2026-12-02', fn (): string => $this->facturar('val2', 'F001-00000502', '2026-12-02'), servicio: true);
        $this->paso(19, 'Cobro 2 conciliado', '2026-12-14', fn (): string => $this->cobrar('fac2', '30904.20', '2026-12-14'), servicio: true);

        $this->paso(20, 'Cierre con lo aprendido', '2026-12-16', function () use ($a): string {
            $this->exigir('proyecto', 5);
            $a->ejecutar('erp.proyectos.proyecto.cerrar', ['documento_id' => $this->c['proyecto'], 'version' => $this->version('proyectos', $this->c['proyecto']),
                'comentario' => 'Acta de conformidad firmada por la municipalidad.'], $this->dev);
            $c = app(CierreService::class);
            $c->congelar($this->c['proyecto']);
            $c->lecciones($this->c['proyecto'], "La red subió 3.3 % por el tablero que pidió la municipalidad al instalar.\nPara el próximo: visitar el parque con el área usuaria antes de cotizar la energía.");
            $r = DB::table('proyecto_cierres')->where('proyecto_id', $this->c['proyecto'])->first();

            return 'cerrado · margen real S/ '.self::s($r->margen_real).' ('.$r->margen_pct.' %) · lo aprendido anotado';
        });
    }

    // ── Los pasos de facturación y cobro ────────────────────────────────────────────────────────────────────────────

    private function facturar(string $valorizacion, string $numero, string $fecha): string
    {
        $this->exigir($valorizacion, $valorizacion === 'val1' ? 14 : 17);
        $v = DB::table('valorizaciones')->find($this->c[$valorizacion]);
        $total = app(ValorizacionesService::class)->conIgv((string) $v->neto);
        $party = DB::table('parties')->find($this->c['party']);
        $xml = self::xml($numero, (string) $party->numero_documento, (string) $party->razon_social, $total, $fecha);
        $ruta = storage_path('app/caso-demo');
        @mkdir($ruta, 0775, true);
        file_put_contents("{$ruta}/{$numero}.xml", $xml);
        $s = app(FacturasEmitidasService::class);
        $b = $s->leer($xml, "{$numero}.xml");

        if ($b['sugerido'] !== 'val-'.$v->id) {
            throw new \RuntimeException("Subir XML no sugiere la valorización {$v->numero} (sugiere ".($b['sugerido'] ?? 'nada').').');
        }

        $llega = $s->llega($b);
        $s->confirmar([$b]);
        $comp = DB::table('comprobantes')->where('clase', 'venta')->where('serie_numero', $numero)->first();
        $this->c[$valorizacion === 'val1' ? 'fac1' : 'fac2'] = (int) $comp->id;

        return "{$numero} · S/ ".self::s($comp->total).' · SUNAT '.$b['sunat'].' · '.$llega;
    }

    private function cobrar(string $factura, string $esperado, string $fecha): string
    {
        $this->exigir($factura, $factura === 'fac1' ? 15 : 18);
        $comp = DB::table('comprobantes')->find($this->c[$factura]);
        $d = app(CobranzaService::class)->desglose(Comprobante::query()->findOrFail($comp->id));
        $ruc = (string) DB::table('parties')->where('id', $this->c['party'])->value('numero_documento');
        $csv = "Fecha;Descripción;Referencia;Abono;Cargo\n".date('d/m/Y', strtotime($fecha)).";ABONO MUNICIPALIDAD DISTRITAL DE PUERTO ARENA RUC {$ruc};{$comp->serie_numero};{$esperado};\n";
        $ruta = storage_path("app/caso-demo/estado-de-cuenta-{$comp->serie_numero}.csv");
        file_put_contents($ruta, $csv);
        $s = app(ConciliacionService::class);
        $r = $s->importar($ruta, self::MARCA." estado de cuenta {$comp->serie_numero}.csv", 'Banco Norte', FinanzasService::CUENTAS[0]);
        $lineas = DB::table('extracto_lineas')->where('extracto_id', $r['extracto'])->pluck('id')->all();
        $s->confirmar($lineas);
        $estado = DB::table('comprobantes')->where('id', $comp->id)->value('estado');

        if (bccomp($d['llega'], $esperado, 2) !== 0 || $estado !== 'cobrado') {
            throw new \RuntimeException('Llegaron S/ '.self::s($esperado).' al banco, pero el sistema esperaba S/ '.self::s($d['llega'])
                .' (retención S/ '.self::s($d['retencion']).', detracción S/ '.self::s($d['detraccion']).'): la factura quedó '.str_replace('_', ' ', (string) $estado).'.');
        }

        return 'llegan S/ '.self::s($esperado).' (retención S/ '.self::s($d['retencion']).') · conciliado · factura cobrada';
    }

    // ── Al final: las pantallas y la comprobación ───────────────────────────────────────────────────────────────────

    private function final(): void
    {
        $base = rtrim((string) config('app.url'), '/');
        $p = $this->c['proyecto'] ?? null;
        $this->newLine();
        $this->info('Pantallas del caso');
        $url = fn (string $ruta): string => $base.'/'.$ruta;
        $o = $this->c['oportunidad'] ?? DB::table('oportunidades')->where('nombre', 'Cámaras del parque central')->orderByDesc('id')->value('id');
        $filas = [
            ['Oportunidad', $o ? $url("oportunidades/{$o}") : '—'],
            ['Presupuesto', ($x = DB::table('presupuestos')->where('oportunidad_id', $o)->value('id')) ? $url("presupuestos/{$x}") : '—'],
            ['Cotización', ($x = DB::table('cotizaciones')->where('oportunidad_id', $o)->value('id')) ? $url("cotizaciones/{$x}") : '—'],
            ['Proyecto', $p ? $url("proyectos/{$p}") : '—'],
            ['Contrato', ($x = DB::table('contratos')->where('proyecto_id', $p)->value('id')) ? $url("contratos/{$x}") : '—'],
            ['Requerimientos', $p && ($x = DB::table('requerimientos')->where('proyecto_id', $p)->orderBy('id')->value('id')) ? $url("requerimientos/{$x}") : '—'],
            ['Órdenes', $p && ($x = DB::table('ordenes')->where('proyecto_id', $p)->orderBy('id')->value('id')) ? $url("ordenes/{$x}") : '—'],
            ['Almacén', $url('almacen/movimientos')], ['Tareo', $url('asignacion?vista=tareo')], ['Por pagar', $url('por-pagar')],
            ['Valorizaciones', ($x = DB::table('contratos')->where('proyecto_id', $p)->value('id')) ? $url("valorizaciones?contrato={$x}") : $url('valorizaciones')],
            ['Facturas emitidas', $url('facturas-emitidas')],
            ['Factura 1', ($x = DB::table('comprobantes')->where('serie_numero', 'F001-00000501')->value('id')) ? $url("factura/{$x}") : '—'],
            ['Factura 2', ($x = DB::table('comprobantes')->where('serie_numero', 'F001-00000502')->value('id')) ? $url("factura/{$x}") : '—'],
            ['Cobranzas', $url('cobranzas')], ['Conciliación', $url('conciliacion')], ['Techquk · margen por proyecto', $url('techquk#margen-por-proyecto')],
        ];
        $this->table(['Pantalla', 'Dirección'], $filas);

        if ($p === null) {
            return;
        }

        // Las cifras salen de las mismas piezas que usan las pantallas («Resultado real» y «Margen por proyecto»).
        $r = app(FinanzasService::class)->resultado($p);
        $d = app(DineroDelProyecto::class)->de($p);
        $ej = fn (string $cod): string => collect($d['partidas'] ?? [])->firstWhere('codigo', $cod)['saldo']->ejecutado ?? '0.00';
        $linea = fn (string $que, string $esperado, ?string $real): array => [$que, 'S/ '.self::s($esperado), $real === null ? '—' : 'S/ '.self::s($real), $real !== null && bccomp($esperado, $real, 2) === 0 ? '✓' : '✗'];
        $this->newLine();
        $this->info('Comprobación final (FinanzasService::resultado y DineroDelProyecto, las piezas de las pantallas)');
        $this->table(['Qué', 'Esperado', 'En el sistema', ''], [
            $linea('Vendido (sin IGV)', '67500.00', $r['vendido']),
            $linea('Facturado (sin IGV)', '67500.00', $r['facturado']),
            $linea('Cobrado (sin IGV)', '67500.00', $r['cobrado']),
            $linea('PC-01 Cámaras y grabación', '29300.00', $ej('PC-01')),
            $linea('PC-02 Red y energía', '12400.00', $ej('PC-02')),
            $linea('PC-03 Instalación y pruebas', '9300.00', $ej('PC-03')),
            $linea('PC-04 Gastos generales', '2800.00', $ej('PC-04')),
            $linea('Costo real', '53800.00', $r['costo']),
            $linea('Margen real', '13700.00', $r['margen_real']),
            ['Margen real %', '20.3 %', $r['margen_pct'] === null ? '—' : $r['margen_pct'].' %', $r['margen_pct'] === '20.3' ? '✓' : '✗'],
        ]);

        if ($this->hechos !== []) {
            $ok = count(array_filter($this->hechos, fn (array $h): bool => $h['ok']));
            $this->line("Pasos: {$ok} ✓ de ".count($this->hechos).'.');
        }
    }

    // ── Borrar lo marcado CASO-DEMO ─────────────────────────────────────────────────────────────────────────────────

    /**
     * Borra solo el caso: la municipalidad, sus proveedores y lo que cuelga de ellos (oportunidad, presupuesto,
     * cotización, proyecto, contrato, órdenes, comprobantes, movimientos…), siguiendo las llaves foráneas de hijo a
     * padre; y los estados de cuenta marcados. No hace migrate:fresh.
     */
    private function borrar(): string
    {
        $parties = array_values(array_filter([$this->partyDe(self::RUC_BASE), $this->partyDe('2069960001'), $this->partyDe('2069960002'), $this->partyDe('2069960003')]));
        $n = 0;

        DB::transaction(function () use ($parties, &$n): void {
            $extractos = DB::table('extractos_bancarios')->where('archivo', 'like', self::MARCA.'%')->pluck('id')->all();
            $n += $this->borrarFilas('extractos_bancarios', $extractos);
            $proyectos = DB::table('proyectos')->whereIn('party_id', $parties)->pluck('id')->all();
            $oportunidades = DB::table('oportunidades')->whereIn('cuenta_id', DB::table('cuentas')->whereIn('party_id', $parties)->pluck('id'))->pluck('id')->all();
            $presupuestos = DB::table('presupuestos')->whereIn('oportunidad_id', $oportunidades)->orWhereIn('proyecto_id', $proyectos)->pluck('id')->all();
            $n += $this->borrarFilas('presupuestos', $presupuestos);
            $n += $this->borrarFilas('proyectos', $proyectos);
            $n += $this->borrarFilas('parties', $parties);
        });

        return "{$n} filas borradas.";
    }

    /** @param  list<int|string>  $ids */
    private function borrarFilas(string $tabla, array $ids, int $nivel = 0): int
    {
        if ($ids === [] || $nivel > 12) {
            return 0;
        }

        $n = 0;

        foreach ($this->hijos($tabla) as [$hija, $columna]) {
            if ($hija === $tabla) {
                $n += DB::table($hija)->whereIn($columna, $ids)->update([$columna => null]);

                continue;
            }

            $tieneId = in_array('id', $this->columnas($hija), true);
            $n += $tieneId
                ? $this->borrarFilas($hija, DB::table($hija)->whereIn($columna, $ids)->pluck('id')->all(), $nivel + 1)
                : DB::table($hija)->whereIn($columna, $ids)->delete();
        }

        return $n + DB::table($tabla)->whereIn('id', $ids)->delete();
    }

    /** @return list<array{0: string, 1: string}> tabla hija y su columna que apunta a `$tabla`.id */
    private function hijos(string $tabla): array
    {
        static $cache = [];

        return $cache[$tabla] ??= array_map(fn (object $r): array => [$r->hija, $r->columna], DB::select(
            "SELECT kcu.table_name AS hija, kcu.column_name AS columna
             FROM information_schema.table_constraints tc
             JOIN information_schema.key_column_usage kcu ON kcu.constraint_name = tc.constraint_name AND kcu.table_schema = tc.table_schema
             JOIN information_schema.constraint_column_usage ccu ON ccu.constraint_name = tc.constraint_name AND ccu.table_schema = tc.table_schema
             WHERE tc.constraint_type = 'FOREIGN KEY' AND ccu.table_name = ? AND ccu.column_name = 'id' AND tc.table_schema = current_schema()",
            [$tabla],
        ));
    }

    /** @return list<string> */
    private function columnas(string $tabla): array
    {
        static $cache = [];

        return $cache[$tabla] ??= Schema::getColumnListing($tabla);
    }

    // ── Ayudas ──────────────────────────────────────────────────────────────────────────────────────────────────────

    /** Un paso: en su fecha, con ✓ y la cifra que dejó o ✗ con la razón; si falla, sigue con los demás. */
    private function paso(int $n, string $titulo, string $fecha, callable $hacer, bool $servicio = false): void
    {
        $momento = CarbonImmutable::parse($fecha, 'America/Lima')->setTime(10, 0);
        Carbon::setTestNow($momento);
        CarbonImmutable::setTestNow($momento);
        $tipos = app(TipoCambioService::class);

        if (! $tipos->hayDe($momento->startOfDay())) {
            $tipos->registrar('USD', $momento->startOfDay(), '3.7400', '3.7500', OrigenTipoCambio::Manual);
        }

        $via = $servicio ? ' ·serv' : '';

        $antes = $this->c;

        try {
            $cifra = DB::transaction(fn (): string => $hacer());
            $this->line(sprintf('<fg=green>%2d · %s: %s ✓</>%s', $n, $titulo, $cifra, $via));
            $this->hechos[] = ['n' => $n, 'ok' => true];
        } catch (Throwable $e) {
            $msg = $e instanceof ValidationException ? implode(' ', $e->validator->errors()->all()) : $e->getMessage();
            $this->c = $antes; // lo del paso se deshizo con su transacción
            $this->line(sprintf('<fg=red>%2d · %s: ✗ %s</>%s', $n, $titulo, $msg, $via));

            if ($this->output->isVerbose()) {
                $this->line('     '.str_replace(base_path().'/', '', $e->getFile()).':'.$e->getLine().' · '.collect($e->getTrace())->take(4)->map(fn (array $t): string => str_replace(base_path().'/', '', ($t['file'] ?? '?')).':'.($t['line'] ?? '?'))->implode(' ← '));
            }
            $this->hechos[] = ['n' => $n, 'ok' => false];
        }
    }

    /** Un PDF de ejemplo (una página con un texto), para los adjuntos que piden las acciones. */
    private function pdf(string $nombre, string $texto): string
    {
        $ruta = storage_path('app/caso-demo');
        @mkdir($ruta, 0775, true);
        $t = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], iconv('UTF-8', 'Windows-1252//TRANSLIT', self::MARCA.' · '.$texto) ?: $texto);
        $flujo = "BT /F1 12 Tf 60 760 Td ({$t}) Tj ET";
        $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($flujo)." >>\nstream\n{$flujo}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
        $pdf = "%PDF-1.4\n";
        $pos = [];

        foreach ($objs as $i => $o) {
            $pos[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n".implode('', array_map(fn (int $p): string => sprintf("%010d 00000 n \n", $p), $pos));
        $pdf .= 'trailer << /Size '.(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        file_put_contents("{$ruta}/{$nombre}", $pdf);
        // Como lo subiría la pantalla: una copia en la carpeta temporal de subidas (los adjuntos solo aceptan de ahí).
        $subida = tempnam(sys_get_temp_dir(), 'caso-demo-');
        copy("{$ruta}/{$nombre}", $subida);

        return $subida;
    }

    private function exigir(string $clave, int $paso, ?string $porque = null): void
    {
        if (empty($this->c[$clave])) {
            throw new \RuntimeException($porque ?? "depende del paso {$paso}, que no salió.");
        }
    }

    /** Lo comprometido, ejecutado o pagado de unas partidas, con la misma pieza de las pantallas. */
    private function saldo(string $campo, array $codigos): string
    {
        $d = app(DineroDelProyecto::class)->de($this->c['proyecto']);

        return array_reduce($d['partidas'] ?? [], fn (string $s, array $p): string => in_array($p['codigo'], $codigos, true) ? bcadd($s, $p['saldo']->{$campo}, 2) : $s, '0.00');
    }

    private function version(string $tabla, int $id): int
    {
        return (int) DB::table($tabla)->where('id', $id)->value('version');
    }

    private function partyDe(string $base): ?int
    {
        $id = DB::table('parties')->where('numero_documento', self::ruc($base))->value('id');

        return $id === null ? null : (int) $id;
    }

    private function jefe(): int
    {
        return (int) (DB::table('users')->where('name', 'Rosa Quispe Herrera')->value('id') ?? $this->dev->id);
    }

    private function pen(): int
    {
        return (int) DB::table('monedas')->where('codigo', 'PEN')->value('id');
    }

    private function unidad(string $codigo): int
    {
        return (int) DB::table('unidades_medida')->where('codigo', $codigo)->value('id');
    }

    private static function ruc(string $base): string
    {
        return $base.DocumentoIdentidad::digitoVerificadorRuc($base);
    }

    private static function s(mixed $n): string
    {
        return number_format((float) $n, 2);
    }

    private static function pct(string $parte, string $total): string
    {
        return bccomp($total, '0', 2) === 0 ? '—' : bcadd(bcmul(bcdiv($parte, $total, 6), '100', 4), '0.05', 1).' %';
    }

    /** El XML de ejemplo de una factura (UBL, como el del facturador). */
    private static function xml(string $num, string $ruc, string $cliente, string $total, string $emision): string
    {
        $base = bcdiv($total, '1.18', 2);
        $igv = bcsub($total, $base, 2);
        $e = fn (string $t): string => htmlspecialchars($t, ENT_XML1);
        $empresa = DB::table('parties')->where('razon_social', 'Techquk S.A.C.')->first();

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            .'<cbc:ID>'.$num.'</cbc:ID><cbc:IssueDate>'.$emision.'</cbc:IssueDate><cbc:DocumentCurrencyCode>PEN</cbc:DocumentCurrencyCode>'
            .'<cac:AccountingSupplierParty><cac:Party><cac:PartyIdentification><cbc:ID>'.$e((string) ($empresa->numero_documento ?? '20600000001')).'</cbc:ID></cac:PartyIdentification>'
            .'<cac:PartyLegalEntity><cbc:RegistrationName>Techquk S.A.C.</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingSupplierParty>'
            .'<cac:AccountingCustomerParty><cac:Party><cac:PartyIdentification><cbc:ID>'.$e($ruc).'</cbc:ID></cac:PartyIdentification>'
            .'<cac:PartyLegalEntity><cbc:RegistrationName>'.$e($cliente).'</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingCustomerParty>'
            .'<cac:TaxTotal><cbc:TaxAmount currencyID="PEN">'.$igv.'</cbc:TaxAmount></cac:TaxTotal>'
            .'<cac:LegalMonetaryTotal><cbc:LineExtensionAmount currencyID="PEN">'.$base.'</cbc:LineExtensionAmount><cbc:PayableAmount currencyID="PEN">'.$total.'</cbc:PayableAmount></cac:LegalMonetaryTotal>'
            .'</Invoice>';
    }
}
