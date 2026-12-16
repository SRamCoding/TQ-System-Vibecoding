<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament\Resources\Catalogo;

use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Crm\Cotizaciones\CotizacionesServiceProvider;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Services\ParametrosService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;

/** MVP rápido (t1-catalogo): los campos de un ítem, para «Nuevo ítem» y «Editar». */
final class FormularioProducto
{
    /** @return list<mixed> */
    /** MV-193: desde la ventana de una familia (`$familia`), el selector ofrece solo sus subfamilias. */
    public static function campos(bool $conPrecio, ?int $familia = null): array
    {
        return array_values(array_filter([
            TextInput::make('codigo')->label('Código')->required()->maxLength(40)->disabled(! $conPrecio)->dehydrated($conPrecio),
            TextInput::make('descripcion')->label('Descripción')->required()->maxLength(500),
            TextInput::make('descripcion_corta')->label('Descripción corta')->maxLength(150),
            // Observaciones 19.7: solo subfamilias activas (más la que el ítem ya tiene) y «Crear subfamilia» sin salir del alta.
            // MV-200: un solo árbol; la línea sale de aquí («Línea › Familia › Subfamilia»), no se elige aparte.
            Select::make('familia_producto_id')->label('Familia')->searchable()->required()
                ->options(fn ($state): array => app(FamiliasProductoService::class)->opcionesFormulario(is_numeric($state) ? (int) $state : null, $familia))
                ->helperText('Línea › Familia › Subfamilia: la línea de solución del ítem es la de su familia.')
                ->live()->afterStateUpdated(function (mixed $state, Get $get, Set $set) use ($conPrecio): void {
                    // MV-200 (D6): el margen objetivo de partida es el de su línea; si no tiene, el global.
                    if ($conPrecio && blank($get('margen')) && is_numeric($state)) {
                        $set('margen', self::margenDePartida((int) $state));
                    }
                })
                ->hintAction(self::crearSubfamilia()),
            Select::make('unidad_medida_id')->label('Unidad')->required()->searchable()
                ->options(fn (): array => DB::table('unidades_medida')->orderBy('nombre')->pluck('nombre', 'id')->all()),
            Grid::make(2)->schema([
                TextInput::make('marca')->label('Marca')->maxLength(80),
                TextInput::make('modelo')->label('Modelo')->maxLength(100),
            ]),
            Select::make('cubso_id')->label('Código del Estado (CUBSO)')->searchable()
                ->options(fn (): array => DB::table('cubso')->where('es_activo', true)->orderBy('codigo')->selectRaw("id, codigo || ' · ' || descripcion AS t")->pluck('t', 'id')->all()),
            Grid::make(2)->schema([
                Toggle::make('es_servicio')->label('Es servicio'),
                Toggle::make('requiere_serie')->label('Pide número de serie'),
            ]),
            $conPrecio ? Grid::make(3)->schema([
                TextInput::make('precio')->label('Precio sin IGV')->numeric(),
                TextInput::make('costo')->label('Costo referencial')->numeric(),
                TextInput::make('margen')->label('Margen obj. (%)')->numeric(),
            ]) : null,
        ]));
    }

    /** @return array<string, mixed> */
    public static function datos(array $data): array
    {
        return collect($data)->only(['codigo', 'descripcion', 'descripcion_corta', 'familia_producto_id', 'unidad_medida_id', 'marca', 'modelo', 'cubso_id', 'es_servicio', 'requiere_serie'])
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    /** El margen objetivo de la línea de esa familia, o el parámetro global si la línea no tiene. */
    private static function margenDePartida(int $familiaId): ?string
    {
        try {
            $linea = app(FamiliasProductoService::class)->lineaDe($familiaId);
        } catch (ErrorDeNegocio) {
            return null;
        }

        return app(LineasSolucionService::class)->margenes($linea)['objetivo'] ?? app(ParametrosService::class)->decimal(CotizacionesServiceProvider::PARAMETRO_MARGEN_OBJETIVO);
    }

    /** «Crear subfamilia» junto al selector: la acción registrada `crm.catalogo.crear-familia`, y la deja elegida. */
    private static function crearSubfamilia(): Action
    {
        return Action::make('crearSubfamilia')->label('Crear subfamilia')->icon('heroicon-m-plus')->modalHeading('Crear subfamilia')->modalWidth('md')->modalSubmitActionLabel('Crear')
            ->visible(fn (): bool => Filament::auth()->user()?->can(PreciosCatalogoService::PERMISO_GESTIONAR) ?? false)
            ->schema([
                Select::make('padre_id')->label('Línea › Familia')->required()->options(fn (): array => app(FamiliasProductoService::class)->familiasActivas()),
                TextInput::make('nombre')->label('Nombre de la subfamilia')->required()->maxLength(120),
            ])
            ->action(function (array $data, Set $set, Action $action): void {
                $usuario = Filament::auth()->user();

                try {
                    /** @var FamiliaProducto $f */
                    $f = app(EjecutorAcciones::class)->ejecutar('crm.catalogo.crear-familia', ['padre_id' => (int) $data['padre_id'], 'nombre' => $data['nombre']], $usuario instanceof User ? $usuario : abort(403));
                } catch (ErrorDeNegocio $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();

                    return;
                }

                $set('familia_producto_id', $f->id);
                Notification::make()->success()->title("Creada «{$f->ruta()}».")->send();
            });
    }
}
