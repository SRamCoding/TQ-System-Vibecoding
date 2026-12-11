<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\Pages;

use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\CatalogoResource;
use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\FormularioProducto;
use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use RuntimeException;

/**
 * MVP rápido (t1-catalogo): la lista, con «Nuevo ítem» y «Carga masiva de precios». Observaciones 19.7: «Familias»
 * abre el árbol en el panel lateral; sus botones montan encima las acciones registradas de las familias.
 */
final class ListarCatalogo extends ListRecords
{
    protected static string $resource = CatalogoResource::class;

    /** MV-029: el título dice lo mismo que su caja. */
    protected static ?string $title = 'Catálogo de productos';

    protected function getHeaderActions(): array
    {
        $gestiona = fn (): bool => CatalogoResource::puede(PreciosCatalogoService::PERMISO_GESTIONAR);

        return [
            Action::make('familias')->label('Familias')->icon('heroicon-o-rectangle-group')->color('gray')->visible($gestiona)->slideOver()->modalWidth('2xl')
                ->modalHeading('Familias del catálogo')
                ->modalContent(fn () => view('catalogo::familias', ['arbol' => app(FamiliasProductoService::class)->arbol()]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
                // Los botones del panel montan estas encima, sin cerrarlo.
                ->registerModalActions([$this->crmCatalogoCrearFamiliaAction(), $this->crmCatalogoRenombrarFamiliaAction(), $this->crmCatalogoDesactivarFamiliaAction(),
                    $this->crmCatalogoReactivarFamiliaAction(), $this->crmCatalogoBorrarFamiliaAction()]),
            Action::make('carga')->label('Carga masiva de precios')->icon('heroicon-o-arrow-up-tray')->color('gray')->visible($gestiona)->slideOver()
                ->fillForm(fn (): array => ['desde' => Calendario::hoy()])
                ->schema([
                    DatePicker::make('desde')->label('Vigentes desde')->required()->format('Y-m-d'),
                    Textarea::make('filas')->label('Filas')->required()->rows(12)->placeholder("CAM-D4M\t1180.00\t850.00\t28\nCAM-B8M\t1640.00\t1210.00\t26"),
                ])
                ->action(function (array $data): void {
                    $r = app(PreciosCatalogoService::class)->cargarPrecios($data['filas'], CarbonImmutable::parse($data['desde']));
                    $n = Notification::make()->title("{$r['aplicados']} precios cargados.");
                    ($r['errores'] === [] ? $n->success() : $n->warning()->body(implode("\n", array_slice($r['errores'], 0, 8)).(count($r['errores']) > 8 ? "\n…" : '')))->persistent()->send();
                }),
            Action::make('nuevo')->label('Nuevo ítem')->icon('heroicon-o-plus')->visible($gestiona)->slideOver()
                ->schema(FormularioProducto::campos(true))
                ->action(function (array $data, Action $action): void {
                    try {
                        $p = app(PreciosCatalogoService::class)->crear(FormularioProducto::datos($data), filled($data['precio'] ?? null) ? (string) $data['precio'] : null,
                            filled($data['costo'] ?? null) ? (string) $data['costo'] : null, filled($data['margen'] ?? null) ? (string) $data['margen'] : null);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title("Creado {$p->codigo}.")->send();
                    $this->redirect(VerProducto::getUrl(['record' => $p]));
                }),
        ];
    }

    private static function nombreDe(array $arguments): string
    {
        return (string) (FamiliaProducto::query()->whereKey((int) ($arguments['id'] ?? 0))->value('nombre') ?? 'la familia');
    }

    private static function hecho(string $titulo): \Closure
    {
        return fn () => Notification::make()->success()->title($titulo)->send();
    }

    /** «Nueva familia» (`{padre: null}`) o «Crear subfamilia» (`{padre: id}`); sin argumento, pregunta la familia. */
    public function crmCatalogoCrearFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.crear-familia',
            fn (array $arguments): array => array_key_exists('padre', $arguments) ? ['padre_id' => $arguments['padre'] === null ? null : (int) $arguments['padre']] : [],
            fn (FamiliaProducto $f) => Notification::make()->success()->title("Creada «{$f->ruta()}».")->send(),
            controles: ['padre_id' => fn () => Select::make('padre_id')->options(fn (): array => app(FamiliasProductoService::class)->familiasActivas())])
            ->modalHeading(fn (array $arguments): string => ($arguments['padre'] ?? null) === null ? 'Nueva familia' : 'Nueva subfamilia de «'.self::nombreDe(['id' => $arguments['padre']]).'»')
            ->modalWidth('md')->modalSubmitActionLabel('Crear');
    }

    public function crmCatalogoRenombrarFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.renombrar-familia', fn (array $arguments): array => ['familia_id' => (int) ($arguments['id'] ?? 0)], self::hecho('Renombrada.'))
            ->fillForm(fn (array $arguments): array => ['nombre' => self::nombreDe($arguments)])
            ->modalHeading(fn (array $arguments): string => 'Renombrar «'.self::nombreDe($arguments).'»')->modalWidth('md')->modalSubmitActionLabel('Guardar');
    }

    public function crmCatalogoDesactivarFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.desactivar-familia', fn (array $arguments): array => ['familia_id' => (int) ($arguments['id'] ?? 0)], self::hecho('Desactivada.'))
            ->requiresConfirmation()->color('warning')
            ->modalHeading(fn (array $arguments): string => 'Desactivar «'.self::nombreDe($arguments).'»')
            ->modalDescription('Deja de ofrecerse al crear o editar un ítem (y sus subfamilias también). Los ítems que ya la tienen la siguen mostrando.');
    }

    public function crmCatalogoReactivarFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.reactivar-familia', fn (array $arguments): array => ['familia_id' => (int) ($arguments['id'] ?? 0)], self::hecho('Reactivada.'))
            ->requiresConfirmation()->color('success')
            ->modalHeading(fn (array $arguments): string => 'Reactivar «'.self::nombreDe($arguments).'»')
            ->modalDescription('Vuelve a ofrecerse en el formulario de un ítem.');
    }

    public function crmCatalogoBorrarFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.borrar-familia', fn (array $arguments): array => ['familia_id' => (int) ($arguments['id'] ?? 0)], self::hecho('Borrada.'))
            ->requiresConfirmation()->color('danger')
            ->modalHeading(fn (array $arguments): string => 'Borrar «'.self::nombreDe($arguments).'»')
            ->modalDescription('No tiene ningún ítem: se borra del todo.');
    }

    /** Las flechas del panel: sin ventana, la misma acción registrada. */
    public function moverFamilia(int $id, int $sentido): void
    {
        $usuario = Filament::auth()->user();

        try {
            if ($usuario instanceof User) {
                app(EjecutorAcciones::class)->ejecutar('crm.catalogo.mover-familia', ['familia_id' => $id, 'sentido' => $sentido], $usuario);
            }
        } catch (ErrorDeNegocio $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
