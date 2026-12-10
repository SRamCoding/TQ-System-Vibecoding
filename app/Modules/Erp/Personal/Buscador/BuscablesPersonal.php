<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Buscador;

use App\Modules\Erp\Personal\Filament\Pages\Personas;
use App\Modules\Erp\Personal\Filament\Pages\TareoSemanal;
use App\Modules\Erp\Personal\Filament\Pages\Vacantes;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Buscador\TipoBuscable;
use Illuminate\Support\Facades\DB;

/** Observación 15.7 (MV-134): lo de Personal que encuentra el buscador de arriba. */
final class BuscablesPersonal
{
    public static function declarar(RegistroBuscador $r): void
    {
        $r->tipo(new TipoBuscable('colaboradores', 'Colaboradores', 'heroicon-o-identification',
            fn (): bool => Personas::canAccess(),
            fn (string $q, int $n): array => RegistroBuscador::coincide(DB::table('colaboradores')->leftJoin('categorias_personal', 'categorias_personal.id', '=', 'colaboradores.categoria_id'), ['colaboradores.nombres', 'colaboradores.dni'], $q)->limit($n)
                ->get(['colaboradores.id', 'colaboradores.nombres', 'colaboradores.dni', 'colaboradores.es_activo', 'colaboradores.vinculo'])
                ->map(fn ($c): array => ['id' => $c->id, 'titulo' => (string) $c->nombres, 'contexto' => trim("DNI {$c->dni} · ".str_replace('_', ' ', (string) $c->vinculo).($c->es_activo ? '' : ' · ya no trabaja'), ' ·'),
                    'url' => '/fichas-laborales?tableAction=ficha&tableActionRecord='.$c->id])->all(), 55));
        $r->pantalla('Pagos del mes', '/planilla', fn (): bool => PersonasService::puedeVerPagos(), ['planilla', 'sueldos', 'boletas', 'pagos'], 'heroicon-o-banknotes', 'Personal · Fichas laborales');
        $r->pantalla('Tareo', '/tareo', fn (): bool => TareoSemanal::canAccess(), ['horas', 'asistencia'], 'heroicon-o-clock', 'Personal · Personal en proyectos');
        $r->accion('Calcular la planilla del mes', '/planilla', fn (): bool => PersonasService::puedeVerPagos(), ['cerrar planilla', 'boletas'], 'heroicon-o-calculator', 'Personal · Planilla');
        $r->accion('Pedir personal', '/vacantes?action=vacante', fn (): bool => Vacantes::canAccess(), ['vacante', 'contratar', 'necesito personal'], 'heroicon-o-user-plus', 'Personal · Demanda y selección');
    }
}
