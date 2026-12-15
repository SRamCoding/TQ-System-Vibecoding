<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Filament\Resources\Contratos\Pages;

use App\Modules\Erp\Contratos\Filament\Resources\Contratos\AccionesContrato;
use App\Modules\Erp\Contratos\Filament\Resources\Contratos\ContratoResource;
use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Contratos\Services\DesgloseCifrasContratos;
use App\Modules\Erp\Contratos\Services\TableroContratos;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Tiempo\Periodo;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Observación 6.11 (ficha t2-contratos): `/contratos` en tarjetas que avisan antes, con cinco cifras arriba, filtros en
 * chips, orden por urgencia y una segunda vista, «Calendario de vencimientos». Un clic abre el resumen en un panel
 * deslizante con sus botones; doble clic, la ficha. Los contratos nacen al ganar una oportunidad: aquí no se crean.
 */
final class ListarContratos extends Page
{
    use PaginaDeTarjetas; // MV-191: ocho tarjetas por página (cuatro filas de dos), con el pie común (`?pagina=`).
    use TieneDeDondeSale;

    private const POR_PAGINA = 8;

    protected static string $resource = ContratoResource::class;

    protected string $view = 'contratos::listado';

    protected static ?string $title = 'Contratos';

    #[Url]
    public string $vista = 'contratos';

    #[Url]
    public ?string $filtro = null;

    #[Url]
    public string $buscar = '';

    #[Url]
    public ?int $cliente = null;

    #[Url]
    public string $orden = 'urgencia';

    /** Observación 21.2 (MV-179): el filtro «Periodo», el año de su firma. */
    #[Url]
    public ?int $periodo = null;

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasContratos::class)->de((string) ($arguments['clave'] ?? ''));
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function poner(string $campo, mixed $valor): void
    {
        $this->volverAPagina1();
        match ($campo) {
            'vista' => $this->vista = in_array($valor, ['contratos', 'calendario'], true) ? $valor : 'contratos',
            'filtro' => $this->filtro = $this->filtro === $valor || ! isset(TableroContratos::FILTROS[(string) $valor]) ? null : (string) $valor,
            'cliente' => $this->cliente = filled($valor) ? (int) $valor : null,
            'orden' => $this->orden = isset(TableroContratos::ORDENES[(string) $valor]) ? (string) $valor : 'urgencia',
            'periodo' => $this->periodo = filled($valor) ? (int) $valor : null,
            default => null,
        };
    }

    public function limpiar(): void
    {
        $this->volverAPagina1();
        $this->filtro = null;
        $this->buscar = '';
        $this->cliente = null;
        $this->periodo = null;
    }

    /**
     * Lo que dibuja la vista: cifras (de todos), conteos por chip, clientes y las tarjetas filtradas y ordenadas.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        $tablero = app(TableroContratos::class);
        // MV-179: la lista trae también los anulados (chip «Anulados»); las cifras de arriba, como antes, sin ellos.
        $conAnulados = $tablero->tarjetas(conAnulados: true);
        $todas = array_values(array_filter($conAnulados, fn (array $t): bool => $t['estado'] !== 'anulado'));
        $buscar = mb_strtolower(trim($this->buscar));
        $base = array_values(array_filter($conAnulados, fn (array $t): bool => ($this->cliente === null || $t['cliente_id'] === $this->cliente)
            && ($this->periodo === null || $t['anio'] === $this->periodo)
            && ($buscar === '' || str_contains(mb_strtolower($t['codigo'].' '.$t['numero_entidad'].' '.$t['objeto'].' '.$t['cliente']), $buscar))));
        // Sin chip elegido, lo vivo (por completar y vigentes); lo cerrado y lo anulado, con su chip.
        $tarjetas = $tablero->ordenar(array_values(array_filter($base, fn (array $t): bool => $this->filtro === null ? in_array($t['estado'], TableroContratos::ESTADOS_VIVOS, true) : $tablero->cumple($t, $this->filtro))), $this->orden);
        $clientes = collect($todas)->pluck('cliente', 'cliente_id')->sort()->all();
        // MV-191: los grupos «Por completar» y «En curso» cuentan todos los de la lista; la página muestra solo los suyos.
        $grupos = ['borrador' => count(array_filter($tarjetas, fn (array $t): bool => $t['estado'] === 'borrador'))];
        $grupos['resto'] = count($tarjetas) - $grupos['borrador'];
        ['items' => $tarjetas, 'pie' => $pie] = $this->paginarTarjetas($tarjetas, self::POR_PAGINA, 'contratos');

        return [
            'cifras' => $tablero->cifras($todas),
            'cuentas' => collect(TableroContratos::FILTROS)->map(fn (string $n, string $clave): int => count(array_filter($base, fn (array $t): bool => $tablero->cumple($t, $clave))))->all(),
            'clientes' => $clientes,
            'tarjetas' => $tarjetas,
            'pie' => $pie,
            'grupos' => $grupos,
            'agrupar' => $this->orden === 'urgencia',
            'calendario' => $this->vista === 'calendario' ? $tablero->calendario() : [],
            'gestiona' => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR),
            'periodos' => Periodo::opciones(array_column($conAnulados, 'anio')),
            'hayFiltros' => $this->filtro !== null || $buscar !== '' || $this->cliente !== null || $this->periodo !== null,
        ];
    }

    public function activarAction(): Action
    {
        return AccionesContrato::activar(AccionesContrato::delArgumento());
    }

    /** El resumen rápido en un panel deslizante, con sus botones y «Abrir ficha». */
    public function resumenAction(): Action
    {
        return Action::make('resumen')->slideOver()->modalWidth('lg')
            ->visible(fn (): bool => ContratoResource::canViewAny())
            ->modalHeading(fn (array $arguments): string => (string) Contrato::query()->whereKey((int) ($arguments['contrato'] ?? 0))->value('codigo'))
            ->modalDescription(fn (array $arguments): string => (string) Contrato::query()->whereKey((int) ($arguments['contrato'] ?? 0))->value('objeto'))
            ->modalContent(fn (array $arguments) => view('contratos::resumen', ['t' => app(TableroContratos::class)->tarjeta(AccionesContrato::delArgumento()($arguments))]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->extraModalFooterActions(function (array $arguments): array {
                $id = (int) ($arguments['contrato'] ?? 0);
                $contrato = fn (): Contrato => Contrato::query()->findOrFail($id);
                $estado = (string) Contrato::query()->whereKey($id)->value('estado');

                return array_values(array_filter([
                    $estado === 'borrador' ? AccionesContrato::activar($contrato) : null,
                    in_array($estado, ['vigente', 'culminado'], true) ? AccionesContrato::penalidad($contrato) : null,
                    $estado === 'vigente' ? AccionesContrato::adenda($contrato)->color('gray') : null,
                    in_array($estado, ['borrador', 'vigente'], true) ? AccionesContrato::garantia($contrato)->color('gray') : null,
                    Action::make('abrirFicha')->label('Abrir ficha')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(VerContrato::getUrl(['record' => $id])),
                ]));
            });
    }
}
