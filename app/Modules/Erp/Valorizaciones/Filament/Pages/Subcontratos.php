<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Valorizaciones\Services\DesgloseCifrasSubcontratos;
use App\Modules\Erp\Valorizaciones\Services\SubcontratosService;
use App\Modules\Erp\Valorizaciones\Services\ValorizacionesService;
use App\Modules\Nucleo\Filament\Concerns\AbreHojaEnVentana;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * MVP rápido (t4-valorizaciones; observaciones 6, punto 12; observación 22.2, MV-194): una «hoja engrapada a su
 * contrato» por subcontrato, la bandeja «Por aprobar», seis cifras, filtros en columna a la izquierda (Estado, Avisos,
 * Proyecto, Contrato, Subcontratista, Año), buscador y orden por urgencia. Un clic abre la ficha completa en una ventana
 * al centro (`/subcontratos/{id}`). Todo sale de `SubcontratosService::estados()`.
 */
class Subcontratos extends Page
{
    use AbreHojaEnVentana;
    use AccionesDeSubcontrato;
    use FilaDeArranque;
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    public const array ESTADOS = ['en_ejecucion' => 'En ejecución', 'terminado' => 'Terminados', 'anulado' => 'Anulados'];

    /** Los avisos de la columna de filtros, con el tono de su punto (los de las cintas). */
    public const array AVISOS = ['alarma' => ['Le pagas de más', 'coral'], 'por_aprobar' => ['Por aprobar', 'ambar'], 'por_pagar' => ['Por pagar', 'ambar'], 'retencion' => ['Retención por devolver', 'ambar']];

    public const array ORDENES = ['urgencia' => 'Urgencia', 'monto' => 'Monto (mayor primero)', 'codigo' => 'Código', 'subcontratista' => 'Subcontratista'];

    protected static ?string $slug = 'subcontratos';

    protected static ?string $title = 'Subcontratos';

    protected static string|BackedEnum|null $navigationIcon = 'tq-hoja-tachuela';

    protected string $view = 'valorizaciones::subcontratos.pantalla';

    /** @var list<string> */
    #[Url(except: ['en_ejecucion', 'terminado'])]
    public array $estados = ['en_ejecucion', 'terminado'];

    /** @var list<string> */
    #[Url]
    public array $avisos = [];

    /** @var list<int|string> */
    #[Url]
    public array $proyectos = [];

    /** @var list<int|string> */
    #[Url]
    public array $contratos = [];

    /** @var list<string> */
    #[Url]
    public array $subcontratistas = [];

    /** @var list<int|string> */
    #[Url]
    public array $anios = [];

    #[Url]
    public string $buscar = '';

    #[Url(except: 'urgencia')]
    public string $orden = 'urgencia';

    /** Dirección vieja (`?filtro=por_aprobar`, de Mien y el buscador): pasa a su aviso. */
    #[Url]
    public ?string $filtro = null;

    public function mount(): void
    {
        if ($this->filtro !== null) {
            $aviso = ['con_aviso' => 'alarma', 'terminados' => null][$this->filtro] ?? $this->filtro;

            if ($this->filtro === 'terminados') {
                $this->estados = ['terminado'];
            } elseif (array_key_exists((string) $aviso, self::AVISOS)) {
                $this->avisos = [$aviso];
            }

            $this->filtro = null;
        }
    }

    /** Observación 19.3 (MV-173): cada cifra de arriba, y las seis de la ficha, abren su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasSubcontratos::class)->de((string) ($arguments['clave'] ?? ''));
    }

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can(ValorizacionesService::PERMISO_VER);
    }

    public function limpiar(): void
    {
        $this->estados = ['en_ejecucion', 'terminado'];
        $this->avisos = $this->proyectos = $this->contratos = $this->subcontratistas = $this->anios = [];
        $this->buscar = '';
        $this->volverAPagina1();
    }

    /** @param  array<string, mixed>  $e */
    public static function tieneAviso(array $e, string $aviso): bool
    {
        return match ($aviso) {
            'alarma' => $e['alarma'],
            'por_aprobar' => $e['pendientes'] !== [],
            'por_pagar' => bccomp($e['por_pagar'], '0', 2) > 0,
            'retencion' => ! $e['anulado'] && bccomp($e['retencion'], '0', 2) > 0 && ! $e['vigente'],
            default => false,
        };
    }

