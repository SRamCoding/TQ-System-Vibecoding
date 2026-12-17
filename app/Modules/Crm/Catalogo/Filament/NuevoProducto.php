<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament;

use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;

/**
 * MV-230: el formulario corto «Nuevo producto» (nombre, familia y unidad), el mismo en Almacén › Productos, al recibir, en el
 * requerimiento, en la orden y en la cotización, sin salir de la pantalla. Mientras se escribe el nombre muestra los que se
 * parecen («¿Es este?»): hay que elegir uno de ellos o decir que es otro antes de crear.
 */
final class NuevoProducto
{
    private const string OTRO = 'otro';

    public static function puede(): bool
    {
        return Filament::auth()->user()?->can(PreciosCatalogoService::PERMISO_GESTIONAR) ?? false;
    }

    /** @return list<mixed> */
    public static function campos(?string $nombre = null): array
    {
        $elegido = fn (Get $get): bool => filled($get('parecido')) && $get('parecido') !== self::OTRO;

        return [
            TextInput::make('nombre')->label('Nombre')->required()->maxLength(500)->default($nombre)->placeholder('Cámara IP domo 4 MP, lente 2.8 mm')
                ->live(debounce: 500)->afterStateUpdated(fn (Set $set) => $set('parecido', null)),
            Radio::make('parecido')->label('Ya hay parecidos: ¿es este?')->live()
                ->visible(fn (Get $get): bool => self::parecidos($get) !== [])->required()
                ->validationMessages(['required' => 'Di si es uno de estos o si es otro.'])
                ->options(fn (Get $get): array => self::opciones($get))
                ->descriptions(fn (Get $get): array => collect(self::parecidos($get))->mapWithKeys(fn (array $p): array => ["p{$p['id']}" => "{$p['codigo']} · {$p['familia']} · {$p['unidad']}"])->all()),
            Select::make('familia_producto_id')->label('Familia')->searchable()->required()->hidden($elegido)
                ->options(fn (): array => app(FamiliasProductoService::class)->opcionesFormulario())
                ->helperText('Línea › Familia › Subfamilia: la línea sale de aquí.')->hintAction(FormularioProducto::crearSubfamilia()),
            Select::make('unidad_medida_id')->label('Unidad')->required()->searchable()->hidden($elegido)
                ->default(fn (): ?int => DB::table('unidades_medida')->where('codigo', 'NIU')->value('id'))
                ->options(fn (): array => DB::table('unidades_medida')->orderBy('nombre')->pluck('nombre', 'id')->all()),
            Toggle::make('es_servicio')->label('Es un servicio (no lleva stock)')->hidden($elegido),
        ];
    }

    /** El producto elegido entre los parecidos, o el nuevo. @param  array<string, mixed>  $data */
    public static function guardar(array $data): int
    {
        $parecido = (string) ($data['parecido'] ?? '');

        if (str_starts_with($parecido, 'p')) {
            return (int) substr($parecido, 1);
        }

        abort_unless(self::puede(), 403);

        return app(PreciosCatalogoService::class)->crearRapido((string) $data['nombre'], (int) $data['familia_producto_id'], (int) $data['unidad_medida_id'], (bool) ($data['es_servicio'] ?? false))->id;
    }

    /** Suma «+ Nuevo producto» a un selector de productos: al crearlo (o al elegir el parecido) queda puesto. */
    public static function en(Select $selector, ?string $nombre = null): Select
    {
        if (! self::puede()) {
            return $selector;
        }

        return $selector->createOptionForm(self::campos($nombre))->createOptionUsing(fn (array $data): int => self::guardar($data))
            ->createOptionAction(fn (Action $action): Action => $action->label('Nuevo producto')->tooltip('Nuevo producto')->modalHeading('Nuevo producto')->modalWidth('lg')->modalSubmitActionLabel('Listo'));
    }

    /** @return list<array{id: int, codigo: string, nombre: string, familia: string, unidad: string}> */
    private static function parecidos(Get $get): array
    {
        return app(PreciosCatalogoService::class)->parecidos((string) $get('nombre'));
    }

    /** @return array<string, string> */
    private static function opciones(Get $get): array
    {
        return collect(self::parecidos($get))->mapWithKeys(fn (array $p): array => ["p{$p['id']}" => $p['nombre']])->all() + [self::OTRO => 'No, es otro: crearlo'];
    }
}
