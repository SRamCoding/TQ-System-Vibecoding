<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Filament;

use App\Modules\Erp\Presupuestos\Services\DesgloseCifrasPresupuestoEmpresa;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Erp\Presupuestos\Services\RubrosEmpresaService;
use App\Modules\Nucleo\Cifras\SaldoEnTarjeta;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Iconos\Icono;
use App\Modules\Nucleo\Iconos\SugerenciaDeIcono;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use App\Modules\Nucleo\Tiempo\Periodo;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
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
    use TieneDeDondeSale;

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

        // Observación 21.9.6 (MV-186): `?clasificar=<id>` (desde «A vigilar» de Mien) abre «Pasar a su rubro».
        $clasificar = request()->query('clasificar');
        if (is_numeric($clasificar)) {
            $this->defaultAction = 'clasificar';
            $this->defaultActionArguments = ['id' => (int) $clasificar];
        }
        // MV-173: `?linea=<id>` (desde un «De dónde sale») abre el panel de ese rubro.
        $linea = request()->query('linea');
        if (is_numeric($linea)) {
            $this->defaultAction = 'linea';
            $this->defaultActionArguments = ['id' => (int) $linea];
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

    /** Observación 21.7 (MV-184): chip de estado y una línea en palabras, con la fecha escrita. */
    public function getSubheading(): Htmlable
    {
        $p = $this->presupuesto();
        $fecha = fn (?string $f): string => CarbonImmutable::parse((string) $f)->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
        $linea = match (true) {
            $p === null => "Aún no hay presupuesto para {$this->anio}",
            $p->estado === 'aprobado' => "Presupuesto {$this->anio}, aprobado el ".$fecha($p->aprobado_at),
            default => "Presupuesto {$this->anio}, todavía sin aprobar",
        };

        return new HtmlString(view('presupuestos::empresa.estado', ['estado' => $p?->estado, 'linea' => $linea])->render());
    }

    public function content(Schema $schema): Schema
    {
        $hasta = $this->anio < (int) Calendario::ahora()->format('Y') ? 12 : (int) Calendario::ahora()->format('n');

        $tarjetas = View::make('presupuestos::empresa.tarjetas')->viewData(fn (): array => $this->datosTarjetas());
        // MV-179: el selector de periodo de todo el sistema; un año cerrado queda de solo lectura.
        $periodo = View::make('nucleo::filament.periodo')->viewData(fn (): array => ['anio' => $this->anio, 'conDatos' => Periodo::aniosDe('presupuestos_empresa', 'anio', esAnio: true), 'soloLectura' => true]);

        return $schema->components($this->vista === 'grilla' ? [
            $periodo,
            View::make('presupuestos::empresa.alternar')->viewData(['vista' => 'grilla']),
            EmbeddedTable::make(),
            View::make('presupuestos::empresa.comparativo')->viewData(['filas' => $this->servicio()->comparativo($this->anio, $hasta)]),
        ] : [$periodo, $tarjetas]);
    }

    /** @return array<string, mixed> */
    private function datosTarjetas(): array
    {
        $lineas = $this->servicio()->porLinea($this->anio);
        $ciudades = array_values(array_unique(array_column($lineas, 'ciudad')));
        $visibles = array_values(array_filter($lineas, fn (array $l): bool => match (true) {
            $this->chip === '' => true, $this->chip === 'pasados' => $l['pct'] > 100, default => $l['ciudad'] === $this->chip
        }));

        // MV-173: las cifras salen de un solo cálculo, el mismo que usa su «De dónde sale».
        return ['lineas' => $visibles, 'todas' => $lineas, 'ciudades' => $ciudades, 'chip' => $this->chip, 'presupuesto' => $this->presupuesto()]
            + app(DesgloseCifrasPresupuestoEmpresa::class)->cifras($lineas, $this->anio);
    }

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasPresupuestoEmpresa::class)->de((string) ($arguments['clave'] ?? ''), $this->anio);
    }

    public function verComo(string $vista): void
    {
        $this->vista = $vista === 'grilla' ? 'grilla' : 'tarjetas';
    }

    public function elegirChip(string $chip): void
    {
        $this->chip = $this->chip === $chip ? '' : $chip;
    }

    /**
     * Observación 21.8 (MV-185): clic en una tarjeta, el panel de saldo del núcleo: la frase de qué pasó, las tres cifras,
     * el mes a mes en columnas, los cinco últimos gastos (con su origen y documento) y los traspasos. Pie: «Ver gastos en
     * la lista».
     */
    public function lineaAction(): Action
    {
        return Action::make('linea')->slideOver()->modalWidth('2xl')
            ->modalHeading(fn (array $arguments): string => 'Detalle del rubro')
            ->modalContent(function (array $arguments) {
                $p = $this->panelDeLinea((int) ($arguments['id'] ?? 0));

                return $p === null ? new HtmlString('<p>Ese rubro ya no está.</p>') : view('nucleo::filament.saldo.panel', ['p' => $p]);
            })
            ->extraModalFooterActions(fn (array $arguments): array => [
                // Observación 21.12 (MV-189): la que se pasó o va justa (95 % o más) recibe; la que tiene saldo de sobra, da.
                ...$this->accionesDeTraspaso((int) ($arguments['id'] ?? 0)),
                Action::make('verGastos')->label('Ver gastos en la lista')->color('gray')->icon('heroicon-o-list-bullet')
                    ->action(fn () => $this->replaceMountedAction('gastos', ['id' => (int) ($arguments['id'] ?? 0)])),
            ])
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    /**
     * Observación 21.12 (MV-189): el traspaso desde el panel. «Traspasar a esta línea» (95 % o más): esta línea y el mes
     * en curso como destino, y de dónde sacar: las líneas con más saldo libre ese mes, con cuánto tiene cada una (un clic
     * la pone como origen). «Mover saldo a otra línea»: esta línea como origen. Por dentro, el traspaso de siempre (monto,
     * motivo obligatorio, no saca más de lo que hay; el total del año no cambia). No en un año cerrado ni sin el permiso.
     *
     * @return list<Action>
     */
    private function accionesDeTraspaso(int $id): array
    {
        $l = collect($this->servicio()->porLinea($this->anio))->firstWhere('id', $id);
        $puede = (auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR) ?? false) && ! Periodo::cerrado($this->anio) && $this->presupuesto()?->estado === 'aprobado';
        if ($l === null || ! $puede) {
            return [];
        }
        $meses = array_combine(range(1, 12), array_map('ucfirst', SaldoEnTarjeta::MESES));
        $mesHoy = $this->anio === (int) Calendario::ahora()->format('Y') ? (int) Calendario::ahora()->format('n') : 1;
        $n = fn ($v): string => SaldoEnTarjeta::n($v);
        $hecho = function (array $data, int $desde, int $hacia, Action $action): void {
            try {
                $this->servicio()->traspasar($desde, (int) $data['desde_mes'], $hacia, (int) $data['hacia_mes'], bcadd((string) $data['monto'], '0', 2), (string) $data['motivo']);
            } catch (RuntimeException $e) {
                Notification::make()->danger()->title($e->getMessage())->send();
                $action->halt();
            }
            Notification::make()->success()->title('Traspaso hecho: queda en el historial de las dos líneas.')->send();
        };

        if ($l['pct'] >= 95) {
            return [Action::make('traspasarAqui')->label('Traspasar a esta línea')->icon('heroicon-o-arrow-down-on-square')->color('primary')
                ->modalHeading('Traspasar a '.$l['rubro'].' · '.$l['sede'])->modalWidth('lg')->modalSubmitActionLabel('Traspasar')
                ->modalDescription('Elige de qué línea sacar: arriba, las que tienen más saldo libre ese mes (lo presupuestado menos lo gastado).')
                ->fillForm(['hacia_mes' => $mesHoy, 'desde_mes' => $mesHoy, 'monto' => $l['pct'] > 100 ? bcsub($l['gastado'], $l['presupuestado'], 2) : null])
                ->schema([
                    Select::make('hacia_mes')->label('Mes de destino')->options($meses)->required()->live()->afterStateUpdated(fn ($state, Set $set) => $set('desde_mes', $state)),
                    Hidden::make('desde_mes'),
                    Radio::make('desde')->label('Sacar de')->required()
                        ->options(fn (Get $get): array => collect($this->saldosLibres((int) ($get('hacia_mes') ?: $mesHoy), $id))->take(6)
                            ->mapWithKeys(fn (array $x): array => [$x['id'] => $x['nombre'].' — libre '.$n($x['libre'])])->all())
                        ->helperText('Un clic la pone como origen.'),
                    TextInput::make('monto')->label('Monto (S/)')->numeric()->required()->minValue(0.01),
                    TextInput::make('motivo')->label('Motivo')->required()->maxLength(300),
                ])
                ->action(fn (array $data, Action $action) => $hecho($data, (int) $data['desde'], $id, $action))];
        }

        return [Action::make('moverSaldo')->label('Mover saldo a otra línea')->icon('heroicon-o-arrow-up-on-square')->color('primary')
            ->modalHeading('Mover saldo de '.$l['rubro'].' · '.$l['sede'])->modalWidth('lg')->modalSubmitActionLabel('Traspasar')
            ->fillForm(['desde_mes' => $mesHoy, 'hacia_mes' => $mesHoy])
            ->schema([
                Select::make('desde_mes')->label('Mes de origen')->options($meses)->required()->live()
                    ->helperText(fn (Get $get): string => 'Libre ese mes en esta línea: '.$n(collect($this->saldosLibres((int) ($get('desde_mes') ?: $mesHoy), null))->firstWhere('id', $id)['libre'] ?? '0')),
                Select::make('hacia')->label('Hacia')->required()->searchable()
                    ->options(fn (): array => collect($this->servicio()->porLinea($this->anio))->reject(fn (array $x): bool => $x['id'] === $id)->mapWithKeys(fn (array $x): array => [$x['id'] => $x['rubro'].' · '.$x['sede']])->all()),
                Select::make('hacia_mes')->label('Mes de destino')->options($meses)->required(),
                TextInput::make('monto')->label('Monto (S/)')->numeric()->required()->minValue(0.01),
                TextInput::make('motivo')->label('Motivo')->required()->maxLength(300),
            ])
            ->action(fn (array $data, Action $action) => $hecho($data, $id, (int) $data['hacia'], $action))];
    }

    /** @return list<array{id: int, nombre: string, libre: string}> las líneas con saldo libre en un mes, de más a menos */
    private function saldosLibres(int $mes, ?int $sin): array
    {
        return collect($this->servicio()->porLinea($this->anio))->reject(fn (array $x): bool => $x['id'] === $sin)
            ->map(fn (array $x): array => ['id' => $x['id'], 'nombre' => $x['rubro'].' · '.$x['sede'], 'libre' => bcsub($x['meses'][$mes - 1]['presupuestado'], $x['meses'][$mes - 1]['gastado'], 2)])
            ->filter(fn (array $x): bool => bccomp($x['libre'], '0', 2) > 0)->sortByDesc(fn (array $x): float => (float) $x['libre'])->values()->all();
    }

    /** Observación 21.9.6 (MV-186): pasar un gasto «por clasificar» a su rubro (con el sugerido por sus palabras). */
    public function clasificarAction(): Action
    {
        $gasto = fn (array $arguments): ?array => collect($this->servicio()->porClasificar())->firstWhere('id', (int) ($arguments['id'] ?? 0));

        return Action::make('clasificar')->modalWidth('lg')->modalHeading('Pasar a su rubro')->modalSubmitActionLabel('Pasar')
            ->visible(fn (): bool => auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR) ?? false)
            ->modalDescription(fn (array $arguments): string => ($g = $gasto($arguments)) === null ? 'Ese gasto ya tiene su rubro.'
                : "{$g['numero']} · {$g['descripcion']} · {$g['proveedor']} · {$g['fecha']} · S/ ".number_format((float) $g['monto'], 2)." ({$g['origen']}). Hoy está en «Otros gastos de la empresa».")
            ->fillForm(fn (array $arguments): array => ['rubro' => $gasto($arguments)['sugerido'] ?? null])
            ->schema([Select::make('rubro')->label('Rubro')->options(fn (): array => app(RubrosEmpresaService::class)->opciones())->searchable()->required()
                ->helperText('Viene sugerido por las palabras del gasto: confírmalo o elige otro.')])
            ->action(function (array $data, array $arguments, Action $action) use ($gasto): void {
                if ($gasto($arguments) === null) {
                    return;
                }
                try {
                    $this->servicio()->reclasificar((int) $arguments['id'], (int) $data['rubro']);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Listo: el gasto ya está en su rubro.')->send();
            });
    }

    /** Todos los gastos de una línea en el año («Ver los 46» y «Ver gastos en la lista»). */
    public function gastosAction(): Action
    {
        return Action::make('gastos')->slideOver()->modalWidth('2xl')
            ->modalHeading(function (array $arguments): string {
                $l = collect($this->servicio()->porLinea($this->anio))->firstWhere('id', (int) ($arguments['id'] ?? 0));

                return $l === null ? 'Gastos' : "Gastos de {$l['rubro']} · {$l['sede']} · {$this->anio}";
            })
            ->modalContent(fn (array $arguments) => view('presupuestos::empresa.gastos', ['gastos' => $this->servicio()->gastosDeLinea((int) ($arguments['id'] ?? 0), $this->anio)]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    /** @return array<string, mixed>|null los datos del panel de saldo de una línea */
    private function panelDeLinea(int $id): ?array
    {
        $l = collect($this->servicio()->porLinea($this->anio))->firstWhere('id', $id);
        if ($l === null) {
            return null;
        }
        $ahora = Calendario::ahora();
        $cerrado = $this->anio < (int) $ahora->format('Y');
        $hasta = $cerrado ? 12 : ($this->anio > (int) $ahora->format('Y') ? 0 : (int) $ahora->format('n'));
        $gastos = $this->servicio()->gastosDeLinea($id, $this->anio);
        $conMonto = array_filter($l['meses'], fn (array $m): bool => (float) $m['presupuestado'] > 0);
        $mensual = count($conMonto) === 12 && count(array_unique(array_column($conMonto, 'presupuestado'))) <= 3
            ? SaldoEnTarjeta::n(bcdiv($l['presupuestado'], '12', 2)).' al mes' : 'en '.count($conMonto).(count($conMonto) === 1 ? ' mes' : ' meses');

        return ['icono' => $l['icono'], 'lugar' => $l['sede'], 'titulo' => $l['rubro'], 'presupuestado' => $l['presupuestado'], 'gastado' => $l['gastado'], 'mensual' => $mensual,
            'ngastos' => count($gastos), 'meses' => $l['meses'], 'hasta' => $hasta, 'en_curso' => $cerrado ? null : ($hasta ?: null), 'anio_cerrado' => $cerrado,
            'gastos' => array_slice($gastos, 0, 5), 'total_gastos' => count($gastos), 'ver_todos' => "mountAction('gastos', { id: {$id} })",
            'traspasos' => $this->servicio()->traspasosDeLinea($id),
            'vacio_traspasos' => 'Sin traspasos este año. Si otra línea tiene saldo, puedes moverlo aquí con «Traspasar».'];
    }

    /** Observación 21.9 (MV-186): «Rubros» abre el catálogo en el panel lateral (solo quien formula el presupuesto). */
    public function rubrosAction(): Action
    {
        return Action::make('rubros')->label('Rubros')->icon('heroicon-o-squares-2x2')->color('gray')->link()
            ->visible(fn (): bool => auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR) ?? false)
            ->slideOver()->modalWidth('2xl')->modalHeading('Rubros del presupuesto de la empresa')
            ->modalDescription('Cada línea del presupuesto y cada gasto directo elige su rubro de esta lista. Un rubro con líneas o gastos no se borra: se desactiva.')
            ->registerModalActions([$this->rubroAction()])
            ->modalContent(fn (Action $action) => view('presupuestos::empresa.rubros', ['action' => $action, 'rubros' => app(RubrosEmpresaService::class)->lista()]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    /** Crear o editar un rubro: nombre, descripción e ícono (la IA lo sugiere por el nombre; la persona confirma). */
    public function rubroAction(): Action
    {
        $iconos = fn (): array => collect(Icono::cases())->mapWithKeys(fn (Icono $i): array => [$i->value => '<span style="display: inline-flex; align-items: center; gap: 8px">'
            .view('nucleo::iconos.rubro', ['icono' => $i, 'tam' => 18])->render().e($i->etiqueta()).'</span>'])->all();

        return Action::make('rubro')->modalWidth('lg')->modalSubmitActionLabel('Guardar')
            ->visible(fn (): bool => auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR) ?? false)
            ->modalHeading(fn (array $arguments): string => isset($arguments['id']) ? 'Editar el rubro' : 'Nuevo rubro')
            ->fillForm(function (array $arguments): array {
                $r = isset($arguments['id']) ? DB::table('rubros_empresa')->find((int) $arguments['id']) : null;

                return ['nombre' => $r?->nombre, 'descripcion' => $r?->descripcion, 'icono' => $r?->icono ?? Icono::POR_DEFECTO->value, 'elegido' => $r !== null];
            })
            ->schema([
                TextInput::make('nombre')->label('Nombre')->required()->maxLength(120)->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                        if ($get('elegido')) {
                            return;
                        }
                        $s = app(SugerenciaDeIcono::class)->para((string) $state);
                        $set('icono', $s['icono']->value);
                        $set('sugerencia', ($s['por_ia'] ? 'La IA sugiere ' : 'Sugerido por el nombre: ').mb_strtolower($s['icono']->etiqueta()).'. Confírmalo o elige otro.');
                    }),
                Textarea::make('descripcion')->label('Descripción')->rows(2)->maxLength(200),
                Select::make('icono')->label('Ícono')->options($iconos)->allowHtml()->searchable()->required()->live()
                    ->afterStateUpdated(fn (Set $set) => $set('elegido', true))
                    ->helperText(fn (Get $get): ?string => $get('sugerencia')),
                Hidden::make('elegido'),
                Hidden::make('sugerencia'),
            ])
            ->action(function (array $data, array $arguments, Action $action): void {
                try {
                    app(RubrosEmpresaService::class)->guardar(isset($arguments['id']) ? (int) $arguments['id'] : null, (string) $data['nombre'], $data['descripcion'] ?? null, $data['icono'] ?? null);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Rubro guardado.')->send();
            });
    }

    public function moverRubro(int $id, int $sentido): void
    {
        abort_unless(auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR), 403);
        app(RubrosEmpresaService::class)->mover($id, $sentido);
    }

    public function activarRubro(int $id, bool $activo): void
    {
        abort_unless(auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR), 403);
        try {
            app(RubrosEmpresaService::class)->activar($id, $activo);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function borrarRubro(int $id): void
    {
        abort_unless(auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR), 403);
        try {
            app(RubrosEmpresaService::class)->borrar($id);
            Notification::make()->success()->title('Rubro borrado.')->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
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
            ->records(fn (): array => DB::table('presupuesto_empresa_lineas as l')->join('rubros_empresa as r', 'r.id', '=', 'l.rubro_id')->where('l.presupuesto_empresa_id', $this->presupuesto()?->id ?? 0)
                ->orderByRaw('l.sede_id NULLS LAST')->orderBy('r.orden')->select('l.*', 'r.nombre as rubro')->get()
                ->map(fn (object $l): array => ['__key' => (string) $l->id, ...(array) $l])->all())
            ->paginated(false)
            ->heading("Presupuesto {$this->anio} por sede y rubro (S/)")
            ->columns($columnas)
            ->emptyStateHeading('Sin líneas');
    }

    protected function getHeaderActions(): array
    {
        $gestiona = fn (): bool => auth()->user()?->can(PresupuestoEmpresaService::PERMISO_GESTIONAR) ?? false;
        // MV-179: en un año cerrado no se prepara, ni se aprueba, ni se traspasa.
        $formula = fn (): bool => $gestiona() && ! Periodo::cerrado($this->anio);

        return [
            $this->rubrosAction(),
            // MV-152: el del año siguiente se prepara copiando el de este año con un ajuste; luego se aprueba (MV-179: el año se
            // elige con el selector de periodo, que reemplaza el botón «Presupuesto <año siguiente>»).
            Action::make('preparar')->label('Formular')->modalHeading(fn (): string => "Formular el presupuesto de {$this->anio}")->icon('heroicon-o-document-duplicate')
                ->visible(fn (): bool => $formula() && $this->presupuesto() === null)
                ->modalDescription(fn (): string => DB::table('presupuestos_empresa')->where('anio', $this->anio - 1)->exists()
                    ? 'Se copia el presupuesto de '.($this->anio - 1).' rubro por rubro y mes por mes, con el ajuste que digas. Queda en borrador hasta que lo apruebes.'
                    : 'Se crea vacío, en borrador.')
                ->schema([TextInput::make('ajuste')->label('Ajuste sobre el año anterior (%)')->numeric()->default(5)->required()->minValue(-50)->maxValue(100)])
                ->action(function (array $data): void {
                    $antes = DB::table('presupuestos_empresa')->where('anio', $this->anio - 1)->value('id');
                    $this->servicio()->crear($this->anio, $antes === null ? null : (int) $antes, bcadd((string) $data['ajuste'], '0', 2));
                    Notification::make()->success()->title("Presupuesto de {$this->anio} en borrador. Revísalo y apruébalo.")->send();
                }),
            // Observación 21.6 (MV-183): sin «Registrar gasto directo»: el gasto entra por donde se mueve la plata.
            // Observación 21.12 (MV-189): «Traspasar» sale de aquí y vive en el panel de cada línea.
            Action::make('aprobar')->label('Aprobar')->icon('heroicon-o-check-badge')->color('success')->requiresConfirmation()
                ->visible(fn (): bool => $formula() && $this->presupuesto()?->estado === 'borrador')
                ->modalDescription('La versión aprobada es la base: desde ahí controla el gasto y los cambios van por traspasos.')
                ->action(fn () => $this->servicio()->aprobar((int) $this->presupuesto()?->id)),
        ];
    }
}
