<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\PreciosService;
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
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.2 (lienzo `abastecer/Entregas.dc.html`, MV-109): los acuerdos de precio. Un precio fijo por ítem con un
 * proveedor hasta una fecha; se aplica solo al crear la orden con ese proveedor e ítem. Aviso en Mien un mes antes.
 */
final class AcuerdosPrecio extends Page
{
    protected static ?string $slug = 'acuerdos-precio';

    protected static ?string $title = 'Acuerdos de precio';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected string $view = 'compras::acuerdos';

    public static function canAccess(): bool
    {
        return Compras::puede(ComprasService::PERMISO_VER);
    }

    public function getSubheading(): string
    {
        $vigentes = array_filter($this->acuerdos(), fn (array $a): bool => $a['vigente']);

        return count($vigentes).' '.(count($vigentes) === 1 ? 'acuerdo vigente' : 'acuerdos vigentes').'. Se aplican solos al crear la orden con ese proveedor e ítem.';
    }

    /** @return list<array<string, mixed>> */
    public function acuerdos(): array
    {
        return app(PreciosService::class)->acuerdos();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('nuevo')->label('Nuevo acuerdo')->icon('heroicon-o-plus')->visible(fn (): bool => Compras::puede(PreciosService::PERMISO_ACUERDOS))
                ->fillForm(fn (): array => ['desde' => Calendario::hoy(), 'hasta' => CarbonImmutable::parse(Calendario::hoy())->addYear()->toDateString()])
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

    public function terminarAction(): Action
    {
        return Action::make('terminar')->label('Terminar')->color('danger')->size('sm')->link()->requiresConfirmation()
            ->modalDescription('Deja de aplicarse en las órdenes nuevas; las órdenes que ya lo usaron no cambian.')
            ->visible(fn (): bool => Compras::puede(PreciosService::PERMISO_ACUERDOS))
            ->action(function (array $arguments): void {
                app(PreciosService::class)->terminarAcuerdo((int) $arguments['acuerdo']);
                Notification::make()->success()->title('Acuerdo terminado.')->send();
            });
    }
}
