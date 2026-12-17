<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages;

use App\Modules\Crm\Catalogo\Filament\NuevoProducto;
use App\Modules\Crm\Catalogo\Services\CatalogoService;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\RequerimientoResource;
use App\Modules\Erp\Compras\Models\TipoCompra;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\SugerenciasService;
use App\Modules\Erp\Compras\Services\TableroAbastecerService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * MVP rápido (t3-compras): la lista, con «Nuevo requerimiento» desde un proyecto.
 *
 * Observación 23.7 (MV-206, lienzo `abastecer-herramientas-ordenes/Requerimientos.dc.html`): «qué pidió la obra y cuánto
 * falta». Filtros a la izquierda (Proyecto con «Gasto directo», estado, avance, proveedor, avisos); al centro cada
 * requerimiento como una carpeta con sus órdenes en chips (verlas juntas, no fusionarlas) y el resumen por producto
 * sumando todas ellas: pedido, ordenado, recibido, falta, la barra y los avisos de cada línea.
 */
final class ListarRequerimientos extends ListRecords
{
    use FilaDeArranque;
    use PaginaDeTarjetas;

    protected static string $resource = RequerimientoResource::class;

    protected string $view = 'compras::abastecer.requerimientos';

    #[Url(except: 'todos')]
    public string $proyecto = 'todos';

    /** @var list<string> */
    #[Url]
    public array $estados = TableroAbastecerService::ESTADOS_REQ_POR_DEFECTO;

    /** @var list<string> */
    #[Url]
    public array $avance = [];

    #[Url(except: '')]
    public string $proveedor = '';

    /** @var list<string> */
    #[Url]
    public array $avisos = [];

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    /** MV-213: los materiales sugeridos que la persona desmarcó. @var list<string> */
    public array $fuera = [];

