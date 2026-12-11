<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Filament\Concerns\PanelFichaLaboral;
use App\Modules\Erp\Personal\Services\DesgloseCifrasPersonal;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * MVP rápido (t7-personas): la planilla del mes (MV-156: la pestaña se llama «Pagos del mes»). Sale de los contratos y del tareo; al cerrarla, las boletas, el archivo
 * para la declaración ante SUNAT (PLAME) y los asientos. Muestra la diferencia entre el costo real y el estándar por proyecto.
 */
final class Planilla extends Page implements HasTable
{
    use InteractsWithTable;
    use PanelFichaLaboral;
    use TieneDeDondeSale;

    // Observación 19.2 (MV-168): la caja «Remuneraciones» (antes la pestaña Pagos del mes); `/planilla` redirige aquí.
    protected static ?string $slug = 'remuneraciones';

    protected static ?string $title = 'Remuneraciones';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    #[Url]
    public ?string $periodo = null;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonasService::PERMISO_PLANILLA);
    }

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasPersonal::class)->remuneraciones((string) ($arguments['clave'] ?? ''), $this->planilla()?->id, (string) $this->periodo);
    }

    public function mount(): void
    {
        $this->periodo ??= (string) (DB::table('planillas')->orderByDesc('periodo')->value('periodo') ?? Calendario::ahora()->format('Y-m'));
    }

    private function planilla(): ?object
    {
        return DB::table('planillas')->where('periodo', $this->periodo)->first();
    }

    /** MV-156: las flechas del mes. */
    public function moverMes(int $paso): void
    {
        $this->periodo = CarbonImmutable::createFromFormat('Y-m-d', $this->periodo.'-01')->addMonthsNoOverflow($paso)->format('Y-m');
        $this->resetTable();
    }

    public function content(Schema $schema): Schema
    {
        $p = $this->planilla();

        // MV-168: la caja Remuneraciones (sin pestañas). MV-156: arriba el mes con sus flechas,
        // su estado y sus botones; tres cifras; la tabla y, debajo, el costo real de las horas contra el estándar.
        return $schema->components([
            Flex::make([
                View::make('personal::pagos-mes')->viewData(fn (): array => ['periodo' => (string) $this->periodo, 'estado' => $this->planilla()?->estado])->grow(),
                Actions::make($this->botones())->alignEnd()->grow(false),
            ])->from('md')->verticallyAlignCenter(),
            View::make('personal::pagos-cifras')->viewData(fn (): array => ['r' => app(PersonasService::class)->resumenPagosDelMes($this->planilla()?->id)]),
            EmbeddedTable::make(),
            View::make('personal::diferencia')->viewData(['filas' => $p === null ? [] : app(PersonasService::class)->diferenciaPorProyecto($p->id)]),
        ]);
    }

    public function table(Table $table): Table
    {
        $m = fn (string $c, string $l) => TextColumn::make($c)->label($l)->alignEnd()->fontFamily('mono')->formatStateUsing(fn ($state): string => number_format((float) $state, 2));

        return $table
            ->records(fn (): array => DB::table('planilla_lineas as l')->join('colaboradores as c', 'c.id', '=', 'l.colaborador_id')->where('l.planilla_id', $this->planilla()?->id ?? 0)
                ->orderBy('c.nombres')->get(['l.*', 'c.nombres', 'c.dni', 'c.foto_ruta', 'c.sexo'])
                ->map(fn (object $l): array => ['__key' => (string) $l->id, ...(array) $l, 'avatar' => PersonalService::avatar(['id' => $l->colaborador_id, 'nombres' => $l->nombres, 'foto_ruta' => $l->foto_ruta, 'sexo' => $l->sexo])])->all())
            ->paginated(false)
            ->columns([
                // MV-156: la foto chica y, debajo del nombre, las horas tareadas.
                ViewColumn::make('nombres')->label('Trabajador')->view('personal::trabajador-columna'),
                TextColumn::make('regimen')->label('Régimen')->formatStateUsing(fn (string $state): string => strtoupper($state)),
                $m('remuneracion', 'Remuneración'), $m('aporte', 'Aporte'), $m('neto', 'Neto'), $m('essalud', 'EsSalud 9 %'), $m('costo_empresa', 'Costo empresa'),
            ])
            // MV-124: clic en una persona, su panel ahí mismo, en su pestaña Pagos; la boleta, en PDF sin salir.
            ->recordAction('ficha')
            ->recordActions([
                $this->fichaAction('pagos'),
                Action::make('boleta')->label('Boleta')->color('gray')->icon('heroicon-o-document-text')->modalWidth('5xl')->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
                    ->modalHeading(fn (array $record): string => "Boleta de pago · {$this->periodo} · {$record['nombres']}")
                    ->modalContent(fn (array $record) => new HtmlString('<iframe src="'.e(url('personal/boleta/'.$record['id'])).'" title="Boleta" style="width: 100%; height: 75vh; border: 0; border-radius: 0.5rem; background: #fff"></iframe>')),
            ])
            ->emptyStateHeading('Sin calcular');
    }

    /** @return list<Action> MV-156: van junto al mes, no en la cabecera. */
    private function botones(): array
    {
        $abierta = fn (): bool => $this->planilla()?->estado !== 'cerrada';

        return [
            Action::make('calcular')->label('Calcular')->icon('heroicon-o-calculator')->visible($abierta)
                ->action(function (): void {
                    try {
                        app(PersonasService::class)->calcularPlanilla((string) $this->periodo);
                        Notification::make()->success()->title('Planilla calculada.')->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            Action::make('cerrar')->label('Cerrar planilla')->icon('heroicon-o-lock-closed')->color('success')->requiresConfirmation()->visible(fn (): bool => $abierta() && $this->planilla() !== null)
                ->modalDescription('Al cerrar quedan las boletas, el archivo PLAME y los asientos; ya no se recalcula.')
                ->action(fn () => app(PersonasService::class)->cerrarPlanilla((int) $this->planilla()?->id)),
            Action::make('plame')->label('Exportar a PLAME')->icon('heroicon-o-arrow-down-tray')->color('gray')->visible(fn (): bool => $this->planilla() !== null)
                ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                    $f = fopen('php://output', 'w');
                    foreach (DB::table('planilla_lineas as l')->join('colaboradores as c', 'c.id', '=', 'l.colaborador_id')->where('l.planilla_id', $this->planilla()?->id)->get() as $l) {
                        fwrite($f, implode('|', ['01', $l->dni, '0121', $l->remuneracion, '0601', $l->aporte, '0804', $l->essalud])."|\n");
                    }
                    fclose($f);
                }, 'plame-'.str_replace('-', '', (string) $this->periodo).'.txt')),
            Action::make('asientos')->label('Asientos')->icon('heroicon-o-document-text')->color('gray')->visible(fn (): bool => $this->planilla() !== null)
                ->action(fn (): StreamedResponse => response()->streamDownload(function (): void {
                    $t = DB::table('planilla_lineas')->where('planilla_id', $this->planilla()?->id)->selectRaw('SUM(remuneracion) r, SUM(aporte) a, SUM(neto) n, SUM(essalud) e')->first();
                    $f = fopen('php://output', 'w');
                    fwrite($f, "\xEF\xBB\xBF");
                    foreach ([['6211 Sueldos y salarios', $t->r, ''], ['6271 EsSalud', $t->e, ''], ['4031 EsSalud por pagar', '', $t->e], ['4032 ONP / 417 AFP por pagar', '', $t->a], ['4111 Remuneraciones por pagar', '', $t->n]] as $fila) {
                        fputcsv($f, $fila, ';');
                    }
                    fclose($f);
                }, 'asiento-planilla-'.$this->periodo.'.csv')),
        ];
    }
}
