<?php

declare(strict_types=1);

namespace App\Modules\Erp\Contratos\Filament\Resources\Contratos;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Models\GarantiaContrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use RuntimeException;

/**
 * Observación 6.11: los botones del contrato en un solo lugar, para la ficha (`VerContrato` y sus pestañas) y para el
 * panel deslizante de `/contratos`. Cada uno recibe cómo encontrar su contrato (`$contrato`, que puede leer los
 * argumentos de la acción) y qué hacer después de un éxito (`$despues`, p. ej. recargar la ficha).
 */
final class AccionesContrato
{
    /** @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function activar(Closure $contrato, ?Closure $despues = null, string $nombre = 'activar'): Action
    {
        return Action::make($nombre)->label('Completar y activar')->icon('heroicon-o-check-badge')->color('success')->slideOver()
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->modalHeading(fn (array $arguments): string => 'Completar y activar '.$contrato($arguments)->codigo)
            ->fillForm(fn (array $arguments): array => ['firma' => Calendario::hoy(), 'forma_pago' => $contrato($arguments)->forma_pago ?? '100 % a la conformidad', 'garantia' => $contrato($arguments)->garantia_meses ?? 24,
                'tope' => '10', 'factor' => ContratosService::factor($contrato($arguments)->plazo_dias)])
            ->schema([
                TextInput::make('numero')->label('N.° de contrato de la entidad')->required()->maxLength(80)->placeholder('Contrato N.° 045-2026-MPVN'),
                DatePicker::make('firma')->label('Fecha de firma')->required()->format('Y-m-d'),
                TextInput::make('forma_pago')->label('Forma de pago')->maxLength(200),
                TextInput::make('garantia')->label('Garantía técnica (meses)')->numeric()->integer(),
                Select::make('factor')->label('Factor F de la penalidad')->options(['0.40' => '0.40 (plazo hasta 60 días)', '0.25' => '0.25 (plazo mayor)'])->required(),
                TextInput::make('tope')->label('Tope de penalidad (%)')->numeric()->required(),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => app(ContratosService::class)->activar($contrato($arguments)->id, $data['numero'], CarbonImmutable::parse($data['firma']),
                $data['forma_pago'] ?? null, filled($data['garantia'] ?? null) ? (int) $data['garantia'] : null, (string) $data['tope'], $data['factor']), 'Contrato vigente: hitos programados.', $despues));
    }

    /** @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function penalidad(Closure $contrato, ?Closure $despues = null, string $nombre = 'penalidad'): Action
    {
        $s = fn (): ContratosService => app(ContratosService::class);

        return Action::make($nombre)->label('Aplicar penalidad')->icon('heroicon-o-exclamation-triangle')->color('danger')
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->modalDescription(fn (array $arguments): string => 'Penalidad diaria '.ContratoResource::soles($s()->penalidadDiaria($contrato($arguments))).'; nunca pasa el tope de '.ContratoResource::soles($s()->tope($contrato($arguments))).'.')
            ->fillForm(function (array $arguments) use ($contrato, $s): array {
                $c = $contrato($arguments);
                $vencido = $c->estado === 'vigente' ? -$s()->diasRestantes($c) : 0;

                return ['fecha' => Calendario::hoy(), 'dias' => $vencido > 0 ? $vencido : null, 'motivo' => $vencido > 0 ? "Atraso de {$vencido} días en la conformidad." : null];
            })
            ->schema([
                TextInput::make('dias')->label('Días de atraso')->numeric()->integer()->minValue(1)->required(),
                DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                TextInput::make('motivo')->label('Motivo')->required()->maxLength(300),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => $s()->aplicarPenalidad($contrato($arguments)->id, (int) $data['dias'], CarbonImmutable::parse($data['fecha']), $data['motivo']),
                'Penalidad aplicada: baja lo vendido del proyecto.', $despues));
    }

    /** @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function adenda(Closure $contrato, ?Closure $despues = null, string $nombre = 'adenda'): Action
    {
        return Action::make($nombre)->label('Registrar adenda')->icon('heroicon-o-document-plus')
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->fillForm(fn (array $arguments): array => ['fecha' => Calendario::hoy(), 'numero' => 'Adenda N.° '.($contrato($arguments)->adendas()->count() + 1), 'monto' => '0', 'dias' => 0])
            ->schema([
                TextInput::make('numero')->label('Número')->required()->maxLength(40),
                DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                TextInput::make('motivo')->label('Motivo')->required()->maxLength(300),
                TextInput::make('monto')->label('Monto adicional con IGV (negativo si es deductivo)')->numeric()->required(),
                TextInput::make('dias')->label('Días adicionales')->numeric()->integer()->required(),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => app(ContratosService::class)->registrarAdenda($contrato($arguments)->id, $data['numero'], CarbonImmutable::parse($data['fecha']),
                $data['motivo'], (string) $data['monto'], (int) $data['dias']), 'Adenda registrada: cambian el monto, el plazo y la penalidad diaria.', $despues));
    }

    /** @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function garantia(Closure $contrato, ?Closure $despues = null, string $nombre = 'garantia'): Action
    {
        return Action::make($nombre)->label('Registrar garantía')->icon('heroicon-o-shield-check')
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->fillForm(fn (array $arguments): array => ['tipo' => 'fiel_cumplimiento', 'monto' => app(ContratosService::class)->tope($contrato($arguments)), 'emision' => Calendario::hoy(),
                'vencimiento' => app(ContratosService::class)->fin($contrato($arguments))->addDays(30)->toDateString(), 'estado' => 'vigente'])
            ->schema([
                Select::make('tipo')->label('Tipo')->options(ContratosService::TIPOS_GARANTIA)->required(),
                TextInput::make('banco')->label('Banco')->required()->maxLength(120),
                TextInput::make('numero')->label('N.° de carta fianza')->maxLength(60),
                TextInput::make('monto')->label('Monto garantizado')->numeric()->required(),
                DatePicker::make('emision')->label('Emisión')->required()->format('Y-m-d'),
                DatePicker::make('vencimiento')->label('Vencimiento')->required()->format('Y-m-d'),
                TextInput::make('comision')->label('Comisión del banco')->numeric()->helperText('Se imputa a los gastos generales del proyecto.'),
                Select::make('estado')->label('Estado')->options(ContratosService::ESTADOS_GARANTIA)->required(),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => app(ContratosService::class)->registrarGarantia($contrato($arguments)->id, $data['tipo'], $data['banco'], $data['numero'] ?? null,
                (string) $data['monto'], CarbonImmutable::parse($data['emision']), CarbonImmutable::parse($data['vencimiento']), filled($data['comision'] ?? null) ? (string) $data['comision'] : null, $data['estado']),
                'Garantía registrada.', $despues));
    }

    /**
     * Observación 22.2 (MV-194): los botones que eran de la cabecera de la ficha y de sus pestañas, ahora en la hoja
     * del contrato (ventana al centro). Todos leen el contrato de los argumentos (`['contrato' => id]`).
     *
     * @param  Closure(array<string, mixed>): Contrato  $contrato
     */
    public static function culminar(Closure $contrato, string $nombre = 'culminar'): Action
    {
        return Action::make($nombre)->label('Culminar')->icon('heroicon-o-flag')->color('gray')->requiresConfirmation()
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->modalHeading(fn (array $arguments): string => 'Culminar '.$contrato($arguments)->codigo)
            ->action(fn (array $arguments) => self::hacer(fn () => app(ContratosService::class)->culminar($contrato($arguments)->id), 'Contrato culminado.', null));
    }

