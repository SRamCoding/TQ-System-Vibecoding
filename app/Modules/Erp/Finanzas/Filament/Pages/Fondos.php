<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Finanzas\Models\Fondo;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\LectorDeNotas;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Observación 13.7 (MV-125): Fondos y rendiciones. Una tarjeta por fondo entregado (a quién, para qué proyecto, monto,
 * gastado, saldo, días abierto y la barra de lo gastado) con su estado (abierto, por rendir, rendido). Clic: el panel
 * con sus gastos, cada uno con su foto o comprobante y Aprobar / Observar; «Registrar gasto», «Leer nota por foto» y
 * «Rendir» viven en el panel; «Entregar fondo», arriba.
 */
final class Fondos extends Base
{
    protected static ?string $slug = 'fondos';

    protected static ?string $title = 'Fondos y rendiciones';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wallet';

    protected string $view = 'finanzas::tesoreria.fondos';

    /** todos | abierto | por_rendir | rendido */
    public string $filtro = 'todos';

    public function filtrar(string $filtro): void
    {
        $this->filtro = $this->filtro === $filtro ? 'todos' : $filtro;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $fondos = app(TesoreriaService::class)->fondos();
        $abiertos = array_filter($fondos, fn (array $f): bool => $f['estado'] !== 'rendido');
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $tarde = array_values(array_filter($abiertos, fn (array $f): bool => $f['tarde']));
        $rendidosMes = Fondo::query()->where('estado', 'rendido')->whereYear('updated_at', $hoy->year)->whereMonth('updated_at', $hoy->month)->pluck('id')->all();

        return [
            'fondos' => array_values(array_filter($fondos, fn (array $f): bool => $this->filtro === 'todos' || $f['estado'] === $this->filtro)),
            'cuentas' => ['todos' => count($fondos)] + array_map(fn (string $e): int => count(array_filter($fondos, fn (array $f): bool => $f['estado'] === $e)), ['abierto' => 'abierto', 'por_rendir' => 'por_rendir', 'rendido' => 'rendido']),
            'cifras' => [
                'abierto' => ['monto' => array_sum(array_map(fn (array $f): float => (float) $f['monto'], $abiertos)), 'n' => count($abiertos)],
                'por_rendir' => ['n' => count(array_filter($fondos, fn (array $f): bool => $f['estado'] === 'por_rendir')), 'gastos' => array_sum(array_column($fondos, 'por_aprobar'))],
                'tarde' => ['n' => count($tarde), 'quien' => $tarde === [] ? null : $tarde[0]['responsable'].' · '.$tarde[0]['dias'].' días'],
                'rendido' => ['monto' => array_sum(array_map(fn (array $f): float => in_array($f['id'], $rendidosMes, true) ? (float) $f['gastado'] : 0.0, $fondos)), 'n' => count($rendidosMes)],
            ],
            'puede' => self::puede(FinanzasService::PERMISO_PAGAR),
        ];
    }

    private static function fondoDe(array $a): ?Fondo
    {
        return Fondo::query()->find($a['fondo'] ?? 0);
    }

