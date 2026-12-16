<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\DB;

/**
 * Observación 13.7 (MV-125): Servicios recurrentes (antes «Servicios con vigencia»: alquileres, seguros, SCTR,
 * internet). Tarjetas por servicio con su monto por periodo, su próximo pago y el vencimiento del contrato (ámbar si
 * vence en menos de 30 días, coral si ya venció) y «Orden del periodo» en la tarjeta.
 */
final class ServiciosRecurrentes extends Base
{
    use FilaDeArranque;
    use PaginaDeTarjetas;

    protected static ?string $slug = 'servicios-recurrentes';

    protected static ?string $title = 'Servicios recurrentes';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected string $view = 'finanzas::tesoreria.servicios';

    public const array TIPOS = ['sctr' => 'SCTR', 'poliza' => 'Póliza de seguro', 'alquiler' => 'Alquiler', 'licencia' => 'Licencia de software', 'suscripcion' => 'Suscripción o internet'];

    /** todos | vencen | este_mes */
    public string $filtro = 'todos';

    public function filtrar(string $filtro): void
    {
        $this->filtro = $this->filtro === $filtro ? 'todos' : $filtro;
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $servicios = app(TesoreriaService::class)->servicios();
        $vencen = fn (array $s): bool => $s['dias'] < TesoreriaService::DIAS_SERVICIO;

        return [
            'lista' => $this->paginarTarjetas(array_filter($servicios, fn (array $s): bool => match ($this->filtro) {
                'vencen' => $vencen($s), 'este_mes' => $s['este_mes'], default => true
            }), 'servicios'),
            'cuentas' => ['todos' => count($servicios), 'vencen' => count(array_filter($servicios, $vencen)), 'este_mes' => count(array_filter($servicios, fn (array $s): bool => $s['este_mes']))],
            'tipos' => self::TIPOS, 'puede' => self::puede(FinanzasService::PERMISO_PAGAR),
        ];
    }

    public function ordenAction(): Action
    {
        return Action::make('orden')->label('Orden del periodo')->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Orden del periodo · '.DB::table('servicios_vigencia')->where('id', $arguments['servicio'] ?? 0)->value('descripcion'))
            ->modalDescription('Se emite la orden de servicio del periodo, aprobada y conforme, en los gastos generales del proyecto o en su centro de costo; su factura llega a «Por pagar».')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(FinanzasService::class)->ordenDelPeriodo((int) $arguments['servicio'], CarbonImmutable::parse(Calendario::hoy())), 'Orden de servicio del periodo aprobada.'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('nuevo')->label('Nuevo servicio')->icon('heroicon-o-plus')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_PAGAR))
                ->schema([
                    Select::make('tipo')->label('Tipo')->options(self::TIPOS)->required(),
                    TextInput::make('proveedor')->label('Proveedor')->required(),
                    TextInput::make('descripcion')->label('Servicio')->required(),
                    Select::make('proyecto')->label('Proyecto (vacío: la empresa)')->options(fn (): array => DB::table('proyectos')->orderBy('codigo')->pluck('codigo', 'id')->all()),
                    Select::make('periodicidad')->label('Se paga')->options(['mensual' => 'Cada mes', 'anual' => 'Cada año', 'unico' => 'Una vez'])->required(),
                    TextInput::make('monto')->label('Monto del periodo (S/)')->numeric()->minValue(0.01)->required(),
                    DatePicker::make('desde')->label('Contrato desde')->required()->format('Y-m-d'),
                    DatePicker::make('hasta')->label('Contrato hasta')->required()->format('Y-m-d')->afterOrEqual('desde'),
                ])
                ->action(fn (array $data) => $this->hacer(fn () => app(FinanzasService::class)->crearServicio($data['tipo'], $data['proveedor'], $data['descripcion'], filled($data['proyecto'] ?? null) ? (int) $data['proyecto'] : null, null,
                    $data['periodicidad'], (string) $data['monto'], $data['desde'], $data['hasta']), 'Servicio registrado.')),
        ];
    }
}
