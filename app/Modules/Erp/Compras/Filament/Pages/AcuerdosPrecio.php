<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\PortadaAcuerdosService;
use App\Modules\Erp\Compras\Services\PreciosService;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 10.2 (lienzo `abastecer/Entregas.dc.html`, MV-109): los acuerdos de precio. Un precio fijo por ítem con un
 * proveedor hasta una fecha; se aplica solo al crear la orden con ese proveedor e ítem. Aviso en Mien un mes antes.
 * Observación 24.3 (MV-209, lienzo `acuerdos-precio/AcuerdosPrecio.dc.html`): filtros a la izquierda, franja de resumen y
 * una tarjeta por acuerdo, con Renovar y Terminar.
 */
final class AcuerdosPrecio extends Page
{
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    protected static ?string $slug = 'acuerdos-precio';

    protected static ?string $title = 'Acuerdos de precio';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected string $view = 'compras::acuerdos';

    public static function canAccess(): bool
    {
        return Compras::puede(ComprasService::PERMISO_VER);
    }

    #[Url(as: 'estado', except: '')]
    public string $estado = '';

    /** @var list<string> */
    #[Url(as: 'proveedor', except: [])]
    public array $proveedores = [];

    /** @var list<string> */
    #[Url(as: 'linea', except: [])]
    public array $lineas = [];

    /** @var list<string> */
    #[Url(as: 'aviso', except: [])]
    public array $avisos = [];

    #[Url(as: 'buscar', except: '')]
    public string $buscar = '';

    #[Url(as: 'orden', except: 'vencen')]
    public string $orden = 'vencen';

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public function getSubheading(): string
    {
        return 'Se aplican solos al crear la orden con ese proveedor e ítem.';
    }

    public function limpiar(): void
    {
        $this->reset('estado', 'proveedores', 'lineas', 'avisos', 'buscar');
        $this->volverAPagina1();
    }

    protected function desglose(array $arguments): ?array
    {
        return app(PortadaAcuerdosService::class)->desglose((string) ($arguments['clave'] ?? ''));
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(PortadaAcuerdosService::class);
        $todas = $s->tarjetas();
        $f = $s->filtrar($todas, ['estado' => $this->estado, 'proveedores' => $this->proveedores, 'lineas' => $this->lineas, 'avisos' => $this->avisos, 'buscar' => $this->buscar, 'orden' => $this->orden]);

        return [...$f, 'resumen' => $s->resumen($todas), 'pagina' => $this->paginarTarjetas($f['tarjetas'], 9, 'acuerdos'), 'hay' => $todas !== [],
            'conFiltros' => $this->estado !== '' || $this->proveedores !== [] || $this->lineas !== [] || $this->avisos !== [] || $this->buscar !== '', 'puede' => Compras::puede(PreciosService::PERMISO_ACUERDOS)];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('nuevo')->label('Nuevo acuerdo')->icon('heroicon-o-plus')->visible(fn (): bool => Compras::puede(PreciosService::PERMISO_ACUERDOS))
                ->modalHeading(fn (array $arguments): string => isset($arguments['renovar']) ? 'Renovar acuerdo' : 'Nuevo acuerdo')
                // Observación 24.3 (MV-209): «Renovar» abre este mismo formulario con el proveedor, el ítem y el precio de antes.
                ->fillForm(fn (array $arguments): array => $this->inicial(isset($arguments['renovar']) ? (int) $arguments['renovar'] : null))
                ->schema([
                    Select::make('proveedor')->label('Proveedor')->required()->searchable()->options(fn (): array => app(AbastecerService::class)->proveedores()),
                    Select::make('producto')->label('Ítem')->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => DB::table('productos')->where('es_activo', true)->where('es_servicio', false)
                            ->where(fn ($q) => $q->where('descripcion', 'ilike', "%{$search}%")->orWhere('codigo', 'ilike', "%{$search}%"))->limit(20)
                            ->get(['id', 'codigo', 'descripcion'])->mapWithKeys(fn ($p): array => [$p->id => "{$p->codigo} · {$p->descripcion}"])->all())
                        ->getOptionLabelUsing(fn ($value): ?string => DB::table('productos')->where('id', $value)->value(DB::raw("codigo || ' · ' || descripcion"))),
                    Grid::make(3)->schema([
                        TextInput::make('precio')->label('Precio unitario (S/)')->required()->numeric()->minValue(0.01),
                        DatePicker::make('desde')->label('Desde')->required()->format('Y-m-d'),
                        DatePicker::make('hasta')->label('Hasta')->required()->format('Y-m-d'),
                    ]),
                    TextInput::make('nota')->label('Nota')->maxLength(200)->placeholder('Precio por volumen anual; incluye flete a Lima.'),
                ])
                ->action(function (array $data, Action $action): void {
                    try {
                        app(PreciosService::class)->crearAcuerdo((int) $data['proveedor'], (int) $data['producto'], (string) $data['precio'], CarbonImmutable::parse($data['desde']), CarbonImmutable::parse($data['hasta']), $data['nota'] ?? null);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title('Acuerdo guardado: se aplicará solo en las órdenes.')->send();
                }),
        ];
    }

    /**
     * Los valores con que abre «Nuevo acuerdo»: en blanco por un año o, al renovar, los del acuerdo anterior desde el día
     * siguiente a su fin (hoy, si ya venció) y por el mismo tiempo que duró.
     *
     * @return array<string, mixed>
     */
    private function inicial(?int $renovar): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $a = $renovar === null ? null : DB::table('acuerdos_precio')->where('id', $renovar)->first();

        if ($a === null) {
            return ['desde' => $hoy->toDateString(), 'hasta' => $hoy->addYear()->toDateString()];
        }

        $fin = CarbonImmutable::parse($a->vigente_hasta);
        $desde = $fin->addDay()->max($hoy);

        return ['proveedor' => $a->proveedor_party_id, 'producto' => $a->producto_id, 'precio' => bcadd((string) $a->precio, '0', 2), 'nota' => $a->nota,
            'desde' => $desde->toDateString(), 'hasta' => $desde->addDays((int) CarbonImmutable::parse($a->vigente_desde)->diffInDays($fin))->toDateString()];
    }

    public function terminarAction(): Action
    {
        return Action::make('terminar')->label('Terminar')->color('danger')->size('sm')->link()->requiresConfirmation()
            ->modalDescription('Deja de aplicarse en las órdenes nuevas; las órdenes que ya lo usaron no cambian.')
            ->visible(fn (): bool => Compras::puede(PreciosService::PERMISO_ACUERDOS))
            ->schema([TextInput::make('motivo')->label('Motivo (opcional)')->maxLength(200)->placeholder('Mejor precio en otro proveedor')])
            ->action(function (array $arguments, array $data): void {
                app(PreciosService::class)->terminarAcuerdo((int) $arguments['acuerdo'], blank($data['motivo'] ?? null) ? null : (string) $data['motivo']);
                Notification::make()->success()->title('Acuerdo terminado.')->send();
            });
    }
}
