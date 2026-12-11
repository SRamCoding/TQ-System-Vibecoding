<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Services;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Ia\ClienteAnthropic;
use App\Modules\Nucleo\Ia\PedidoModeloIa;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Observación 10.4 (ficha t6-postventa, MV-111): cómo va el servicio y cuánto cuesta. Indicadores (respuesta, solución,
 * plazos cumplidos contra la meta, equipos que fallan una y otra vez), el margen de cada proyecto con la postventa
 * adentro, la encuesta al cerrar el ticket, la garantía con el fabricante (RMA) con equipo de respaldo, las soluciones
 * anteriores del mismo modelo con la sugerencia de la IA, el QR de cada serie y el portal del cliente.
 */
final class ServicioService
{
    public const string PARAMETRO_META = 'postventa.meta_plazo_pct';

    public const string PARAMETRO_FALLAS = 'postventa.fallas_repetidas';

    public const string PARAMETRO_MESES = 'postventa.meses_fallas';

    public const array RMA_PASOS = ['enviado' => 'Enviado', 'en_reparacion' => 'En reparación', 'devuelto' => 'Devuelto o reemplazado', 'instalado' => 'Instalado'];

    private function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    // ── Indicadores ─────────────────────────────────────────────────────────────────────────────────────────────

    /**
     * Observación 19.3 (MV-173): los registros que forman los indicadores, los mismos para las cifras y para su «De dónde
     * sale»: tickets abiertos, resueltos del semestre, la primera respuesta de cada ticket y las visitas en garantía del año.
     *
     * @return array{desde: CarbonImmutable, abiertos: Collection<int, object>, resueltos: Collection<int, object>, respuestas: list<array{id: int, codigo: string, equipo: string, horas: float}>, visitas: Collection<int, object>}
     */
    public function baseIndicadores(): array
    {
        $desde = $this->hoy()->subMonths(6);
        $resueltos = DB::table('tickets_postventa')->whereNotNull('resuelto_at')->where('abierto_at', '>=', $desde)->orderByDesc('resuelto_at')->get(['id', 'codigo', 'equipo', 'abierto_at', 'resuelto_at', 'vence_at']);
        $abiertos = DB::table('tickets_postventa')->whereNotIn('estado', ['resuelto', 'cerrado'])->orderBy('vence_at')->get(['id', 'codigo', 'equipo', 'estado', 'abierto_at', 'vence_at']);
        $respuestas = [];

        foreach (DB::table('tickets_postventa as t')->where('t.abierto_at', '>=', $desde)->get(['t.id', 't.codigo', 't.equipo', 't.abierto_at']) as $t) {
            $primera = DB::table('visitas_tecnicas')->where('ticket_id', $t->id)->min(DB::raw("coalesce(programada_at, fecha + time '09:00')"));

            if ($primera !== null) {
                $respuestas[] = ['id' => (int) $t->id, 'codigo' => (string) $t->codigo, 'equipo' => (string) $t->equipo, 'horas' => max(0, CarbonImmutable::parse($t->abierto_at)->diffInMinutes(CarbonImmutable::parse($primera), false) / 60)];
            }
        }

        $visitas = DB::table('visitas_tecnicas as v')->leftJoin('tickets_postventa as t', 't.id', '=', 'v.ticket_id')
            ->where('v.estado', 'cerrada')->where('v.en_garantia', true)->where('v.fecha', '>=', $this->hoy()->startOfYear()->toDateString())
            ->orderByDesc('v.costo')->get(['v.id', 'v.fecha', 'v.tecnico', 'v.costo', 'v.ticket_id', 'v.plan_id', 't.codigo as ticket']);

        return compact('desde', 'abiertos', 'resueltos', 'respuestas', 'visitas');
    }

    /** ¿Un ticket abierto vence su plazo en las próximas 24 horas? */
    public function porVencer(object $ticket): bool
    {
        return CarbonImmutable::parse($ticket->vence_at)->between(Calendario::ahora(), Calendario::ahora()->addHours(24));
    }

    /** Días de solución de un ticket resuelto. */
    public function diasSolucion(object $ticket): float
    {
        return CarbonImmutable::parse($ticket->abierto_at)->diffInHours(CarbonImmutable::parse($ticket->resuelto_at)) / 24;
    }

