<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Models\Factoring;
use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Erp\Tableros\Services\MetasEmpresa;
use App\Modules\Nucleo\Enums\Catalogo;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Services\EdicionCatalogosService;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 10.3 (ficha t5-finanzas, MV-110): cobrar sin que el dinero se trabe. Las fases del SIAF de cada factura,
 * los requisitos que la entidad pide para pagar, lo que descuenta (detracción o retención del IGV, nunca las dos;
 * penalidad; garantía retenida), las gestiones y compromisos de pago, las cifras de Cobranzas, las notas de crédito y
 * débito y la venta de una factura (factoring).
 */
final class CobranzaService
{
    public const array FASES = ['conformidad' => 'Conformidad', 'entregada' => 'Factura entregada', 'devengado' => 'Devengado', 'girado' => 'Girado', 'pagado' => 'Pagado'];

    public const array MOTIVOS_NOTA = ['anulacion' => 'Anulación', 'descuento' => 'Descuento', 'devolucion' => 'Devolución', 'correccion' => 'Corrección'];

    public const array REQUISITOS_BASE = ['Acta de conformidad', 'Informe de valorización', 'Guías de remisión', 'Panel fotográfico', 'Constancia de no adeudo (CCI)'];

    public const string RETENCION_IGV = '0.03';

    public const string PARAMETRO_META = 'cobranza.meta_dias';

    public const string PARAMETRO_RECORDATORIO = 'cobranza.recordatorio_dias';

    public const string PARAMETRO_CUENTA = 'cobranza.cuenta_cobro';

    private function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    public function factura(int $id): Comprobante
    {
        $c = Comprobante::query()->findOrFail($id);

        if ($c->clase !== 'venta') {
            throw new RuntimeException('Solo las facturas de venta tienen ficha de cobranza.');
        }

        return $c;
    }

    /** Si el cliente es una entidad pública (contrato público): tiene SIAF. */
    public function esPublica(Comprobante $c): bool
    {
        return $c->contrato_id !== null && (bool) DB::table('contratos')->where('id', $c->contrato_id)->value('es_publico');
    }

    // ── SIAF ────────────────────────────────────────────────────────────────────────────────────────────────────

    /** @return array{fases: array<string, ?CarbonImmutable>, actual: ?string, texto: string, consultado: ?CarbonImmutable} */
    public function siaf(Comprobante $c): array
    {
        $fechas = DB::table('siaf_fases')->where('comprobante_id', $c->id)->pluck('fecha', 'fase');
        $fases = [];
        $actual = null;

        foreach (array_keys(self::FASES) as $f) {
            $fases[$f] = isset($fechas[$f]) ? CarbonImmutable::parse($fechas[$f]) : null;
            $actual = $fases[$f] !== null ? $f : $actual;
        }

        $siguiente = $actual === null ? 'conformidad' : (array_keys(self::FASES)[array_search($actual, array_keys(self::FASES), true) + 1] ?? null);
        $texto = $actual === null ? 'Sin conformidad todavía'
            : self::FASES[$actual].' '.$this->hace($fases[$actual]).($siguiente === null ? '' : ' · falta '.mb_strtolower(['entregada' => 'entregar la factura', 'devengado' => 'devengar', 'girado' => 'girar', 'pagado' => 'pagar'][$siguiente] ?? self::FASES[$siguiente]));

        return ['fases' => $fases, 'actual' => $actual, 'texto' => $texto, 'consultado' => $c->siaf_consultado_at === null ? null : CarbonImmutable::parse($c->siaf_consultado_at)];
    }

    private function hace(CarbonImmutable $f): string
    {
        $d = (int) $f->diffInDays($this->hoy());

        return $d === 0 ? 'hoy' : ($d === 1 ? 'ayer' : "hace {$d} días");
    }

    /** Marca una fase a mano con su fecha (sin consulta automática todavía: decisión pendiente). Vaciar la fecha la quita. */
    public function marcarFase(int $comprobanteId, string $fase, ?CarbonImmutable $fecha, string $origen = 'manual'): void
    {
        if (! isset(self::FASES[$fase])) {
            throw new RuntimeException('Fase del SIAF desconocida.');
        }

        if ($fecha === null) {
            DB::table('siaf_fases')->where('comprobante_id', $comprobanteId)->where('fase', $fase)->delete();

            return;
        }

        if ($fecha->gt($this->hoy())) {
            throw new RuntimeException('La fecha de una fase no puede ser futura.');
        }

        DB::table('siaf_fases')->updateOrInsert(['comprobante_id' => $comprobanteId, 'fase' => $fase], ['fecha' => $fecha->toDateString(), 'origen' => $origen, 'created_by' => auth()->id(), 'created_at' => now()]);
    }

    /** MV-112: la consulta oficial del expediente en el MEF (pide captcha: la resuelve la persona). */
    public const string URL_CONSULTA_MEF = 'https://apps2.mef.gob.pe/consulta-vfp-webapp/consultaExpediente.jspx';

    /** @return array{anio: string, unidad: ?string, expediente: ?string} los datos que pide la consulta del MEF */
    public function datosConsulta(Comprobante $c): array
    {
        return ['anio' => $c->emision->format('Y'), 'unidad' => $c->contrato_id === null ? null : DB::table('contratos')->where('id', $c->contrato_id)->value('unidad_ejecutora'), 'expediente' => $c->expediente_siaf];
    }

