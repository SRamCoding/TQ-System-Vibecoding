<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Services;

use App\Modules\Crm\Oportunidades\Services\DatosOportunidad;
use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Numeracion\FormatoNumeracion;
use App\Modules\Nucleo\Numeracion\ReinicioNumeracion;
use App\Modules\Nucleo\Services\NumeracionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (ficha t6-postventa, flujo 8): empieza siempre por identificar el equipo (su serie dice a quién se compró,
 * cuándo se instaló y si sigue en garantía). El ticket vence según su nivel de servicio; en garantía del fabricante se
 * gestiona con él; fuera de garantía no se atiende sin cotización aceptada y vuelve al CRM como oportunidad.
 */
final readonly class PostventaService
{
    public const string PERMISO_VER = 'erp.postventa.ver';

    public const string PERMISO_ATENDER = 'erp.postventa.atender';

    /** Observación 10.4: quien recibe el aviso de las notas bajas de la encuesta. */
    public const string PERMISO_GERENCIA = 'erp.postventa.gerencia';

    /** Horas de atención por prioridad (SLA). */
    public const array SLA = ['alta' => 8, 'media' => 24, 'baja' => 72];

    /** Ingreso de series al almacén con la recepción de una orden. */
    public function ingresar(int $productoId, array $series, ?int $ordenId, CarbonImmutable $fecha, string $ubicacion, ?int $almacenId = null): void
    {
        // Observación 10.1: única en el sistema; queda en el almacén que recibe (por omisión, el central) y en su historia.
        $almacenId = $almacenId ?? DB::table('almacenes')->where('tipo', 'central')->value('id');
        $orden = $ordenId === null ? null : DB::table('ordenes')->where('id', $ordenId)->first(['codigo', 'proveedor_nombre']);

        foreach ($series as $s) {
            $s = trim((string) $s);

            if ($s === '') {
                continue;
            }

            if (DB::table('series')->where('serie', $s)->exists()) {
                throw new RuntimeException("La serie {$s} ya está registrada en el sistema.");
            }

            $id = DB::table('series')->insertGetId(['producto_id' => $productoId, 'serie' => $s, 'orden_id' => $ordenId, 'ingreso' => $fecha->toDateString(), 'ubicacion' => $ubicacion,
                'almacen_id' => $almacenId, 'estado' => 'en_almacen', 'created_at' => now(), 'updated_at' => now()]);

            if ($orden !== null) {
                $this->evento($id, $fecha, 'comprada', "Comprada con {$orden->codigo} · {$orden->proveedor_nombre}", $orden->codigo);
            }

            $this->evento($id, $fecha, 'recibida', 'Recibida en '.($ubicacion !== '' ? $ubicacion : 'almacén'), $orden?->codigo);
        }
    }

    /** Despacho e instalación: desde aquí corre la garantía al cliente (por omisión, 24 meses desde la instalación). */
    public function instalar(string $serie, int $proyectoId, CarbonImmutable $despacho, string $lugar, int $mesesGarantia = 24, ?int $mesesFabricante = 36): void
    {
        $n = DB::table('series')->where('serie', $serie)->update(['proyecto_id' => $proyectoId, 'despacho' => $despacho->toDateString(), 'instalada_en' => $lugar, 'estado' => 'instalada',
            'garantia_hasta' => $despacho->addMonths($mesesGarantia)->toDateString(), 'garantia_fabricante_hasta' => $mesesFabricante === null ? null : $despacho->addMonths($mesesFabricante)->toDateString(), 'updated_at' => now()]);

        if ($n === 0) {
            throw new RuntimeException("No hay ninguna serie {$serie} en el almacén.");
        }

        $id = (int) DB::table('series')->where('serie', $serie)->value('id');
        DB::table('series')->where('id', $id)->update(['almacen_id' => null]);
        $this->evento($id, $despacho, 'instalada', "Instalada en {$lugar}", null);
    }

    /**
     * Observación 10.1: el almacén mueve una serie (despacho, transferencia, devolución, venta, dañada…); su historia
     * queda anotada. Las series son de Postventa: el almacén las usa por aquí.
     *
     * @param  array<string, mixed>  $cambios  columnas de `series`
     */
    public function moverSerie(string $serie, array $cambios, string $evento, string $detalle, ?string $documento, CarbonImmutable $fecha): void
    {
        $id = DB::table('series')->where('serie', $serie)->value('id');

        if ($id === null) {
            throw new RuntimeException("La serie {$serie} no existe.");
        }

        DB::table('series')->where('id', $id)->update([...$cambios, 'updated_at' => now()]);
        $this->evento((int) $id, $fecha, $evento, $detalle, $documento);
    }

    /** Observación 10.1: una línea de la historia de la serie. */
    public function evento(int $serieId, CarbonImmutable $fecha, string $evento, string $detalle, ?string $documento): void
    {
        DB::table('serie_eventos')->insert(['serie_id' => $serieId, 'fecha' => $fecha->toDateString(), 'evento' => $evento, 'detalle' => mb_substr($detalle, 0, 300), 'documento' => $documento, 'created_at' => now()]);
    }

    /**
     * Observación 10.1: la historia de una serie: lo anotado y sus tickets de ayuda, de lo más viejo a lo más nuevo.
     *
     * @return list<array{fecha: string, evento: string, detalle: string, documento: ?string}>
     */
    public function historia(int $serieId): array
    {
        $eventos = DB::table('serie_eventos')->where('serie_id', $serieId)->get(['fecha', 'evento', 'detalle', 'documento'])
            ->map(fn (object $e): array => ['fecha' => (string) $e->fecha, 'evento' => $e->evento, 'detalle' => $e->detalle, 'documento' => $e->documento])->all();

        foreach (DB::table('tickets_postventa')->where('serie_id', $serieId)->get(['codigo', 'reclamo', 'created_at', 'estado']) as $t) {
            $eventos[] = ['fecha' => CarbonImmutable::parse($t->created_at)->toDateString(), 'evento' => 'ticket', 'detalle' => "Ticket de ayuda «{$t->reclamo}» · {$t->estado}", 'documento' => $t->codigo];
        }

        usort($eventos, fn (array $a, array $b): int => $a['fecha'] <=> $b['fecha']);

        return $eventos;
    }

    /** Observación 10.1: la garantía que vale: la que venza después entre la del contrato con el cliente y la del proveedor. */
    public function garantiaHasta(object $serie): ?string
    {
        $fechas = array_filter([$serie->garantia_hasta ?? null, $serie->garantia_fabricante_hasta ?? null]);

        return $fechas === [] ? null : max(array_map('strval', $fechas));
    }

    /** La vida completa de un equipo por su serie (completa o la parte final). */
    public function rastrear(string $texto): ?object
    {
        $texto = trim($texto);

        return $texto === '' ? null : DB::table('series as s')->join('productos as p', 'p.id', '=', 's.producto_id')->leftJoin('ordenes as o', 'o.id', '=', 's.orden_id')->leftJoin('proyectos as y', 'y.id', '=', 's.proyecto_id')
            ->where(fn ($q) => $q->where('s.serie', $texto)->orWhere('s.serie', 'ilike', "%{$texto}"))
            ->first(['s.*', 'p.codigo as producto', 'p.descripcion', 'o.codigo as orden', 'o.proveedor_nombre', 'y.codigo as proyecto', 'y.nombre as proyecto_nombre']);
    }

    /** El estado de garantía de un equipo hoy. */
    public function garantia(?object $serie): string
    {
        $hoy = Calendario::hoy();

        return match (true) {
            $serie === null || $serie->garantia_hasta === null => 'vencida',
            $serie->garantia_hasta >= $hoy => 'vigente',
            $serie->garantia_fabricante_hasta !== null && $serie->garantia_fabricante_hasta >= $hoy => 'fabricante',
            default => 'vencida',
        };
    }

    public function abrir(int $cuentaId, ?string $serie, string $equipo, string $reclamo, string $prioridad, ?int $responsableId, ?CarbonImmutable $cuando = null): int
    {
        if (! isset(self::SLA[$prioridad])) {
            throw new RuntimeException('Prioridad alta, media o baja.');
        }

        $s = $serie === null ? null : $this->rastrear($serie);
        $abierto = $cuando ?? Calendario::ahora();

        return DB::transaction(fn (): int => (int) DB::table('tickets_postventa')->insertGetId([
            'codigo' => app(NumeracionService::class)->siguiente('ticket_postventa', new FormatoNumeracion('TK', ReinicioNumeracion::Nunca), Calendario::ahora()),
            'cuenta_id' => $cuentaId, 'serie_id' => $s?->id, 'equipo' => $s === null ? $equipo : "{$s->descripcion} · serie {$s->serie}", 'proyecto_id' => $s?->proyecto_id,
            'reclamo' => trim($reclamo), 'prioridad' => $prioridad, 'abierto_at' => $abierto, 'vence_at' => $abierto->addHours(self::SLA[$prioridad]),
            'garantia' => $this->garantia($s), 'estado' => $this->garantia($s) === 'vencida' ? 'por_cotizar' : 'abierto', 'responsable_user_id' => $responsableId, 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    public function cambiarEstado(int $ticketId, string $estado, ?string $solucion = null): void
    {
        DB::table('tickets_postventa')->where('id', $ticketId)->update(['estado' => $estado, 'solucion' => $solucion ?? DB::raw('solucion'),
            'resuelto_at' => in_array($estado, ['resuelto', 'cerrado'], true) ? (DB::table('tickets_postventa')->where('id', $ticketId)->value('resuelto_at') ?? Calendario::ahora()) : null, 'updated_at' => now()]);

        // Observación 10.4: al resolverse nace la encuesta (su enlace se copia y se manda al cliente).
        if (in_array($estado, ['resuelto', 'cerrado'], true)) {
            app(ServicioService::class)->encuesta($ticketId);
        }
    }

    public function visita(int $ticketId, CarbonImmutable $fecha, string $tecnico, string $horas, string $materiales, ?string $nota): void
    {
        DB::table('visitas_tecnicas')->insert(['ticket_id' => $ticketId, 'fecha' => $fecha->toDateString(), 'tecnico' => $tecnico, 'horas' => $horas, 'materiales' => $materiales, 'nota' => $nota, 'created_at' => now(), 'updated_at' => now()]);

        if (DB::table('tickets_postventa')->where('id', $ticketId)->value('estado') === 'abierto') {
            $this->cambiarEstado($ticketId, 'en_atencion');
        }
    }

    /** Fuera de garantía: vuelve al CRM como oportunidad (no se atiende sin cotización aceptada). */
    public function cotizar(int $ticketId, string $monto, User $quien): int
    {
        return DB::transaction(function () use ($ticketId, $monto, $quien): int {
            $t = DB::table('tickets_postventa')->lockForUpdate()->find($ticketId);

            if ($t->oportunidad_id !== null) {
                return (int) $t->oportunidad_id;
            }

            $o = app(OportunidadesService::class)->crear($t->cuenta_id, new DatosOportunidad("Reparación fuera de garantía · {$t->codigo}", "{$t->equipo}: {$t->reclamo}", $monto,
                (int) DB::table('monedas')->where('codigo', 'PEN')->value('id'), Calendario::ahora()->addDays(15), (int) DB::table('lineas_solucion')->where('codigo', 'VIDEOVIGILANCIA')->value('id'),
                (int) DB::table('origenes_comerciales')->where('codigo', 'REFERENCIA')->value('id'), $quien->id), [], $quien);
            DB::table('tickets_postventa')->where('id', $ticketId)->update(['oportunidad_id' => $o->id, 'estado' => 'por_cotizar', 'updated_at' => now()]);

            return $o->id;
        });
    }
}
