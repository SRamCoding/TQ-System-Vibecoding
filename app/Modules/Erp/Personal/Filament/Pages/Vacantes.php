<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Services\DesgloseCifrasPersonal;
use App\Modules\Erp\Personal\Services\NecesidadesService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * MVP rápido (t7-personas). Observación 11.4.3 (MV-117, maqueta `lienzos/personas/demanda-seleccion.html`): una sola
 * pantalla de tarjetas, como Gerencia de proyectos. Cada tarjeta es una necesidad de gente que sale del cálculo de
 * demanda (MV-116), con su vacante adentro; cuatro cifras, chips por estado y buscador. Clic: el panel con la necesidad
 * y los candidatos (entrevistar, contratar, descartar con motivo); doble clic: la ficha de la vacante.
 */
final class Vacantes extends Page
{
    use FilaDeArranque;
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    protected static ?string $slug = 'vacantes';

    protected static ?string $title = 'Demanda y selección';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';

    protected string $view = 'personal::vacantes';

    /** El chip elegido: sin_vacante | buscando | probable | cubierta, o vacío para todas. MV-173: va en la dirección. */
    #[Url(except: '')]
    public string $filtro = '';

    public string $buscar = '';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonalService::PERMISO_VER);
    }

    /** MV-173: `?vacante=<id>` (desde un «De dónde sale») abre la ficha de ese pedido. */
    public function mount(): void
    {
        $id = request()->query('vacante');
        if (is_numeric($id)) {
            $this->defaultAction = 'fichaVacante';
            $this->defaultActionArguments = ['vacante' => (int) $id];
        }
    }

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasPersonal::class)->demanda((string) ($arguments['clave'] ?? ''));
    }

    /** Un chip se elige y, si se vuelve a tocar, se suelta (todas). */
    public function filtrar(string $filtro): void
    {
        $this->filtro = $this->filtro === $filtro ? '' : $filtro;
        $this->volverAPagina1();
    }

    /** @return array{tarjetas: list<array<string, mixed>>, cifras: array<string, int>, avisos: list<string>, cuentas: array<string, int>} */
    public function necesidades(): array
    {
        $n = app(NecesidadesService::class)->tarjetas();
        $buscar = mb_strtolower(trim($this->buscar));
        $n['cuentas'] = array_map(fn (string $e): int => count(array_filter($n['tarjetas'], fn (array $t): bool => $t['estado'] === $e)), array_combine(array_keys(NecesidadesService::ESTADOS), array_keys(NecesidadesService::ESTADOS)));
        $n['tarjetas'] = array_values(array_filter($n['tarjetas'], fn (array $t): bool => ($this->filtro === '' || $t['estado'] === $this->filtro)
            && ($buscar === '' || str_contains(mb_strtolower($t['categoria'].' '.$t['origen'].' '.$t['titulo']), $buscar))));

        return $n;
    }

    /** @return array<string, mixed>|null */
    private function tarjeta(string $clave): ?array
    {
        return collect(app(NecesidadesService::class)->tarjetas()['tarjetas'])->firstWhere('clave', $clave);
    }

    private static function puede(): bool
    {
        return auth()->user()?->can(PersonasService::PERMISO_PLANILLA) ?? false;
    }

    private function hacer(callable $paso, string $exito): void
    {
        try {
            $paso();
            Notification::make()->success()->title($exito)->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /**
     * MV-121: «Pedir personal» (la vacante, en pantalla «pedido de personal»). Desde una tarjeta sin pedido viene con la
     * categoría, el proyecto, la cantidad y la fecha puestas y el título dice lo que se pide («Pedir 2 técnicos para
     * PRY-2026-0005»); arriba, vacío, para lo que el sistema no detecta (un reemplazo, un puesto de oficina).
     */
    public function vacanteAction(): Action
    {
        return Action::make('vacante')->label('Pedir personal')->icon('heroicon-o-user-plus')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => self::tituloPedido($arguments))
            ->modalSubmitActionLabel('Pedir')
            ->fillForm(fn (array $arguments): array => ['categoria' => $arguments['categoria'] ?? null, 'proyecto' => $arguments['proyecto'] ?? null, 'cantidad' => $arguments['cantidad'] ?? 1, 'desde' => $arguments['desde'] ?? null])
            ->schema([Select::make('categoria')->label('Categoría')->options(fn (): array => DB::table('categorias_personal')->pluck('nombre', 'id')->all())->required(),
                Select::make('proyecto')->label('Proyecto')->placeholder('Para la empresa')->options(fn (): array => DB::table('proyectos')->orderBy('codigo')->pluck('codigo', 'id')->all()),
                TextInput::make('cantidad')->label('Cantidad')->numeric()->integer()->minValue(1)->required(), DatePicker::make('desde')->label('Desde')->required()->format('Y-m-d'), TextInput::make('perfil')->label('Perfil')->maxLength(300)])
            ->action(fn (array $data) => $this->hacer(fn () => app(PersonasService::class)->vacante((int) $data['categoria'], filled($data['proyecto'] ?? null) ? (int) $data['proyecto'] : null, (int) $data['cantidad'], $data['desde'], $data['perfil'] ?? null), 'Pedido de personal registrado.'));
    }

    public function candidatoAction(): Action
    {
        // MV-121: se agrega desde la tarjeta ámbar o su panel: ya sabe a qué pedido va, sin elegirlo de una lista.
        return Action::make('candidato')->label('Agregar candidato')->icon('heroicon-o-user')->color('gray')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => 'Agregar candidato'.(($d = self::describirPedido((int) ($arguments['vacante'] ?? 0))) === null ? '' : ' · '.$d))
            ->fillForm(fn (array $arguments): array => ['vacante' => $arguments['vacante'] ?? null])
            ->schema([Hidden::make('vacante')->required(),
                TextInput::make('nombres')->label('Nombres y apellidos')->required()->maxLength(150), TextInput::make('dni')->label('DNI')->required()->length(8),
                FileUpload::make('cv')->label('CV')->disk(PersonasService::DISCO_CV)->directory('personal/cv')->acceptedFileTypes(['application/pdf', 'image/*', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])->maxSize(10240),
                TextInput::make('nota')->label('Nota')->maxLength(300)])
            ->action(fn (array $data) => $this->hacer(fn () => app(PersonasService::class)->candidato((int) $data['vacante'], $data['nombres'], $data['dni'], $data['nota'] ?? null, $data['cv'] ?? null), 'Candidato agregado.'));
    }

    /** Clic en una tarjeta: la necesidad (de dónde sale) y los candidatos de su vacante, en el panel deslizante. */
    public function verNecesidadAction(): Action
    {
        return Action::make('verNecesidad')->slideOver()->modalWidth('lg')
            ->modalHeading(fn (array $arguments): string => ($t = $this->tarjeta((string) ($arguments['clave'] ?? ''))) === null ? 'Necesidad' : ucfirst($t['titulo']).' · '.$t['origen'])
            // Las acciones de cada candidato se abren encima del panel (acciones del modal): al cerrarlas, el panel sigue ahí.
            ->registerModalActions([$this->entrevistarAction(), $this->contratarAction(), $this->descartarAction(), $this->candidatoAction(), $this->vacanteAction()])
            ->modalContent(function (Action $action, array $arguments) {
                $t = $this->tarjeta((string) ($arguments['clave'] ?? ''));

                return view('personal::necesidad-detalle', ['action' => $action, 't' => $t, 'puede' => self::puede(),
                    'candidatos' => $t === null || $t['vacante_id'] === null ? collect() : DB::table('candidatos')->where('vacante_id', $t['vacante_id'])
                        ->orderByRaw("CASE estado WHEN 'contratado' THEN 0 WHEN 'entrevistado' THEN 1 WHEN 'postulante' THEN 2 ELSE 3 END")->orderBy('nombres')->get()]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    /** Doble clic en una tarjeta con vacante: la ficha de la vacante (sus datos, para corregirlos). */
    public function fichaVacanteAction(): Action
    {
        return Action::make('fichaVacante')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => 'Pedido de personal · '.(DB::table('vacantes as v')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')->where('v.id', $arguments['vacante'] ?? 0)->value('k.nombre') ?? ''))
            ->modalDescription(function (array $arguments): string {
                $v = DB::table('vacantes')->find($arguments['vacante'] ?? 0);

                if ($v === null) {
                    return '';
                }

                $n = DB::table('candidatos')->where('vacante_id', $v->id)->selectRaw("COUNT(*) AS t, COUNT(*) FILTER (WHERE estado = 'contratado') AS c")->first();

                return ($v->estado === 'cubierta' ? 'Cubierta' : 'Abierta').' desde el '.CarbonImmutable::parse($v->created_at)->format('d/m/Y')." · {$n->t} candidatos, {$n->c} contratados.";
            })
            ->fillForm(fn (array $arguments): array => (array) (DB::table('vacantes')->where('id', $arguments['vacante'] ?? 0)->first(['categoria_id as categoria', 'proyecto_id as proyecto', 'cantidad', 'desde', 'perfil']) ?? []))
            ->schema([Select::make('categoria')->label('Categoría')->options(fn (): array => DB::table('categorias_personal')->pluck('nombre', 'id')->all())->required(),
                Select::make('proyecto')->label('Proyecto')->placeholder('Para la empresa')->options(fn (): array => DB::table('proyectos')->orderBy('codigo')->pluck('codigo', 'id')->all()),
                TextInput::make('cantidad')->label('Cantidad')->numeric()->integer()->minValue(1)->required(), DatePicker::make('desde')->label('Desde')->required()->format('Y-m-d'), TextInput::make('perfil')->label('Perfil')->maxLength(300)])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(PersonasService::class)->editarVacante((int) $arguments['vacante'], (int) $data['categoria'], filled($data['proyecto'] ?? null) ? (int) $data['proyecto'] : null,
                (int) $data['cantidad'], $data['desde'], $data['perfil'] ?? null), 'Pedido de personal guardado.'));
    }

    public function entrevistarAction(): Action
    {
        return Action::make('entrevistar')->label('Entrevistar')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => 'Entrevista de '.DB::table('candidatos')->where('id', $arguments['candidato'] ?? 0)->value('nombres'))
            ->fillForm(fn (array $arguments): array => ['fecha' => Calendario::hoy(), 'entrevistador' => auth()->user()?->name, 'nota' => DB::table('candidatos')->where('id', $arguments['candidato'] ?? 0)->value('nota')])
            ->schema([DatePicker::make('fecha')->label('Fecha de la entrevista')->required()->format('Y-m-d'), TextInput::make('entrevistador')->label('Quién entrevistó')->required()->maxLength(150), TextInput::make('nota')->label('Nota')->maxLength(300)])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(PersonasService::class)->entrevistar((int) $arguments['candidato'], CarbonImmutable::parse($data['fecha']), $data['entrevistador'], $data['nota'] ?? null), 'Entrevista anotada.'));
    }

    public function contratarAction(): Action
    {
        return Action::make('contratar')->label('Contratar')->color('success')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => 'Contratar a '.DB::table('candidatos')->where('id', $arguments['candidato'] ?? 0)->value('nombres'))
            ->modalDescription('Su ficha laboral nace pidiendo su habilitación: SCTR, examen médico, inducción y las certificaciones de su categoría. Hasta tenerla completa no se le puede tarear.')
            ->fillForm(fn (): array => ['ingreso' => Calendario::hoy(), 'regimen' => 'onp'])
            ->schema([Select::make('sexo')->label('Sexo')->options(PersonalService::SEXOS)->required(), TextInput::make('remuneracion')->label('Remuneración mensual')->numeric()->required(),
                Select::make('regimen')->label('Régimen')->options(['onp' => 'ONP', 'afp' => 'AFP'])->required(), DatePicker::make('ingreso')->label('Ingreso')->required()->format('Y-m-d')])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(PersonasService::class)->contratar((int) $arguments['candidato'], (string) $data['remuneracion'], $data['regimen'], CarbonImmutable::parse($data['ingreso']), $data['sexo']),
                'Contratado. Su ficha laboral pide la habilitación completa.'));
    }

    public function descartarAction(): Action
    {
        return Action::make('descartar')->label('Descartar')->color('gray')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => 'Descartar a '.DB::table('candidatos')->where('id', $arguments['candidato'] ?? 0)->value('nombres'))
            ->schema([Select::make('motivo')->label('Motivo')->options(PersonasService::MOTIVOS_DESCARTE)->required()])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(PersonasService::class)->descartar((int) $arguments['candidato'], $data['motivo']), 'Candidato descartado.'));
    }

    /** «Pedir 2 técnicos para PRY-2026-0005», o «Pedir personal» si viene vacío. */
    private static function tituloPedido(array $a): string
    {
        $categoria = isset($a['categoria']) ? DB::table('categorias_personal')->where('id', $a['categoria'])->value('nombre') : null;
        if ($categoria === null) {
            return 'Pedir personal';
        }
        $n = max(1, (int) ($a['cantidad'] ?? 1));
        $proyecto = isset($a['proyecto']) ? DB::table('proyectos')->where('id', $a['proyecto'])->value('codigo') : null;

        return "Pedir {$n} ".app(NecesidadesService::class)->plural((string) $categoria, $n).($proyecto ? " para {$proyecto}" : ' para la empresa');
    }

    /** «Pedido de 2 técnicos para PRY-2026-0005», para decir a qué pedido va un candidato. */
    private static function describirPedido(int $vacante): ?string
    {
        $v = DB::table('vacantes as v')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')->leftJoin('proyectos as p', 'p.id', '=', 'v.proyecto_id')
            ->where('v.id', $vacante)->first(['k.nombre', 'v.cantidad', 'p.codigo']);

        return $v === null ? null : "pedido de {$v->cantidad} ".app(NecesidadesService::class)->plural($v->nombre, (int) $v->cantidad).($v->codigo ? " para {$v->codigo}" : ' para la empresa');
    }

    protected function getHeaderActions(): array
    {
        return [$this->vacanteAction()];
    }
}
