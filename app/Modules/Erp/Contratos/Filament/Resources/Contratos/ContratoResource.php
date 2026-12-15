<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Filament\Resources\Contratos;

use App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages\ListarContratos;
use App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages\VerContrato;
use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Nucleo\Filament\EtiquetasEnEspanol;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** MVP rápido (ficha t2-contratos): `/contratos` (hojas) y `/contratos/{id}` (la hoja abierta en la ventana al centro, MV-194). */
final class ContratoResource extends Resource
{
    use EtiquetasEnEspanol;

    protected static ?string $model = Contrato::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $modelLabel = 'contrato';

    protected static ?string $pluralModelLabel = 'contratos';

    protected static ?string $slug = 'contratos';

    public static function canViewAny(): bool
    {
        return self::puede(ContratosService::PERMISO_VER);
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function puede(string $permiso): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can($permiso);
    }

    public static function soles(mixed $m): string
    {
        return $m === null ? '—' : 'S/ '.number_format((float) $m, 2);
    }

    /** «13 días restantes de 30», «vencido hace 5 días» o «culminado». */
    public static function dias(Contrato $c): string
    {
        $s = app(ContratosService::class);

        if ($c->estado !== 'vigente') {
            return Contrato::ESTADOS[$c->estado];
        }

        $restan = (int) CarbonImmutable::parse(Calendario::hoy())->diffInDays($s->fin($c), false);

        return $restan >= 0 ? "{$restan} días restantes de {$s->plazoVigente($c)}" : 'vencido hace '.abs($restan).' días';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('cliente'))
            ->defaultSort('codigo', 'desc')
            ->columns([
                TextColumn::make('codigo')->label('Contrato')->fontFamily('mono')->searchable()->description(fn (Contrato $record): ?string => $record->numero_entidad),
                TextColumn::make('objeto')->label('Objeto')->wrap()->searchable()->limit(80)->description(fn (Contrato $record): string => (string) $record->cliente?->razon_social),
                TextColumn::make('monto')->label('Monto con IGV')->alignEnd()->fontFamily('mono')
                    ->state(fn (Contrato $record): string => self::soles(app(ContratosService::class)->montoVigente($record))),
                TextColumn::make('plazo')->label('Plazo')->state(fn (Contrato $record): string => self::dias($record))
                    ->color(fn (Contrato $record): ?string => str_starts_with(self::dias($record), 'vencido') ? 'danger' : null),
                TextColumn::make('diaria')->label('Penalidad diaria')->alignEnd()->fontFamily('mono')
                    ->state(fn (Contrato $record): string => self::soles(app(ContratosService::class)->penalidadDiaria($record))),
                TextColumn::make('estado')->label('Estado')->badge()->formatStateUsing(fn (string $state): string => Contrato::ESTADOS[$state])->color(fn (string $state): string => Contrato::COLORES[$state]),
            ])
            ->filters([SelectFilter::make('estado')->label('Estado')->options(Contrato::ESTADOS)])
            ->recordUrl(fn (Contrato $record): string => VerContrato::getUrl(['record' => $record]));
    }

    public static function getPages(): array
    {
        return ['index' => ListarContratos::route('/'), 'view' => VerContrato::route('/{record}')];
    }
}
