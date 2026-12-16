<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): el último precio pagado de cada ítem (con su historial y la alerta cuando
 * lo estimado u ofertado se aleja más del % del parámetro) y los acuerdos de precio con un proveedor hasta una fecha.
 */
final class PreciosService
{
    public const PARAMETRO_ALERTA = 'compras.alerta_precio_pct';

    public const PERMISO_ACUERDOS = 'compras.acuerdos-precio';

    /**
     * Lo pagado por el ítem en órdenes aprobadas o recibidas, de lo más reciente a lo más antiguo.
     *
     * @return list<array{precio: string, proveedor: string, proveedor_id: ?int, orden: string, orden_id: int, fecha: CarbonImmutable}>
     */
    public function historial(int $productoId, int $cuantos = 5): array
    {
        return DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')
            ->where('l.producto_id', $productoId)->whereIn('o.estado', ['aprobada', 'recibida_parcial', 'recibida'])
            ->orderByDesc('o.fecha')->orderByDesc('o.id')->limit($cuantos)
            ->get(['l.precio_unitario', 'o.proveedor_nombre', 'o.proveedor_party_id', 'o.codigo', 'o.id', 'o.fecha'])
            ->map(fn (object $r): array => ['precio' => bcadd((string) $r->precio_unitario, '0', 2), 'proveedor' => (string) $r->proveedor_nombre, 'proveedor_id' => $r->proveedor_party_id === null ? null : (int) $r->proveedor_party_id,
                'orden' => (string) $r->codigo, 'orden_id' => (int) $r->id, 'fecha' => CarbonImmutable::parse($r->fecha)])->all();
    }

    /** @return ?array{precio: string, proveedor: string, proveedor_id: ?int, orden: string, orden_id: int, fecha: CarbonImmutable} */
    public function ultimo(int $productoId): ?array
    {
        return $this->historial($productoId, 1)[0] ?? null;
    }

    /** Cuánto se aleja un precio del último pagado, en % con un decimal (positivo: más caro). Null si no hay con qué comparar. */
    public function desvio(string $precio, ?string $ultimo): ?string
    {
        if ($ultimo === null || bccomp($ultimo, '0', 2) <= 0) {
            return null;
        }

        return number_format((float) bcdiv(bcmul(bcsub($precio, $ultimo, 4), '100', 6), $ultimo, 6), 1, '.', '');
    }

    public function umbral(): string
    {
        return app(ParametrosService::class)->decimal(self::PARAMETRO_ALERTA);
    }

    /** Si el desvío pasa el umbral del parámetro (en cualquier sentido). */
    public function alerta(?string $desvio): bool
    {
        return $desvio !== null && bccomp(ltrim($desvio, '-'), $this->umbral(), 1) > 0;
    }

    /** El acuerdo vigente hoy (o en la fecha) con ese proveedor para el ítem. */
    public function acuerdo(int $proveedorPartyId, int $productoId, ?CarbonImmutable $fecha = null): ?object
    {
        $dia = ($fecha ?? CarbonImmutable::parse(Calendario::hoy()))->toDateString();

        return DB::table('acuerdos_precio')->where('proveedor_party_id', $proveedorPartyId)->where('producto_id', $productoId)->where('activo', true)
            ->where('vigente_desde', '<=', $dia)->where('vigente_hasta', '>=', $dia)->orderByDesc('id')->first();
    }

    /** Los acuerdos vigentes de un ítem con cualquier proveedor (para avisar al pedir). */
    public function acuerdosDe(int $productoId): array
    {
        $hoy = Calendario::hoy();

        return DB::table('acuerdos_precio as a')->join('parties as p', 'p.id', '=', 'a.proveedor_party_id')->where('a.producto_id', $productoId)->where('a.activo', true)
            ->where('a.vigente_desde', '<=', $hoy)->where('a.vigente_hasta', '>=', $hoy)->orderBy('a.precio')
            ->get(['a.id', 'a.precio', 'a.vigente_hasta', 'p.razon_social'])->map(fn (object $a): array => (array) $a)->all();
    }

    /**
     * La lista de acuerdos con cuántas veces se usaron (líneas de orden que lo aplicaron).
     *
     * @return list<array<string, mixed>>
     */
    public function acuerdos(bool $soloVigentes = false): array
    {
        $hoy = Calendario::hoy();

        return DB::table('acuerdos_precio as a')->join('parties as p', 'p.id', '=', 'a.proveedor_party_id')->join('productos as pr', 'pr.id', '=', 'a.producto_id')
            ->when($soloVigentes, fn ($q) => $q->where('a.activo', true)->where('a.vigente_hasta', '>=', $hoy))
            ->orderByRaw('a.activo desc, a.vigente_hasta')
            ->get(['a.*', 'p.razon_social as proveedor', 'pr.codigo as producto_codigo', 'pr.descripcion as producto'])
            ->map(function (object $a) use ($hoy): array {
                $usos = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->where('l.acuerdo_precio_id', $a->id)->where('o.estado', '!=', 'anulada');

                return (array) $a + ['usos' => (clone $usos)->count(), 'monto' => (string) ((clone $usos)->sum('l.subtotal') ?: '0'),
                    'vigente' => $a->activo && $a->vigente_desde <= $hoy && $a->vigente_hasta >= $hoy,
                    'vence_pronto' => $a->activo && $a->vigente_hasta >= $hoy && $a->vigente_hasta <= CarbonImmutable::parse($hoy)->addDays(PortadaAcuerdosService::DIAS_PRONTO)->toDateString()];
            })->all();
    }

    public function crearAcuerdo(int $proveedorPartyId, int $productoId, string $precio, CarbonImmutable $desde, CarbonImmutable $hasta, ?string $nota): int
    {
        if (bccomp($precio, '0', 4) <= 0) {
            throw new RuntimeException('El precio del acuerdo va mayor que cero.');
        }

        if ($hasta->lt($desde)) {
            throw new RuntimeException('El acuerdo vence antes de empezar.');
        }

        if ($this->acuerdo($proveedorPartyId, $productoId, $desde) !== null) {
            throw new RuntimeException('Ya hay un acuerdo vigente con ese proveedor para el ítem: termínalo primero.');
        }

        return (int) DB::table('acuerdos_precio')->insertGetId(['proveedor_party_id' => $proveedorPartyId, 'producto_id' => $productoId, 'precio' => $precio,
            'vigente_desde' => $desde->toDateString(), 'vigente_hasta' => $hasta->toDateString(), 'nota' => $nota, 'activo' => true,
            'created_by' => auth()->id(), 'created_at' => now()]);
    }

    public function terminarAcuerdo(int $id, ?string $motivo = null): void
    {
        DB::table('acuerdos_precio')->where('id', $id)->update(['activo' => false, 'motivo_fin' => $motivo, 'terminado_el' => Calendario::hoy(), 'terminado_por' => auth()->id(), 'updated_by' => auth()->id(), 'updated_at' => now()]);
    }
}
