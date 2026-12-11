<?php

declare(strict_types=1);

namespace App\Modules\Crm\Oportunidades\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Models\Oportunidad;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Tiempo\Calendario;

/**
 * Observación 19.3 (MV-173): de dónde salen las cifras de «¿Qué falta para avanzar?» en la ficha de una oportunidad
 * (días en la etapa y probabilidad si avanza). Los mismos cálculos de la ficha (`PortadaOportunidades`): la cuenta con
 * sus fechas y, como lo que la forma, las etapas con su plazo máximo y su probabilidad (la actual y la siguiente marcadas).
 */
final readonly class DesgloseCifrasFichaOportunidad
{
    public function __construct(private PortadaOportunidades $portada) {}

    /** @return array<string, mixed>|null */
    public function de(int $oportunidadId, string $clave): ?array
    {
        $o = Oportunidad::query()->with('estado')->find($oportunidadId);
        $etapa = $o === null ? null : EtapaAbierta::tryFrom((string) $o->estado?->codigo);
        if ($etapa === null) {
            return null;
        }
        $siguiente = $etapa->siguiente();
        $dias = $this->portada->diasEnEtapa($o);
        $maximo = $this->portada->diasMaximos($etapa);
        $filas = array_map(fn (EtapaAbierta $e): array => ['tono' => $e === $etapa ? 'ambar' : '', 'celdas' => [
            $e->etiqueta().($e === $etapa ? ' · ahora' : ($e === $siguiente ? ' · la siguiente' : '')),
            $this->portada->diasMaximos($e) > 0 ? $this->portada->diasMaximos($e).' días' : 'sin plazo',
            $this->portada->probabilidad($e).' %',
        ]], EtapaAbierta::cases());
        $filas[] = ['tono' => $siguiente === null ? 'ambar' : '', 'celdas' => ['Ganada'.($siguiente === null ? ' · la siguiente' : ''), '—', '100 %']];

        $d = match ($clave) {
            'dias' => Desglose::de('Días en la etapa', (string) $dias)
                ->cuenta('Entró a '.$etapa->etiqueta().' el '.$o->en_etapa_desde->format('d/m/Y').' → hoy '.Calendario::ahora()->format('d/m/Y').' = '.$dias.' días'.($maximo > 0 ? ' · máximo '.$maximo : ''))
                ->porque($maximo === 0
                    ? 'Los días desde que entró a su etapa actual. Esta etapa no tiene plazo máximo.'
                    : ($dias > $maximo
                        ? 'Los días desde que entró a su etapa actual. Pasa el máximo de '.$maximo.' días por '.($dias - $maximo).': está atascada.'
                        : 'Los días desde que entró a su etapa actual. Le quedan '.($maximo - $dias).' de los '.$maximo.' días que se permiten en esta etapa.')),
            'si-avanza' => Desglose::de('Si avanza', ($siguiente === null ? 100 : $this->portada->probabilidad($siguiente)).' %')
                ->cuenta($etapa->etiqueta().' '.$this->portada->probabilidad($etapa).' % → '.($siguiente?->etiqueta() ?? 'Ganada').' '.($siguiente === null ? 100 : $this->portada->probabilidad($siguiente)).' %')
                ->porque('La probabilidad que tiene la etapa siguiente. Con ella se pondera el monto en el embudo: '.$o->numero.' pasaría a valer S/ '
                    .Desglose::n(bcdiv(bcmul((string) $o->monto_estimado, (string) ($siguiente === null ? 100 : $this->portada->probabilidad($siguiente)), 4), '100', 2)).' ponderado.'),
            default => null,
        };

        return $d?->filas(['Etapa', 'Plazo máximo', 'Probabilidad'], $filas)->alcance('plazos y probabilidades de Configuración › Parámetros')->arreglo();
    }
}