    /**
     * Las tarjetas filtradas, las opciones de cada grupo de filtros con su cantidad (contada con los demás grupos
     * aplicados), las cifras y la bandeja.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        $servicio = app(SubcontratosService::class);
        $todos = $servicio->estados();
        $texto = Str::lower(Str::ascii(trim($this->buscar)));
        $grupos = [
            'estados' => fn (array $e): bool => $this->estados === [] || in_array($e['estado'], $this->estados, true),
            'avisos' => fn (array $e): bool => $this->avisos === [] || array_filter($this->avisos, fn (string $a): bool => self::tieneAviso($e, $a)) !== [],
            'proyectos' => fn (array $e): bool => $this->proyectos === [] || in_array((string) $e['proyecto_id'], array_map('strval', $this->proyectos), true),
            'contratos' => fn (array $e): bool => $this->contratos === [] || in_array((string) $e['contrato_id'], array_map('strval', $this->contratos), true),
            'subcontratistas' => fn (array $e): bool => $this->subcontratistas === [] || in_array($e['subcontratista'], $this->subcontratistas, true),
            'anios' => fn (array $e): bool => $this->anios === [] || in_array((string) $e['anio'], array_map('strval', $this->anios), true),
            'buscar' => fn (array $e): bool => $texto === '' || str_contains(Str::lower(Str::ascii("{$e['subcontratista']} {$e['objeto']} {$e['codigo']} {$e['contrato']} {$e['proyecto']}")), $texto),
        ];
        $salvo = fn (string $grupo): array => array_values(array_filter($todos, fn (array $e): bool => array_reduce(array_keys($grupos), fn (bool $ok, string $g): bool => $ok && ($g === $grupo || $grupos[$g]($e)), true)));
        $cuenta = function (string $grupo, callable $clave) use ($salvo): array {
            $n = [];
            foreach ($salvo($grupo) as $e) {
                foreach ((array) $clave($e) as $k) {
                    $n[(string) $k] = ($n[(string) $k] ?? 0) + 1;
                }
            }

            return $n;
        };
        $tarjetas = $salvo('');
        $tarjetas = match ($this->orden) {
            'monto' => collect($tarjetas)->sortByDesc(fn (array $e): float => (float) $e['monto'])->values()->all(),
            'codigo' => collect($tarjetas)->sortBy('codigo')->values()->all(),
            'subcontratista' => collect($tarjetas)->sortBy('subcontratista')->values()->all(),
            default => $tarjetas,
        };
        $nEstados = $cuenta('estados', fn (array $e): string => $e['estado']);
        $nAvisos = $cuenta('avisos', fn (array $e): array => array_values(array_filter(array_keys(self::AVISOS), fn (string $a): bool => self::tieneAviso($e, $a))));
        $nProyectos = $cuenta('proyectos', fn (array $e): string => (string) $e['proyecto_id']);
        $nContratos = $cuenta('contratos', fn (array $e): string => (string) $e['contrato_id']);
        $nSubs = $cuenta('subcontratistas', fn (array $e): string => $e['subcontratista']);
        $nAnios = $cuenta('anios', fn (array $e): string => (string) $e['anio']);
        $bandeja = [];

        foreach ($todos as $e) {
            foreach ($e['pendientes'] as $v) {
                $bandeja[] = [...$v, 'sc' => $e];
            }
        }

        usort($bandeja, fn (array $a, array $b): int => $b['dias'] <=> $a['dias']);
        $unicos = fn (string $id, string $t): array => collect($todos)->filter(fn (array $e): bool => $e[$id] !== null)->mapWithKeys(fn (array $e): array => [(string) $e[$id] => $e[$t]])->sort()->all();
        ['items' => $pagina, 'pie' => $pie] = $this->paginarTarjetas($tarjetas, 6, 'subcontratos');

        return [
            'todos' => $todos, 'tarjetas' => $pagina, 'pie' => $pie, 'total' => count($tarjetas), 'cifras' => $servicio->cifras($todos), 'bandeja' => $bandeja,
            'opciones' => [
                'estados' => collect(self::ESTADOS)->map(fn (string $t, string $k): array => ['etiqueta' => $t, 'cantidad' => $nEstados[$k] ?? 0])->all(),
                'avisos' => collect(self::AVISOS)->map(fn (array $a, string $k): array => ['etiqueta' => $a[0], 'tono' => $a[1], 'cantidad' => $nAvisos[$k] ?? 0])->all(),
                'proyectos' => collect($unicos('proyecto_id', 'proyecto'))->map(fn (string $t, string $k): array => ['etiqueta' => $t, 'titulo' => collect($todos)->firstWhere('proyecto_id', (int) $k)['proyecto_nombre'] ?? '', 'cantidad' => $nProyectos[$k] ?? 0])->all(),
                'contratos' => collect($unicos('contrato_id', 'contrato'))->map(fn (string $t, string $k): array => ['etiqueta' => $t, 'titulo' => collect($todos)->firstWhere('contrato_id', (int) $k)['contrato_objeto'] ?? '', 'cantidad' => $nContratos[$k] ?? 0])->all(),
                'subcontratistas' => collect($todos)->pluck('subcontratista')->unique()->sort()->mapWithKeys(fn (string $s): array => [$s => ['etiqueta' => $s, 'cantidad' => $nSubs[$s] ?? 0]])->all(),
                'anios' => collect($todos)->pluck('anio')->unique()->sortDesc()->mapWithKeys(fn (int $a): array => [(string) $a => ['etiqueta' => (string) $a, 'cantidad' => $nAnios[(string) $a] ?? 0]])->all(),
            ],
            'conFiltros' => $this->estados !== ['en_ejecucion', 'terminado'] || $this->avisos !== [] || $this->proyectos !== [] || $this->contratos !== [] || $this->subcontratistas !== [] || $this->anios !== [] || $this->buscar !== '',
        ];
    }

    public static function urlFicha(int $id): string
    {
        return HojaSubcontrato::getUrl(['record' => $id]);
    }

    protected function direccionDeLista(): string
    {
        return Subcontratos::getUrl();
    }

    /**
     * Los botones de la hoja (acciones hijas de la ventana): valorizar, aprobar, liberar, «De dónde sale» y el menú ⋯.
     *
     * @return list<Action>
     */
    protected function accionesDeHoja(): array
    {
        return [
            $this->valorizarAction(), $this->aprobarAction(), $this->erpValorizacionesLiberarRetencionAction(), $this->deDondeSaleAction(),
            $this->editarSubcontratoAction(), $this->adendaSubcontratoAction(), $this->anularSubcontratoAction(), $this->culminarSubcontratoAction(),
        ];
    }

