<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Reglas;

use App\Modules\Nucleo\Reglas\RegistroReglas;
use App\Modules\Nucleo\Reglas\ReglaNegocio;
use Illuminate\Support\Facades\DB;

/** Observación 16.2.6 (MV-145): las reglas de Compras, en frases, para «Reglas del negocio». */
final class ReglasCompras
{
    public static function declarar(RegistroReglas $r): void
    {
        $abiertas = fn (string $desde): int => DB::table('ordenes as o')->where('o.estado', 'borrador')
            ->whereRaw('(select coalesce(sum(l.subtotal), 0) from orden_lineas l where l.orden_id = o.id) > ?', [$desde])->count();
        $r->declarar(new ReglaNegocio('orden-quien-aprueba', 'Aprobaciones', 'Una orden de compra mayor a {jefe} la aprueba el jefe de proyecto; mayor a {gerencia}, Gerencia.',
            ['jefe' => ['compras.orden_aprueba_jefe_desde', 'soles'], 'gerencia' => ['compras.orden_aprueba_gerencia_desde', 'soles']],
            // MV-192: si no toca a ninguna, lo dice así (la pantalla lo pone en gris).
            afecta: fn (array $v): string => ($j = $abiertas($v['jefe'])) === 0 ? 'Hoy ninguna orden por aprobar pasa de S/ '.number_format((float) $v['jefe'], 0).'.'
                : 'Hoy hay '.$j.' '.($j === 1 ? 'orden' : 'órdenes').' por aprobar mayores a S/ '.number_format((float) $v['jefe'], 0).' y '.$abiertas($v['gerencia']).' mayores a S/ '.number_format((float) $v['gerencia'], 0).'.',
            impacto: fn (array $a, array $d): string => 'Órdenes por aprobar que pasarían a Gerencia: '.max(0, $abiertas($d['gerencia']) - $abiertas($a['gerencia'])).'; al jefe de proyecto: '.max(0, $abiertas($d['jefe']) - $abiertas($a['jefe'])).'.',
            orden: 20));
    }
}
