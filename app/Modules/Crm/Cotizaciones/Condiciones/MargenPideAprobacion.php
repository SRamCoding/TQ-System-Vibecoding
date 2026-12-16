<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Condiciones;

use App\Modules\Crm\Cotizaciones\Estados\DefinicionCotizacion;
use App\Modules\Crm\Cotizaciones\Models\Cotizacion;
use App\Modules\Crm\Cotizaciones\Services\MargenesDeLinea;
use App\Modules\Nucleo\Estados\CondicionTransicion;
use App\Modules\Nucleo\Models\TransicionEstado;
use App\Modules\Nucleo\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * D14: se pide aprobación solo con el margen bajo el mínimo (si no, se emite directo). El mínimo es el que quedó en la
 * versión al pedirla o emitirla; mientras no se fija, el del parámetro. Sin margen (subtotal cero) cuenta como bajo.
 */
final readonly class MargenPideAprobacion implements CondicionTransicion
{
    public function revisar(Model $documento, User $usuario, TransicionEstado $transicion): ?string
    {
        /** @var Cotizacion $documento */
        if (self::bajoElMinimo($documento)) {
            return null;
        }

        return 'El margen ('.self::texto($documento->margen_porcentaje).') no está bajo el mínimo ('.self::texto(self::minimo($documento)).'): emítela sin aprobación.';
    }

    public static function bajoElMinimo(Cotizacion $cotizacion): bool
    {
        return $cotizacion->margen_porcentaje === null || bccomp((string) $cotizacion->margen_porcentaje, self::minimo($cotizacion), 2) < 0;
    }

    public static function minimo(Cotizacion $cotizacion): string
    {
        // Observación 9.5: mientras se arma (borrador o por aprobar) vale el mínimo de hoy; ya emitida, con el que se midió.
        $enCurso = in_array($cotizacion->estado?->codigo, [DefinicionCotizacion::BORRADOR, DefinicionCotizacion::POR_APROBAR], true);

        // MV-200 (D6): el de hoy es el de la línea de su oportunidad, o el global si la línea no tiene.
        $hoy = fn (): string => app(MargenesDeLinea::class)->deOportunidad($cotizacion->oportunidad_id)['minimo'];

        return (string) ($enCurso ? $hoy() : ($cotizacion->margen_minimo ?? $hoy()));
    }

    /** «19.4 %», con un decimal, como en pantalla (D14). */
    public static function texto(?string $porcentaje): string
    {
        return $porcentaje === null ? 'sin margen' : number_format((float) $porcentaje, 1, '.', ' ').' %';
    }
}
