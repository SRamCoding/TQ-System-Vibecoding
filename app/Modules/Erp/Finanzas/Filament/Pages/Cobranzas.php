<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\CarteraClientesService;
use App\Modules\Erp\Finanzas\Services\DesgloseCifrasCobranzas;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;

/**
 * Observación 25.9 (lienzo `cobranzas/Cobranzas.dc.html`): Cobranzas por cliente, no por factura. «¿Quién me debe, por
 * qué no ha pagado y qué hago hoy?». A la izquierda la caja de vistas (Por cliente · Por etapa) y los filtros (tipo de
 * cliente, antigüedad, gestión, moneda); arriba el buscador, «Enviar estados de cuenta» y «+ Registrar cobro»; la franja
 * del dinero con la barra de antigüedad (cada tramo filtra) y, al lado, lo que entra esta semana, lo cobrado en el mes y
 * los días que tardan en pagar. Cada cliente es una tarjeta con su tira de 5 fases y el siguiente paso; su nombre abre la
 * ficha del cliente. Antes (MV-021, MV-110) era la lista de facturas: la ficha de cada factura sigue igual.
 */
final class Cobranzas extends Base
{
    use FilaDeArranque;
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    protected static ?string $slug = 'cobranzas';

    protected static ?string $title = 'Cobranzas';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-hand-raised';

    protected string $view = 'finanzas::cobranzas';

    #[Url(except: 'cliente')]
    public string $vista = 'cliente';

    #[Url]
    public ?string $tipo = null;

    /** Un tramo de antigüedad (0_30 … mas_90) o «vencido» (desde el «De dónde sale» de lo vencido). */
    #[Url]
    public ?string $tramo = null;

    /** @var list<string> */
    #[Url]
    public array $gestion = [];

    /** @var list<string> */
    #[Url]
    public array $moneda = [];

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    /** Cada cifra de la franja abre su «De dónde sale» (MV-173). */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasCobranzas::class)->de((string) ($arguments['clave'] ?? ''));
    }

    public function elegir(string $filtro, ?string $valor): void
    {
        match ($filtro) {
            'vista' => $this->vista = $valor === 'etapa' ? 'etapa' : 'cliente',
            'tipo' => $this->tipo = $valor,
            'tramo' => $this->tramo = $valor === $this->tramo ? null : $valor,
            default => null,
        };
        $this->volverAPagina1();
    }

    public function limpiar(): void
    {
        $this->tipo = $this->tramo = null;
        $this->gestion = $this->moneda = [];
        $this->buscar = '';
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $d = app(CarteraClientesService::class)->portada(['tipo' => $this->tipo, 'tramo' => $this->tramo, 'gestion' => $this->gestion, 'moneda' => $this->moneda, 'buscar' => $this->buscar]);

        return $d + ['pagina' => $this->paginarTarjetas($d['clientes'], 'clientes'),
            'conFiltros' => $this->tipo !== null || $this->tramo !== null || $this->gestion !== [] || $this->moneda !== [] || $this->buscar !== ''];
    }

    protected function getHeaderActions(): array
    {
        return [$this->cobroAction(), $this->estadosAction()];
    }

    /** «+ Registrar cobro»: elige la factura (por cliente) y registra el abono, el cobro de siempre (FinanzasService::cobrar). */
    public function cobroAction(): Action
    {
        return self::accionCobro('cobro', null);
    }

    public static function accionCobro(string $nombre, ?string $clave): Action
    {
        return Action::make($nombre)->label('+ Registrar cobro')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_FACTURAR))
            ->modalHeading('Registrar cobro')->modalSubmitActionLabel('Registrar')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'cuenta' => FinanzasService::CUENTAS[0]])
            ->schema([
                Select::make('factura')->label('Factura')->required()->searchable()->options(function () use ($clave): array {
                    $op = [];

                    foreach (DB::table('comprobantes as c')->leftJoin('contratos as k', 'k.id', '=', 'c.contrato_id')->where('c.clase', 'venta')->where('c.estado', 'por_cobrar')
                        ->where('c.tipo', '!=', 'nota_credito')->where('c.cedida', false)->orderBy('c.razon_social')->orderBy('c.emision')
                        ->get(['c.id', 'c.serie_numero', 'c.razon_social', 'c.saldo', 'c.moneda', 'c.ruc', 'c.contrato_id', 'k.consorcio']) as $c) {
                        if ($clave === null || CarteraClientesService::claveDe($c) === $clave) {
                            $op[(string) $c->razon_social][$c->id] = $c->serie_numero.' · '.($c->moneda === 'PEN' ? 'S/ ' : 'US$ ').number_format((float) $c->saldo, 2);
                        }
                    }

                    return $clave === null ? $op : (array_values($op)[0] ?? []);
                }),
                DatePicker::make('fecha')->label('Fecha del abono')->required()->format('Y-m-d'),
                Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->required(),
            ])
            ->action(function (array $data, $livewire): void {
                $livewire->hacer(fn () => app(FinanzasService::class)->cobrar((int) $data['factura'], CarbonImmutable::parse($data['fecha']), $data['cuenta']), 'Cobro registrado.');
            });
    }

    /** «Enviar estados de cuenta»: el estado de cuenta de cada cliente, listo para mandarlo (el envío por correo llega más adelante). */
    public function estadosAction(): Action
    {
        return Action::make('estados')->label('Enviar estados de cuenta')->icon('heroicon-o-paper-airplane')
            ->modalHeading('Estados de cuenta')->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->modalDescription('El de cada cliente que nos debe, en PDF. Ábrelo y envíalo; el envío por correo desde aquí llega más adelante.')
            ->modalContent(fn (): HtmlString => new HtmlString('<div style="display:flex;flex-direction:column;gap:6px;font-size:14px">'.implode('', array_map(
                fn (array $c): string => '<a href="'.e(route('finanzas.estado-cuenta', ['ruc' => $c['ruc'] ?? '0'])).'" target="_blank" style="display:flex;justify-content:space-between;gap:12px;padding:8px 10px;border:1px solid rgb(9 9 11 / .09);border-radius:9px">'
                    .'<span>'.e($c['nombre']).'</span><span style="font-variant-numeric:tabular-nums;color:var(--gray-500)">S/ '.number_format((float) $c['debe'], 2).' · PDF</span></a>',
                app(CarteraClientesService::class)->portada()['clientes'])).'</div>'));
    }

    public function hacer(\Closure $paso, string $exito): void
    {
        parent::hacer($paso, $exito);
    }
}
