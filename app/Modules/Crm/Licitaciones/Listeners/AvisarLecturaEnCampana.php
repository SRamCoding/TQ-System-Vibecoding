<?php

declare(strict_types=1);

namespace App\Modules\Crm\Licitaciones\Listeners;

use App\Modules\Crm\Licitaciones\Events\LecturaSeaceTermino;
use App\Modules\Crm\Licitaciones\Filament\Pages\BandejaConvocatorias;
use App\Modules\Crm\Licitaciones\Services\LicitacionesService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\NotificacionesService;
use Spatie\Permission\Models\Permission;

/**
 * Observación 13.1 (MV-120): si la lectura trajo convocatorias a la bandeja, «Llegaron 3 convocatorias nuevas» en la
 * campana de quienes ven Convocatorias. Sin nada nuevo, no se avisa.
 */
final class AvisarLecturaEnCampana
{
    public const string AVISO = 'crm.seace-llegaron';

    public function handle(LecturaSeaceTermino $evento): void
    {
        if ($evento->aBandeja < 1 || ! Permission::query()->where('name', LicitacionesService::PERMISO_VER)->exists()) {
            return;
        }
        $personas = User::permission(LicitacionesService::PERMISO_VER)->where('es_activo', true)->get();
        $titulo = $evento->aBandeja === 1 ? 'Llegó 1 convocatoria nueva' : "Llegaron {$evento->aBandeja} convocatorias nuevas";
        app(NotificacionesService::class)->avisar(self::AVISO, $personas, $titulo, 'Del SEACE, ya filtradas por la búsqueda de la empresa.', '/'.BandejaConvocatorias::getSlug(),
            'seace:'.now()->format('YmdHis').':'.$evento->aBandeja);
    }
}