    /** @return array<string, mixed> */
    public function indicadores(): array
    {
        $b = $this->baseIndicadores();
        $resueltos = $b['resueltos'];
        $abiertos = $b['abiertos'];
        $respuestas = array_column($b['respuestas'], 'horas');
        $cumplidos = $resueltos->filter(fn ($t) => $t->resuelto_at <= $t->vence_at)->count();
        $costoAnio = $b['visitas']->reduce(fn (string $t, object $v): string => bcadd($t, (string) $v->costo, 2), '0');

        return [
            'abiertos' => $abiertos->count(),
            'por_vencer' => $abiertos->filter(fn ($t) => $this->porVencer($t))->count(),
            'cumplido' => $resueltos->isEmpty() ? null : (int) round($cumplidos * 100 / $resueltos->count()),
            'meta' => app(ParametrosService::class)->entero(self::PARAMETRO_META),
            'respuesta_h' => $respuestas === [] ? null : number_format(array_sum($respuestas) / count($respuestas), 1),
            'solucion_d' => $resueltos->isEmpty() ? null : number_format($resueltos->avg(fn ($t) => $this->diasSolucion($t)), 1),
            'repetidos' => $this->repetidos(),
            'costo_anio' => bcadd($costoAnio, '0', 2),
        ];
    }

    /** Equipos con N o más tickets en los últimos M meses (parámetros). */
    public function repetidos(): array
    {
        $n = app(ParametrosService::class)->entero(self::PARAMETRO_FALLAS);
        $meses = app(ParametrosService::class)->entero(self::PARAMETRO_MESES);

        return DB::table('tickets_postventa as t')->join('series as s', 's.id', '=', 't.serie_id')->join('productos as p', 'p.id', '=', 's.producto_id')->leftJoin('cuentas as c', 'c.id', '=', 't.cuenta_id')
            ->leftJoin('parties as pa', 'pa.id', '=', 'c.party_id')->where('t.abierto_at', '>=', $this->hoy()->subMonths($meses))
            ->groupBy('s.id', 's.serie', 'p.descripcion', 's.instalada_en', 'pa.razon_social')->havingRaw('count(*) >= ?', [$n])
            ->selectRaw('s.id, s.serie, p.descripcion, s.instalada_en, pa.razon_social, count(*) as fallas, max(t.id) as ultimo, max(t.accion_repetida) as accion')
            ->orderByDesc('fallas')->get()->map(fn (object $r): array => (array) $r)->all();
    }

    /** «Reclamar al fabricante» o «Cambiar equipo»: queda anotado en el último ticket del equipo. */
    public function decidirRepetido(int $serieId, string $accion): void
    {
        if (! in_array($accion, ['reclamar', 'cambiar'], true)) {
            throw new RuntimeException('Acción desconocida.');
        }

        $t = DB::table('tickets_postventa')->where('serie_id', $serieId)->orderByDesc('id')->value('id') ?? throw new RuntimeException('El equipo no tiene tickets.');
        DB::table('tickets_postventa')->where('id', $t)->update(['accion_repetida' => $accion, 'updated_at' => now()]);
    }

    /**
     * El margen de cada proyecto con la postventa adentro: al entregar (sin lo gastado en garantía) y ahora.
     *
     * @return list<array<string, mixed>>
     */
    public function costoPorProyecto(): array
    {
        $filas = [];

        foreach (DB::table('visitas_tecnicas as v')->leftJoin('tickets_postventa as t', 't.id', '=', 'v.ticket_id')->leftJoin('planes_mantenimiento as p', 'p.id', '=', 'v.plan_id')
            ->where('v.estado', 'cerrada')->where('v.en_garantia', true)->whereRaw('coalesce(t.proyecto_id, p.proyecto_id) is not null')
            ->groupBy(DB::raw('coalesce(t.proyecto_id, p.proyecto_id)'))->selectRaw('coalesce(t.proyecto_id, p.proyecto_id) as proyecto_id, count(*) as visitas, sum(v.costo) as costo')->get() as $r) {
            $res = app(FinanzasService::class)->resultado((int) $r->proyecto_id);

            if (bccomp($res['facturado'], '0', 2) <= 0) {
                continue;
            }

            $con = (float) bcmul(bcdiv($res['margen_real'], $res['facturado'], 6), '100', 2);
            $al = (float) bcmul(bcdiv(bcadd($res['margen_real'], (string) $r->costo, 2), $res['facturado'], 6), '100', 2);
            $p = DB::table('proyectos')->where('id', $r->proyecto_id)->first(['codigo', 'nombre']);
            $filas[] = ['proyecto_id' => (int) $r->proyecto_id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'visitas' => (int) $r->visitas, 'costo' => bcadd((string) $r->costo, '0', 2),
                'al_entregar' => $al, 'con_postventa' => $con, 'baja' => $al - $con > 2];
        }

        usort($filas, fn (array $a, array $b): int => (float) $b['costo'] <=> (float) $a['costo']);

        return $filas;
    }

