<?php

declare(strict_types=1);

namespace App\Modules\Nucleo\Filament\Pages;

use App\Modules\Nucleo\Acciones\ActualizarUbigeos;
use App\Modules\Nucleo\Enums\Catalogo;
use App\Modules\Nucleo\Enums\GrupoCatalogo;
use App\Modules\Nucleo\Excepciones\ErrorDeNegocio;
use App\Modules\Nucleo\Filament\AccionFilament;
use App\Modules\Nucleo\Filament\Clusters\Listas;
use App\Modules\Nucleo\Filament\Resources\Motivos\MotivoResource;
use App\Modules\Nucleo\Listas\RegistroListas;
use App\Modules\Nucleo\Models\Concerns\BusquedaSinAcentos;
use App\Modules\Nucleo\Models\Concerns\ElementoCatalogo;
use App\Modules\Nucleo\Models\RedSocial;
use App\Modules\Nucleo\Models\TipoMotivo;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\EdicionCatalogosService;
use App\Modules\Nucleo\Services\UbigeosService;
use App\Modules\Nucleo\Ubigeos\DiferenciaUbigeos;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;

/**
 * Los catálogos compartidos (M5). Plan 1.4j: al entrar, una caja por catálogo, agrupadas por tema y con un buscador;
 * al presionar una, su tabla se abre en un panel en el lugar de las cajas, con la lista de Configuración a la vista
 * (`?catalogo=…` lo abre directo; la X o Esc lo cierran). Agregar arriba de la tabla; editar, campos de
 * dinero, desactivar o activar y borrar en cada fila, todo por las acciones registradas `nucleo.<catalogo>.*`
 * (plan 1.2b). La versión se captura al abrir cada formulario. Lo que usa el sistema (moneda local, DNI, RUC,
 * roles como `cliente`) no ofrece desactivar ni borrar, y sus campos fijos se ven sin poder cambiarse (plan 1.3,
 * D3). En ubigeos, además, buscar y aplicar la actualización del INEI.
 */