    public function unidadEjecutora(int $comprobanteId, ?string $codigo): void
    {
        $c = $this->factura($comprobanteId);
        $codigo = $codigo === null ? null : trim($codigo);

        if ($codigo !== null && $codigo !== '' && preg_match('/^\d{1,6}$/', $codigo) !== 1) {
            throw new RuntimeException('La unidad ejecutora son hasta 6 números.');
        }

        if ($c->contrato_id !== null) {
            DB::table('contratos')->where('id', $c->contrato_id)->update(['unidad_ejecutora' => $codigo === '' ? null : $codigo]);
        }
    }

    public function expediente(int $comprobanteId, ?string $numero): void
    {
        $numero = $numero === null ? null : trim($numero);

        if ($numero !== null && $numero !== '' && preg_match('/^\d{1,10}$/', $numero) !== 1) {
            throw new RuntimeException('El expediente SIAF son solo números (hasta 10).');
        }

        DB::table('comprobantes')->where('id', $comprobanteId)->update(['expediente_siaf' => $numero === '' ? null : $numero]);
    }

    /** Las facturas giradas y aún sin cobrar: el aviso de Mien. */
    public function giradas(): array
    {
        return DB::table('siaf_fases as f')->join('comprobantes as c', 'c.id', '=', 'f.comprobante_id')->where('f.fase', 'girado')->where('c.estado', 'por_cobrar')
            ->whereNotExists(fn ($q) => $q->from('siaf_fases as p')->whereColumn('p.comprobante_id', 'c.id')->where('p.fase', 'pagado'))
            ->orderBy('f.fecha')->get(['c.id', 'c.serie_numero', 'c.razon_social', 'c.saldo', 'f.fecha'])->map(fn (object $r): array => (array) $r)->all();
    }

    // ── Requisitos para cobrar ──────────────────────────────────────────────────────────────────────────────────

    /** @return list<string> */
    public function plantilla(int $contratoId): array
    {
        $p = DB::table('requisitos_plantilla')->where('contrato_id', $contratoId)->orderBy('orden')->pluck('nombre')->all();

        return $p === [] ? self::REQUISITOS_BASE : $p;
    }

    /** @param  list<string>  $nombres */
    public function guardarPlantilla(int $contratoId, array $nombres): void
    {
        $nombres = array_values(array_unique(array_filter(array_map('trim', $nombres))));
        DB::transaction(function () use ($contratoId, $nombres): void {
            DB::table('requisitos_plantilla')->where('contrato_id', $contratoId)->delete();

            foreach ($nombres as $i => $n) {
                DB::table('requisitos_plantilla')->insert(['contrato_id' => $contratoId, 'nombre' => mb_substr($n, 0, 150), 'orden' => $i + 1]);
            }
        });
    }

    /** Al facturar: la lista que pide la entidad (de la plantilla del contrato), toda en «falta». */
    public function crearRequisitos(int $comprobanteId): void
    {
        $c = Comprobante::query()->findOrFail($comprobanteId);

        if ($c->contrato_id === null || DB::table('factura_requisitos')->where('comprobante_id', $c->id)->exists()) {
            return;
        }

        foreach ($this->plantilla((int) $c->contrato_id) as $i => $n) {
            DB::table('factura_requisitos')->insert(['comprobante_id' => $c->id, 'nombre' => $n, 'orden' => $i + 1]);
        }
    }

    public function requisitos(int $comprobanteId): array
    {
        return DB::table('factura_requisitos')->where('comprobante_id', $comprobanteId)->orderBy('orden')->get()->map(fn (object $r): array => (array) $r)->all();
    }

    public function marcarRequisito(int $requisitoId, bool $entregado, ?string $nota, ?UploadedFile $archivo = null): void
    {
        $r = DB::table('factura_requisitos')->where('id', $requisitoId)->first() ?? throw new RuntimeException('El requisito no existe.');
        DB::table('factura_requisitos')->where('id', $requisitoId)->update(['estado' => $entregado ? 'entregado' : 'falta', 'nota' => $nota === null ? $r->nota : mb_substr(trim($nota), 0, 150),
            'entregado' => $entregado ? ($r->entregado ?? $this->hoy()->toDateString()) : null, 'archivo_ruta' => $archivo?->store('requisitos-cobro', 'local') ?? $r->archivo_ruta]);
    }

    public function agregarRequisito(int $comprobanteId, string $nombre): void
    {
        if (trim($nombre) === '') {
            throw new RuntimeException('Escribe el requisito.');
        }

        DB::table('factura_requisitos')->insert(['comprobante_id' => $comprobanteId, 'nombre' => mb_substr(trim($nombre), 0, 150),
            'orden' => (int) DB::table('factura_requisitos')->where('comprobante_id', $comprobanteId)->max('orden') + 1]);
    }

    /** Facturas por cobrar con requisitos que faltan (el aviso al responsable). */
    public function requisitosFaltantes(?int $responsableId = null): array
    {
        return DB::table('factura_requisitos as r')->join('comprobantes as c', 'c.id', '=', 'r.comprobante_id')->where('r.estado', 'falta')->where('c.estado', 'por_cobrar')
            ->when($responsableId !== null, fn ($q) => $q->where(fn ($w) => $w->where('c.responsable_user_id', $responsableId)->orWhereNull('c.responsable_user_id')))
            ->groupBy('c.id', 'c.serie_numero', 'c.razon_social')->selectRaw("c.id, c.serie_numero, c.razon_social, string_agg(r.nombre, ', ' order by r.orden) as faltan")
            ->get()->map(fn (object $r): array => (array) $r)->all();
    }