    // ── Soluciones anteriores y la IA ───────────────────────────────────────────────────────────────────────────

    /** Cómo se resolvieron las fallas del mismo modelo (tickets cerrados con su solución). */
    public function solucionesAnteriores(int $ticketId): array
    {
        $producto = DB::table('tickets_postventa as t')->join('series as s', 's.id', '=', 't.serie_id')->where('t.id', $ticketId)->value('s.producto_id');

        if ($producto === null) {
            return [];
        }

        return DB::table('tickets_postventa as t')->join('series as s', 's.id', '=', 't.serie_id')->where('s.producto_id', $producto)->where('t.id', '!=', $ticketId)
            ->whereIn('t.estado', ['resuelto', 'cerrado'])->whereNotNull('t.solucion')->orderByDesc('t.resuelto_at')
            ->get(['t.codigo', 't.reclamo', 't.solucion', 't.resuelto_at', 's.serie'])->map(fn (object $r): array => (array) $r)->all();
    }

    /** La sugerencia de la IA (si está configurada): por dónde empezar, a partir del reclamo y de las soluciones anteriores. */
    public function sugerir(int $ticketId): string
    {
        $clave = (string) (config('nucleo.ia.claves')['IA_CLAVE_ANTHROPIC'] ?? '');

        if ($clave === '') {
            throw new RuntimeException('La IA no está configurada en este equipo (falta la clave en .env).');
        }

        $t = DB::table('tickets_postventa')->where('id', $ticketId)->first();
        $previas = implode("\n", array_map(fn (array $s): string => "- {$s['reclamo']} → {$s['solucion']}", array_slice($this->solucionesAnteriores($ticketId), 0, 12)));

        try {
            $r = app(ClienteAnthropic::class)->llamar(new PedidoModeloIa((string) config('nucleo.ia.modelo_notas', 'claude-haiku-5-5'), 300,
                'Eres el jefe de soporte de una empresa de videovigilancia y redes. Con el reclamo del equipo y cómo se resolvieron fallas parecidas del mismo modelo, di en una o dos frases por dónde empezar a revisar. En español, sin rodeos.',
                "Equipo: {$t->equipo}\nReclamo: {$t->reclamo}\nFallas parecidas resueltas:\n".($previas ?: '(ninguna)'), [],
                ['type' => 'object', 'properties' => ['sugerencia' => ['type' => 'string']], 'required' => ['sugerencia']], 60), $clave);
            $texto = trim((string) ($r->salida['sugerencia'] ?? ''));
        } catch (Throwable) {
            throw new RuntimeException('La IA no respondió; intenta de nuevo.');
        }

        DB::table('tickets_postventa')->where('id', $ticketId)->update(['sugerencia_ia' => $texto, 'updated_at' => now()]);

        return $texto;
    }

    // ── Encuesta ────────────────────────────────────────────────────────────────────────────────────────────────

    /** Al cerrar el ticket nace su encuesta (el enlace se copia para mandarlo por WhatsApp o correo). */
    public function encuesta(int $ticketId): string
    {
        $token = DB::table('tickets_postventa')->where('id', $ticketId)->value('encuesta_token');

        if ($token === null) {
            $token = Str::random(32);
            DB::table('tickets_postventa')->where('id', $ticketId)->update(['encuesta_token' => $token]);
        }

        return url('/encuesta/'.$token);
    }

