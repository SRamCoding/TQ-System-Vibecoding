<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Crm\Cotizaciones\Estados\DefinicionCotizacion;
use App\Modules\Crm\Cotizaciones\Models\Cotizacion;
use App\Modules\Crm\Cotizaciones\Services\CotizacionesService;
use App\Modules\Nucleo\Models\Estado;
use App\Modules\Nucleo\Models\Motivo;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\ContextoAuditoria;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 20.4: para que la portada de Cotizaciones muestre una cotización con historia, la de «Videovigilancia de
 * tiendas, segunda fase» (OP-2026-0016) pasa a tener tres versiones: v1 y v2 reemplazadas y v3 enviada que vence en 4
 * días (ámbar), cada versión nueva con su motivo («se ajustó el metrado») y su monto. Las versiones salen del servicio
 * (`nuevaVersion`); el paso a enviada y a reemplazada se pone directo, sin su historial (atajo de demo). Idempotente.
 */
final class CotizacionesVersionesCasosSeeder extends Seeder
{
    private const string OPORTUNIDAD = 'OP-2026-0016';

    public function run(): void
    {
        $v1 = Cotizacion::query()->where('numero', 'like', self::OPORTUNIDAD.' · %')->orderBy('numero_version')->first();

        if ($v1 === null || Cotizacion::query()->where('numero', $v1->numero)->where('numero_version', '>', 1)->exists()) {
            return;
        }

        $usuario = User::query()->whereKey($v1->created_by)->first();
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        if ($usuario === null) {
            return;
        }

        DB::transaction(fn () => app(ContextoAuditoria::class)->comoUsuario($usuario, function () use ($v1, $usuario, $hoy): void {
            $this->emitida($v1, $hoy->subDays(32), $hoy->subDays(2));
            $v2 = $this->siguiente($v1, 'Corrección de precios o cantidades', 'se ajustó el metrado', '0.90', $usuario);
            $this->emitida($v2, $hoy->subDays(20), $hoy->addDays(10));
            $this->reemplazada($v1);
            $v3 = $this->siguiente($v2, 'Cambio pedido por el cliente', 'el cliente pidió sumar el almacén central', '1.40', $usuario);
            $this->emitida($v3, $hoy->subDays(8), $hoy->addDays(4));
            $this->reemplazada($v2);
        }));
    }

    /** La versión nueva por el servicio, con su motivo, y la cantidad de su primera línea ajustada por `$factor`. */
    private function siguiente(Cotizacion $origen, string $motivo, string $detalle, string $factor, User $usuario): Cotizacion
    {
        $motivoId = (int) Motivo::query()->where('nombre', $motivo)
            ->whereHas('tipoMotivo', fn ($q) => $q->where('codigo', 'crm.cotizaciones.nueva-version'))->value('id');
        $servicio = app(CotizacionesService::class);
        $nueva = $servicio->nuevaVersion($origen->id, $motivoId, $detalle, $usuario);
        $linea = $nueva->lineas()->orderBy('orden')->orderBy('id')->first();

        if ($linea !== null) {
            $linea->cantidad = bcmul((string) $linea->cantidad, $factor, 0);
            $linea->save();
        }

        $servicio->ponerTotales($nueva, true);
        $nueva->save();

        return $nueva->refresh();
    }

    private function emitida(Cotizacion $c, CarbonImmutable $emision, CarbonImmutable $vence): void
    {
        DB::table('cotizaciones')->where('id', $c->id)->update([
            'estado_id' => $this->estado(DefinicionCotizacion::EMITIDA),
            'fecha_emision' => $emision->toDateString(),
            'fecha_vencimiento' => $vence->toDateString(),
            'emitida_at' => $emision->setTime(10, 0),
            'dias_validez' => (int) $emision->diffInDays($vence),
            'igv_porcentaje' => $c->igv_porcentaje ?? '18.00',
            // Lo que se congela al emitir llega junto (cotizaciones_emision_check): el TC de la primera versión.
            'tipo_cambio' => Cotizacion::query()->where('numero', $c->numero)->whereNotNull('tipo_cambio')->value('tipo_cambio') ?? '3.7500',
        ]);
    }

    private function reemplazada(Cotizacion $c): void
    {
        DB::table('cotizaciones')->where('id', $c->id)->update(['estado_id' => $this->estado(DefinicionCotizacion::REEMPLAZADA)]);
    }

    private function estado(string $codigo): int
    {
        return (int) Estado::query()->where('documento_type', (new Cotizacion)->getMorphClass())->where('codigo', $codigo)->value('id');
    }
}
