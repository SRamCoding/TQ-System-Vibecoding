<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Pages;

use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Services\CategoriasHerramientaService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\HerramientasService;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/**
 * MV-028: las herramientas propias (taladros, escaleras, la camioneta, equipos de medición): qué herramienta está en qué
 * obra, quién la tiene y cuándo debe volver.
 *
 * Observación 23.4 (MV-203, lienzo `abastecer-herramientas-ordenes/Herramientas.dc.html`): Almacén › Herramientas, una
 * pestaña de Almacén junto a Stock. Portada de tarjetas con los filtros en una columna a la izquierda (estado con su
 * cantidad, dónde está, categoría, avisos), buscador y orden. La tarjeta: la foto arriba si la tiene (la tarjeta crece);
 * si no, el ícono de su categoría en un recuadro al lado del nombre; si la categoría no tiene ícono, solo el nombre, más
 * grande. La foto se sube con el botón de la cámara de la tarjeta o desde la ficha (ventana al centro).
 */
final class Herramientas extends Page
{
    use PaginaDeTarjetas;

    protected static ?string $slug = 'almacen/herramientas';

    protected static ?string $title = 'Herramientas';

    protected string $view = 'compras::herramientas.pantalla';

    public const array ORDENES = ['nombre' => 'Nombre (A–Z)', 'fuera' => 'Más tiempo fuera', 'movidas' => 'Recién movidas'];

    /** '' (todas) | en_almacen | en_obra | en_mantenimiento | baja */
    #[Url]
    public string $estado = '';

    /** @var list<string> */
    #[Url]
    public array $donde = [];

    /** @var list<string> */
    #[Url]
    public array $categorias = [];

    /** @var list<string> */
    #[Url]
    public array $avisos = [];

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    #[Url(except: 'nombre')]
    public string $orden = 'nombre';

