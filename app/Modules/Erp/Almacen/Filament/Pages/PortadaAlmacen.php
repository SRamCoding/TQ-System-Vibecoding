<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

use App\Modules\Crm\Catalogo\Filament\Concerns\AdministraCatalogo;
use App\Modules\Crm\Catalogo\Filament\NuevoProducto;
use App\Modules\Crm\Catalogo\Services\FamiliasProductoService;
use App\Modules\Crm\Catalogo\Services\PreciosCatalogoService;
use App\Modules\Crm\Catalogo\Services\TableroCatalogo;
use App\Modules\Erp\Almacen\Filament\Concerns\AccionesDeAlmacen;
use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Almacen\Services\DesgloseCifrasAlmacen;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Almacén › Productos (observación 25.8, MV-229): la única lista de productos del sistema, con stock o sin él, y los
 * servicios. El armazón de MV-214: filtros a la izquierda (Almacén con «Todos», Existencias, Avisos, Línea de solución,
 * Familia, Tipo), franja de resumen, buscador y orden, y una fila por producto con su barra de libre y reservado. Suma lo
 * que tenía el catálogo (MV-193, MV-200): precio de venta, avisos de precio y de código del Estado, «Familias» y la carga de
 * precios. «+ Nuevo producto» junto a «Recibir». Quien solo ve el catálogo entra igual, sin los botones de mover stock.
 * Clic en un producto: su ficha única. Nunca hay ingreso sin orden: «Recibir» lleva a las órdenes.
 */
final class PortadaAlmacen extends Page
{
    protected static ?string $slug = 'almacen';

    protected static ?string $title = 'Almacén';

    protected string $view = 'almacen::portada';

    use AccionesDeAlmacen;
    use AdministraCatalogo;
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    public const array ORDENES = ['valor' => 'Más valor primero', 'disponible' => 'Menos disponible', 'nombre' => 'Nombre (A–Z)'];

    public const array AVISOS = ['' => 'Todos', 'minimo' => 'Bajo el mínimo', 'contar' => 'Contar este mes', 'danado' => 'Con dañados',
        'sin_precio' => 'Sin precio', 'viejo' => 'Precio de más de 90 días', 'sin_cubso' => 'Sin código del Estado', 'descontinuado' => 'Descontinuados'];

