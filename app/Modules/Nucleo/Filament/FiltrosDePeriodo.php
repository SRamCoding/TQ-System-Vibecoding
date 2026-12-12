<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament;

use App\Modules\Nucleo\Tiempo\Periodo;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Observación 21.2 (MV-179): los dos filtros de toda lista en tabla de Filament. «Estado», de varias opciones, que al
 * entrar trae marcado lo vivo (lo cerrado y lo anulado se alcanzan marcándolos), y «Periodo», los años que tienen
 * registros, del más reciente al más viejo. Combinables con los demás filtros de la tabla.
 */
final class FiltrosDePeriodo
{
    /**
     * @param  array<string, string>  $estados  código => etiqueta
     * @param  list<string>  $vivos  los que vienen marcados al entrar
     */
    public static function estado(array $estados, array $vivos, string $columna = 'estado'): SelectFilter
    {
        return SelectFilter::make($columna)->label('Estado')->multiple()->options($estados)->default($vivos);
    }

    /** El año de una columna de fecha de la tabla (`emision`, `created_at`…). */
    public static function periodo(string $tabla, string $columna = 'created_at'): SelectFilter
    {
        return SelectFilter::make('periodo')->label('Periodo')->placeholder('Todos los años')
            ->options(fn (): array => Periodo::opciones(Periodo::aniosDe($tabla, $columna)))
            ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                : $query->whereRaw("extract(year from {$tabla}.{$columna}) = ?", [(int) $data['value']]));
    }
}