    public static function canAccess(): bool
    {
        return Compras::puede(ComprasService::PERMISO_VER);
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function elegirEstado(string $estado): void
    {
        $this->estado = array_key_exists($estado, HerramientasService::ESTADOS) ? $estado : '';
        $this->volverAPagina1();
    }

    public function limpiar(): void
    {
        $this->estado = '';
        $this->donde = $this->categorias = $this->avisos = [];
        $this->buscar = '';
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $todas = app(HerramientasService::class)->portada();
        $texto = mb_strtolower(trim($this->buscar));
        $pasa = function (array $h, ?string $sin = null) use ($texto): bool {
            if ($sin !== 'estado' && $this->estado !== '' && $h['estado'] !== $this->estado) {
                return false;
            }
            if ($sin !== 'donde' && $this->donde !== [] && ! in_array($h['lugarClave'], $this->donde, true)) {
                return false;
            }
            if ($sin !== 'categorias' && $this->categorias !== [] && ! in_array((string) $h['categoriaId'], $this->categorias, true)) {
                return false;
            }
            if ($sin !== 'avisos' && $this->avisos !== [] && ! array_filter($this->avisos, fn (string $a): bool => self::tieneAviso($h, $a))) {
                return false;
            }

            return $texto === '' || str_contains(mb_strtolower("{$h['nombre']} {$h['codigo']} {$h['marca']} {$h['serie']}"), $texto);
        };

        // Cada grupo de filtros cuenta con los demás filtros puestos (no con el suyo).
        $cuenta = fn (string $grupo, callable $clave): array => array_count_values(array_filter(array_map(fn (array $h) => $pasa($h, $grupo) ? $clave($h) : null, $todas), fn ($v) => $v !== null));

        $porEstado = $cuenta('estado', fn (array $h): string => $h['estado']);
        $estados = ['' => ['etiqueta' => 'Todas', 'cantidad' => array_sum($porEstado)]];
        foreach (HerramientasService::ESTADOS as $clave => $nombre) {
            $estados[$clave] = ['etiqueta' => $nombre, 'cantidad' => $porEstado[$clave] ?? 0];
        }

        $porLugar = $cuenta('donde', fn (array $h): ?string => $h['lugarClave']);
        $lugares = [];
        foreach ($todas as $h) {
            if ($h['lugarClave'] !== null) {
                $lugares[$h['lugarClave']] ??= ['etiqueta' => $h['lugar'], 'cantidad' => $porLugar[$h['lugarClave']] ?? 0];
            }
        }
        foreach (app(HerramientasService::class)->almacenes() as $id => $nombre) {
            $lugares['a:'.$id] ??= ['etiqueta' => $nombre, 'cantidad' => 0];
        }
        uksort($lugares, fn (string $a, string $b): int => self::pesoLugar($a, $lugares[$a]['etiqueta']) <=> self::pesoLugar($b, $lugares[$b]['etiqueta']));

        $porCategoria = $cuenta('categorias', fn (array $h): string => (string) $h['categoriaId']);
        $categorias = [];
        foreach (app(CategoriasHerramientaService::class)->todas() as $id => $c) {
            $n = $porCategoria[(string) $id] ?? 0;
            if ($n > 0 || in_array((string) $id, $this->categorias, true) || collect($todas)->contains('categoriaId', $id)) {
                $categorias[(string) $id] = ['etiqueta' => $c['nombre'], 'cantidad' => $n];
            }
        }

        $paraAvisos = array_filter($todas, fn (array $h): bool => $pasa($h, 'avisos'));
        $avisos = [
            'calibracion' => ['etiqueta' => 'Calibración vencida o por vencer', 'cantidad' => count(array_filter($paraAvisos, fn (array $h): bool => self::tieneAviso($h, 'calibracion'))), 'tono' => 'ambar'],
            'atrasada' => ['etiqueta' => 'Atrasadas', 'cantidad' => count(array_filter($paraAvisos, fn (array $h): bool => self::tieneAviso($h, 'atrasada'))), 'tono' => 'ambar'],
        ];

        $lista = array_values(array_filter($todas, fn (array $h): bool => $pasa($h)));
        usort($lista, match ($this->orden) {
            'fuera' => fn (array $a, array $b): int => [($b['diasFuera'] ?? -1), $a['nombre']] <=> [($a['diasFuera'] ?? -1), $b['nombre']],
            'movidas' => fn (array $a, array $b): int => [$b['movida'], $a['nombre']] <=> [$a['movida'], $b['nombre']],
            default => fn (array $a, array $b): int => strcoll(mb_strtolower($a['nombre']), mb_strtolower($b['nombre'])),
        });

        ['items' => $tarjetas, 'pie' => $pie] = $this->paginarTarjetas($lista, 12, 'herramientas');

        return [
            'tarjetas' => $tarjetas, 'pie' => $pie, 'total' => count($lista), 'conFoto' => count(array_filter($lista, fn (array $h): bool => $h['foto'] !== null)),
            'estados' => $estados, 'lugares' => $lugares, 'categorias' => $categorias, 'avisos' => $avisos,
            'conFiltros' => $this->estado !== '' || $this->donde !== [] || $this->categorias !== [] || $this->avisos !== [] || $this->buscar !== '',
        ];
    }

    /** @param  array<string, mixed>  $h */
    public static function tieneAviso(array $h, string $aviso): bool
    {
        return match ($aviso) {
            'calibracion' => $h['calibracion'] !== null,
            'atrasada' => (bool) $h['atrasada'],
            default => false,
        };
    }

    /** El Almacén Central primero, luego los almacenes de obra, las obras sin almacén y al final el taller. */
    private static function pesoLugar(string $clave, string $nombre): string
    {
        $central = (string) DB::table('almacenes')->where('tipo', 'central')->value('id');

        return match (true) {
            $clave === 'a:'.$central => '0',
            str_starts_with($clave, 'a:') => '1'.$nombre,
            str_starts_with($clave, 'p:') => '2'.$nombre,
            default => '3'.$nombre,
        };
    }

    /** @return array<string, mixed>|null una herramienta de la portada, por id */
    public function herramienta(int $id): ?array
    {
        return collect(app(HerramientasService::class)->portada())->firstWhere('id', $id);
    }

    private static function puedeMover(): bool
    {
        return Compras::puede(ComprasService::PERMISO_COMPRAR);
    }

    public function nuevaAction(): Action
    {
        return Action::make('nueva')->label('Nueva herramienta')->icon('heroicon-o-plus')->visible(fn (): bool => self::puedeMover())
            ->modalHeading('Nueva herramienta')->modalWidth(Width::TwoExtraLarge)
            ->fillForm(fn (): array => ['almacen' => array_key_first(app(HerramientasService::class)->almacenes())])
            ->schema([
                TextInput::make('nombre')->label('Nombre')->required()->maxLength(150)->placeholder('Taladro percutor inalámbrico 18 V'),
                Select::make('categoria')->label('Categoría')->required()->options(fn (): array => app(CategoriasHerramientaService::class)->opciones()),
                TextInput::make('marca')->label('Marca y modelo')->maxLength(120),
                TextInput::make('serie')->label('Serie o placa')->maxLength(60),
                Select::make('almacen')->label('Queda en')->required()->options(fn (): array => app(HerramientasService::class)->almacenes()),
                DatePicker::make('calibracion')->label('Calibración o inspección vence el')->helperText('Solo si la herramienta se calibra o se inspecciona.'),
                self::campoFoto()->required(false),
            ])
            ->action(function (array $data): void {
                $this->hacer(function () use ($data): void {
                    $h = app(HerramientasService::class)->registrar($data['nombre'], (int) $data['categoria'], $data['marca'] ?? null, $data['serie'] ?? null,
                        (int) $data['almacen'], empty($data['calibracion']) ? null : CarbonImmutable::parse($data['calibracion']));
                    self::guardarFoto($h->id, $data['foto'] ?? null);
                }, 'Herramienta registrada.');
            });
    }

    /** La ficha de una herramienta: ventana al centro con su foto, sus datos, sus avisos y lo que le pasó. */
    public function fichaAction(): Action
    {
        return Action::make('ficha')->modalWidth(Width::ThreeExtraLarge)
            ->modalHeading(fn (array $arguments): string => (string) ($this->herramienta((int) ($arguments['id'] ?? 0))['nombre'] ?? 'Herramienta'))
            ->modalDescription(fn (array $arguments): string => (string) ($this->herramienta((int) ($arguments['id'] ?? 0))['codigo'] ?? ''))
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->schema(fn (array $arguments): array => [
                View::make('compras::herramientas.ficha')->viewData([
                    'h' => $this->herramienta((int) ($arguments['id'] ?? 0)),
                    'movimientos' => app(HerramientasService::class)->movimientos((int) ($arguments['id'] ?? 0)),
                    'puedeMover' => self::puedeMover(),
                ]),
            ]);
    }

    public function fotoAction(): Action
    {
        return Action::make('foto')->visible(fn (): bool => self::puedeMover())->modalWidth(Width::Large)
            ->modalHeading(fn (array $arguments): string => 'Foto de '.($this->herramienta((int) ($arguments['id'] ?? 0))['nombre'] ?? 'la herramienta'))
            ->modalSubmitActionLabel('Guardar foto')
            ->schema([self::campoFoto()])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => self::guardarFoto((int) $arguments['id'], $data['foto'] ?? null), 'Foto guardada.'));
    }

    public function quitarFotoAction(): Action
    {
        return Action::make('quitarFoto')->visible(fn (): bool => self::puedeMover())->requiresConfirmation()->color('danger')
            ->modalHeading('¿Quitar la foto?')->modalDescription('La tarjeta vuelve a mostrar el ícono de su categoría.')->modalSubmitActionLabel('Quitar')
            ->action(fn (array $arguments) => $this->hacer(fn () => app(HerramientasService::class)->quitarFoto((int) $arguments['id']), 'Foto quitada.'));
    }

    public function enviarAction(): Action
    {
        return Action::make('enviar')->label('Enviar a obra')->visible(fn (): bool => self::puedeMover())->modalWidth(Width::TwoExtraLarge)
            ->modalHeading(fn (array $arguments): string => 'Enviar a obra: '.($this->herramienta((int) ($arguments['id'] ?? 0))['nombre'] ?? ''))
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'vuelve' => CarbonImmutable::parse(Calendario::hoy())->addDays(14)->toDateString()])
            ->schema([
                Select::make('proyecto')->label('Proyecto')->required()->searchable()
                    ->options(fn (): array => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->whereIn('e.codigo', ['en_ejecucion', 'en_preparacion'])->orderBy('p.codigo')->selectRaw("p.id, p.codigo || ' · ' || p.nombre AS t")->pluck('t', 'p.id')->all())
                    ->helperText('Si el proyecto tiene almacén de obra, la herramienta queda en ese almacén.'),
                Select::make('colaborador')->label('Quién la lleva')->required()->searchable()
                    ->options(fn (): array => DB::table('colaboradores')->where('es_activo', true)->orderBy('nombres')->pluck('nombres', 'id')->all()),
                DatePicker::make('fecha')->label('Sale el')->required()->format('Y-m-d'),
                DatePicker::make('vuelve')->label('Debe volver el')->required()->format('Y-m-d'),
                TextInput::make('nota')->label('Nota')->maxLength(250),
            ])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(HerramientasService::class)->enviarAObra((int) $arguments['id'], (int) $data['proyecto'], (int) $data['colaborador'],
                CarbonImmutable::parse($data['fecha']), CarbonImmutable::parse($data['vuelve']), $this->usuario(), $data['nota'] ?? null), 'Salió a obra.'));
    }

    public function devolverAction(): Action
    {
        return Action::make('devolver')->label('Volvió')->visible(fn (): bool => self::puedeMover())->modalWidth(Width::TwoExtraLarge)
            ->modalHeading(fn (array $arguments): string => 'Volvió: '.($this->herramienta((int) ($arguments['id'] ?? 0))['nombre'] ?? ''))
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'mantenimiento' => false, 'almacen' => array_key_first(app(HerramientasService::class)->almacenes())])
            ->schema([
                DatePicker::make('fecha')->label('Volvió el')->required()->format('Y-m-d'),
                Toggle::make('mantenimiento')->label('Pasa a mantenimiento (taller del proveedor)')->live(),
                Select::make('almacen')->label('A qué almacén')->options(fn (): array => app(HerramientasService::class)->almacenes())
                    ->required(fn (Get $get): bool => ! $get('mantenimiento'))->visible(fn (Get $get): bool => ! $get('mantenimiento')),
                TextInput::make('nota')->label('Nota')->maxLength(250),
            ])
            ->action(fn (array $arguments, array $data) => $this->hacer(fn () => app(HerramientasService::class)->devolver((int) $arguments['id'], CarbonImmutable::parse($data['fecha']),
                (bool) $data['mantenimiento'], $this->usuario(), $data['nota'] ?? null, empty($data['almacen']) ? null : (int) $data['almacen']), 'Registrado.'));
    }

    public static function campoFoto(): FileUpload
    {
        return FileUpload::make('foto')->label('Foto')->image()->required()->imageEditor()
            ->automaticallyResizeImagesToWidth('900')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5 * 1024)->storeFiles(false)
            ->helperText('JPG, PNG o WebP, hasta 5 MB. La tarjeta se acomoda al alto de la foto.');
    }

    private static function guardarFoto(int $id, mixed $archivo): void
    {
        $archivo = is_array($archivo) ? reset($archivo) : $archivo;

        if ($archivo instanceof TemporaryUploadedFile) {
            app(HerramientasService::class)->cambiarFoto($id, (string) $archivo->get(), $archivo->guessExtension() ?: 'jpg');
        }
    }

    private function usuario(): ?User
    {
        $u = auth()->user();

        return $u instanceof User ? $u : null;
    }

    private function hacer(\Closure $paso, string $exito): void
    {
        try {
            $paso();
            Notification::make()->success()->title($exito)->send();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
