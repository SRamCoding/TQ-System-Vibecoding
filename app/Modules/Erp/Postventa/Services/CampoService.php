<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Services;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Postventa\Models\VisitaTecnica;
use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Nucleo\Excepciones\ImputacionRechazada;
use App\Modules\Nucleo\Imputacion\CentroDeCosto;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Numeracion\ReinicioNumeracion;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Services\NumeracionService;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Observación 10.4 (ficha t6-postventa, MV-111): las visitas del técnico (preventivas, correctivas, instalaciones) y los
 * planes de mantenimiento. En el celular: lista de chequeo, fotos de antes y después, materiales (del almacén o de la
 * camioneta), firma del cliente y «Cerrar visita». El costo (horas al costo hora, materiales y movilidad) se carga al
 * proyecto del equipo si está en garantía o el plan lo incluye; si no, es gasto directo de Operaciones.
 */
final class CampoService
{
    public const string PARAMETRO_COSTO_HORA = 'postventa.costo_hora';

    public const array MODALIDADES = ['incluido' => 'incluido en contrato', 'por_visita' => 'por visita', 'suscripcion' => 'suscripción mensual'];

    private function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    // ── Plantillas y planes ─────────────────────────────────────────────────────────────────────────────────────

    /** @param  list<string>  $items */
    public function guardarPlantilla(?int $id, string $nombre, array $items): int
    {
        $items = array_values(array_filter(array_map('trim', $items)));

        if (trim($nombre) === '' || $items === []) {
            throw new RuntimeException('La plantilla lleva nombre y al menos un chequeo.');
        }

        $datos = ['nombre' => trim($nombre), 'items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'updated_at' => now()];

        if ($id !== null) {
            DB::table('plantillas_chequeo')->where('id', $id)->update($datos);

            return $id;
        }

        return (int) DB::table('plantillas_chequeo')->insertGetId($datos + ['created_at' => now()]);
    }

    public function crearPlan(int $cuentaId, ?int $proyectoId, string $alcance, int $meses, string $modalidad, ?string $precio, int $plantillaId, string $lugar, string $tecnico, CarbonImmutable $primera): int
    {
        if (! isset(self::MODALIDADES[$modalidad]) || $meses < 1 || $meses > 24) {
            throw new RuntimeException('Revisa la frecuencia (1 a 24 meses) y la modalidad.');
        }

        if ($modalidad === 'por_visita' && ($precio === null || bccomp($precio, '0', 2) <= 0)) {
            throw new RuntimeException('Un plan por visita lleva su precio.');
        }

        return DB::transaction(function () use ($cuentaId, $proyectoId, $alcance, $meses, $modalidad, $precio, $plantillaId, $lugar, $tecnico, $primera): int {
            $id = (int) DB::table('planes_mantenimiento')->insertGetId(['codigo' => app(NumeracionService::class)->siguiente('plan_mantenimiento', new FormatoNumeracion('PM', ReinicioNumeracion::Nunca), Calendario::ahora()),
                'cuenta_id' => $cuentaId, 'proyecto_id' => $proyectoId, 'alcance' => trim($alcance), 'frecuencia_meses' => $meses, 'modalidad' => $modalidad, 'precio' => $precio,
                'plantilla_id' => $plantillaId, 'lugar' => trim($lugar), 'tecnico' => trim($tecnico), 'proxima' => $primera->toDateString(), 'activo' => true, 'created_at' => now(), 'updated_at' => now()]);
            $this->programarPlan($id);

            return $id;
        });
    }

    /** Cada plan tiene siempre su próxima visita programada en la agenda del técnico (se crea sola). */
    public function programarPlan(int $planId): ?int
    {
        $p = DB::table('planes_mantenimiento')->where('id', $planId)->first();

        if ($p === null || ! $p->activo || DB::table('visitas_tecnicas')->where('plan_id', $planId)->whereIn('estado', ['programada', 'en_curso'])->exists()) {
            return null;
        }

        $items = json_decode((string) DB::table('plantillas_chequeo')->where('id', $p->plantilla_id)->value('items'), true) ?: [];

        return (int) DB::table('visitas_tecnicas')->insertGetId(['plan_id' => $p->id, 'tipo' => 'preventiva', 'estado' => 'programada', 'fecha' => $p->proxima,
            'programada_at' => CarbonImmutable::parse($p->proxima.' 09:00', 'America/Lima'), 'tecnico' => $p->tecnico, 'horas' => 0, 'materiales' => 0, 'lugar' => $p->lugar,
            'titulo' => 'Mantenimiento preventivo · '.$p->alcance, 'chequeo' => json_encode(array_map(fn ($i) => ['item' => $i, 'hecho' => false, 'nota' => null], $items), JSON_UNESCAPED_UNICODE),
            'en_garantia' => $p->modalidad === 'incluido', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** @return list<array<string, mixed>> */
    public function planes(): array
    {
        return DB::table('planes_mantenimiento as p')->join('cuentas as c', 'c.id', '=', 'p.cuenta_id')->join('parties as pa', 'pa.id', '=', 'c.party_id')->where('p.activo', true)
            ->orderBy('p.proxima')->get(['p.*', 'pa.razon_social as cliente'])
            ->map(fn (object $p): array => (array) $p + ['vencida' => $p->proxima < $this->hoy()->toDateString(), 'dias' => (int) $this->hoy()->diffInDays(CarbonImmutable::parse($p->proxima), false)])->all();
    }

    /** Las visitas preventivas que pasaron su fecha sin cerrarse (coral y aviso en Mien). */
    public function preventivasVencidas(): array
    {
        return DB::table('visitas_tecnicas as v')->join('planes_mantenimiento as p', 'p.id', '=', 'v.plan_id')->join('cuentas as c', 'c.id', '=', 'p.cuenta_id')->join('parties as pa', 'pa.id', '=', 'c.party_id')
            ->where('v.tipo', 'preventiva')->where('v.estado', '!=', 'cerrada')->where('v.fecha', '<', $this->hoy()->toDateString())
            ->get(['v.id', 'v.fecha', 'p.codigo', 'p.alcance', 'pa.razon_social'])->map(fn (object $r): array => (array) $r)->all();
    }

    // ── El día del técnico ──────────────────────────────────────────────────────────────────────────────────────

    /** @return list<string> */
    public function tecnicos(): array
    {
        return DB::table('visitas_tecnicas')->whereNotNull('tecnico')->distinct()->orderBy('tecnico')->pluck('tecnico')->all();
    }

    /** Las visitas de un técnico en un día (y las vencidas que siguen abiertas), por hora. */
    public function dia(string $tecnico, CarbonImmutable $dia): array
    {
        return DB::table('visitas_tecnicas as v')->leftJoin('tickets_postventa as t', 't.id', '=', 'v.ticket_id')->leftJoin('planes_mantenimiento as p', 'p.id', '=', 'v.plan_id')
            ->leftJoin('cuentas as c', 'c.id', '=', DB::raw('coalesce(t.cuenta_id, p.cuenta_id)'))->leftJoin('parties as pa', 'pa.id', '=', 'c.party_id')
            ->where('v.tecnico', $tecnico)->where(fn ($q) => $q->where('v.fecha', $dia->toDateString())->orWhere(fn ($w) => $w->where('v.fecha', '<', $dia->toDateString())->where('v.estado', '!=', 'cerrada')))
            ->orderBy('v.programada_at')->get(['v.*', 't.codigo as ticket', 't.prioridad', 't.vence_at', 'pa.razon_social as cliente'])->map(fn (object $v): array => (array) $v)->all();
    }

    public function visita(int $id): VisitaTecnica
    {
        return VisitaTecnica::query()->findOrFail($id);
    }

    /** Agenda una visita correctiva para un ticket. */
    public function programar(int $ticketId, CarbonImmutable $cuando, string $tecnico, ?string $lugar): int
    {
        $t = DB::table('tickets_postventa')->where('id', $ticketId)->first() ?? throw new RuntimeException('El ticket no existe.');
        $plantilla = DB::table('plantillas_chequeo')->where('nombre', 'Correctivo de cámara')->value('items');
        $items = json_decode((string) $plantilla, true) ?: ['Revisar el equipo', 'Probar funcionamiento'];
        $id = (int) DB::table('visitas_tecnicas')->insertGetId(['ticket_id' => $ticketId, 'tipo' => 'correctiva', 'estado' => 'programada', 'fecha' => $cuando->toDateString(), 'programada_at' => $cuando,
            'tecnico' => $tecnico, 'horas' => 0, 'materiales' => 0, 'lugar' => $lugar ?? DB::table('series')->where('id', $t->serie_id)->value('instalada_en'), 'titulo' => "{$t->codigo} · ".mb_substr($t->reclamo, 0, 100),
            'chequeo' => json_encode(array_map(fn ($i) => ['item' => $i, 'hecho' => false, 'nota' => null], $items), JSON_UNESCAPED_UNICODE), 'en_garantia' => $t->garantia !== 'vencida',
            'created_at' => now(), 'updated_at' => now()]);

        if ($t->estado === 'abierto') {
            app(PostventaService::class)->cambiarEstado($ticketId, 'en_atencion');
        }

        return $id;
    }

    public function empezar(int $visitaId): void
    {
        $v = $this->visita($visitaId);

        if ($v->estado === 'programada') {
            $v->update(['estado' => 'en_curso']);
        }
    }

    public function chequear(int $visitaId, int $indice, bool $hecho, ?string $nota = null): void
    {
        $v = $this->visita($visitaId);
        $lista = $v->chequeo ?? [];

        if (! isset($lista[$indice]) || $v->estado === 'cerrada') {
            return;
        }

        $lista[$indice]['hecho'] = $hecho;
        $lista[$indice]['nota'] = $nota ?? $lista[$indice]['nota'];
        $v->update(['chequeo' => $lista, 'estado' => $v->estado === 'programada' ? 'en_curso' : $v->estado]);
    }

    public function foto(int $visitaId, UploadedFile $archivo, string $momento): void
    {
        $v = $this->visita($visitaId);
        $fotos = $v->fotos ?? [];
        $fotos[] = ['ruta' => $archivo->store('postventa/fotos', 'local'), 'momento' => $momento === 'antes' ? 'antes' : 'despues'];
        $v->update(['fotos' => $fotos]);
    }

    /** Lo que el técnico usa sale del almacén (o de la camioneta) a su costo promedio. */
    public function material(int $visitaId, int $almacenId, int $productoId, string $cantidad, ?string $serie = null): void
    {
        DB::transaction(function () use ($visitaId, $almacenId, $productoId, $cantidad, $serie): void {
            $v = $this->visita($visitaId);

            if ($v->estado === 'cerrada') {
                throw new RuntimeException('La visita ya se cerró.');
            }

            $doc = $v->ticket_id !== null ? (string) DB::table('tickets_postventa')->where('id', $v->ticket_id)->value('codigo') : 'Visita '.$v->id;
            $costo = app(AlmacenService::class)->aplicar($almacenId, $productoId, 'postventa', $cantidad, null, $doc, null, $this->hoy(), ['motivo' => $v->titulo, 'series' => $serie ? [$serie] : []]);
            DB::table('visita_materiales')->insert(['visita_id' => $v->id, 'almacen_id' => $almacenId, 'producto_id' => $productoId, 'cantidad' => $cantidad,
                'costo' => bcadd(bcmul($cantidad, $costo, 4), '0.005', 2), 'serie' => $serie]);
            $v->update(['materiales' => (string) DB::table('visita_materiales')->where('visita_id', $v->id)->sum('costo')]);
        });
    }

    public function firmar(int $visitaId, string $imagen, string $quien): void
    {
        if (! str_starts_with($imagen, 'data:image/png;base64,') || strlen($imagen) > 400000 || trim($quien) === '') {
            throw new RuntimeException('Falta la firma o el nombre de quien firma.');
        }

        $this->visita($visitaId)->update(['firma' => $imagen, 'firmado_por' => mb_substr(trim($quien), 0, 120)]);
    }

    /**
     * «Cerrar visita»: horas, hallazgos y si el ticket queda resuelto. Calcula el costo y lo imputa; si es preventiva,
     * numera el informe y programa la siguiente; los hallazgos marcados abren un ticket.
     */
    public function cerrar(int $visitaId, string $horas, string $movilidad, ?string $hallazgos, bool $resuelto, ?string $solucion, bool $abrirTicket = false): void
    {
        DB::transaction(function () use ($visitaId, $horas, $movilidad, $hallazgos, $resuelto, $solucion, $abrirTicket): void {
            $v = VisitaTecnica::query()->lockForUpdate()->findOrFail($visitaId);

            if ($v->estado === 'cerrada') {
                throw new RuntimeException('La visita ya se cerró.');
            }

            if (bccomp($horas, '0', 1) <= 0) {
                throw new RuntimeException('Anota las horas de la visita.');
            }

            if ($v->tipo === 'preventiva' && $v->firma === null) {
                throw new RuntimeException('Falta la firma del cliente: es la conformidad del mantenimiento.');
            }

            $costo = bcadd(bcadd(bcmul($horas, app(ParametrosService::class)->decimal(self::PARAMETRO_COSTO_HORA), 4), (string) $v->materiales, 4), $movilidad, 2);
            $informe = $v->tipo === 'preventiva' ? app(NumeracionService::class)->siguiente('informe_mantenimiento', new FormatoNumeracion('MP'), Calendario::ahora()) : null;
            $v->update(['estado' => 'cerrada', 'horas' => $horas, 'movilidad' => $movilidad, 'hallazgos' => $hallazgos, 'costo' => $costo, 'informe' => $informe, 'fecha' => $this->hoy()->toDateString()]);
            $this->imputar($v->refresh());

            if ($v->ticket_id !== null) {
                app(PostventaService::class)->cambiarEstado($v->ticket_id, $resuelto ? 'resuelto' : 'en_atencion', $resuelto ? $solucion : null);

                if ($resuelto) {
                    DB::table('tickets_postventa')->where('id', $v->ticket_id)->update(['cerrado_por' => $v->tecnico]);
                }
            }

            if ($v->plan_id !== null) {
                $p = DB::table('planes_mantenimiento')->where('id', $v->plan_id)->first();
                DB::table('planes_mantenimiento')->where('id', $p->id)->update(['proxima' => $this->hoy()->addMonths((int) $p->frecuencia_meses)->toDateString(), 'updated_at' => now()]);
                $this->programarPlan($p->id);

                if ($abrirTicket && trim((string) $hallazgos) !== '') {
                    $t = app(PostventaService::class)->abrir((int) $p->cuenta_id, null, $p->alcance, 'Hallazgo del mantenimiento '.$informe.': '.trim((string) $hallazgos), 'media', auth()->id());
                    DB::table('tickets_postventa')->where('id', $t)->update(['proyecto_id' => $p->proyecto_id, 'garantia' => $p->modalidad === 'incluido' ? 'vigente' : 'vencida', 'estado' => 'abierto']);
                }
            }
        });
    }

    /** El costo de la visita: al proyecto (partida de garantía) si está en garantía; si no, gasto directo de Operaciones. */
    private function imputar(VisitaTecnica $v): void
    {
        if (bccomp((string) $v->costo, '0', 2) <= 0) {
            return;
        }

        $proyecto = $v->ticket_id !== null ? DB::table('tickets_postventa')->where('id', $v->ticket_id)->value('proyecto_id') : DB::table('planes_mantenimiento')->where('id', $v->plan_id)->value('proyecto_id');
        $partida = $v->en_garantia && $proyecto !== null ? self::partidaGarantia((int) $proyecto) : null;
        $destino = $partida !== null
            ? app(PartidasService::class)->destino($partida, null, 'Postventa en garantía: '.$v->titulo)
            : new CentroDeCosto((int) DB::table('centros_costo')->where('codigo', 'OPE')->value('id'));
        $imp = app(ImputacionService::class);

        try {
            $imp->destinar($v, $destino, Calendario::ahora(), 'PEN');
        } catch (ImputacionRechazada) {
            // Supuesto (ficha): si el proyecto ya no acepta costos (cerrado), la postventa va a gasto directo de Operaciones.
            $v->update(['en_garantia' => false]);
            $imp->destinar($v, new CentroDeCosto((int) DB::table('centros_costo')->where('codigo', 'OPE')->value('id')), Calendario::ahora(), 'PEN');
        }

        $imp->mover($v, MomentoImputacion::Comprometido, (string) $v->costo);
        $imp->mover($v, MomentoImputacion::Ejecutado, (string) $v->costo);

        // Observación 21.6 (MV-183): fuera de garantía, la visita es gasto directo de Operaciones en el presupuesto de la
        // empresa (rubro Movilidad y viáticos; ya hecha y pagada). Si pasa el saldo, el motivo dice de dónde salió.
        if (! $v->en_garantia || $partida === null) {
            $ticket = $v->ticket_id === null ? null : DB::table('tickets_postventa')->where('id', $v->ticket_id)->value('codigo');
            app(PresupuestoEmpresaService::class)->registrarGasto('postventa', ['tipo' => 'visita_tecnica', 'id' => (int) $v->id, 'codigo' => $ticket ?? 'Visita '.$v->id,
                'url' => $v->ticket_id === null ? null : '/postventa/ticket/'.$v->ticket_id], null, 'Movilidad y viáticos', (int) DB::table('centros_costo')->where('codigo', 'OPE')->value('id'),
                Calendario::ahora(), (string) $v->costo, (string) $v->costo, 'Visita fuera de garantía: '.$v->titulo, 'Postventa (Operaciones)', 'Visita de postventa fuera de garantía');
        }
    }

    /** La partida donde cae la postventa de un proyecto: la de garantía si existe; si no, gastos generales. */
    public static function partidaGarantia(int $proyectoId): ?int
    {
        $base = fn () => DB::table('partidas_control')->where('proyecto_id', $proyectoId)->where('es_hoja', true);

        return ($base()->where('nombre', 'ilike', '%garant%')->where('es_no_presupuestado', false)->value('id') ?? $base()->where('es_gastos_generales', true)->value('id'))
            ?? DB::table('partidas_control')->where('proyecto_id', $proyectoId)->where('es_gastos_generales', true)->value('id');
    }

    /** El informe del mantenimiento en PDF (chequeos, hallazgos, fotos y firma). */
    public function informePdf(int $visitaId): string
    {
        $v = $this->visita($visitaId);

        if ($v->informe === null) {
            throw new RuntimeException('El informe sale al cerrar una visita preventiva.');
        }

        $p = DB::table('planes_mantenimiento as p')->join('cuentas as c', 'c.id', '=', 'p.cuenta_id')->join('parties as pa', 'pa.id', '=', 'c.party_id')->where('p.id', $v->plan_id)->first(['p.*', 'pa.razon_social']);
        $fotos = array_map(fn (array $f): array => $f + ['data' => Storage::disk('local')->exists($f['ruta']) ? 'data:'.(Storage::disk('local')->mimeType($f['ruta']) ?: 'image/jpeg').';base64,'.base64_encode((string) Storage::disk('local')->get($f['ruta'])) : null], $v->fotos ?? []);
        $tickets = DB::table('tickets_postventa')->where('reclamo', 'like', '%'.$v->informe.'%')->pluck('codigo')->all();
        $html = view('postventa::pdf.informe', ['v' => $v, 'p' => $p, 'fotos' => $fotos, 'tickets' => $tickets])->render();

        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false])->loadHTML($html)->setPaper('a4')->output();
    }
}
