<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Cifras;

use App\Modules\Nucleo\Tiempo\Calendario;

/**
 * Observación 16.4 (MV-146): de dónde sale un número importante, con números y datos. Cada cálculo devuelve su cifra y
 * su desglose con esta pieza, y la nube «De dónde sale» (`nucleo::filament.nube.de-donde-sale`) es una sola para toda la
 * app:
 * 1. la cuenta con los valores de hoy, en una línea, como ecuación;
 * 2. cada término en su fila: nombre, monto, de dónde viene (módulo y cuántos registros) y el enlace a esos registros
 *    filtrados; «proyectado» si es estimado;
 * 3. el desglose que forma el número, los más grandes primero, con «+ N más»;
 * 4. el alcance en una línea chica: qué entra y qué no, contra qué se compara y a qué hora se calculó.
 * Los números salen del mismo cálculo que la cifra (nunca de otro), así que siempre cuadran.
 */
final class Desglose
{
    /** @var array<string, mixed> */
    private array $d;

    private function __construct(string $titulo, string $valor)
    {
        $this->d = ['titulo' => $titulo, 'valor' => $valor, 'cuenta' => '', 'terminos' => [], 'cab' => [], 'filas' => [], 'pie' => null, 'alcance' => [], 'hora' => Calendario::ahora()->format('H:i')];
    }

    public static function de(string $titulo, string $valor): self
    {
        return new self($titulo, $valor);
    }

    /** La cuenta como ecuación con los valores de hoy: «( 2,410,300 − 2,170,900 − 3,800 ) ÷ 2,410,300 = 9.8 %». */
    public function cuenta(string $ecuacion): self
    {
        $this->d['cuenta'] = $ecuacion;

        return $this;
    }

    /** Un término de la cuenta: nombre, monto (ya formateado), de dónde viene, enlace a esos registros filtrados. */
    public function termino(string $nombre, string $monto, string $origen, ?string $url = null, bool $proyectado = false, string $signo = ''): self
    {
        $this->d['terminos'][] = compact('nombre', 'monto', 'origen', 'url', 'proyectado', 'signo');

        return $this;
    }

    /**
     * El desglose que forma el número (por proyecto, partida, mes…): ya ordenado, los más grandes primero.
     *
     * @param  list<string>  $cab
     * @param  list<array{celdas: list<string>, url?: ?string, tono?: string, proyectado?: bool}>  $filas
     * @param  list<string>|null  $pie
     */
    public function filas(array $cab, array $filas, ?array $pie = null): self
    {
        $this->d['cab'] = $cab;
        $this->d['filas'] = $filas;
        $this->d['pie'] = $pie;

        return $this;
    }

    /** Una pieza del alcance: qué entra, qué no, contra qué se compara («sin internos», «sin IGV», «meta S/ 4.50 M»). */
    public function alcance(string ...$piezas): self
    {
        array_push($this->d['alcance'], ...array_values(array_filter($piezas, fn (string $p): bool => $p !== '')));

        return $this;
    }

    /** @return array<string, mixed> */
    public function arreglo(): array
    {
        return $this->d;
    }

    /** Monto con separador de miles y sin decimales si es grande; con signo «−» de verdad. */
    public static function n(string|float|int|null $v, int $dec = 2): string
    {
        $x = (float) ($v ?? 0);

        return ($x < 0 ? '−' : '').number_format(abs($x), $dec);
    }

    /** El formato de antes (`panel`: título, sub, fórmula, cuenta con <em>, filas) en el de ahora, para no perder nada. */
    public static function desdePanel(array $panel, string $valor = ''): array
    {
        $limpia = fn (?string $h): string => trim(html_entity_decode(strip_tags((string) $h)));
        $d = self::de((string) ($panel['titulo'] ?? ''), $valor)->cuenta($limpia($panel['cuenta'] ?? '').(empty($panel['cuenta2']) ? '' : ' · '.$limpia($panel['cuenta2'])))
            ->filas($panel['cab'] ?? [], $panel['filas'] ?? [], $panel['pie'] ?? null)->alcance((string) ($panel['sub'] ?? ''), (string) ($panel['formula'] ?? ''));

        return $d->arreglo();
    }
}
