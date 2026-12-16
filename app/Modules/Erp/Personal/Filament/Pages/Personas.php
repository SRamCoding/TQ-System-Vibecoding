<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Filament\Concerns\PanelFichaLaboral;
use App\Modules\Erp\Personal\Models\Colaborador;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Erp\Personal\Services\TareoService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

/**
 * MVP rápido (t7-personas): la pestaña Colaboradores de Fichas laborales. Observación 18.2 (MV-156): tarjetas en dos
 * columnas con lo justo (foto, nombre, categoría y vínculo, habilitación, dónde está hoy); lo demás, en el panel.
 */
final class Personas extends Page
{
    use FilaDeArranque;
    use PaginaDeTarjetas;
    use PanelFichaLaboral;

    // Observación 19.2 (MV-168): la caja «Personal» (antes la pestaña Colaboradores de Fichas laborales).
    protected static ?string $slug = 'personal';

    protected static ?string $title = 'Personal';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    public const array TIPOS_DOC = ['sctr' => 'SCTR', 'emo' => 'Examen médico ocupacional', 'induccion' => 'Inducción de seguridad', 'certificacion' => 'Certificación'];

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonalService::PERMISO_VER);
    }

    /** MV-219: «Requisitos por categoría» va en «⋯»: con tres filtros al lado no cabe. */
    protected function secundariasALaVista(): int
    {
        return 0;
    }

    protected function getHeaderActions(): array
    {
        // MV-116: las certificaciones que pide cada categoría para habilitar a alguien (además del SCTR, el examen y la
        // inducción). MV-156: un enlace discreto arriba a la derecha, no un botón.
        $puede = fn (): bool => auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false;

        // MV-199: «Nuevo colaborador» vive solo aquí, en Recursos humanos (salió de Personal en proyectos).
        return [Action::make('colaborador')->label('Nuevo colaborador')->icon('heroicon-o-user-plus')->visible($puede)
            ->schema([
                TextInput::make('nombres')->label('Nombres y apellidos')->required()->maxLength(120),
                TextInput::make('dni')->label('DNI')->required()->length(8),
                Select::make('categoria_id')->label('Categoría')->required()->options(fn (): array => DB::table('categorias_personal')->pluck('nombre', 'id')->all()),
                Select::make('vinculo')->label('Vínculo')->required()->options(['planilla' => 'Planilla', 'eventual' => 'Eventual'])->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        foreach (TareoService::jornadaPropuesta((string) $state) as $d => $h) {
                            $set("jornada.{$d}", $h);
                        }
                    }),
                Select::make('sexo')->label('Sexo')->required()->options(PersonalService::SEXOS),
                DatePicker::make('sctr')->label('Su SCTR vence el')->format('Y-m-d')->helperText('La habilitación queda completa cuando tenga también su examen médico, su inducción y las certificaciones de su categoría (en su ficha laboral).'),
                Asignacion::campoJornada(),
            ])
            ->action(function (array $data): void {
                $sctr = $data['sctr'] ?? null;
                unset($data['sctr']);
                $id = (int) Colaborador::query()->create($data)->id;
                $sctr === null ? app(PersonasService::class)->recalcularHabilitacion($id) : app(PersonasService::class)->documento($id, 'sctr', 'SCTR salud y pensión', null, $sctr);
            }),
            Action::make('requisitos')->label('Requisitos por categoría')->color('gray')
                ->visible(fn (): bool => auth()->user()?->can(PersonasService::PERMISO_PLANILLA) ?? false)
                ->modalDescription('Todos necesitan SCTR, examen médico ocupacional e inducción de seguridad vigentes. Aquí van las certificaciones que pide además cada categoría: sin ellas, la habilitación queda incompleta y no se puede tarear.')
                ->fillForm(fn (): array => DB::table('categorias_personal')->get(['id', 'certificaciones'])->mapWithKeys(fn (object $k): array => ["cat_{$k->id}" => json_decode((string) $k->certificaciones, true) ?: []])->all())
                ->schema(fn (): array => DB::table('categorias_personal')->orderBy('id')->get(['id', 'nombre'])->map(fn (object $k) => TagsInput::make("cat_{$k->id}")->label($k->nombre)->placeholder('Escribe y pulsa Enter')
                    ->suggestions(DB::table('colaborador_documentos')->where('tipo', 'certificacion')->distinct()->orderBy('nombre')->pluck('nombre')->all()))->all())
                ->action(function (array $data): void {
                    foreach (DB::table('categorias_personal')->pluck('id') as $id) {
                        app(PersonasService::class)->certificacionesDeCategoria((int) $id, $data["cat_{$id}"] ?? []);
                    }
                })];
    }

    /** MV-168: `?ficha=<id>` (desde el buscador general) abre el panel de esa persona. */
    public function mount(): void
    {
        $id = request()->query('ficha');
        if (is_numeric($id)) {
            $this->defaultAction = 'ficha';
            $this->defaultActionArguments = ['id' => (int) $id];
        }
    }

    /** MV-156: el chip elegido (Activos al entrar), el buscador y los tres selectores. */
    public string $chip = 'activos';

    public string $buscar = '';

    public ?string $categoria = null;

    public ?string $vinculo = null;

    public ?string $proyecto = null;

    public function elegirChip(string $chip): void
    {
        $this->chip = isset(PersonasService::CHIPS_COLABORADORES[$chip]) ? $chip : 'activos';
        $this->volverAPagina1();
    }

    /** @return list<array<string, mixed>> */
    public function tarjetas(): array
    {
        return app(PersonasService::class)->tarjetasColaboradores($this->chip, $this->buscar, $this->categoria !== null && $this->categoria !== '' ? (int) $this->categoria : null,
            $this->vinculo ?: null, $this->proyecto ?: null);
    }

    /** @return array{categorias: array<int, string>, proyectos: array<int, string>} */
    public function opciones(): array
    {
        return ['categorias' => DB::table('categorias_personal')->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'proyectos' => DB::table('asignaciones as a')->join('proyectos as p', 'p.id', '=', 'a.proyecto_id')->distinct()->orderBy('p.codigo')->pluck('p.codigo', 'p.id')->all()];
    }

    /** MV-156: clic en una tarjeta, el panel de siempre. */
    protected function getActions(): array
    {
        return [$this->fichaAction('datos')];
    }

    public function content(Schema $schema): Schema
    {
        // MV-156: la franja de filtros y las tarjetas en dos columnas. MV-168: sin pestañas (Remuneraciones es su caja).
        return $schema->components([View::make('personal::colaboradores')]);
    }
}
