<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Services\PersonalClaveService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Erp\Personal\Services\TareoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

/** MVP rápido (t7-personas): las personas con su contrato, su habilitación, sus certificaciones, su experiencia y su salida. */
final class Personas extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'fichas-laborales';

    protected static ?string $title = 'Fichas laborales';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    public const array TIPOS_DOC = ['sctr' => 'SCTR', 'emo' => 'Examen médico ocupacional', 'induccion' => 'Inducción de seguridad', 'certificacion' => 'Certificación'];

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(PersonalService::PERMISO_VER);
    }

    protected function getHeaderActions(): array
    {
        // MV-116: las certificaciones que pide cada categoría para habilitar a alguien (además del SCTR, el examen y la inducción).
        return [Action::make('requisitos')->label('Requisitos por categoría')->icon('heroicon-o-shield-check')->color('gray')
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

    public function getSubheading(): string
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $vencen = DB::table('colaborador_documentos as d')->join('colaboradores as c', 'c.id', '=', 'd.colaborador_id')->where('c.es_activo', true)->whereBetween('d.vence', [$hoy->toDateString(), $hoy->addDays(30)->toDateString()])->count();

        return "{$vencen} documentos vencen en 30 días";
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $hoy = Calendario::hoy();

        return $table
            ->records(fn (?array $filters): array => DB::table('colaboradores as c')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')
                ->when(($filters['vista']['value'] ?? 'activos') === 'activos', fn ($q) => $q->where('c.es_activo', true))->when(($filters['vista']['value'] ?? '') === 'salidas', fn ($q) => $q->where('c.es_activo', false))
                ->orderBy('c.nombres')->get(['c.*', 'k.nombre as categoria'])->map(function (object $c) use ($hoy): array {
                    $docs = DB::table('colaborador_documentos')->where('colaborador_id', $c->id)->orderBy('vence')->get();
                    $exp = collect(app(PersonalClaveService::class)->experiencia((int) $c->id))->pluck('codigo');

                    $faltan = app(PersonasService::class)->faltantes((int) $c->id);

                    return ['__key' => (string) $c->id, ...PersonasService::sinDatosDePago((array) $c), 'habilitacion' => $faltan !== [] ? 'Habilitación incompleta' : 'hasta '.CarbonImmutable::parse($c->habilitado_hasta)->format('d/m/Y'),
                        'habil_falta' => $faltan === [] ? null : 'falta '.implode(', ', $faltan), 'habil_ok' => $faltan === [] && $c->habilitado_hasta !== null && $c->habilitado_hasta >= $hoy,
                        'certificaciones' => $docs->where('tipo', 'certificacion')->map(fn ($d): string => $d->nombre.($d->vence ? ' (vence '.CarbonImmutable::parse($d->vence)->format('d/m/Y').')' : ''))->implode(' · ') ?: '—',
                        'experiencia' => $exp->isEmpty() ? '—' : $exp->count().' proyectos: '.$exp->implode(', ')];
                })->all())
            ->paginated(false)
            ->columns([
                ViewColumn::make('avatar')->label('')->view('personal::avatar-columna')->width('1%'),
                TextColumn::make('nombres')->label('Persona')->weight('bold')->description(fn (array $record): string => $record['categoria'].' · '.$record['vinculo'].($record['regimen'] ? ' · '.strtoupper($record['regimen']) : '')),
                TextColumn::make('remuneracion')->label('Remuneración')->visible(fn (): bool => PersonasService::puedeVerPagos())->alignEnd()->fontFamily('mono')->formatStateUsing(fn ($state): string => $state === null ? '—' : number_format((float) $state, 2))->placeholder('—'),
                TextColumn::make('jornada_texto')->label('Jornada')->state(fn (array $record): string => TareoService::textoJornada(TareoService::jornadaDe($record)))->wrap(),
                TextColumn::make('habilitacion')->label('Habilitación de campo')->color(fn (array $record): string => $record['habil_ok'] ? 'success' : 'danger')->description(fn (array $record): ?string => $record['habil_falta'])->wrap(),
                TextColumn::make('certificaciones')->label('Certificaciones')->wrap(),
                TextColumn::make('experiencia')->label('Experiencia')->wrap(),
                TextColumn::make('salida')->label('Salida')->date('d/m/Y')->placeholder('—')->description(fn (array $record): ?string => $record['motivo_salida'] ? $record['motivo_salida'].($record['liquidacion'] !== null ? ' · liquidación '.number_format((float) $record['liquidacion'], 2) : '') : null),
            ])
            ->filters([SelectFilter::make('vista')->label('Ver')->default('activos')->options(['activos' => 'Activos', 'salidas' => 'Que se fueron', 'todos' => 'Todos'])->query(fn ($q) => $q)])
            ->recordAction('ficha')
            ->recordActions([
                // MV-116: la ficha laboral en el panel deslizante: habilitación, certificaciones, experiencia, CV y la hoja de personal clave.
                Action::make('ficha')->label('Ficha')->color('gray')->icon('heroicon-o-identification')->slideOver()->modalWidth('2xl')
                    ->modalHeading(fn (array $record): string => $record['nombres'])
                    ->modalContent(fn (array $record) => view('personal::ficha-laboral', ['c' => (object) $record, 'requisitos' => app(PersonasService::class)->requisitos((int) $record['id']),
                        'certificaciones' => app(PersonalClaveService::class)->certificaciones((int) $record['id']), 'experiencia' => app(PersonalClaveService::class)->experiencia((int) $record['id'])]))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar'),
                Action::make('documento')->label('Documento')->color('gray')->visible(fn (): bool => auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false)
                    ->schema([Select::make('tipo')->label('Tipo')->options(self::TIPOS_DOC)->required(), TextInput::make('nombre')->label('Nombre')->required(), TextInput::make('emisor')->label('Emisor'), DatePicker::make('vence')->label('Vence')->format('Y-m-d')])
                    ->action(fn (array $record, array $data) => app(PersonasService::class)->documento((int) $record['id'], $data['tipo'], $data['nombre'], $data['emisor'] ?? null, $data['vence'] ?? null)),
                ActionGroup::make([
                    Action::make('cv')->label('CV')->color('gray')->icon('heroicon-o-paper-clip')->visible(fn (): bool => auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false)
                        ->modalHeading(fn (array $record): string => "CV de {$record['nombres']}")
                        ->fillForm(fn (array $record): array => ['cv' => $record['cv_ruta'] ?? null])
                        ->schema([FileUpload::make('cv')->label('CV (PDF, Word o imagen)')->disk(PersonasService::DISCO_CV)->directory('personal/cv')->maxSize(10240)
                            ->acceptedFileTypes(['application/pdf', 'image/*', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])])
                        ->action(fn (array $record, array $data) => app(PersonasService::class)->cv('colaboradores', (int) $record['id'], $data['cv'] ?? null)),
                    Action::make('foto')->label('Foto')->color('gray')->icon('heroicon-o-camera')->visible(fn (): bool => auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false)
                        ->modalHeading(fn (array $record): string => "Foto de {$record['nombres']}")
                        ->fillForm(fn (array $record): array => ['sexo' => $record['sexo'] ?? null])
                        ->schema([Select::make('sexo')->label('Sexo')->options(PersonalService::SEXOS)->required(), Asignacion::campoFoto()->required(false)->helperText('')])
                        ->action(function (array $record, array $data): void {
                            DB::table('colaboradores')->where('id', $record['id'])->update(['sexo' => $data['sexo'], 'updated_at' => now()]);
                            Asignacion::guardarFoto((int) $record['id'], $data['foto'] ?? null);
                        }),
                    Action::make('jornada')->label('Jornada')->color('gray')->icon('heroicon-o-clock')->visible(fn (): bool => auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false)
                        ->modalHeading(fn (array $record): string => "Jornada de {$record['nombres']}")
                        ->fillForm(fn (array $record): array => ['jornada' => TareoService::jornadaDe($record)])
                        ->schema([Asignacion::campoJornada()])
                        ->action(fn (array $record, array $data) => app(TareoService::class)->cambiarJornada((int) $record['id'], $data['jornada'] ?? [])),
                    Action::make('salida')->label('Salida')->color('danger')->hidden(fn (array $record): bool => ! $record['es_activo'] || ! (auth()->user()?->can(PersonasService::PERMISO_PLANILLA) ?? false))
                        ->modalHeading(fn (array $record): string => "Salida de {$record['nombres']}")
                        ->modalDescription(fn (array $record): string => 'Lo que hay que resolver: '.collect(app(PersonasService::class)->pendientesDeSalida((int) $record['id']))->map(fn (array $p): string => ($p['resuelto'] ? '✓ ' : '• ')."{$p['que']} ({$p['detalle']})")->implode('; ').'. Al registrar: se liberan sus asignaciones, se revoca su acceso y se calcula su liquidación.')
                        ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
                        ->schema([DatePicker::make('fecha')->label('Fecha de salida')->required()->format('Y-m-d'), TextInput::make('motivo')->label('Motivo y nota de traspaso')->required()->maxLength(200)])
                        ->action(fn (array $record, array $data) => Notification::make()->success()->title('Salida registrada · liquidación '.number_format((float) app(PersonasService::class)->salida((int) $record['id'], CarbonImmutable::parse($data['fecha']), $data['motivo']), 2))->send()),
                ])->label('Más')->icon('heroicon-o-ellipsis-horizontal')->color('gray')->button(),
            ]);
    }
}
