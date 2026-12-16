<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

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
use Livewire\Attributes\Url;

/**
 * Observación 10.1 (lienzo `almacen/Main.dc.html`, MV-108): la portada del Almacén. Chips por almacén (el central y uno
 * por obra, «+ Almacén de obra»), cifras, un botón por movimiento (cada uno abre su ventana al medio) y los ítems con su
 * stock, reservado, disponible, costo promedio, series o kit, y las etiquetas «bajo el mínimo» y «contar este mes».
 *
 * Observación 24.8 (MV-214, lienzo `abastecer-herramientas-ordenes/AlmacenStock.dc.html`): el armazón de las portadas.
 * Filtros a la izquierda (Almacén, Avisos, Línea de solución, Tipo), una franja de resumen, buscador y orden, y la lista con
 * su barra de libre y reservado. «Recibir» y «Despachar a obra» a la vista; lo demás en «Más acciones».
 * Clic en un ítem: su ficha con kardex y series. Nunca hay ingreso sin orden: «Recibir» lleva a las órdenes.
 */
final class PortadaAlmacen extends Page
{
    protected static ?string $slug = 'almacen';

    protected static ?string $title = 'Almacén';

    protected string $view = 'almacen::portada';

    use AccionesDeAlmacen;
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    public const array ORDENES = ['valor' => 'Más valor primero', 'disponible' => 'Menos disponible', 'nombre' => 'Nombre (A–Z)'];

    public const array AVISOS = ['' => 'Todos', 'minimo' => 'Bajo el mínimo', 'contar' => 'Contar este mes', 'danado' => 'Con dañados'];

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasAlmacen::class)->de((string) ($arguments['clave'] ?? ''), (int) $this->almacen);
    }

    #[Url(as: 'a')]
    public ?int $almacen = null;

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
        return Compras::puede(AlmacenService::PERMISO_VER);
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function mount(): void
    {
        $this->almacen ??= app(AlmacenService::class)->central();
    }

    public function elegir(int $id): void
    {
        $this->almacen = $id;
        $this->aviso = '';
        $this->volverAPagina1();
    }

    public function updated(string $campo): void
    {
        if (in_array(strtok($campo, '.'), ['buscar', 'aviso', 'lineas', 'tipos', 'orden'], true)) {
            $this->volverAPagina1();
        }
    }

    public function limpiar(): void
    {
        $this->aviso = $this->buscar = '';
        $this->lineas = $this->tipos = [];
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(AlmacenService::class);
        $p = $s->portada((int) $this->almacen);
        $texto = mb_strtolower(trim($this->buscar));
        // MV-214: también por serie (la que está en este almacén).
        $porSerie = $texto === '' ? [] : DB::table('series')->where('almacen_id', $this->almacen)->whereIn('estado', ['en_almacen', 'danada'])->whereRaw('lower(serie) like ?', ["%{$texto}%"])->pluck('producto_id')->all();
        $pasa = [
            'aviso' => fn (array $i, string $v): bool => match ($v) {
                'minimo' => $i['bajoMinimo'], 'contar' => $i['contarEsteMes'], 'danado' => (float) $i['danado'] > 0, default => true
            },
            'lineas' => fn (array $i): bool => $this->lineas === [] || in_array((string) $i['lineaId'], $this->lineas, true),
            'tipos' => fn (array $i): bool => $this->tipos === [] || (in_array('serie', $this->tipos, true) && $i['conSerie']) || (in_array('kit', $this->tipos, true) && $i['esKit']),
        ];
        $con = fn (string $sin): array => array_values(array_filter($p['items'], fn (array $i): bool => ($texto === '' || str_contains(mb_strtolower("{$i['codigo']} {$i['descripcion']}"), $texto) || in_array($i['id'], $porSerie, true))
            && ($sin === 'aviso' || $pasa['aviso']($i, $this->aviso)) && ($sin === 'lineas' || $pasa['lineas']($i)) && ($sin === 'tipos' || $pasa['tipos']($i))));
        $lista = $con('');
        usort($lista, match ($this->orden) {
            'disponible' => fn (array $a, array $b): int => bccomp($a['disponible'], $b['disponible'], 3),
            'nombre' => fn (array $a, array $b): int => strcoll($a['descripcion'], $b['descripcion']),
            default => fn (array $a, array $b): int => bccomp(bcmul($b['stock'], $b['promedio'], 4), bcmul($a['stock'], $a['promedio'], 4), 4),
        });
        $lineas = [];

        foreach (collect($p['items'])->pluck('linea', 'lineaId')->sort() as $id => $nombre) {
            $lineas[$id] = ['etiqueta' => $nombre, 'cantidad' => count(array_filter($con('lineas'), fn (array $i): bool => $i['lineaId'] === $id))];
        }

        $avisos = array_map(fn (string $v, string $e): array => ['etiqueta' => $e, 'cantidad' => count(array_filter($con('aviso'), fn (array $i): bool => $pasa['aviso']($i, $v)))], array_keys(self::AVISOS), self::AVISOS);
        $almacenes = $s->almacenes();
        $actual = collect($almacenes)->firstWhere('id', (int) $this->almacen);

        return ['cifras' => $p['cifras'], 'pagina' => $this->paginarTarjetas($lista, 20, 'ítems'), 'cuantos' => count($lista), 'almacenes' => $almacenes, 'actual' => $actual,
            'avisos' => array_combine(array_keys(self::AVISOS), $avisos), 'lineas' => $lineas,
            'tipos' => ['serie' => ['etiqueta' => 'Con serie', 'cantidad' => count(array_filter($con('tipos'), fn (array $i): bool => $i['conSerie']))], 'kit' => ['etiqueta' => 'Kits', 'cantidad' => count(array_filter($con('tipos'), fn (array $i): bool => $i['esKit']))]],
            'conFiltros' => $this->aviso !== '' || $this->lineas !== [] || $this->tipos !== [] || $this->buscar !== ''];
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
