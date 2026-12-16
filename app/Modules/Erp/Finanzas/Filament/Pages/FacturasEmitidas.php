<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** MV-021: las facturas que emite Techquk, en Facturación y cobranza. Se emiten desde una valorización aprobada. */
final class FacturasEmitidas extends Comprobantes
{
    use FilaDeArranque;

    protected const string CLASE = 'venta';

    protected static ?string $slug = 'facturas-emitidas';

    protected static ?string $title = 'Facturas emitidas';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected function getHeaderActions(): array
    {
        // MV-219: cuántas valorizaciones aprobadas esperan su factura va en el botón, no bajo el título.
        $n = DB::table('valorizaciones')->where('estado', 'aprobada')->count();

        return [$this->accionFacturar()->label($n > 0 ? "Facturar valorización ({$n})" : 'Facturar valorización'), $this->ventasMaterialAction()];
    }

    /** Observación 10.1: las ventas de material del almacén esperan su factura (se emite en el facturador). */
    private function ventasMaterialAction(): Action
    {
        $pendientes = fn (): Collection => DB::table('ventas_material as v')->join('productos as p', 'p.id', '=', 'v.producto_id')
            ->where('v.estado', 'por_facturar')->orderBy('v.fecha')->get(['v.id', 'v.codigo', 'v.cliente', 'v.cantidad', 'v.precio_unitario', 'p.descripcion']);

        return Action::make('ventasMaterial')->color('warning')->icon('heroicon-o-banknotes')->modalWidth('2xl')
            ->label(fn (): string => 'Ventas de material por facturar ('.$pendientes()->count().')')
            ->hidden(fn (): bool => $pendientes()->isEmpty())
            ->modalDescription('Se facturan en el facturador, como hoy; aquí se marca cuál ya se facturó.')
            ->schema([
                Select::make('venta')->label('Venta')->required()
                    ->options(fn (): array => $pendientes()->mapWithKeys(fn (object $v): array => [$v->id => "{$v->codigo} · {$v->cliente} · {$v->descripcion} · S/ ".number_format((float) $v->cantidad * (float) $v->precio_unitario, 2).' + IGV'])->all()),
            ])
            ->modalSubmitActionLabel('Marcar facturada')
            ->action(function (array $data): void {
                DB::table('ventas_material')->where('id', $data['venta'])->update(['estado' => 'facturada']);
                Notification::make()->success()->title('Venta marcada como facturada.')->send();
            });
    }
}
