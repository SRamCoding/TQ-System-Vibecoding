<?php

declare(strict_types=1);

namespace App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\Pages;

use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\CatalogoResource;
use App\Modules\Crm\Catalogo\Filament\Resources\Catalogo\FormularioProducto;
use App\Modules\Crm\Catalogo\Models\FamiliaProducto;
use App\Modules\Crm\Catalogo\Services\DesgloseCifrasCatalogo;
use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Crm\Catalogo\Services\TableroCatalogo;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Filament\Pages\LineasDeSolucion;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Services\LineasSolucionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 22.1 (MV-193, ficha r1-familias-catalogo): el Catálogo de productos en tarjetas, una por familia de primer
 * nivel, con las cinco cifras arriba (cada una con su «De dónde sale»), los chips Todas · Con avisos · Desactivadas y el
 * buscador de productos y familias. Una tarjeta abre la ventana al centro de su familia: chips de subfamilias, buscador,
 * los ítems por urgencia y, en el pie, «Renombrar familia», «+ Subfamilia», el menú «⋯» y «+ Nuevo ítem en <familia>».
 * Reemplaza la tabla, el filtro «Familia», el filtro «Ver» y el panel «Familias» (MV-172).
 */
final class ListarCatalogo extends Page
{
    use PaginaDeTarjetas; // MV-191: ocho tarjetas por página (cuatro filas de dos).
    use TieneDeDondeSale;

    private const POR_PAGINA = 8;

    protected static string $resource = CatalogoResource::class;

    protected string $view = 'catalogo::portada';

    /** MV-029: el título dice lo mismo que su caja. */
    protected static ?string $title = 'Catálogo de productos';

    /** null = todas; 'avisos'; 'desactivadas'. */
    #[Url]
    public ?string $filtro = null;

    #[Url]
    public string $buscar = '';

    /** MV-200: la línea elegida en el filtro (nula = todas): filtra las tarjetas y las cifras. */
    #[Url]
    public ?int $linea = null;

    /** La ventana abierta: la subfamilia elegida en sus chips y su buscador. */
    public ?int $sub = null;

