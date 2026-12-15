<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Valorizaciones\Models\Subcontrato;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoValorizacion;
use App\Modules\Erp\Valorizaciones\Services\CambiosDeSubcontratoService;
use App\Modules\Erp\Valorizaciones\Services\SubcontratosService;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\RegistroAcciones\EjecutorAcciones;
use App\Modules\Nucleo\Tiempo\Calendario;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use RuntimeException;

/**
 * Observaciones 6, punto 12: las operaciones de un subcontrato, iguales en la pantalla de tarjetas, su panel y su ficha.
 * Cada una recibe el subcontrato o la valorización en sus argumentos (`mountAction('aprobar', {id})`).
 */
trait AccionesDeSubcontrato
{
    public static function puedeGestionar(): bool
    {
        return auth()->user()?->can(ValorizacionesService::PERMISO_GESTIONAR) ?? false;
    }

    public static function soles(string|float|int|null $monto): string
    {
        return 'S/ '.number_format((float) $monto, 2);
    }

    public static function pct(?string $valor): string
    {
        return $valor === null ? '—' : number_format((float) $valor, 0).' %';
    }

    /** Aprobar una valorización del subcontratista: lo que hace no cambia; si el subcontrato tiene la alarma, la recuerda. */
    public function aprobarAction(): Action
    {
        return Action::make('aprobar')->label('Aprobar')->color('success')->icon('heroicon-o-check')->requiresConfirmation()->visible(fn (): bool => self::puedeGestionar())
            ->modalHeading(function (array $arguments): string {
                $v = SubcontratoValorizacion::query()->find($arguments['id'] ?? 0);

                return $v === null ? 'Aprobar' : 'Aprobar la valorización '.$v->numero.' de '.Subcontrato::query()->whereKey($v->subcontrato_id)->value('subcontratista');
            })
            ->modalDescription(function (array $arguments): ?HtmlString {
                $v = SubcontratoValorizacion::query()->find($arguments['id'] ?? 0);

                if ($v === null) {
                    return null;
                }

                $e = app(SubcontratosService::class)->estado((int) $v->subcontrato_id);
                $aviso = $e !== null && $e['alarma'] ? '<br><strong style="color: #C2532F">Le pagas '.self::pct($e['avance']).', cobraste '.self::pct($e['cliente']).'.</strong>' : '';

                return new HtmlString(e("{$v->periodo} · avance ".self::pct((string) $v->avance_pct).': '.self::soles($v->monto).' − '.self::soles($v->amortizacion).' − '.self::soles($v->retencion).' = neto '.self::soles($v->neto)).$aviso);
            })
            ->action(function (array $arguments): void {
                try {
                    app(ValorizacionesService::class)->aprobarSubcontrato((int) ($arguments['id'] ?? 0));
                    Notification::make()->success()->title('Aprobada: pasa a ejecutado en las partidas del alcance y queda por pagar.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function valorizarAction(): Action
    {
        return Action::make('valorizar')->label('Valorización del subcontratista')->icon('heroicon-o-plus')->visible(fn (): bool => self::puedeGestionar())
            ->fillForm(fn (array $arguments): array => ['subcontrato' => $arguments['sc'] ?? null, 'periodo' => Calendario::ahora()->format('Y-m')])
            ->schema([
                Select::make('subcontrato')->label('Subcontrato')->required()
                    ->options(fn (): array => Subcontrato::query()->where('estado', 'en_ejecucion')->orderBy('codigo')->get()->mapWithKeys(fn (Subcontrato $s): array => [$s->id => "{$s->codigo} · {$s->subcontratista}"])->all()),
                TextInput::make('periodo')->label('Periodo (AAAA-MM)')->required()->regex('/^\d{4}-\d{2}$/'),
                TextInput::make('avance')->label('Avance del periodo (%)')->numeric()->required()->minValue(0.01)->maxValue(100),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    app(ValorizacionesService::class)->valorizarSubcontrato((int) $data['subcontrato'], $data['periodo'], (string) $data['avance']);
                    Notification::make()->success()->title('Valorización registrada: queda por aprobar.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();
                }
            });
    }

    /** «Liberar retención», la acción registrada con su permiso (`erp.valorizaciones.liberar-retencion`). */
    public function erpValorizacionesLiberarRetencionAction(): Action
    {
        return AccionFilament::desde('erp.valorizaciones.liberar-retencion', fn (array $arguments): array => ['subcontrato' => (int) ($arguments['id'] ?? 0)],
            fn () => Notification::make()->success()->title('Retención liberada: queda por pagar al subcontratista y el subcontrato pasa a terminado.')->send())
            ->icon('heroicon-o-lock-open')
            ->modalHeading(fn (array $arguments): string => 'Liberar la retención de '.(Subcontrato::query()->whereKey($arguments['id'] ?? 0)->value('codigo') ?? 'el subcontrato'))
            ->modalDescription(function (array $arguments): ?string {
                $e = app(SubcontratosService::class)->estado((int) ($arguments['id'] ?? 0));

                return $e === null ? null : "{$e['subcontratista']} · retención acumulada ".self::soles($e['retencion']).': se devuelve y queda por pagar.';
            })
            ->fillForm(fn (): array => ['conformidad' => Calendario::hoy()]);
    }

    /** Observación 22.5 (MV-197): corre una acción registrada (su permiso y sus reglas los revisa el ejecutor) y avisa. */
    private function correr(string $clave, array $datos, string $ok, Action $action): void
    {
        $u = Filament::auth()->user();

        try {
            app(EjecutorAcciones::class)->ejecutar($clave, $datos, $u instanceof User ? $u : throw new RuntimeException('Sin sesión.'));
            Notification::make()->success()->title($ok)->send();
        } catch (ErrorDeNegocio|RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $action->halt();
        }
    }

    /** @return array<int, string> las hojas del árbol del proyecto del subcontrato */
    private static function partidasDelSubcontrato(int $id): array
    {
        return Compras::partidasDe((int) Subcontrato::query()->whereKey($id)->value('proyecto_id'));
    }

    /** Observación 22.5: «Editar», mientras no tenga valorizaciones: datos y alcance por partida. */
    public function editarSubcontratoAction(): Action
    {
        return Action::make('editarSubcontrato')->label('Editar')->icon('heroicon-o-pencil-square')->slideOver()->modalWidth('2xl')
            ->modalHeading(fn (array $arguments): string => 'Editar '.(Subcontrato::query()->whereKey($arguments['id'] ?? 0)->value('codigo') ?? 'el subcontrato'))
            ->modalDescription('Solo mientras no tenga valorizaciones. Con la primera, los cambios van por adenda.')->modalSubmitActionLabel('Guardar')
            ->fillForm(function (array $arguments): array {
                $e = app(SubcontratosService::class)->estado((int) ($arguments['id'] ?? 0));

                return $e === null ? [] : ['subcontratista' => $e['subcontratista'], 'ruc' => $e['ruc'], 'contacto' => $e['contacto'], 'objeto' => $e['objeto'],
                    'adelanto' => $e['adelanto_pct'], 'retencion' => $e['retencion_pct'], 'fecha_firma' => $e['fecha_firma'], 'plazo_hasta' => $e['plazo_hasta'],
                    'lineas' => array_map(fn (array $l): array => ['id' => $l['id'], 'partida' => $l['partida_id'], 'descripcion' => $l['nombre'] === $l['partida'] ? null : $l['nombre'], 'monto' => $l['monto']], $e['alcance'])];
            })
            ->schema(fn (array $arguments): array => [
                TextInput::make('subcontratista')->label('Subcontratista')->required()->maxLength(200),
                TextInput::make('ruc')->label('RUC')->maxLength(11),
                TextInput::make('contacto')->label('Contacto')->maxLength(150),
                TextInput::make('objeto')->label('Objeto')->required()->maxLength(250),
                TextInput::make('adelanto')->label('Adelanto (%)')->numeric()->required()->minValue(0)->maxValue(100),
                TextInput::make('retencion')->label('Retención por valorización (%)')->numeric()->required()->minValue(0)->maxValue(100),
                DatePicker::make('fecha_firma')->label('Firmado el')->native(false)->displayFormat('d/m/Y'),
                DatePicker::make('plazo_hasta')->label('Plazo hasta')->native(false)->displayFormat('d/m/Y'),
                Repeater::make('lineas')->label('Alcance por partida')->columns(3)->minItems(1)->schema([
                    Hidden::make('id'),
                    Select::make('partida')->label('Partida')->required()->options(self::partidasDelSubcontrato((int) ($arguments['id'] ?? 0))),
                    TextInput::make('descripcion')->label('Descripción'),
                    TextInput::make('monto')->label('Monto (S/)')->numeric()->required()->minValue(0.01),
                ]),
            ])
            ->action(fn (array $data, array $arguments, Action $action) => $this->correr(CambiosDeSubcontratoService::PERMISO_EDITAR, [
                'subcontrato' => (int) ($arguments['id'] ?? 0), 'subcontratista' => $data['subcontratista'], 'ruc' => $data['ruc'] ?? null, 'contacto' => $data['contacto'] ?? null,
                'objeto' => $data['objeto'], 'adelanto' => (string) $data['adelanto'], 'retencion' => (string) $data['retencion'],
                'fecha_firma' => $data['fecha_firma'] ?? null, 'plazo_hasta' => $data['plazo_hasta'] ?? null,
                'lineas' => json_encode(array_map(fn (array $l): array => ['id' => is_numeric($l['id'] ?? null) ? (int) $l['id'] : null, 'partida' => (int) $l['partida'], 'descripcion' => $l['descripcion'] ?? null, 'monto' => (string) $l['monto']], array_values($data['lineas'] ?? []))),
            ], 'Subcontrato corregido: el monto y lo comprometido en las partidas quedan al día.', $action));
    }

    /** Observación 22.5: «Adenda», con valorizaciones: suma o quita por partida, o una partida nueva del árbol. */
    public function adendaSubcontratoAction(): Action
    {
        return Action::make('adendaSubcontrato')->label('Adenda')->icon('heroicon-o-document-plus')->slideOver()->modalWidth('2xl')
            ->modalHeading(function (array $arguments): string {
                $sc = Subcontrato::query()->find($arguments['id'] ?? 0);

                return $sc === null ? 'Adenda' : 'Adenda '.((int) $sc->adendas()->max('numero') + 1).' de '.$sc->codigo;
            })
            ->modalDescription('Por partida, cuánto suma (positivo) o quita (negativo). Ninguna queda por debajo de lo ya valorizado en ella.')->modalSubmitActionLabel('Registrar adenda')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'motivo' => 'mayor_alcance', 'cambios' => []])
            ->schema(function (array $arguments): array {
                $e = app(SubcontratosService::class)->estado((int) ($arguments['id'] ?? 0));
                $lineas = collect($e['alcance'] ?? [])->mapWithKeys(fn (array $l): array => [$l['id'] => $l['nombre'].' · S/ '.number_format((float) $l['monto'], 2).' (valorizado S/ '.number_format((float) $l['valorizado'], 2).')'])->all();

                return [
                    DatePicker::make('fecha')->label('Fecha')->required()->native(false)->displayFormat('d/m/Y'),
                    Select::make('motivo')->label('Motivo')->required()->live()->options(SubcontratosService::MOTIVOS_ADENDA),
                    Textarea::make('motivo_detalle')->label('¿Cuál?')->rows(2)->maxLength(300)->visible(fn (Get $get): bool => $get('motivo') === 'otro')->required(fn (Get $get): bool => $get('motivo') === 'otro'),
                    Repeater::make('cambios')->label('Cambios por partida')->columns(2)->minItems(1)->defaultItems(1)->schema([
                        Select::make('alcance')->label('Partida del alcance')->live()->required()->options($lineas + ['nueva' => '+ Partida nueva del árbol']),
                        TextInput::make('monto')->label('Suma (+) o quita (−), S/')->numeric()->required(),
                        Select::make('partida')->label('Partida nueva')->options(self::partidasDelSubcontrato((int) ($arguments['id'] ?? 0)))->visible(fn (Get $get): bool => $get('alcance') === 'nueva')->required(fn (Get $get): bool => $get('alcance') === 'nueva'),
                        TextInput::make('descripcion')->label('Descripción')->visible(fn (Get $get): bool => $get('alcance') === 'nueva'),
                    ]),
                ];
            })
            ->action(fn (array $data, array $arguments, Action $action) => $this->correr(CambiosDeSubcontratoService::PERMISO_ADENDA, [
                'subcontrato' => (int) ($arguments['id'] ?? 0), 'fecha' => $data['fecha'], 'motivo' => $data['motivo'], 'motivo_detalle' => $data['motivo_detalle'] ?? null,
                'cambios' => json_encode(array_map(fn (array $c): array => ['alcance' => is_numeric($c['alcance'] ?? null) ? (int) $c['alcance'] : null, 'partida' => is_numeric($c['partida'] ?? null) ? (int) $c['partida'] : null,
                    'descripcion' => $c['descripcion'] ?? null, 'monto' => (string) $c['monto']], array_values($data['cambios'] ?? []))),
            ], 'Adenda registrada: cambian el monto vigente y lo comprometido en las partidas.', $action));
    }

    /** Observación 22.5: «Anular», sin valorizaciones; libera lo comprometido. */
    public function anularSubcontratoAction(): Action
    {
        return Action::make('anularSubcontrato')->label('Anular')->icon('heroicon-o-no-symbol')->color('danger')
            ->modalHeading(fn (array $arguments): string => 'Anular '.(Subcontrato::query()->whereKey($arguments['id'] ?? 0)->value('codigo') ?? 'el subcontrato'))
            ->modalDescription('Libera lo comprometido en sus partidas. El subcontrato queda «Anulado» y se ve con el filtro de estado.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([
                Select::make('motivo')->label('Motivo')->required()->live()->options(SubcontratosService::MOTIVOS_ANULAR),
                Textarea::make('motivo_detalle')->label('¿Cuál?')->rows(2)->maxLength(300)->visible(fn (Get $get): bool => $get('motivo') === 'otro')->required(fn (Get $get): bool => $get('motivo') === 'otro'),
                DatePicker::make('fecha')->label('Fecha')->required()->native(false)->displayFormat('d/m/Y'),
            ])
            ->modalSubmitActionLabel('Anular')
            ->action(fn (array $data, array $arguments, Action $action) => $this->correr(CambiosDeSubcontratoService::PERMISO_ANULAR,
                ['subcontrato' => (int) ($arguments['id'] ?? 0), 'motivo' => $data['motivo'], 'motivo_detalle' => $data['motivo_detalle'] ?? null, 'fecha' => $data['fecha']],
                'Subcontrato anulado: lo comprometido en sus partidas quedó libre.', $action));
    }

    /** Observación 22.5: «Culminar», con el 100 % aprobado. */
    public function culminarSubcontratoAction(): Action
    {
        return Action::make('culminarSubcontrato')->label('Culminar')->icon('heroicon-o-flag')
            ->modalHeading(fn (array $arguments): string => 'Culminar '.(Subcontrato::query()->whereKey($arguments['id'] ?? 0)->value('codigo') ?? 'el subcontrato'))
            ->modalDescription(function (array $arguments): string {
                $e = app(SubcontratosService::class)->estado((int) ($arguments['id'] ?? 0));

                return $e !== null && bccomp($e['retencion'], '0', 2) > 0
                    ? 'Pasa a «Terminado». Aún tiene '.self::soles($e['retencion']).' de retención por devolver: la hoja lo sigue diciendo hasta liberarla.'
                    : 'Pasa a «Terminado».';
            })
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([DatePicker::make('fecha')->label('Fecha de culminación')->required()->native(false)->displayFormat('d/m/Y')->maxDate(Calendario::hoy())])
            ->modalSubmitActionLabel('Culminar')
            ->action(fn (array $data, array $arguments, Action $action) => $this->correr(CambiosDeSubcontratoService::PERMISO_CULMINAR,
                ['subcontrato' => (int) ($arguments['id'] ?? 0), 'fecha' => $data['fecha']], 'Subcontrato culminado: pasa a terminado.', $action));
    }
}
