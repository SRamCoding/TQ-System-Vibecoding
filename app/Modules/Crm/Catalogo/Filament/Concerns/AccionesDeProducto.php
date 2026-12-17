<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament\Concerns;

use App\Modules\Crm\Catalogo\Filament\FormularioProducto;
use App\Modules\Crm\Catalogo\Filament\NuevoProducto;
use App\Modules\Crm\Catalogo\Models\Producto;
use App\Modules\Crm\Catalogo\Services\FichaProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/** MV-229: lo que se edita de un producto en su ficha única (`$this->producto`): Editar, Nuevo precio y Descontinuar. */
trait AccionesDeProducto
{
    private function elProducto(): Producto
    {
        return Producto::query()->with('precioVigente')->findOrFail($this->producto);
    }

    public function editarAction(): Action
    {
        return Action::make('editar')->label('Editar')->icon('heroicon-o-pencil-square')->slideOver()->visible(fn (): bool => NuevoProducto::puede())
            ->modalHeading('Editar el producto')->modalSubmitActionLabel('Guardar')
            ->fillForm(fn (): array => $this->elProducto()->only(['codigo', 'descripcion', 'descripcion_corta', 'familia_producto_id', 'unidad_medida_id', 'marca', 'modelo', 'cubso_id', 'es_servicio', 'requiere_serie', 'ficha_tecnica']))
            ->schema(FormularioProducto::campos())
            ->action(fn (array $data) => $this->hacerEnProducto(function () use ($data): void {
                app(PreciosCatalogoService::class)->actualizar($this->producto, FormularioProducto::datos($data));

                foreach (['foto' => 'foto_ruta', 'pdf' => 'ficha_tecnica_ruta'] as $campo => $columna) {
                    $archivo = is_array($data[$campo] ?? null) ? reset($data[$campo]) : ($data[$campo] ?? null);

                    if ($archivo instanceof TemporaryUploadedFile) {
                        app(FichaProductoService::class)->guardarArchivo($this->producto, $columna, (string) $archivo->get(), $campo === 'pdf' ? 'pdf' : ($archivo->guessExtension() ?: 'jpg'));
                    }
                }
            }, 'Guardado.'));
    }

    public function precioAction(): Action
    {
        return Action::make('precio')->label('Nuevo precio')->icon('heroicon-o-currency-dollar')->color('gray')->visible(fn (): bool => NuevoProducto::puede())->modalWidth('lg')
            ->modalDescription('El precio vigente se cierra el día anterior y queda en la historia.')
            ->fillForm(function (): array {
                $v = $this->elProducto()->precioVigente;

                return ['desde' => Calendario::hoy(), 'precio' => $v?->precio, 'costo' => $v?->costo_referencial, 'margen' => $v?->margen_objetivo];
            })
            ->schema([
                TextInput::make('precio')->label('Precio sin IGV')->numeric()->required(),
                TextInput::make('costo')->label('Costo referencial')->numeric(),
                TextInput::make('margen')->label('Margen objetivo (%)')->numeric(),
                DatePicker::make('desde')->label('Vigente desde')->required()->format('Y-m-d'),
            ])
            ->action(fn (array $data) => $this->hacerEnProducto(fn () => app(PreciosCatalogoService::class)->cambiarPrecio($this->producto, (string) $data['precio'],
                filled($data['costo'] ?? null) ? (string) $data['costo'] : null, filled($data['margen'] ?? null) ? (string) $data['margen'] : null, CarbonImmutable::parse($data['desde'])), 'Precio nuevo vigente.'));
    }

    public function descontinuarAction(): Action
    {
        return Action::make('descontinuar')->label(fn (): string => $this->elProducto()->es_activo ? 'Descontinuar' : 'Reactivar')->icon('heroicon-o-archive-box-x-mark')->color('gray')->visible(fn (): bool => NuevoProducto::puede())
            ->requiresConfirmation()->modalDescription('Un producto descontinuado ya no se ofrece al cotizar ni al comprar; lo ya hecho con él y su stock no cambian.')
            ->action(fn () => $this->hacerEnProducto(fn () => app(PreciosCatalogoService::class)->descontinuar($this->producto, $this->elProducto()->es_activo), 'Hecho.'));
    }

    private function hacerEnProducto(\Closure $paso, string $exito): void
    {
        try {
            $paso();
            Notification::make()->success()->title($exito)->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
