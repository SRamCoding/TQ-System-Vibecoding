<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament;

use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;

/** MVP rápido (t1-catalogo): los campos de un ítem, para «Editar» en su ficha única (MV-229). */
final class FormularioProducto
{
    /** @return list<mixed> */
    public static function campos(): array
    {
        return [
            TextInput::make('codigo')->label('Código')->disabled()->dehydrated(false),
            TextInput::make('descripcion')->label('Descripción')->required()->maxLength(500),
            TextInput::make('descripcion_corta')->label('Descripción corta')->maxLength(150),
            // Observaciones 19.7: solo subfamilias activas (más la que el ítem ya tiene) y «Crear subfamilia» sin salir del alta.
            // MV-200: un solo árbol; la línea sale de aquí («Línea › Familia › Subfamilia»), no se elige aparte.
            Select::make('familia_producto_id')->label('Familia')->searchable()->required()
                ->options(fn ($state): array => app(FamiliasProductoService::class)->opcionesFormulario(is_numeric($state) ? (int) $state : null))
                ->helperText('Línea › Familia › Subfamilia: la línea de solución del ítem es la de su familia.')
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
            Textarea::make('ficha_tecnica')->label('Ficha técnica')->rows(5)->maxLength(4000)->placeholder("Resolución: 4 MP\nLente: 2.8 mm\nAlimentación: PoE"),
            Grid::make(2)->schema([
                FileUpload::make('foto')->label('Foto')->image()->imageEditor()->automaticallyResizeImagesToWidth('900')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5 * 1024)->storeFiles(false)
                    ->helperText('JPG, PNG o WebP, hasta 5 MB. Vacío: se queda la que tiene.'),
                FileUpload::make('pdf')->label('PDF del fabricante')->acceptedFileTypes(['application/pdf'])->maxSize(10 * 1024)->storeFiles(false)->helperText('Hasta 10 MB. Vacío: se queda el que tiene.'),
            ]),
        ];
    }

    /** @return array<string, mixed> */
    public static function datos(array $data): array
    {
        return collect($data)->only(['codigo', 'descripcion', 'descripcion_corta', 'familia_producto_id', 'unidad_medida_id', 'marca', 'modelo', 'cubso_id', 'es_servicio', 'requiere_serie', 'ficha_tecnica'])
            ->map(fn ($v) => $v === '' ? null : $v)->all();
    }

    /** «Crear subfamilia» junto al selector: la acción registrada `crm.catalogo.crear-familia`, y la deja elegida. */
    public static function crearSubfamilia(): Action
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
