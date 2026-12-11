<?php

declare(strict_types=1);

namespace App\Modules\Crm\Oportunidades\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Filament\Resources\Oportunidades\Pages\VerOportunidad;
use App\Modules\Crm\Oportunidades\Models\Oportunidad;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Excepciones\TipoCambioFaltante;
use App\Modules\Nucleo\Services\TipoCambioService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de Oportunidades (embudo abierto, ponderado, cierran este mes,
 * atascadas, cierre estimado vencido). Las mismas consultas que la fila de cifras (`TableroDeGemas::cifras`): cómo se
 * calcula en palabras simples, las oportunidades que la forman (cada una abre su ficha) y, cuando hay filtro
 * equivalente en «Mis oportunidades», «Ver en la lista».
 */
final readonly class DesgloseCifrasOportunidades
{
    public function __construct(private PortadaOportunidades $portada) {}

    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        [$titulo, $consulta, $como, $lista] = match ($clave) {
            'embudo' => ['Embudo abierto', Oportunidad::query(), 'Suma del monto de las oportunidades abiertas (en soles; las de otra moneda, al tipo de cambio de hoy).', '/oportunidades'],
            'ponderado' => ['Ponderado', Oportunidad::query(), 'Cada monto por la probabilidad de su etapa, y la suma de todo.', '/oportunidades'],
            'este-mes' => ['Cierran este mes', Oportunidad::query()->whereBetween('oportunidades.fecha_cierre_estimada', [$hoy->startOfMonth()->toDateString(), $hoy->endOfMonth()->toDateString()]),
                'Suma del monto de las abiertas cuyo cierre estimado cae en '.$hoy->locale('es')->translatedFormat('F').'.', null],
            'atascadas' => ['Atascadas', $this->portada->estancadas(Oportunidad::query()), 'Las abiertas que llevan en su etapa más días que el máximo de esa etapa.', '/oportunidades?atencion[0]=atascadas'],
            'vencidas' => ['Cierre estimado vencido', Oportunidad::query()->where('oportunidades.fecha_cierre_estimada', '<', $hoy->toDateString()), 'Las abiertas cuya fecha de cierre estimada ya pasó y siguen sin ganarse ni perderse.', '/oportunidades?atencion[0]=cierre-vencido'],
            default => [null, null, null, null],
        };
        if ($titulo === null) {
            return null;
        }

        $filas = [];
        $total = '0';
        $ponderado = '0';
        foreach ($this->abiertas($consulta) as $o) {
            $etapa = EtapaAbierta::tryFrom((string) $o->estado?->codigo);
            $prob = $etapa === null ? 0 : $this->portada->probabilidad($etapa);
            $monto = $this->enSoles((string) $o->monto_estimado, (string) $o->moneda?->codigo, $hoy);
            $pond = bcdiv(bcmul($monto, (string) $prob, 4), '100', 2);
            $total = bcadd($total, $monto, 2);
            $ponderado = bcadd($ponderado, $pond, 2);
            $dias = $this->portada->diasEnEtapa($o);
            $maximo = $etapa === null ? 0 : $this->portada->diasMaximos($etapa);
            $filas[] = ['monto' => (float) $monto, 'url' => VerOportunidad::getUrl(['record' => $o->id]), 'accion' => 'Ver ficha',
                'tono' => $clave === 'atascadas' || $clave === 'vencidas' ? 'ambar' : '',
                'celdas' => [$o->numero.' · '.mb_strimwidth((string) $o->nombre, 0, 44, '…'), $etapa?->etiqueta() ?? '—',
                    $clave === 'ponderado' ? Desglose::n($pond).' ('.$prob.' %)' : Desglose::n($monto),
                    match ($clave) {
                        'atascadas' => $dias.' días (máx. '.$maximo.')',
                        'vencidas', 'este-mes' => $o->fecha_cierre_estimada?->format('d/m/Y') ?? '—',
                        default => $dias.' días en la etapa',
                    }]];
        }
        usort($filas, fn (array $a, array $b): int => $b['monto'] <=> $a['monto']);
        $n = count($filas);
        $valor = $clave === 'ponderado' ? $ponderado : $total;
        $cab = ['Oportunidad', 'Etapa', $clave === 'ponderado' ? 'Ponderado' : 'Monto', match ($clave) {
            'atascadas' => 'En la etapa', 'vencidas', 'este-mes' => 'Cierre estimado', default => 'En la etapa',
        }];

        $d = Desglose::de($titulo, in_array($clave, ['atascadas', 'vencidas'], true) ? (string) $n : 'S/ '.Desglose::n($valor))
            ->cuenta($clave === 'ponderado'
                ? 'Σ (monto × probabilidad de su etapa) de '.$n.' abiertas = S/ '.Desglose::n($ponderado).' · sin ponderar S/ '.Desglose::n($total)
                : $n.' '.($n === 1 ? 'oportunidad' : 'oportunidades').' · Σ monto = S/ '.Desglose::n($total))
            ->porque($como)
            ->filas($cab, array_map(fn (array $f): array => array_diff_key($f, ['monto' => 0]), $filas), ['Total', '', 'S/ '.Desglose::n($valor), ''])
            ->alcance('solo abiertas (sin ganadas, perdidas ni anuladas)', 'montos en soles');
        if ($lista !== null) {
            $d->enLista($lista);
        }

        return $d->arreglo();
    }

    /** @return Collection<int, Oportunidad> */
    private function abiertas(Builder $consulta)
    {
        return (clone $consulta)->abiertas()->with(['estado', 'moneda'])->get(['oportunidades.*']);
    }

    /** El monto en soles: en otra moneda, al tipo de cambio de compra de hoy (como el embudo); sin tipo de cambio, tal cual. */
    private function enSoles(string $monto, string $moneda, CarbonImmutable $hoy): string
    {
        if ($moneda === '' || $moneda === 'PEN') {
            return bcadd($monto, '0', 2);
        }
        try {
            $tasa = app(TipoCambioService::class)->del($moneda, $hoy)->compra;
        } catch (TipoCambioFaltante) {
            return bcadd($monto, '0', 2);
        }

        return bcmul($monto, (string) $tasa, 2);
    }
}