    /** Observación 22.2: la ficha completa del subcontrato, la hoja grande, en la ventana al centro. */
    protected function contenidoDeHoja(int $id): View
    {
        return view('valorizaciones::subcontratos.hoja', ['e' => app(SubcontratosService::class)->estado($id)]);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->valorizarAction(),
            Action::make('nuevo')->label('Nuevo subcontrato')->icon('heroicon-o-plus')->visible(fn (): bool => self::puedeGestionar())->slideOver()
                ->schema([
                    Select::make('proyecto')->label('Proyecto')->required()->live()->options(fn (): array => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('e.codigo', 'en_ejecucion')->selectRaw("p.id, p.codigo || ' · ' || p.nombre AS t")->pluck('t', 'p.id')->all()),
                    TextInput::make('subcontratista')->label('Subcontratista')->required(),
                    TextInput::make('ruc')->label('RUC')->maxLength(11),
                    TextInput::make('contacto')->label('Contacto')->maxLength(150),
                    TextInput::make('objeto')->label('Objeto')->required(),
                    TextInput::make('adelanto')->label('Adelanto (%)')->numeric()->default(20),
                    TextInput::make('retencion')->label('Retención de garantía (%)')->numeric()->default(5),
                    DatePicker::make('fecha_firma')->label('Firmado el')->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('plazo_hasta')->label('Plazo hasta')->native(false)->displayFormat('d/m/Y'),
                    Repeater::make('alcance')->label('Alcance por partida')->columns(3)->schema([
                        Select::make('partida')->label('Partida')->required()->options(fn (Get $get): array => Compras::partidasDe(is_numeric($get('../../proyecto')) ? (int) $get('../../proyecto') : null)),
                        TextInput::make('descripcion')->label('Descripción (opcional)'),
                        TextInput::make('monto')->label('Monto')->numeric()->required(),
                    ]),
                ])
                ->action(fn (array $data) => app(ValorizacionesService::class)->crearSubcontrato((int) $data['proyecto'], $data['subcontratista'], $data['objeto'], (string) $data['adelanto'], (string) $data['retencion'],
                    array_map(fn (array $a): array => ['partida' => (int) $a['partida'], 'monto' => (string) $a['monto'], 'descripcion' => $a['descripcion'] ?? null], array_values($data['alcance'])),
                    ['ruc' => $data['ruc'] ?? null, 'contacto' => $data['contacto'] ?? null, 'fecha_firma' => $data['fecha_firma'] ?? null, 'plazo_hasta' => $data['plazo_hasta'] ?? null])),
        ];
    }
}
