<?php

declare(strict_types=1);

namespace App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\Pages;

use App\Modules\Erp\Proyectos\Estados\DefinicionProyecto;
use App\Modules\Erp\Proyectos\Filament\Portada\DibujoProyecto;
use App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\ProyectoResource;
use App\Modules\Erp\Proyectos\Filament\SelectoresProyecto;
use App\Modules\Erp\Proyectos\Models\Proyecto;
use App\Modules\Erp\Proyectos\Services\FiltrosPortada;
use App\Modules\Erp\Proyectos\Services\FotoProyectoService;
use App\Modules\Erp\Proyectos\Services\PortadaProyectos;
use App\Modules\Erp\Proyectos\Services\ResumenProyecto;
use App\Modules\Erp\Proyectos\Tablero\TarjetaPlazo;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Paginacion;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Pagination\Paginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * La portada de Proyectos (plan 2.61, D4; prototipo aprobado `docs/diseno/fuentes/prototipos/proyectos-portada-ficha.html`):
 * tarjetas con la foto (o el dibujo genérico, D12), estado, código, nombre, cliente, la barra del plazo, el semáforo de
 * costo para quien ve costos, el jefe y los días que faltan. A la izquierda, los filtros con la cantidad de cada opción
 * (Salud, Estado, Jefe de proyecto y «Solo los míos»); arriba, el buscador y el orden. Todo se filtra en la base
 * (`PortadaProyectos`). Reemplaza la portada de pestañas de la 2.10; `?aviso=jefe-inactivo` sigue abriendo ese filtro.
 */
final class ListarProyectos extends Page
{
    use FilaDeArranque;
    use WithPagination;

    protected static string $resource = ProyectoResource::class;

    protected static ?string $title = 'Proyectos';

    protected string $view = 'proyectos::portada.index';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    /** @var list<string> MV-179: al entrar, lo vivo (en preparación y en ejecución); lo cerrado y lo anulado, marcándolo. */
    #[Url(as: 'estado', except: FiltrosPortada::ESTADOS_VIVOS)]
    public array $estados = FiltrosPortada::ESTADOS_VIVOS;

    /** @var list<int|string> MV-179: el filtro «Periodo», por año. */
    #[Url(as: 'periodo', except: [])]
    public array $periodos = [];

    /** @var list<int|string> */
    #[Url(as: 'jefe', except: [])]
    public array $jefes = [];

    /** @var list<string> */
    #[Url(as: 'salud', except: [])]
    public array $salud = [];

    /** Observación 20.2 (MV-175): las líneas de solución y el origen, en la URL como los demás. */
    #[Url(as: 'linea', except: [])]
    public array $lineas = [];

    #[Url(as: 'origen', except: [])]
    public array $origenes = [];

    #[Url(as: 'mios', except: false)]
    public bool $mios = false;

    #[Url(as: 'orden', except: 'recientes')]
    public string $orden = 'recientes';

    #[Url(as: 'aviso')]
    public ?string $aviso = null;

    public function mount(): void
    {
        // El enlace del aviso de la 2.10 (`?aviso=jefe-inactivo`) abre su opción de «Salud».
        if ($this->aviso !== null && ! in_array($this->aviso, $this->salud, true)) {
            $this->salud[] = $this->aviso;
        }

        $this->aviso = null;
    }

    public function updated(string $propiedad): void
    {
        if (in_array($propiedad, ['buscar', 'orden', 'mios'], true) || str_starts_with($propiedad, 'estados') || str_starts_with($propiedad, 'jefes') || str_starts_with($propiedad, 'salud') || str_starts_with($propiedad, 'lineas') || str_starts_with($propiedad, 'origenes') || str_starts_with($propiedad, 'periodos')) {
            $this->resetPage();
        }
    }

    public function quitarFiltros(): void
    {
        $this->reset('buscar', 'estados', 'jefes', 'salud', 'mios', 'lineas', 'origenes', 'periodos');
        $this->resetPage();
    }

