<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Personal\Filament\Concerns\PanelFichaLaboral;
use App\Modules\Erp\Personal\Models\Colaborador;
use App\Modules\Erp\Personal\Services\DesgloseCifrasPersonal;
use App\Modules\Erp\Personal\Services\PersonalEnProyectosService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\TareoService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * Observación 22.7 (MV-199): Personal en proyectos mirado desde el proyecto. A la izquierda la columna de filtros (proyecto
 * de elección única con su aviso, semana, avisos, categoría, estado del proyecto y buscador); arriba la cabecera del
 * proyecto con cuatro cifras; abajo, según la vista «Personas · Tareo», las tarjetas de su gente (clic: su ficha de
 * Recursos humanos en una ventana al centro) o la cuadrícula del tareo de esa semana (MV-069, MV-070). La vista y los
 * filtros van en la dirección. Reemplaza las pestañas Asignación · Tareo de MV-067.
 */
final class Asignacion extends Page
{
    use FilaDeArranque;
    use PaginaDeTarjetas;
    use PanelFichaLaboral {
        fichaAction as protected fichaLaboralAction;
    }
    use TieneDeDondeSale;

    protected static ?string $slug = 'asignacion';

    protected static ?string $title = 'Personal en proyectos';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected string $view = 'personal::asignacion.pantalla';

    /** personas | tareo */
    #[Url(except: 'personas')]
    public string $vista = 'personas';

    #[Url]
    public ?int $proyecto = null;

    #[Url]
    public ?string $semana = null;

    /** @var list<string> */
    #[Url]
    public array $avisos = [];

    /** @var list<string> */
    #[Url]
    public array $categorias = [];

    /** @var list<string> vacío = en ejecución y por empezar */
    #[Url]
    public array $estados = [];

    #[Url(except: '')]
    public string $buscar = '';

    /** Tareo: persona | partida | hoy (la asistencia del día, en el celular). */
    #[Url(except: 'persona')]
    public string $agrupar = 'persona';

