<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Erp\Finanzas\Services\CarteraClientesService;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\FacturasEmitidasService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\LectorXmlFactura;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Observación 10.3 (lienzo `cobranza/Main.dc.html`, MV-110): la ficha de una factura por cobrar. Dónde está el pago en
 * la entidad (fases del SIAF, marcadas a mano), los requisitos para cobrar, de lo facturado a lo que llega, la gestión
 * de cobranza; y las notas de crédito o débito, la venta de la factura (factoring) y la garantía retenida.
 */
final class FichaFactura extends Page
{
    protected static ?string $slug = 'factura/{comprobante}';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'finanzas::ficha-factura';

    public int $comprobante;

    public static function canAccess(): bool
    {
        return Base::puede(FinanzasService::PERMISO_VER);
    }

    /** Observación 25.11 (MV-238): de dónde se vino (Facturas emitidas, Cobranzas o la ficha de un cliente). */
    public array $volver = ['Facturas emitidas', '/facturas-emitidas'];

    public function mount(int $comprobante): void
    {
        $this->comprobante = $comprobante;
        $antes = (string) parse_url((string) url()->previous(), PHP_URL_PATH);
        $this->volver = match (true) {
            str_starts_with($antes, '/cobranzas/cliente/') => [(string) (app(CarteraClientesService::class)->cliente(basename($antes))['nombre'] ?? 'el cliente'), $antes],
            str_starts_with($antes, '/cobranzas') => ['Cobranzas', '/cobranzas'],
            default => ['Facturas emitidas', '/facturas-emitidas'],
        };
        app(CobranzaService::class)->factura($comprobante);
    }

    public function c(): Comprobante
    {
        return app(CobranzaService::class)->factura($this->comprobante);
    }

    public function getTitle(): string
    {
        $c = $this->c();

        return (['nota_credito' => 'Nota de crédito ', 'nota_debito' => 'Nota de débito '][$c->tipo] ?? 'Factura ').$c->serie_numero;
    }

    /** Observación 26.4 (MV-243): el título con sus etiquetas: el estado en SUNAT y el de cobranza. */
    public function getHeading(): HtmlString
    {
        $c = $this->c();
        $svc = app(FacturasEmitidasService::class);
        [$nombre, $tono] = FacturasEmitidasService::SUNAT[$c->estado_sunat] ?? ['—', 'gris'];
        [$clave, $cobro] = $svc->cobranza((object) $c->getAttributes());
        $color = ['verde' => ['#F2FAF5', '#166534'], 'ambar' => ['#FFF8EB', '#92400E'], 'coral' => ['#FEF5F4', '#B4352B'], 'gris' => ['#F1F3F8', '#5B6170']];
        $pastilla = fn (string $t, string $tono): string => '<span style="font-size:12px;font-weight:600;padding:3px 9px;border-radius:99px;background:'.$color[$tono][0].';color:'.$color[$tono][1].';letter-spacing:0">'.e($t).'</span>';

        return new HtmlString('<span style="display:inline-flex;align-items:center;gap:10px;flex-wrap:wrap">'.e($this->getTitle()).' '.$pastilla('SUNAT: '.mb_strtolower($nombre), $tono)
            .' '.$pastilla($cobro, ['cobrada' => 'verde', 'no_se_cobra' => 'coral', 'por_cobrar' => 'gris'][$clave] ?? 'gris').'</span>');
    }

    public function getSubheading(): HtmlString
    {
        $c = $this->c();
        $clave = CarteraClientesService::claveDe((object) ($c->getAttributes() + ['consorcio' => $c->contrato_id ? DB::table('contratos')->where('id', $c->contrato_id)->value('consorcio') : null]));
        $cliente = $c->estado === 'por_cobrar' ? '<a href="'.e(FichaCliente::getUrl(['clave' => $clave])).'" wire:navigate style="color:#0E7490;font-weight:600">'.e($c->razon_social).'</a>' : e($c->razon_social);
        $credito = (int) $c->emision->diffInDays($c->vencimiento);

        return new HtmlString($cliente.' · RUC '.e((string) $c->ruc).' · emitida el '.FacturasEmitidasService::fechaLarga(CarbonImmutable::parse($c->emision)).($c->tipo === 'factura' ? ' · crédito a '.$credito.' días' : ''));
    }