    // ── De lo facturado a lo que llega ──────────────────────────────────────────────────────────────────────────

    /** Retención del IGV (3 %): solo si el cliente es agente de retención y la factura no lleva detracción. Nunca las dos. */
    public function retencionQueCorresponde(Comprobante $c): string
    {
        if (bccomp((string) $c->detraccion, '0', 2) > 0 || $c->ruc === null) {
            return '0.00';
        }

        $agente = (bool) DB::table('parties')->where('numero_documento', $c->ruc)->value('es_agente_retencion');

        return $agente ? bcadd(bcmul((string) $c->total, self::RETENCION_IGV, 4), '0.005', 2) : '0.00';
    }

    /** @return array{total: string, detraccion: string, retencion: string, penalidad: string, penalidad_detalle: ?string, garantia: string, nota: string, llega: string} */
    public function desglose(Comprobante $c): array
    {
        $notas = (string) (DB::table('comprobantes')->where('referencia_id', $c->id)->where('tipo', 'nota_credito')->sum('total') ?: '0');
        $llega = bcsub(bcsub(bcsub(bcsub(bcadd((string) $c->total, $notas, 2), (string) $c->detraccion, 2), (string) $c->retencion, 2), (string) $c->penalidad, 2), (string) $c->garantia_retenida, 2);

        return ['total' => (string) $c->total, 'detraccion' => (string) $c->detraccion, 'retencion' => (string) $c->retencion, 'penalidad' => (string) $c->penalidad,
            'penalidad_detalle' => $c->penalidad_detalle, 'garantia' => (string) $c->garantia_retenida, 'nota' => $notas, 'llega' => $llega];
    }

    /** Lo que la entidad descuenta: penalidad (del contrato) y garantía retenida (10 % en vez de carta fianza). */
    public function descuentos(int $comprobanteId, string $penalidad, ?string $detalle, bool $retieneGarantia, string $garantiaPct = '10'): void
    {
        $c = $this->factura($comprobanteId);

        if ($c->estado !== 'por_cobrar') {
            throw new RuntimeException('Los descuentos se registran antes de cobrar.');
        }

        if (bccomp($penalidad, '0', 2) < 0) {
            throw new RuntimeException('La penalidad no puede ser negativa.');
        }

        $garantia = $retieneGarantia ? bcadd(bcmul((string) $c->total, bcdiv($garantiaPct, '100', 4), 4), '0.005', 2) : '0.00';
        $c->update(['penalidad' => $penalidad, 'penalidad_detalle' => bccomp($penalidad, '0', 2) > 0 ? $detalle : null, 'garantia_retenida' => $garantia,
            'garantia_estado' => bccomp($garantia, '0', 2) > 0 ? 'retenida' : null, 'retencion' => $this->retencionQueCorresponde($c)]);

        if (bccomp($this->desglose($c->refresh())['llega'], '0', 2) < 0) {
            throw new RuntimeException('Los descuentos superan lo facturado.');
        }
    }

    /** Las penalidades del contrato aún no descontadas en ninguna factura (para proponerlas). */
    public function penalidadesPendientes(Comprobante $c): array
    {
        if ($c->contrato_id === null) {
            return ['monto' => '0.00', 'detalle' => null];
        }

        $total = (string) (DB::table('contrato_penalidades')->where('contrato_id', $c->contrato_id)->sum('monto') ?: '0');
        $aplicado = (string) (DB::table('comprobantes')->where('contrato_id', $c->contrato_id)->where('id', '!=', $c->id)->sum('penalidad') ?: '0');
        $p = DB::table('contrato_penalidades')->where('contrato_id', $c->contrato_id)->orderByDesc('fecha')->first();

        return ['monto' => bccomp($total, $aplicado, 2) > 0 ? bcsub($total, $aplicado, 2) : '0.00', 'detalle' => $p === null ? null : "Penalidad por {$p->dias_atraso} días de atraso"];
    }

    /** La garantía retenida se cobra al terminar el contrato. */
    public function cobrarGarantia(int $comprobanteId, CarbonImmutable $fecha, string $cuenta): void
    {
        DB::transaction(function () use ($comprobanteId, $fecha, $cuenta): void {
            $c = Comprobante::query()->lockForUpdate()->findOrFail($comprobanteId);

            if ($c->garantia_estado !== 'retenida') {
                throw new RuntimeException('Esa factura no tiene garantía retenida por cobrar.');
            }

            DB::table('movimientos_caja')->insert(['fecha' => $fecha->toDateString(), 'tipo' => 'ingreso', 'cuenta' => $cuenta, 'monto' => $c->garantia_retenida,
                'concepto' => "Devolución de garantía retenida {$c->serie_numero} · {$c->razon_social}", 'comprobante_id' => $c->id, 'proyecto_id' => $c->proyecto_id, 'created_at' => now(), 'updated_at' => now()]);
            $c->update(['garantia_estado' => 'cobrada', 'garantia_cobrada' => $fecha->toDateString()]);
        });
    }

