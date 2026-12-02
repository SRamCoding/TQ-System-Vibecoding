<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Services\DemandaService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (t7-personas). Observación 11.4 (MV-116): arriba las cifras (activos, libres, faltan este mes, vacantes
 * abiertas); la demanda real por categoría y por mes, desde proyectos, asignaciones y oportunidades, con la brecha y
 * «Abrir vacante»; debajo las vacantes en tarjetas por urgencia, con su embudo, y al hacer clic sus candidatos en el
 * panel deslizante (entrevistar, contratar, descartar con motivo).
 */
final class Vacantes extends Page
{
    protected static ?string $slug = 'vacantes';

    protected static ?string $title = 'Demanda y selección';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';

    protected string $view = 'personal::vacantes';

    /** abiertas | cubiertas | todas | id de un proyecto */
    public string $filtro = 'abiertas';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonalService::PERMISO_VER);
    }

    public function filtrar(string $filtro): void
    {
        $this->filtro = $filtro;
    }

    /** @return array<string, mixed> */
    public function demanda(): array
    {
        return app(DemandaService::class)->demanda();
    }

    /** @return list<array<string, mixed>> */
    public function tarjetas(): array
    {
        return app(PersonasService::class)->tarjetasVacantes($this->filtro);
    }

    /** @return array<string, string> los proyectos que tienen vacantes, para los chips */
    public function proyectosConVacantes(): array
    {
        return DB::table('vacantes as v')->join('proyectos as p', 'p.id', '=', 'v.proyecto_id')->distinct()->orderBy('p.codigo')->pluck('p.codigo', 'p.id')->mapWithKeys(fn ($c, $id): array => [(string) $id => $c])->all();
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

    /** «Nueva vacante» o «Abrir vacante» desde una brecha (con la categoría, el proyecto y la fecha ya puestos). */
    public function vacanteAction(): Action
    {
        return Action::make('vacante')->label('Nueva vacante')->icon('heroicon-o-plus')->visible(self::puede(...))
            ->modalHeading(fn (array $arguments): string => isset($arguments['categoria']) ? 'Abrir vacante' : 'Nueva vacante')
            ->fillForm(fn (array $arguments): array => ['categoria' => $arguments['categoria'] ?? null, 'proyecto' => $arguments['proyecto'] ?? null, 'cantidad' => $arguments['cantidad'] ?? 1, 'desde' => $arguments['desde'] ?? null])
            ->schema([Select::make('categoria')->label('Categoría')->options(fn (): array => DB::table('categorias_personal')->pluck('nombre', 'id')->all())->required(),
                Select::make('proyecto')->label('Proyecto')->placeholder('Para la empresa')->options(fn (): array => DB::table('proyectos')->orderBy('codigo')->pluck('codigo', 'id')->all()),
                TextInput::make('cantidad')->label('Cantidad')->numeric()->integer()->minValue(1)->required(), DatePicker::make('desde')->label('Desde')->required()->format('Y-m-d'), TextInput::make('perfil')->label('Perfil')->maxLength(300)])
            ->action(fn (array $data) => $this->hacer(fn () => app(PersonasService::class)->vacante((int) $data['categoria'], filled($data['proyecto'] ?? null) ? (int) $data['proyecto'] : null, (int) $data['cantidad'], $data['desde'], $data['perfil'] ?? null), 'Vacante abierta.'));
    }

    public function candidatoAction(): Action
    {
        return Action::make('candidato')->label('Agregar candidato')->icon('heroicon-o-user')->color('gray')->visible(self::puede(...))
            ->fillForm(fn (array $arguments): array => ['vacante' => $arguments['vacante'] ?? null])
            ->schema([Select::make('vacante')->label('Vacante')->required()->options(fn (): array => DB::table('vacantes as v')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')->leftJoin('proyectos as p', 'p.id', '=', 'v.proyecto_id')
                ->where('v.estado', 'abierta')->selectRaw("v.id, k.nombre || ' · ' || COALESCE(p.codigo, 'empresa') || ' · desde ' || to_char(v.desde, 'DD/MM/YYYY') AS t")->pluck('t', 'v.id')->all()),
                TextInput::make('nombres')->label('Nombres y apellidos')->required()->maxLength(150), TextInput::make('dni')->label('DNI')->required()->length(8),
                FileUpload::make('cv')->label('CV')->disk(PersonasService::DISCO_CV)->directory('personal/cv')->acceptedFileTypes(['application/pdf', 'image/*', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])->maxSize(10240),
                TextInput::make('nota')->label('Nota')->maxLength(300)])
            ->action(fn (array $data) => $this->hacer(fn () => app(PersonasService::class)->candidato((int) $data['vacante'], $data['nombres'], $data['dni'], $data['nota'] ?? null, $data['cv'] ?? null), 'Candidato agregado.'));
    }

    /** Clic en una tarjeta: sus candidatos en el panel deslizante. */
    public function verVacanteAction(): Action
    {
        return Action::make('verVacante')->slideOver()->modalWidth('lg')
            ->modalHeading(function (array $arguments): string {
                $v = DB::table('vacantes as v')->join('categorias_personal as k', 'k.id', '=', 'v.categoria_id')->leftJoin('proyectos as p', 'p.id', '=', 'v.proyecto_id')->where('v.id', $arguments['vacante'] ?? 0)->first(['k.nombre', 'p.codigo']);

                return $v === null ? 'Vacante' : "{$v->nombre} · ".($v->codigo ?? 'empresa');
            })
            // Las acciones de cada candidato se abren encima del panel (acciones del modal): al cerrarlas, el panel sigue ahí.
            ->registerModalActions([$this->entrevistarAction(), $this->contratarAction(), $this->descartarAction(), $this->candidatoAction()->label('Agregar candidato')])
            ->modalContent(fn (Action $action, array $arguments) => view('personal::vacante-detalle', ['action' => $action, 'v' => collect(app(PersonasService::class)->tarjetasVacantes('todas'))->firstWhere('id', (int) ($arguments['vacante'] ?? 0)),
                'candidatos' => DB::table('candidatos')->where('vacante_id', (int) ($arguments['vacante'] ?? 0))->orderByRaw("CASE estado WHEN 'contratado' THEN 0 WHEN 'entrevistado' THEN 1 WHEN 'postulante' THEN 2 ELSE 3 END")->orderBy('nombres')->get(),
                'puede' => self::puede()]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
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

    protected function getHeaderActions(): array
    {
        return [$this->vacanteAction(), $this->candidatoAction()];
    }
}