    public string $buscarEnFamilia = '';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasCatalogo::class)->de((string) ($arguments['clave'] ?? ''), $this->linea);
    }

    public function poner(?string $filtro): void
    {
        $this->volverAPagina1();
        $this->filtro = $this->filtro === $filtro || ! in_array($filtro, ['avisos', 'desactivadas'], true) ? null : $filtro;
    }

    public function ponerLinea(?int $linea): void
    {
        $this->volverAPagina1();
        $this->linea = $linea;
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $t = app(TableroCatalogo::class);
        // MV-200: con una línea elegida, las cifras y las tarjetas son solo de ella.
        $items = TableroCatalogo::deLinea($t->items(), $this->linea);
        $familias = $t->familias($items, $this->linea);
        $vivas = array_values(array_filter($familias, fn (array $f): bool => $f['es_activa']));
        $cuentas = ['todas' => count($vivas), 'avisos' => count(array_filter($vivas, fn (array $f): bool => $f['con_avisos'])), 'desactivadas' => count($familias) - count($vivas)];
        $busqueda = trim($this->buscar) === '' ? null : $t->buscar($this->buscar, $items, $this->linea);
        $lista = match ($this->filtro) {
            'avisos' => array_values(array_filter($vivas, fn (array $f): bool => $f['con_avisos'])),
            'desactivadas' => array_values(array_filter($familias, fn (array $f): bool => ! $f['es_activa'])),
            default => $vivas,
        };
        ['items' => $tarjetas, 'pie' => $pie] = $this->paginarTarjetas($busqueda['familias'] ?? $lista, self::POR_PAGINA, 'familias');

        return ['cifras' => $t->cifras($items), 'cuentas' => $cuentas, 'tarjetas' => $tarjetas, 'pie' => $pie, 'busqueda' => $busqueda,
            'gestiona' => CatalogoResource::puede(PreciosCatalogoService::PERMISO_GESTIONAR),
            'lineas' => collect(app(FamiliasProductoService::class)->arbol())->mapWithKeys(fn (array $f): array => [$f['linea_id'] => $f['linea'].($f['linea_activa'] ? '' : ' (desactivada)')])->all()];
    }

    /** Al presionar una tarjeta: la ventana de su familia, con los chips y el buscador limpios. */
    public function abrirFamilia(int $id): void
    {
        $this->sub = null;
        $this->buscarEnFamilia = '';
        $this->mountAction('familia', ['familia' => $id]);
    }

    public function elegirSub(?int $id): void
    {
        $this->sub = $this->sub === $id ? null : $id;
    }

    /** La ventana al centro de una familia (8.7: fondo desenfocado; MV-182: encabezado y pie opacos). */
    public function familiaAction(): Action
    {
        $datos = fn (array $arguments): ?array => app(TableroCatalogo::class)->familia((int) ($arguments['familia'] ?? -1));

        return Action::make('familia')->modalWidth(Width::FourExtraLarge)
            ->modalHeading(fn (array $arguments): string => $datos($arguments)['nombre'] ?? 'Familia')
            ->modalDescription(function (array $arguments) use ($datos): ?HtmlString {
                if (($f = $datos($arguments)) === null) {
                    return null;
                }
                $n = count($f['subfamilias']);
                // MV-200: arriba, su línea con su ícono.
                $partes = ['<span class="tq-cat-linea">'.app(LineasSolucionService::class)->icono($f['linea_id'] ?: null, 16)->toHtml().' '.e($f['linea']).($f['linea_activa'] ? '' : ' (desactivada)').'</span>',
                    e($n === 1 ? '1 subfamilia' : "{$n} subfamilias"), e($f['activos'].($f['activos'] === 1 ? ' ítem activo' : ' ítems activos'))];
                foreach ($f['textos'] as $a) {
                    $partes[] = '<span class="tq-cat-'.$a['tono'].'">'.e($a['texto']).'</span>';
                }
                if (! $f['es_activa']) {
                    $partes[] = 'desactivada';
                }

                return new HtmlString(implode(' · ', $partes));
            })
            ->modalContent(fn (array $arguments) => ($f = $datos($arguments)) === null ? new HtmlString('<p>Esa familia ya no está.</p>') : view('catalogo::ventana', ['f' => $f]))
            ->modalSubmitAction(false)->modalCancelAction(false)
            ->extraModalWindowAttributes(['class' => 'tq-cat-ventana'])
            // Los botones del pie montan estas encima, sin cerrar la ventana.
            ->registerModalActions([$this->nuevoAction(), $this->subfamiliasAction(), $this->crmCatalogoCrearFamiliaAction(), $this->crmCatalogoRenombrarFamiliaAction(), $this->crmCatalogoCambiarLineaFamiliaAction(),
                $this->crmCatalogoDesactivarFamiliaAction(), $this->crmCatalogoReactivarFamiliaAction(), $this->crmCatalogoBorrarFamiliaAction()])
            ->extraModalFooterActions(function (array $arguments): array {
                $id = (int) ($arguments['familia'] ?? 0);
                $f = $id === 0 ? null : FamiliaProducto::query()->find($id);
                $gestiona = CatalogoResource::puede(PreciosCatalogoService::PERMISO_GESTIONAR);
                $abrir = fn (string $accion, array $args): string => '$wire.mountAction('.Js::from($accion).', '.Js::from($args).')';

                if ($f === null || ! $gestiona) {
                    return [];
                }

                $tieneItems = app(FamiliasProductoService::class)->arbol();
                $nodo = collect($tieneItems)->firstWhere('id', $f->id);
                $borrable = $nodo !== null && $nodo['items'] === 0 && $nodo['hijas'] === [];

                return [
                    Action::make('renombrarAqui')->label('Renombrar familia')->color('gray')->alpineClickHandler($abrir('crmCatalogoRenombrarFamilia', ['id' => $f->id])),
                    Action::make('subfamiliaAqui')->label('+ Subfamilia')->color('gray')->disabled(! $f->es_activa)->alpineClickHandler($abrir('crmCatalogoCrearFamilia', ['padre' => $f->id])),
                    ActionGroup::make([
                        Action::make('subfamiliasAqui')->label('Ordenar, desactivar o borrar subfamilias')->icon('heroicon-m-bars-3')->alpineClickHandler($abrir('subfamilias', ['familia' => $f->id])),
                        Action::make('lineaAqui')->label('Cambiar de línea')->icon('heroicon-m-arrows-right-left')->alpineClickHandler($abrir('crmCatalogoCambiarLineaFamilia', ['id' => $f->id])),
                        Action::make('subirAqui')->label('Subir la familia en la portada')->icon('heroicon-m-arrow-up')->alpineClickHandler('$wire.moverFamilia('.$f->id.', -1)'),
                        Action::make('bajarAqui')->label('Bajar la familia en la portada')->icon('heroicon-m-arrow-down')->alpineClickHandler('$wire.moverFamilia('.$f->id.', 1)'),
                        $f->es_activa
                            ? Action::make('desactivarAqui')->label('Desactivar familia')->icon('heroicon-m-pause-circle')->color('warning')->alpineClickHandler($abrir('crmCatalogoDesactivarFamilia', ['id' => $f->id]))
                            : Action::make('reactivarAqui')->label('Reactivar familia')->icon('heroicon-m-play-circle')->color('success')->alpineClickHandler($abrir('crmCatalogoReactivarFamilia', ['id' => $f->id])),
                        Action::make('borrarAqui')->label('Borrar familia')->icon('heroicon-m-trash')->color('danger')->visible($borrable)->alpineClickHandler($abrir('crmCatalogoBorrarFamilia', ['id' => $f->id])),
                    ])->label('Más')->icon('heroicon-m-ellipsis-horizontal')->color('gray')->button()->hiddenLabel()->tooltip('Más de la familia'),
                    Action::make('nuevoAqui')->label('+ Nuevo ítem en '.$f->nombre)->disabled(! $f->es_activa)
                        ->extraAttributes(['class' => 'tq-cat-pie-derecha'])
                        ->alpineClickHandler('$wire.mountAction(\'nuevo\', { familia: '.$f->id.', sub: $wire.sub })'),
                ];
            });
    }

    /** El «⋯ › Ordenar, desactivar o borrar subfamilias»: el árbol de esa familia con sus botones (lo que hacía el panel «Familias»). */
    public function subfamiliasAction(): Action
    {
        return Action::make('subfamilias')->slideOver()->modalWidth('2xl')
            ->modalHeading(fn (array $arguments): string => 'Subfamilias de «'.self::nombreDe(['id' => $arguments['familia'] ?? 0]).'»')
            ->modalContent(fn (array $arguments) => view('catalogo::familias', ['arbol' => array_values(array_filter(app(FamiliasProductoService::class)->arbol(), fn (array $f): bool => $f['id'] === (int) ($arguments['familia'] ?? 0)))]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->registerModalActions([$this->crmCatalogoCrearFamiliaAction(), $this->crmCatalogoRenombrarFamiliaAction(), $this->crmCatalogoDesactivarFamiliaAction(),
                $this->crmCatalogoReactivarFamiliaAction(), $this->crmCatalogoBorrarFamiliaAction()]);
    }

    public function cargaAction(): Action
    {
        return Action::make('carga')->label('Carga masiva de precios')->color('gray')->slideOver()
            ->visible(fn (): bool => CatalogoResource::puede(PreciosCatalogoService::PERMISO_GESTIONAR))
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

    /** «+ Nuevo ítem»; desde la ventana de una familia (`{familia, sub}`), con la familia ya elegida. */
    public function nuevoAction(): Action
    {
        return Action::make('nuevo')->label('+ Nuevo ítem')->slideOver()
            ->visible(fn (): bool => CatalogoResource::puede(PreciosCatalogoService::PERMISO_GESTIONAR))
            ->modalHeading(fn (array $arguments): string => isset($arguments['familia']) ? 'Nuevo ítem en '.self::nombreDe(['id' => $arguments['familia']]) : 'Nuevo ítem')
            ->schema(fn (array $arguments): array => FormularioProducto::campos(true, isset($arguments['familia']) ? (int) $arguments['familia'] : null))
            ->fillForm(function (array $arguments): array {
                $familia = isset($arguments['familia']) ? (int) $arguments['familia'] : null;
                $opciones = $familia === null ? [] : app(FamiliasProductoService::class)->opcionesFormulario(null, $familia);
                $sub = isset($arguments['sub']) && is_numeric($arguments['sub']) ? (int) $arguments['sub'] : null;

                return ['familia_producto_id' => $sub !== null && isset($opciones[$sub]) ? $sub : (count($opciones) === 1 ? array_key_first($opciones) : null)];
            })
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
                'linea_solucion_id' => fn () => self::selectorLinea()->default($this->linea)])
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
