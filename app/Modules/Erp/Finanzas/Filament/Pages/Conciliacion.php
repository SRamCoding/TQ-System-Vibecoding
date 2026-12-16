<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\ConciliacionService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Observación 10.3 (lienzo `cobranza/Conciliacion.dc.html`, MV-110): los cobros que se concilian solos. Se sube el
 * estado de cuenta del banco y cada abono se propone contra su factura; «Confirmar los N» registra los cobros.
 */
final class Conciliacion extends Page
{
    use FilaDeArranque;

    protected static ?string $slug = 'conciliacion';

    protected static ?string $title = 'Conciliación bancaria';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected string $view = 'finanzas::conciliacion';

    public static function canAccess(): bool
    {
        return Base::puede(FinanzasService::PERMISO_VER);
    }

    public function lineas(): array
    {
        return app(ConciliacionService::class)->lineas();
    }

    public function ultimo(): ?object
    {
        $e = DB::table('extractos_bancarios')->orderByDesc('id')->first();

        if ($e !== null) {
            $e->total = DB::table('extracto_lineas')->where('extracto_id', $e->id)->count();
            $e->solas = DB::table('extracto_lineas')->where('extracto_id', $e->id)->where('propuesta', 'coincide')->count();
        }

        return $e;
    }

    private function hacer(\Closure $paso, string $exito): void
    {
        try {
            $r = $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(is_string($r) ? $r : $exito)->send();
    }

    protected function getHeaderActions(): array
    {
        $coinciden = fn (): array => array_column(array_filter($this->lineas(), fn (array $l): bool => $l['propuesta'] === 'coincide' && $l['comprobante_id'] !== null), 'id');

        return [
            Action::make('subir')->label('Subir estado de cuenta')->icon('heroicon-o-arrow-up-tray')->color('gray')->visible(fn (): bool => Base::puede(FinanzasService::PERMISO_FACTURAR))
                ->modalDescription('Excel (.xlsx) o CSV exportado del banco, con columnas de fecha, descripción y monto (o abono y cargo). Los cargos se ignoran.')
                ->fillForm(fn (): array => ['banco' => 'Banco Norte', 'cuenta' => FinanzasService::CUENTAS[0]])
                ->schema([
                    FileUpload::make('archivo')->label('Archivo')->required()->storeFiles(false)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
                    TextInput::make('banco')->label('Banco')->required()->maxLength(40),
                    Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->required(),
                ])
                ->action(fn (array $data) => $this->hacer(function () use ($data): string {
                    /** @var TemporaryUploadedFile $f */
                    $f = $data['archivo'];
                    $r = app(ConciliacionService::class)->importar($f->getRealPath(), $f->getClientOriginalName(), $data['banco'], $data['cuenta']);

                    return "{$r['lineas']} abonos leídos · {$r['nuevas']} nuevos para revisar".($r['lineas'] > $r['nuevas'] ? ' (los demás ya estaban)' : '').'.';
                }, '')),
            Action::make('confirmarTodos')->label(fn (): string => 'Confirmar los '.count($coinciden()))->icon('heroicon-o-check')->color('success')
                ->visible(fn (): bool => Base::puede(FinanzasService::PERMISO_FACTURAR) && $coinciden() !== [])
                ->requiresConfirmation()->modalDescription('Registra los cobros de los abonos que coinciden en monto y RUC o nombre.')
                ->action(fn () => $this->hacer(fn (): string => app(ConciliacionService::class)->confirmar($coinciden()).' cobros registrados y conciliados.', '')),
        ];
    }

    public function confirmarAction(): Action
    {
        return Action::make('confirmar')->label('Confirmar')->size('sm')->color('success')->visible(fn (): bool => Base::puede(FinanzasService::PERMISO_FACTURAR))
            ->action(fn (array $arguments) => $this->hacer(fn (): string => app(ConciliacionService::class)->confirmar([(int) $arguments['linea']]) === 1 ? 'Cobro registrado.' : 'Nada que confirmar.', ''));
    }

    public function asignarAction(): Action
    {
        return Action::make('asignar')->label('Asignar')->size('sm')->color('gray')->visible(fn (): bool => Base::puede(FinanzasService::PERMISO_FACTURAR))
            ->schema([
                Select::make('comprobante')->label('Factura')->searchable()->required()
                    ->options(fn (): array => DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('tipo', '!=', 'nota_credito')->orderBy('razon_social')
                        ->get(['id', 'serie_numero', 'razon_social', 'saldo'])->mapWithKeys(fn ($c): array => [$c->id => "{$c->serie_numero} · {$c->razon_social} · S/ ".number_format((float) $c->saldo, 2)])->all()),
                Select::make('destino')->label('Es')->options(['cobro' => 'Cobro de la factura', 'detraccion' => 'Su detracción'])->default('cobro')->required(),
            ])
            ->action(fn (array $data, array $arguments) => $this->hacer(fn () => app(ConciliacionService::class)->asignar((int) $arguments['linea'], (int) $data['comprobante'], $data['destino']), 'Asignada: confírmala.'));
    }

    public function ignorarAction(): Action
    {
        return Action::make('ignorar')->label('No es un cobro')->size('sm')->link()->color('gray')->visible(fn (): bool => Base::puede(FinanzasService::PERMISO_FACTURAR))
            ->action(fn (array $arguments) => $this->hacer(fn () => app(ConciliacionService::class)->ignorar((int) $arguments['linea']), 'Quitada de la lista.'));
    }
}