    public function filtros(): FiltrosPortada
    {
        return new FiltrosPortada(
            texto: $this->buscar,
            estados: array_map(strval(...), $this->estados),
            jefes: array_map(intval(...), $this->jefes),
            salud: array_map(strval(...), $this->salud),
            lineas: array_map(intval(...), $this->lineas),
            origenes: array_map(strval(...), $this->origenes),
            periodos: array_map(intval(...), $this->periodos),
            mios: $this->mios,
            orden: array_key_exists($this->orden, FiltrosPortada::ORDENES) ? $this->orden : 'recientes',
        );
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $portada = app(PortadaProyectos::class);
        $usuario = ProyectoResource::usuario();
        $filtros = $this->filtros();
        $saludes = $portada->saludes($usuario);
        /** @var Paginator<int, Proyecto> $pagina */
        $pagina = $portada->ordenar($portada->filtrar($filtros, $usuario, saludes: $saludes)->with(['estado', 'jefe:id,name']), $filtros->orden)->paginate(Paginacion::TARJETAS);
        $ids = array_map(fn (Proyecto $p): int => $p->id, $pagina->items());
        // MV-174: los avisos de cada tarjeta, en cintas sobre su portada (reemplaza la pastilla «● Costo»).
        $avisos = $portada->avisosDe($ids, $saludes, $usuario);

        return [
            'pagina' => $pagina,
            'tarjetas' => array_map(fn (Proyecto $p): array => self::tarjeta($p, $avisos[$p->id] ?? []), $pagina->items()),
            'opciones' => $portada->opciones($filtros, $usuario, $saludes),
            'ordenes' => FiltrosPortada::ORDENES,
            'total' => Proyecto::query()->count(),
            'cambios' => array_map(fn (array $c): array => [
                ...$c,
                'url' => $c['proyecto_id'] === null ? null : VerProyecto::getUrl(['record' => $c['proyecto_id']]),
            ], $portada->ultimosCambios()),
            'conFiltros' => $this->buscar !== '' || $this->estados !== FiltrosPortada::ESTADOS_VIVOS || $this->periodos !== [] || $this->jefes !== [] || $this->salud !== [] || $this->mios || $this->lineas !== [] || $this->origenes !== [],
        ];
    }

    /** @return array<string, mixed> lo que dibuja una tarjeta */
    /** @param  list<array{texto: string, corto: string, tono: string}>  $avisos */
    private static function tarjeta(Proyecto $proyecto, array $avisos): array
    {
        $abierto = in_array($proyecto->estado->codigo, DefinicionProyecto::ACEPTAN_COSTOS, true);
        $plazo = TarjetaPlazo::plazo($proyecto);

        return [
            'id' => $proyecto->id,
            'url' => VerProyecto::getUrl(['record' => $proyecto->id]),
            'codigo' => $proyecto->codigo,
            'nombre' => $proyecto->nombre,
            'cliente' => ProyectoResource::cliente($proyecto),
            'estado' => $proyecto->estado->nombre,
            'color_estado' => $proyecto->estado->colorEnPantalla(),
            'foto' => FotoProyectoService::url($proyecto),
            'dibujo' => DibujoProyecto::svg($proyecto->id),
            'jefe' => $proyecto->jefe->name,
            'plazo' => $abierto ? $plazo['porcentaje'] : null,
            'dias' => match (true) {
                ! $abierto => 'Fin previsto el '.$proyecto->fecha_fin_prevista->format('d/m/Y'),
                $plazo['dias'] < 0 => (-$plazo['dias']).' '.(-$plazo['dias'] === 1 ? 'día' : 'días').' vencido',
                default => 'Faltan '.$plazo['dias'].' '.($plazo['dias'] === 1 ? 'día' : 'días'),
            },
            'tono_dias' => $abierto ? $plazo['tono'] : null,
            'avisos' => $avisos,
        ];
    }

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            AccionFilament::desde('erp.proyectos.crear-interno', alTerminar: function (mixed $resumen): void {
                Notification::make()->success()->title('Proyecto creado.')->send();

                if ($resumen instanceof ResumenProyecto) {
                    $this->redirect(VerProyecto::getUrl(['record' => $resumen->id]), navigate: true);
                }
            }, controles: ['jefe_proyecto_user_id' => fn (): Field => SelectoresProyecto::jefe()])
                ->name('nuevo')->label('Nuevo proyecto interno')->icon('heroicon-o-plus')->slideOver(),
        ];
    }
}
