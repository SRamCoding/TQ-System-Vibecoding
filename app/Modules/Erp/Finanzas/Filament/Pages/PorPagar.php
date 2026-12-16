<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Finanzas\Filament\Concerns\AccionesFacturaProveedor;
use App\Modules\Erp\Finanzas\Services\DesgloseCifrasPorPagar;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\LectorDeNotas;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Erp\Presupuestos\Services\RubrosEmpresaService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Observación 13.7 (MV-125): Por pagar (une Facturas de proveedor y Tablero de pagos). Cuatro cifras, chips, y un tablero
 * de tres columnas (Por programar, Programado, Pagado) cuyas tarjetas se arrastran: a Programado pide fecha y cuenta, a
 * Pagado el número de operación; dentro de «Por programar», el orden que deja Tesorería se guarda. Clic: el panel con la
 * factura (detalle, orden, guía, notas de crédito y pago).
 */
final class PorPagar extends Base
{
    use AccionesFacturaProveedor;
    use FilaDeArranque;
    use TieneDeDondeSale;

    protected static ?string $slug = 'por-pagar';

    protected static ?string $title = 'Por pagar';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-down';

    protected string $view = 'finanzas::tesoreria.por-pagar';

    /** todas | vencidas | por_vencer | no_cuadra (en la dirección: «Ver en la lista» de una cifra lo pone). */
    #[Url]
    public string $filtro = 'todas';

    public string $buscar = '';

    /** Observación 19.3: `?factura=<id>` (desde «De dónde sale») abre el panel de esa factura. */
    public function mount(): void
    {
        $id = request()->query('factura');
        if (is_numeric($id)) {
            $this->defaultAction = 'verFactura';
            $this->defaultActionArguments = ['id' => (int) $id];
        }
    }

    /** Observación 19.3: cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasPorPagar::class)->de((string) ($arguments['clave'] ?? ''));
    }

    public function filtrar(string $filtro): void
    {
        $this->filtro = $this->filtro === $filtro ? 'todas' : $filtro;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $datos = app(TesoreriaService::class)->porPagar();
        $todas = array_merge(...array_values($datos['columnas']));
        $abiertas = array_filter($todas, fn (array $t): bool => $t['estado'] !== 'pagado');
        $cumple = fn (array $t): bool => match ($this->filtro) {
            'vencidas' => $t['estado'] !== 'pagado' && $t['dias'] < 0,
            'por_vencer' => $t['estado'] !== 'pagado' && $t['dias'] >= 0 && $t['dias'] <= TesoreriaService::DIAS_SEMANA,
            'no_cuadra' => $t['no_cuadra'],
            default => true,
        };
        $q = mb_strtolower(trim($this->buscar));
        $busca = fn (array $t): bool => $q === '' || str_contains(mb_strtolower($t['proveedor'].' '.$t['numero'].' '.$t['proyecto']), $q);

        return [
            'cifras' => $datos['cifras'],
            'columnas' => array_map(fn (array $col): array => array_values(array_filter($col, fn (array $t): bool => $cumple($t) && $busca($t))), $datos['columnas']),
            'cuentas' => [
                'todas' => count($todas), 'vencidas' => count(array_filter($abiertas, fn (array $t): bool => $t['dias'] < 0)),
                'por_vencer' => count(array_filter($abiertas, fn (array $t): bool => $t['dias'] >= 0 && $t['dias'] <= TesoreriaService::DIAS_SEMANA)),
                'no_cuadra' => count(array_filter($todas, fn (array $t): bool => $t['no_cuadra'])),
            ],
            'puede' => self::puede(FinanzasService::PERMISO_PAGAR),
        ];
    }

    /** Se soltó una tarjeta en una columna; `$orden` es cómo quedó «Por programar» de arriba abajo. */
    public function soltar(int $id, string $columna, array $orden = []): void
    {
        if (! self::puede(FinanzasService::PERMISO_PAGAR)) {
            return;
        }
        $estado = (string) DB::table('comprobantes')->where('id', $id)->where('clase', 'compra')->value('estado');

        match (true) {
            $columna === 'programado' && $estado !== 'programado' && $estado !== 'pagado' => $this->mountAction('programarPago', ['id' => $id]),
            $columna === 'pagado' && $estado !== 'pagado' => $this->mountAction('pagarFactura', ['id' => $id]),
            $columna === 'por_programar' && $estado === 'programado' => $this->hacer(fn () => app(TesoreriaService::class)->desprogramar($id), 'Vuelve a «Por programar».'),
            $columna === 'por_programar' && $estado === 'por_programar' => app(TesoreriaService::class)->reordenar($orden),
            $estado === 'pagado' && $columna !== 'pagado' => Notification::make()->warning()->title('Una factura pagada no vuelve atrás.')->send(),
            default => null,
        };

        if ($columna === 'por_programar' && $estado === 'programado' && $orden !== []) {
            app(TesoreriaService::class)->reordenar($orden);
        }
    }

