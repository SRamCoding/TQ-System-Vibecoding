<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Concerns;

use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\DB;

/** Registrar la factura de un proveedor contra su orden, a mano o leyendo su XML (antes en Facturas de proveedor; MV-125: en Por pagar). */
trait AccionesFacturaProveedor
{
    /** @return list<Action> */
    protected function accionesDeProveedor(): array
    {
        return [
            Action::make('xml')->label('Leer factura por XML')->icon('heroicon-o-code-bracket')->color('gray')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_PAGAR))
                ->fillForm(fn (): array => ['dias' => 30])
                ->schema([
                    FileUpload::make('archivo')->label('XML de la factura')->required()->storeFiles(false)->acceptedFileTypes(['text/xml', 'application/xml']),
                    Select::make('orden')->label('Orden')->required()->searchable()
                        ->options(fn (): array => DB::table('ordenes')->whereIn('estado', ['recibida', 'recibida_parcial'])->whereNotExists(fn ($q) => $q->from('comprobantes')->whereColumn('comprobantes.orden_id', 'ordenes.id'))
                            ->orderByDesc('id')->selectRaw("id, codigo || ' · ' || proveedor_nombre AS t")->limit(200)->pluck('t', 'id')->all()),
                    TextInput::make('dias')->label('Días de crédito')->numeric()->integer()->required(),
                ])
                ->action(fn (array $data) => $this->hacer(fn () => app(FinanzasService::class)->registrarCompraXml((int) $data['orden'], $data['archivo']->get(), (int) $data['dias']), 'Factura leída del XML y registrada.')),
            Action::make('compra')->label('Registrar factura')->icon('heroicon-o-plus')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_PAGAR))
                ->fillForm(fn (): array => ['emision' => Calendario::hoy(), 'dias' => 30])
                ->schema([
                    Select::make('orden')->label('Orden')->required()->searchable()
                        ->options(fn (): array => DB::table('ordenes')->whereIn('estado', ['recibida', 'recibida_parcial'])->whereNotExists(fn ($q) => $q->from('comprobantes')->whereColumn('comprobantes.orden_id', 'ordenes.id'))
                            ->orderByDesc('id')->selectRaw("id, codigo || ' · ' || proveedor_nombre AS t")->limit(200)->pluck('t', 'id')->all()),
                    TextInput::make('serie')->label('Serie y número')->required()->placeholder('F001-00004512'),
                    TextInput::make('ruc')->label('RUC del proveedor')->maxLength(11),
                    DatePicker::make('emision')->label('Emisión')->required()->format('Y-m-d'),
                    TextInput::make('dias')->label('Días de crédito')->numeric()->integer()->required(),
                    TextInput::make('subtotal')->label('Subtotal facturado (vacío: lo recibido)')->numeric(),
                ])
                ->action(fn (array $data) => $this->hacer(fn () => app(FinanzasService::class)->registrarCompra((int) $data['orden'], $data['serie'], $data['ruc'] ?? null, CarbonImmutable::parse($data['emision']), (int) $data['dias'],
                    filled($data['subtotal'] ?? null) ? (string) $data['subtotal'] : null), 'Factura registrada: está en «Por programar».')),
        ];
    }
}