    public function puedeCobrar(): bool
    {
        return Base::puede(FinanzasService::PERMISO_FACTURAR);
    }

    private function hacer(\Closure $paso, string $exito): void
    {
        try {
            $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($exito)->send();
    }

    protected function getHeaderActions(): array
    {
        $cuenta = fn () => Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->default(FinanzasService::CUENTAS[0])->required();

        return [
            // Observación 26.4 (MV-243): PDF, XML y CDR, «Corregir o vender ▾» y «+ Registrar cobro» (el principal, a la derecha).
            Action::make('pdf')->label('PDF')->color('gray')->outlined()->url(fn (): string => route('finanzas.factura.pdf', ['comprobante' => $this->comprobante]), shouldOpenInNewTab: true),
            Action::make('xml')->label('XML y CDR')->color('gray')->outlined()->url(fn (): string => route('finanzas.factura.xml', ['comprobante' => $this->comprobante])),
            ActionGroup::make([
                $this->notaAction()->label('Nota de crédito')->icon('heroicon-o-document-minus')->fillForm(fn (): array => ['tipo' => 'nota_credito', 'motivo' => 'descuento', 'emision' => Calendario::hoy()])
                    ->modalHeading('Nota de crédito')->tooltip('Baja el monto (total o parcial), con motivo'),
                $this->notaAction()->name('notaDebito')->label('Nota de débito')->icon('heroicon-o-document-plus')->fillForm(fn (): array => ['tipo' => 'nota_debito', 'motivo' => 'correccion', 'emision' => Calendario::hoy()])
                    ->modalHeading('Nota de débito')->tooltip('Sube el monto: intereses o un cargo pactado'),
                $this->factoringAction()->tooltip('Cobrar ya a una financiera, con su descuento'),
                $this->bajaAction(),
            ])->label('Corregir o vender ▾')->icon(null)->button()->color('info')->outlined()
                ->visible(fn (): bool => $this->puedeCobrar() && $this->c()->tipo === 'factura' && $this->c()->estado_sunat !== 'anulada'),
            Action::make('cobrar')->label('+ Registrar cobro')->color('primary')
                ->visible(fn (): bool => $this->puedeCobrar() && $this->c()->estado === 'por_cobrar' && ! $this->c()->cedida && $this->c()->tipo !== 'nota_credito')
                ->modalHeading('Registrar cobro')
                ->modalDescription(fn (): string => 'Llega a la cuenta corriente S/ '.number_format((float) app(CobranzaService::class)->desglose($this->c())['llega'], 2).'; la detracción, a su cuenta del Banco de la Nación.')
                ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'cuenta' => FinanzasService::CUENTAS[0]])
                ->schema([DatePicker::make('fecha')->label('Fecha del abono')->required()->format('Y-m-d'), $cuenta()])
                ->action(fn (array $data) => $this->hacer(fn () => app(FinanzasService::class)->cobrar($this->comprobante, CarbonImmutable::parse($data['fecha']), $data['cuenta']), 'Cobro registrado.')),
            ActionGroup::make([
                Action::make('cerrarCesion')->label('La entidad pagó al banco')->icon('heroicon-o-check-badge')
                    ->visible(fn (): bool => $this->puedeCobrar() && $this->c()->cedida && $this->c()->estado === 'por_cobrar')
                    ->modalDescription('La factura queda cobrada y entra lo que el banco había retenido.')
                    ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'cuenta' => FinanzasService::CUENTAS[0]])
                    ->schema([DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'), $cuenta()])
                    ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->cerrarFactoring($this->comprobante, CarbonImmutable::parse($data['fecha']), $data['cuenta']), 'Cesión cerrada: la factura quedó cobrada.')),
                Action::make('garantia')->label('Cobrar la garantía retenida')->icon('heroicon-o-shield-check')
                    ->visible(fn (): bool => $this->puedeCobrar() && $this->c()->garantia_estado === 'retenida' && $this->c()->estado === 'cobrado')
                    ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'cuenta' => FinanzasService::CUENTAS[0]])
                    ->schema([DatePicker::make('fecha')->label('Fecha del abono')->required()->format('Y-m-d'), $cuenta()])
                    ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->cobrarGarantia($this->comprobante, CarbonImmutable::parse($data['fecha']), $data['cuenta']), 'Garantía cobrada.')),
                Action::make('estadoCuenta')->label('Estado de cuenta del cliente (PDF)')->icon('heroicon-o-document-arrow-down')
                    ->url(fn (): string => route('finanzas.estado-cuenta', ['ruc' => $this->c()->ruc ?? '0']), shouldOpenInNewTab: true),
                Action::make('responsable')->label('Responsable de cobrarla')->icon('heroicon-o-user')->visible(fn (): bool => $this->puedeCobrar())
                    ->fillForm(fn (): array => ['responsable' => $this->c()->responsable_user_id])
                    ->schema([Select::make('responsable')->label('Responsable')->options(fn (): array => DB::table('users')->orderBy('name')->pluck('name', 'id')->all())->searchable()->required()])
                    ->action(fn (array $data) => $this->hacer(fn () => $this->c()->update(['responsable_user_id' => (int) $data['responsable']]), 'Responsable asignado.')),
            ])->label('Más')->icon('heroicon-o-ellipsis-horizontal')->iconButton()->color('gray'),
        ];
    }

    /** «Dar de baja» (en coral): anula la factura ante SUNAT con su motivo; su origen vuelve a «Listo para facturar». */
    private function bajaAction(): Action
    {
        return Action::make('baja')->label('Dar de baja')->icon('heroicon-o-no-symbol')->color('danger')->tooltip('Anula la factura ante SUNAT, con motivo')
            ->modalHeading('Dar de baja la factura')->modalSubmitActionLabel('Dar de baja')
            ->modalDescription('Se comunica la baja a SUNAT. La factura deja de cobrarse y lo que la originó vuelve a «Listo para facturar». Si ya tiene cobros, corrígela con una nota de crédito.')
            ->schema([TextInput::make('motivo')->label('Motivo')->required()->maxLength(200)->placeholder('Se emitió con el RUC equivocado')])
            ->action(fn (array $data) => $this->hacer(fn () => app(FacturasEmitidasService::class)->darDeBaja($this->comprobante, $data['motivo']), 'Factura dada de baja.'));
    }

    private function notaAction(): Action
    {
        return Action::make('nota')->label('Nota de crédito o débito')->icon('heroicon-o-document-minus')
            ->visible(fn (): bool => $this->puedeCobrar() && ! in_array($this->c()->tipo, ['nota_credito', 'nota_debito'], true))
            ->modalDescription('Sube el XML de la nota emitida en el facturador, o regístrala a mano. La de crédito baja lo por cobrar y el ingreso del proyecto.')
            ->fillForm(fn (): array => ['tipo' => 'nota_credito', 'motivo' => 'descuento', 'emision' => Calendario::hoy()])
            ->schema(self::esquemaNota())
            ->action(fn (array $data) => $this->hacer(fn () => self::registrarNota($this->comprobante, $data), 'Nota registrada.'));
    }

    /** El formulario de la nota (también lo usa «Nota de crédito» de Facturas emitidas, observación 26.3). */
    public static function esquemaNota(): array
    {
        return [
            Grid::make(2)->schema([
                Select::make('tipo')->label('Nota')->options(['nota_credito' => 'Nota de crédito', 'nota_debito' => 'Nota de débito'])->required(),
                Select::make('motivo')->label('Motivo')->options(CobranzaService::MOTIVOS_NOTA)->required(),
            ]),
            FileUpload::make('xml')->label('XML de la nota (opcional)')->acceptedFileTypes(['text/xml', 'application/xml'])->storeFiles(false)->live()
                ->afterStateUpdated(function ($state, $set): void {
                    if ($state instanceof TemporaryUploadedFile) {
                        try {
                            $x = app(LectorXmlFactura::class)->leer((string) file_get_contents($state->getRealPath()));
                            $set('serie', $x['serie_numero']);
                            $set('subtotal', ltrim($x['subtotal'], '-'));
                            $set('emision', $x['emision']);
                        } catch (RuntimeException $e) {
                            Notification::make()->warning()->title($e->getMessage())->send();
                        }
                    }
                }),
            Grid::make(3)->schema([
                TextInput::make('serie')->label('Número de la nota')->required()->placeholder('FC01-00000012'),
                TextInput::make('subtotal')->label('Monto sin IGV (S/)')->required()->numeric()->minValue(0.01),
                DatePicker::make('emision')->label('Emisión')->required()->format('Y-m-d'),
            ]),
            TextInput::make('detalle')->label('Detalle')->required()->maxLength(200)->placeholder('Descuento por pronto pago'),
        ];
    }

    public static function registrarNota(int $facturaId, array $data): void
    {
        app(CobranzaService::class)->nota($facturaId, $data['tipo'], $data['motivo'], $data['serie'], (string) $data['subtotal'], CarbonImmutable::parse($data['emision']), $data['detalle']);
    }

    private function factoringAction(): Action
    {
        $sim = fn (Get $get): ?array => filled($get('pct')) && filled($get('tasa')) && (int) $get('plazo') > 0
            ? app(CobranzaService::class)->simularFactoring($this->comprobante, (string) $get('pct'), (string) $get('tasa'), (int) $get('plazo')) : null;
        $s = fn ($m): string => 'S/ '.number_format((float) $m, 2);

        return Action::make('factoring')->label('Vender la factura (factoring)')->icon('heroicon-o-building-library')
            ->visible(fn (): bool => $this->puedeCobrar() && $this->c()->estado === 'por_cobrar' && ! $this->c()->cedida && $this->c()->tipo === 'factura')
            ->fillForm(fn (): array => ['pct' => '90', 'tasa' => '2.1', 'plazo' => 60, 'fecha' => Calendario::hoy(), 'cuenta' => FinanzasService::CUENTAS[0]])
            ->schema([
                TextInput::make('financiera')->label('Banco o financiera')->required()->maxLength(120),
                Grid::make(3)->schema([
                    TextInput::make('pct')->label('Adelanto (%)')->numeric()->required()->live(debounce: 400),
                    TextInput::make('tasa')->label('Tasa mensual (%)')->numeric()->required()->live(debounce: 400),
                    TextInput::make('plazo')->label('Plazo (días)')->numeric()->integer()->required()->live(debounce: 400),
                ]),
                Placeholder::make('simulacion')->hiddenLabel()->content(function (Get $get) use ($sim, $s): HtmlString {
                    $r = $sim($get);

                    if ($r === null) {
                        return new HtmlString('');
                    }

                    $proy = $this->c()->proyecto_id === null ? null : DB::table('proyectos')->where('id', $this->c()->proyecto_id)->value('codigo');

                    return new HtmlString('<div style="font-size:14px;line-height:1.7">Lo que llegaría a la cuenta: <b>'.$s($r['base']).'</b><br>Adelanto del banco: <b>'.$s($r['adelanto']).'</b><br>'
                        .'Costo financiero: <b style="color:#C2453C">− '.$s($r['costo']).'</b>'.($proy && $r['margen_antes'] !== null
                            ? "<br>El costo se carga al proyecto {$proy}: su margen baja de {$r['margen_antes']} % a {$r['margen_despues']} %." : '').'</div>');
                }),
                Grid::make(2)->schema([
                    DatePicker::make('fecha')->label('Fecha de la cesión')->required()->format('Y-m-d'),
                    Select::make('cuenta')->label('Cuenta del adelanto')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->required(),
                ]),
            ])
            ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->ceder($this->comprobante, $data['financiera'], (string) $data['pct'], (string) $data['tasa'], (int) $data['plazo'],
                CarbonImmutable::parse($data['fecha']), $data['cuenta']), 'Factura cedida: el costo financiero se cargó al proyecto.'));
    }

    // ── Acciones dentro de la ficha ─────────────────────────────────────────────────────────────────────────────

    public function faseAction(): Action
    {
        return Action::make('fase')->label('Marcar fase')->size('sm')->color('gray')->icon('heroicon-o-pencil-square')->visible(fn (): bool => $this->puedeCobrar())
            ->modalDescription('Mira el expediente en la consulta del MEF (pide captcha) y anota la fase con la fecha que ves. Al marcar «Girado», Mien avisa.')
            ->fillForm(fn (array $arguments): array => ['fase' => $arguments['fase'] ?? null, 'fecha' => Calendario::hoy(), 'expediente' => $this->c()->expediente_siaf,
                'unidad' => app(CobranzaService::class)->datosConsulta($this->c())['unidad']])
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('expediente')->label('Expediente SIAF')->maxLength(10)->placeholder('0004821'),
                    TextInput::make('unidad')->label('Unidad ejecutora (de la entidad)')->maxLength(6)->placeholder('300712')->helperText('Se guarda en el contrato: sirve para todas sus facturas.'),
                ]),
                Select::make('fase')->label('Fase')->options(CobranzaService::FASES)->required(),
                DatePicker::make('fecha')->label('Fecha (vacía para quitarla)')->format('Y-m-d'),
            ])
            ->action(fn (array $data) => $this->hacer(function () use ($data): void {
                app(CobranzaService::class)->expediente($this->comprobante, $data['expediente'] ?? null);
                app(CobranzaService::class)->unidadEjecutora($this->comprobante, $data['unidad'] ?? null);
                app(CobranzaService::class)->marcarFase($this->comprobante, $data['fase'], filled($data['fecha']) ? CarbonImmutable::parse($data['fecha']) : null);
                DB::table('comprobantes')->where('id', $this->comprobante)->update(['siaf_consultado_at' => Calendario::ahora()]);
            }, 'Fase anotada.'));
    }

    public function requisitoAction(): Action
    {
        return Action::make('requisito')->label('Actualizar')->size('sm')->link()->visible(fn (): bool => $this->puedeCobrar())
            ->fillForm(fn (array $arguments): array => ['entregado' => DB::table('factura_requisitos')->where('id', $arguments['requisito'] ?? 0)->value('estado') === 'entregado',
                'nota' => DB::table('factura_requisitos')->where('id', $arguments['requisito'] ?? 0)->value('nota')])
            ->modalHeading(fn (array $arguments): string => (string) DB::table('factura_requisitos')->where('id', $arguments['requisito'] ?? 0)->value('nombre'))
            ->schema([
                Toggle::make('entregado')->label('Entregado a la entidad'),
                TextInput::make('nota')->label('Nota')->maxLength(150)->placeholder('firmada 14 nov · 3 adjuntas · lo pide la entidad'),
                FileUpload::make('archivo')->label('Archivo (opcional)')->storeFiles(false),
            ])
            ->action(fn (array $data, array $arguments) => $this->hacer(fn () => app(CobranzaService::class)->marcarRequisito((int) $arguments['requisito'], (bool) $data['entregado'], $data['nota'] ?? null,
                $data['archivo'] instanceof TemporaryUploadedFile ? $data['archivo'] : null), 'Requisito actualizado.'));
    }

    public function nuevoRequisitoAction(): Action
    {
        return Action::make('nuevoRequisito')->label('+ Requisito')->size('sm')->color('gray')->visible(fn (): bool => $this->puedeCobrar())
            ->schema([TextInput::make('nombre')->label('Requisito')->required()->maxLength(150)->placeholder('Constancia de capacitación')])
            ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->agregarRequisito($this->comprobante, $data['nombre']), 'Requisito agregado.'));
    }

    public function plantillaAction(): Action
    {
        return Action::make('plantilla')->label('Plantilla del contrato')->size('sm')->link()->visible(fn (): bool => $this->puedeCobrar() && $this->c()->contrato_id !== null)
            ->modalDescription('Lo que esta entidad pide para pagar: aparece solo en cada factura nueva de este contrato. Uno por línea.')
            ->fillForm(fn (): array => ['lista' => implode("\n", app(CobranzaService::class)->plantilla((int) $this->c()->contrato_id))])
            ->schema([Textarea::make('lista')->label('Requisitos')->rows(7)->required()])
            ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->guardarPlantilla((int) $this->c()->contrato_id, preg_split('/\R/', (string) $data['lista']) ?: []), 'Plantilla guardada para las próximas facturas.'));
    }

    public function descuentosAction(): Action
    {
        return Action::make('descuentos')->label('Descuentos de la entidad')->size('sm')->color('gray')->icon('heroicon-o-scissors')
            ->visible(fn (): bool => $this->puedeCobrar() && $this->c()->estado === 'por_cobrar')
            ->modalDescription('La retención del IGV (3 %) se calcula sola: solo si el cliente es agente de retención y la factura no lleva detracción.')
            ->fillForm(function (): array {
                $c = $this->c();
                $p = app(CobranzaService::class)->penalidadesPendientes($c);

                return ['penalidad' => bccomp((string) $c->penalidad, '0', 2) > 0 ? (string) $c->penalidad : $p['monto'], 'detalle' => $c->penalidad_detalle ?? $p['detalle'],
                    'garantia' => bccomp((string) $c->garantia_retenida, '0', 2) > 0];
            })
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make('penalidad')->label('Penalidad descontada (S/)')->numeric()->minValue(0)->required()->helperText('Propuesta: las penalidades del contrato aún no descontadas.'),
                    TextInput::make('detalle')->label('Detalle')->maxLength(200),
                ]),
                Toggle::make('garantia')->label('La entidad retiene el 10 % de garantía (en vez de carta fianza)'),
            ])
            ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->descuentos($this->comprobante, (string) $data['penalidad'], $data['detalle'] ?? null, (bool) $data['garantia']), 'Descuentos registrados.'));
    }

    public function gestionAction(): Action
    {
        return Action::make('gestion')->label('Registrar gestión')->size('sm')->icon('heroicon-o-chat-bubble-left-ellipsis')->visible(fn (): bool => $this->puedeCobrar())
            ->fillForm(fn (array $arguments): array => ['tipo' => $arguments['tipo'] ?? 'llamada', 'fecha' => Calendario::hoy(), 'monto' => (string) $this->c()->saldo])
            ->schema([
                Grid::make(2)->schema([
                    Select::make('tipo')->label('Gestión')->options(fn (): array => app(CobranzaService::class)->tiposDeGestion(soloActivos: true))->required()->live(),
                    DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                ]),
                Select::make('motivo')->label('Por qué no pagan')->options(fn (): array => app(CobranzaService::class)->motivosDeNoPago())->placeholder('Sin motivo'),
                Textarea::make('nota')->label('Qué pasó')->required()->rows(2)->placeholder('Llamada a Tesorería: «lo giran esta semana»'),
                Grid::make(2)->visible(fn (Get $get): bool => $get('tipo') === 'compromiso')->schema([
                    DatePicker::make('compromiso')->label('Pagará el')->format('Y-m-d')->required(fn (Get $get): bool => $get('tipo') === 'compromiso'),
                    TextInput::make('monto')->label('Monto (S/)')->numeric()->required(fn (Get $get): bool => $get('tipo') === 'compromiso'),
                ]),
            ])
            ->action(fn (array $data) => $this->hacer(fn () => app(CobranzaService::class)->gestionar($this->comprobante, $data['tipo'], $data['nota'], CarbonImmutable::parse($data['fecha']),
                filled($data['compromiso'] ?? null) ? CarbonImmutable::parse($data['compromiso']) : null, filled($data['monto'] ?? null) ? (string) $data['monto'] : null, filled($data['motivo'] ?? null) ? (int) $data['motivo'] : null), 'Gestión registrada.'));
    }

    public function volverA(): ?array
    {
        return [$this->volver[0], url($this->volver[1])];
    }
}
