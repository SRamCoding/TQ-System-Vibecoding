<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Filament\Pages;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Finanzas\Services\FacturasEmitidasService;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 26.7 (MV-245, lienzos `cobranzas/Valorizaciones.dc.html` y `cobranzas/FichaContratoVal.dc.html`).
 * Sin contrato: la portada con una tarjeta por contrato que valoriza (avance frente al plazo y la valorización del mes con
 * su tira de fases). Con `?contrato=`: la ficha del contrato, con sus cifras, la curva mes a mes y las valorizaciones
 * desplegables. El cálculo de cada valorización (t4-valorizaciones) no cambia.
 */
final class ValorizacionesDeContrato extends Page
{
    use FilaDeArranque;

    protected static ?string $slug = 'valorizaciones';

    protected static ?string $title = 'Valorizaciones';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected string $view = 'valorizaciones::valorizaciones';

    #[Url]
    public ?int $contrato = null;

    #[Url]
    public ?string $estado = null;

    /** @var list<string> */
    #[Url]
    public array $ritmos = [];

    /** @var list<string> */
    #[Url]
    public array $lineas = [];

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(ValorizacionesService::PERMISO_VER);
    }

    public function mount(): void
    {
        // «+ Nueva valorización» desde la portada llega a la ficha con la ventana abierta.
        if ($this->contrato !== null && request()->boolean('nueva')) {
            $this->defaultAction = 'nueva';
        }
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    private function c(): ?Contrato
    {
        return $this->contrato === null ? null : Contrato::query()->find($this->contrato);
    }

    public function puede(): bool
    {
        return auth()->user()?->can(ValorizacionesService::PERMISO_GESTIONAR) ?? false;
    }

    /** La portada lleva la fila de arranque (25.4); la ficha, el encabezado de siempre con su título y botones. */
    public function getHeader(): ?View
    {
        return $this->contrato === null ? view('nucleo::filament.arranque.cabecera', ['titulo' => $this->getHeading()]) : null;
    }

    public function volverA(): ?array
    {
        return $this->contrato === null ? null : ['Valorizaciones', url('/valorizaciones')];
    }

    public function getTitle(): string
    {
        $c = $this->c();

        return $c === null ? 'Valorizaciones' : 'Valorizaciones de '.$c->codigo;
    }

    public function getHeading(): string|HtmlString
    {
        $c = $this->c();

        return $c === null ? 'Valorizaciones' : (string) (DB::table('proyectos')->where('id', $c->proyecto_id)->value('nombre') ?? $c->objeto);
    }

    public function getSubheading(): string|HtmlString|null
    {
        $c = $this->c();

        if ($c === null) {
            return null;
        }

        $entidad = e((string) DB::table('parties')->where('id', $c->cliente_party_id)->value('razon_social'));
        $fin = CarbonImmutable::parse($c->fecha_inicio)->addDays((int) $c->plazo_dias);
        $partes = [e($c->codigo), $entidad];

        if ($c->fecha_firma !== null) {
            $partes[] = 'firmado el '.FacturasEmitidasService::fechaLarga(CarbonImmutable::parse($c->fecha_firma));
        }

        $partes[] = 'plazo hasta el '.FacturasEmitidasService::fechaLarga($fin).($fin->year !== CarbonImmutable::parse(Calendario::hoy())->year ? ' de '.$fin->year : '');

        if ($c->proyecto_id !== null) {
            $partes[] = '<a href="'.e(url('/proyectos/'.$c->proyecto_id)).'" style="color: #0E7490; font-weight: 600">ver el proyecto</a>';
        }

        return new HtmlString(implode(' · ', $partes));
    }

    /** @return array<string, mixed> */
    public function tablero(): array
    {
        return app(ValorizacionesService::class)->tablero(['estado' => $this->estado, 'ritmos' => $this->ritmos, 'lineas' => $this->lineas, 'buscar' => $this->buscar]);
    }

    /** @return array<string, mixed>|null */
    public function ficha(): ?array
    {
        return $this->contrato === null ? null : app(ValorizacionesService::class)->ficha($this->contrato);
    }

    public function elegirEstado(?string $estado): void
    {
        $this->estado = $estado !== null && array_key_exists($estado, ValorizacionesService::ESTADOS) ? $estado : null;
    }

    private function hacer(\Closure $paso, string $exito): void
    {
        try {
            $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($exito)->send();
    }

    protected function getHeaderActions(): array
    {
        $enFicha = fn (): bool => $this->contrato !== null;

        return [
            // Portada: la principal elige el contrato y abre su ficha con la ventana de la valorización.
            Action::make('nuevaPortada')->label('Nueva valorización')->icon('heroicon-o-plus')->visible(fn (): bool => ! $enFicha() && $this->puede())
                ->modalHeading('Nueva valorización')->modalSubmitActionLabel('Seguir')
                ->schema([Select::make('contrato')->label('Contrato')->required()->searchable()
                    ->options(fn (): array => Contrato::query()->where('estado', 'vigente')->orderBy('codigo')->get()->mapWithKeys(fn (Contrato $c): array => [$c->id => "{$c->codigo} · ".mb_substr($c->objeto, 0, 70)])->all())])
                ->action(fn (array $data) => $this->redirect('/valorizaciones?contrato='.(int) $data['contrato'].'&nueva=1', navigate: true)),
            Action::make('nueva')->label(fn (): string => 'Valorización de '.FacturasEmitidasService::mes($this->ficha()['siguiente'] ?? CarbonImmutable::parse(Calendario::hoy())))
                ->icon('heroicon-o-plus')->slideOver()->visible(fn (): bool => $enFicha() && $this->puede())
                ->modalHeading(fn (): string => 'Valorización de '.FacturasEmitidasService::mes($this->ficha()['siguiente'] ?? CarbonImmutable::parse(Calendario::hoy())))
                ->fillForm(fn (): array => ['periodo' => ($this->ficha()['siguiente'] ?? CarbonImmutable::parse(Calendario::hoy()))->format('Y-m'), 'materiales' => '0', 'retencion' => '0'])
                ->schema(fn (): array => [
                    TextInput::make('periodo')->label('Periodo (AAAA-MM)')->required()->regex('/^\d{4}-\d{2}$/'),
                    TextInput::make('materiales')->label('Amortización del adelanto de materiales (según consumo)')->numeric(),
                    TextInput::make('retencion')->label('Retención de garantía (%, si aplica en lugar de fianza)')->numeric(),
                    ...collect($this->c() === null ? [] : app(ValorizacionesService::class)->partidasContractuales($this->c()))->map(fn (array $p) => TextInput::make('p_'.str_replace('.', '_', $p['codigo']))
                        ->label("{$p['codigo']} {$p['descripcion']} · ".number_format((float) $p['total'], 2).' · ya valorizado '.(app(ValorizacionesService::class)->acumulado((int) $this->contrato)[$p['codigo']] ?? '0').' %')->numeric()->suffix('%'))->all(),
                ])
                ->action(function (array $data): void {
                    $avances = [];

                    foreach ($data as $k => $v) {
                        if (str_starts_with($k, 'p_') && filled($v)) {
                            $avances[str_replace('_', '.', substr($k, 2))] = (string) $v;
                        }
                    }

                    $this->hacer(fn () => app(ValorizacionesService::class)->armar((int) $this->contrato, $data['periodo'], $avances, (string) ($data['materiales'] ?? '0'), (string) ($data['retencion'] ?? '0')), 'Valorización armada en borrador.');
                }),
            Action::make('adelanto')->label('Registrar adelanto')->icon('heroicon-o-banknotes')->color('gray')->outlined()->visible(fn (): bool => $enFicha() && $this->puede())
                ->fillForm(fn (): array => ['tipo' => 'directo', 'porcentaje' => '10', 'fecha' => Calendario::hoy()])
                ->schema([
                    Select::make('tipo')->label('Tipo')->options(['directo' => 'Adelanto directo', 'materiales' => 'Adelanto de materiales'])->required(),
                    TextInput::make('monto')->label('Monto sin IGV')->numeric()->required(),
                    TextInput::make('porcentaje')->label('Se amortiza (% del avance)')->numeric()->required(),
                    DatePicker::make('fecha')->label('Recibido el')->required()->format('Y-m-d'),
                ])
                ->action(fn (array $data) => $this->hacer(fn () => app(ValorizacionesService::class)->registrarAdelanto((int) $this->contrato, $data['tipo'], (string) $data['monto'], (string) $data['porcentaje'], $data['fecha']), 'Adelanto registrado.')),
        ];
    }

    public function presentarAction(): Action
    {
        return Action::make('presentar')->label('Presentar a la entidad')->requiresConfirmation()->visible(fn (): bool => $this->puede())
            ->modalDescription('Queda presentada desde hoy: la entidad tiene '.ValorizacionesService::DIAS_APROBACION.' días para aprobarla.')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(ValorizacionesService::class)->presentar((int) $arguments['id']), 'Valorización presentada.'));
    }

    public function aprobarAction(): Action
    {
        return Action::make('aprobar')->label('La entidad la aprobó')->color('success')->requiresConfirmation()->visible(fn (): bool => $this->puede())
            ->modalDescription('Queda aprobada y pasa a «Listo para facturar» en Facturas emitidas.')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(ValorizacionesService::class)->aprobar((int) $arguments['id']), 'Aprobada: ya está en «Listo para facturar».'));
    }
}