    public function getTitle(): string
    {
        return 'Requerimientos';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function elegirProyecto(string $clave): void
    {
        $this->proyecto = $clave;
        $this->fuera = [];
        $this->volverAPagina1();
    }

    public function limpiar(): void
    {
        $this->proyecto = 'todos';
        $this->estados = TableroAbastecerService::ESTADOS_REQ_POR_DEFECTO;
        $this->avance = $this->avisos = [];
        $this->proveedor = $this->buscar = '';
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(TableroAbastecerService::class);
        $todos = $s->requerimientos($this->proyecto);
        $f = ['proyecto' => $this->proyecto, 'estados' => array_values($this->estados), 'avance' => array_values($this->avance), 'proveedor' => $this->proveedor === '' ? null : (int) $this->proveedor,
            'avisos' => array_values($this->avisos), 'anio' => null];
        $lista = $s->filtrarRequerimientos($todos, $f, $this->buscar);
        ['items' => $pagina, 'pie' => $pie] = $this->paginarTarjetas($lista, 'requerimientos');
        $op = $s->opcionesRequerimientos($todos, $f, $this->buscar);
        // MV-213: el proyecto con materiales por pedir también sale en el filtro, aunque todavía no tenga requerimientos.
        $op['proyectos'] = $this->conSugerencias($op['proyectos']);
        $elegido = collect($op['proyectos'])->firstWhere('clave', $this->proyecto);

        return ['lista' => $pagina, 'pie' => $pie, 'op' => $op, 'cuantos' => count($lista),
            'titulo' => match ($this->proyecto) {
                'todos' => 'Todos los proyectos', 'directo' => 'Gasto directo', default => $elegido === null ? 'Proyecto' : $elegido['codigo'].' · '.$elegido['nombre']
            },
            'porOrdenar' => array_sum(array_map(fn (array $x): int => $x['r']->estado === 'aprobado' ? $x['porOrdenar'] : 0, $lista)),
            'conFiltros' => $this->proyecto !== 'todos' || $this->estados !== TableroAbastecerService::ESTADOS_REQ_POR_DEFECTO || $this->avance !== [] || $this->proveedor !== '' || $this->avisos !== [] || $this->buscar !== ''];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('nuevo')->label('Nuevo requerimiento')->icon('heroicon-o-plus')->slideOver()->modalWidth('5xl')->modalSubmitActionLabel('Guardar en borrador')
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_REQUERIR))
                // Observación 24.6 (MV-212): el proyecto va en cada línea; arriba, el que toman «por defecto».
                ->fillForm(fn (array $arguments): array => $this->sugeridoPara($arguments) ?? ['proyecto_id' => is_numeric($this->proyecto) && isset($this->proyectosActivos()[(int) $this->proyecto]) ? (int) $this->proyecto : null,
                    'lineas' => [$this->lineaNueva(is_numeric($this->proyecto) && isset($this->proyectosActivos()[(int) $this->proyecto]) ? (int) $this->proyecto : null)]])
                ->schema($this->formularioNuevo())
                ->action(function (array $data, array $arguments, Action $action): void {
                    try {
                        /** @var User $u */
                        $u = auth()->user();
                        $req = app(ComprasService::class)->crearRequerimiento(filled($data['proyecto_id'] ?? null) ? (int) $data['proyecto_id'] : null, $data['descripcion'], filled($data['necesidad'] ?? null) ? CarbonImmutable::parse($data['necesidad']) : null,
                            array_map(fn (array $l): array => [...$l, 'proyecto_id' => filled($l['proyecto_id'] ?? null) ? (int) $l['proyecto_id'] : null,
                                'centro_costo_id' => filled($l['centro_costo_id'] ?? null) ? (int) $l['centro_costo_id'] : null, 'cantidad' => (string) $l['cantidad'], 'precio_estimado' => filled($l['precio_estimado'] ?? null) ? (string) $l['precio_estimado'] : null,
                                'partida_control_id' => filled($l['partida_control_id'] ?? null) ? (int) $l['partida_control_id'] : null, 'producto_id' => filled($l['producto_id'] ?? null) ? (int) $l['producto_id'] : null], array_values($data['lineas'])), $u, $arguments === [] ? null : 'plan');
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    $this->redirect(VerRequerimiento::getUrl(['record' => $req]));
                }),
        ];
    }

    /** MV-213: lo que el sistema sugiere pedir en el proyecto elegido, o null si no hay nada o dijo «Ahora no». */
    public function sugerido(): ?array
    {
        if (! is_numeric($this->proyecto) || ! isset($this->proyectosActivos()[(int) $this->proyecto])) {
            return null;
        }

        /** @var User $u */
        $u = auth()->user();
        $s = app(SugerenciasService::class);
        $filas = $s->de((int) $this->proyecto, app(AbastecerService::class));

        if ($filas === [] || $s->oculta((int) $this->proyecto, $u, $filas)) {
            return null;
        }

        $comprar = array_filter($filas, fn (array $f): bool => ! $f['deAlmacen']);

        return ['filas' => $filas, 'comprar' => count($comprar), 'elegidos' => count(array_filter($comprar, fn (array $f): bool => ! in_array($f['clave'], $this->fuera, true))),
            'puede' => Compras::puede(ComprasService::PERMISO_REQUERIR)];
    }

    /** @param  list<array<string, mixed>>  $proyectos */
    private function conSugerencias(array $proyectos): array
    {
        $porClave = collect($proyectos)->keyBy('clave');
        $s = app(SugerenciasService::class);

        foreach (array_keys($this->proyectosActivos()) as $id) {
            $n = count(array_filter($s->de($id, app(AbastecerService::class)), fn (array $f): bool => ! $f['deAlmacen']));

            if ($n > 0 || ((string) $id === $this->proyecto && ! $porClave->has((string) $id))) {
                $p = DB::table('proyectos')->where('id', $id)->first(['codigo', 'nombre']);
                $porClave->put((string) $id, ($porClave->get((string) $id) ?? ['clave' => (string) $id, 'codigo' => $p->codigo, 'nombre' => $p->nombre, 'cantidad' => 0]) + ['porPedir' => $n]);
            }
        }

        // «Todos» arriba, «Gasto directo» al final y los proyectos del más nuevo al más viejo, como siempre.
        return $porClave->pipe(fn ($c) => $c->where('clave', 'todos')->concat($c->whereNotIn('clave', ['todos', 'directo'])->sortByDesc('codigo'))->concat($c->where('clave', 'directo')))->values()->all();
    }

    public function alternar(string $clave): void
    {
        $this->fuera = in_array($clave, $this->fuera, true) ? array_values(array_diff($this->fuera, [$clave])) : [...$this->fuera, $clave];
    }

    public function ahoraNo(): void
    {
        /** @var User $u */
        $u = auth()->user();
        $s = app(SugerenciasService::class);
        $s->ahoraNo((int) $this->proyecto, $u, $s->de((int) $this->proyecto, app(AbastecerService::class)));
        Notification::make()->success()->title('Listo: vuelve la próxima semana, o antes si cambia algo.')->send();
    }

    /** MV-213: «Crear requerimiento con estos» y «Despachar» abren el formulario con las líneas ya puestas. */
    private function sugeridoPara(array $arguments): ?array
    {
        $sugerido = $arguments === [] ? null : $this->sugerido();

        if ($sugerido === null) {
            return null;
        }

        $filas = array_values(array_filter($sugerido['filas'], fn (array $f): bool => isset($arguments['despachar']) ? $f['clave'] === $arguments['despachar']
            : ! $f['deAlmacen'] && ! in_array($f['clave'], $this->fuera, true)));

        return $filas === [] ? null : app(SugerenciasService::class)->formulario((int) $this->proyecto, $filas);
    }

    /** @return array<int, string> los proyectos vivos, para pedir */
    private function proyectosActivos(): array
    {
        return DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_preparacion', 'en_ejecucion'])
            ->orderBy('p.codigo')->selectRaw("p.id, p.codigo || ' · ' || p.nombre AS t")->pluck('t', 'p.id')->all();
    }

    /** @return array<string, mixed> una línea en blanco del formulario, con el proyecto por defecto */
    private function lineaNueva(?int $proyecto): array
    {
        return ['proyecto_id' => $proyecto, 'tipo' => $proyecto === null ? 'bien_empresa' : 'bien_proyecto', 'producto_id' => null, 'descripcion' => null, 'unidad_medida_id' => null,
            'cantidad' => null, 'partida_control_id' => null, 'centro_costo_id' => null, 'precio_estimado' => null];
    }

    /** Pasa una línea a otro proyecto: su partida ya no vale, y el tipo de compra acompaña (bien de proyecto o de empresa). */
    private static function cambiarProyecto(array $linea, mixed $proyecto): array
    {
        $tipo = $linea['tipo'] ?? null;

        return ['proyecto_id' => $proyecto, 'partida_control_id' => null, 'centro_costo_id' => null,
            'tipo' => filled($proyecto) ? ($tipo === 'bien_empresa' ? 'bien_proyecto' : $tipo) : ($tipo === 'bien_proyecto' ? 'bien_empresa' : $tipo)] + $linea;
    }

    /** @return list<mixed> */
    private function formularioNuevo(): array
    {
        return [
            Grid::make(4)->schema([
                Select::make('proyecto_id')->label('Proyecto por defecto')->placeholder('Ninguno: gasto directo')->live()->searchable()->columnSpan(3)
                    ->options(fn (): array => $this->proyectosActivos())->helperText('Lo toma cada línea; en la línea se puede cambiar a otro proyecto.')
                    ->afterStateUpdated(fn ($state, $old, Get $get, Set $set) => $set('lineas', array_map(
                        fn (array $l): array => (string) ($l['proyecto_id'] ?? '') === (string) ($old ?? '') ? self::cambiarProyecto($l, $state) : $l, $get('lineas') ?? []))),
                DatePicker::make('necesidad')->label('Se necesita el'),
                TextInput::make('descripcion')->label('Para qué')->required()->maxLength(200)->placeholder('Instalación de postes')->columnSpanFull(),
            ]),
            Repeater::make('lineas')->label('Líneas')->required()->minItems(1)->columns(12)->addActionLabel('Agregar línea')->schema([
                Select::make('proyecto_id')->label('Proyecto')->placeholder('Sin proyecto: gasto directo')->live()->searchable()->columnSpan(6)
                    ->options(fn (): array => $this->proyectosActivos())->default(fn (Get $get) => $get('../../proyecto_id'))
                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                        foreach (self::cambiarProyecto(['tipo' => $get('tipo')], $state) as $campo => $valor) {
                            $campo === 'proyecto_id' ?: $set($campo, $valor);
                        }
                    }),
                Select::make('partida_control_id')->label('Imputación: partida de su proyecto')->columnSpan(6)->visible(fn (Get $get): bool => filled($get('proyecto_id')))
                    ->options(fn (Get $get): array => Compras::partidasDe(is_numeric($get('proyecto_id')) ? (int) $get('proyecto_id') : null)),
                Select::make('centro_costo_id')->label('Imputación: centro de costo')->columnSpan(6)->visible(fn (Get $get): bool => blank($get('proyecto_id')))
                    ->options(fn (): array => DB::table('centros_costo')->orderBy('nombre')->pluck('nombre', 'id')->all()),
                NuevoProducto::en(Select::make('producto_id')->label('Producto')->searchable()->live()->columnSpan(5)
                    ->getOptionLabelUsing(fn ($value): ?string => is_numeric($value) ? DB::table('productos')->where('id', $value)->selectRaw("codigo || ' · ' || descripcion AS t")->value('t') : null)
                    ->getSearchResultsUsing(fn (string $search): array => collect(app(CatalogoService::class)->buscar($search))->mapWithKeys(fn ($p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all())
                    ->afterStateUpdated(function ($state, Set $set): void {
                        if (is_numeric($state)) {
                            $p = app(CatalogoService::class)->resumen((int) $state);
                            $set('descripcion', $p->nombre);
                            $set('unidad_medida_id', $p->unidadMedidaId);
                        }
                    })),
                TextInput::make('descripcion')->label('Descripción')->required()->maxLength(250)->columnSpan(7),
                Select::make('tipo')->label('Tipo de compra')->required()->columnSpan(4)->options(fn (): array => TipoCompra::query()->where('es_activo', true)->orderBy('orden')->pluck('nombre', 'codigo')->all())
                    ->default(fn (Get $get): string => filled($get('../../proyecto_id')) ? 'bien_proyecto' : 'bien_empresa'),
                TextInput::make('cantidad')->label('Cantidad')->numeric()->required()->minValue(0.001)->columnSpan(2),
                Select::make('unidad_medida_id')->label('Und')->required()->columnSpan(2)->options(fn (): array => DB::table('unidades_medida')->orderBy('codigo')->pluck('codigo', 'id')->all()),
                TextInput::make('precio_estimado')->label('Precio estimado')->numeric()->columnSpan(4)->helperText('Vacío: el costo del catálogo.'),
            ]),
        ];
    }
}
