<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Resources\Requerimientos;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages\ListarRequerimientos;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages\VerRequerimiento;
use App\Modules\Erp\Compras\Models\CuadroComparativo;
use App\Modules\Erp\Compras\Models\Requerimiento;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\PreciosService;
use App\Modules\Nucleo\Filament\EtiquetasEnEspanol;
use App\Modules\Nucleo\Filament\FiltrosDePeriodo;
use App\Modules\Nucleo\Services\ParametrosService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** MVP rápido (ficha t3-compras): los requerimientos, con su vista previa de partidas y su cuadro comparativo. */
final class RequerimientoResource extends Resource
{
    use EtiquetasEnEspanol;

    protected static ?string $model = Requerimiento::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $modelLabel = 'requerimiento';

    protected static ?string $pluralModelLabel = 'requerimientos';

    protected static ?string $slug = 'requerimientos';

    public static function canViewAny(): bool
    {
        return Compras::puede(ComprasService::PERMISO_VER);
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function color(string $estado): string
    {
        return match ($estado) {
            'por_aprobar' => 'warning', 'aprobado' => 'info', 'atendido' => 'success', 'rechazado' => 'danger', default => 'gray'
        };
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('codigo')->label('Requerimiento')->fontFamily('mono')->searchable()
                    ->description(fn (Requerimiento $record): string => (string) DB::table('proyectos')->where('id', $record->proyecto_id)->value('codigo')),
                TextColumn::make('descripcion')->label('Para qué')->wrap()->searchable()->description(fn (Requerimiento $record): string => (string) $record->solicitante?->name),
                TextColumn::make('estimado')->label('Estimado')->alignEnd()->fontFamily('mono')
                    ->state(fn (Requerimiento $record): string => Compras::soles($record->lineas->reduce(fn (string $s, RequerimientoLinea $l): string => bcadd($s, bcmul((string) $l->cantidad, (string) $l->precio_estimado, 2), 2), '0'))),
                TextColumn::make('fecha_necesidad')->label('Se necesita')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('estado')->label('Estado')->badge()->formatStateUsing(fn (string $state): string => ComprasService::ESTADOS_REQ[$state])->color(fn (string $state): string => self::color($state)),
            ])
            // MV-179: al entrar, lo vivo; lo rechazado y lo atendido, marcándolo. Y el filtro «Periodo».
            ->filters([FiltrosDePeriodo::estado(ComprasService::ESTADOS_REQ, ['borrador', 'por_aprobar', 'aprobado']), FiltrosDePeriodo::periodo('requerimientos')])
            ->recordUrl(fn (Requerimiento $record): string => VerRequerimiento::getUrl(['record' => $record]));
    }

    public static function infolist(Schema $schema): Schema
    {
        $estado = fn (string $e): string => ['pendiente' => 'por comprar', 'en_cuadro' => 'en cuadro comparativo', 'ordenada' => 'con orden', 'reservada' => 'reservada en almacén', 'despachada' => 'despachada'][$e] ?? $e;

        $cuadros = fn (Requerimiento $record): array => CuadroComparativo::query()->where('requerimiento_id', $record->id)
            ->orWhereIn('id', $record->lineas->pluck('cuadro_id')->filter()->unique()->all())->orderBy('id')->pluck('id')->all();

        return $schema->components([
            // Observación 10.2: la reposición automática se arma sola; alguien la revisa y la envía.
            Section::make('Reposición automática')->columnSpanFull()->schema([
                TextEntry::make('reposicion')->hiddenLabel()->state(fn (Requerimiento $record): string => $record->descripcion.'. Se armó solo para el Almacén Central (cantidad para volver al máximo, o al mínimo por '
                    .app(ParametrosService::class)->entero(AbastecerService::PARAMETRO_REPOSICION).' si no tiene máximo). Revísalo y envíalo a aprobación.'),
            ])->visible(fn (Requerimiento $record): bool => $record->origen === 'reposicion' && $record->estado === 'borrador'),
            // Observación 23.7 (MV-206): los productos van arriba en la ficha; aquí quedan los precios de cada línea.
            Section::make('Precios de cada línea')->columnSpanFull()->collapsible()->collapsed()
                ->schema([
                    RepeatableEntry::make('lineas')->hiddenLabel()->columns(8)->schema([
                        TextEntry::make('descripcion')->label('Ítem')->columnSpan(2),
                        TextEntry::make('tipo.nombre')->label('Tipo de compra'),
                        TextEntry::make('cantidad')->label('Cant.')->formatStateUsing(fn ($state): string => rtrim(rtrim((string) $state, '0'), '.')),
                        TextEntry::make('stock')->label('Stock')->state(fn (RequerimientoLinea $record): string => $record->producto_id === null ? '—' : rtrim(rtrim(app(ComprasService::class)->stockDisponible($record->producto_id), '0'), '.').' en Almacén Central'),
                        TextEntry::make('imputacion')->label('Imputación')->state(fn (RequerimientoLinea $record): string => $record->partida_control_id === null && $record->centro_costo_id !== null
                            ? 'Gasto directo · '.DB::table('centros_costo')->where('id', $record->centro_costo_id)->value('nombre') : Compras::imputacion($record->partida_control_id)),
                        TextEntry::make('estimado')->label('Estimado')->fontFamily('mono')
                            ->state(fn (RequerimientoLinea $record): string => Compras::soles(bcmul((string) $record->cantidad, (string) $record->precio_estimado, 2)))
                            ->helperText(fn (RequerimientoLinea $record): ?string => $record->atencion === null ? null : $estado($record->estado)),
                        // Observación 10.2: a cuánto se compró la última vez (o el acuerdo vigente), con la alerta si lo estimado se aleja.
                        TextEntry::make('ultimo')->label('Último precio')->fontFamily('mono')
                            ->state(fn (RequerimientoLinea $record): string => self::ultimo($record)['texto'])
                            ->helperText(fn (RequerimientoLinea $record): ?string => self::ultimo($record)['nota'])
                            ->color(fn (RequerimientoLinea $record): ?string => self::ultimo($record)['alerta'] ? 'warning' : null), // observación 18.4: aviso, no pérdida
                    ]),
                ]),
            Section::make('Cómo queda cada partida')->columnSpanFull()->schema([
                RepeatableEntry::make('vista')->hiddenLabel()->columns(5)
                    ->state(fn (Requerimiento $record): array => array_values(app(ComprasService::class)->vistaPrevia($record)))
                    ->schema([
                        TextEntry::make('codigo')->label('Partida'),
                        TextEntry::make('presupuestado')->label('Presupuestado')->fontFamily('mono')->formatStateUsing(fn ($state): string => Compras::soles($state)),
                        TextEntry::make('comprometido')->label('Ya comprometido')->fontFamily('mono')->formatStateUsing(fn ($state): string => Compras::soles($state)),
                        TextEntry::make('este')->label('Este requerimiento')->fontFamily('mono')->formatStateUsing(fn ($state): string => Compras::soles($state)),
                        TextEntry::make('porcentaje')->label('Quedaría al')->formatStateUsing(fn ($state): string => $state === null ? '—' : "{$state} %")
                            ->color(fn ($state): ?string => $state !== null && (int) $state > 100 ? 'danger' : ($state !== null && (int) $state >= 90 ? 'warning' : null)),
                    ]),
            ])->hidden(), // Observación 23.7 (MV-206): «Cómo queda cada partida» va en la columna derecha de la ficha.
            Section::make('Juntar con otras obras')->columnSpanFull()->schema([
                View::make('compras::juntar')->viewData(fn (Requerimiento $record): array => ['grupos' => app(AbastecerService::class)->juntables($record->id)]),
            ])->visible(fn (Requerimiento $record): bool => app(AbastecerService::class)->juntables($record->id) !== []),
            Section::make('Cuadro comparativo')->columnSpanFull()->schema([
                View::make('compras::cuadro')->viewData(fn (Requerimiento $record): array => ['cuadros' => array_map(fn (int $id): array => app(AbastecerService::class)->cuadro($id), $cuadros($record))]),
            ])->visible(fn (Requerimiento $record): bool => $cuadros($record) !== []),
            Section::make('Aprobación')->columnSpanFull()->columns(3)->schema([
                TextEntry::make('motivo_exceso')->label('Motivo del exceso')->placeholder('—'),
                TextEntry::make('comentario_rechazo')->label('Comentario del rechazo')->placeholder('—'),
                TextEntry::make('aprobado_at')->label('Aprobado el')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])->visible(fn (Requerimiento $record): bool => $record->motivo_exceso !== null || $record->comentario_rechazo !== null || $record->aprobado_at !== null),
        ]);
    }

    /** @return array{texto: string, nota: ?string, alerta: bool} */
    private static function ultimo(RequerimientoLinea $l): array
    {
        if ($l->producto_id === null) {
            return ['texto' => '—', 'nota' => null, 'alerta' => false];
        }

        $precios = app(PreciosService::class);
        $acuerdo = $precios->acuerdosDe((int) $l->producto_id)[0] ?? null;
        $u = $precios->ultimo((int) $l->producto_id);
        $desvio = $precios->desvio(bcadd((string) $l->precio_estimado, '0', 2), $u['precio'] ?? null);
        $alerta = $precios->alerta($desvio);

        if ($acuerdo !== null) {
            return ['texto' => 'Acuerdo: '.Compras::soles($acuerdo['precio']), 'nota' => $acuerdo['razon_social'].' · hasta '.CarbonImmutable::parse($acuerdo['vigente_hasta'])->locale('es')->translatedFormat('M Y'), 'alerta' => false];
        }

        if ($u === null) {
            return ['texto' => 'nunca se compró', 'nota' => null, 'alerta' => false];
        }

        return ['texto' => Compras::soles($u['precio']), 'alerta' => $alerta,
            'nota' => $alerta ? 'estimas '.ltrim((string) $desvio, '-').' % '.((float) $desvio > 0 ? 'más' : 'menos') : $u['fecha']->locale('es')->translatedFormat('M').' · '.$u['proveedor']];
    }

    public static function getPages(): array
    {
        return ['index' => ListarRequerimientos::route('/'), 'view' => VerRequerimiento::route('/{record}')];
    }
}