    /** Garantías retenidas de contratos ya culminados: reclamarlas. */
    public function garantiasPorReclamar(): array
    {
        return DB::table('comprobantes as c')->join('contratos as k', 'k.id', '=', 'c.contrato_id')->where('c.garantia_estado', 'retenida')->whereIn('k.estado', ['culminado'])
            ->groupBy('k.id', 'k.codigo', 'c.razon_social')->selectRaw('k.id, k.codigo, c.razon_social, sum(c.garantia_retenida) as monto, min(c.id) as comprobante_id')->get()->map(fn (object $r): array => (array) $r)->all();
    }

    // ── Gestión de cobranza ─────────────────────────────────────────────────────────────────────────────────────

    /**
     * MV-227: los tipos de gestión de Listas › Cobranza (todos, para leer las de antes; activos, para elegir).
     *
     * @return array<string, string>
     */
    public function tiposDeGestion(bool $soloActivos = false): array
    {
        return DB::table('tipos_gestion')->when($soloActivos, fn ($q) => $q->where('es_activo', true))->orderBy('id')->pluck('nombre', 'codigo')->all();
    }

    /** @return array<int, string> */
    public function motivosDeNoPago(): array
    {
        return DB::table('motivos_no_pago')->where('es_activo', true)->orderBy('id')->pluck('nombre', 'id')->all();
    }

