<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Filament\Pages;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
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
 * Lo aprendido (t9-cierre; observación 16.2.5, MV-144; observación 18.7, MV-163): las lecciones de todo el ciclo, cada
 * una con su origen, su causa, qué hacer la próxima vez y de dónde salió. Buscador grande, chips por origen
 * (Proyectos · Oportunidades · Licitaciones · Compras · Postventa) y por causa, con su cantidad, y tarjetas en dos
 * columnas («usada N veces»). «Anotar lo aprendido» llega aquí con el origen ya puesto: `?origen=<origen>&id=<registro>`
 * (o `?origen=compras&proveedor=<ficha>`), y desde el panel del margen `?anotar=<proyecto>&causa=…&sobre=…`.
 *
 * Observación 21.14 (MV-191): el origen manda (control segmentado con su cantidad); debajo, solo las causas de ese
 * origen (con «Todo el ciclo», agrupadas por tipo: la causa queda como `<grupo>.<causa>`); tarjetas de la más usada a
 * la menos usada, ocho por página (`?pagina=`).
 */
final class LoAprendido extends Page
{
    use PaginaDeTarjetas;

    /** MV-191: ocho tarjetas por página (cuatro filas de dos). */
    private const int POR_PAGINA = 8;

    protected static ?string $slug = 'lo-aprendido';

    protected static ?string $title = 'Lo aprendido';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-light-bulb';

    protected string $view = 'cierre::lo-aprendido';

    #[Url(except: '')]
    public string $buscar = '';

    #[Url(except: '')]
    public string $causa = '';

    #[Url(except: '')]
    public string $origen = '';

    public static function canAccess(): bool
    {
        $u = Filament::auth()->user();

        return $u instanceof User && $u->can('erp.proyectos.ver');
    }

    public function mount(): void
    {
        $q = request()->query();
        $origen = is_numeric($q['anotar'] ?? null) ? 'proyecto' : (string) ($q['origen'] ?? '');
        $id = $q['anotar'] ?? $q['id'] ?? null;
        if (isset(LeccionesService::ORIGENES[$origen]) && (is_numeric($id) || is_numeric($q['proveedor'] ?? null))) {
            $this->defaultAction = 'nueva';
            $this->defaultActionArguments = ['origen' => $origen, 'registro' => is_numeric($id) ? (int) $id : null, 'proveedor' => is_numeric($q['proveedor'] ?? null) ? (int) $q['proveedor'] : null,
                'causa' => (string) ($q['causa'] ?? ''), 'sobre' => (string) ($q['sobre'] ?? '')];
            $this->origen = '';
        }
    }

    public function elegirCausa(string $causa): void
    {
        $this->causa = $this->causa === $causa ? '' : $causa;
        $this->volverAPagina1();
    }

    /** MV-163: el chip de origen; al cambiarlo, la causa elegida se suelta (cada origen tiene las suyas). */
    public function elegirOrigen(string $origen): void
    {
        $this->origen = $this->origen === $origen || ! isset(LeccionesService::ORIGENES[$origen]) ? '' : $origen;
        $this->causa = '';
        $this->volverAPagina1();
    }

