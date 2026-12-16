<?php

declare(strict_types=1);

namespace App\Modules\Crm\Campanias\Services;

use App\Modules\Crm\Actividades\Services\ActividadesService;
use App\Modules\Crm\Campanias\Models\Campania;
use App\Modules\Crm\Campanias\Models\Lead;
use App\Modules\Crm\Cotizaciones\CotizacionesServiceProvider;
use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Erp\Presupuestos\Services\DineroDelProyecto;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Erp\Proyectos\Services\VentaDelProyecto;
use App\Modules\Nucleo\Cifras\SaldoEnTarjeta;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * MVP rápido (observación 7.6, MV-079, ficha t1-campanias): las campañas con su retorno y las campañas a los propios
 * clientes. Retorno = margen de lo ganado ÷ lo gastado. Lo gastado es la suma de gastos reales (gastos directos del
 * centro de costo Comercial, rubro «Publicidad y ferias», vinculados a la campaña). El margen de lo ganado sale del
 * proyecto de cada oportunidad ganada: el real del cierre si ya cerró; si no, el previsto (marcado así).
 */
final readonly class CampaniasService
{
    public const string RUBRO = 'Publicidad y ferias';

    public const string CENTRO_COSTO = 'COM';

    /** Volver a vender: la garantía vence en estos días o menos. */
    public const int DIAS_GARANTIA = 90;

    /** Volver a vender: instalado hace estos años o más. */
    public const int ANIOS_RENOVACION = 3;

    /** Estimados de Volver a vender (supuestos): mantenimiento = 10 % de lo vendido; renovación = 60 %; otra línea, fijo. */
    public const array ESTIMADOS = ['mantenimiento' => '0.10', 'renovacion' => '0.60', 'otra_linea' => '40000.00', 'sin_venta' => '150000.00'];

    /** El seguimiento por defecto de una campaña a clientes (editable). */
    public const array SEGUIMIENTO = [
        ['dia' => 1, 'canal' => 'correo', 'texto' => 'Hola, {cliente}. En Techquk queremos ofrecerle {oferta} para {proyecto}. ¿Le enviamos la propuesta?'],
        ['dia' => 3, 'canal' => 'whatsapp', 'texto' => 'Hola, {cliente}: le escribimos por la propuesta de {oferta} que le enviamos por correo. ¿Conversamos esta semana?'],
        ['dia' => 7, 'canal' => 'llamada', 'texto' => 'Llamar a {cliente} para cerrar la propuesta de {oferta}.'],
    ];

    public const array GRUPOS = [
        'garantia' => ['Garantía por vencer en 90 días', 'Ofrecer mantenimiento preventivo', 'mantenimiento preventivo'],
        'renovacion' => ['Instalado hace 3 años o más', 'Ofrecer renovación de equipos', 'la renovación de sus equipos'],
        'una_linea' => ['Solo nos compraron de una línea', 'Ofrecer otra línea', 'una solución de otra línea'],
    ];

    /** Observación 24.1 (MV-207): el orden de las tarjetas de campaña (por defecto, las más recientes). */
    public const array ORDENES = ['recientes' => 'Más recientes', 'retorno' => 'Mejor retorno', 'contactos' => 'Más contactos'];

    public const array ESTADOS = ['' => 'Todas', 'en_curso' => 'En curso', 'planificada' => 'Planificada', 'terminada' => 'Terminada'];

    public const array RESULTADOS = ['valio' => 'Valió la pena (1× o más)', 'no_vuelve' => 'Todavía no vuelve', 'sin_atender' => 'Con contactos sin atender'];

    /**
     * Observación 24.1 (MV-207): las tarjetas que pasan los filtros de la columna izquierda, en su orden, y las opciones
     * de cada filtro con su cantidad (contadas sobre todas las del periodo). Dentro de un grupo, cualquiera de las
     * marcadas; entre grupos, todas.
     *
     * @param  list<array<string, mixed>>  $tarjetas
     * @param  list<string>  $resultado
     * @param  list<string>  $tipos
     * @return array{tarjetas: list<array<string, mixed>>, estados: array<string, array{etiqueta: string, cantidad: int}>, resultados: array<string, array{etiqueta: string, cantidad: int}>, tipos: array<string, array{etiqueta: string, cantidad: int}>}
     */
    public function filtrar(array $tarjetas, string $estado, array $resultado, array $tipos, string $buscar, string $orden): array
    {
        $cumple = fn (array $t, string $r): bool => match ($r) {
            'valio' => $t['retorno'] !== null && (float) $t['retorno'] >= 1,
            'no_vuelve' => $t['retorno'] !== null && (float) $t['retorno'] < 1,
            'sin_atender' => $t['sinAtender'] > 0,
            default => false,
        };
        $cuenta = fn (callable $f): int => count(array_filter($tarjetas, $f));
        $texto = Str::lower(Str::ascii(trim($buscar)));
        $pasan = array_values(array_filter($tarjetas, fn (array $t): bool => ($estado === '' || $t['estado'] === $estado)
            && ($resultado === [] || array_filter($resultado, fn (string $r): bool => $cumple($t, $r)) !== [])
            && ($tipos === [] || in_array($t['claveTipo'], $tipos, true))
            && ($texto === '' || str_contains(Str::lower(Str::ascii($t['nombre'].' '.$t['tipo'])), $texto))));

        if ($orden !== 'recientes') {
            usort($pasan, fn (array $a, array $b): int => $orden === 'retorno' ? (float) ($b['retorno'] ?? -INF) <=> (float) ($a['retorno'] ?? -INF) : $b['contactos'] <=> $a['contactos']);
        }

        $opciones = fn (array $lista, callable $f): array => array_combine(array_keys($lista), array_map(fn (string $k, string $e): array => ['etiqueta' => $e, 'cantidad' => $cuenta(fn (array $t): bool => $f($t, $k))], array_map(strval(...), array_keys($lista)), $lista));

        return ['tarjetas' => $pasan,
            'estados' => $opciones(self::ESTADOS, fn (array $t, string $k): bool => $k === '' || $t['estado'] === $k),
            'resultados' => $opciones(self::RESULTADOS, $cumple),
            'tipos' => $opciones(Campania::TIPOS, fn (array $t, string $k): bool => $t['claveTipo'] === $k)];
    }

    /** Observación 23.3 (MV-202): dónde empieza el periodo común de la caja (este mes, el trimestre o el año, hasta hoy). */
    public static function inicioDe(string $periodo): CarbonImmutable
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        return match ($periodo) {
            'mes' => $hoy->startOfMonth(),
            'anio' => $hoy->startOfYear(),
            default => $hoy->startOfQuarter(),
        };
    }

    /**
     * Las cinco cifras del periodo y una tarjeta por campaña. Observación 23.3 (MV-202): las campañas del periodo son
     * las que siguen vivas desde su inicio (sin fin o que terminan después), las planificadas incluidas (al final); las
     * cifras suman esas mismas tarjetas.
     *
     * @return array{cifras: array<string, mixed>, tarjetas: list<array<string, mixed>>}
     */
    public function retorno(string $periodo = 'anio'): array
    {
        $inicio = self::inicioDe($periodo)->toDateString();
        $tarjetas = Campania::query()->where(fn ($q) => $q->whereNull('hasta')->orWhere('hasta', '>=', $inicio))->orderByDesc('desde')->get()
            ->map(fn (Campania $c): array => $this->tarjeta($c))->sortBy(fn (array $t): int => $t['estado'] === 'planificada' ? 1 : 0)->values()->all();
        $suma = fn (string $k): string => array_reduce($tarjetas, fn (string $t, array $x): string => bcadd($t, (string) $x[$k], 2), '0.00');
        $contactos = array_sum(array_column($tarjetas, 'contactos'));
        $oportunidades = array_sum(array_column($tarjetas, 'oportunidades'));
        $gastado = $suma('gastado');
        $margen = $suma('margen');

        return ['cifras' => [
            'gastado' => $gastado, 'presupuesto' => $suma('presupuesto'), 'contactos' => $contactos,
            'porContacto' => $contactos === 0 ? null : bcdiv($gastado, (string) $contactos, 2),
            'oportunidades' => $oportunidades, 'tasa' => $contactos === 0 ? '0' : number_format($oportunidades * 100 / $contactos, 0),
            'ganado' => $suma('ganado'), 'proyectos' => array_sum(array_column($tarjetas, 'ganadas')), 'margen' => $margen,
            'retorno' => bccomp($gastado, '0', 2) > 0 ? number_format((float) $margen / (float) $gastado, 1, '.', '') : null, 'periodo' => $periodo, 'campanias' => count($tarjetas),
            // Observación 9.11: lo esperado de todas las abiertas de las campañas.
            'esperado' => bccomp($gastado, '0', 2) > 0 ? number_format((float) $suma('esperadoAporte') / (float) $gastado, 1, '.', '') : null,
            'ganadas' => array_sum(array_column($tarjetas, 'ganadas')), 'abiertas' => array_sum(array_map(fn (array $t): int => count($t['esperadoDetalle']), $tarjetas)),
        ], 'tarjetas' => $tarjetas];
    }

    /** @return array<string, mixed> */
    public function tarjeta(Campania $c): array
    {
        $leads = Lead::query()->where('campania_id', $c->id)->get(['id', 'oportunidad_id', 'estado', 'created_at']);
        $ops = $leads->pluck('oportunidad_id')->filter()->values()->all();
        $ganadas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->whereIn('o.id', $ops === [] ? [0] : $ops)->where('e.codigo', 'ganada')->get(['o.id', 'o.monto_estimado']);
        $margen = '0.00';
        $previsto = false;

        foreach ($ganadas as $g) {
            $m = $this->margenDeOportunidad((int) $g->id);
            $margen = bcadd($margen, $m['monto'] ?? '0', 2);
            $previsto = $previsto || $m['previsto'];
        }

        $gastado = (string) (DB::table('campania_gastos as cg')->join('gastos_empresa as g', 'g.id', '=', 'cg.gasto_id')->where('cg.campania_id', $c->id)->sum('g.comprometido') ?: '0');
        $gastado = bcadd($gastado, '0', 2);
        $presupuesto = $c->presupuesto === null ? '0.00' : (string) $c->presupuesto;
        $sinAtender = $leads->where('estado', 'nuevo')->filter(fn ($l): bool => $l->created_at->lt(Calendario::ahora()->subDays(LeadsService::DIAS_SIN_ATENDER)))->count();

        // Observación 9.9: los que llegaron, nuevos o ya registrados (los unidos a un lead u oportunidad abierta también).
        $contactos = $this->contactosDe(['campania_id' => $c->id]);

        $esperado = $this->esperado($ops, $gastado);

        return [
            'esperado' => $esperado['veces'], 'esperadoDetalle' => $esperado['detalle'], 'esperadoAporte' => $esperado['aporte'],
            'id' => $c->id, 'nombre' => $c->nombre, 'tipo' => Campania::TIPOS[$c->tipo] ?? $c->tipo, 'claveTipo' => $c->tipo,
            'contactos' => $contactos['total'], 'nuevos' => $contactos['nuevos'], 'yaRegistrados' => $contactos['ya'], 'listaRegistrados' => $contactos['lista'],
            'porContactoNuevo' => $contactos['nuevos'] > 0 && bccomp($gastado, '0', 2) > 0 ? bcdiv($gastado, (string) $contactos['nuevos'], 2) : null,
            'oportunidades' => count($ops), 'ganadas' => $ganadas->count(),
            'ganado' => bcadd((string) ($ganadas->sum('monto_estimado') ?: '0'), '0', 2), 'margen' => $margen, 'margenPrevisto' => $previsto,
            'gastado' => $gastado, 'presupuesto' => $presupuesto, 'sePaso' => bccomp($gastado, $presupuesto, 2) > 0,
            'retorno' => bccomp($gastado, '0', 2) > 0 ? number_format((float) $margen / (float) $gastado, 1, '.', '') : null, 'sinAtender' => $sinAtender,
            'destinatarios' => (int) DB::table('campania_destinatarios')->where('campania_id', $c->id)->count(),
            // Observación 23.2 (MV-201): la cabecera de la tarjeta («Feria o evento · 10 al 12 de octubre», estado en pastilla).
            'estado' => $this->estado($c), 'fechas' => self::fechas($c->desde?->toDateString(), $c->hasta?->toDateString()), 'empieza' => $c->desde?->format('d/m'),
            'conPresupuesto' => $c->presupuesto !== null && bccomp((string) $c->presupuesto, '0', 2) > 0,
        ];
    }

    /**
     * Observación 23.2 (MV-201): las fechas de una campaña en palabras: «10 al 12 de octubre», «noviembre» (el mes
     * entero), «todo el año», «1 de agosto al 31 de diciembre» o «desde el 1 de octubre».
     */
    public static function fechas(?string $desde, ?string $hasta): string
    {
        if ($desde === null) {
            return 'sin fechas';
        }

        $m = SaldoEnTarjeta::MESES;
        $d = CarbonImmutable::parse($desde);
        $dia = fn (CarbonImmutable $f): string => $f->day.' de '.$m[$f->month - 1];

        if ($hasta === null) {
            return 'desde el '.$dia($d);
        }

        $h = CarbonImmutable::parse($hasta);

        return match (true) {
            $d->isSameDay($d->startOfYear()) && $h->isSameDay($d->endOfYear()) => 'todo el año',
            $d->isSameDay($d->startOfMonth()) && $h->isSameDay($d->endOfMonth()) => $m[$d->month - 1],
            $d->isSameDay($h) => $dia($d),
            $d->isSameMonth($h) => $d->day.' al '.$dia($h),
            default => $dia($d).' al '.$dia($h).($d->year !== $h->year ? ' de '.$h->year : ''),
        };
    }

    /**
     * El margen de una oportunidad ganada, con el mismo cálculo del resto del sistema: el real del cierre del proyecto
     * si ya cerró; si no, el previsto del proyecto (venta − presupuestado).
     *
     * @return array{monto: ?string, previsto: bool}
     */
    public function margenDeOportunidad(int $oportunidadId): array
    {
        $proyecto = DB::table('proyectos')->where('oportunidad_id', $oportunidadId)->value('id');

        if ($proyecto === null) {
            return ['monto' => null, 'previsto' => true];
        }

        $real = DB::table('proyecto_cierres')->where('proyecto_id', $proyecto)->value('margen_real');

        if ($real !== null) {
            return ['monto' => (string) $real, 'previsto' => false];
        }

        // Observación 9.11: en ejecución, su margen actual (el que muestra el proyecto: venta − lo proyectado).
        $dinero = app(DineroDelProyecto::class)->de((int) $proyecto);

        return ['monto' => $dinero['margen_proyectado'] ?? $dinero['margen_previsto'] ?? null, 'previsto' => true];
    }

    /** Un gasto real: gasto directo del centro de costo Comercial, vinculado a la campaña. */
    public function registrarGasto(int $campaniaId, ?int $sedeId, CarbonImmutable $fecha, string $monto, string $descripcion, string $proveedor, ?string $motivo, ?int $centroCostoId = null, ?string $comprobante = null): void
    {
        DB::transaction(function () use ($campaniaId, $sedeId, $fecha, $monto, $descripcion, $proveedor, $motivo, $centroCostoId, $comprobante): void {
            // Observación 9.10: el centro de costo que eligió el selector de imputación (por omisión, Comercial).
            $centro = $centroCostoId ?? (int) DB::table('centros_costo')->where('codigo', self::CENTRO_COSTO)->value('id');
            // Observación 21.6 (MV-183): entra por el servicio del presupuesto de la empresa, que controla el saldo de la sede.
            $codigo = DB::table('campanias')->where('id', $campaniaId)->value('nombre');
            $gasto = app(PresupuestoEmpresaService::class)->registrarGasto('campania', ['tipo' => 'campania', 'id' => $campaniaId, 'codigo' => mb_substr((string) $codigo, 0, 60), 'url' => '/campanias/'.$campaniaId],
                $sedeId, self::RUBRO, $centro, $fecha, $monto, $monto, $descripcion, $proveedor, $motivo, imputar: true, exigirPresupuesto: true, comprobante: $comprobante);
            DB::table('campania_gastos')->insert(['campania_id' => $campaniaId, 'gasto_id' => $gasto->id, 'comprobante_ruta' => $comprobante, 'registrado_por' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        });
    }

    /** Observación 9.10: planificada (antes de empezar), en curso o terminada (pasó su fin o se desactivó). */
    public function estado(Campania $c): string
    {
        $hoy = Calendario::hoy();

        return match (true) {
            ! $c->es_activa || ($c->hasta !== null && $c->hasta->toDateString() < $hoy) => 'terminada',
            $c->desde !== null && $c->desde->toDateString() > $hoy => 'planificada',
            default => 'en_curso',
        };
    }

    /**
     * Observación 9.10: todos los que llegaron (leads y llegadas unidas), con nuevo o ya registrado, a quién se unió,
     * fecha y en qué quedó.
     *
     * @return list<array<string, mixed>>
     */
    public function contactosLista(int $campaniaId): array
    {
        $partyDe = DB::table('cuentas')->pluck('party_id', 'id');
        $leads = Lead::query()->where('campania_id', $campaniaId)->orderByDesc('created_at')->get()->map(fn (Lead $l): array => [
            'nombre' => $l->nombre_contacto, 'organizacion' => $l->organizacion, 'telefono' => $l->telefono, 'email' => $l->email, 'fecha' => $l->created_at->format('d/m/Y'),
            'nuevo' => ! $l->ya_registrado, 'como' => $l->ya_registrado ? (LeadsService::REGISTRADO_COMO[$l->registrado_como] ?? 'ya registrado') : null,
            'quedo' => $l->oportunidad_id !== null ? 'oportunidad' : ($l->estado === 'descartado' ? 'descartado' : 'por calificar'),
            'url' => $l->oportunidad_id !== null ? '/oportunidades/'.$l->oportunidad_id : ($l->cuenta_id !== null && isset($partyDe[$l->cuenta_id]) ? '/personas/'.$partyDe[$l->cuenta_id] : '/oportunidades?etapa[0]=por_calificar&q='.urlencode($l->nombre_contacto)),
        ]);
        $llegadas = DB::table('lead_llegadas')->where('campania_id', $campaniaId)->orderByDesc('created_at')->get()->map(fn (object $l): array => [
            'nombre' => $l->nombre, 'organizacion' => $l->organizacion, 'telefono' => null, 'email' => null, 'fecha' => CarbonImmutable::parse($l->created_at)->format('d/m/Y'),
            'nuevo' => false, 'como' => (LeadsService::REGISTRADO_COMO[$l->registrado_como] ?? 'ya registrado').' (se unió, sin duplicar)',
            'quedo' => $l->oportunidad_id !== null ? 'oportunidad' : 'por calificar',
            'url' => $l->oportunidad_id !== null ? '/oportunidades/'.$l->oportunidad_id : ($l->cuenta_id !== null && isset($partyDe[$l->cuenta_id]) ? '/personas/'.$partyDe[$l->cuenta_id] : null),
        ]);

        return $leads->concat($llegadas)->values()->all();
    }

    /**
     * Observación 9.10: las oportunidades nacidas de la campaña (o solo las ganadas), con etapa, monto, margen y responsable.
     *
     * @return list<array<string, mixed>>
     */
    public function oportunidadesLista(int $campaniaId, bool $soloGanadas = false): array
    {
        $ids = Lead::query()->where('campania_id', $campaniaId)->whereNotNull('oportunidad_id')->pluck('oportunidad_id')->all();
        $ops = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->leftJoin('users as u', 'u.id', '=', 'o.ejecutivo_user_id')
            ->whereIn('o.id', $ids ?: [0])->when($soloGanadas, fn ($q) => $q->where('e.codigo', 'ganada'))->orderByDesc('o.monto_estimado')
            ->get(['o.id', 'o.nombre', 'o.monto_estimado', 'e.codigo', 'e.nombre as etapa', 'u.name as responsable']);
        $previstos = app(PortadaOportunidades::class)->margenes($ops->pluck('id')->all());

        return $ops->map(function (object $o) use ($previstos): array {
            $m = $o->codigo === 'ganada' ? $this->margenDeOportunidad((int) $o->id) : ['monto' => $previstos[$o->id]['monto'] ?? null, 'previsto' => true];

            return ['id' => (int) $o->id, 'nombre' => $o->nombre, 'etapa' => $o->etapa, 'codigo' => $o->codigo, 'monto' => (string) $o->monto_estimado,
                'margen' => $m['monto'], 'margenPrevisto' => $m['previsto'], 'responsable' => $o->responsable, 'url' => '/oportunidades/'.$o->id];
        })->values()->all();
    }

    /**
     * Observación 9.10: cada gasto con fecha, concepto, monto, imputación y comprobante, y la suma contra el presupuesto.
     *
     * @return array{gastos: list<array<string, mixed>>, total: string, presupuesto: string, queda: string, sePaso: bool}
     */
    public function gastosLista(int $campaniaId): array
    {
        $c = Campania::query()->findOrFail($campaniaId);
        $gastos = DB::table('campania_gastos as cg')->join('gastos_empresa as g', 'g.id', '=', 'cg.gasto_id')->leftJoin('centros_costo as cc', 'cc.id', '=', 'g.centro_costo_id')->leftJoin('rubros_empresa as r', 'r.id', '=', 'g.rubro_id')
            ->where('cg.campania_id', $campaniaId)->orderByDesc('g.fecha')->orderByDesc('g.id')
            ->get(['g.numero', 'g.fecha', 'g.descripcion', 'g.proveedor', 'g.comprometido as monto', 'r.nombre as rubro', 'cc.codigo as centro', 'cc.nombre as centro_nombre', 'cg.comprobante_ruta'])
            ->map(fn (object $g): array => ['numero' => $g->numero, 'fecha' => CarbonImmutable::parse($g->fecha)->format('d/m/Y'), 'concepto' => $g->descripcion, 'proveedor' => $g->proveedor,
                'monto' => (string) $g->monto, 'imputacion' => 'Gasto directo · '.($g->centro_nombre ?? $g->centro).' · '.$g->rubro,
                'comprobante' => $g->comprobante_ruta === null ? null : Storage::disk('public')->url($g->comprobante_ruta)])->values()->all();
        $total = bcadd((string) array_reduce($gastos, fn (string $t, array $g): string => bcadd($t, $g['monto'], 2), '0'), '0', 2);
        $presupuesto = $c->presupuesto === null ? '0.00' : (string) $c->presupuesto;

        return ['gastos' => $gastos, 'total' => $total, 'presupuesto' => $presupuesto, 'queda' => bcsub($presupuesto, $total, 2), 'sePaso' => bccomp($total, $presupuesto, 2) > 0 && bccomp($presupuesto, '0', 2) > 0];
    }

    /**
     * Observación 9.10: la actividad de la campaña: quién la creó, la editó y registró gastos.
     *
     * @return list<array{cuando: string, texto: string}>
     */
    public function actividad(Campania $c): array
    {
        $nombre = fn (?int $id): string => $id === null ? 'El sistema' : (string) (DB::table('users')->where('id', $id)->value('name') ?? 'Alguien');
        $items = [['t' => $c->created_at, 'texto' => $nombre($c->created_by).' creó la campaña']];

        if ($c->updated_at !== null && $c->updated_by !== null && $c->updated_at->gt($c->created_at)) {
            $items[] = ['t' => $c->updated_at, 'texto' => $nombre($c->updated_by).' la editó'];
        }

        foreach (DB::table('campania_gastos as cg')->join('gastos_empresa as g', 'g.id', '=', 'cg.gasto_id')->where('cg.campania_id', $c->id)->get(['cg.created_at', 'cg.registrado_por', 'g.created_by', 'g.descripcion', 'g.comprometido as monto']) as $g) {
            $items[] = ['t' => CarbonImmutable::parse($g->created_at), 'texto' => $nombre($g->registrado_por ?? $g->created_by).' registró el gasto «'.$g->descripcion.'» por S/ '.number_format((float) $g->monto, 2)];
        }

        usort($items, fn (array $a, array $b): int => $b['t'] <=> $a['t']);

        return array_map(fn (array $i): array => ['cuando' => CarbonImmutable::parse($i['t'])->setTimezone('America/Lima')->format('d/m/Y H:i'), 'texto' => $i['texto']], $items);
    }

    /** El enlace público del formulario (se crea la primera vez). */
    public function token(int $campaniaId): string
    {
        $c = Campania::query()->findOrFail($campaniaId);

        if ($c->token === null) {
            $c->update(['token' => Str::lower(Str::random(24))]);
        }

        return (string) $c->token;
    }

    /** Lo que alguien envía desde el formulario público: entra a Oportunidades como «Por calificar», con la campaña. */
    public function recibirFormulario(string $token, string $nombre, ?string $organizacion, ?string $telefono, ?string $correo, ?string $necesita): void
    {
        $c = Campania::query()->where('token', $token)->where('es_activa', true)->firstOrFail();
        $origen = match ($c->tipo) {
            'feria' => 'FERIA', 'referidos', 'clientes' => 'REFERENCIA', default => 'SITIO_WEB',
        };

        // Observación 9.9: si ya lo conocemos (teléfono, correo o RUC), no se duplica.
        app(LeadsService::class)->llega([
            'campania_id' => $c->id, 'origen_comercial_id' => (int) DB::table('origenes_comerciales')->where('codigo', $origen)->value('id'),
            // Observación 9.3: el canal de la campaña (sin canal, Página web).
            'canal_lead_id' => $c->canal_lead_id ?? DB::table('canales_lead')->where('codigo', 'sitio_web')->value('id'),
            'nombre_contacto' => mb_substr($nombre, 0, 150), 'organizacion' => $organizacion === null ? null : mb_substr($organizacion, 0, 200),
            'telefono' => $telefono === null ? null : mb_substr($telefono, 0, 30), 'email' => $correo === null ? null : mb_substr($correo, 0, 150),
            'mensaje' => $necesita, 'estado' => 'nuevo',
        ]);
    }

    /**
     * Los avisos para Mien: «N contactos de [campaña] llevan 3 días sin atender».
     *
     * @return list<array{texto: string, nota: ?string, url: string, tono: ?string}>
     */
    public function avisos(): array
    {
        $items = [];

        foreach (Campania::query()->get() as $c) {
            $n = Lead::query()->where('campania_id', $c->id)->where('estado', 'nuevo')->where('created_at', '<', Calendario::ahora()->subDays(LeadsService::DIAS_SIN_ATENDER))->count();

            if ($n > 0) {
                $items[] = ['texto' => ($n === 1 ? '1 contacto' : "{$n} contactos")." de {$c->nombre} ".($n === 1 ? 'lleva' : 'llevan').' 3 días sin atender', 'nota' => null, 'url' => '/oportunidades?etapa[0]=por_calificar', 'tono' => 'danger'];
            }
        }

        return $items;
    }

    /**
     * Volver a vender: los tres grupos que el sistema arma solo, con su cantidad y un monto estimado.
     *
     * @return array<string, array{titulo: string, oferta: string, clientes: list<array<string, mixed>>, estimado: string}>
     */
    public function grupos(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $venta = fn (int $p): ?string => app(VentaDelProyecto::class)->venta($p);
        $proyectos = DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('p.es_interno', false)
            ->get(['p.id', 'p.codigo', 'p.nombre', 'p.party_id', 'p.fecha_fin_prevista', 'p.oportunidad_id', 'e.codigo as estado']);
        $cuentaDe = DB::table('cuentas')->pluck('id', 'party_id');
        $nombreDe = DB::table('parties')->pluck('razon_social', 'id');
        // Observación 23.3 (MV-202): la línea de cada proyecto, para el motivo de cada cliente («Videovigilancia · garantía vence el 28/01/2027»).
        $lineaDe = DB::table('oportunidades as o')->join('lineas_solucion as l', 'l.id', '=', 'o.linea_solucion_id')->pluck('l.nombre', 'o.id');
        $linea = fn ($p): string => (string) ($lineaDe[$p->oportunidad_id ?? 0] ?? $p->nombre);
        $grupos = [];

        // Garantía por vencer: series instaladas con la garantía en los próximos 90 días.
        $garantias = DB::table('series')->whereNotNull('proyecto_id')->whereBetween('garantia_hasta', [$hoy->toDateString(), $hoy->addDays(self::DIAS_GARANTIA)->toDateString()])
            ->selectRaw('proyecto_id, min(garantia_hasta) as vence')->groupBy('proyecto_id')->pluck('vence', 'proyecto_id');
        $grupos['garantia'] = $proyectos->filter(fn ($p): bool => isset($garantias[$p->id]))->map(fn ($p): array => [
            'cuenta' => $cuentaDe[$p->party_id] ?? null, 'cliente' => $nombreDe[$p->party_id] ?? '—', 'proyecto' => "{$p->nombre} · {$p->codigo}", 'proyectoId' => $p->id,
            'dato' => 'vence en '.(int) $hoy->diffInDays(CarbonImmutable::parse($garantias[$p->id])).' días',
            'motivo' => $linea($p).' · garantía vence el '.CarbonImmutable::parse($garantias[$p->id])->format('d/m/Y'), 'vence' => (string) $garantias[$p->id],
            'estimado' => ($v = $venta($p->id)) === null ? '8400.00' : bcmul($v, self::ESTIMADOS['mantenimiento'], 2),
        ])->sortBy('vence')->values()->all();

        // Instalado hace 3 años o más: proyectos cerrados que terminaron hace 3 años o más.
        $grupos['renovacion'] = $proyectos->filter(fn ($p): bool => $p->estado === 'cerrado' && $p->fecha_fin_prevista !== null && CarbonImmutable::parse($p->fecha_fin_prevista)->lte($hoy->subYears(self::ANIOS_RENOVACION)))
            ->map(fn ($p): array => [
                'cuenta' => $cuentaDe[$p->party_id] ?? null, 'cliente' => $nombreDe[$p->party_id] ?? '—', 'proyecto' => "{$p->nombre} · {$p->codigo}", 'proyectoId' => $p->id,
                'dato' => 'instalado en '.substr((string) $p->fecha_fin_prevista, 0, 4),
                'motivo' => $linea($p).' · instalado en '.substr((string) $p->fecha_fin_prevista, 0, 4),
                'estimado' => ($v = $venta($p->id)) === null ? self::ESTIMADOS['sin_venta'] : bcmul($v, self::ESTIMADOS['renovacion'], 2),
            ])->sortByDesc(fn (array $c): float => (float) $c['estimado'])->values()->all();

        // Solo una línea: clientes cuyas oportunidades ganadas son todas de la misma línea de solución.
        $lineas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->join('lineas_solucion as l', 'l.id', '=', 'o.linea_solucion_id')
            ->where('e.codigo', 'ganada')->get(['o.cuenta_id', 'l.nombre'])->groupBy('cuenta_id');
        $partyDe = DB::table('cuentas')->pluck('party_id', 'id');
        // Lo que se le ofrece: la línea que más se vende y que el cliente todavía no tiene.
        $masVendidas = $lineas->flatten(1)->countBy('nombre')->sortDesc()->keys()->all();
        $otra = fn (string $suya): string => collect($masVendidas)->first(fn (string $l): bool => $l !== $suya) ?? 'otra línea';
        $grupos['una_linea'] = $lineas->filter(fn ($ls): bool => $ls->pluck('nombre')->unique()->count() === 1)->map(fn ($ls, $cuenta): array => [
            'cuenta' => (int) $cuenta, 'cliente' => $nombreDe[$partyDe[$cuenta] ?? 0] ?? '—', 'proyecto' => $ls->count().($ls->count() === 1 ? ' proyecto' : ' proyectos'), 'proyectoId' => null,
            'dato' => 'solo '.mb_strtolower((string) $ls->first()->nombre), 'estimado' => self::ESTIMADOS['otra_linea'],
            'motivo' => 'Solo '.$ls->first()->nombre.' · ofrecer '.$otra((string) $ls->first()->nombre),
        ])->sortBy('cliente')->values()->all();

        $resultado = [];

        foreach (self::GRUPOS as $clave => [$titulo, $oferta]) {
            $clientes = array_values(array_filter($grupos[$clave], fn (array $c): bool => $c['cuenta'] !== null));
            $resultado[$clave] = ['titulo' => $titulo, 'oferta' => $oferta, 'clientes' => $clientes,
                'estimado' => array_reduce($clientes, fn (string $t, array $c): string => bcadd($t, (string) $c['estimado'], 2), '0.00')];
        }

        return $resultado;
    }

    /**
     * «Crear campaña» desde un grupo: nace una campaña de tipo «Clientes» con esos destinatarios y su seguimiento; cada paso
     * se vuelve una tarea en la agenda (y en Mien) del responsable con el texto de la plantilla. No se envía nada.
     *
     * @param  list<int>  $cuentas
     * @param  list<array{dia: int|string, canal: string, texto: string}>  $pasos
     */
    public function crearCampaniaAClientes(string $grupo, string $nombre, array $cuentas, array $pasos, User $responsable): Campania
    {
        if (! isset(self::GRUPOS[$grupo]) || $cuentas === []) {
            throw new RuntimeException('Elige al menos un cliente del grupo.');
        }

        $datos = collect($this->grupos()[$grupo]['clientes'])->keyBy('cuenta');

        return DB::transaction(function () use ($grupo, $nombre, $cuentas, $pasos, $responsable, $datos): Campania {
            $hoy = CarbonImmutable::parse(Calendario::hoy(), 'America/Lima');
            $c = Campania::query()->create(['nombre' => mb_substr($nombre, 0, 150), 'tipo' => 'clientes', 'desde' => $hoy->toDateString(), 'presupuesto' => null,
                'objetivo' => self::GRUPOS[$grupo][1], 'es_activa' => true, 'grupo' => $grupo, 'seguimiento' => array_values($pasos), 'responsable_user_id' => $responsable->id]);
            $actividades = app(ActividadesService::class);

            foreach ($cuentas as $cuenta) {
                $d = $datos[$cuenta] ?? null;

                if ($d === null) {
                    continue;
                }

                DB::table('campania_destinatarios')->insert(['campania_id' => $c->id, 'cuenta_id' => $cuenta, 'proyecto_id' => $d['proyectoId'], 'dato' => $d['dato'], 'created_at' => now(), 'updated_at' => now()]);

                foreach ($pasos as $paso) {
                    $canal = ['correo' => 'Correo', 'whatsapp' => 'WhatsApp', 'llamada' => 'Llamada'][$paso['canal']] ?? $paso['canal'];
                    $actividades->registrar($paso['canal'] === 'correo' ? 'correo' : 'llamada', (int) $cuenta, null,
                        mb_substr("{$canal} · {$c->nombre} · {$d['cliente']}", 0, 200),
                        $hoy->addDays(max(0, (int) $paso['dia'] - 1))->setTime(9, 0), null, null, null, $responsable);
                }
            }

            return $c;
        });
    }

    /**
     * La ficha de la campaña: su tarjeta de retorno, los gastos reales y, si es a clientes, sus destinatarios y cada paso
     * del seguimiento con la plantilla ya armada para cada cliente.
     *
     * @return array<string, mixed>
     */
    public function ficha(Campania $c): array
    {
        $oferta = self::GRUPOS[$c->grupo ?? '']['2'] ?? 'nuestros servicios';
        $destinatarios = DB::table('campania_destinatarios as d')->join('cuentas as cu', 'cu.id', '=', 'd.cuenta_id')->join('parties as p', 'p.id', '=', 'cu.party_id')
            ->leftJoin('proyectos as pr', 'pr.id', '=', 'd.proyecto_id')->where('d.campania_id', $c->id)->orderBy('p.razon_social')
            ->get(['p.razon_social as cliente', 'pr.nombre as proyecto', 'd.dato'])->map(fn (object $d): array => (array) $d)->all();
        $pasos = array_map(fn (array $paso): array => [...$paso, 'mensajes' => array_map(fn (array $d): array => ['cliente' => $d['cliente'],
            'texto' => self::plantilla((string) $paso['texto'], $d['cliente'], $oferta, (string) ($d['proyecto'] ?? 'sus instalaciones'))], $destinatarios)], (array) ($c->seguimiento ?? []));

        return [
            'tarjeta' => $this->tarjeta($c), 'destinatarios' => $destinatarios, 'pasos' => $pasos,
            'gastos' => DB::table('campania_gastos as cg')->join('gastos_empresa as g', 'g.id', '=', 'cg.gasto_id')->where('cg.campania_id', $c->id)->orderBy('g.fecha')
                ->get(['g.numero', 'g.fecha', 'g.descripcion', 'g.proveedor', 'g.comprometido as monto'])->map(fn (object $g): array => (array) $g)->all(),
        ];
    }

    /** La plantilla con los datos del cliente, lista para copiar. */
    public static function plantilla(string $texto, string $cliente, string $oferta, string $proyecto): string
    {
        return strtr($texto, ['{cliente}' => $cliente, '{oferta}' => $oferta, '{proyecto}' => $proyecto]);
    }

    /** Observación 9.4: los periodos de la vista Canales; desde la 23.3 (MV-202), el periodo común de las tres vistas. */
    public const array PERIODOS = ['mes' => 'Este mes', 'trimestre' => 'Trimestre', 'anio' => 'Año'];

    /** Observación 23.3 (MV-202): el periodo en palabras, para los títulos («Contactos del trimestre»). */
    public const array TEXTO_PERIODO = ['mes' => 'del mes', 'trimestre' => 'del trimestre', 'anio' => 'del año'];

    /** Observación 9.4: cómo se ordenan las tarjetas de Canales. */
    public const array ORDENES_CANALES = ['leads' => 'leads', 'ganado' => 'ganado', 'retorno' => 'retorno'];

    /** Observación 23.3 (MV-202): la nota de cada canal en la lista de Canales (la feria usa el nombre de su campaña). */
    public const array NOTAS_CANAL = ['sitio_web' => 'formulario de contacto', 'whatsapp' => 'mensajes directos', 'instagram' => 'publicaciones y anuncios',
        'facebook' => 'anuncios', 'tiktok' => 'videos cortos', 'linkedin' => 'publicaciones', 'referido' => 'clientes que recomiendan', 'feria' => 'la feria',
        'llamada' => 'llamadas entrantes', 'correo' => 'correos', 'otro' => 'otros medios'];

    /**
     * Observación 23.3 (MV-202): Canales nunca queda vacía. Si en el periodo pedido no llegó ningún contacto por ningún
     * canal, el siguiente más amplio que sí tenga (mes → trimestre → año); si ninguno tiene, el pedido.
     */
    public function periodoConContactos(string $periodo): string
    {
        $orden = array_keys(self::PERIODOS);

        foreach (array_slice($orden, (int) array_search($periodo, $orden, true)) as $p) {
            if ($this->cuantosCanales($p) > 0) {
                return $p;
            }
        }

        return $periodo;
    }

    /** Observación 23.3 (MV-202): cuántos canales trajeron contactos en el periodo (la cantidad de la cabecera). */
    public function cuantosCanales(string $periodo): int
    {
        return Lead::query()->whereNotNull('canal_lead_id')->where('created_at', '>=', self::inicioDe($periodo))->distinct()->count('canal_lead_id');
    }

    /** Observación 23.3 (MV-202): cuántas campañas tiene el periodo (las mismas de `retorno`). */
    public function cuantasCampanias(string $periodo): int
    {
        $inicio = self::inicioDe($periodo)->toDateString();

        return Campania::query()->where(fn ($q) => $q->whereNull('hasta')->orWhere('hasta', '>=', $inicio))->count();
    }

    /**
     * Observación 9.4: cómo rinde cada canal en el periodo (desde el inicio del mes, trimestre o año hasta hoy): leads,
     * calificados (los que pasaron a oportunidad), ganados con su monto y margen (el mismo cálculo de Campañas), lo
     * gastado (el costo por contacto de la campaña de cada lead), costo por lead y retorno. Solo los canales con leads.
     * Observación 23.3 (MV-202): se cuenta en contactos (nuevos y ya registrados), con el costo por contacto, la nota del
     * canal y los canales activos que no trajeron a nadie en el periodo.
     *
     * @return array{cifras: array<string, mixed>, tarjetas: list<array<string, mixed>>, desde: CarbonImmutable, sinContactos: list<string>}
     */
    public function canales(string $periodo = 'trimestre', string $orden = 'leads'): array
    {
        $desde = self::inicioDe($periodo);
        $hasta = CarbonImmutable::parse(Calendario::hoy())->endOfDay();
        $leads = Lead::query()->whereNotNull('canal_lead_id')->whereBetween('created_at', [$desde, $hasta])->get(['id', 'canal_lead_id', 'oportunidad_id', 'campania_id']);
        $ganadas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->where('e.codigo', 'ganada')
            ->whereIn('o.id', $leads->pluck('oportunidad_id')->filter()->all() ?: [0])->pluck('o.monto_estimado', 'o.id');
        // Lo gastado de un canal en el periodo: cada lead del periodo carga el costo por contacto de su campaña (todo lo
        // gastado en la campaña ÷ todos sus contactos), así el retorno del canal cuadra con el de sus campañas.
        $gastoCampania = DB::table('campania_gastos as cg')->join('gastos_empresa as g', 'g.id', '=', 'cg.gasto_id')->groupBy('cg.campania_id')->selectRaw('cg.campania_id, sum(g.comprometido) as total')->pluck('total', 'campania_id');
        $contactosCampania = Lead::query()->whereNotNull('campania_id')->groupBy('campania_id')->selectRaw('campania_id, count(*) as n')->pluck('n', 'campania_id');
        $costoLead = fn (?int $campania): string => $campania === null || ! isset($gastoCampania[$campania]) ? '0' : bcdiv((string) $gastoCampania[$campania], (string) max(1, (int) ($contactosCampania[$campania] ?? 1)), 6);
        $tarjetas = [];

        foreach (app(LeadsService::class)->canales() as $id => $canal) {
            $suyos = $leads->where('canal_lead_id', $id);

            if ($suyos->isEmpty()) {
                continue;
            }

            $calificados = $suyos->whereNotNull('oportunidad_id')->count();
            $ganado = '0.00';
            $margen = '0.00';
            $nGanadas = 0;
            $previsto = false;

            foreach ($suyos->pluck('oportunidad_id')->filter()->unique() as $op) {
                if (! $ganadas->has($op)) {
                    continue;
                }

                $nGanadas++;
                $ganado = bcadd($ganado, (string) ($ganadas[$op] ?? '0'), 2);
                $m = $this->margenDeOportunidad((int) $op);
                $margen = bcadd($margen, $m['monto'] ?? '0', 2);
                $previsto = $previsto || $m['previsto'];
            }

            $gastado = number_format((float) $suyos->reduce(fn (string $t, Lead $l): string => bcadd($t, $costoLead($l->campania_id), 6), '0'), 2, '.', '');
            $conGasto = bccomp($gastado, '0', 2) > 0;
            $contactos = $this->contactosDe(['canal_lead_id' => $id], $desde, $hasta);
            $esperado = $this->esperado($suyos->pluck('oportunidad_id')->filter()->unique()->values()->all(), $gastado);
            $feria = $canal['codigo'] === 'feria' ? Campania::query()->whereIn('id', $suyos->pluck('campania_id')->filter()->unique()->all() ?: [0])->orderByDesc('desde')->value('nombre') : null;
            $tarjetas[] = [
                'id' => $id, 'codigo' => $canal['codigo'], 'nombre' => $canal['nombre'], 'icono' => $canal['icono'],
                'nota' => $feria ?? (self::NOTAS_CANAL[$canal['codigo']] ?? null),
                'porContacto' => $conGasto && $contactos['total'] > 0 ? bcdiv($gastado, (string) $contactos['total'], 2) : null,
                'contactos' => $contactos['total'], 'nuevos' => $contactos['nuevos'], 'yaRegistrados' => $contactos['ya'], 'listaRegistrados' => $contactos['lista'],
                'leads' => $suyos->count(), 'calificados' => $calificados, 'tasa' => (int) round($calificados * 100 / $suyos->count()),
                'ganadas' => $nGanadas, 'ganado' => $ganado, 'margen' => $margen, 'margenPrevisto' => $previsto,
                'gastado' => $gastado, 'porLead' => $conGasto ? bcdiv($gastado, (string) $suyos->count(), 2) : null,
                'porContactoNuevo' => $conGasto && $contactos['nuevos'] > 0 ? bcdiv($gastado, (string) $contactos['nuevos'], 2) : null,
                'esperado' => $esperado['veces'], 'esperadoDetalle' => $esperado['detalle'],
                'retorno' => $conGasto ? number_format((float) $margen / (float) $gastado, 1, '.', '') : null,
            ];
        }

        usort($tarjetas, fn (array $a, array $b): int => match ($orden) {
            'ganado' => bccomp($b['ganado'], $a['ganado'], 2),
            'retorno' => [(float) ($b['retorno'] ?? -1), $b['leads']] <=> [(float) ($a['retorno'] ?? -1), $a['leads']],
            default => [$b['contactos'], $b['calificados']] <=> [$a['contactos'], $a['calificados']],
        });

        $total = array_sum(array_column($tarjetas, 'leads'));
        $calificados = array_sum(array_column($tarjetas, 'calificados'));
        $masLeads = $tarjetas === [] ? null : array_reduce($tarjetas, fn (?array $m, array $t): array => $m === null || $t['contactos'] > $m['contactos'] ? $t : $m);
        $conRetorno = array_values(array_filter($tarjetas, fn (array $t): bool => $t['retorno'] !== null));
        $rinde = $conRetorno === [] ? null : array_reduce($conRetorno, fn (?array $m, array $t): array => $m === null || (float) $t['retorno'] > (float) $m['retorno'] ? $t : $m);

        return ['cifras' => [
            'leads' => $total, 'canales' => count($tarjetas), 'calificados' => $calificados,
            'tasa' => ($n = array_sum(array_column($tarjetas, 'contactos'))) === 0 ? 0 : (int) round($calificados * 100 / $n),
            'masLeads' => $masLeads, 'rinde' => $rinde, 'contactos' => array_sum(array_column($tarjetas, 'contactos')),
        ], 'tarjetas' => $tarjetas, 'desde' => $desde,
            'sinContactos' => array_values(array_map(fn (array $c): string => $c['nombre'], array_filter(app(LeadsService::class)->canales(soloActivos: true), fn (array $c, int $id): bool => ! in_array($id, array_column($tarjetas, 'id'), true), ARRAY_FILTER_USE_BOTH)))];
    }

    /**
     * Observación 9.9: los contactos que llegaron por una campaña o un canal (y desde una fecha): nuevos, ya registrados y
     * la lista corta de los ya registrados (nombre y qué eran).
     *
     * @param  array{campania_id?: int, canal_lead_id?: int}  $donde
     * @return array{total: int, nuevos: int, ya: int, lista: list<string>}
     */
    public function contactosDe(array $donde, ?CarbonImmutable $desde = null, ?CarbonImmutable $hasta = null): array
    {
        $leads = Lead::query()->where($donde)->when($desde !== null, fn ($q) => $q->whereBetween('created_at', [$desde, $hasta]))->get(['nombre_contacto', 'organizacion', 'ya_registrado', 'registrado_como']);
        $llegadas = DB::table('lead_llegadas')->where($donde)->when($desde !== null, fn ($q) => $q->whereBetween('created_at', [$desde, $hasta]))->get(['nombre', 'organizacion', 'registrado_como']);
        $ya = $leads->where('ya_registrado', true);
        $lista = [
            ...$ya->map(fn (Lead $l): string => $l->nombre_contacto.($l->organizacion ? " ({$l->organizacion})" : '').' · '.(LeadsService::REGISTRADO_COMO[$l->registrado_como] ?? 'ya registrado'))->values()->all(),
            ...$llegadas->map(fn (object $l): string => $l->nombre.($l->organizacion ? " ({$l->organizacion})" : '').' · '.(LeadsService::REGISTRADO_COMO[$l->registrado_como] ?? 'ya registrado'))->values()->all(),
        ];

        return ['total' => $leads->count() + $llegadas->count(), 'nuevos' => $leads->count() - $ya->count(), 'ya' => $ya->count() + $llegadas->count(), 'lista' => $lista];
    }

    /**
     * Observación 9.11: el retorno esperado de las oportunidades abiertas: de cada una, su margen previsto (el de su
     * cotización; sin cotización, monto × el margen mínimo del parámetro) × la probabilidad de su etapa, sumado y
     * dividido entre lo gastado. Se calcula al mirar.
     *
     * @param  list<int>  $oportunidadIds
     * @return array{veces: ?string, aporte: string, detalle: list<array{nombre: string, etapa: string, probabilidad: int, margen: string, supuesto: bool, aporta: string}>}
     */
    public function esperado(array $oportunidadIds, string $gastado): array
    {
        $abiertas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->whereIn('o.id', $oportunidadIds ?: [0])
            ->whereIn('e.codigo', array_map(fn ($e): string => $e->value, EtapaAbierta::cases()))->get(['o.id', 'o.nombre', 'o.monto_estimado', 'e.codigo', 'e.nombre as etapa']);
        $portada = app(PortadaOportunidades::class);
        $margenes = $portada->margenes($abiertas->pluck('id')->all());
        $minimo = (string) app(ParametrosService::class)->decimal(CotizacionesServiceProvider::PARAMETRO_MARGEN_MINIMO);
        $aporte = '0.00';
        $detalle = [];

        foreach ($abiertas as $o) {
            $prob = $portada->probabilidad(EtapaAbierta::from($o->codigo));
            $conCotizacion = isset($margenes[$o->id]) && $margenes[$o->id]['porcentaje'] !== null;
            $margen = $conCotizacion ? $margenes[$o->id]['monto'] : bcdiv(bcmul((string) $o->monto_estimado, $minimo, 4), '100', 2);
            $aporta = bcdiv(bcmul($margen, (string) $prob, 4), '100', 2);
            $aporte = bcadd($aporte, $aporta, 2);
            $detalle[] = ['nombre' => $o->nombre, 'etapa' => $o->etapa, 'probabilidad' => $prob, 'margen' => bcadd($margen, '0', 2), 'supuesto' => ! $conCotizacion, 'aporta' => $aporta];
        }

        return ['veces' => $abiertas->isEmpty() || bccomp($gastado, '0', 2) <= 0 ? null : number_format((float) $aporte / (float) $gastado, 1, '.', ''), 'aporte' => $aporte, 'detalle' => $detalle];
    }
}