    private static function resumen(array $arguments): string
    {
        $c = DB::table('comprobantes')->find($arguments['id'] ?? 0);

        return $c === null ? '' : "{$c->razon_social} · {$c->serie_numero} · S/ ".number_format((float) $c->saldo, 2);
    }

    public function programarPagoAction(): Action
    {
        return Action::make('programarPago')->modalHeading('Programar el pago')->modalDescription(fn (array $arguments): string => self::resumen($arguments))
            ->modalWidth('md')->modalSubmitActionLabel('Programar')
            ->fillForm(fn (): array => ['fecha' => CarbonImmutable::parse(Calendario::hoy())->next(CarbonImmutable::FRIDAY)->toDateString(), 'cuenta' => FinanzasService::CUENTAS[0]])
            ->schema([DatePicker::make('fecha')->label('Fecha de pago')->required()->format('Y-m-d'),
                Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->required()])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(TesoreriaService::class)->programar((int) $arguments['id'], CarbonImmutable::parse($data['fecha']), $data['cuenta']),
                'Programado para el '.CarbonImmutable::parse($data['fecha'])->format('d/m').'.'));
    }

    public function pagarFacturaAction(): Action
    {
        return Action::make('pagarFactura')->modalHeading('Marcar como pagada')->modalDescription(fn (array $arguments): string => self::resumen($arguments))
            ->modalWidth('md')->modalSubmitActionLabel('Pagada')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([TextInput::make('operacion')->label('Número de operación')->required()->maxLength(40)->placeholder('0048301'),
                DatePicker::make('fecha')->label('Fecha del pago')->required()->format('Y-m-d')])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(TesoreriaService::class)->pagar((int) $arguments['id'], (string) $data['operacion'], CarbonImmutable::parse($data['fecha'])),
                'Pagada: sale del banco y pasa a pagado en sus partidas.'));
    }

    /** Clic en una tarjeta: el panel con la factura. */
    public function verFacturaAction(): Action
    {
        return Action::make('verFactura')->slideOver()->modalWidth('xl')
            ->modalHeading(fn (array $arguments): string => (string) DB::table('comprobantes')->where('id', $arguments['id'] ?? 0)->value('serie_numero'))
            ->modalContent(fn (array $arguments) => view('finanzas::tesoreria.panel-factura', app(TesoreriaService::class)->factura((int) ($arguments['id'] ?? 0))))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    protected function getHeaderActions(): array
    {
        // MV-219: la factura, rellena; el gasto y el aviso de las notas de crédito, en contorno; leer el XML, en «⋯».
        $p = collect($this->accionesDeProveedor())->keyBy(fn (Action $a): ?string => $a->getName());

        return array_values(array_filter([$p->pull('compra'), $this->registrarGastoAction(), $this->notasCreditoAction(), ...$p->values()->all()]));
    }

    protected function secundariasALaVista(): int
    {
        return $this->notasCreditoAction()->isVisible() ? 2 : 1;
    }

    /**
     * Observación 21.6 (MV-183): «Registrar gasto», el pago suelto de la empresa sin orden (alquiler, luz, agua, internet,
     * servicios, recibos por honorarios), con su comprobante (PDF o foto: la IA lo lee si está configurada). Queda por
     * pagar aquí y como gasto directo en el presupuesto de la empresa; se ejecuta cuando se paga.
     */
    private function registrarGastoAction(): Action
    {
        return Action::make('registrarGasto')->label('Registrar gasto')->icon('heroicon-o-banknotes')->slideOver()->modalSubmitActionLabel('Registrar')
            ->visible(fn (): bool => self::puede(FinanzasService::PERMISO_REGISTRAR_GASTO))
            ->modalHeading('Registrar gasto de la empresa')
            ->modalDescription('Un pago suelto sin orden: alquiler, luz, agua, internet, servicios o un recibo por honorarios. Queda por pagar aquí y cuenta en el presupuesto de la empresa de su sede; si pasa el saldo de la sede en el mes, escribe el motivo.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'tipo' => 'factura', 'sede' => 'empresa', 'dias' => 0])
            ->schema([
                FileUpload::make('comprobante')->label('Comprobante (PDF o foto)')->disk('adjuntos')->directory('finanzas/gastos-empresa')->acceptedFileTypes(['application/pdf', 'image/*'])->maxSize(8192)
                    ->helperText('Si la IA está configurada, lee el comprobante y llena los datos para que los revises.')->live()
                    ->afterStateUpdated(function ($state, Set $set): void {
                        $archivo = is_array($state) ? reset($state) : $state;
                        if (! $archivo instanceof TemporaryUploadedFile) {
                            return;
                        }
                        $leido = app(LectorDeNotas::class)->leer((string) $archivo->getMimeType(), (string) file_get_contents($archivo->getRealPath()));
                        if ($leido === null) {
                            return;
                        }
                        foreach (['fecha' => 'fecha', 'comprobante' => 'serie', 'descripcion' => 'descripcion'] as $de => $a) {
                            if ($leido[$de] !== null) {
                                $set($a, $leido[$de]);
                            }
                        }
                        if ($leido['monto'] !== null) {
                            $set('monto', (string) (float) str_replace(',', '.', $leido['monto']));
                        }
                        $set('ia', true);
                    }),
                Grid::make(2)->schema([
                    Select::make('sede')->label('Sede')->options(fn (): array => app(PresupuestoEmpresaService::class)->sedes())->required(),
                    Select::make('rubro')->label('Rubro')->options(fn (): array => app(RubrosEmpresaService::class)->opciones())->searchable()->required(),
                    Select::make('centro')->label('Centro de costo')->options(fn (): array => DB::table('centros_costo')->orderBy('nombre')->pluck('nombre', 'id')->all())->required(),
                    TextInput::make('proveedor')->label('Proveedor')->required()->maxLength(150),
                    Select::make('tipo')->label('Comprobante')->options(['factura' => 'Factura', 'boleta' => 'Boleta', 'recibo_honorarios' => 'Recibo por honorarios'])->required(),
                    TextInput::make('serie')->label('Serie y número')->required()->maxLength(30)->placeholder('F001-000123'),
                    TextInput::make('ruc')->label('RUC')->maxLength(11),
                    DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                    TextInput::make('monto')->label('Monto (S/)')->numeric()->minValue(0.01)->required(),
                    TextInput::make('dias')->label('Días para pagar')->numeric()->minValue(0)->maxValue(90),
                ]),
                TextInput::make('descripcion')->label('Descripción')->required()->maxLength(200),
                TextInput::make('motivo')->label('Motivo del exceso (si pasa el saldo de la sede en el mes)')->maxLength(300),
                Hidden::make('ia'),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    app(FinanzasService::class)->registrarGastoEmpresa($data['sede'] === 'empresa' ? null : (int) $data['sede'], (int) $data['rubro'], (int) $data['centro'], $data['proveedor'],
                        $data['ruc'] ?? null, $data['tipo'], $data['serie'], $data['descripcion'], CarbonImmutable::parse($data['fecha']), bcadd((string) $data['monto'], '0', 2), $data['motivo'] ?? null,
                        is_string($data['comprobante'] ?? null) ? $data['comprobante'] : null, (bool) ($data['ia'] ?? false), (int) ($data['dias'] ?? 0));
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Gasto registrado: queda por pagar y ya cuenta en el presupuesto de la empresa.')->send();
            });
    }

    /** Observación 10.1: lo devuelto al proveedor deja una nota de crédito pendiente hasta que llega y se registra. */
    private function notasCreditoAction(): Action
    {
        $pendientes = fn (): array => app(AlmacenService::class)->notasCreditoPendientes();

        return Action::make('notasCredito')->color('warning')->icon('heroicon-o-receipt-refund')->modalWidth('2xl')
            ->label(fn (): string => 'Notas de crédito por recibir ('.count($pendientes()).')')
            ->hidden(fn (): bool => $pendientes() === [])
            ->modalHeading('Notas de crédito por recibir')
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