    public function verFondoAction(): Action
    {
        return Action::make('verFondo')->slideOver()->modalWidth('xl')
            ->modalHeading(fn (array $arguments): string => (string) (self::fondoDe($arguments)?->responsable ?? 'Fondo'))
            ->registerModalActions([$this->gastoAction(), $this->fotoAction(), $this->aprobarAction(), $this->observarAction(), $this->rendirAction()])
            ->modalContent(function (Action $action, array $arguments) {
                $f = collect(app(TesoreriaService::class)->fondos())->firstWhere('id', (int) ($arguments['fondo'] ?? 0));

                return view('finanzas::tesoreria.panel-fondo', ['action' => $action, 'f' => $f, 'gastos' => $f === null ? [] : app(TesoreriaService::class)->gastos($f['id']),
                    'puede' => self::puede(FinanzasService::PERMISO_PAGAR)]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    private function gastoAction(): Action
    {
        return Action::make('gasto')->label('Registrar gasto')->icon('heroicon-o-plus')->modalHeading(fn (array $arguments): string => 'Gasto de '.(self::fondoDe($arguments)?->codigo ?? ''))
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema(fn (array $arguments): array => [
                DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                TextInput::make('descripcion')->label('Gasto')->required()->maxLength(200),
                TextInput::make('comprobante')->label('Comprobante')->placeholder('B001-000123')->maxLength(60),
                TextInput::make('monto')->label('Monto (S/)')->numeric()->minValue(0.01)->required(),
                Select::make('partida')->label('Partida')->required()->options(fn (): array => Compras::partidasDe(self::fondoDe($arguments)?->proyecto_id)),
                FileUpload::make('foto')->label('Foto de la nota o comprobante')->image()->disk('adjuntos')->directory('finanzas/gastos')->maxSize(8192),
            ])
            ->action(function (array $arguments, array $data): void {
                $this->hacer(function () use ($arguments, $data): void {
                    $g = app(FinanzasService::class)->registrarGasto((int) $arguments['fondo'], CarbonImmutable::parse($data['fecha']), $data['descripcion'], $data['comprobante'] ?? null, (string) $data['monto'], (int) $data['partida']);
                    if (filled($data['foto'] ?? null)) {
                        $g->update(['foto_ruta' => $data['foto']]);
                    }
                }, 'Gasto registrado: falta aprobarlo.');
            });
    }

    private function fotoAction(): Action
    {
        return Action::make('foto')->label('Leer nota por foto')->icon('heroicon-o-sparkles')->color('gray')->modalHeading('Leer nota por foto')
            ->modalDescription('La IA lee la fecha, el comprobante, el gasto y el monto; queda por aprobar para que lo revises.')
            ->schema(fn (array $arguments): array => [
                Select::make('partida')->label('Partida')->required()->options(fn (): array => Compras::partidasDe(self::fondoDe($arguments)?->proyecto_id)),
                FileUpload::make('foto')->label('Foto de la nota')->image()->required()->disk('adjuntos')->directory('finanzas/gastos')->maxSize(8192),
            ])
            ->action(function (array $arguments, array $data): void {
                $disco = Storage::disk('adjuntos');
                $leido = app(LectorDeNotas::class)->leer((string) $disco->mimeType($data['foto']), (string) $disco->get($data['foto']));
                if ($leido === null || $leido['monto'] === null) {
                    Notification::make()->warning()->title('La IA no está configurada o no pudo leer la nota: regístrala con «Registrar gasto».')->send();

                    return;
                }
                $this->hacer(function () use ($arguments, $data, $leido): void {
                    $g = app(FinanzasService::class)->registrarGasto((int) $arguments['fondo'], CarbonImmutable::parse($leido['fecha'] ?? Calendario::hoy()), $leido['descripcion'] ?? 'Gasto leído de la foto',
                        $leido['comprobante'], (string) (float) str_replace(',', '.', $leido['monto']), (int) $data['partida'], true);
                    $g->update(['foto_ruta' => $data['foto']]);
                }, 'Leído por IA: revísalo y apruébalo.');
            });
    }

    private function aprobarAction(): Action
    {
        return Action::make('aprobar')->label('Aprobar')->color('success')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(FinanzasService::class)->aprobarGasto((int) $arguments['gasto']), 'Aprobado: es costo de su partida.'));
    }

    private function observarAction(): Action
    {
        return Action::make('observar')->label('Observar')->color('gray')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(TesoreriaService::class)->observarGasto((int) $arguments['gasto']), 'Gasto observado: no cuenta en lo gastado.'));
    }

    private function rendirAction(): Action
    {
        return Action::make('rendir')->label('Rendir fondo')->icon('heroicon-o-check-badge')->color('success')->requiresConfirmation()
            ->modalDescription('Lo no gastado vuelve a caja y el fondo queda rendido.')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(FinanzasService::class)->rendir((int) $arguments['fondo'], CarbonImmutable::parse(Calendario::hoy())), 'Rendido: el saldo volvió a caja.'));
    }

    protected function getHeaderActions(): array
    {
        $proyectos = fn (): array => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_ejecucion', 'en_preparacion'])->selectRaw("p.id, p.codigo || ' · ' || p.nombre AS t")->pluck('t', 'p.id')->all();

        return [
            Action::make('fondo')->label('Entregar fondo')->icon('heroicon-o-plus')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_PAGAR))
                ->fillForm(fn (): array => ['tipo' => 'rendicion', 'fecha' => Calendario::hoy()])
                ->schema([
                    Select::make('proyecto')->label('Proyecto')->required()->options($proyectos),
                    Select::make('tipo')->label('Tipo')->options(['rendicion' => 'Rendición (viáticos, compras menores)', 'caja_chica' => 'Caja chica de obra'])->required(),
                    TextInput::make('responsable')->label('A quién')->required()->maxLength(150),
                    TextInput::make('monto')->label('Monto (S/)')->numeric()->minValue(0.01)->required(),
                    DatePicker::make('fecha')->label('Entregado el')->required()->format('Y-m-d'),
                ])
                ->action(fn (array $data) => $this->hacer(fn () => app(FinanzasService::class)->crearFondo((int) $data['proyecto'], $data['tipo'], $data['responsable'], (string) $data['monto'], CarbonImmutable::parse($data['fecha'])), 'Fondo entregado.')),
        ];
    }
}