    /**
     * Los registros que se pueden elegir para un origen (el código y el nombre).
     *
     * @return array<int, string>
     */
    private static function registros(string $origen): array
    {
        return match ($origen) {
            'proyecto' => DB::table('proyectos')->where('es_interno', false)->orderByDesc('codigo')->get(['id', 'codigo', 'nombre'])->mapWithKeys(fn ($p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all(),
            'oportunidad' => DB::table('oportunidades')->orderByDesc('numero')->get(['id', 'numero', 'nombre'])->mapWithKeys(fn ($o): array => [$o->id => "{$o->numero} · {$o->nombre}"])->all(),
            'licitacion' => DB::table('licitaciones')->orderByDesc('id')->get(['id', 'nomenclatura', 'objeto'])->mapWithKeys(fn ($l): array => [$l->id => "{$l->nomenclatura} · ".mb_strimwidth((string) $l->objeto, 0, 80, '…')])->all(),
            'compras' => DB::table('ordenes')->orderByDesc('codigo')->get(['id', 'codigo', 'proveedor_nombre'])->mapWithKeys(fn ($o): array => [$o->id => "{$o->codigo} · {$o->proveedor_nombre}"])->all(),
            'postventa' => DB::table('tickets_postventa')->orderByDesc('codigo')->get(['id', 'codigo', 'equipo'])->mapWithKeys(fn ($t): array => [$t->id => "{$t->codigo} · {$t->equipo}"])->all(),
            default => [],
        };
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $s = app(LeccionesService::class);
        $cuentas = $s->porOrigenYCausa($this->buscar);
        $porOrigen = array_map('array_sum', $cuentas);

        // Las filas de causas: con un origen elegido, una sola fila sin etiqueta; con «Todo el ciclo», una por grupo.
        $grupos = $this->origen !== ''
            ? ['' => ['nombre' => '', 'origenes' => [$this->origen]]]
            : LeccionesService::GRUPOS;
        $filas = [];
        foreach ($grupos as $g => $grupo) {
            $chips = [];
            foreach ($grupo['origenes'] as $o) {
                // En el orden del catálogo (Listas), con «Otro» al final; solo las que tienen lecciones.
                $hay = $cuentas[$o] ?? [];
                foreach (array_intersect_key($s->causas($o), $hay) + $hay as $codigo => $_) {
                    $n = $hay[$codigo];
                    $clave = $g === '' ? $codigo : "{$g}.{$codigo}";
                    $chips[$clave] ??= ['clave' => $clave, 'nombre' => $s->nombreCausa($o, $codigo), 'n' => 0];
                    $chips[$clave]['n'] += $n;
                }
            }
            if ($chips !== []) {
                $filas[] = ['etiqueta' => $grupo['nombre'], 'chips' => array_values($chips)];
            }
        }

        // La causa elegida: `<causa>` con un origen, `<grupo>.<causa>` con «Todo el ciclo».
        [$grupo, $causa] = str_contains($this->causa, '.') ? explode('.', $this->causa, 2) : ['', $this->causa];
        $origenes = $this->origen !== '' ? $this->origen : (LeccionesService::GRUPOS[$grupo]['origenes'] ?? null);
        $causaNombre = '';
        foreach ($filas as $f) {
            foreach ($f['chips'] as $c) {
                $causaNombre = $c['clave'] === $this->causa ? $c['nombre'] : $causaNombre;
            }
        }
        ['items' => $lecciones, 'pie' => $pie] = $this->paginarTarjetas($s->lista($this->buscar, $causa, $origenes), self::POR_PAGINA, 'lecciones');

        return ['lecciones' => $lecciones, 'pie' => $pie, 'filas' => $filas, 'causaNombre' => $causaNombre,
            'origenes' => LeccionesService::ORIGENES, 'porOrigen' => $porOrigen];
    }

    /**
     * Una lección nueva (MV-163): de dónde sale (origen y el registro: proyecto, oportunidad, licitación, orden de compra
     * o ticket; en compras, o la ficha del proveedor), título corto, causa del catálogo de ese origen, qué hacer la
     * próxima vez y, si se quiere, de qué partida, material o equipo salió.
     */
    public function nuevaAction(): Action
    {
        return Action::make('nueva')->label('Anotar una lección')->modalHeading('Anotar lo aprendido')->modalWidth('lg')
            ->fillForm(fn (array $arguments): array => ['origen' => $arguments['origen'] ?? 'proyecto', 'registro' => $arguments['registro'] ?? null, 'proveedor' => $arguments['proveedor'] ?? null,
                'causa' => ($arguments['causa'] ?? '') ?: null, 'sobre' => ($arguments['sobre'] ?? '') ?: null])
            ->schema([
                Select::make('origen')->label('De dónde sale')->options(array_map(fn (array $o): string => $o['nombre'], LeccionesService::ORIGENES))->required()->live()
                    ->afterStateUpdated(fn (callable $set) => [$set('registro', null), $set('causa', null)]),
                Select::make('registro')->searchable()
                    ->label(fn (Get $get): string => ['proyecto' => 'Proyecto', 'oportunidad' => 'Oportunidad', 'licitacion' => 'Licitación', 'compras' => 'Orden de compra', 'postventa' => 'Ticket'][$get('origen')] ?? 'Registro')
                    ->options(fn (Get $get): array => self::registros((string) $get('origen')))
                    ->required(fn (Get $get): bool => ! ($get('origen') === 'compras' && filled($get('proveedor'))))
                    ->helperText(fn (Get $get): ?string => $get('origen') === 'compras' ? 'O solo el proveedor, abajo, si no es de una orden en particular.' : null),
                Select::make('proveedor')->label('Proveedor')->searchable()->visible(fn (Get $get): bool => $get('origen') === 'compras')
                    ->options(fn (): array => DB::table('parties')->whereIn('id', DB::table('ordenes')->whereNotNull('proveedor_party_id')->select('proveedor_party_id'))->orderBy('razon_social')->pluck('razon_social', 'id')->all()),
                TextInput::make('titulo')->label('Título corto')->required()->maxLength(120)->placeholder('Las cámaras importadas llegan 70 días tarde'),
                Select::make('causa')->label('Causa')->options(fn (Get $get): array => app(LeccionesService::class)->causas((string) ($get('origen') ?: 'proyecto')))->required()->live(),
                TextInput::make('causa_otro')->label('¿Cuál?')->maxLength(120)->required()->visible(fn (Get $get): bool => $get('causa') === 'otro'),
                Textarea::make('que_hacer')->label('Qué hacer la próxima vez')->rows(3)->required(),
                TextInput::make('sobre')->label('De dónde salió (opcional)')->maxLength(200)->helperText('La partida, el material o el equipo; sirve para encontrar casos parecidos.'),
            ])
            ->action(function (array $data): void {
                try {
                    /** @var User $u */
                    $u = Filament::auth()->user();
                    app(LeccionesService::class)->crear($u, (string) $data['origen'], filled($data['registro'] ?? null) ? (int) $data['registro'] : null, (string) $data['titulo'], (string) $data['causa'],
                        $data['causa_otro'] ?? null, (string) $data['que_hacer'], $data['sobre'] ?? null, filled($data['proveedor'] ?? null) ? (int) $data['proveedor'] : null);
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
