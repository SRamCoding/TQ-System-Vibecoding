<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Filament\FiltrosDePeriodo;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * MVP rápido (t5-finanzas): lo común de las pantallas de comprobantes. MV-021 las parte: «Facturas emitidas» y
 * «Cobranzas» (ventas, en Facturación y cobranza) y «Facturas de proveedor» (compras, con su cruce de tres vías, en
 * Finanzas). Cada una dice su clase.
 */
abstract class Comprobantes extends Base implements HasTable
{
    use InteractsWithTable;

    /** venta | compra */
    protected const string CLASE = 'venta';

    protected static bool $shouldRegisterNavigation = false;

    public const array ESTADOS = ['por_cobrar' => 'Por cobrar', 'cobrado' => 'Cobrado', 'por_programar' => 'Por programar', 'programado' => 'Programado', 'pagado' => 'Pagado', 'anulado' => 'Anulado'];

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Comprobante::query()->where('clase', static::CLASE))
            ->defaultSort('emision', 'desc')
            ->columns([
                TextColumn::make('serie_numero')->label('Comprobante')->fontFamily('mono')->searchable()
                    ->description(fn (Comprobante $record): string => (['nota_credito' => 'nota de crédito · ', 'nota_debito' => 'nota de débito · '][$record->tipo] ?? '').['xml' => 'XML', 'manual' => 'a mano', 'emitido' => 'emitido'][$record->origen].($record->cedida ? ' · cedida' : '')),
                TextColumn::make('razon_social')->label(static::CLASE === 'venta' ? 'Cliente' : 'Proveedor')->wrap()->searchable()->description(fn (Comprobante $record): ?string => $record->ruc),
                TextColumn::make('proyecto')->label('Proyecto')->state(fn (Comprobante $record): string => $record->proyecto_id === null ? '—' : (string) DB::table('proyectos')->where('id', $record->proyecto_id)->value('codigo')),
                TextColumn::make('emision')->label('Emisión')->date('d/m/Y')->description(fn (Comprobante $record): string => 'vence '.$record->vencimiento->format('d/m/Y')),
                TextColumn::make('total')->label('Total')->alignEnd()->fontFamily('mono')->formatStateUsing(fn ($state, Comprobante $record): string => ($record->moneda === 'PEN' ? '' : $record->moneda.' ').self::s($state))
                    ->description(fn (Comprobante $record): ?string => (float) $record->detraccion > 0 ? 'detracción '.self::s($record->detraccion)
                        : ($record->moneda === 'PEN' ? null : 'TC '.$record->tipo_cambio.((float) $record->diferencia_cambio !== 0.0 ? ' · dif. de cambio '.self::s($record->diferencia_cambio) : ''))),
                TextColumn::make('cruce')->label('Cruce / SUNAT')->badge()->placeholder('—')->visible(static::CLASE === 'compra')
                    ->formatStateUsing(fn (?string $state): string => $state === 'diferencia' ? 'Diferencia con la recepción' : 'Orden ✓ recepción ✓ factura ✓')
                    ->color(fn (?string $state): string => $state === 'diferencia' ? 'danger' : 'success')
                    ->description(fn (Comprobante $record): ?string => $record->sunat_detalle),
                TextColumn::make('estado')->label('Estado')->badge()->formatStateUsing(fn (string $state): string => self::ESTADOS[$state])
                    ->color(fn (string $state): string => match ($state) {
                        'cobrado', 'pagado' => 'success', 'por_cobrar', 'programado' => 'info', 'por_programar' => 'warning', default => 'gray'
                    }),
            ])
            ->filters([
                // MV-179: al entrar, lo vivo (por cobrar o por pagar); lo cobrado, pagado o anulado, marcándolo. Y «Periodo».
                FiltrosDePeriodo::estado(array_intersect_key(self::ESTADOS, array_flip(static::CLASE === 'venta' ? ['por_cobrar', 'cobrado', 'anulado'] : ['por_programar', 'programado', 'pagado', 'anulado'])),
                    static::CLASE === 'venta' ? ['por_cobrar'] : ['por_programar', 'programado']),
                FiltrosDePeriodo::periodo('comprobantes', 'emision'),
            ])
            ->recordActions(static::CLASE === 'venta' ? [$this->accionCobrar()] : [])
            // Observación 10.3: clic en una factura de venta abre su ficha de cobranza.
            ->recordUrl(static::CLASE === 'venta' ? fn (Comprobante $record): string => FichaFactura::getUrl(['comprobante' => $record->id]) : null);
    }

    protected function accionCobrar(): Action
    {
        return Action::make('cobrar')->label('Cobrar')->button()->color('success')->hidden(fn (Comprobante $record): bool => $record->estado !== 'por_cobrar' || ! self::puede(FinanzasService::PERMISO_FACTURAR))
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'cuenta' => FinanzasService::CUENTAS[0]])
            ->schema([DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'), Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->required()])
            ->action(fn (Comprobante $record, array $data) => $this->hacer(fn () => app(FinanzasService::class)->cobrar($record->id, CarbonImmutable::parse($data['fecha']), $data['cuenta']), 'Cobrado.'));
    }

    protected function accionFacturar(): Action
    {
        return Action::make('facturar')->label('Facturar valorización')->icon('heroicon-o-document-plus')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_FACTURAR))
            ->fillForm(fn (): array => ['emision' => Calendario::hoy()])
            ->schema([
                Select::make('valorizacion')->label('Valorización aprobada')->required()
                    ->options(fn (): array => DB::table('valorizaciones as v')->join('contratos as c', 'c.id', '=', 'v.contrato_id')->where('v.estado', 'aprobada')
                        ->selectRaw("v.id, c.codigo || ' · val. ' || v.numero || ' · ' || v.periodo || ' · neto ' || to_char(v.neto, 'FM999G999G990D00') AS t")->pluck('t', 'v.id')->all()),
                DatePicker::make('emision')->label('Emisión')->required()->format('Y-m-d'),
            ])
            ->action(fn (array $data) => $this->hacer(fn () => app(FinanzasService::class)->facturarValorizacion((int) $data['valorizacion'], CarbonImmutable::parse($data['emision'])), 'Factura emitida por el neto.'));
    }
}
