<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

use App\Modules\Crm\Catalogo\Filament\Concerns\AccionesDeProducto;
use App\Modules\Crm\Catalogo\Services\FichaProductoService;
use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Filament\Compras;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Observación 10.1 (MV-108): la ficha de un ítem del almacén: su stock en cada almacén, el kardex (fecha, tipo,
 * documento, entrada, salida, saldo y costo promedio), su stock mínimo y máximo, su receta si es kit y sus series.
 */
final class FichaItem extends Page
{
    protected static ?string $slug = 'almacen/item/{producto}';

    protected static ?string $title = 'Producto';

    protected string $view = 'almacen::item';

    use AccionesDeProducto;

    public int $producto;

    #[Url(as: 'a')]
    public ?int $almacen = null;

    public static function canAccess(): bool
    {
        return PortadaAlmacen::canAccess();
    }

    public function mount(int $producto): void
    {
        $this->producto = $producto;
        abort_unless(DB::table('productos')->where('id', $producto)->exists(), 404);
    }

    public function getTitle(): string
    {
        return (string) DB::table('productos')->where('id', $this->producto)->value('descripcion');
    }

    public function getHeading(): string
    {
        return '';
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(AlmacenService::class);
        $p = app(FichaProductoService::class)->de($this->producto);
        $kit = (bool) DB::table('productos')->where('id', $this->producto)->value('es_kit');
        $stock = DB::table('stock as s')->join('almacenes as a', 'a.id', '=', 's.almacen_id')->where('s.producto_id', $this->producto)->orderByRaw("a.tipo <> 'central'")->orderBy('a.id')
            ->get(['a.id', 'a.nombre', 's.cantidad', 's.reservado', 's.danado', 's.costo_promedio', 's.stock_minimo', 's.stock_maximo'])->map(fn (object $r): array => (array) $r)->all();
        $series = DB::table('series as s')->leftJoin('almacenes as a', 'a.id', '=', 's.almacen_id')->leftJoin('proyectos as pr', 'pr.id', '=', 's.proyecto_id')
            ->where('s.producto_id', $this->producto)->orderBy('s.serie')->get(['s.serie', 's.estado', 'a.nombre as almacen', 'pr.codigo as proyecto', 's.instalada_en'])->map(fn (object $r): array => (array) $r)->all();

        return ['p' => $p, 'kit' => $kit, 'stock' => $stock, 'kardex' => $s->kardex($this->producto, $this->almacen), 'series' => $series, 'receta' => $kit ? $s->receta($this->producto) : [],
            'almacenes' => DB::table('almacenes')->orderBy('id')->pluck('nombre', 'id')->all()];
    }

    private function esServicio(): bool
    {
        return (bool) DB::table('productos')->where('id', $this->producto)->value('es_servicio');
    }

    public function limitesAction(): Action
    {
        return Action::make('limites')->label('Stock mínimo y máximo')->icon('heroicon-o-adjustments-horizontal')->color('gray')->modalWidth('lg')
            ->visible(fn (): bool => Compras::puede('almacen.stock-minimo') && ! $this->esServicio())
            ->fillForm(function (): array {
                $a = $this->almacen ?? app(AlmacenService::class)->central();
                $s = DB::table('stock')->where('almacen_id', $a)->where('producto_id', $this->producto)->first(['stock_minimo', 'stock_maximo']);

                return ['almacen' => $a, 'minimo' => $s?->stock_minimo, 'maximo' => $s?->stock_maximo];
            })
            ->schema([
                Select::make('almacen')->label('Almacén')->required()->options(fn (): array => DB::table('almacenes')->orderBy('id')->pluck('nombre', 'id')->all()),
                TextInput::make('minimo')->label('Stock mínimo (vacío: sin mínimo)')->numeric()->minValue(0),
                TextInput::make('maximo')->label('Stock máximo (para la reposición)')->numeric()->minValue(0),
            ])
            ->action(function (array $data): void {
                app(AlmacenService::class)->limites((int) $data['almacen'], $this->producto, $data['minimo'] === null ? null : (string) $data['minimo'], $data['maximo'] === null ? null : (string) $data['maximo']);
                Notification::make()->success()->title('Guardado.')->send();
            });
    }

    public function recetaAction(): Action
    {
        return Action::make('receta')->label('Receta del kit')->icon('heroicon-o-puzzle-piece')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => Compras::puede('almacen.kits') && ! $this->esServicio())
            ->modalDescription('Si tiene componentes, el ítem es un kit: se arma, se pide, se reserva y se despacha como uno solo.')
            ->fillForm(fn (): array => ['componentes' => array_map(fn (array $c): array => ['id' => $c['id'], 'cantidad' => $c['cantidad']], app(AlmacenService::class)->receta($this->producto))])
            ->schema([
                Repeater::make('componentes')->hiddenLabel()->columns(2)->addActionLabel('Agregar componente')->defaultItems(0)->schema([
                    Select::make('id')->label('Componente')->required()->searchable()
                        ->options(fn (): array => DB::table('productos')->where('id', '!=', $this->producto)->where('es_servicio', false)->orderBy('descripcion')->pluck('descripcion', 'id')->all()),
                    TextInput::make('cantidad')->label('Por kit')->required()->numeric()->minValue(0.001),
                ]),
            ])
            ->action(function (array $data): void {
                app(AlmacenService::class)->guardarReceta($this->producto, array_map(fn (array $c): array => ['id' => (int) $c['id'], 'cantidad' => (string) $c['cantidad']], $data['componentes'] ?? []));
                Notification::make()->success()->title('Receta guardada.')->send();
            });
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Productos', url('/almacen')];
    }
}