    public const array EXISTENCIAS = ['' => 'Todos', 'con' => 'Con stock', 'sin' => 'Sin stock', 'servicios' => 'Servicios'];

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasAlmacen::class)->de((string) ($arguments['clave'] ?? ''), $this->almacen);
    }

    /** null = todos los almacenes. */
    #[Url(as: 'a')]
    public ?int $almacen = null;

    #[Url(except: '')]
    public string $existencias = '';

    /** Una familia (con sus subfamilias) o una subfamilia. */
    #[Url(except: '')]
    public string $familia = '';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    #[Url(except: '')]
    public string $aviso = '';

    /** @var list<string> */
    #[Url]
    public array $lineas = [];

    /** @var list<string> serie | kit */
    #[Url]
    public array $tipos = [];

    #[Url(except: 'valor')]
    public string $orden = 'valor';

    public static function canAccess(): bool
    {
        return Compras::puede(AlmacenService::PERMISO_VER) || Compras::puede(PreciosCatalogoService::PERMISO_VER);
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    /** Un almacén muestra lo que tiene; «Todos», todos los productos. Existencias se puede cambiar después. */
    public function elegir(?int $id): void
    {
        $this->almacen = $id;
        $this->existencias = $id === null ? '' : 'con';
        $this->aviso = '';
        $this->volverAPagina1();
    }

    public function updated(string $campo): void
    {
        if (in_array(strtok($campo, '.'), ['buscar', 'aviso', 'existencias', 'familia', 'lineas', 'tipos', 'orden'], true)) {
            $this->volverAPagina1();
        }
    }

    public function limpiar(): void
    {
        $this->aviso = $this->buscar = $this->familia = '';
        $this->existencias = $this->almacen === null ? '' : 'con';
        $this->lineas = $this->tipos = [];
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(AlmacenService::class);
        $p = $s->portada($this->almacen);
        $hay = array_column($p['items'], null, 'id');
        $cero = ['stock' => '0', 'reservado' => '0', 'danado' => '0', 'disponible' => '0', 'promedio' => '0', 'valor' => '0', 'minimo' => null, 'bajoMinimo' => false, 'contarEsteMes' => false, 'componentes' => 0];
        $conStock = fn (array $i): bool => bccomp($i['stock'], '0', 3) > 0;
        // Un descontinuado sale solo si todavía hay stock, o con su aviso.
        $todos = array_map(fn (array $i): array => [...$i, ...array_intersect_key($hay[$i['id']] ?? [], $cero) + $cero], app(TableroCatalogo::class)->items());
        $vivo = fn (array $i): bool => $i['es_activo'] || $conStock($i);
        $texto = Str::lower(Str::ascii(trim($this->buscar)));
        // MV-214: también por serie (la que está en el almacén elegido, o en cualquiera).
        $porSerie = $texto === '' ? [] : DB::table('series')->when($this->almacen !== null, fn ($q) => $q->where('almacen_id', $this->almacen))->whereIn('estado', ['en_almacen', 'danada'])->whereRaw('lower(serie) like ?', ["%{$texto}%"])->pluck('producto_id')->all();
        $aviso = fn (array $i, string $v): bool => match ($v) {
            'descontinuado' => ! $i['es_activo'], 'minimo' => $i['bajoMinimo'], 'contar' => $i['contarEsteMes'], 'danado' => (float) $i['danado'] > 0,
            'sin_precio', 'viejo', 'sin_cubso' => $i['es_activo'] && $i[$v], default => $vivo($i)
        };
        $existencia = fn (array $i, string $v): bool => match ($v) {
            'con' => $conStock($i), 'sin' => ! $i['es_servicio'] && ! $conStock($i), 'servicios' => $i['es_servicio'], default => true
        };
        $familia = fn (array $i): bool => $this->familia === '' || in_array((int) $this->familia, [$i['familia_id'], $i['raiz_id']], true);
        $con = fn (string $sin): array => array_values(array_filter($todos, fn (array $i): bool => ($sin === 'aviso' || $aviso($i, $this->aviso)) && ($sin === 'existencias' || $existencia($i, $this->existencias))
            && ($sin === 'familia' || $familia($i)) && ($sin === 'lineas' || $this->lineas === [] || in_array((string) $i['linea_id'], $this->lineas, true))
            && ($sin === 'tipos' || $this->tipos === [] || (in_array('serie', $this->tipos, true) && $i['con_serie']) || (in_array('kit', $this->tipos, true) && $i['es_kit']))
            && ($texto === '' || str_contains(Str::lower(Str::ascii("{$i['codigo']} {$i['descripcion']} {$i['marca']} {$i['ruta']}")), $texto) || in_array($i['id'], $porSerie, true))));
        $lista = $con('');
        usort($lista, match ($this->orden) {
            'disponible' => fn (array $a, array $b): int => [$a['es_servicio'], (float) $a['disponible'], $a['descripcion']] <=> [$b['es_servicio'], (float) $b['disponible'], $b['descripcion']],
            'nombre' => fn (array $a, array $b): int => strcoll($a['descripcion'], $b['descripcion']),
            default => fn (array $a, array $b): int => [(float) $b['valor'], $a['es_servicio'], $a['descripcion']] <=> [(float) $a['valor'], $b['es_servicio'], $b['descripcion']],
        });
        $cuenta = fn (string $sin, callable $cual): int => count(array_filter($con($sin), $cual));
        $lineas = [];

        foreach (collect($todos)->pluck('linea', 'linea_id')->sort() as $id => $nombre) {
            $lineas[$id] = ['etiqueta' => $nombre, 'cantidad' => $cuenta('lineas', fn (array $i): bool => $i['linea_id'] === $id)];
        }

        $familias = [];

        // Las familias de las líneas elegidas (o todas), cada una con sus subfamilias debajo.
        foreach (app(FamiliasProductoService::class)->arbol() as $f) {
            if ($this->lineas !== [] && ! in_array((string) $f['linea_id'], $this->lineas, true) && $this->familia !== (string) $f['id'] && ! in_array((int) $this->familia, array_column($f['hijas'], 'id'), true)) {
                continue;
            }

            foreach ([$f, ...$f['hijas']] as $x) {
                $familias[$f['linea']][$x['id']] = ($x['id'] === $f['id'] ? '' : '— ').$x['nombre'].' ('.$cuenta('familia', fn (array $i): bool => in_array($x['id'], [$i['familia_id'], $i['raiz_id']], true)).')';
            }
        }

        $almacenes = $s->almacenes();
        $por = fn (array $opciones, string $sin, callable $pasa): array => collect($opciones)->map(fn (string $e, string $v): array => ['etiqueta' => $e, 'cantidad' => $cuenta($sin, fn (array $i): bool => $pasa($i, $v))])->all();

        return ['cifras' => $p['cifras'], 'pagina' => $this->paginarFilas($lista, 'productos'), 'cuantos' => count($lista), 'almacenes' => $almacenes, 'actual' => collect($almacenes)->firstWhere('id', $this->almacen),
            'total' => $s->cuantosProductos(), 'valorTotal' => array_reduce($almacenes, fn (string $t, array $a): string => bcadd($t, $a['valor'], 2), '0'),
            'avisos' => $por(self::AVISOS, 'aviso', $aviso), 'existencias' => $por(self::EXISTENCIAS, 'existencias', $existencia), 'lineas' => $lineas, 'familias' => $familias,
            'tipos' => ['serie' => ['etiqueta' => 'Con serie', 'cantidad' => $cuenta('tipos', fn (array $i): bool => $i['con_serie'])], 'kit' => ['etiqueta' => 'Kits', 'cantidad' => $cuenta('tipos', fn (array $i): bool => $i['es_kit'])]],
            'conFiltros' => $this->aviso !== '' || $this->existencias !== ($this->almacen === null ? '' : 'con') || $this->familia !== '' || $this->lineas !== [] || $this->tipos !== [] || $this->buscar !== ''];
    }

    /** MV-230: «+ Nuevo producto», el formulario corto; al crearlo (o al reconocer el parecido) se abre su ficha para completarla. */
    public function nuevoProductoAction(): Action
    {
        return Action::make('nuevoProducto')->label('+ Nuevo producto')->modalHeading('Nuevo producto')->modalWidth('lg')->modalSubmitActionLabel('Listo')
            ->visible(fn (): bool => NuevoProducto::puede())
            ->schema(fn (): array => NuevoProducto::campos())
            ->action(function (array $data): void {
                $id = NuevoProducto::guardar($data);
                Notification::make()->success()->title(str_starts_with((string) ($data['parecido'] ?? ''), 'p') ? 'Ya existía: esta es su ficha.' : 'Producto creado: completa su ficha.')->send();
                $this->redirect(FichaItem::getUrl(['producto' => $id]), navigate: true);
            });
    }

    /** «+ Almacén de obra» para un proyecto en ejecución. */
    public function nuevoAlmacenAction(): Action
    {
        return Action::make('nuevoAlmacen')->label('+ Almacén de obra')->link()->modalWidth('lg')
            ->visible(fn (): bool => self::puede('almacen.crear-almacen'))
            ->schema([
                Select::make('proyecto')->label('Proyecto en ejecución')->required()->searchable()
                    ->options(fn (): array => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('e.codigo', 'en_ejecucion')
                        ->whereNotExists(fn ($q) => $q->from('almacenes as a')->whereColumn('a.proyecto_id', 'p.id'))->orderBy('p.codigo')
                        ->get(['p.id', 'p.codigo', 'p.nombre'])->mapWithKeys(fn (object $p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all()),
            ])
            ->action(function (array $data): void {
                $this->almacen = app(AlmacenService::class)->crearAlmacenObra((int) $data['proyecto']);
                Notification::make()->success()->title('Almacén de obra creado.')->send();
            });
    }
}
