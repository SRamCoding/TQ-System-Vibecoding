<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Almacen\Services\DesgloseCifrasAlmacen;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;
use Throwable;

/**
 * Observación 10.1 (lienzo `almacen/Main.dc.html`, MV-108): la portada del Almacén. Chips por almacén (el central y uno
 * por obra, «+ Almacén de obra»), cifras, un botón por movimiento (cada uno abre su ventana al medio) y los ítems con su
 * stock, reservado, disponible, costo promedio, series o kit, y las etiquetas «bajo el mínimo» y «contar este mes».
 * Clic en un ítem: su ficha con kardex y series. Nunca hay ingreso sin orden: «Recibir» lleva a las órdenes.
 */
final class PortadaAlmacen extends Page
{
    protected static ?string $slug = 'almacen';

    protected static ?string $title = 'Almacén';

    protected string $view = 'almacen::portada';

    use TieneDeDondeSale;

    /** Observación 19.3 (MV-173): cada cifra de arriba abre su «De dónde sale». */
    protected function desglose(array $arguments): ?array
    {
        return app(DesgloseCifrasAlmacen::class)->de((string) ($arguments['clave'] ?? ''), (int) $this->almacen);
    }

    #[Url(as: 'a')]
    public ?int $almacen = null;

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    public static function canAccess(): bool
    {
        return Compras::puede(AlmacenService::PERMISO_VER);
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function mount(): void
    {
        $this->almacen ??= app(AlmacenService::class)->central();
    }

    public function elegir(int $id): void
    {
        $this->almacen = $id;
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(AlmacenService::class);
        $p = $s->portada((int) $this->almacen);
        $texto = mb_strtolower(trim($this->buscar));

        if ($texto !== '') {
            $p['items'] = array_values(array_filter($p['items'], fn (array $i): bool => str_contains(mb_strtolower("{$i['codigo']} {$i['descripcion']}"), $texto)));
        }

        $actual = collect($s->almacenes())->firstWhere('id', (int) $this->almacen);

        return [...$p, 'almacenes' => $s->almacenes(), 'actual' => $actual, 'esObra' => ($actual['tipo'] ?? '') === 'obra'];
    }

    private static function puede(string $permiso): bool
    {
        return Compras::puede($permiso);
    }

    /** @param  callable(): mixed  $hacer */
    private function intentar(callable $hacer, string $ok, Action $action): void
    {
        try {
            $r = $hacer();
            Notification::make()->success()->title(is_string($r) ? $r : $ok)->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title($e instanceof RuntimeException ? $e->getMessage() : 'No se pudo: '.$e->getMessage())->send();
            $action->halt();
        }
    }

    /** @return array<int, string> ítems con stock en el almacén elegido */
    private function itemsDe(?int $almacenId, bool $soloConSerie = false): array
    {
        return DB::table('stock as s')->join('productos as p', 'p.id', '=', 's.producto_id')->where('s.almacen_id', $almacenId ?? $this->almacen)->where('s.cantidad', '>', 0)
            ->when($soloConSerie, fn ($q) => $q->where('p.requiere_serie', true))->orderBy('p.descripcion')
            ->get(['p.id', 'p.codigo', 'p.descripcion'])->mapWithKeys(fn (object $p): array => [$p->id => "{$p->codigo} · {$p->descripcion}"])->all();
    }

    private static function series(string $nombre, callable $opciones): CheckboxList
    {
        return CheckboxList::make($nombre)->label('Series')->columns(3)->searchable()
            ->options(fn (Get $get): array => array_combine($o = $opciones($get), $o) ?: [])
            ->visible(fn (Get $get): bool => (bool) DB::table('productos')->where('id', $get('producto') ?? 0)->value('requiere_serie'))
            ->helperText('Una por unidad.');
    }

    /** 1. Devolución de obra: lo que sobró vuelve; el costo sale del proyecto en su partida. */
    public function devolucionObraAction(): Action
    {
        return Action::make('devolucionObra')->label('Devolución de obra')->icon('heroicon-o-arrow-uturn-left')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => self::puede('almacen.devolucion-obra'))
            ->modalHeading('Devolución de obra')->modalDescription('Lo que sobró en una obra vuelve a este almacén. El costo sale del proyecto en la misma partida donde se cargó, al costo con que salió.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'estado' => 'bueno'])
            ->schema([
                Select::make('proyecto')->label('Obra (proyecto)')->required()->live()->searchable()
                    ->options(fn (): array => DB::table('proyectos as p')->whereExists(fn ($q) => $q->from('movimientos_almacen as m')->whereColumn('m.proyecto_id', 'p.id')->whereIn('m.tipo', ['salida', 'consumo']))
                        ->orderBy('p.codigo')->get(['p.id', 'p.codigo', 'p.nombre'])->mapWithKeys(fn (object $p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all()),
                Select::make('producto')->label('Ítem')->required()->live()->searchable()
                    ->options(fn (Get $get): array => $get('proyecto') === null ? [] : DB::table('movimientos_almacen as m')->join('productos as p', 'p.id', '=', 'm.producto_id')
                        ->where('m.proyecto_id', $get('proyecto'))->whereIn('m.tipo', ['salida', 'consumo'])->distinct()->orderBy('p.descripcion')->pluck('p.descripcion', 'p.id')->all()),
                TextInput::make('cantidad')->label('Cantidad')->required()->numeric()->minValue(0.001)->live(onBlur: true)
                    ->helperText(fn (Get $get): ?string => $get('proyecto') && $get('producto') ? 'Se puede devolver hasta '.rtrim(rtrim(app(AlmacenService::class)->devolvible((int) $get('proyecto'), (int) $get('producto')), '0'), '.').'.' : null),
                Radio::make('estado')->label('Estado')->options(['bueno' => 'Bueno (vuelve disponible)', 'danado' => 'Dañado (no disponible)'])->inline()->required(),
                self::series('series', fn (Get $get): array => $get('proyecto') && $get('producto') ? app(AlmacenService::class)->seriesDelProyecto((int) $get('proyecto'), (int) $get('producto')) : []),
                DatePicker::make('fecha')->label('Fecha')->required(),
                Text::make(function (Get $get): string {
                    if (! $get('proyecto') || ! $get('producto') || ! is_numeric($get('cantidad'))) {
                        return 'Elige la obra, el ítem y la cantidad para ver cuánto baja el costo del proyecto.';
                    }

                    $i = app(AlmacenService::class)->impactoDevolucion((int) $get('proyecto'), (int) $get('producto'), (string) $get('cantidad'));
                    $codigo = DB::table('proyectos')->where('id', $get('proyecto'))->value('codigo');

                    return "El costo de {$codigo} baja S/ ".number_format((float) $i['monto'], 2).($i['antes'] !== null ? " y su margen sube de {$i['antes']} % a {$i['despues']} %." : '.');
                }),
            ])
            ->action(fn (array $data, Action $action) => $this->intentar(fn (): string => 'Devolución registrada: el costo del proyecto bajó S/ '.number_format((float) app(AlmacenService::class)->devolucionObra(
                (int) $data['proyecto'], (int) $this->almacen, (int) $data['producto'], (string) $data['cantidad'], $data['estado'], array_values($data['series'] ?? []), CarbonImmutable::parse($data['fecha']))['monto'], 2).'.', '', $action));
    }

    /** 5. Transferir entre almacenes con guía de remisión. */
    public function transferirAction(): Action
    {
        return Action::make('transferir')->label('Transferir')->icon('heroicon-o-arrows-right-left')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => self::puede('almacen.transferir'))
            ->modalHeading('Transferir entre almacenes')->modalDescription('El costo no cambia de proyecto al transferir: pasa al proyecto cuando se consume en la obra.')
            ->fillForm(fn (): array => ['origen' => $this->almacen, 'fecha' => Calendario::hoy()])
            ->schema([
                Select::make('origen')->label('Desde')->required()->live()->options(fn (): array => DB::table('almacenes')->orderBy('id')->pluck('nombre', 'id')->all()),
                Select::make('destino')->label('Hacia')->required()->options(fn (Get $get): array => DB::table('almacenes')->where('id', '!=', $get('origen') ?? 0)->orderBy('id')->pluck('nombre', 'id')->all()),
                Select::make('producto')->label('Ítem')->required()->live()->searchable()->options(fn (Get $get): array => $this->itemsDe($get('origen') === null ? null : (int) $get('origen'))),
                TextInput::make('cantidad')->label('Cantidad')->required()->numeric()->minValue(0.001),
                TextInput::make('guia')->label('Guía de remisión N.°')->maxLength(40),
                self::series('series', fn (Get $get): array => $get('origen') && $get('producto') ? app(AlmacenService::class)->seriesEn((int) $get('origen'), (int) $get('producto')) : []),
                DatePicker::make('fecha')->label('Fecha')->required(),
            ])
            ->action(fn (array $data, Action $action) => $this->intentar(fn (): string => 'Transferencia '.app(AlmacenService::class)->transferir((int) $data['origen'], (int) $data['destino'], (int) $data['producto'],
                (string) $data['cantidad'], $data['guia'] ?? null, array_values($data['series'] ?? []), CarbonImmutable::parse($data['fecha'])).' registrada.', '', $action));
    }

    /** 5. Consumir en obra: el costo cae en la partida del proyecto. */
    public function consumirAction(): Action
    {
        return Action::make('consumir')->label('Consumir en obra')->icon('heroicon-o-wrench')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => self::puede('almacen.consumir') && DB::table('almacenes')->where('id', $this->almacen)->value('tipo') === 'obra')
            ->modalHeading('Consumir en obra')->modalDescription('Sale del almacén de la obra y su costo cae en la partida del proyecto.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([
                Select::make('producto')->label('Ítem')->required()->live()->searchable()->options(fn (): array => $this->itemsDe(null)),
                TextInput::make('cantidad')->label('Cantidad')->required()->numeric()->minValue(0.001),
                Select::make('partida')->label('Partida')->required()->searchable()
                    ->options(fn (): array => DB::table('partidas_control')->where('proyecto_id', DB::table('almacenes')->where('id', $this->almacen)->value('proyecto_id'))->orderBy('codigo')
                        ->get(['id', 'codigo', 'nombre'])->mapWithKeys(fn (object $p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all()),
                self::series('series', fn (Get $get): array => $get('producto') ? app(AlmacenService::class)->seriesEn((int) $this->almacen, (int) $get('producto')) : []),
                DatePicker::make('fecha')->label('Fecha')->required(),
            ])
            ->action(fn (array $data, Action $action) => $this->intentar(fn (): string => 'Consumo '.app(AlmacenService::class)->consumir((int) $this->almacen, (int) $data['producto'], (string) $data['cantidad'],
                (int) $data['partida'], array_values($data['series'] ?? []), CarbonImmutable::parse($data['fecha']))->codigo.' registrado: el costo ya está en su partida.', '', $action));
    }

    /** 3. Contar inventario: abre (o retoma) el conteo del almacén. */
    public function contar(): void
    {
        if (! self::puede('almacen.contar')) {
            return;
        }

        $abierto = DB::table('conteos')->where('almacen_id', $this->almacen)->whereIn('estado', ['en_curso', 'por_aprobar'])->value('id');

        try {
            $id = $abierto ?? app(AlmacenService::class)->abrirConteo((int) $this->almacen, CarbonImmutable::parse(Calendario::hoy()));
            $this->redirect(ConteoAlmacen::getUrl(['conteo' => $id]), navigate: true);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** 4. Armar o desarmar kits. */
    public function kitAction(): Action
    {
        return Action::make('kit')->label('Armar kit')->icon('heroicon-o-puzzle-piece')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => self::puede('almacen.kits'))
            ->modalHeading('Armar o desarmar kits')
            ->fillForm(fn (): array => ['modo' => 'armar', 'fecha' => Calendario::hoy()])
            ->schema([
                Select::make('kit')->label('Kit')->required()->live()->options(fn (): array => DB::table('productos')->where('es_kit', true)->orderBy('descripcion')->pluck('descripcion', 'id')->all()),
                Radio::make('modo')->label('')->options(['armar' => 'Armar', 'desarmar' => 'Desarmar'])->inline()->required()->live(),
                TextInput::make('cantidad')->label('Cuántos kits')->required()->numeric()->minValue(1)->live(onBlur: true),
                Text::make(function (Get $get): string {
                    if (! $get('kit')) {
                        return 'Elige el kit para ver su receta.';
                    }

                    $n = is_numeric($get('cantidad')) ? (string) $get('cantidad') : '1';
                    $partes = array_map(fn (array $c): string => $c['descripcion'].' × '.rtrim(rtrim(bcmul($c['cantidad'], $n, 3), '0'), '.').' '.$c['und'], app(AlmacenService::class)->receta((int) $get('kit')));

                    return ($get('modo') === 'desarmar' ? 'Vuelven al stock: ' : 'Consume del stock: ').implode(' · ', $partes).'.';
                }),
                DatePicker::make('fecha')->label('Fecha')->required(),
            ])
            ->action(fn (array $data, Action $action) => $this->intentar(function () use ($data): string {
                $costo = app(AlmacenService::class)->armar((int) $this->almacen, (int) $data['kit'], (string) $data['cantidad'], $data['modo'] === 'desarmar', CarbonImmutable::parse($data['fecha']));

                return $data['modo'] === 'desarmar' ? 'Kits desarmados: sus piezas volvieron al stock.' : 'Kits armados al costo de sus piezas: S/ '.number_format((float) $costo, 2).' cada uno.';
            }, '', $action));
    }

    /** 6. Devolver al proveedor, contra su orden: queda una nota de crédito pendiente en Finanzas. */
    public function devolverProveedorAction(): Action
    {
        return Action::make('devolverProveedor')->label('Devolver al proveedor')->icon('heroicon-o-truck')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => self::puede('almacen.devolver-proveedor'))
            ->modalHeading('Devolver al proveedor')->modalDescription('Sale del stock y queda una nota de crédito pendiente en Finanzas (por cobrar al proveedor) hasta que se registre.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([
                Select::make('linea')->label('Orden e ítem')->required()->live()->searchable()
                    ->options(fn (): array => DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->whereNotNull('l.producto_id')->where('l.cantidad_recibida', '>', 0)
                        ->whereIn('l.producto_id', array_keys($this->itemsDe(null)))->orderByDesc('o.id')->get(['l.id', 'o.codigo', 'o.proveedor_nombre', 'l.descripcion'])
                        ->mapWithKeys(fn (object $l): array => [$l->id => "{$l->codigo} · {$l->proveedor_nombre} · {$l->descripcion}"])->all()),
                TextInput::make('cantidad')->label('Cantidad')->required()->numeric()->minValue(0.001)->live(onBlur: true),
                TextInput::make('motivo')->label('Motivo')->required()->maxLength(300)->placeholder('Llegó fallado'),
                CheckboxList::make('series')->label('Series')->columns(3)
                    ->options(function (Get $get): array {
                        $p = $get('linea') ? DB::table('orden_lineas')->where('id', $get('linea'))->value('producto_id') : null;
                        $o = $p ? app(AlmacenService::class)->seriesEn((int) $this->almacen, (int) $p, true) : [];

                        return array_combine($o, $o) ?: [];
                    })
                    ->visible(fn (Get $get): bool => (bool) DB::table('orden_lineas as l')->join('productos as p', 'p.id', '=', 'l.producto_id')->where('l.id', $get('linea') ?? 0)->value('p.requiere_serie')),
                Text::make(fn (Get $get): string => $get('linea') && is_numeric($get('cantidad'))
                    ? 'Nota de crédito esperada: S/ '.number_format((float) DB::table('orden_lineas')->where('id', $get('linea'))->value('precio_unitario') * (float) $get('cantidad'), 2).'.'
                    : 'Elige la orden y la cantidad.'),
                DatePicker::make('fecha')->label('Fecha')->required(),
            ])
            ->action(fn (array $data, Action $action) => $this->intentar(function () use ($data): string {
                app(AlmacenService::class)->devolverProveedor((int) $data['linea'], (int) $this->almacen, (string) $data['cantidad'], (string) $data['motivo'], array_values($data['series'] ?? []), CarbonImmutable::parse($data['fecha']));

                return 'Devuelto: la nota de crédito quedó pendiente en Finanzas.';
            }, '', $action));
    }

    /** 7. Vender material a un cliente: sale al costo promedio; se factura en el facturador. */
    public function venderAction(): Action
    {
        return Action::make('vender')->label('Vender material')->icon('heroicon-o-banknotes')->color('gray')->modalWidth('2xl')
            ->visible(fn (): bool => self::puede('almacen.vender'))
            ->modalHeading('Vender material')->modalDescription('Sale del stock al costo promedio y queda registrada para facturar en el facturador.')
            ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
            ->schema([
                Select::make('cuenta')->label('Cliente')->required()->searchable()
                    ->options(fn (): array => DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->orderBy('p.razon_social')->pluck('p.razon_social', 'c.id')->all()),
                Select::make('producto')->label('Ítem')->required()->live()->searchable()->options(fn (): array => $this->itemsDe(null)),
                TextInput::make('cantidad')->label('Cantidad')->required()->numeric()->minValue(0.001)->live(onBlur: true),
                TextInput::make('precio')->label('Precio unitario (S/, sin IGV)')->required()->numeric()->minValue(0)->live(onBlur: true),
                self::series('series', fn (Get $get): array => $get('producto') ? app(AlmacenService::class)->seriesEn((int) $this->almacen, (int) $get('producto')) : []),
                Text::make(function (Get $get): string {
                    if (! $get('producto') || ! is_numeric($get('cantidad')) || ! is_numeric($get('precio'))) {
                        return 'Escribe cantidad y precio para ver el margen.';
                    }

                    $prom = (string) (DB::table('stock')->where('almacen_id', $this->almacen)->where('producto_id', $get('producto'))->value('costo_promedio') ?? '0');
                    $m = AlmacenService::margenVenta((string) $get('cantidad'), $prom, (string) $get('precio'));

                    return 'Costo S/ '.number_format((float) $m['costo'], 2).' · precio S/ '.number_format((float) $m['venta'], 2).' · margen '.($m['margen'] ?? '—').' %.';
                }),
                DatePicker::make('fecha')->label('Fecha')->required(),
            ])
            ->action(fn (array $data, Action $action) => $this->intentar(function () use ($data): string {
                $cliente = (string) DB::table('cuentas as c')->join('parties as p', 'p.id', '=', 'c.party_id')->where('c.id', $data['cuenta'])->value('p.razon_social');
                $m = app(AlmacenService::class)->vender((int) $data['cuenta'], $cliente, (int) $this->almacen, (int) $data['producto'], (string) $data['cantidad'], (string) $data['precio'], array_values($data['series'] ?? []), CarbonImmutable::parse($data['fecha']));

                return "Venta {$m['codigo']} registrada (margen ".($m['margen'] ?? '—').' %). La factura se emite en el facturador.';
            }, '', $action));
    }

    /** «+ Almacén de obra» para un proyecto en ejecución. */
    public function nuevoAlmacenAction(): Action
    {
        return Action::make('nuevoAlmacen')->label('+ Almacén de obra')->link()->modalWidth('lg')
            ->visible(fn (): bool => self::puede('almacen.crear-almacen'))
            ->schema([
                Select::make('proyecto')->label('Proyecto en ejecución')->required()->searchable()
                    ->options(fn (): array => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('e.codigo', 'en_ejecucion')
                        ->whereNotExists(fn ($q) => $q->from('almacenes as a')->whereColumn('a.proyecto_id', 'p.id'))->orderBy('p.codigo')
                        ->get(['p.id', 'p.codigo', 'p.nombre'])->mapWithKeys(fn (object $p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all()),
            ])
            ->action(function (array $data): void {
                $this->almacen = app(AlmacenService::class)->crearAlmacenObra((int) $data['proyecto']);
                Notification::make()->success()->title('Almacén de obra creado.')->send();
            });
    }
}