    /** @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function liquidar(Closure $contrato, string $nombre = 'liquidar'): Action
    {
        return Action::make($nombre)->label('Liquidar')->icon('heroicon-o-calculator')->color('primary')->requiresConfirmation()
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->modalDescription(function (array $arguments) use ($contrato): string {
                $l = app(ContratosService::class)->liquidacion($contrato($arguments));

                return 'Monto final '.ContratoResource::soles($l['monto_final']).' (vendido neto más reajustes '.ContratoResource::soles($l['reajustes']).') − facturado '.ContratoResource::soles($l['facturado'])
                    .' = saldo '.(bccomp($l['saldo'], '0', 2) >= 0 ? 'a favor de Techquk ' : 'a favor de la entidad ').ContratoResource::soles(ltrim($l['saldo'], '-')).'.'.($l['bloqueo'] === null ? '' : ' '.$l['bloqueo']);
            })
            ->action(fn (array $arguments) => self::hacer(fn () => app(ContratosService::class)->liquidar($contrato($arguments)->id, CarbonImmutable::parse(Calendario::hoy())), 'Contrato liquidado.', null));
    }

    /** @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function consorcio(Closure $contrato, string $nombre = 'consorcio'): Action
    {
        return Action::make($nombre)->label('Consorcio')->icon('heroicon-o-users')->color('gray')
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->fillForm(fn (array $arguments): array => ['consorcio' => $contrato($arguments)->consorcio, 'participacion' => $contrato($arguments)->participacion_pct, 'modo' => $contrato($arguments)->modo_consorcio ?? 'participacion'])
            ->schema([
                TextInput::make('consorcio')->label('Nombre del consorcio (vacío: sin consorcio)')->maxLength(150),
                TextInput::make('participacion')->label('Participación de Techquk (%)')->numeric()->required(),
                Select::make('modo')->label('Modo de registro')->options(['participacion' => 'Solo la participación de Techquk', 'todo' => 'Todo el contrato con porcentajes (Techquk es el operador)'])->required(),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => $contrato($arguments)->update(['consorcio' => $data['consorcio'] ?: null, 'participacion_pct' => $data['consorcio'] ? $data['participacion'] : 100,
                'modo_consorcio' => $data['consorcio'] ? $data['modo'] : null]), 'Guardado: lo vendido se calcula con la participación.', null));
    }

    /** Agregar (sin `hito` en los argumentos) o corregir un hito. @param  Closure(array<string, mixed>): Contrato  $contrato */
    public static function hito(Closure $contrato, string $nombre = 'hito'): Action
    {
        $hito = fn (array $arguments) => isset($arguments['hito']) ? $contrato($arguments)->hitos()->find((int) $arguments['hito']) : null;

        return Action::make($nombre)->label('Agregar hito')->icon('heroicon-o-plus')->color('gray')
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->modalHeading(fn (array $arguments): string => isset($arguments['hito']) ? 'Corregir el hito' : 'Agregar hito')
            ->fillForm(fn (array $arguments): array => ($h = $hito($arguments)) === null ? ['orden' => (int) $contrato($arguments)->hitos()->max('orden') + 1]
                : ['nombre' => $h->nombre, 'fecha_prevista' => $h->fecha_prevista->toDateString(), 'fecha_real' => $h->fecha_real?->toDateString(), 'orden' => $h->orden])
            ->schema([
                TextInput::make('nombre')->label('Hito')->required()->maxLength(150),
                DatePicker::make('fecha_prevista')->label('Prevista')->required()->format('Y-m-d'),
                DatePicker::make('fecha_real')->label('Cumplida el')->format('Y-m-d'),
                TextInput::make('orden')->label('Orden')->numeric()->integer()->required(),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => app(ContratosService::class)->guardarHito($contrato($arguments)->id, isset($arguments['hito']) ? (int) $arguments['hito'] : null, $data),
                'Hito guardado.', null));
    }

