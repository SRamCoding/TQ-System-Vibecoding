<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Filament;

use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * MVP rápido (ficha t2-presupuesto-empresa): el presupuesto de la empresa del año, con los botones Registrar gasto
 * directo, Traspasar y Aprobar. Observación 16.2.4 (MV-143): arriba las cifras del año; chips por ciudad de la sede y
 * «Pasados»; una tarjeta por rubro y sede con su % usado; clic: su panel con los meses, sus gastos y sus traspasos.
 * «Ver como grilla de 12 meses» deja la vista de antes (la grilla y el comparativo).
 */
final class PresupuestoDeLaEmpresa extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'presupuesto-empresa';

    protected static ?string $title = 'Presupuesto de la empresa';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    /** MV-152: el año viene en la dirección (`?anio=2027`, desde el pendiente de fin de año); si no, el de hoy. */
    #[Url(except: 0)]
    public int $anio = 0;

    public function mount(): void
    {
        if ($this->anio < 2000) {
            $this->anio = (int) Calendario::ahora()->format('Y');
        }
    }

    #[Url(except: 'tarjetas')]
    public string $vista = 'tarjetas';

    /** Chip: '' (todas), una ciudad, 'Empresa' o 'pasados'. */
    #[Url(except: '')]
    public string $chip = '';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PresupuestoEmpresaService::PERMISO_VER);
    }

    private function servicio(): PresupuestoEmpresaService
    {
        return app(PresupuestoEmpresaService::class);
    }

    private function presupuesto(): ?object
    {
        return DB::table('presupuestos_empresa')->where('anio', $this->anio)->first();
    }

    public function getSubheading(): string
    {
        $p = $this->presupuesto();

        return $p === null ? "Sin presupuesto para {$this->anio}." : ($p->estado === 'aprobado' ? 'Aprobado (base) el '.CarbonImmutable::parse($p->aprobado_at)->format('d/m/Y').'' : 'En borrador');
    }

    public function content(Schema $schema): Schema
    {
        $hasta = $this->anio < (int) Calendario::ahora()->format('Y') ? 12 : (int) Calendario::ahora()->format('n');

        $tarjetas = View::make('presupuestos::empresa.tarjetas')->viewData(fn (): array => $this->datosTarjetas());

        return $schema->components($this->vista === 'grilla' ? [
            View::make('presupuestos::empresa.alternar')->viewData(['vista' => 'grilla']),
            EmbeddedTable::make(),
            View::make('presupuestos::empresa.comparativo')->viewData(['filas' => $this->servicio()->comparativo($this->anio, $hasta)]),
        ] : [$tarjetas]);
    }

    /** @return array<string, mixed> */
    private function datosTarjetas(): array
    {
        $lineas = $this->servicio()->porLinea($this->anio);
        $mes = $this->anio < (int) Calendario::ahora()->format('Y') ? 12 : (int) Calendario::ahora()->format('n');
        $suma = fn (array $ls, string $k, ?int $hasta = null, ?int $solo = null): string => array_reduce($ls, fn (string $a, array $l): string => bcadd($a, $solo !== null ? $l['meses'][$solo - 1][$k]
            : ($hasta === null ? $l[$k] : array_reduce(array_slice($l['meses'], 0, $hasta), fn (string $b, array $m): string => bcadd($b, $m[$k], 2), '0')), 2), '0');
        $ciudades = array_values(array_unique(array_column($lineas, 'ciudad')));
        $visibles = array_values(array_filter($lineas, fn (array $l): bool => match (true) {
            $this->chip === '' => true, $this->chip === 'pasados' => $l['pct'] > 100, default => $l['ciudad'] === $this->chip
        }));

        return ['lineas' => $visibles, 'todas' => $lineas, 'ciudades' => $ciudades, 'mes' => $mes, 'chip' => $this->chip,
            // Lo esperado a hoy: los meses que pasaron y la parte del mes actual que va.
            'anual' => $suma($lineas, 'presupuestado'), 'gastado' => $suma($lineas, 'gastado'),
            'esperado' => $this->anio > (int) Calendario::ahora()->format('Y') ? '0' : bcadd($suma($lineas, 'presupuestado', $mes - 1), bcmul($suma($lineas, 'presupuestado', null, $mes), (string) round($this->anio < (int) Calendario::ahora()->format('Y') ? 1 : Calendario::ahora()->day / Calendario::ahora()->daysInMonth, 4), 2), 2),
            'mesPres' => $suma($lineas, 'presupuestado', null, $mes), 'mesGasto' => $suma($lineas, 'gastado', null, $mes),
            'pasados' => count(array_filter($lineas, fn (array $l): bool => $l['pct'] > 100)), 'presupuesto' => $this->presupuesto()];
    }

    public function verComo(string $vista): void
    {
        $this->vista = $vista === 'grilla' ? 'grilla' : 'tarjetas';
    }

    public function elegirChip(string $chip): void
    {
        $this->chip = $this->chip === $chip ? '' : $chip;
    }

    /** Clic en una tarjeta: los meses del rubro (presupuesto contra gasto), sus gastos directos y sus traspasos. */
    public function lineaAction(): Action
    {
        return Action::make('linea')->slideOver()->modalWidth('2xl')
            ->modalHeading(fn (array $arguments): string => (string) (collect($this->servicio()->porLinea($this->anio))->firstWhere('id', (int) ($arguments['id'] ?? 0))['rubro'] ?? 'Rubro'))
            ->modalDescription(fn (array $arguments): string => (string) (collect($this->servicio()->porLinea($this->anio))->firstWhere('id', (int) ($arguments['id'] ?? 0))['sede'] ?? ''))
            ->modalContent(function (array $arguments) {
                $l = collect($this->servicio()->porLinea($this->anio))->firstWhere('id', (int) ($arguments['id'] ?? 0));

                return $l === null ? new HtmlString('<p>Ese rubro ya no está.</p>') : view('presupuestos::empresa.panel-linea', ['l' => $l, 'gastos' => $this->servicio()->gastosDeLinea($l['id'], $this->anio), 'traspasos' => $this->servicio()->traspasosDeLinea($l['id'])]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    public function table(Table $table): Table
    {
        $sedes = $this->servicio()->sedes();
        $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
        $columnas = [
            TextColumn::make('sede')->label('Sede')->state(fn (array $record): string => $sedes[$record['sede_id'] ?? 'empresa'] ?? '—')->weight('bold')
                ->description(fn (array $record): string => $record['rubro']),
        ];

        foreach ($meses as $i => $mes) {
            $col = sprintf('m%02d', $i + 1);
            $columnas[] = TextColumn::make($col)->label($mes)->alignEnd()->fontFamily('mono')->size('xs')->formatStateUsing(fn ($state): string => number_format((float) $state, 0));
        }

        $columnas[] = TextColumn::make('anio')->label('Año')->alignEnd()->fontFamily('mono')->weight('bold')
            ->state(fn (array $record): string => number_format(array_sum(array_map(fn (int $m): float => (float) $record[sprintf('m%02d', $m)], range(1, 12))), 2));

        return $table
            ->records(fn (): array => DB::table('presupuesto_empresa_lineas')->where('presupuesto_empresa_id', $this->presupuesto()?->id ?? 0)->orderByRaw('sede_id NULLS LAST')->orderBy('rubro')->get()
                ->map(fn (object $l): array => ['__key' => (string) $l->id, ...(array) $l])->all())
            ->paginated(false)
            ->heading("Presupuesto {$this->anio} por sede y rubro (S/)")
            ->columns($columnas)
            ->emptyStateHeading('Sin líneas');
    }

    protected function getHeaderActions(): array
    {
        $gestiona = fn (): bool => auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR) ?? false;
        $sedes = fn (): array => $this->servicio()->sedes();
        $lineas = fn (): array => DB::table('presupuesto_empresa_lineas')->where('presupuesto_empresa_id', $this->presupuesto()?->id ?? 0)->get()
            ->mapWithKeys(fn (object $l): array => [$l->id => ($sedes()[$l->sede_id ?? 'empresa'] ?? '—').' · '.$l->rubro])->all();
        $meses = array_combine(range(1, 12), ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre']);

        $hoy = (int) Calendario::ahora()->format('Y');

        return [
            // MV-152: el del año siguiente se prepara copiando el de este año con un ajuste; luego se aprueba.
            Action::make('otroAnio')->label(fn (): string => $this->anio === $hoy ? 'Presupuesto '.($hoy + 1) : 'Volver a '.$hoy)->color('gray')->icon('heroicon-o-calendar-days')
                ->url(fn (): string => '/presupuesto-empresa'.($this->anio === $hoy ? '?anio='.($hoy + 1) : '')),
            Action::make('preparar')->label(fn (): string => "Preparar el presupuesto de {$this->anio}")->icon('heroicon-o-document-duplicate')
                ->visible(fn (): bool => $gestiona() && $this->presupuesto() === null)
                ->modalDescription(fn (): string => DB::table('presupuestos_empresa')->where('anio', $this->anio - 1)->exists()
                    ? 'Se copia el presupuesto de '.($this->anio - 1).' rubro por rubro y mes por mes, con el ajuste que digas. Queda en borrador hasta que lo apruebes.'
                    : 'Se crea vacío, en borrador.')
                ->schema([TextInput::make('ajuste')->label('Ajuste sobre el año anterior (%)')->numeric()->default(5)->required()->minValue(-50)->maxValue(100)])
                ->action(function (array $data): void {
                    $antes = DB::table('presupuestos_empresa')->where('anio', $this->anio - 1)->value('id');
                    $this->servicio()->crear($this->anio, $antes === null ? null : (int) $antes, bcadd((string) $data['ajuste'], '0', 2));
                    Notification::make()->success()->title("Presupuesto de {$this->anio} en borrador. Revísalo y apruébalo.")->send();
                }),
            Action::make('gasto')->label('Registrar gasto directo')->icon('heroicon-o-banknotes')->visible($gestiona)->slideOver()
                ->modalDescription('Un gasto de la empresa, no de un proyecto: con su sede (obligatoria), su rubro y su centro de costo. Se compara con el saldo de la sede en el mes.')
                ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
                ->schema([
                    Select::make('sede')->label('Sede')->options($sedes)->required(),
                    Select::make('rubro')->label('Rubro')->options(array_combine(PresupuestoEmpresaService::RUBROS, PresupuestoEmpresaService::RUBROS))->required(),
                    Select::make('centro_costo_id')->label('Centro de costo')->options(fn (): array => DB::table('centros_costo')->orderBy('nombre')->pluck('nombre', 'id')->all())->required(),
                    TextInput::make('descripcion')->label('Descripción')->required()->maxLength(200),
                    TextInput::make('proveedor')->label('Proveedor')->required()->maxLength(150),
                    DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                    Grid::make(2)->schema([
                        TextInput::make('monto')->label('Comprometido (S/)')->numeric()->required()->minValue(0.01),
                        TextInput::make('ejecutado')->label('Ejecutado (S/)')->numeric()->default(0),
                    ]),
                    TextInput::make('motivo')->label('Motivo del exceso (si pasa el saldo)')->maxLength(300),
                ])
                ->action(function (array $data, Action $action): void {
                    try {
                        $this->servicio()->gastoDirecto($data['sede'] === 'empresa' ? null : (int) $data['sede'], $data['rubro'], (int) $data['centro_costo_id'], CarbonImmutable::parse($data['fecha']),
                            (string) $data['monto'], (string) ($data['ejecutado'] ?? '0'), $data['descripcion'], $data['proveedor'], $data['motivo'] ?? null);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title('Gasto registrado.')->send();
                }),
            Action::make('traspasar')->label('Traspasar')->icon('heroicon-o-arrows-right-left')->color('gray')->visible($gestiona)
                ->schema([
                    Select::make('desde')->label('Desde')->options($lineas)->required(),
                    Select::make('desde_mes')->label('Mes de origen')->options($meses)->required(),
                    Select::make('hacia')->label('Hacia')->options($lineas)->required(),
                    Select::make('hacia_mes')->label('Mes de destino')->options($meses)->required(),
                    TextInput::make('monto')->label('Monto (S/)')->numeric()->required()->minValue(0.01),
                    TextInput::make('motivo')->label('Motivo')->required()->maxLength(300),
                ])
                ->action(function (array $data): void {
                    try {
                        $this->servicio()->traspasar((int) $data['desde'], (int) $data['desde_mes'], (int) $data['hacia'], (int) $data['hacia_mes'], (string) $data['monto'], $data['motivo']);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Traspaso hecho.')->send();
                }),
            Action::make('aprobar')->label('Aprobar')->icon('heroicon-o-check-badge')->color('success')->requiresConfirmation()
                ->visible(fn (): bool => $gestiona() && $this->presupuesto()?->estado === 'borrador')
                ->modalDescription('La versión aprobada es la base: desde ahí controla el gasto y los cambios van por traspasos.')
                ->action(fn () => $this->servicio()->aprobar((int) $this->presupuesto()?->id)),
        ];
    }
}