    public function responderEncuesta(string $token, int $nota, ?string $comentario): void
    {
        $t = DB::table('tickets_postventa')->where('encuesta_token', $token)->first() ?? throw new RuntimeException('La encuesta no existe.');

        if ($t->encuesta_at !== null) {
            throw new RuntimeException('Esta encuesta ya se respondió. ¡Gracias!');
        }

        if ($nota < 1 || $nota > 5) {
            throw new RuntimeException('Elige una nota del 1 al 5.');
        }

        DB::table('tickets_postventa')->where('id', $t->id)->update(['encuesta_nota' => $nota, 'encuesta_comentario' => $comentario === null ? null : mb_substr(trim($comentario), 0, 500), 'encuesta_at' => Calendario::ahora()]);
    }

    /** @return array{promedio: ?string, respondieron: int, enviadas: int, tecnicos: list<array{tecnico: string, promedio: string, n: int}>, bajas: list<array<string, mixed>>} */
    public function satisfaccion(): array
    {
        $desde = $this->hoy()->firstOfQuarter()->toDateString();
        $q = fn () => DB::table('tickets_postventa')->whereNotNull('encuesta_token')->where('resuelto_at', '>=', $desde);
        $resp = $q()->whereNotNull('encuesta_nota');

        return ['promedio' => ($p = (clone $resp)->avg('encuesta_nota')) === null ? null : number_format((float) $p, 1), 'respondieron' => (clone $resp)->count(), 'enviadas' => $q()->count(),
            'tecnicos' => (clone $resp)->whereNotNull('cerrado_por')->groupBy('cerrado_por')->selectRaw('cerrado_por as tecnico, avg(encuesta_nota) as promedio, count(*) as n')->orderByDesc('promedio')->get()
                ->map(fn (object $r): array => ['tecnico' => $r->tecnico, 'promedio' => number_format((float) $r->promedio, 1), 'n' => (int) $r->n])->all(),
            'bajas' => $this->notasBajas($desde)];
    }

    /** Clientes que pusieron 2 o menos (aviso a Gerencia). */
    public function notasBajas(?string $desde = null): array
    {
        return DB::table('tickets_postventa as t')->join('cuentas as c', 'c.id', '=', 't.cuenta_id')->join('parties as pa', 'pa.id', '=', 'c.party_id')->where('t.encuesta_nota', '<=', 2)
            ->when($desde !== null, fn ($q) => $q->where('t.resuelto_at', '>=', $desde), fn ($q) => $q->where('t.encuesta_at', '>=', $this->hoy()->subDays(30)->toDateString()))
            ->get(['t.id', 't.codigo', 't.encuesta_nota', 't.encuesta_comentario', 't.cerrado_por', 'pa.razon_social'])->map(fn (object $r): array => (array) $r)->all();
    }

    // ── RMA y equipo de respaldo ────────────────────────────────────────────────────────────────────────────────

    public function rmaDe(int $ticketId): ?object
    {
        return DB::table('rmas')->where('ticket_id', $ticketId)->orderByDesc('id')->first();
    }

