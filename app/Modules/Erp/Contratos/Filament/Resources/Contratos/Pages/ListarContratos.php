<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages;

use App\Modules\Erp\Contratos\Filament\Resources\Contratos\AccionesContrato;
use App\Modules\Erp\Contratos\Filament\Resources\Contratos\ContratoResource;
use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Contratos\Services\DesgloseCifrasContratos;
use App\Modules\Erp\Contratos\Services\TableroContratos;
use App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\Pages\VerProyecto;
use App\Modules\Nucleo\Filament\Concerns\AbreHojaEnVentana;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Observación 6.11 (ficha t2-contratos): `/contratos` con cinco cifras arriba y una segunda vista, «Calendario de
 * vencimientos». Observación 22.2 (MV-194): los contratos son «hojas» con sus avisos en cintas; los filtros van en una
 * columna a la izquierda (Estado, Avisos, Línea de solución, Cliente, Año) con el buscador y el orden arriba de las
 * hojas; un clic en la hoja abre su ficha completa en una ventana al centro (`/contratos/{id}`, `VerContrato`), con
 * todos sus botones. Los contratos nacen al ganar una oportunidad: aquí no se crean.
 */
class ListarContratos extends Page
{
    use AbreHojaEnVentana;
    use PaginaDeTarjetas; // MV-191: ocho tarjetas por página (cuatro filas de dos), con el pie común (`?pagina=`).
    use TieneDeDondeSale;

    private const POR_PAGINA = 8;

    protected static string $resource = ContratoResource::class;

    protected string $view = 'contratos::listado';

    protected static ?string $title = 'Contratos';

    #[Url]
    public string $vista = 'contratos';

    #[Url]
    public string $buscar = '';

    #[Url]
    public string $orden = 'urgencia';

    /** @var list<string> */
    #[Url(as: 'estado')]
    public array $estados = TableroContratos::ESTADOS_POR_DEFECTO;

    /** @var list<string> */
    #[Url(as: 'aviso', except: [])]
    public array $avisos = [];

    /** @var list<int|string> */
    #[Url(as: 'linea', except: [])]
    public array $lineas = [];

    /** @var list<int|string> */
    #[Url(as: 'cliente', except: [])]
    public array $clientes = [];

    /** Observación 21.2 (MV-179): el año de su firma. @var list<int|string> */
    #[Url(as: 'anio', except: [])]
    public array $anios = [];

    /** Enlaces viejos (`?filtro=por_completar`, de «Así va Techquk»): pasan a la casilla de Estado. */
    #[Url]
    public ?string $filtro = null;

    public function mount(): void
    {
        if ($this->filtro !== null) {
            $this->estados = isset(TableroContratos::ESTADOS_FILTRO[$this->filtro]) ? [$this->filtro] : TableroContratos::ESTADOS_POR_DEFECTO;
            $this->filtro = null;
        }
    }

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasContratos::class)->de((string) ($arguments['clave'] ?? ''));
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function updated(string $propiedad): void
    {
        if (in_array(strtok($propiedad, '.'), ['buscar', 'estados', 'avisos', 'lineas', 'clientes', 'anios'], true)) {
            $this->volverAPagina1();
        }
    }

    public function poner(string $campo, mixed $valor): void
    {
        $this->volverAPagina1();
        match ($campo) {
            'vista' => $this->vista = in_array($valor, ['contratos', 'calendario'], true) ? $valor : 'contratos',
            'orden' => $this->orden = isset(TableroContratos::ORDENES[(string) $valor]) ? (string) $valor : 'urgencia',
            default => null,
        };
    }

    public function limpiar(): void
    {
        $this->volverAPagina1();
        $this->reset('buscar', 'avisos', 'lineas', 'clientes', 'anios');
        $this->estados = TableroContratos::ESTADOS_POR_DEFECTO;
    }

    /** @return array<string, list<int|string>> */
    private function filtros(): array
    {
        return ['estados' => $this->estados, 'avisos' => $this->avisos, 'lineas' => array_map(intval(...), $this->lineas),
            'clientes' => array_map(intval(...), $this->clientes), 'anios' => array_map(intval(...), $this->anios)];
    }

    /**
     * Lo que dibuja la vista: cifras (de todos), la columna de filtros con sus cantidades y las hojas filtradas,
     * ordenadas y en grupos (Por completar, En curso, Culminados y Anulados) cuando el orden es por urgencia.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        $tablero = app(TableroContratos::class);
        $conAnulados = $tablero->tarjetas(conAnulados: true);
        $todas = array_values(array_filter($conAnulados, fn (array $t): bool => $t['estado'] !== 'anulado'));
        $tarjetas = $tablero->ordenar($tablero->filtrar($conAnulados, $this->filtros(), $this->buscar), $this->orden);
        $grupos = array_count_values(array_column($tarjetas, 'grupo'));
        ['items' => $pagina, 'pie' => $pie] = $this->paginarTarjetas($tarjetas, self::POR_PAGINA, 'contratos');

        return [
            'cifras' => $tablero->cifras($todas),
            'opciones' => $tablero->opciones($conAnulados, $this->filtros(), $this->buscar),
            'tarjetas' => $pagina,
            'pie' => $pie,
            'grupos' => $grupos,
            'agrupar' => $this->orden === 'urgencia',
            'calendario' => $this->vista === 'calendario' ? $tablero->calendario() : [],
            'gestiona' => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR),
            'hayFiltros' => $this->estados !== TableroContratos::ESTADOS_POR_DEFECTO || $this->avisos !== [] || $this->lineas !== [] || $this->clientes !== [] || $this->anios !== [] || trim($this->buscar) !== '',
        ];
    }

    protected function direccionDeLista(): string
    {
        return ContratoResource::getUrl('index');
    }

    /** MV-194: la ficha completa del contrato, en la hoja grande de la ventana al centro, con todos sus botones. */
    protected function contenidoDeHoja(int $id): View
    {
        $c = Contrato::query()->with(['cliente', 'hitos', 'garantias', 'adendas', 'penalidades'])->findOrFail($id);
        $s = app(ContratosService::class);

        return view('contratos::hoja-ficha', ['c' => $c, 't' => app(TableroContratos::class)->tarjeta($c), 'gestiona' => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR),
            'venta' => $s->ventaNeta($c->proyecto_id), 'fin' => $s->fin($c), 'plazo' => $s->plazoVigente($c),
            // Atajo (como la ficha de antes): el número de la oportunidad y el código del proyecto, leídos de sus tablas.
            'oportunidad' => $c->oportunidad_id === null ? null : DB::table('oportunidades')->where('id', $c->oportunidad_id)->value('numero'),
            'proyecto' => (string) DB::table('proyectos')->where('id', $c->proyecto_id)->value('codigo'),
            'urlProyecto' => VerProyecto::getUrl(['record' => $c->proyecto_id])]);
    }

    /** MV-194: los botones de la hoja (antes en el panel deslizante y en la ficha con pestañas). */
    protected function accionesDeHoja(): array
    {
        $c = AccionesContrato::delArgumento();

        return [AccionesContrato::activar($c), AccionesContrato::penalidad($c), AccionesContrato::adenda($c), AccionesContrato::garantia($c), AccionesContrato::culminar($c),
            AccionesContrato::liquidar($c), AccionesContrato::consorcio($c), AccionesContrato::hito($c), AccionesContrato::estadoGarantia()];
    }

    /** El «Completar y activar» de la hoja de un borrador, en la lista. */
    public function activarAction(): Action
    {
        return AccionesContrato::activar(AccionesContrato::delArgumento());
    }
}
