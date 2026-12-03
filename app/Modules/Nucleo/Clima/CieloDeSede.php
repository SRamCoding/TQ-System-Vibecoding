<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Clima;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\EmpresaService;
use App\Modules\Nucleo\Services\PreferenciasUsuarioService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Observación 15.9 (MV-136): el cielo de «Tu día» en Mien. La ciudad es la de la sede de la persona (su preferencia
 * «Tu sede»; si no eligió, la sede principal de la empresa; sin sedes con coordenadas, Chiclayo). El clima lo da
 * Open-Meteo (gratuito, sin clave), consultado desde el servidor y guardado 30 minutos por sede: la temperatura, el
 * código de tiempo (soleado, nublado o llovizna) y la salida y puesta del sol. Si no responde, la salida y la puesta se
 * calculan aquí mismo (`date_sun_info`) y el cielo usa solo la hora, sin mensaje.
 */
final class CieloDeSede
{
    public const int MINUTOS = 30;

    /** Chiclayo, si la empresa no tiene sedes con coordenadas. */
    private const array RESPALDO = ['ciudad' => 'Chiclayo', 'lat' => -6.7714, 'lon' => -79.8409];

    /**
     * Las sedes de la empresa que sirven para el cielo (las que tienen coordenadas).
     *
     * @return array<int, array{ciudad: string, nombre: string, lat: float, lon: float}>
     */
    public static function sedes(): array
    {
        $empresa = rescue(fn () => app(EmpresaService::class)->ficha(), null, false);
        if ($empresa === null) {
            return [];
        }

        return DB::table('party_sedes')->where('party_id', $empresa->id)->where('es_activa', true)->whereNotNull('latitud')->whereNotNull('longitud')->orderBy('id')
            ->get(['id', 'nombre', 'ciudad', 'latitud', 'longitud'])
            ->mapWithKeys(fn ($s): array => [(int) $s->id => ['ciudad' => (string) ($s->ciudad ?: $s->nombre), 'nombre' => (string) $s->nombre, 'lat' => (float) $s->latitud, 'lon' => (float) $s->longitud]])->all();
    }

    /** @return array{ciudad: string, lat: float, lon: float} */
    public static function sedeDe(User $u): array
    {
        $sedes = self::sedes();
        $elegida = rescue(fn (): string => app(PreferenciasUsuarioService::class)->opcion($u, 'apariencia.sede'), 'principal', false);
        $s = $sedes[(int) $elegida] ?? ($sedes === [] ? null : (collect($sedes)->first(fn (array $x): bool => str_contains(mb_strtolower($x['nombre']), 'principal')) ?? reset($sedes)));

        return $s === null ? self::RESPALDO : ['ciudad' => $s['ciudad'], 'lat' => $s['lat'], 'lon' => $s['lon']];
    }

    /**
     * Lo que necesita la tarjeta: ciudad, salida y puesta del sol en minutos del día (hora de Lima) y, si el servicio
     * respondió, los grados y el clima.
     *
     * @return array{ciudad: string, salida: int, puesta: int, grados: ?int, clima: ?string}
     */
    public static function de(User $u): array
    {
        $sede = self::sedeDe($u);
        $dia = Calendario::hoy();
        $datos = Cache::remember('cielo.'.round($sede['lat'], 2).'.'.round($sede['lon'], 2).'.'.$dia, now()->addMinutes(self::MINUTOS), fn (): ?array => self::consultar($sede['lat'], $sede['lon']));
        if ($datos === null) {
            // Sin respuesta: se vuelve a intentar en 5 minutos, no en 30.
            Cache::put('cielo.'.round($sede['lat'], 2).'.'.round($sede['lon'], 2).'.'.$dia, null, now()->addMinutes(5));
        }
        $sol = $datos ?? self::solCalculado($sede['lat'], $sede['lon'], $dia);

        return ['ciudad' => $sede['ciudad'], 'salida' => $sol['salida'], 'puesta' => $sol['puesta'], 'grados' => $datos['grados'] ?? null, 'clima' => $datos['clima'] ?? null];
    }

    /** @return array{salida: int, puesta: int, grados: int, clima: string}|null */
    private static function consultar(float $lat, float $lon): ?array
    {
        try {
            $r = Http::timeout(4)->acceptJson()->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $lat, 'longitude' => $lon, 'current' => 'temperature_2m,weather_code',
                'daily' => 'sunrise,sunset', 'timezone' => 'America/Lima', 'forecast_days' => 1,
            ]);
            if (! $r->ok() || $r->json('current.temperature_2m') === null) {
                return null;
            }
            $min = fn (string $iso): int => (int) CarbonImmutable::parse($iso)->format('G') * 60 + (int) CarbonImmutable::parse($iso)->format('i');

            return ['salida' => $min((string) $r->json('daily.sunrise.0')), 'puesta' => $min((string) $r->json('daily.sunset.0')),
                'grados' => (int) round((float) $r->json('current.temperature_2m')), 'clima' => self::clima((int) $r->json('current.weather_code'))];
        } catch (Throwable) {
            return null;
        }
    }

    /** Código WMO de Open-Meteo → los tres cielos: despejado o casi (0, 1) soleado; con agua, llovizna; lo demás, nublado. */
    public static function clima(int $codigo): string
    {
        return match (true) {
            $codigo <= 1 => 'soleado',
            ($codigo >= 51 && $codigo <= 67) || ($codigo >= 80 && $codigo <= 82) || $codigo >= 95 => 'llovizna',
            default => 'nublado',
        };
    }

    /** @return array{salida: int, puesta: int} */
    private static function solCalculado(float $lat, float $lon, string $dia): array
    {
        $info = date_sun_info((int) CarbonImmutable::parse($dia.' 12:00', 'America/Lima')->timestamp, $lat, $lon);
        $min = fn ($t): int => is_int($t) ? (int) CarbonImmutable::createFromTimestamp($t, 'America/Lima')->format('G') * 60 + (int) CarbonImmutable::createFromTimestamp($t, 'America/Lima')->format('i') : 0;

        return ['salida' => $min($info['sunrise']) ?: 350, 'puesta' => $min($info['sunset']) ?: 1105];
    }
}
