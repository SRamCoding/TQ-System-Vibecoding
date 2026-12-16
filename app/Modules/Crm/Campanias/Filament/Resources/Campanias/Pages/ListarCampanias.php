<?php

declare(strict_types=1);

namespace App\Modules\Crm\Campanias\Filament\Resources\Campanias\Pages;

use App\Modules\Crm\Campanias\Filament\AtajosDeCampania;
use App\Modules\Crm\Campanias\Filament\Resources\Campanias\CampaniaResource;
use App\Modules\Crm\Campanias\Filament\Resources\Leads\LeadResource;
use App\Modules\Crm\Campanias\Models\Campania;
use App\Modules\Crm\Campanias\Services\CampaniasService;
use App\Modules\Crm\Campanias\Services\DesgloseCifrasCampanias;
use App\Modules\Crm\Campanias\Services\LeadsService;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 7.6 (MV-079, lienzos `campanias/Main.dc.html` y `Clientes.dc.html`): la caja Marketing (MV-223; antes «Campañas») con secciones en
 * chips: **Campañas** (cinco cifras del año y una tarjeta por campaña con su mini embudo, gasto real contra presupuesto,
 * lo ganado, el margen de lo ganado y el retorno; Formulario y QR, Registrar gasto, Ver contactos) y **Volver a vender**
 * (tres grupos que arma el sistema, con «Ver la lista» y «Crear campaña»). El Radar del PAC espera la decisión de
 * Sebastián (investigación hecha); el calendario queda para más adelante.
 */
final class ListarCampanias extends Page
{
    use AtajosDeCampania;
    use PaginaDeTarjetas; // MV-191 y MV-207: nueve tarjetas de campaña por página (tres filas de tres), con el pie común.
    use TieneDeDondeSale;

    /** Observación 19.3 (MV-173): cada cifra de arriba (Campañas o Canales) abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        $clave = (string) ($arguments['clave'] ?? '');
        $s = app(DesgloseCifrasCampanias::class);
        $periodo = str_starts_with($clave, 'canal-') ? $this->periodoDeCanales() : $this->periodoComun();

        return str_starts_with($clave, 'canal-')
            ? $s->deCanales(substr($clave, 6), $periodo, CampaniasService::TEXTO_PERIODO[$periodo])
            : $s->delPeriodo($clave, $periodo);
    }

    protected static string $resource = CampaniaResource::class;

    protected static ?string $title = 'Marketing';

    #[Url(as: 'seccion', except: 'campanias')]
    public string $seccion = 'campanias';

    /** Observación 23.3 (MV-202): un solo periodo para las tres vistas (por defecto el trimestre), en la dirección. */
    #[Url(as: 'periodo', except: 'trimestre')]
    public string $periodo = 'trimestre';

    /** Observación 23.3 (MV-202): «Ver solo este mes»: Canales no se amplía aunque el periodo no tenga contactos. */
    #[Url(as: 'solo', except: false)]
    public bool $soloPeriodo = false;

    #[Url(as: 'orden', except: 'leads')]
    public string $ordenCanales = 'leads';

    /** Observación 24.1 (MV-207): los filtros de la columna izquierda, el buscador y el orden de las tarjetas. */
    #[Url(as: 'estado', except: '')]
    public string $estado = '';

    /** @var list<string> */
    #[Url(as: 'resultado', except: [])]
    public array $resultado = [];

    /** @var list<string> */
    #[Url(as: 'tipo', except: [])]
    public array $tipos = [];

    #[Url(as: 'buscar', except: '')]
    public string $buscar = '';

    #[Url(as: 'ordenar', except: 'recientes')]
    public string $orden = 'recientes';

    public function limpiar(): void
    {
        $this->reset('estado', 'resultado', 'tipos', 'buscar');
        $this->volverAPagina1();
    }

    /** El grupo de Volver a vender abierto en «Ver la lista». */
    #[Url(as: 'grupo')]
    public ?string $grupo = null;

    /** Los clientes marcados de ese grupo (cuenta => incluido). */
    public array $incluidos = [];

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public function getHeading(): string
    {
        return '';
    }

