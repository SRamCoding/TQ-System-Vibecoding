<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Anual;

use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;

/**
 * Observación 16.10 (MV-152): la lista única de lo que Gerencia fija cada año. Desde el 15 de noviembre cada cosa sin
 * fijar para el año siguiente es un pendiente «Para saber» de quien tiene su permiso; desde el 15 de diciembre, «Esta
 * semana»; si llega el 1 de enero sin fijar, «Urgente» (y un aviso en la campana, que da `urgentes()`). Sale sola
 * cuando se fija.
 */
final class RegistroCosasDelAnio
{
    public const string TIPO_PENDIENTE = 'nucleo.fin-de-anio';

    public const string AVISO = 'nucleo.fin-de-anio';

    /** Desde qué día (mes, día) se pide la del año siguiente y desde cuál pasa a «Esta semana». */
    public const array DESDE = [11, 15];

    public const array SEMANA = [12, 15];

    /** @var array<string, CosaDelAnio> */
    private array $cosas = [];

    public function declarar(CosaDelAnio $cosa): void
    {
        $this->cosas[$cosa->clave] = $cosa;
    }

    /** @return array<string, CosaDelAnio> */
    public function todas(): array
    {
        return $this->cosas;
    }

    /**
     * Lo que falta fijar hoy, con su año y su urgencia (sin mirar permisos).
     *
     * @return list<array{cosa: CosaDelAnio, anio: int, urgencia: string, desde: string}>
     */
    public function faltan(?CarbonImmutable $hoy = null): array
    {
        $hoy ??= CarbonImmutable::parse(Calendario::hoy());
        $y = $hoy->year;
        $md = [$hoy->month, $hoy->day];
        $faltan = [];
        foreach ($this->cosas as $c) {
            if (! ($c->fijada)($y)) {
                $faltan[] = ['cosa' => $c, 'anio' => $y, 'urgencia' => 'urgente', 'desde' => "{$y}-01-01"];
            }
            if ($md >= self::DESDE && ! ($c->fijada)($y + 1)) {
                $faltan[] = ['cosa' => $c, 'anio' => $y + 1, 'urgencia' => $md >= self::SEMANA ? 'semana' : 'saber', 'desde' => sprintf('%d-%02d-%02d', $y, ...self::DESDE)];
            }
        }

        return $faltan;
    }

    /**
     * Los pendientes de fin de año de una persona (los de las cosas que ella puede fijar).
     *
     * @return list<array<string, mixed>>
     */
    public function pendientesDe(User $u): array
    {
        return array_values(array_map(fn (array $f): array => [
            'id' => "anual.{$f['cosa']->clave}:{$f['anio']}", 'que' => str_replace('{anio}', (string) $f['anio'], $f['cosa']->que),
            'detalle' => "{$f['cosa']->modulo} · {$f['cosa']->nombre} · ".($f['urgencia'] === 'urgente' ? "ya empezó {$f['anio']} sin fijarlo" : 'lo que Gerencia fija cada año, antes del 31 de diciembre'),
            'url' => ($f['cosa']->url)($f['anio']), 'urgencia' => $f['urgencia'], 'desde' => $f['desde'], 'accion' => $f['cosa']->accion, 'grupo' => 'Lo que se fija cada año',
        ], array_filter($this->faltan(), fn (array $f): bool => $u->can($f['cosa']->permiso))));
    }

    /**
     * Para «Reglas del negocio»: cada cosa con su estado este año y el siguiente.
     *
     * @return list<array{clave: string, nombre: string, modulo: string, permiso: string, cuando: string, icono: string, anios: list<array{anio: int, fijada: bool, url: string}>}>
     */
    public function estado(): array
    {
        $y = CarbonImmutable::parse(Calendario::hoy())->year;

        return array_values(array_map(fn (CosaDelAnio $c): array => ['clave' => $c->clave, 'nombre' => $c->nombre, 'modulo' => $c->modulo, 'permiso' => $c->permiso, 'cuando' => $c->cuando, 'icono' => $c->icono,
            'anios' => array_map(fn (int $a): array => ['anio' => $a, 'fijada' => ($c->fijada)($a), 'url' => ($c->url)($a)], [$y, $y + 1])], $this->cosas));
    }
}
