<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Filament\Concerns;

use App\Modules\Erp\Personal\Filament\Pages\Asignacion;
use App\Modules\Erp\Personal\Filament\Pages\Personas;
use App\Modules\Erp\Personal\Services\PersonalClaveService;
use App\Modules\Erp\Personal\Services\PersonalService;
use App\Modules\Erp\Personal\Services\PersonasService;
use App\Modules\Erp\Personal\Services\TareoService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use RuntimeException;

/**
 * Observación 13.4 (MV-124): el panel de una persona, el mismo en las pestañas Personas y Planilla de Fichas laborales.
 * Arriba su foto, categoría, vínculo y habilitación; pestañas Datos, Habilitación, Experiencia y Pagos (Pagos solo con
 * el permiso de planilla). Las acciones de la persona (foto, jornada, documento, CV, sueldo, salida) y los PDF (boleta,
 * hoja de personal clave, CV) se abren encima del panel: nada lleva a otra pantalla.
 */
trait PanelFichaLaboral
{
    /** La fila de la persona para el panel: sin datos de pago si quien mira no tiene el permiso de planilla. */
    public static function filaColaborador(int $id): ?array
    {
        $c = DB::table('colaboradores as c')->join('categorias_personal as k', 'k.id', '=', 'c.categoria_id')->where('c.id', $id)->first(['c.*', 'k.nombre as categoria']);

        return $c === null ? null : PersonasService::sinDatosDePago((array) $c);
    }

    /**
     * @param  ?array<string, mixed>  $record  una fila de Pagos del mes (colaborador_id)
     * @param  array<string, mixed>  $arguments  o, desde una tarjeta de Colaboradores (MV-156), `['id' => …]`
     */
    private static function idColaborador(?array $record, array $arguments = []): int
    {
        return (int) ($record['colaborador_id'] ?? $record['id'] ?? $arguments['id'] ?? 0);
    }

