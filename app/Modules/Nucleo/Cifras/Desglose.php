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
 *
 * Observación 17.1 (MV-153): la cuenta va hacia abajo, como una boleta (`boleta()`): una línea por concepto con su
 * signo al inicio y su monto alineado, una raya y el resultado en negrita con lo que significa («= Pierdes S/ 118,077»);
 * debajo, el porcentaje con su cuenta corta. Una cifra con dos tiempos lleva dos boletas, cada una con su título en
 * palabras. Nada que valga cero se muestra en la cuenta (a lo sumo una línea chica al final). Y siempre una frase que dice
 * el porqué, calculada con los números (`porque()`).
 */
final class Desglose
{
    /** @var array<string, mixed> */
    private array $d;

    private function __construct(string $titulo, string $valor)
    {
        $this->d = ['titulo' => $titulo, 'valor' => $valor, 'cuenta' => '', 'terminos' => [], 'cab' => [], 'filas' => [], 'pie' => null, 'alcance' => [], 'boletas' => [], 'porque' => [], 'enLista' => null, 'hora' => Calendario::ahora()->format('H:i')];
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

    /**
     * Observación 19.3 (MV-173): «Ver en la lista»: la dirección de la lista de la pantalla con el filtro equivalente ya
     * puesto. La nube la muestra como botón; ir ahí cierra el panel.
     */
    public function enLista(string $url, string $texto = 'Ver en la lista'): self
    {
        $this->d['enLista'] = ['url' => $url, 'texto' => $texto];

        return $this;
    }

    /** Una pieza del alcance: qué entra, qué no, contra qué se compara («sin internos», «sin IGV», «meta S/ 4.50 M»). */
    public function alcance(string ...$piezas): self
    {
        array_push($this->d['alcance'], ...array_values(array_filter($piezas, fn (string $p): bool => $p !== '')));

        return $this;
    }

    /**
     * MV-153: una boleta: la cuenta hacia abajo. Cada línea: nombre, monto (número, sin formato: se muestra su valor
     * absoluto con el signo al inicio), signo ('+', '−' o '' para la primera), de dónde viene, enlace y si es proyectado.
     * Las líneas que valen cero no se muestran; si se da `$siCero`, queda como nota chica al final.
     *
     * @param  list<array{nombre: string, monto: string|float, signo?: string, origen?: string, url?: ?string, proyectado?: bool, siCero?: string}>  $lineas
     */
    public function boleta(string $titulo, array $lineas, string $resultado, ?string $porcentaje = null, string $moneda = 'S/ '): self
    {
        $notas = [];
        $visibles = [];
        foreach ($lineas as $l) {
            if (round((float) $l['monto'], 2) === 0.0) {
                if (! empty($l['siCero'])) {
                    $notas[] = $l['siCero'];
                }

                continue;
            }
            $visibles[] = ['nombre' => $l['nombre'], 'monto' => $moneda.self::n(abs((float) $l['monto']), 0), 'signo' => $l['signo'] ?? '', 'origen' => $l['origen'] ?? '', 'url' => $l['url'] ?? null, 'proyectado' => $l['proyectado'] ?? false];
        }
        if ($visibles !== [] && in_array($visibles[0]['signo'], ['+'], true)) {
            $visibles[0]['signo'] = '';
        }
        $tono = preg_match('/^(Pierdes|Te faltan|Faltan)/u', $resultado) === 1 ? 'coral' : (str_starts_with($resultado, 'Ganas') ? 'verde' : '');
        $this->d['boletas'][] = ['titulo' => $titulo, 'lineas' => $visibles, 'resultado' => $resultado, 'porcentaje' => $porcentaje, 'notas' => $notas, 'tono' => $tono];

        return $this;
    }

    /** MV-153: la frase que dice el porqué, con los números («Te falta cobrar S/ 716 k…»). Puede haber más de una. */
    public function porque(string ...$frases): self
    {
        array_push($this->d['porque'], ...array_values(array_filter($frases, fn (string $f): bool => $f !== '')));

        return $this;
    }

    /** «Ganas S/ 235,600» o «Pierdes S/ 118,077» (o las palabras que se den). */
    public static function resultado(string|float $v, string $siPositivo = 'Ganas', string $siNegativo = 'Pierdes', string $moneda = 'S/ '): string
    {
        return ((float) $v < 0 ? $siNegativo : $siPositivo).' '.$moneda.self::n(abs((float) $v), 0);
    }

    /** «S/ 716 k», «S/ 1.17 M»: para las frases. */
    public static function corto(string|float $v): string
    {
        $x = abs((float) $v);

        return 'S/ '.($x >= 1e6 ? number_format($x / 1e6, 2).' M' : ($x >= 1000 ? number_format($x / 1000, 0).' k' : number_format($x, 0)));
    }

    /**
     * MV-153: la frase de «qué pesa más» para una nube con términos que suman: el que más pesa y cuánto.
     *
     * @param  array<string, string|float>  $partes  nombre => monto
     */
    public static function quePesaMas(array $partes, string $de = 'del total'): string
    {
        $partes = array_filter(array_map(fn ($v): float => abs((float) $v), $partes));
        $total = array_sum($partes);
        if ($total <= 0 || count($partes) < 2) {
            return '';
        }
        arsort($partes);
        $nombre = (string) array_key_first($partes);
        $pct = $partes[$nombre] / $total * 100;

        return ($pct > 50 ? 'Casi todo viene de ' : 'Lo que más pesa es ').$nombre.': '.number_format($pct, 0).' % '.$de.'.';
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
        // MV-153: el porqué; el del panel si lo trae; si no, qué fila pesa más en la primera columna con montos.
        $d->porque((string) ($panel['porque'] ?? self::filaQuePesaMas($panel['cab'] ?? [], $panel['filas'] ?? [])));

        return $d->arreglo();
    }

    /**
     * «Lo que más pesa es PRY-2026-0001: 62 % del valorizado.» Toma la primera columna (después del nombre) cuyas celdas
     * son montos y compara la fila más grande contra la suma. Si no hay montos o hay una sola fila, nada.
     *
     * @param  list<string>  $cab
     * @param  list<array{celdas: list<string>}>  $filas
     */
    public static function filaQuePesaMas(array $cab, array $filas): string
    {
        if (count($filas) < 2) {
            return '';
        }
        $num = function (string $c): ?float {
            $x = str_replace([',', 'S/', ' ', '−'], ['', '', '', '-'], $c);

            return preg_match('/^-?\d+(\.\d+)?(k|M)?$/u', $x) === 1 && ! str_contains($c, '%') ? (float) $x * (str_ends_with($x, 'M') ? 1e6 : (str_ends_with($x, 'k') ? 1e3 : 1)) : null;
        };
        foreach (array_keys($cab) as $j) {
            if ($j === 0) {
                continue;
            }
            $vals = array_map(fn (array $f): ?float => isset($f['celdas'][$j]) ? $num(strip_tags((string) $f['celdas'][$j])) : null, $filas);
            if (in_array(null, $vals, true) || array_sum(array_map('abs', $vals)) <= 0) {
                continue;
            }
            $abs = array_map('abs', $vals);
            $i = array_keys($abs, max($abs))[0];
            $pct = $abs[$i] / array_sum($abs) * 100;
            $quien = strip_tags((string) $filas[$i]['celdas'][0]);

            return ($pct > 50 ? 'Casi todo viene de ' : 'Lo que más pesa es ').$quien.': '.number_format($pct, 0).' % de «'.mb_strtolower((string) $cab[$j]).'».';
        }

        return '';
    }
}
