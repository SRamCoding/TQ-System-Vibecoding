<?php

declare(strict_types=1);

namespace App\Modules\Crm\Licitaciones\Jobs;

use App\Modules\Crm\Licitaciones\Events\LecturaSeaceTermino;
use App\Modules\Crm\Licitaciones\Services\ConvocatoriasSeaceService;
use App\Modules\Nucleo\Desarrollo\DatosDemo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Observación 13.1 (MV-120): una lectura del SEACE, siempre fuera de la petición de la persona. La lanzan el horario
 * de oficina (`seace:leer`), el inicio de sesión de quien ve Convocatorias y el botón «Leer ahora». Una sola a la vez
 * por base (el candado); al terminar dispara `LecturaSeaceTermino` (aviso en la campana y la bandeja se actualiza).
 */
final class LeerSeace implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Mientras está en la cola o leyendo, la bandeja muestra «Actualizando…». */
    public const string CLAVE_ENCOLADA = 'crm.seace.encolada';

    private const string CANDADO = 'crm.seace.lectura';

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public string $origen, public string $conexion = DatosDemo::CONEXION_DEMO) {}

    /** Encola una lectura si no hay otra en la cola o leyendo. Devuelve si la encoló. */
    public static function encolar(string $origen, ?string $conexion = null): bool
    {
        if (self::enCurso()) {
            return false;
        }
        Cache::put(self::CLAVE_ENCOLADA, now()->toIso8601String(), now()->addMinutes(15));
        self::dispatch($origen, $conexion ?? DatosDemo::conexion());

        return true;
    }

    /** Hay una lectura esperando en la cola o leyendo (las colgadas de más de 15 minutos no cuentan). */
    public static function enCurso(): bool
    {
        return Cache::has(self::CLAVE_ENCOLADA)
            || DB::table('seace_lecturas')->whereNull('fin')->where('inicio', '>', now()->subMinutes(15))->exists();
    }

    public function handle(ConvocatoriasSeaceService $seace): void
    {
        $antes = DB::getDefaultConnection();
        DB::setDefaultConnection($this->conexion);
        $candado = Cache::lock(self::CANDADO, $this->timeout);

        try {
            if (! $candado->get()) {
                return;
            }
            try {
                $r = $seace->sincronizar($this->origen);
                LecturaSeaceTermino::dispatch($this->conexion, $r['a_bandeja'], $r['leidas'], null);
            } catch (Throwable $e) {
                LecturaSeaceTermino::dispatch($this->conexion, 0, 0, mb_substr($e->getMessage(), 0, 200));
            } finally {
                $candado->release();
            }
        } finally {
            Cache::forget(self::CLAVE_ENCOLADA);
            DB::setDefaultConnection($antes);
        }
    }
}
