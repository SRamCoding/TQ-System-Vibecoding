<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Filament\Pages;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Lo aprendido (t9-cierre; observación 16.2.5, MV-144): las lecciones de los proyectos, cada una con su causa, qué
 * hacer la próxima vez y su proyecto de origen. Buscador grande, chips por causa con su cantidad y tarjetas en dos
 * columnas («usada N veces»). «Anotar lo aprendido» del panel de «¿Cuánto se ganó?» llega aquí con el proyecto y la
 * causa ya puestos (`?anotar=<proyecto>&causa=<causa>&sobre=<lo que se pasó>`).
 */
final class LoAprendido extends Page
{
    protected static ?string $slug = 'lo-aprendido';

    protected static ?string $title = 'Lo aprendido';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-light-bulb';

    protected string $view = 'cierre::lo-aprendido';

    #[Url(except: '')]
    public string $buscar = '';

    #[Url(except: '')]
    public string $causa = '';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can('erp.proyectos.ver');
    }

    public function mount(): void
    {
        $proyecto = request()->query('anotar');
        if (is_numeric($proyecto)) {
            $this->defaultAction = 'nueva';
            $this->defaultActionArguments = ['proyecto' => (int) $proyecto, 'causa' => (string) request()->query('causa', ''), 'sobre' => (string) request()->query('sobre', '')];
        }
    }

    public function elegirCausa(string $causa): void
    {
        $this->causa = $this->causa === $causa ? '' : $causa;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $s = app(LeccionesService::class);

        return ['lecciones' => $s->lista($this->buscar, $this->causa), 'cuentas' => $s->porCausa($this->buscar), 'causas' => LeccionesService::CAUSAS];
    }

    /** Una lección nueva: título corto, causa, qué hacer la próxima vez y su proyecto. */
    public function nuevaAction(): Action
    {
        return Action::make('nueva')->label('Anotar una lección')->modalHeading('Anotar lo aprendido')->modalWidth('lg')
            ->fillForm(fn (array $arguments): array => ['proyecto' => $arguments['proyecto'] ?? null, 'causa' => isset(LeccionesService::CAUSAS[$arguments['causa'] ?? '']) ? $arguments['causa'] : null, 'sobre' => ($arguments['sobre'] ?? '') ?: null])
            ->schema([
                Select::make('proyecto')->label('Proyecto')->required()->searchable()
                    ->options(fn (): array => DB::table('proyectos')->where('es_interno', false)->orderByDesc('codigo')->get(['id', 'codigo', 'nombre'])->mapWithKeys(fn ($p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all()),
                TextInput::make('titulo')->label('Título corto')->required()->maxLength(120)->placeholder('Las cámaras importadas llegan 70 días tarde'),
                Select::make('causa')->label('Causa')->options(LeccionesService::CAUSAS)->required()->live(),
                TextInput::make('causa_otro')->label('¿Cuál?')->maxLength(120)->required()->visible(fn (Get $get): bool => $get('causa') === 'otro'),
                Textarea::make('que_hacer')->label('Qué hacer la próxima vez')->rows(3)->required(),
                TextInput::make('sobre')->label('De dónde salió (opcional)')->maxLength(200)->helperText('La partida o la causa del margen; sirve para encontrar obras con partidas parecidas.'),
            ])
            ->action(function (array $data): void {
                try {
                    /** @var User $u */
                    $u = Filament::auth()->user();
                    app(LeccionesService::class)->crear($u, (int) $data['proyecto'], (string) $data['titulo'], (string) $data['causa'], $data['causa_otro'] ?? null, (string) $data['que_hacer'], $data['sobre'] ?? null);
                    Notification::make()->success()->title('Lección anotada.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    /** Clic en una tarjeta: la lección entera (abrirla cuenta como usarla). */
    public function verAction(): Action
    {
        return Action::make('ver')->slideOver()->modalWidth('lg')
            ->modalHeading(fn (array $arguments): string => (string) (DB::table('lecciones')->where('id', (int) ($arguments['id'] ?? 0))->value('titulo') ?? 'Lección'))
            ->mountUsing(fn (array $arguments) => app(LeccionesService::class)->usar((int) ($arguments['id'] ?? 0)))
            ->modalContent(function (array $arguments) {
                $l = collect(app(LeccionesService::class)->lista())->firstWhere('id', (int) ($arguments['id'] ?? 0));

                return $l === null ? new HtmlString('<p>Esa lección ya no está.</p>') : view('cierre::leccion', ['l' => $l]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
