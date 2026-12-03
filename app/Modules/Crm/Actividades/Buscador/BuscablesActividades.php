<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actividades\Buscador;

use App\Modules\Crm\Actividades\Filament\Pages\Agenda;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Observación 15.7 (MV-134): lo de la agenda que encuentra el buscador de arriba. */
final class BuscablesActividades
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('actividades', 'Actividades de tu agenda', 'heroicon-o-calendar-days',
            fn (): bool => Agenda::canAccess(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('actividades')->where('actividades.responsable_user_id', auth()->id())->leftJoin('oportunidades', 'oportunidades.id', '=', 'actividades.oportunidad_id')->leftJoin('cuentas', 'cuentas.id', '=', 'actividades.cuenta_id')->leftJoin('parties', 'parties.id', '=', 'cuentas.party_id'),
                ['actividades.asunto', 'actividades.resultado', 'oportunidades.nombre', 'parties.razon_social'], $q)->limit($n)
                ->get(['actividades.id', 'actividades.asunto', 'actividades.fecha', 'actividades.tipo', 'actividades.es_realizada', 'actividades.oportunidad_id', 'oportunidades.nombre as oportunidad', 'parties.razon_social'])
                ->map(fn ($a): array => ['id' => $a->id, 'titulo' => (string) $a->asunto, 'contexto' => CarbonImmutable::parse($a->fecha)->setTimezone('America/Lima')->format('d/m H:i').' · '.($a->oportunidad ?? $a->razon_social).($a->es_realizada ? ' · hecha' : ''),
                    'url' => $a->oportunidad_id !== null ? "/oportunidades/{$a->oportunidad_id}" : '/agenda'])->all(), 60));
        $r->accion('Registrar actividad', '/agenda?action=registrarActividad', fn (): bool => Agenda::canAccess(), ['nueva actividad', 'llamada', 'visita', 'reunion'], 'heroicon-o-plus', 'Mi agenda');
    }
}
