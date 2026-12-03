<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Pages;

use App\Modules\Erp\Personal\Filament\Concerns\PanelFichaLaboral;
use App\Modules\Erp\Personal\Services\PersonalClaveService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Erp\Personal\Services\TareoService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TagsInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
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
    use PanelFichaLaboral;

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
        // MV-124: arriba, las pestañas Personas y Planilla.
        return $schema->components([View::make('personal::pestanas-fichas')->viewData(['activa' => 'personas']), EmbeddedTable::make()]);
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
            // MV-124: clic en una persona, su panel; sus acciones (foto, jornada, documento, CV, sueldo, salida) viven ahí.
            ->recordAction('ficha')
            ->recordActions([
                $this->fichaAction('datos'),
            ]);
    }
}
