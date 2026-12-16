<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Services;

use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\Pages\VerProducto;
use App\Modules\Nucleo\Cifras\Desglose;

/**
 * Observación 22.1 (MV-193, con MV-173): de dónde sale cada cifra de la portada del catálogo. Los mismos ítems y avisos
 * de `TableroCatalogo` que forman la cifra, uno por fila (cada uno abre su ficha). Los descontinuados solo se ven aquí.
 */
final readonly class DesgloseCifrasCatalogo
{
    private const array CIFRAS = [
        'activos' => ['Ítems activos', 'Se cuentan los ítems del catálogo que se siguen ofreciendo (sin los descontinuados), de todas las familias.'],
        'sin_precio' => ['Sin precio', 'Ítems activos que no tienen un precio vigente: no se pueden cotizar hasta que se les ponga uno.'],
        'viejos' => ['Precio de más de 90 días', 'Ítems activos cuyo precio vigente rige desde hace más de 90 días: conviene revisarlo antes de cotizar. Un ítem sin precio no cuenta aquí.'],
        'sin_cubso' => ['Sin código del Estado', 'Bienes activos sin código del Estado (CUBSO), que se pide para licitar. Los servicios no lo llevan y no se cuentan.'],
        'descontinuados' => ['Descontinuados', 'Ítems que ya no se ofrecen: no salen en las tarjetas ni en la ventana de su familia, solo aquí. Se reactivan desde su ficha.'],
    ];

    public function __construct(private TableroCatalogo $tablero) {}

    /** @return array<string, mixed>|null */
    /** MV-200: con `$linea`, solo los ítems de esa línea (el filtro de la portada). */
    public function de(string $clave, ?int $linea = null): ?array
    {
        if (! isset(self::CIFRAS[$clave])) {
            return null;
        }

        $items = TableroCatalogo::deLinea($this->tablero->items(), $linea);
        $cf = $this->tablero->cifras($items);
        $activos = TableroCatalogo::activos($items);
        $lista = match ($clave) {
            'activos' => $activos,
            'sin_precio' => array_filter($activos, fn (array $i): bool => $i['sin_precio']),
            'viejos' => array_filter($activos, fn (array $i): bool => $i['viejo']),
            'sin_cubso' => array_filter($activos, fn (array $i): bool => $i['sin_cubso']),
            'descontinuados' => array_filter($items, fn (array $i): bool => ! $i['es_activo']),
        };
        $lista = TableroCatalogo::porUrgencia($lista);
        [$titulo, $porque] = self::CIFRAS[$clave];
        $n = count($lista);
        $filas = array_map(fn (array $i): array => [
            'url' => VerProducto::getUrl(['record' => $i['id']]), 'accion' => 'Ver ficha',
            'tono' => $clave === 'sin_precio' ? 'coral' : (in_array($clave, ['viejos', 'sin_cubso'], true) ? 'ambar' : ''),
            'celdas' => [$i['codigo'].' · '.mb_strimwidth($i['descripcion'], 0, 34, '…'), explode(' › ', $i['ruta'])[0],
                $i['precio'] === null ? 'sin precio' : 'S/ '.Desglose::n($i['precio']), TableroCatalogo::hace($i['dias'])],
        ], $lista);

        $porFamilia = [];
        foreach ($lista as $i) {
            $f = explode(' › ', $i['ruta'])[0];
            $porFamilia[$f] = ($porFamilia[$f] ?? 0) + 1;
        }
        arsort($porFamilia);
        $reparto = implode(' + ', array_map(fn (string $f, int $c): string => "{$c} en {$f}", array_keys($porFamilia), $porFamilia));

        return Desglose::de($titulo, (string) $cf[$clave])
            ->cuenta($n === 0 ? 'Ningún ítem.' : $reparto.' = '.$n.($n === 1 ? ' ítem' : ' ítems'))
            ->porque($porque)
            ->filas(['Ítem', 'Línea', 'Precio vigente', 'Desde'], $filas)
            ->alcance('Hoy, '.TableroCatalogo::DIAS_PRECIO_VIEJO.' días para un precio viejo', $linea === null ? 'del catálogo comercial' : 'solo la línea '.($items[0]['linea'] ?? 'elegida'))
            ->arreglo();
    }
}
