<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Pages;

use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Filament\Clusters\Listas;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Services\ParametrosService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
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

/**
 * Observación 22.3 (MV-195): Directorio y catálogos › Listas › Líneas de solución. Una tarjeta por línea con su ícono en
 * el recuadro turquesa, lo que la usa (oportunidades y proyectos) y si está desactivada; chips Activas · Desactivadas ·
 * Todas y «+ Nueva línea». Al presionar una tarjeta, la ventana al centro para editarla: nombre, activa, el ícono SVG
 * (soltar o elegir, reemplazar, quitar) y su vista previa al instante en tres tamaños. «Otra» no se desactiva.
 */
final class LineasDeSolucion extends Page
{
    protected static ?string $cluster = Listas::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static ?string $navigationLabel = 'Líneas de solución';

    protected static ?string $title = 'Líneas de solución';

    protected static ?string $slug = 'lineas-de-solucion';

    protected static ?int $navigationSort = 4;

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

    private function puedeEditar(): bool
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
            View::make('nucleo::filament.lineas-solucion.pantalla')->viewData(fn (): array => [
                'lineas' => app(LineasSolucionService::class)->listado($this->filtro),
                'cuentas' => app(LineasSolucionService::class)->cuentas(),
                'filtro' => $this->filtro,
                'puedeEditar' => $this->puedeEditar(),
            ]),
        ]);
    }

    public function crearAction(): Action
    {
        return $this->ventana('crear')->modalHeading('Nueva línea de solución')
            ->fillForm(fn (): array => ['nombre' => '', 'activa' => true, 'es_otra' => false, 'icono_svg' => null, 'icono_archivo' => null, 'icono_detalle' => null, 'margen_objetivo' => null, 'margen_minimo' => null, 'version' => null]);
    }

    public function editarAction(): Action
    {
        return $this->ventana('editar')
            ->modalHeading(fn (array $arguments): string => app(LineasSolucionService::class)->datos((int) $arguments['id'])['nombre'])
            ->fillForm(function (array $arguments): array {
                $d = app(LineasSolucionService::class)->datos((int) $arguments['id']);

                return [...$d, 'icono_detalle' => $d['icono_svg'] === null ? null : number_format(strlen($d['icono_svg']) / 1024, 1).' KB · subido el '.$d['icono_subido_en']];
            });
    }

    /** El parámetro global de margen (Configuración), para el texto de ayuda. */
    private static function global(string $clave): string
    {
        try {
            return rtrim(rtrim(app(ParametrosService::class)->decimal($clave), '0'), '.');
        } catch (\Throwable) {
            return '—';
        }
    }

    private function ventana(string $nombre): Action
    {
        return Action::make($nombre)->visible(fn (): bool => $this->puedeEditar())
            ->modalWidth(Width::FourExtraLarge)->modalSubmitActionLabel('Guardar')
            ->schema([
                Grid::make(['default' => 1, 'md' => 8])->schema([
                    Group::make([
                        TextInput::make('nombre')->label('Nombre')->required()->maxLength(80)->live(onBlur: true),
                        Toggle::make('activa')->label('Activa')->disabled(fn ($get): bool => (bool) $get('es_otra'))
                            ->helperText(fn ($get): ?string => $get('es_otra') ? '«Otra» siempre está activa: es para lo que no encaja en ninguna.' : null),
                        // Observación 23.1 (MV-200, D6): margen propio de la línea, opcional; vacío, el global de hoy.
                        Grid::make(2)->schema([
                            TextInput::make('margen_objetivo')->label('Margen objetivo (%)')->numeric()->minValue(0)->maxValue(99.99)->step(0.01)
                                ->placeholder(fn (): string => 'global '.self::global('crm.cotizacion_margen_objetivo').' %'),
                            TextInput::make('margen_minimo')->label('Margen mínimo (%)')->numeric()->minValue(0)->maxValue(99.99)->step(0.01)
                                ->placeholder(fn (): string => 'global '.self::global('crm.cotizacion_margen_minimo').' %'),
                        ]),
                        Placeholder::make('margenes_ayuda')->hiddenLabel()->content('Vacíos, sus cotizaciones usan el margen global. La cotización toma los de la línea de su oportunidad; un ítem nuevo del catálogo toma el objetivo de su línea.'),
                        ViewField::make('icono_svg')->label('Ícono')->view('nucleo::filament.lineas-solucion.campo-icono'),
                    ])->columnSpan(['md' => 5]),
                    ViewField::make('vista_previa')->hiddenLabel()->dehydrated(false)->view('nucleo::filament.lineas-solucion.vista-previa')->columnSpan(['md' => 3]),
                ]),
                Hidden::make('icono_archivo'),
                Hidden::make('icono_detalle')->dehydrated(false),
                Hidden::make('es_otra')->dehydrated(false),
                Hidden::make('version'),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    app(LineasSolucionService::class)->guardar(
                        isset($arguments['id']) ? (int) $arguments['id'] : null, (string) $data['nombre'], (bool) ($data['activa'] ?? true),
                        $data['icono_svg'] ?? null, $data['icono_archivo'] ?? null, isset($data['version']) ? (int) $data['version'] : null,
                        filled($data['margen_objetivo'] ?? null) ? (string) $data['margen_objetivo'] : '', filled($data['margen_minimo'] ?? null) ? (string) $data['margen_minimo'] : '',
                    );
                } catch (ErrorDeNegocio $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Línea guardada.')->send();
            });
    }
}
