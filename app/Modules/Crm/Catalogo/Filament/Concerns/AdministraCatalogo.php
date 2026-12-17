<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament\Concerns;

use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Filament\Pages\LineasDeSolucion;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * MV-229: lo que se administra del catálogo desde Almacén › Productos: el botón «Familias» (todo el árbol Línea › Familia ›
 * Subfamilia en un panel, con crear, renombrar, ordenar, cambiar de línea, desactivar y borrar) y la carga masiva de precios.
 * Antes vivía en la portada del catálogo (MV-172, MV-193, MV-200); las operaciones son las mismas acciones registradas.
 */
trait AdministraCatalogo
{
    public function familiasAction(): Action
    {
        return Action::make('familias')->label('Familias')->icon('heroicon-o-rectangle-group')->color('gray')->size('sm')->slideOver()->modalWidth('3xl')
            ->visible(fn (): bool => Filament::auth()->user()?->can(PreciosCatalogoService::PERMISO_GESTIONAR) ?? false)
            ->modalHeading('Familias y subfamilias')
            ->modalContent(fn () => view('catalogo::familias', ['arbol' => app(FamiliasProductoService::class)->arbol()]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->registerModalActions([$this->crmCatalogoCrearFamiliaAction(), $this->crmCatalogoRenombrarFamiliaAction(), $this->crmCatalogoCambiarLineaFamiliaAction(), $this->crmCatalogoDesactivarFamiliaAction(),
                $this->crmCatalogoReactivarFamiliaAction(), $this->crmCatalogoBorrarFamiliaAction()]);
    }

    public function cargaAction(): Action
    {
        return Action::make('carga')->label('Carga masiva de precios')->icon('heroicon-o-arrow-up-tray')->color('gray')->size('sm')->slideOver()
            ->visible(fn (): bool => Filament::auth()->user()?->can(PreciosCatalogoService::PERMISO_GESTIONAR) ?? false)
            ->fillForm(fn (): array => ['desde' => Calendario::hoy()])
            ->schema([
                DatePicker::make('desde')->label('Vigentes desde')->required()->format('Y-m-d'),
                Textarea::make('filas')->label('Filas')->required()->rows(12)->placeholder("CAM-D4M\t1180.00\t850.00\t28\nCAM-B8M\t1640.00\t1210.00\t26"),
            ])
            ->action(function (array $data): void {
                $r = app(PreciosCatalogoService::class)->cargarPrecios($data['filas'], CarbonImmutable::parse($data['desde']));
                $n = Notification::make()->title("{$r['aplicados']} precios cargados.");
                ($r['errores'] === [] ? $n->success() : $n->warning()->body(implode("\n", array_slice($r['errores'], 0, 8)).(count($r['errores']) > 8 ? "\n…" : '')))->persistent()->send();
            });
    }

    private static function nombreDe(array $arguments): string
    {
        return (string) (FamiliaProducto::query()->whereKey((int) ($arguments['id'] ?? 0))->value('nombre') ?? 'la familia');
    }

    private static function hecho(string $titulo): \Closure
    {
        return fn () => Notification::make()->success()->title($titulo)->send();
    }

    /**
     * «+ Nueva familia» (`{padre: null}`) o «+ Subfamilia» (`{padre: id}`); sin argumento, pregunta la familia.
     * MV-200: la familia nueva pide primero su línea (solo activas); las líneas se crean en Listas, no aquí.
     */
    public function crmCatalogoCrearFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.crear-familia',
            fn (array $arguments): array => array_key_exists('padre', $arguments) ? ['padre_id' => $arguments['padre'] === null ? null : (int) $arguments['padre']] : [],
            fn (FamiliaProducto $f) => Notification::make()->success()->title("Creada «{$f->rutaConLinea()}».")->send(),
            ocultos: fn (array $arguments): array => ($arguments['padre'] ?? null) !== null ? ['linea_solucion_id'] : [],
            controles: ['padre_id' => fn () => Select::make('padre_id')->options(fn (): array => app(FamiliasProductoService::class)->familiasActivas()),
                'linea_solucion_id' => fn () => self::selectorLinea()])
            ->label(fn (array $arguments): string => ($arguments['padre'] ?? null) === null ? '+ Nueva familia' : '+ Subfamilia')
            ->modalHeading(fn (array $arguments): string => ($arguments['padre'] ?? null) === null ? 'Nueva familia' : 'Nueva subfamilia de «'.self::nombreDe(['id' => $arguments['padre']]).'»')
            ->modalWidth('md')->modalSubmitActionLabel('Crear');
    }

    /** MV-200: el selector de línea (solo activas), con el enlace a Listas para quien puede crear líneas. */
    private static function selectorLinea(): Select
    {
        $puede = Filament::auth()->user()?->can('catalogos.editar') ?? false;

        return Select::make('linea_solucion_id')->label('Línea de solución')->required()->searchable()
            ->options(fn (): array => app(LineasSolucionService::class)->opciones())
            ->helperText($puede ? new HtmlString('¿No está la línea? <a href="'.e(LineasDeSolucion::getUrl()).'" target="_blank" class="tq-cat-enlace">Créala en Listas ›</a>') : null);
    }

    /** MV-200: lleva la familia a otra línea; sus subfamilias y sus ítems van con ella. */
    public function crmCatalogoCambiarLineaFamiliaAction(): Action
    {
        return AccionFilament::desde('crm.catalogo.cambiar-linea-familia', fn (array $arguments): array => ['familia_id' => (int) ($arguments['id'] ?? 0)], self::hecho('Cambiada de línea.'),
            controles: ['linea_solucion_id' => fn () => self::selectorLinea()])
            ->modalHeading(fn (array $arguments): string => 'Cambiar de línea «'.self::nombreDe($arguments).'»')
            ->modalDescription('Sus subfamilias y todos sus ítems pasan a la línea nueva. Lo ya cotizado no cambia: cada renglón guardó su línea.')
            ->modalWidth('md')->modalSubmitActionLabel('Cambiar');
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

    /** Las flechas: sin ventana, la misma acción registrada. */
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
