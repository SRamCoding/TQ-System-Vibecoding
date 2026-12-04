<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Console;

use App\Modules\Nucleo\Anual\RegistroCosasDelAnio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\NotificacionesService;
use Illuminate\Console\Command;

/**
 * Observación 16.10 (MV-152): cada mañana, si ya empezó el año y algo de lo que Gerencia fija cada año sigue sin
 * fijar, un aviso en la campana de quien lo fija (una sola vez por cosa y año; el pendiente de Mien sigue hasta fijarlo).
 */
final class AvisarFinDeAnio extends Command
{
    protected $signature = 'fin-de-anio:avisar';

    protected $description = 'Avisa en la campana lo que Gerencia todavía no fija para el año que ya empezó.';

    public function handle(RegistroCosasDelAnio $registro, NotificacionesService $avisos): int
    {
        foreach ($registro->faltan() as $f) {
            if ($f['urgencia'] !== 'urgente') {
                continue;
            }
            $c = $f['cosa'];
            $personas = User::query()->where('es_activo', true)->get()->filter(fn (User $u): bool => $u->can($c->permiso));
            $creados = $avisos->avisar(RegistroCosasDelAnio::AVISO, $personas, str_replace('{anio}', (string) $f['anio'], $c->que),
                "Ya empezó {$f['anio']} y todavía no está fijado. Sin eso, las portadas quedan sin su referencia.", ($c->url)($f['anio']), "anual:{$c->clave}:{$f['anio']}");
            $this->line("{$c->nombre} {$f['anio']}: ".count($creados).' avisos');
        }

        return self::SUCCESS;
    }
}
