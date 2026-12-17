<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\ConciliacionService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Observación 26.6 (MV-244, lienzo `cobranzas/Conciliacion.dc.html`): cada movimiento del banco con su pareja. A la
 * izquierda las cuentas y los filtros (Coinciden · Para revisar · Sin pareja; Entradas · Salidas); arriba el buscador y
 * «Subir estado de cuenta»; la franja con el saldo según el banco, según el sistema y la diferencia (verde al llegar a
 * cero); y los tres bloques. Antes (MV-110) solo emparejaba abonos con facturas: ahora también los cargos (pagos a
 * proveedores, planilla, comisiones) y lo que no tiene pareja se registra como gasto o saldo a favor.
 */
final class Conciliacion extends Page
{
    use FilaDeArranque;

    protected static ?string $slug = 'conciliacion';

    protected static ?string $title = 'Conciliación bancaria';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected string $view = 'finanzas::conciliacion';

    #[Url]
    public string $cuenta = FinanzasService::CUENTAS[0];

    /** @var list<string> */
    #[Url]
    public array $grupos = [];

    /** @var list<string> */
    #[Url]
    public array $tipos = [];

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    public static function canAccess(): bool
    {
        return Base::puede(FinanzasService::PERMISO_VER);
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function elegirCuenta(string $cuenta): void
    {
        $this->cuenta = in_array($cuenta, FinanzasService::CUENTAS, true) ? $cuenta : FinanzasService::CUENTAS[0];
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return app(ConciliacionService::class)->portada($this->cuenta, ['grupos' => $this->grupos, 'tipos' => $this->tipos, 'buscar' => $this->buscar]);
    }

    public function puede(): bool
    {
        return Base::puede(FinanzasService::PERMISO_FACTURAR);
    }

    private function hacer(\Closure $paso, string $exito): void
    {
        try {
            $r = $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(is_string($r) && $r !== '' ? $r : $exito)->send();
    }

    /** Las que coinciden y siguen por conciliar en la cuenta elegida. @return list<int> */
    public function coinciden(): array
    {
        return array_values(array_map(fn (array $m): int => $m['id'], array_filter(app(ConciliacionService::class)->portada($this->cuenta)['movs'],
            fn (array $m): bool => $m['grupo'] === 'coinciden' && ! $m['hecho'] && $m['conPareja'])));
    }

    public function confirmarTodos(): void
    {
        $this->hacer(fn (): string => app(ConciliacionService::class)->confirmar($this->coinciden()).' movimientos conciliados.', '');
    }

    public function confirmar(int $linea): void
    {
        $this->hacer(fn (): string => app(ConciliacionService::class)->confirmar([$linea]) === 1 ? 'Conciliado.' : 'Nada que confirmar.', '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('subir')->label('Subir estado de cuenta')->icon('heroicon-o-arrow-up-tray')->visible(fn (): bool => $this->puede())
                ->modalDescription('Excel (.xlsx) o CSV exportado del banco, con columnas de fecha, descripción y monto (o abono y cargo). Entran las entradas y las salidas.')
                ->fillForm(fn (): array => ['banco' => strtok($this->cuenta, ' ·'), 'cuenta' => $this->cuenta, 'fecha' => Calendario::hoy()])
                ->schema([
                    FileUpload::make('archivo')->label('Archivo')->required()->storeFiles(false)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
                    Grid::make(2)->schema([
                        TextInput::make('banco')->label('Banco')->required()->maxLength(40),
                        Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->required(),
                        TextInput::make('saldo')->label('Saldo final según el banco (S/)')->numeric()->helperText('El del estado de cuenta: con él se ve la diferencia.'),
                        DatePicker::make('fecha')->label('Saldo al')->format('Y-m-d'),
                    ]),
                ])
                ->action(fn (array $data) => $this->hacer(function () use ($data): string {
                    /** @var TemporaryUploadedFile $f */
                    $f = $data['archivo'];
                    $r = app(ConciliacionService::class)->importar($f->getRealPath(), $f->getClientOriginalName(), $data['banco'], $data['cuenta'],
                        filled($data['saldo'] ?? null) ? (string) $data['saldo'] : null, $data['fecha'] ?? null);
                    $this->cuenta = $data['cuenta'];

                    return "{$r['lineas']} movimientos leídos · {$r['nuevas']} nuevos para conciliar".($r['lineas'] > $r['nuevas'] ? ' (los demás ya estaban)' : '').'.';
                }, '')),
        ];
    }

    /** «Cambiar», «Elegir otro» o «Buscar factura»: la pareja elegida a mano (una factura por cobrar o una por pagar). */
    public function asignarAction(): Action
    {
        return Action::make('asignar')->label('Elegir la pareja')->modalHeading('Elegir su pareja')->visible(fn (): bool => $this->puede())
            ->schema(fn (array $arguments): array => [
                Select::make('comprobante')->label(($arguments['entrada'] ?? true) ? 'Factura por cobrar' : 'Factura por pagar')->searchable()->required()
                    ->options(fn (): array => ($arguments['entrada'] ?? true)
                        ? DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('tipo', '!=', 'nota_credito')->orderBy('razon_social')
                            ->get(['id', 'serie_numero', 'razon_social', 'saldo'])->mapWithKeys(fn ($c): array => [$c->id => "{$c->serie_numero} · {$c->razon_social} · S/ ".number_format((float) $c->saldo, 2)])->all()
                        : DB::table('comprobantes')->where('clase', 'compra')->whereIn('estado', ['por_programar', 'programado'])->orderBy('razon_social')
                            ->get(['id', 'serie_numero', 'razon_social', 'saldo'])->mapWithKeys(fn ($c): array => [$c->id => "{$c->serie_numero} · {$c->razon_social} · S/ ".number_format((float) $c->saldo, 2)])->all()),
                Select::make('destino')->label('Es')->visible($arguments['entrada'] ?? true)->options(['cobro' => 'Cobro de la factura', 'detraccion' => 'Su detracción'])->default('cobro'),
            ])
            ->action(fn (array $data, array $arguments) => $this->hacer(fn () => app(ConciliacionService::class)->asignar((int) $arguments['linea'], (int) $data['comprobante'],
                ($arguments['entrada'] ?? true) ? ($data['destino'] ?? 'cobro') : 'pago'), 'Pareja elegida: pasó a «Coinciden», confírmala.'));
    }

    /** «Registrar»: un cargo sin pareja como gasto directo con su centro de costo (por defecto Administración). */
    public function gastoAction(): Action
    {
        return Action::make('gasto')->label('Registrar como gasto')->modalHeading('Registrar como gasto')->visible(fn (): bool => $this->puede())
            ->modalDescription('Queda como gasto directo de la empresa, pagado desde esta cuenta y conciliado. Toda línea de costo va a un centro de costo.')
            ->fillForm(fn (array $arguments): array => [
                'descripcion' => (string) (str_replace('Gasto · ', '', (string) DB::table('extracto_lineas')->where('id', $arguments['linea'] ?? 0)->value('pareja')) ?: 'Cargo del banco'),
                'centro' => DB::table('centros_costo')->where('codigo', 'ADM')->value('id'),
                'rubro' => DB::table('rubros_empresa')->where('nombre', 'like', 'Gastos bancarios%')->value('id'),
            ])
            ->schema([
                TextInput::make('descripcion')->label('Qué es')->required()->maxLength(120),
                Grid::make(2)->schema([
                    Select::make('centro')->label('Centro de costo')->required()->options(fn (): array => DB::table('centros_costo')->orderBy('nombre')->pluck('nombre', 'id')->all()),
                    Select::make('rubro')->label('Rubro')->required()->searchable()->options(fn (): array => DB::table('rubros_empresa')->orderBy('nombre')->pluck('nombre', 'id')->all()),
                ]),
            ])
            ->action(fn (array $data, array $arguments) => $this->hacer(fn () => app(ConciliacionService::class)->registrarGasto((int) $arguments['linea'], (int) $data['centro'], (int) $data['rubro'], $data['descripcion']), 'Gasto registrado y conciliado.'));
    }

    /** «Saldo a favor»: un abono sin factura queda a favor del cliente. */
    public function saldoAction(): Action
    {
        return Action::make('saldo')->label('Saldo a favor')->modalHeading('Saldo a favor del cliente')->visible(fn (): bool => $this->puede())
            ->modalDescription('El abono entra a la cuenta y queda a favor del cliente, para descontarlo de su próxima factura.')
            ->schema([Select::make('cliente')->label('Cliente')->searchable()->required()
                ->options(fn (): array => DB::table('parties')->whereNotNull('numero_documento')->orderBy('razon_social')->pluck('razon_social', 'razon_social')->all())])
            ->fillForm(function (array $arguments): array {
                preg_match('/\b(10|20)\d{9}\b/', (string) DB::table('extracto_lineas')->where('id', $arguments['linea'] ?? 0)->value('descripcion'), $r);

                return ['cliente' => $r === [] ? null : DB::table('parties')->where('numero_documento', $r[0])->value('razon_social')];
            })
            ->action(fn (array $data, array $arguments) => $this->hacer(fn () => app(ConciliacionService::class)->saldoAFavor((int) $arguments['linea'], $data['cliente']), 'Quedó como saldo a favor.'));
    }
}
