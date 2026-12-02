<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/** MV-021: las facturas de proveedor, con su cruce de tres vías (orden, recepción y factura), en Finanzas. */
final class FacturasProveedor extends Comprobantes
{
    protected const string CLASE = 'compra';

    protected static ?string $slug = 'facturas-proveedor';

    protected static ?string $title = 'Facturas de proveedor';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-down';

    protected function getHeaderActions(): array
    {
        return [...$this->accionesDeProveedor(), $this->notasCreditoAction()];
    }

    /**
     * Observación 10.1: lo devuelto al proveedor deja una nota de crédito pendiente (por cobrar al proveedor) hasta que
     * llega y se registra.
     */
    private function notasCreditoAction(): Action
    {
        $pendientes = fn (): array => app(AlmacenService::class)->notasCreditoPendientes();

        return Action::make('notasCredito')->color('warning')->icon('heroicon-o-receipt-refund')->modalWidth('2xl')
            ->label(fn (): string => 'Notas de crédito por recibir ('.count($pendientes()).')')
            ->hidden(fn (): bool => $pendientes() === [])
            ->modalHeading('Notas de crédito por recibir')
            ->modalDescription(fn (): string => implode(' · ', array_map(fn (array $d): string => "{$d['codigo']} ({$d['orden']}, {$d['proveedor_nombre']}): S/ ".number_format((float) $d['monto'], 2), $pendientes())))
            ->schema([
                Select::make('devolucion')->label('Devolución')->required()
                    ->options(fn (): array => collect($pendientes())->mapWithKeys(fn (array $d): array => [$d['id'] => "{$d['codigo']} · {$d['proveedor_nombre']} · {$d['descripcion']} · S/ ".number_format((float) $d['monto'], 2)])->all()),
                TextInput::make('numero')->label('N.° de la nota de crédito')->required()->maxLength(40)->placeholder('FC01-000123'),
            ])
            ->action(function (array $data): void {
                app(AlmacenService::class)->registrarNotaCredito((int) $data['devolucion'], (string) $data['numero']);
                Notification::make()->success()->title('Nota de crédito registrada.')->send();
            });
    }
}
