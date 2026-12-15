<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Observación 6.11 (ficha t2-contratos): que `/contratos` muestre todos sus casos con la cartera de demo, ajustando
 * contratos que ya existen. Idempotente: cada ajuste se hace solo si el caso todavía no se ve.
 *
 * - Por completar: la historia clínica electrónica (su proyecto aún está en preparación) vuelve a borrador.
 * - Vencido con penalidad en riesgo: el mantenimiento de CCTV de la clínica venció hace 9 días.
 * - Al día: el sistema hospitalario recibe dos valorizaciones aprobadas (45 % y 40 % de cada partida).
 * - Atrasado y carta fianza a 30 días: la red de datos del gobierno regional (avance 50 % contra 72 % del plazo); si
 *   su carta ya no vence en 30 días, se acerca a 20.
 * - Culminados: los de 2024 y 2025 de la cartera.
 *
 * Observación 22.2 (MV-194), para que se vean las cintas de la hoja:
 * - Clínica del Norte: PLAZO VENCIDO y CON PENALIDAD (penalidad aplicada por los días vencidos).
 * - Plaza de Armas: PLAZO VENCIDO y ATRASADO (sin valorizaciones: 0 % contra 100 % del plazo); su carta, a 90 días.
 * - Sistema hospitalario: FIANZA POR VENCER sola (su carta a 45 días), en lugar de «la universidad», que no tiene contrato.
 * - Red de datos del Gobierno Regional: al día por una adenda de ampliación de 120 días y su carta renovada a 150 días;
 *   le queda la cinta CON PENALIDAD por la de 3 días que ya se descontó en su factura (Cobranza).
 */
final class ContratosCasosSeeder extends Seeder
{
    public function run(): void
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $s = app(ContratosService::class);

        $borrador = $this->contrato('Historia clínica electrónica%');

        if ($borrador !== null && $borrador->estado === 'vigente' && ! DB::table('valorizaciones')->where('contrato_id', $borrador->id)->exists()) {
            $borrador->hitos()->delete();
            $borrador->update(['estado' => 'borrador', 'numero_entidad' => null, 'fecha_firma' => null]);
        }

        $vencido = $this->contrato('Mantenimiento de CCTV%');

        if ($vencido !== null && $vencido->estado === 'vigente' && $s->diasRestantes($vencido) >= 0) {
            $fin = $hoy->subDays(9);
            $plazo = (int) $vencido->fecha_inicio->diffInDays($fin) - (int) $vencido->adendas()->sum('dias_adicionales');
            $vencido->update(['plazo_dias' => $plazo]);
            $vencido->hitos()->where('nombre', 'Conformidad')->update(['fecha_prevista' => $fin->toDateString(), 'fecha_real' => null]);
            $vencido->hitos()->where('nombre', '!=', 'Conformidad')->where('fecha_prevista', '>', $fin->toDateString())->update(['fecha_prevista' => $fin->subDays(5)->toDateString()]);
        }

        $alDia = $this->contrato('Sistema de información hospitalaria%');

        if ($alDia !== null && $alDia->estado === 'vigente' && ! DB::table('valorizaciones')->where('contrato_id', $alDia->id)->exists()) {
            $v = app(ValorizacionesService::class);
            $partidas = array_column($v->partidasContractuales($alDia), 'codigo');

            foreach (['2026-09' => '45', '2026-10' => '40'] as $periodo => $pct) {
                $val = $v->armar($alDia->id, $periodo, array_fill_keys($partidas, $pct));
                $v->aprobar($val->id);
            }
        }

        $hasta = fn (?Contrato $c, int $dias) => ($g = $c === null ? null : $s->fianzaVigente($c)) === null ? null : $g->update(['vencimiento' => $hoy->addDays($dias)->toDateString()]);

        // MV-194: Clínica del Norte, vencida y con penalidad aplicada.
        if ($vencido !== null && $vencido->estado === 'vigente' && ! $vencido->penalidades()->exists() && ($dias = -$s->diasRestantes($vencido)) > 0) {
            $s->aplicarPenalidad($vencido->id, $dias, $hoy, "Atraso de {$dias} días en la conformidad del mantenimiento.");
        }

        $hasta($this->contrato('Videovigilancia de la Plaza de Armas%'), 90);
        $hasta($alDia, 45);

        $red = $this->contrato('Red de datos%');

        if ($red !== null && $red->estado === 'vigente' && ! $red->adendas()->exists()) {
            $s->registrarAdenda($red->id, 'Adenda N.° 1', $hoy->subDays(20), 'Ampliación de plazo por la reubicación del cuarto de comunicaciones.', '0', 120);
        }

        $hasta($red, 150);
    }

    private function contrato(string $objeto): ?Contrato
    {
        return Contrato::query()->where('objeto', 'like', $objeto)->orderBy('id')->first();
    }
}