    protected function fichaAction(string $pestana = 'datos'): Action
    {
        return Action::make('ficha')->label('Ficha')->color('gray')->icon('heroicon-o-identification')->slideOver()->modalWidth('2xl')
            ->modalHeading(fn (?array $record, array $arguments): string => (string) (DB::table('colaboradores')->where('id', self::idColaborador($record, $arguments))->value('nombres') ?? ''))
            ->registerModalActions([$this->panelDocumentoAction(), $this->panelCvAction(), $this->panelFotoAction(), $this->panelJornadaAction(), $this->panelSueldoAction(), $this->panelSalidaAction(), $this->panelPdfAction()])
            ->modalContent(function (Action $action, ?array $record, array $arguments) use ($pestana) {
                $id = self::idColaborador($record, $arguments);
                $c = self::filaColaborador($id);
                if ($c === null) {
                    return new HtmlString('<p>Esa persona ya no existe.</p>');
                }

                return view('personal::ficha-laboral', ['action' => $action, 'c' => (object) $c, 'pestana' => $pestana,
                    'requisitos' => app(PersonasService::class)->requisitos($id), 'faltan' => app(PersonasService::class)->faltantes($id),
                    'certificaciones' => app(PersonalClaveService::class)->certificaciones($id), 'experiencia' => app(PersonalClaveService::class)->experiencia($id),
                    'pagos' => app(PersonasService::class)->pagos($id), 'puedeTarear' => self::puedeTarear(), 'puedePlanilla' => PersonasService::puedeVerPagos()]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    private static function puedeTarear(): bool
    {
        return auth()->user()?->can(PersonalService::PERMISO_TAREAR) ?? false;
    }

    private static function nombre(array $a): string
    {
        return (string) (DB::table('colaboradores')->where('id', $a['colaborador'] ?? 0)->value('nombres') ?? '');
    }

    private function panelDocumentoAction(): Action
    {
        return Action::make('panelDocumento')->label('Agregar documento')->icon('heroicon-o-document-plus')->color('gray')->visible(fn (): bool => self::puedeTarear())
            ->modalHeading(fn (array $arguments): string => 'Documento de '.self::nombre($arguments))
            ->fillForm(fn (array $arguments): array => ['tipo' => $arguments['tipo'] ?? null])
            ->schema([Select::make('tipo')->label('Tipo')->options(Personas::TIPOS_DOC)->required(), TextInput::make('nombre')->label('Nombre')->required(), TextInput::make('emisor')->label('Emisor'),
                DatePicker::make('vence')->label('Vence')->format('Y-m-d')])
            ->action(fn (array $arguments, array $data) => app(PersonasService::class)->documento((int) $arguments['colaborador'], $data['tipo'], $data['nombre'], $data['emisor'] ?? null, $data['vence'] ?? null));
    }

    private function panelCvAction(): Action
    {
        return Action::make('panelCv')->label('Subir CV')->icon('heroicon-o-paper-clip')->color('gray')->visible(fn (): bool => self::puedeTarear())
            ->modalHeading(fn (array $arguments): string => 'CV de '.self::nombre($arguments))
            ->fillForm(fn (array $arguments): array => ['cv' => DB::table('colaboradores')->where('id', $arguments['colaborador'] ?? 0)->value('cv_ruta')])
            ->schema([FileUpload::make('cv')->label('CV (PDF, Word o imagen)')->disk(PersonasService::DISCO_CV)->directory('personal/cv')->maxSize(10240)
                ->acceptedFileTypes(['application/pdf', 'image/*', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])])
            ->action(fn (array $arguments, array $data) => app(PersonasService::class)->cv('colaboradores', (int) $arguments['colaborador'], $data['cv'] ?? null));
    }

    private function panelFotoAction(): Action
    {
        return Action::make('panelFoto')->label('Foto')->icon('heroicon-o-camera')->color('gray')->visible(fn (): bool => self::puedeTarear())
            ->modalHeading(fn (array $arguments): string => 'Foto de '.self::nombre($arguments))
            ->fillForm(fn (array $arguments): array => ['sexo' => DB::table('colaboradores')->where('id', $arguments['colaborador'] ?? 0)->value('sexo')])
            ->schema([Select::make('sexo')->label('Sexo')->options(PersonalService::SEXOS)->required(), Asignacion::campoFoto()->required(false)->helperText('')])
            ->action(function (array $arguments, array $data): void {
                DB::table('colaboradores')->where('id', $arguments['colaborador'])->update(['sexo' => $data['sexo'], 'updated_at' => now()]);
                Asignacion::guardarFoto((int) $arguments['colaborador'], $data['foto'] ?? null);
            });
    }

    private function panelJornadaAction(): Action
    {
        return Action::make('panelJornada')->label('Cambiar jornada')->icon('heroicon-o-clock')->color('gray')->visible(fn (): bool => self::puedeTarear())
            ->modalHeading(fn (array $arguments): string => 'Jornada de '.self::nombre($arguments))
            ->fillForm(fn (array $arguments): array => ['jornada' => TareoService::jornadaDe((array) DB::table('colaboradores')->find($arguments['colaborador'] ?? 0))])
            ->schema([Asignacion::campoJornada()])
            ->action(fn (array $arguments, array $data) => app(TareoService::class)->cambiarJornada((int) $arguments['colaborador'], $data['jornada'] ?? []));
    }

    private function panelSueldoAction(): Action
    {
        return Action::make('panelSueldo')->label('Cambiar sueldo')->icon('heroicon-o-banknotes')->color('gray')->visible(fn (): bool => PersonasService::puedeVerPagos())
            ->modalHeading(fn (array $arguments): string => 'Sueldo de '.self::nombre($arguments))
            ->modalDescription('Queda en su historia. La planilla de cada mes usa el sueldo que regía ese mes.')
            ->fillForm(fn (array $arguments): array => [...app(PersonasService::class)->remuneracionAl((int) ($arguments['colaborador'] ?? 0), Calendario::hoy()), 'desde' => Calendario::hoy()])
            ->schema([TextInput::make('remuneracion')->label('Sueldo mensual (S/)')->numeric()->minValue(0.01)->required(), Select::make('regimen')->label('Régimen')->options(['onp' => 'ONP', 'afp' => 'AFP'])->required(),
                DatePicker::make('desde')->label('Desde')->required()->format('Y-m-d'), TextInput::make('motivo')->label('Motivo')->maxLength(200)->placeholder('Aumento por desempeño, cambio de cargo…')])
            ->action(function (array $arguments, array $data): void {
                try {
                    app(PersonasService::class)->cambiarRemuneracion((int) $arguments['colaborador'], number_format((float) $data['remuneracion'], 2, '.', ''), $data['regimen'], CarbonImmutable::parse($data['desde']), $data['motivo'] ?? null);
                    Notification::make()->success()->title('Sueldo guardado.')->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    private function panelSalidaAction(): Action
    {
        return Action::make('panelSalida')->label('Registrar salida')->icon('heroicon-o-arrow-right-start-on-rectangle')->color('danger')->visible(fn (): bool => PersonasService::puedeVerPagos())
            ->modalHeading(fn (array $arguments): string => 'Salida de '.self::nombre($arguments))
            ->modalDescription(fn (array $arguments): string => 'Lo que hay que resolver: '.collect(app(PersonasService::class)->pendientesDeSalida((int) ($arguments['colaborador'] ?? 0)))
                ->map(fn (array $p): string => ($p['resuelto'] ? '✓ ' : '• ')."{$p['que']} ({$p['detalle']})")->implode('; ').'. Al registrar: se liberan sus asignaciones, se revoca su acceso y se calcula su liquidación.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([DatePicker::make('fecha')->label('Fecha de salida')->required()->format('Y-m-d'), TextInput::make('motivo')->label('Motivo y nota de traspaso')->required()->maxLength(200)])
            ->action(fn (array $arguments, array $data) => Notification::make()->success()->title('Salida registrada · liquidación S/ '.number_format((float) app(PersonasService::class)->salida((int) $arguments['colaborador'], CarbonImmutable::parse($data['fecha']), $data['motivo']), 2))->send());
    }

    /** Un PDF (boleta, hoja de personal clave o CV) dentro de la pantalla, encima del panel. */
    private function panelPdfAction(): Action
    {
        return Action::make('panelPdf')->modalWidth('5xl')->modalHeading(fn (array $arguments): string => (string) ($arguments['titulo'] ?? 'Documento'))
            ->modalContent(fn (array $arguments) => ! str_starts_with((string) ($arguments['url'] ?? ''), '/personal/') ? new HtmlString('') : new HtmlString('<iframe src="'.e(url((string) $arguments['url'])).'" title="'.e((string) ($arguments['titulo'] ?? 'Documento')).'" style="width: 100%; height: 75vh; border: 0; border-radius: 0.5rem; background: #fff"></iframe>'))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }
}