    /**
     * Observación 25.9: «+ Otra» / «+ Otro motivo» agrega a la lista sin salir de la pantalla (la misma lista de
     * Directorio › Listas › Cobranza). Si ya existe con ese nombre, la devuelve. Da el código (tipo) o el id (motivo).
     */
    public function agregarALista(string $lista, string $nombre): string
    {
        $nombre = mb_substr(trim(preg_replace('/\s+/', ' ', $nombre) ?? ''), 0, 60);

        if ($nombre === '') {
            throw new RuntimeException('Escribe el nombre.');
        }

        $catalogo = $lista === 'tipos' ? Catalogo::TiposGestion : Catalogo::MotivosNoPago;
        $tabla = $catalogo->value;
        $ya = DB::table($tabla)->whereRaw('lower(unaccent(nombre)) = lower(unaccent(?))', [$nombre])->first(['id', 'codigo', 'es_activo']);

        if ($ya !== null) {
            DB::table($tabla)->where('id', $ya->id)->update(['es_activo' => true]);

            return $lista === 'tipos' ? (string) $ya->codigo : (string) $ya->id;
        }

        $base = trim(mb_substr(trim(preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($nombre))) ?? '', '_'), 0, 16), '_') ?: 'otro';
        $base = preg_match('/^[a-z]/', $base) ? $base : 'g_'.$base;
        $codigo = $base;

        for ($i = 2; DB::table($tabla)->where('codigo', $codigo)->exists(); $i++) {
            $codigo = $base.'_'.$i;
        }

        $id = app(EdicionCatalogosService::class)->crear($catalogo, $codigo, ['nombre' => $nombre]);

        return $lista === 'tipos' ? $codigo : (string) $id;
    }

    public function gestionar(int $comprobanteId, string $tipo, string $nota, CarbonImmutable $fecha, ?CarbonImmutable $compromiso = null, ?string $monto = null, ?int $motivo = null, ?CarbonImmutable $proximo = null): void
    {
        if ($tipo !== 'recordatorio' && ! array_key_exists($tipo, $this->tiposDeGestion())) {
            throw new RuntimeException('Tipo de gestión desconocido.');
        }

        if (trim($nota) === '') {
            throw new RuntimeException('Anota qué pasó.');
        }

        if ($tipo === 'compromiso' && ($compromiso === null || $monto === null || bccomp($monto, '0', 2) <= 0)) {
            throw new RuntimeException('El compromiso de pago lleva fecha y monto.');
        }

        DB::table('cobranza_gestiones')->insert(['comprobante_id' => $comprobanteId, 'fecha' => $fecha->toDateString(), 'tipo' => $tipo, 'nota' => mb_substr(trim($nota), 0, 300),
            'compromiso_fecha' => $compromiso?->toDateString(), 'compromiso_monto' => $tipo === 'compromiso' ? $monto : null, 'compromiso_estado' => $tipo === 'compromiso' ? 'pendiente' : null, 'motivo_no_pago_id' => $motivo,
            'proximo_fecha' => $tipo === 'compromiso' ? null : $proximo?->toDateString(), 'created_by' => auth()->id(), 'created_at' => now()]);
    }

    public function gestiones(int $comprobanteId): array
    {
        return DB::table('cobranza_gestiones as g')->leftJoin('users as u', 'u.id', '=', 'g.created_by')->leftJoin('motivos_no_pago as m', 'm.id', '=', 'g.motivo_no_pago_id')->where('g.comprobante_id', $comprobanteId)->orderByDesc('g.fecha')->orderByDesc('g.id')
            ->get(['g.*', 'u.name', 'm.nombre as motivo'])->map(fn (object $g): array => (array) $g)->all();
    }

    /** Compromisos de pago que llegaron a su fecha sin cobro (aviso en Mien). */
    public function compromisosVencidos(): array
    {
        return DB::table('cobranza_gestiones as g')->join('comprobantes as c', 'c.id', '=', 'g.comprobante_id')->where('g.tipo', 'compromiso')->where('g.compromiso_estado', 'pendiente')
            ->where('g.compromiso_fecha', '<', $this->hoy()->toDateString())->where('c.estado', 'por_cobrar')
            ->get(['c.id', 'c.serie_numero', 'c.razon_social', 'g.compromiso_fecha', 'g.compromiso_monto'])->map(fn (object $r): array => (array) $r)->all();
    }

    /** Facturas que vencen en los próximos N días (parámetro): recordar el cobro. */
    public function porVencer(): array
    {
        $dias = app(ParametrosService::class)->entero(self::PARAMETRO_RECORDATORIO);

        return DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('tipo', '!=', 'nota_credito')
            ->whereBetween('vencimiento', [$this->hoy()->toDateString(), $this->hoy()->addDays($dias)->toDateString()])->orderBy('vencimiento')
            ->get(['id', 'serie_numero', 'razon_social', 'saldo', 'vencimiento'])->map(fn (object $r): array => (array) $r)->all();
    }

    /** Al cobrar: los compromisos pendientes quedan cumplidos (o incumplidos si ya habían pasado). */
    public function alCobrar(int $comprobanteId, CarbonImmutable $fecha): void
    {
        DB::table('cobranza_gestiones')->where('comprobante_id', $comprobanteId)->where('compromiso_estado', 'pendiente')->where('compromiso_fecha', '>=', $fecha->toDateString())->update(['compromiso_estado' => 'cumplido']);
        DB::table('cobranza_gestiones')->where('comprobante_id', $comprobanteId)->where('compromiso_estado', 'pendiente')->update(['compromiso_estado' => 'incumplido']);

        if (array_key_exists('pagado', DB::table('siaf_fases')->where('comprobante_id', $comprobanteId)->pluck('fecha', 'fase')->all()) === false && $this->esPublica(Comprobante::query()->findOrFail($comprobanteId))) {
            $this->marcarFase($comprobanteId, 'pagado', $fecha->min($this->hoy()));
        }
    }

    // ── Cifras de Cobranzas ─────────────────────────────────────────────────────────────────────────────────────

    /** Cuándo se espera cobrar una factura: girada (3 días), compromiso, devengada (15 días) o su vencimiento. */
    public function seEspera(object $c): CarbonImmutable
    {
        $fases = DB::table('siaf_fases')->where('comprobante_id', $c->id)->pluck('fecha', 'fase');
        $compromiso = DB::table('cobranza_gestiones')->where('comprobante_id', $c->id)->where('compromiso_estado', 'pendiente')->where('compromiso_fecha', '>=', $this->hoy()->toDateString())->min('compromiso_fecha');
        $f = match (true) {
            isset($fases['girado']) => CarbonImmutable::parse($fases['girado'])->addDays(3),
            $compromiso !== null => CarbonImmutable::parse($compromiso),
            isset($fases['devengado']) => CarbonImmutable::parse($fases['devengado'])->addDays(15),
            default => CarbonImmutable::parse($c->vencimiento),
        };

        return $f->lt($this->hoy()) ? $this->hoy()->addDays(isset($fases['devengado']) ? 7 : 30) : $f;
    }

    /**
     * @return array<string, mixed>
     */
    public function cifras(?string $tramo = null, ?string $cliente = null): array
    {
        $hoy = $this->hoy();
        $abiertas = DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('tipo', '!=', 'nota_credito')->get();
        $tramos = ['al_dia' => ['Al día', '0'], '1_30' => ['1–30 días', '0'], '31_60' => ['31–60', '0'], '61_90' => ['61–90', '0'], 'mas_90' => ['+90', '0']];
        $clientes = [];
        $mes = ['este' => '0', 'siguiente' => '0'];
        $filas = [];

        foreach ($abiertas as $c) {
            $atraso = (int) CarbonImmutable::parse($c->vencimiento)->diffInDays($hoy, false);
            $t = $atraso <= 0 ? 'al_dia' : ($atraso <= 30 ? '1_30' : ($atraso <= 60 ? '31_60' : ($atraso <= 90 ? '61_90' : 'mas_90')));
            $tramos[$t][1] = bcadd($tramos[$t][1], (string) $c->saldo, 2);
            $clave = (string) ($c->ruc ?? $c->razon_social);
            $clientes[$clave] ??= ['ruc' => $c->ruc, 'razon_social' => $c->razon_social, 'debe' => '0', 'vencido' => '0', 'facturas' => 0];
            $clientes[$clave]['debe'] = bcadd($clientes[$clave]['debe'], (string) $c->saldo, 2);
            $clientes[$clave]['vencido'] = $atraso > 0 ? bcadd($clientes[$clave]['vencido'], (string) $c->saldo, 2) : $clientes[$clave]['vencido'];
            $clientes[$clave]['facturas']++;
            $espera = $this->seEspera($c);
            $mes['este'] = $espera->isSameMonth($hoy) ? bcadd($mes['este'], (string) $c->saldo, 2) : $mes['este'];
            $mes['siguiente'] = $espera->isSameMonth($hoy->addMonthNoOverflow()) ? bcadd($mes['siguiente'], (string) $c->saldo, 2) : $mes['siguiente'];

            // Observación 19.3: «vencido» junta los tramos con atraso (lo mismo que la cifra «Vencido»).
            if (($tramo === null || $tramo === $t || ($tramo === 'vencido' && $t !== 'al_dia')) && ($cliente === null || $cliente === $clave)) {
                $filas[] = ['id' => (int) $c->id, 'tramo' => $t, 'atraso' => $atraso, 'espera' => $espera] + (array) $c;
            }
        }

        foreach ($clientes as $clave => &$k) {
            $k['tarda'] = $this->diasPromedio($k['ruc'], $k['razon_social']);
        }

        unset($k);
        uasort($clientes, fn (array $a, array $b): int => bccomp($b['debe'], $a['debe'], 2));
        usort($filas, fn (array $a, array $b): int => $b['atraso'] <=> $a['atraso']);
        $vencidas = $abiertas->filter(fn ($c) => CarbonImmutable::parse($c->vencimiento)->lt($hoy));

        return [
            'por_cobrar' => bcadd((string) ($abiertas->sum('saldo') ?: '0'), '0', 2), 'facturas' => $abiertas->count(),
            'vencido' => bcadd((string) ($vencidas->sum('saldo') ?: '0'), '0', 2), 'vencidas' => $vencidas->count(),
            'garantias' => bcadd((string) ($this->consultaGarantias()->sum('garantia_retenida') ?: '0'), '0', 2),
            'mes' => $mes, 'dias' => $this->diasPromedio(), // MV-142: la meta de días de cobro es la de «Metas del año»; si Gerencia no la fijó, el parámetro de siempre.
            'meta' => (int) (app(MetasEmpresa::class)->valor((int) now('America/Lima')->year, 'cobranza') ?? app(ParametrosService::class)->entero(self::PARAMETRO_META)),
            'tramos' => $tramos, 'clientes' => $clientes, 'filas' => $filas,
        ];
    }

    /** Días promedio de cobro (emisión a cobro) de lo cobrado en 12 meses; de un cliente si se da. */
    public function diasPromedio(?string $ruc = null, ?string $razon = null, ?bool $publico = null): ?int
    {
        $d = DB::query()->fromSub($this->consultaDiasCobro($ruc, $razon, $publico), 't')->avg('d');

        return $d === null ? null : (int) round((float) $d);
    }

    /** Observación 19.3: las facturas con garantía retenida (la cifra «Garantías retenidas» y su «De dónde sale»). */
    public function consultaGarantias(): Builder
    {
        return DB::table('comprobantes')->where('garantia_estado', 'retenida');
    }

    /**
     * Observación 19.3: lo cobrado en 12 meses, una fila por factura con `d` = días de la emisión al primer cobro (la base de
     * `diasPromedio` y de su «De dónde sale»).
     */
    public function consultaDiasCobro(?string $ruc = null, ?string $razon = null, ?bool $publico = null): Builder
    {
        return DB::table('comprobantes as c')
            // Observación 25.9: «Tardan en pagar» separa el Estado (contrato público) de los privados.
            ->when($publico !== null, fn ($w) => $w->whereRaw($publico ? 'exists (select 1 from contratos k where k.id = c.contrato_id and k.es_publico)' : 'not exists (select 1 from contratos k where k.id = c.contrato_id and k.es_publico)'))->join('movimientos_caja as m', fn ($j) => $j->on('m.comprobante_id', '=', 'c.id')->where('m.tipo', '=', 'ingreso'))
            ->where('c.clase', 'venta')->where('c.estado', 'cobrado')->where('c.tipo', '!=', 'nota_credito')->where('c.emision', '>=', $this->hoy()->subYear()->toDateString())
            ->when($ruc !== null, fn ($w) => $w->where('c.ruc', $ruc))->when($ruc === null && $razon !== null, fn ($w) => $w->where('c.razon_social', $razon))
            ->groupBy('c.id', 'c.emision')->selectRaw('min(m.fecha) - c.emision as d');
    }

    // ── Notas de crédito y débito ───────────────────────────────────────────────────────────────────────────────

    /**
     * Una nota sobre una factura emitida. La de crédito se guarda en negativo (baja lo facturado del proyecto) y baja el
     * saldo de la factura; la de débito es otro documento por cobrar.
     */
    public function nota(int $facturaId, string $tipo, string $motivo, string $serieNumero, string $subtotal, CarbonImmutable $emision, string $detalle): Comprobante
    {
        return DB::transaction(function () use ($facturaId, $tipo, $motivo, $serieNumero, $subtotal, $emision, $detalle): Comprobante {
            $f = Comprobante::query()->lockForUpdate()->findOrFail($facturaId);

            if (! in_array($tipo, ['nota_credito', 'nota_debito'], true) || ! isset(self::MOTIVOS_NOTA[$motivo])) {
                throw new RuntimeException('Tipo o motivo de nota desconocido.');
            }

            if (bccomp($subtotal, '0', 2) <= 0) {
                throw new RuntimeException('El monto de la nota va mayor que cero (sin IGV).');
            }

            $igv = app(FinanzasService::class)->igv($subtotal);
            $total = bcadd($subtotal, $igv, 2);
            $credito = $tipo === 'nota_credito';

            if ($credito && bccomp($total, (string) $f->saldo, 2) > 0) {
                throw new RuntimeException('La nota de crédito no puede pasar lo que falta cobrar de la factura (S/ '.number_format((float) $f->saldo, 2).').');
            }

            $signo = $credito ? '-1' : '1';
            $nota = Comprobante::query()->create([
                'clase' => 'venta', 'tipo' => $tipo, 'serie_numero' => mb_substr(trim($serieNumero), 0, 30), 'ruc' => $f->ruc, 'razon_social' => $f->razon_social,
                'emision' => $emision->toDateString(), 'vencimiento' => $credito ? $emision->toDateString() : $emision->addDays(30)->toDateString(),
                'subtotal' => bcmul($subtotal, $signo, 2), 'igv' => bcmul($igv, $signo, 2), 'total' => bcmul($total, $signo, 2), 'detraccion' => 0,
                'proyecto_id' => $f->proyecto_id, 'contrato_id' => $f->contrato_id, 'origen' => 'manual', 'estado' => $credito ? 'cobrado' : 'por_cobrar', 'saldo' => $credito ? 0 : $total,
                'referencia_id' => $f->id, 'motivo_nota' => $motivo, 'sunat_detalle' => mb_substr($detalle, 0, 200),
            ]);

            if ($credito) {
                $saldo = bcsub((string) $f->saldo, $total, 2);
                $f->update(['saldo' => $saldo, 'estado' => bccomp($saldo, '0', 2) === 0 ? ($motivo === 'anulacion' ? 'anulado' : 'cobrado') : 'por_cobrar',
                    'detraccion' => bccomp($saldo, '0', 2) === 0 ? 0 : $f->detraccion]);
            }

            return $nota;
        });
    }

    // ── Factoring ───────────────────────────────────────────────────────────────────────────────────────────────

    /** @return array{base: string, adelanto: string, costo: string, margen_antes: ?string, margen_despues: ?string} */
    public function simularFactoring(int $comprobanteId, string $adelantoPct, string $tasaMensualPct, int $plazoDias): array
    {
        $c = $this->factura($comprobanteId);
        $base = bcsub(bcsub((string) $c->saldo, (string) $c->detraccion, 2), bcadd((string) $c->retencion, bcadd((string) $c->penalidad, (string) $c->garantia_retenida, 2), 2), 2);
        $adelanto = bcadd(bcmul($base, bcdiv($adelantoPct, '100', 6), 4), '0.005', 2);
        $costo = bcadd(bcmul(bcmul($adelanto, bcdiv($tasaMensualPct, '100', 6), 6), bcdiv((string) $plazoDias, '30', 6), 4), '0.005', 2);
        $r = $c->proyecto_id === null ? null : app(FinanzasService::class)->resultado((int) $c->proyecto_id);
        $despues = $r === null || bccomp($r['facturado'], '0', 2) <= 0 ? null : bcmul(bcdiv(bcsub($r['margen_real'], $costo, 2), $r['facturado'], 6), '100', 1);

        return ['base' => $base, 'adelanto' => $adelanto, 'costo' => $costo, 'margen_antes' => $r['margen_pct'] ?? null, 'margen_despues' => $despues];
    }

    /**
     * La cesión: entra el adelanto menos el costo financiero, que se carga al proyecto como gasto (en su partida de gastos
     * generales). Al pagar la entidad, el banco cobra y Techquk recibe el saldo retenido (cerrarFactoring).
     */
    public function ceder(int $comprobanteId, string $financiera, string $adelantoPct, string $tasaMensualPct, int $plazoDias, CarbonImmutable $fecha, string $cuenta): Factoring
    {
        return DB::transaction(function () use ($comprobanteId, $financiera, $adelantoPct, $tasaMensualPct, $plazoDias, $fecha, $cuenta): Factoring {
            $c = Comprobante::query()->lockForUpdate()->findOrFail($comprobanteId);

            if ($c->estado !== 'por_cobrar' || $c->cedida) {
                throw new RuntimeException('Solo se cede una factura por cobrar y no cedida.');
            }

            if (bccomp($adelantoPct, '0', 2) <= 0 || bccomp($adelantoPct, '100', 2) > 0 || bccomp($tasaMensualPct, '0', 2) < 0 || $plazoDias <= 0) {
                throw new RuntimeException('Revisa el % de adelanto (1 a 100), la tasa y el plazo.');
            }

            $s = $this->simularFactoring($c->id, $adelantoPct, $tasaMensualPct, $plazoDias);
            $f = Factoring::query()->create(['comprobante_id' => $c->id, 'financiera' => trim($financiera), 'adelanto_pct' => $adelantoPct, 'tasa_mensual_pct' => $tasaMensualPct,
                'plazo_dias' => $plazoDias, 'monto' => $s['base'], 'adelanto' => $s['adelanto'], 'costo' => $s['costo'], 'fecha' => $fecha->toDateString(), 'estado' => 'vigente',
                'created_by' => auth()->id(), 'created_at' => now()]);
            DB::table('movimientos_caja')->insert(['fecha' => $fecha->toDateString(), 'tipo' => 'ingreso', 'cuenta' => $cuenta, 'monto' => bcsub($s['adelanto'], $s['costo'], 2),
                'concepto' => "Factoring {$c->serie_numero} · adelanto de {$f->financiera} (menos costo financiero)", 'comprobante_id' => $c->id, 'proyecto_id' => $c->proyecto_id, 'created_at' => now(), 'updated_at' => now()]);

            if ($c->proyecto_id !== null && bccomp($s['costo'], '0', 2) > 0) {
                $partida = DB::table('partidas_control')->where('proyecto_id', $c->proyecto_id)->where('es_hoja', true)->where('es_activa', true)
                    ->orderByDesc('es_gastos_generales')->orderByDesc('es_no_presupuestado')->value('id')
                    ?? DB::table('partidas_control')->where('proyecto_id', $c->proyecto_id)->where('es_gastos_generales', true)->value('id');
                $imp = app(ImputacionService::class);
                $imp->destinar($f, app(PartidasService::class)->destino((int) $partida, null, "Costo financiero del factoring de {$c->serie_numero}"), Calendario::ahora(), 'PEN');
                $imp->mover($f, MomentoImputacion::Comprometido, $s['costo']);
                $imp->mover($f, MomentoImputacion::Ejecutado, $s['costo']);
            }

            $c->update(['cedida' => true]);

            return $f;
        });
    }

    /** La entidad pagó al banco: la factura queda cobrada y entra lo que el banco había retenido. */
    public function cerrarFactoring(int $comprobanteId, CarbonImmutable $fecha, string $cuenta): void
    {
        DB::transaction(function () use ($comprobanteId, $fecha, $cuenta): void {
            $c = Comprobante::query()->lockForUpdate()->findOrFail($comprobanteId);
            $f = Factoring::query()->where('comprobante_id', $c->id)->where('estado', 'vigente')->first() ?? throw new RuntimeException('Esa factura no tiene una cesión vigente.');
            $resto = bcsub((string) $f->monto, (string) $f->adelanto, 2);

            if (bccomp($resto, '0', 2) > 0) {
                DB::table('movimientos_caja')->insert(['fecha' => $fecha->toDateString(), 'tipo' => 'ingreso', 'cuenta' => $cuenta, 'monto' => $resto,
                    'concepto' => "Factoring {$c->serie_numero} · saldo devuelto por {$f->financiera}", 'comprobante_id' => $c->id, 'proyecto_id' => $c->proyecto_id, 'created_at' => now(), 'updated_at' => now()]);
            }

            if (bccomp((string) $c->detraccion, '0', 2) > 0) {
                DB::table('movimientos_caja')->insert(['fecha' => $fecha->toDateString(), 'tipo' => 'ingreso', 'cuenta' => FinanzasService::CUENTAS[2], 'monto' => $c->detraccion,
                    'concepto' => "Detracción {$c->serie_numero}", 'comprobante_id' => $c->id, 'proyecto_id' => $c->proyecto_id, 'created_at' => now(), 'updated_at' => now()]);
            }

            $f->update(['estado' => 'cerrada', 'cerrada' => $fecha->toDateString()]);
            $c->update(['estado' => 'cobrado', 'saldo' => 0]);
            $this->alCobrar($c->id, $fecha);
        });
    }

    // ── Estado de cuenta del cliente ────────────────────────────────────────────────────────────────────────────

    /** El estado de cuenta del cliente en PDF: sus comprobantes (pagados y pendientes), saldo, garantías y la cuenta. */
    public function estadoDeCuentaPdf(string $ruc): string
    {
        $hoy = $this->hoy();
        $docs = DB::table('comprobantes')->where('clase', 'venta')->where('ruc', $ruc)->where('estado', '!=', 'anulado')->orderBy('emision')->get();

        if ($docs->isEmpty()) {
            throw new RuntimeException('Ese cliente no tiene comprobantes.');
        }

        $filas = $docs->map(function (object $c) use ($hoy): array {
            $dias = (int) CarbonImmutable::parse($c->vencimiento)->diffInDays($hoy, false);
            $estado = match (true) {
                $c->tipo === 'nota_credito' => ['aplicada', 'ok'],
                $c->estado === 'cobrado' => ['pagada', 'ok'],
                $c->cedida => ['cedida (factoring)', ''],
                $dias > 0 => ["vencida hace {$dias} d", 'venc'],
                default => ['en trámite', ''],
            };

            return ['tipo' => ['nota_credito' => 'NC', 'nota_debito' => 'ND'][$c->tipo] ?? 'Factura', 'serie' => $c->serie_numero, 'emision' => CarbonImmutable::parse($c->emision)->format('d/m/Y'),
                'vence' => CarbonImmutable::parse($c->vencimiento)->format('d/m/Y'), 'total' => $c->total, 'saldo' => $c->saldo, 'estado' => $estado[0], 'clase' => $estado[1]];
        })->all();
        $empresa = app(EmpresaService::class)->datos();
        $html = view('finanzas::pdf.estado-cuenta', ['filas' => $filas, 'hoy' => $hoy, 'cliente' => $docs->last()->razon_social, 'ruc' => $ruc,
            'saldo' => bcadd((string) ($docs->where('estado', 'por_cobrar')->sum('saldo') ?: '0'), '0', 2), 'garantias' => bcadd((string) ($docs->where('garantia_estado', 'retenida')->sum('garantia_retenida') ?: '0'), '0', 2),
            'empresa' => $empresa->razonSocial ?? 'Techquk S.A.C.', 'rucEmpresa' => $empresa->ruc ?? '—', 'cuenta' => app(ParametrosService::class)->texto(self::PARAMETRO_CUENTA)])->render();

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false])->loadHTML($html)->setPaper('a4')->output();
    }
}
