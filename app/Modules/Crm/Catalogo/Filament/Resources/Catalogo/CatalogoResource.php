<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament\Resources\Catalogo;

use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\Pages\ListarCatalogo;
use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\Pages\VerProducto;
use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\RelationManagers\PreciosRelationManager;
use App\Modules\Crm\Catalogo\Models\Producto;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Filament\EtiquetasEnEspanol;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** MVP rápido (ficha t1-catalogo): el catálogo comercial (CRM-06); su portada va en tarjetas por familia (MV-193), con su ficha. */
final class CatalogoResource extends Resource
{
    use EtiquetasEnEspanol;

    protected static ?string $model = Producto::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'Catálogo comercial';

    protected static ?string $modelLabel = 'ítem';

    protected static ?string $pluralModelLabel = 'ítems';

    protected static ?string $slug = 'catalogo';

    public static function canViewAny(): bool
    {
        return self::puede(PreciosCatalogoService::PERMISO_VER);
    }

    public static function canView(Model $record): bool
    {
        return self::puede(PreciosCatalogoService::PERMISO_VER);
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

    public static function soles(mixed $monto): string
    {
        return $monto === null ? '—' : 'S/ '.number_format((float) $monto, 2);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('El ítem')->columns(3)->schema([
                TextEntry::make('codigo')->label('Código')->fontFamily('mono')->copyable(),
                TextEntry::make('descripcion')->label('Descripción')->columnSpan(2),
                // MV-200: su lugar en el árbol Línea › Familia › Subfamilia; la línea, con «(desactivada)» si lo está.
                TextEntry::make('familia')->label('Línea › Familia')->state(fn (Producto $record): string => $record->familia->rutaConLinea()
                    .(DB::table('lineas_solucion')->where('id', $record->linea_solucion_id)->value('es_activa') ? '' : ' (línea desactivada)')),
                TextEntry::make('unidadMedida.nombre')->label('Unidad'),
                TextEntry::make('tipo')->label('Tipo')->state(fn (Producto $record): string => $record->es_servicio ? 'Servicio' : ($record->requiere_serie ? 'Bien con número de serie' : 'Bien')),
                TextEntry::make('marca')->label('Marca')->placeholder('—'),
                TextEntry::make('modelo')->label('Modelo')->placeholder('—'),
                TextEntry::make('cubso')->label('Código del Estado (CUBSO)')
                    ->state(fn (Producto $record): string => $record->cubso_id === null ? 'Falta' : (string) DB::table('cubso')->where('id', $record->cubso_id)->selectRaw("codigo || ' · ' || descripcion AS t")->value('t')),
                TextEntry::make('vigente')->label('Precio vigente')->fontFamily('mono')
                    ->state(fn (Producto $record): string => $record->precioVigente === null ? 'Sin precio vigente' : self::soles($record->precioVigente->precio).' desde '.$record->precioVigente->vigente_desde->format('d/m/Y')),
                TextEntry::make('es_activo')->label('Estado')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Descontinuado')->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextEntry::make('usos')->label('Lo usan')->state('Cotizaciones, presupuestos, compras y almacén: es el mismo catálogo.'),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [PreciosRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListarCatalogo::route('/'), 'view' => VerProducto::route('/{record}')];
    }
}
