<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Filament\Pages;

use App\Modules\Erp\Postventa\Services\CampoService;
use App\Modules\Erp\Postventa\Services\PostventaService;
use App\Modules\Erp\Postventa\Services\ServicioService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.4 (lienzo `postventa/Preventivo.dc.html`, MV-111): los planes de mantenimiento por cliente. Cada plan
 * programa solo su próxima visita (con la lista de chequeo de su plantilla) en la agenda del técnico; al cerrarla sale
 * el informe en PDF. Las vencidas, en coral y con aviso en Mien.
 */
final class Mantenimiento extends Page
{
    protected static ?string $slug = 'mantenimiento';

    protected static ?string $title = 'Mantenimiento preventivo';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected string $view = 'postventa::mantenimiento';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PostventaService::PERMISO_VER);
    }

    public function informes(): array
    {
        return DB::table('visitas_tecnicas as v')->join('planes_mantenimiento as p', 'p.id', '=', 'v.plan_id')->join('cuentas as c', 'c.id', '=', 'p.cuenta_id')->join('parties as pa', 'pa.id', '=', 'c.party_id')
            ->whereNotNull('v.informe')->orderByDesc('v.fecha')->limit(10)->get(['v.id', 'v.informe', 'v.fecha', 'v.tecnico', 'v.hallazgos', 'pa.razon_social', 'p.alcance'])->map(fn ($r) => (array) $r)->all();
    }

    private function puede(): bool
    {
        return auth()->user()?->can(PostventaService::PERMISO_ATENDER) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            // Observación 10.4: el portal del cliente (un enlace por cliente, sin cuenta y revocable).
            Action::make('portal')->label('Portal del cliente')->icon('heroicon-o-globe-alt')->color('gray')->visible(fn (): bool => $this->puede())
                ->modalDescription('Un enlace por cliente, sin cuenta: ve sus equipos, garantías, tickets, mantenimientos e informes, y reporta fallas. Cópialo y mándalo.')
                ->schema([
                    Select::make('cuenta')->label('Cliente')->required()->searchable()->live()
                        ->options(fn (): array => DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->orderBy('p.razon_social')->pluck('p.razon_social', 'c.id')->all()),
                    Placeholder::make('enlace')->label('Enlace')
                        ->content(fn (Get $get): string => $get('cuenta') ? app(ServicioService::class)->portalDe((int) $get('cuenta')) : 'elige un cliente'),
                    Toggle::make('revocar')->label('Revocar el enlace (deja de funcionar)'),
                ])
                ->action(function (array $data): void {
                    if ($data['revocar'] ?? false) {
                        app(ServicioService::class)->revocarPortal((int) $data['cuenta']);
                        Notification::make()->success()->title('Enlace revocado.')->send();
                    }
                }),
            Action::make('plantillas')->label('Listas de chequeo')->icon('heroicon-o-list-bullet')->color('gray')->visible(fn (): bool => $this->puede())
                ->modalDescription('Una plantilla por tipo de equipo o sistema; un chequeo por línea. Las visitas nuevas la copian.')
                ->schema([
                    Select::make('plantilla')->label('Plantilla')->options(fn (): array => ['' => '+ Nueva'] + DB::table('plantillas_chequeo')->orderBy('nombre')->pluck('nombre', 'id')->all())->live()
                        ->afterStateUpdated(function ($state, $set): void {
                            $p = $state ? DB::table('plantillas_chequeo')->where('id', $state)->first() : null;
                            $set('nombre', $p?->nombre);
                            $set('items', $p ? implode("\n", json_decode($p->items, true) ?: []) : null);
                        }),
                    TextInput::make('nombre')->label('Tipo de equipo o sistema')->required()->maxLength(100),
                    Textarea::make('items')->label('Chequeos')->rows(8)->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        app(CampoService::class)->guardarPlantilla(filled($data['plantilla'] ?? null) ? (int) $data['plantilla'] : null, $data['nombre'], preg_split('/\R/', (string) $data['items']) ?: []);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Plantilla guardada.')->send();
                }),
            Action::make('plan')->label('+ Plan')->icon('heroicon-o-plus')->visible(fn (): bool => $this->puede())
                ->fillForm(fn (): array => ['meses' => 3, 'modalidad' => 'incluido', 'primera' => CarbonImmutable::parse(Calendario::hoy())->addWeek()->toDateString()])
                ->schema([
                    Select::make('cuenta')->label('Cliente')->required()->searchable()
                        ->options(fn (): array => DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->orderBy('p.razon_social')->pluck('p.razon_social', 'c.id')->all())->live(),
                    Select::make('proyecto')->label('Proyecto (sus equipos y su garantía)')
                        ->options(fn (Get $get): array => DB::table('proyectos as p')->join('cuentas as c', 'c.party_id', '=', 'p.party_id')->where('c.id', $get('cuenta') ?? 0)->pluck(DB::raw("p.codigo || ' · ' || p.nombre"), 'p.id')->all()),
                    TextInput::make('alcance')->label('Equipos o sistema')->required()->maxLength(200)->placeholder('48 cámaras · centro de monitoreo'),
                    Grid::make(3)->schema([
                        TextInput::make('meses')->label('Cada (meses)')->numeric()->integer()->required(),
                        Select::make('modalidad')->label('Modalidad')->options(CampoService::MODALIDADES)->required()->live(),
                        TextInput::make('precio')->label('Precio por visita (S/)')->numeric()->visible(fn (Get $get): bool => $get('modalidad') === 'por_visita'),
                    ]),
                    Grid::make(2)->schema([
                        Select::make('plantilla')->label('Lista de chequeo')->options(fn (): array => DB::table('plantillas_chequeo')->orderBy('nombre')->pluck('nombre', 'id')->all())->required(),
                        DatePicker::make('primera')->label('Primera visita')->required()->format('Y-m-d'),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('lugar')->label('Lugar')->required()->maxLength(150),
                        Select::make('tecnico')->label('Técnico')->options(fn (): array => array_combine(app(CampoService::class)->tecnicos(), app(CampoService::class)->tecnicos()))->required()->searchable(),
                    ]),
                ])
                ->action(function (array $data): void {
                    try {
                        app(CampoService::class)->crearPlan((int) $data['cuenta'], filled($data['proyecto'] ?? null) ? (int) $data['proyecto'] : null, $data['alcance'], (int) $data['meses'], $data['modalidad'],
                            filled($data['precio'] ?? null) ? (string) $data['precio'] : null, (int) $data['plantilla'], $data['lugar'], $data['tecnico'], CarbonImmutable::parse($data['primera']));
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Plan creado: la primera visita ya está en la agenda del técnico.')->send();
                }),
        ];
    }
}
