<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Resumen;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Presupuestos\Resumen\Soles;
use App\Modules\Erp\Proyectos\Resumen\ContenidoTarjeta;
use App\Modules\Erp\Proyectos\Resumen\FilaDesglose;
use App\Modules\Erp\Proyectos\Resumen\LineaResumen;
use App\Modules\Erp\Proyectos\Resumen\SeccionResumen;
use App\Modules\Erp\Proyectos\Resumen\TarjetaResumen;
use App\Modules\Nucleo\Models\User;

/** MVP rápido (t5-finanzas): «¿Cuánto se ganó de verdad?» en el tablero del proyecto. */
final class TarjetaResultado implements TarjetaResumen
{
    public function clave(): string
    {
        return 'resultado';
    }

    public function seccion(): SeccionResumen
    {
        return SeccionResumen::Cobranza;
    }

    public function orden(): int
    {
        return 10;
    }

    public function exigeCostos(): bool
    {
        return true;
    }

    public function contenido(int $proyectoId, User $usuario): ?ContenidoTarjeta
    {
        if (! $usuario->can(FinanzasService::PERMISO_VER)) {
            return null;
        }

        $r = app(FinanzasService::class)->resultado($proyectoId);
        $rojo = bccomp($r['margen_real'], '0', 2) < 0 ? 'danger' : 'success';

        return new ContenidoTarjeta('Resultado real', [
            // Observación 19.3 (MV-173): cada dato dice cómo se calcula y, si se puede, qué facturas lo forman.
            new LineaResumen('Facturado', Soles::texto($r['facturado']), null, self::facturas($proyectoId, 'venta', 'subtotal'), null, 'La suma de las facturas de venta del proyecto sin IGV (sin las anuladas; las notas de crédito ya restan).'),
            new LineaResumen('Por cobrar', Soles::texto($r['por_cobrar']), bccomp($r['por_cobrar'], '0', 2) > 0 ? 'warning' : null, self::facturas($proyectoId, 'venta', 'saldo'), null, 'Lo que falta cobrar de esas facturas: la suma de sus saldos, con IGV.'),
            new LineaResumen('Costo real (ejecutado)', Soles::texto($r['costo']), como: 'Lo ejecutado del proyecto: lo ya recibido o gastado en todas sus partidas de control (el mismo número de «Ejecutado»).'),
            new LineaResumen('Por pagar a proveedores', Soles::texto($r['por_pagar']), null, self::facturas($proyectoId, 'compra', 'saldo'), null, 'La suma de los saldos de las facturas de proveedores del proyecto que todavía no se pagan (por programar o programadas).'),
            new LineaResumen('Margen real', Soles::texto($r['margen_real']), $rojo, [], $r['margen_pct'] === null ? null : "{$r['margen_pct']} % de lo facturado",
                'Lo facturado menos las penalidades descontadas menos el costo real: '.Soles::texto($r['facturado']).' − '.Soles::texto($r['penalidades']).' − '.Soles::texto($r['costo']).'.'),
            new LineaResumen('Caja neta del proyecto', Soles::texto($r['caja']), bccomp($r['caja'], '0', 2) < 0 ? 'warning' : null, como: 'Lo que entró a caja por el proyecto menos lo que salió (movimientos de caja con este proyecto).'),
        ]);
    }

    /**
     * Las facturas de venta o de compra del proyecto con su monto (subtotal o saldo), cada una con el enlace a su ficha.
     *
     * @return list<FilaDesglose>
     */
    private static function facturas(int $proyectoId, string $clase, string $campo): array
    {
        $q = Comprobante::query()->where('proyecto_id', $proyectoId)->where('clase', $clase)->where('estado', '!=', 'anulado')->where($campo, '!=', 0);
        if ($clase === 'compra') {
            $q->whereIn('estado', ['por_programar', 'programado']);
        }

        return $q->orderByDesc($campo)->get(['id', 'serie_numero', 'razon_social', $campo])->map(fn (Comprobante $c): FilaDesglose => new FilaDesglose(
            $c->serie_numero.' · '.$c->razon_social,
            Soles::texto((string) $c->{$campo}),
            $clase === 'venta' ? url('/factura/'.$c->id) : url('/por-pagar?factura='.$c->id),
        ))->values()->all();
    }
}