    public function enviarRma(int $ticketId, string $fabricante, ?string $guia, CarbonImmutable $fecha): int
    {
        $t = DB::table('tickets_postventa')->where('id', $ticketId)->first();

        if ($t?->serie_id === null) {
            throw new RuntimeException('El RMA va con la serie del equipo.');
        }

        return DB::transaction(function () use ($t, $fabricante, $guia, $fecha): int {
            $id = (int) DB::table('rmas')->insertGetId(['ticket_id' => $t->id, 'serie_id' => $t->serie_id, 'fabricante' => trim($fabricante), 'guia' => $guia, 'enviado' => $fecha->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
            $s = DB::table('series')->where('id', $t->serie_id)->first();
            DB::table('series')->where('id', $s->id)->update(['estado' => 'en_reparacion', 'updated_at' => now()]);
            app(PostventaService::class)->evento($s->id, $fecha, 'rma', "Enviada al fabricante ({$fabricante})".($guia ? " · guía {$guia}" : ''), $t->codigo);
            app(PostventaService::class)->cambiarEstado($t->id, 'con_fabricante');

            return $id;
        });
    }

    /** Un paso del RMA. Si el fabricante la reemplaza, la serie nueva toma el lugar de la vieja en la instalación. */
    public function pasoRma(int $rmaId, string $paso, CarbonImmutable $fecha, ?string $resultado = null, ?string $serieNueva = null): void
    {
        DB::transaction(function () use ($rmaId, $paso, $fecha, $resultado, $serieNueva): void {
            $r = DB::table('rmas')->where('id', $rmaId)->lockForUpdate()->first() ?? throw new RuntimeException('El RMA no existe.');
            $vieja = DB::table('series')->where('id', $r->serie_id)->first();
            $codigo = (string) DB::table('tickets_postventa')->where('id', $r->ticket_id)->value('codigo');
            $pv = app(PostventaService::class);

            match ($paso) {
                'en_reparacion' => DB::table('rmas')->where('id', $r->id)->update(['en_reparacion' => $fecha->toDateString(), 'updated_at' => now()]),
                'devuelto' => (function () use ($r, $fecha, $resultado, $serieNueva, $vieja, $codigo, $pv): void {
                    if (! in_array($resultado, ['reparado', 'reemplazado'], true)) {
                        throw new RuntimeException('¿La repararon o la reemplazaron?');
                    }

                    $nueva = null;

                    if ($resultado === 'reemplazado') {
                        if (trim((string) $serieNueva) === '' || DB::table('series')->where('serie', trim($serieNueva))->exists()) {
                            throw new RuntimeException('Escribe la serie nueva (no puede existir ya).');
                        }

                        $nueva = (int) DB::table('series')->insertGetId(['producto_id' => $vieja->producto_id, 'serie' => trim($serieNueva), 'orden_id' => $vieja->orden_id, 'ingreso' => $fecha->toDateString(),
                            'ubicacion' => 'Reemplazo del fabricante', 'proyecto_id' => $vieja->proyecto_id, 'estado' => 'despachada', 'garantia_hasta' => $vieja->garantia_hasta,
                            'garantia_fabricante_hasta' => $vieja->garantia_fabricante_hasta, 'created_at' => now(), 'updated_at' => now()]);
                        $pv->evento($nueva, $fecha, 'reemplazo', "Reemplazo de {$vieja->serie} por el fabricante", $codigo);
                        DB::table('series')->where('id', $vieja->id)->update(['estado' => 'baja', 'updated_at' => now()]);
                        $pv->evento($vieja->id, $fecha, 'baja', "Reemplazada por {$serieNueva} (RMA)", $codigo);
                    } else {
                        $pv->evento($vieja->id, $fecha, 'reparada', 'Volvió reparada del fabricante', $codigo);
                    }

                    DB::table('rmas')->where('id', $r->id)->update(['devuelto' => $fecha->toDateString(), 'resultado' => $resultado, 'serie_nueva_id' => $nueva, 'updated_at' => now()]);
                })(),
                'instalado' => (function () use ($r, $fecha, $vieja, $codigo, $pv): void {
                    $id = $r->serie_nueva_id ?? $vieja->id;
                    DB::table('series')->where('id', $id)->update(['estado' => 'instalada', 'instalada_en' => $vieja->instalada_en, 'instalada_por' => $vieja->instalada_por, 'proyecto_id' => $vieja->proyecto_id, 'updated_at' => now()]);
                    $pv->evento($id, $fecha, 'instalada', 'Reinstalada en '.$vieja->instalada_en, $codigo);
                    DB::table('rmas')->where('id', $r->id)->update(['instalado' => $fecha->toDateString(), 'updated_at' => now()]);

                    if ($r->respaldo_serie_id !== null && $r->respaldo_devuelto === null) {
                        $this->devolverRespaldo($r->id, $fecha);
                    }
                })(),
                default => throw new RuntimeException('Paso desconocido.'),
            };
        });
    }

    /** @return array<int, string> las series de respaldo disponibles en el almacén */
    public function respaldosDisponibles(?int $productoId = null): array
    {
        return DB::table('series as s')->join('productos as p', 'p.id', '=', 's.producto_id')->where('s.es_respaldo', true)->where('s.estado', 'en_almacen')
            ->when($productoId !== null, fn ($q) => $q->orderByRaw('s.producto_id = ? desc', [$productoId]))->get(['s.id', 's.serie', 'p.descripcion'])
            ->mapWithKeys(fn ($s): array => [$s->id => "{$s->serie} · {$s->descripcion}"])->all();
    }

    /** Se presta un equipo del stock de respaldo mientras el original está con el fabricante. */
    public function prestarRespaldo(int $rmaId, int $serieId, CarbonImmutable $fecha): void
    {
        DB::transaction(function () use ($rmaId, $serieId, $fecha): void {
            $r = DB::table('rmas')->where('id', $rmaId)->first();
            $s = DB::table('series')->where('id', $serieId)->where('es_respaldo', true)->where('estado', 'en_almacen')->first() ?? throw new RuntimeException('Ese equipo de respaldo no está disponible.');
            $t = DB::table('tickets_postventa')->where('id', $r->ticket_id)->first();
            $donde = (string) DB::table('series')->where('id', $r->serie_id)->value('instalada_en');
            app(AlmacenService::class)->aplicar((int) $s->almacen_id, (int) $s->producto_id, 'respaldo_prestado', '1', null, $t->codigo, null, $fecha, ['series' => [$s->serie], 'motivo' => 'Préstamo mientras dura el RMA']);
            DB::table('series')->where('id', $s->id)->update(['estado' => 'prestada', 'instalada_en' => $donde, 'updated_at' => now()]);
            app(PostventaService::class)->evento($s->id, $fecha, 'prestada', "Prestada como respaldo en {$donde}", $t->codigo);
            DB::table('rmas')->where('id', $rmaId)->update(['respaldo_serie_id' => $s->id, 'respaldo_prestado' => $fecha->toDateString(), 'updated_at' => now()]);
        });
    }

    public function devolverRespaldo(int $rmaId, CarbonImmutable $fecha): void
    {
        $r = DB::table('rmas')->where('id', $rmaId)->first();
        $s = DB::table('series')->where('id', $r->respaldo_serie_id)->first() ?? throw new RuntimeException('No hay respaldo prestado.');
        $codigo = (string) DB::table('tickets_postventa')->where('id', $r->ticket_id)->value('codigo');
        app(AlmacenService::class)->aplicar((int) $s->almacen_id, (int) $s->producto_id, 'respaldo_vuelve', '1', null, $codigo, null, $fecha, ['series' => [$s->serie]]);
        DB::table('series')->where('id', $s->id)->update(['estado' => 'en_almacen', 'instalada_en' => null, 'updated_at' => now()]);
        app(PostventaService::class)->evento($s->id, $fecha, 'devuelta', 'Volvió al stock de respaldo', $codigo);
        DB::table('rmas')->where('id', $rmaId)->update(['respaldo_devuelto' => $fecha->toDateString(), 'updated_at' => now()]);
    }

    // ── QR y portal del cliente ─────────────────────────────────────────────────────────────────────────────────

    /** El código del QR de una serie (se crea la primera vez). */
    public function qr(int $serieId): string
    {
        $qr = DB::table('series')->where('id', $serieId)->value('qr');

        if ($qr === null) {
            $qr = Str::lower(Str::random(10));
            DB::table('series')->where('id', $serieId)->update(['qr' => $qr]);
        }

        return $qr;
    }

    public static function urlQr(string $qr): string
    {
        return url('/e/'.$qr);
    }

    /** Las etiquetas QR de las series instaladas de un proyecto (para imprimir por lote). */
    public function etiquetas(int $proyectoId): array
    {
        return DB::table('series as s')->join('productos as p', 'p.id', '=', 's.producto_id')->where('s.proyecto_id', $proyectoId)->whereIn('s.estado', ['instalada', 'despachada'])->orderBy('s.serie')
            ->get(['s.id', 's.serie', 's.instalada_en', 'p.descripcion'])->map(fn (object $s): array => (array) $s + ['qr' => self::urlQr($this->qr((int) $s->id))])->all();
    }

    public static function imagenQr(string $texto): string
    {
        return (new QRCode(new QROptions(['outputBase64' => true, 'scale' => 6, 'quietzoneSize' => 1])))->render($texto);
    }

    /** Un reporte de falla desde el QR o el portal: abre el ticket con la serie ya puesta. Sin datos del cliente a la vista. */
    public function reportar(int $serieId, string $nombre, string $telefono, string $que, ?UploadedFile $foto, string $origen): string
    {
        $s = DB::table('series')->where('id', $serieId)->first() ?? throw new RuntimeException('El equipo no existe.');
        $cuenta = DB::table('proyectos as p')->join('cuentas as c', 'c.party_id', '=', 'p.party_id')->where('p.id', $s->proyecto_id)->value('c.id');

        if ($cuenta === null || trim($nombre) === '' || trim($que) === '' || preg_match('/^[\d\s+()-]{6,20}$/', $telefono) !== 1) {
            throw new RuntimeException('Escribe tu nombre, un teléfono válido y qué pasa.');
        }

        $id = app(PostventaService::class)->abrir((int) $cuenta, $s->serie, '', trim($que), 'media', null);
        DB::table('tickets_postventa')->where('id', $id)->update(['origen' => $origen, 'reporta' => mb_substr(trim($nombre).' · '.trim($telefono), 0, 150), 'foto_ruta' => $foto?->store('postventa/reportes', 'local')]);

        return (string) DB::table('tickets_postventa')->where('id', $id)->value('codigo');
    }

    public function portalDe(int $cuentaId): string
    {
        $token = DB::table('portales_cliente')->where('cuenta_id', $cuentaId)->where('activo', true)->value('token');

        if ($token === null) {
            $token = Str::random(32);
            DB::table('portales_cliente')->updateOrInsert(['cuenta_id' => $cuentaId], ['token' => $token, 'activo' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        return url('/portal/'.$token);
    }

    public function revocarPortal(int $cuentaId): void
    {
        DB::table('portales_cliente')->where('cuenta_id', $cuentaId)->update(['activo' => false, 'updated_at' => now()]);
    }

    /** Lo que ve el cliente en su portal: solo lo suyo. @return array<string, mixed> */
    public function portal(string $token): array
    {
        $p = DB::table('portales_cliente as pc')->join('cuentas as c', 'c.id', '=', 'pc.cuenta_id')->join('parties as pa', 'pa.id', '=', 'c.party_id')->where('pc.token', $token)->where('pc.activo', true)
            ->first(['pc.cuenta_id', 'c.party_id', 'pa.razon_social']) ?? throw new RuntimeException('El enlace no existe o ya no está activo.');
        $proyectos = DB::table('proyectos')->where('party_id', $p->party_id)->pluck('id');
        $series = DB::table('series as s')->join('productos as p', 'p.id', '=', 's.producto_id')->whereIn('s.proyecto_id', $proyectos)->whereIn('s.estado', ['instalada', 'despachada', 'en_reparacion', 'prestada'])
            ->orderBy('p.descripcion')->get(['s.id', 's.serie', 's.instalada_en', 's.garantia_hasta', 's.garantia_fabricante_hasta', 'p.descripcion', 's.estado']);
        $hoy = Calendario::hoy();

        return ['cliente' => $p->razon_social, 'cuenta_id' => $p->cuenta_id, 'series' => $series->all(),
            'en_garantia' => $series->filter(fn ($s) => ($s->garantia_hasta ?? '') >= $hoy || ($s->garantia_fabricante_hasta ?? '') >= $hoy)->count(),
            'tickets' => DB::table('tickets_postventa')->where('cuenta_id', $p->cuenta_id)->orderByRaw("estado in ('resuelto','cerrado')")->orderByDesc('abierto_at')->limit(10)
                ->get(['id', 'codigo', 'equipo', 'reclamo', 'estado', 'abierto_at'])->map(fn ($t) => (array) $t + ['visita' => DB::table('visitas_tecnicas')->where('ticket_id', $t->id)->where('estado', '!=', 'cerrada')->orderBy('programada_at')->first(['programada_at', 'tecnico'])])->all(),
            'proximos' => DB::table('planes_mantenimiento')->where('cuenta_id', $p->cuenta_id)->where('activo', true)->orderBy('proxima')->get(['alcance', 'proxima', 'frecuencia_meses'])->all(),
            'informes' => DB::table('visitas_tecnicas as v')->join('planes_mantenimiento as pl', 'pl.id', '=', 'v.plan_id')->where('pl.cuenta_id', $p->cuenta_id)->whereNotNull('v.informe')->orderByDesc('v.fecha')
                ->get(['v.id', 'v.informe', 'v.fecha', 'pl.alcance'])->all()];
    }
}