    public ?string $dia = null;

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonalService::PERMISO_VER);
    }

    public function mount(): void
    {
        $this->vista = $this->vista === 'tareo' ? 'tareo' : 'personas';
        $this->semana = CarbonImmutable::parse($this->semana ?? Calendario::hoy())->startOfWeek()->toDateString();
        $this->abrirSemana();
    }

    private function lunes(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->semana ?? Calendario::hoy())->startOfWeek();
    }

    private function puedeTarear(): bool
    {
        return auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false;
    }

    /** Una semana nueva se abre al llegar a ella y ya trae a la gente asignada (MV-069). */
    private function abrirSemana(): void
    {
        if ($this->vista === 'tareo' && $this->proyecto !== null && $this->puedeTarear()) {
            app(PersonalService::class)->semana($this->proyecto, $this->lunes());
        }
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        return once(fn (): array => app(PersonalEnProyectosService::class)->vista(['proyecto' => $this->proyecto, 'semana' => $this->lunes()->toDateString(),
            'avisos' => array_values($this->avisos), 'categorias' => array_values($this->categorias), 'estados' => array_values($this->estados), 'buscar' => $this->buscar]));
    }

    /** La cuadrícula del tareo: la del proyecto elegido o una por proyecto con gente esa semana. @return list<array<string, mixed>> */
    public function tareos(): array
    {
        $d = $this->datos();
        $ids = $this->proyecto !== null ? [$this->proyecto] : array_values(array_filter($d['visibles'], fn (int $id): bool => app(TareoService::class)->asignados($id, $this->lunes()) !== []
            || DB::table('tareos')->where('proyecto_id', $id)->where('semana', $this->lunes()->toDateString())->exists()));
        $buscar = mb_strtolower(trim($this->buscar));
        $salida = [];
        foreach ($ids as $id) {
            $g = app(TareoService::class)->cuadricula($id, $this->lunes(), $this->agrupar === 'partida' ? 'partida' : 'persona');
            if ($buscar !== '') {
                $g['filas'] = array_values(array_filter($g['filas'], fn (array $f): bool => str_contains(mb_strtolower($f['persona']['nombres']), $buscar)));
                $g['faltantes'] = array_values(array_filter($g['faltantes'], fn (array $p): bool => str_contains(mb_strtolower($p['nombres']), $buscar)));
            }
            $p = DB::table('proyectos')->where('id', $id)->first(['codigo', 'nombre']);
            $salida[] = [...$g, 'proyecto' => $id, 'codigo' => $p->codigo ?? '', 'nombre' => $p->nombre ?? '', 'puede' => $this->puedeTarear() && $g['abierta'],
                'partidas' => Compras::partidasDe($id), 'personas' => DB::table('colaboradores')->where('es_activo', true)->orderBy('nombres')->pluck('nombres', 'id')->all()];
        }

        return $salida;
    }

    // Los filtros: cada cambio vuelve a la página 1 (PaginaDeTarjetas) y queda en la dirección.

    public function elegirProyecto(?int $id): void
    {
        $this->proyecto = $id;
        $this->volverAPagina1();
        $this->abrirSemana();
    }

    public function elegirSemana(string $lunes): void
    {
        $this->semana = CarbonImmutable::parse($lunes)->startOfWeek()->toDateString();
        $this->volverAPagina1();
        $this->abrirSemana();
    }

    public function cambiarVista(string $vista): void
    {
        $this->vista = $vista === 'tareo' ? 'tareo' : 'personas';
        $this->abrirSemana();
    }

    public function limpiar(): void
    {
        $this->proyecto = null;
        $this->semana = CarbonImmutable::parse(Calendario::hoy())->startOfWeek()->toDateString();
        $this->avisos = $this->categorias = $this->estados = [];
        $this->buscar = '';
        $this->volverAPagina1();
    }

    /** Marca o desmarca una opción de Avisos, Categoría o Estado del proyecto (Estado vacío = en ejecución y por empezar). */
    public function alternar(string $grupo, string $valor): void
    {
        if (! in_array($grupo, ['avisos', 'categorias', 'estados'], true)) {
            return;
        }
        $lista = $grupo === 'estados' && $this->estados === [] ? PersonalEnProyectosService::ESTADOS_DE_ENTRADA : array_values($this->{$grupo});
        $lista = in_array($valor, $lista, true) ? array_values(array_diff($lista, [$valor])) : [...$lista, $valor];
        if ($grupo === 'estados') {
            sort($lista);
            $entrada = PersonalEnProyectosService::ESTADOS_DE_ENTRADA;
            sort($entrada);
            $lista = $lista === $entrada ? [] : $lista;
        }
        $this->{$grupo} = $lista;
        $this->volverAPagina1();
    }

    /** Observación 19.3 (MV-173): cada cifra de la cabecera abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasPersonal::class)->personalEnProyectos((string) ($arguments['clave'] ?? ''), $this->datos());
    }

    /** Clic en una tarjeta: la ficha de Recursos humanos, en una ventana al centro (no el panel del costado). */
    protected function fichaAction(string $pestana = 'datos'): Action
    {
        return $this->fichaLaboralAction($pestana)->slideOver(false)->modalWidth('3xl');
    }

    // El tareo (MV-069, MV-070): las mismas operaciones de siempre, ahora dentro de esta pantalla.

    private function intentar(Closure $paso, ?string $listo = null): void
    {
        try {
            $paso();
            if ($listo !== null) {
                Notification::make()->success()->title($listo)->send();
            }
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function celda(int $linea, string $dia, string $horas): void
    {
        $this->intentar(fn () => app(TareoService::class)->celda($linea, $dia, $horas));
    }

    public function llenarFila(int $linea): void
    {
        $this->intentar(fn () => app(TareoService::class)->llenarFila($linea));
    }

    public function cambiarPartida(int $linea, string $partida): void
    {
        if ($partida !== '') {
            $this->intentar(fn () => app(TareoService::class)->cambiarPartida($linea, (int) $partida));
        }
    }

    public function quitarFila(int $linea): void
    {
        $this->intentar(fn () => app(TareoService::class)->quitarFila($linea));
    }

    public function agregarFila(int $proyecto, string $persona, string $partida): void
    {
        if ($persona === '' || $partida === '') {
            Notification::make()->warning()->title('Elige la persona y la partida.')->send();

            return;
        }
        $this->intentar(fn () => app(TareoService::class)->nuevaFila($this->tareoId($proyecto), (int) $persona, (int) $partida));
    }

    public function asistencia(int $proyecto, int $persona, bool $vino): void
    {
        $this->intentar(fn () => app(TareoService::class)->asistencia($this->tareoId($proyecto), $persona, $this->diaElegido(), $vino));
    }

    public function poner(string $campo, string $valor): void
    {
        match ($campo) {
            'agrupar' => $this->agrupar = in_array($valor, ['partida', 'hoy'], true) ? $valor : 'persona',
            'dia' => $this->dia = isset(TareoService::DIAS[$valor]) ? $valor : null,
            default => null,
        };
    }

    public function diaElegido(): string
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());

        return $this->dia ?? ($hoy->between($this->lunes(), $this->lunes()->addDays(6)) ? array_keys(TareoService::DIAS)[$hoy->dayOfWeekIso - 1] : 'lu');
    }

    private function tareoId(int $proyecto): int
    {
        return app(PersonalService::class)->semana($proyecto, $this->lunes())->id;
    }

    // Lo que usa también la ficha laboral (PanelFichaLaboral) para la foto y la jornada.

    /** MV-069: la jornada, horas de Lu a Do (0 = no trabaja ese día). */
    public static function campoJornada(): Grid
    {
        return Grid::make(7)->schema(collect(TareoService::DIAS)->map(fn (string $e, string $d) => TextInput::make("jornada.{$d}")->label($e)->numeric()->minValue(0)->maxValue(16)->default('0')->suffix('h'))->values()->all());
    }

    public static function campoFoto(): FileUpload
    {
        return FileUpload::make('foto')->label('Foto')->image()->required()->imageEditor()->imageCropAspectRatio('1:1')->automaticallyOpenImageEditorForAspectRatio()
            ->automaticallyResizeImagesToWidth('400')->automaticallyResizeImagesToHeight('400')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5 * 1024)->storeFiles(false);
    }

    public static function guardarFoto(int $id, mixed $archivo): void
    {
        $archivo = is_array($archivo) ? reset($archivo) : $archivo;
        if (! $archivo instanceof TemporaryUploadedFile) {
            return;
        }
        app(PersonalService::class)->cambiarFoto($id, (string) $archivo->get(), $archivo->guessExtension() ?: 'jpg');
        Notification::make()->success()->title('Foto guardada.')->send();
    }

    protected function getHeaderActions(): array
    {
        $puede = fn (): bool => $this->puedeTarear();
        $abierta = fn (): bool => $this->vista === 'tareo' && $this->proyecto !== null && $this->puedeTarear()
            && DB::table('tareos')->where('proyecto_id', $this->proyecto)->where('semana', $this->lunes()->toDateString())->value('estado') === 'abierto';

        return [
            // MV-199: «Nuevo colaborador» vive solo en Recursos humanos; aquí se asigna, con el proyecto elegido ya puesto.
            Action::make('asignar')->label('Asignar persona')->icon('heroicon-o-plus')->visible(fn (): bool => $this->vista === 'personas' && $puede())
                ->fillForm(fn (): array => ['proyecto_id' => $this->proyecto, 'desde' => max(Calendario::hoy(), $this->lunes()->toDateString()), 'porcentaje' => 100])
                ->schema([
                    Select::make('colaborador_id')->label('Persona')->required()->searchable()->options(fn (): array => Colaborador::query()->where('es_activo', true)->orderBy('nombres')->pluck('nombres', 'id')->all()),
                    Select::make('proyecto_id')->label('Proyecto')->required()->searchable()->options(fn (): array => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')
                        ->where(fn ($q) => $q->whereIn('e.codigo', ['en_preparacion', 'en_ejecucion'])->orWhere('p.id', $this->proyecto))->orderBy('p.codigo')
                        ->selectRaw("p.id, p.codigo || ' · ' || p.nombre AS t")->pluck('t', 'p.id')->all()),
                    TextInput::make('porcentaje')->label('Dedicación (%)')->numeric()->integer()->required(),
                    DatePicker::make('desde')->label('Desde')->required(),
                    DatePicker::make('hasta')->label('Hasta'),
                ])
                ->action(function (array $data): void {
                    try {
                        $s = app(PersonalService::class);
                        $s->asignar((int) $data['colaborador_id'], (int) $data['proyecto_id'], (int) $data['porcentaje'], CarbonImmutable::parse($data['desde']), filled($data['hasta'] ?? null) ? CarbonImmutable::parse($data['hasta']) : null);
                        $total = $s->dedicacion((int) $data['colaborador_id'], CarbonImmutable::parse($data['desde']));
                        Notification::make()->{$total > 100 ? 'warning' : 'success'}()->title($total > 100 ? "Asignado, pero queda sobreasignado al {$total} %." : 'Asignado.')->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
            ActionGroup::make([
                Action::make('copiar')->label('Copiar la semana anterior')->icon('heroicon-o-document-duplicate')
                    ->action(fn () => $this->intentar(fn () => app(TareoService::class)->copiarAnterior($this->tareoId((int) $this->proyecto)), 'Semana anterior copiada.')),
                Action::make('rellenar')->label('Rellenar con la jornada')->icon('heroicon-o-sparkles')
                    ->action(fn () => $this->intentar(fn () => app(TareoService::class)->rellenar($this->tareoId((int) $this->proyecto)), 'Listo: las líneas que nadie tocó vienen de la jornada.')),
            ])->label('Más')->icon('heroicon-m-ellipsis-horizontal')->color('gray')->button()->visible($abierta),
            Action::make('cerrar')->label(fn (): string => 'Cerrar semana '.$this->lunes()->isoWeek())->icon('heroicon-o-lock-closed')
                ->visible(fn (): bool => $abierta() && (auth()->user()?->can(PersonalService::PERMISO_CERRAR) ?? false))
                ->slideOver()->modalWidth('md')->modalHeading(fn (): string => 'Cerrar la semana '.$this->lunes()->isoWeek())->modalSubmitActionLabel('Cerrar semana')
                ->modalContent(fn () => view('personal::tareo.cierre', ['r' => app(TareoService::class)->resumenCierre((int) $this->proyecto, $this->lunes())]))
                ->action(fn () => $this->intentar(fn () => app(PersonalService::class)->cerrar($this->tareoId((int) $this->proyecto), auth()->user()), 'Semana cerrada: las horas son costo del proyecto.')),
        ];
    }
}
