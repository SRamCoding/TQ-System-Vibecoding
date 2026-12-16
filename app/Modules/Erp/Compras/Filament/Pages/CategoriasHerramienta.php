<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Pages;

use App\Modules\Erp\Compras\Services\CategoriasHerramientaService;
use App\Modules\Nucleo\Filament\Clusters\Listas;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 23.5 (MV-204): Directorio y catálogos › Listas › Categorías de herramienta, igual que Líneas de solución
 * (MV-195): una tarjeta por categoría con su ícono en el recuadro turquesa y cuántas herramientas tiene; chips Activas ·
 * Desactivadas · Todas y «Nueva categoría». Al presionar una tarjeta, la ventana al centro para editarla: nombre,
 * activa y el ícono SVG con el mismo campo de las líneas (soltar o elegir, reemplazar, quitar, aviso si trae colores) y
 * su vista previa al instante en la tarjeta de una herramienta.
 */
final class CategoriasHerramienta extends Page
{
    protected static ?string $cluster = Listas::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Categorías de herramienta';

    protected static ?string $title = 'Categorías de herramienta';

    protected static ?string $slug = 'categorias-de-herramienta';

    protected static ?int $navigationSort = 5;

    /** activas | desactivadas | todas */
    #[Url]
    public string $filtro = 'activas';

    /** MV-226: Listas no lleva columna izquierda; se vuelve por la miga. */
    public function getSubNavigation(): array
    {
        return [];
    }

    public function getHeading(): string
    {
        return '';
    }

    public static function canAccess(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->can('catalogos.ver');
    }

    public function puedeEditar(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->can('catalogos.editar');
    }

    public function filtrar(string $filtro): void
    {
        $this->filtro = in_array($filtro, ['activas', 'desactivadas', 'todas'], true) ? $filtro : 'activas';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('compras::categorias-herramienta.pantalla')->viewData(fn (): array => [
                'categorias' => app(CategoriasHerramientaService::class)->listado($this->filtro),
                'cuentas' => app(CategoriasHerramientaService::class)->cuentas(),
                'filtro' => $this->filtro,
                'puedeEditar' => $this->puedeEditar(),
            ]),
        ]);
    }

    public function crearAction(): Action
    {
        return $this->ventana('crear')->modalHeading('Nueva categoría de herramienta')
            ->fillForm(fn (): array => ['nombre' => '', 'activa' => true, 'icono_svg' => null, 'icono_archivo' => null, 'icono_detalle' => null, 'version' => null]);
    }

    public function editarAction(): Action
    {
        return $this->ventana('editar')
            ->modalHeading(fn (array $arguments): string => app(CategoriasHerramientaService::class)->datos((int) $arguments['id'])['nombre'])
            ->fillForm(function (array $arguments): array {
                $d = app(CategoriasHerramientaService::class)->datos((int) $arguments['id']);

                return [...$d, 'icono_detalle' => $d['icono_svg'] === null ? null : number_format(strlen($d['icono_svg']) / 1024, 1).' KB · subido el '.$d['icono_subido_en']];
            });
    }

    private function ventana(string $nombre): Action
    {
        return Action::make($nombre)->visible(fn (): bool => $this->puedeEditar())
            ->modalWidth(Width::FourExtraLarge)->modalSubmitActionLabel('Guardar')
            ->schema([
                Grid::make(['default' => 1, 'md' => 8])->schema([
                    Group::make([
                        TextInput::make('nombre')->label('Nombre')->required()->maxLength(80)->live(onBlur: true),
                        Toggle::make('activa')->label('Activa')->helperText('Desactivada, deja de ofrecerse al registrar una herramienta; las que ya la tienen la conservan.'),
                        ViewField::make('icono_svg')->label('Ícono')->view('nucleo::filament.lineas-solucion.campo-icono', [
                            'avisoColor' => 'El archivo trae colores: se mostrará entero en el turquesa del recuadro.',
                            'notaSinIcono' => 'Sin ícono, la tarjeta de la herramienta muestra solo su nombre, más grande.',
                        ]),
                    ])->columnSpan(['md' => 5]),
                    ViewField::make('vista_previa')->hiddenLabel()->dehydrated(false)->view('compras::categorias-herramienta.vista-previa')->columnSpan(['md' => 3]),
                ]),
                Hidden::make('icono_archivo'),
                Hidden::make('icono_detalle')->dehydrated(false),
                Hidden::make('version'),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    app(CategoriasHerramientaService::class)->guardar(
                        isset($arguments['id']) ? (int) $arguments['id'] : null, (string) $data['nombre'], (bool) ($data['activa'] ?? true),
                        $data['icono_svg'] ?? null, $data['icono_archivo'] ?? null, isset($data['version']) ? (int) $data['version'] : null,
                    );
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Categoría guardada.')->send();
            });
    }
}