final class Catalogos extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = Listas::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationLabel = 'Catálogos';

    protected static ?string $title = 'Listas';

    protected static ?string $slug = 'catalogos';

    protected static ?int $navigationSort = 3;

    /** El catálogo abierto en el panel, o null: las cajas. */
    #[Url]
    public ?string $catalogo = null;

    /** MV-226: la lista de motivos abierta en el panel (el id de su tipo), o null. */
    #[Url]
    public ?int $motivos = null;

    /** MV-226: Listas es una sola pantalla, sin columna izquierda. */
    public function getSubNavigation(): array
    {
        return [];
    }

    public static function canAccess(): bool
    {
        $usuario = Filament::auth()->user();

        return $usuario instanceof User && $usuario->can('catalogos.ver');
    }

    /**
     * Abre el panel de un catálogo sin recargar la página (se desliza; pedido del desarrollador, 2026-10-23): rehace la
     * tabla para ese catálogo. Uno que no existe no hace nada.
     */
    public function abrir(string $catalogo): void
    {
        if (Catalogo::tryFrom($catalogo) === null) {
            return;
        }

        // Observación 22.3 (MV-195): las líneas de solución tienen su propia pantalla (tarjetas con su ícono).
        if ($catalogo === Catalogo::LineasSolucion->value) {
            $this->redirect(LineasDeSolucion::getUrl(), navigate: true);

            return;
        }

        $this->motivos = null;
        $this->catalogo = $catalogo;
        $this->tableSearch = '';
        $this->resetTable();
    }

    /** MV-226: lo mismo con una lista de motivos. */
    public function abrirMotivos(int $tipo): void
    {
        if (TipoMotivo::query()->whereKey($tipo)->doesntExist()) {
            return;
        }

        $this->catalogo = null;
        $this->motivos = $tipo;
        $this->tableSearch = '';
        $this->resetTable();
    }

    public function mount(): void
    {
        if ($this->catalogo === Catalogo::LineasSolucion->value) {
            $this->redirect(LineasDeSolucion::getUrl());
        }
    }

    /** Cierra el panel (la vista ya lo deslizó afuera) y devuelve el foco a la caja del catálogo que estaba abierto. */
    public function cerrar(): void
    {
        $anterior = $this->abierto()?->value ?? ($this->motivos === null ? null : 'motivos-'.$this->motivos);
        $this->catalogo = null;
        $this->motivos = null;
        $this->tableSearch = '';
        $this->resetTable();

        if ($anterior !== null) {
            $this->js('document.querySelector('.json_encode('[data-catalogo="'.$anterior.'"]').')?.focus()');
        }
    }

    /** El abierto, o null si no hay ninguno (o el de la URL no existe). */
    public function abierto(): ?Catalogo
    {
        return Catalogo::tryFrom((string) $this->catalogo);
    }

    /** El de la tabla: el abierto; sin ninguno, la tabla no se dibuja. */
    public function actual(): Catalogo
    {
        return $this->abierto() ?? Catalogo::Monedas;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('nucleo::filament.catalogos.pantalla')->viewData(fn (): array => [
                'grupos' => $this->grupos(),
                'abierto' => $this->panel(),
            ]),
        ]);
    }

    /**
     * MV-226: todas las listas en una sola cuadrícula, por tema: los catálogos (se abren en el panel), las que tienen
     * pantalla propia (líneas de solución, categorías de herramienta) y una caja por lista de motivos.
     *
     * @return list<array{clave: string, nombre: string, cajas: list<array{clave: string, titulo: string, detalle: ?string, cantidad: string, descripcion: string, icono: string, url: string, abre: ?string}>}>
     */
    private function grupos(): array
    {
        $grupos = [];

        foreach (GrupoCatalogo::cases() as $grupo) {
            $cajas = array_map(function (Catalogo $c): array {
                $modelo = $c->modelo();
                $propia = $c === Catalogo::LineasSolucion;

                return ['clave' => $c->value, 'titulo' => $c->titulo(), 'detalle' => null, 'cantidad' => $c->activos($modelo::query()->where($modelo::columnaActivo(), true)->count()), 'descripcion' => $c->descripcion(), 'icono' => $c->icono(),
                    'url' => $propia ? LineasDeSolucion::getUrl() : self::getUrl(['catalogo' => $c->value]), 'abre' => $propia ? null : 'abrir('.json_encode($c->value).')'];
            }, $grupo->catalogos());

            foreach (app(RegistroListas::class)->delGrupo($grupo) as $l) {
                $cajas[] = ['clave' => $l['clave'], 'titulo' => $l['titulo'], 'detalle' => null, 'cantidad' => ($l['cantidad'])(), 'descripcion' => $l['descripcion'], 'icono' => $l['icono'], 'url' => ($l['url'])(), 'abre' => null];
            }

            $grupos[] = ['clave' => $grupo->value, 'nombre' => $grupo->etiqueta(), 'cajas' => $cajas];
        }

        $grupos[] = ['clave' => 'motivos', 'nombre' => 'Motivos', 'cajas' => TipoMotivo::query()->withCount(['motivos as activos' => fn (Builder $query) => $query->where('es_activo', true)])->orderBy('nombre')->get()
            ->map(function (TipoMotivo $t): array {
                [$titulo, $detalle] = [...explode(' · ', $t->nombre, 2), null];
                $n = (int) $t->getAttribute('activos');

                return ['clave' => 'motivos-'.$t->id, 'titulo' => $titulo, 'detalle' => $detalle === null ? null : mb_ucfirst($detalle), 'cantidad' => $n.($n === 1 ? ' motivo' : ' motivos'), 'descripcion' => 'Los motivos que se piden en: '.$t->nombre,
                    'icono' => self::iconoDeMotivos($t->nombre), 'url' => self::getUrl(['motivos' => $t->id]), 'abre' => "abrirMotivos({$t->id})"];
            })->all()];

        return $grupos;
    }

    private static function iconoDeMotivos(string $nombre): string
    {
        return match (true) {
            str_starts_with($nombre, 'Anular') => 'heroicon-o-no-symbol',
            str_starts_with($nombre, 'Causas') => 'heroicon-o-light-bulb',
            str_starts_with($nombre, 'Desactivar') => 'heroicon-o-eye-slash',
            str_starts_with($nombre, 'Rechazo'), str_starts_with($nombre, 'Perder') => 'heroicon-o-hand-thumb-down',
            str_starts_with($nombre, 'Retroceder'), str_starts_with($nombre, 'Volver') => 'heroicon-o-arrow-uturn-left',
            str_starts_with($nombre, 'Versión') => 'heroicon-o-document-duplicate',
            str_contains($nombre, 'partida'), str_contains($nombre, 'presupuestado') => 'heroicon-o-calculator',
            default => 'heroicon-o-chat-bubble-bottom-center-text',
        };
    }

    /**
     * Lo abierto en el panel: un catálogo o una lista de motivos.
     *
     * @return array{clave: string, titulo: string, icono: string}|null
     */
    private function panel(): ?array
    {
        if ($this->motivos !== null && ($t = TipoMotivo::query()->find($this->motivos)) !== null) {
            return ['clave' => 'motivos-'.$t->id, 'titulo' => $t->nombre, 'icono' => self::iconoDeMotivos($t->nombre)];
        }

        $c = $this->abierto();

        return $c === null ? null : ['clave' => $c->value, 'titulo' => $c->titulo(), 'icono' => $c->icono()];
    }

    /**
     * Configuración > Catálogos > Listado, como las demás pantallas; con un panel abierto, el nombre del catálogo en vez
     * de «Listado» (D1; pedido del desarrollador, 2026-10-23).
     */
    public function getBreadcrumbs(): array
    {
        $migas = Listas::unshiftClusterBreadcrumbs([]);

        return [...$migas, $this->panel()['titulo'] ?? 'Todas'];
    }

    public function table(Table $table): Table
    {
        if ($this->motivos !== null) {
            return MotivoResource::tablaDe($table, $this->motivos);
        }

        $catalogo = $this->actual();
        $modelo = $catalogo->modelo();

        return $table
            ->query(fn (): Builder => $modelo::query())
            ->defaultSort('codigo')
            ->columns([
                TextColumn::make('codigo')->label('Código')->fontFamily('mono')->sortable()
                    ->searchable(query: function (Builder $query, string $search) use ($catalogo): Builder {
                        BusquedaSinAcentos::aplicar($query, $search, ['codigo', ...$catalogo->columnasBusqueda()]);

                        return $query;
                    }),
                TextColumn::make('etiqueta')->label('Nombre')->wrap()
                    ->state(fn (Model&ElementoCatalogo $record): string => $record->etiqueta())
                    ->icon(fn (Model $record): ?string => $record instanceof RedSocial ? $record->icono->componente() : null),
                IconColumn::make($modelo::columnaActivo())->label('Activo')->boolean(),
            ])
            ->headerActions([
                // Plan 2.20a, N2: un catálogo cerrado no agrega elementos.
                ...($catalogo->esCerrado() ? [] : [$this->accionCatalogo('crear')->label('Agregar')->icon('heroicon-o-plus')]),
                // En ubigeos, sus dos botones de actualización del INEI, dentro del panel.
                ...($catalogo === Catalogo::Ubigeos ? [$this->accionBuscarActualizacion(), $this->accionAplicarActualizacion()] : []),
            ])
            ->recordActions([
                $this->accionDeFila('editar', $catalogo->camposNoSensibles(), soloLectura: fn (Model $record): array => $this->esDelSistema($record) ? $catalogo->camposFijosDelSistema() : [])
                    ->label('Editar')->icon('heroicon-o-pencil-square'),
                ...($catalogo->tieneSensibles() ? [
                    $this->accionDeFila('editar-sensibles', $catalogo->camposSensibles())->label('Campos de dinero')->icon('heroicon-o-banknotes')->color('warning'),
                ] : []),
                // Plan 1.4z, D9: el ícono de una aplicación, subido desde aquí (PNG o WEBP).
                ...($catalogo === Catalogo::Aplicaciones ? [
                    AccionFilament::desde('nucleo.aplicaciones.subir-icono', fn (Model $record): array => ['aplicacion_id' => $record->getKey()],
                        function (): void {
                            Notification::make()->success()->title('Ícono subido.')->send();
                        })
                        ->label('Subir ícono')->icon('heroicon-o-photo'),
                ] : []),
                $this->accionDeFila('desactivar')->label('Desactivar')->icon('heroicon-o-eye-slash')->color('gray')->requiresConfirmation()
                    ->hidden(fn (Model&ElementoCatalogo $record): bool => ! $record->estaActivo() || $this->esDelSistema($record)),
                $this->accionDeFila('activar')->label('Activar')->icon('heroicon-o-eye')->color('success')->requiresConfirmation()
                    ->hidden(fn (Model&ElementoCatalogo $record): bool => $record->estaActivo()),
                $this->accionDeFila('borrar')->label('Borrar')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()
                    ->hidden(fn (Model $record): bool => $this->esDelSistema($record))
                    ->modalDescription('Solo se borra lo que nunca se usó. Si ya está en algún registro, desactívalo.'),
            ])
            ->emptyStateHeading($catalogo === Catalogo::Cubso ? 'CUBSO todavía no se carga' : 'Sin elementos')
            ->emptyStateDescription($catalogo === Catalogo::Cubso ? 'Se cargará cuando Licitaciones confirme que lo necesita.' : null);
    }

    private function esDelSistema(Model $record): bool
    {
        return app(EdicionCatalogosService::class)->esDelSistema($this->actual(), (string) $record->getAttribute('codigo'));
    }

    /** La acción registrada del catálogo abierto para la operación (`nucleo.formas-pago.crear`…). */
    private function accionCatalogo(string $operacion, ?Closure $datosFijos = null, ?Closure $soloLectura = null): Action
    {
        return AccionFilament::desde(
            'nucleo.'.str_replace('_', '-', $this->actual()->value).'.'.$operacion,
            $datosFijos,
            function (mixed $resultado): void {
                Notification::make()->success()->title('Guardado.')->send();
            },
            $soloLectura,
        );
    }

    /**
     * Acción sobre la fila: fija su código y llena, al abrir, la versión y los campos que edita.
     *
     * @param  list<string>  $campos
     */
    private function accionDeFila(string $operacion, array $campos = [], ?Closure $soloLectura = null): Action
    {
        return $this->accionCatalogo($operacion, fn (Model $record): array => ['codigo' => $record->getAttribute('codigo')], $soloLectura)
            ->fillForm(fn (Model $record): array => [
                ...array_combine($campos, array_map(fn (string $campo): mixed => $record->getAttribute($campo), $campos)),
                'version' => $record->getAttribute('version'),
            ]);
    }

    /** Solo mira: descarga y muestra qué cambiaría. No es una acción registrada porque no cambia nada. */
    private function accionBuscarActualizacion(): Action
    {
        return Action::make('buscarActualizacionUbigeos')
            ->label('Buscar actualización')
            ->icon('heroicon-o-magnifying-glass')
            ->visible(fn (): bool => Filament::auth()->user()?->can('ubigeos.actualizar') ?? false)
            ->action(function (UbigeosService $ubigeos): void {
                try {
                    $diferencia = $ubigeos->diferencias($ubigeos->descargar());
                } catch (ErrorDeNegocio $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                $diferencia->hayCambios()
                    ? Notification::make()->warning()->title('Hay cambios en la lista del INEI')->body(self::resumen($diferencia).' Usa «Aplicar actualización» para traerlos.')->persistent()->send()
                    : Notification::make()->success()->title('Los ubigeos están al día.')->send();
            });
    }

    private function accionAplicarActualizacion(): Action
    {
        return AccionFilament::desde(
            app(ActualizarUbigeos::class),
            alTerminar: function (DiferenciaUbigeos $diferencia): void {
                Notification::make()->success()
                    ->title($diferencia->hayCambios() ? 'Ubigeos actualizados' : 'Los ubigeos ya estaban al día.')
                    ->body($diferencia->hayCambios() ? self::resumen($diferencia) : null)
                    ->send();
                $this->resetTable();
            },
        )
            ->label('Aplicar actualización')
            ->icon('heroicon-o-arrow-down-tray')
            ->requiresConfirmation()
            ->modalDescription('Se descarga la lista vigente del INEI: se agregan los distritos nuevos, se corrigen los nombres y se desactivan los del INEI que ya no están (no se borra ninguno). Los agregados a mano y los desactivados a mano se respetan.');
    }

    private static function resumen(DiferenciaUbigeos $d): string
    {
        $nuevos = array_slice(array_map(fn ($x): string => $x->descripcion(), $d->nuevos), 0, 5);

        return sprintf('Nuevos: %d · renombrados: %d · ya no están: %d · agregados a mano que ahora publica el INEI: %d.', count($d->nuevos), count($d->renombrados), count($d->retirados), count($d->adoptados))
            .($nuevos === [] ? '' : ' '.implode('; ', $nuevos).(count($d->nuevos) > 5 ? '…' : ''));
    }
}