    /** Cambiar el estado (o renovar) una garantía (`['garantia' => id]`). */
    public static function estadoGarantia(string $nombre = 'estadoGarantia'): Action
    {
        $g = fn (array $arguments): GarantiaContrato => GarantiaContrato::query()->findOrFail((int) ($arguments['garantia'] ?? 0));

        return Action::make($nombre)->label('Cambiar estado')->icon('heroicon-o-arrow-path')->color('gray')
            ->visible(fn (): bool => ContratoResource::puede(ContratosService::PERMISO_GESTIONAR))
            ->modalHeading('Cambiar el estado de la garantía')
            ->fillForm(fn (array $arguments): array => ['estado' => $g($arguments)->estado, 'vencimiento' => $g($arguments)->vencimiento->toDateString()])
            ->schema([
                Select::make('estado')->label('Estado')->options(ContratosService::ESTADOS_GARANTIA)->required(),
                DatePicker::make('vencimiento')->label('Vencimiento (si se renovó)')->format('Y-m-d'),
            ])
            ->action(fn (array $data, array $arguments) => self::hacer(fn () => app(ContratosService::class)->cambiarEstadoGarantia($g($arguments)->id, $data['estado'],
                filled($data['vencimiento'] ?? null) ? CarbonImmutable::parse($data['vencimiento']) : null), 'Garantía actualizada.', null));
    }

    /** El contrato de los argumentos de la acción (`['contrato' => id]`). */
    public static function delArgumento(): Closure
    {
        return fn (array $arguments): Contrato => Contrato::query()->findOrFail((int) ($arguments['contrato'] ?? 0));
    }

    private static function hacer(Closure $paso, string $exito, ?Closure $despues): void
    {
        try {
            $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($exito)->send();

        if ($despues !== null) {
            $despues();
        }
    }
}