    private static function puede(): bool
    {
        return LeadResource::puede(LeadsService::PERMISO_GESTIONAR);
    }

    public function mount(): void
    {
        // Observación 9.12: la dirección vieja («?seccion=clientes») lleva a «Volver a vender».
        if ($this->seccion === 'clientes') {
            $this->seccion = 'volver-a-vender';
        }

        if ($this->grupo !== null) {
            $grupo = $this->grupo;
            $this->grupo = null;
            $this->verLista($grupo);
        }
    }

    public function updatedPeriodo(): void
    {
        $this->soloPeriodo = false;
    }

    public function updatedSeccion(): void
    {
        $this->pagina = 1;
    }

    private function periodoComun(): string
    {
        return array_key_exists($this->periodo, CampaniasService::PERIODOS) ? $this->periodo : 'trimestre';
    }

    /** Observación 23.3 (MV-202): el periodo que Canales muestra: el elegido o, si no entró nadie, el siguiente más amplio. */
    private function periodoDeCanales(): string
    {
        return $this->soloPeriodo ? $this->periodoComun() : app(CampaniasService::class)->periodoConContactos($this->periodoComun());
    }

    /** Observación 23.3 (MV-202): «Ver los N ›» abre la lista del grupo en una ventana al medio, con los clientes marcados. */
    public function verGrupoAction(): Action
    {
        return Action::make('verGrupo')->modalWidth(Width::TwoExtraLarge)
            ->mountUsing(function (array $arguments): void {
                $this->grupo = null;
                $this->verLista((string) ($arguments['grupo'] ?? ''));
            })
            ->modalHeading(fn (): string => CampaniasService::GRUPOS[$this->grupo ?? ''][0] ?? 'Clientes')
            ->modalDescription(fn (): string => CampaniasService::GRUPOS[$this->grupo ?? ''][1] ?? '')
            ->modalContent(fn () => view('campanias::grupo-lista', ['grupo' => app(CampaniasService::class)->grupos()[$this->grupo ?? ''] ?? null]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->extraModalFooterActions(fn (): array => self::puede() ? [
                Action::make('crearDesdeLista')->label('Crear campaña con estos')->action(fn () => $this->replaceMountedAction('crearCampania')),
            ] : []);
    }

    public function verLista(string $grupo): void
    {
        $this->grupo = $this->grupo === $grupo ? null : $grupo;
        $this->incluidos = [];

        foreach ($this->grupo === null ? [] : app(CampaniasService::class)->grupos()[$grupo]['clientes'] as $c) {
            $this->incluidos[(string) $c['cuenta']] = true;
        }
    }

    public function crearDesde(string $grupo): void
    {
        if ($this->grupo !== $grupo) {
            $this->verLista($grupo);
        }

        $this->mountAction('crearCampania');
    }

    /** Observación 23.3 (MV-202): «+ Nueva campaña» va arriba a la derecha en las tres vistas. */
    public function nuevaAction(): Action
    {
        return Action::make('nueva')->label('Nueva campaña')->icon('heroicon-o-plus')->slideOver()->visible(self::puede(...))
            ->schema([
                TextInput::make('nombre')->label('Nombre')->required()->maxLength(150),
                Select::make('tipo')->label('Tipo')->required()->options(Campania::TIPOS),
                // Observación 9.3: el canal de la campaña; sus contactos llegan con ese canal.
                Select::make('canal_lead_id')->label('Canal')->required()
                    ->options(fn (): array => array_map(fn (array $c): string => $c['nombre'], app(LeadsService::class)->canales(soloActivos: true))),
                DatePicker::make('desde')->label('Desde')->required(),
                DatePicker::make('hasta')->label('Hasta'),
                TextInput::make('presupuesto')->label('Presupuesto (S/)')->numeric()->minValue(0),
                Textarea::make('objetivo')->label('Objetivo')->rows(3),
            ])
            ->action(fn (array $data) => $this->redirect(VerCampania::getUrl(['record' => Campania::query()->create([...$data, 'es_activa' => true])])));
    }

    /** «Crear campaña» desde un grupo de Volver a vender: con los marcados y el seguimiento editable. */
    public function crearCampaniaAction(): Action
    {
        return Action::make('crearCampania')->label('Crear campaña')->visible(self::puede(...))->slideOver()
            ->modalHeading(fn (): string => 'Nueva campaña · '.(CampaniasService::GRUPOS[$this->grupo ?? ''][1] ?? ''))
            ->fillForm(fn (): array => ['nombre' => ucfirst(CampaniasService::GRUPOS[$this->grupo ?? 'garantia'][2]).' '.CarbonImmutable::parse(Calendario::hoy())->year,
                'responsable' => auth()->id(), 'pasos' => CampaniasService::SEGUIMIENTO])
            ->schema([
                Text::make(fn (): string => count(array_filter($this->incluidos)).' clientes · '.(CampaniasService::GRUPOS[$this->grupo ?? ''][0] ?? '')),
                TextInput::make('nombre')->label('Nombre')->required()->maxLength(150),
                Select::make('responsable')->label('Responsable de las tareas')->required()
                    ->options(fn (): array => User::query()->where('es_activo', true)->where('es_sistema', false)->orderBy('name')->pluck('name', 'id')->all()),
                Repeater::make('pasos')->label('Seguimiento')->columns(6)->reorderable(false)->schema([
                    TextInput::make('dia')->label('Día')->numeric()->required()->minValue(1)->columnSpan(1),
                    Select::make('canal')->label('Canal')->required()->options(['correo' => 'Correo', 'whatsapp' => 'WhatsApp', 'llamada' => 'Llamada'])->columnSpan(2),
                    Textarea::make('texto')->label('Plantilla')->required()->rows(2)->columnSpan(6)->helperText('{cliente}, {oferta} y {proyecto} se reemplazan.'),
                ]),
                Text::make('No se envía nada: cada paso es una tarea en la agenda (y en Mien) del responsable, con el texto listo para copiar. Las respuestas entran a Oportunidades como «Por calificar», con esta campaña.'),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    /** @var User $u */
                    $u = User::query()->findOrFail((int) $data['responsable']);
                    $c = app(CampaniasService::class)->crearCampaniaAClientes((string) $this->grupo, $data['nombre'], array_map('intval', array_keys(array_filter($this->incluidos))), array_values($data['pasos']), $u);
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();

                    return;
                }

                Notification::make()->success()->title('Campaña creada: sus pasos ya están como tareas en Mien.')->send();
                $this->redirect(VerCampania::getUrl(['record' => $c]), navigate: true);
            });
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('campanias::pantalla')->viewData(function (): array {
                $s = app(CampaniasService::class);
                $periodo = $this->periodoComun();
                $canales = $this->seccion === 'canales' ? $this->periodoDeCanales() : null;
                $retorno = $this->seccion === 'campanias' ? $s->retorno($periodo) : null;
                $grupos = $s->grupos();
                $filtros = $retorno === null ? null : $s->filtrar($retorno['tarjetas'], $this->estado, $this->resultado, $this->tipos, $this->buscar, $this->orden);

                return [
                    'periodo' => $periodo,
                    'retorno' => $retorno,
                    'pagina' => $retorno === null ? null : $this->paginarTarjetas($filtros['tarjetas'], 'campañas'),
                    'filtros' => $filtros,
                    'grupos' => $grupos,
                    'canales' => $canales === null ? null : $s->canales($canales, array_key_exists($this->ordenCanales, CampaniasService::ORDENES_CANALES) ? $this->ordenCanales : 'leads'),
                    'periodoCanales' => $canales,
                    // Las cantidades del cambio de vista: campañas del periodo, canales con contactos en lo que muestra Canales y clientes para volver a vender.
                    'cuantos' => ['campanias' => $retorno === null ? $s->cuantasCampanias($periodo) : count($retorno['tarjetas']),
                        'canales' => $s->cuantosCanales($canales ?? ($this->soloPeriodo ? $periodo : $s->periodoConContactos($periodo))),
                        'volver' => array_sum(array_map(fn (array $g): int => count($g['clientes']), $grupos))],
                    'puede' => self::puede(),
                    'atajo' => $this->datosAtajo(),
                ];
            }),
        ]);
    }
}
