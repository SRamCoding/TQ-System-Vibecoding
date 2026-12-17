<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages;

use App\Modules\Crm\Catalogo\Filament\NuevoProducto;
use App\Modules\Crm\Catalogo\Services\CatalogoService;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Filament\Resources\Ordenes\OrdenResource;
use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Models\OrdenLinea;
use App\Modules\Erp\Compras\Models\OrdenVersion;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\VersionesOrdenService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * MVP rápido (t3-compras): la ficha de la orden: aprobar (con motivo si excede), registrar recepción, seguimiento y pagar.
 * Observaciones 23.6 y 23.7 (MV-205, MV-206): la ficha muestra una versión (`?version=N`; por defecto la última): a la
 * izquierda sus versiones, «Comparar con la versión anterior» y las firmas; al centro el aviso de la vigente, los datos,
 * los cambios en chips y las líneas con lo de antes tachado. «Modificar» crea la versión siguiente; la versión en curso
 * se corrige, se envía a aprobar, se observa o se aprueba; la vigente se envía al proveedor.
 */
final class VerOrden extends ViewRecord
{
    protected static string $resource = OrdenResource::class;

    protected string $view = 'compras::orden-ficha';

    #[Url]
    public ?int $version = null;

    #[Url]
    public bool $comparar = true;

    private function orden(): Orden
    {
        /** @var Orden $o */
        $o = $this->record;

        return $o;
    }

    private function versiones(): VersionesOrdenService
    {
        return app(VersionesOrdenService::class);
    }

    /** MV-205: la versión que se está mirando (la pedida, o la última). */
    public function vista(): OrdenVersion
    {
        $todas = $this->versiones()->todas($this->orden());

        return collect($todas)->firstWhere('numero', $this->version) ?? $todas[0];
    }

    public function getTitle(): string
    {
        return "{$this->orden()->codigo} · versión {$this->vista()->numero}";
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    public function getBreadcrumbs(): array
    {
        return [ListarOrdenes::getUrl() => 'Órdenes', '#' => "{$this->orden()->codigo} · versión {$this->vista()->numero}"];
    }

    /** Lo que dibuja la ficha de la versión (MV-205/206). @return array<string, mixed> */
    public function datos(): array
    {
        $o = $this->orden();
        $s = $this->versiones();
        $todas = $s->todas($o);
        $v = $this->vista();
        $anterior = collect($todas)->first(fn (OrdenVersion $x): bool => $x->numero < $v->numero);
        $vigente = collect($todas)->firstWhere('estado', 'vigente');
        $req = $o->requerimiento_id === null ? null : DB::table('requerimientos')->where('id', $o->requerimiento_id)->first(['id', 'codigo', 'descripcion']);
        $proyecto = $o->proyecto_id === null ? null : DB::table('proyectos')->where('id', $o->proyecto_id)->first(['codigo', 'nombre']);

        return ['o' => $o, 'v' => $v, 'todas' => $todas, 'anterior' => $anterior, 'vigente' => $vigente, 'comparar' => $this->comparar && $anterior !== null,
            'c' => $s->comparar($v, $this->comparar ? $anterior : null), 'firmas' => $s->firmas($v, $o->proyecto_id), 'subtotal' => $s->total($v), 'igv' => $s->igv($s->total($v)), 'total' => $s->totalConIgv($v),
            'req' => $req, 'proyecto' => $proyecto, 'recibido' => $o->lineas->mapWithKeys(fn (OrdenLinea $l): array => [$l->id => (string) $l->cantidad_recibida])->all(),
            'entrega' => app(AbastecerService::class)->entrega($o), 'seguimientos' => app(AbastecerService::class)->seguimientos($o->id),
            'cuadro' => $o->cuadro_id === null ? null : DB::table('cuadros_comparativos')->where('id', $o->cuadro_id)->first(['codigo', 'motivo']),
            'aprobo' => $o->aprobado_por === null ? null : DB::table('users')->where('id', $o->aprobado_por)->value('name'),
            'creo' => $v->created_by === null ? null : DB::table('users')->where('id', $v->created_by)->value('name')];
    }

    public function verVersion(int $numero): void
    {
        $this->version = $numero;
    }

    protected function getHeaderActions(): array
    {
        $s = fn (): ComprasService => app(ComprasService::class);
        $conformidad = fn (): bool => $this->orden()->tipo->atencion === 'conformidad';
        // MV-205: lo operativo (recibir, seguimiento, pagar) va con la versión vigente; lo de la versión en curso, con ella.
        $vigenteALaVista = fn (): bool => $this->vista()->estado === 'vigente' || $this->orden()->estado === 'borrador';
        $en = fn (string $permiso, string ...$estados): \Closure => fn (): bool => in_array($this->orden()->estado, $estados, true) && Compras::puede($permiso) && $vigenteALaVista();
        $vista = fn (string $permiso, string $estado): \Closure => fn (): bool => $this->vista()->estado === $estado && Compras::puede($permiso);

        return [
            ...$this->accionesDeVersion($vista),
            Action::make('aprobar')->label('Aprobar versión 1')->icon('heroicon-o-check')->color('success')->visible($en(ComprasService::PERMISO_APROBAR, 'borrador'))
                ->modalDescription(fn (): string => ($ex = $s()->excesos($this->orden())) === []
                    ? 'Al aprobarse, su monto pasa a comprometido en cada partida.'
                    : implode(', ', array_map(fn (string $c, string $m): string => "Excede {$c} en S/ ".number_format((float) $m, 2), array_keys($ex), $ex)).': la aprobación exige motivo.')
                ->schema([Textarea::make('motivo')->label('Motivo del exceso (si lo hay)')->rows(2)])
                ->action(fn (array $data) => $this->hacer(fn () => $s()->aprobarOrden($this->orden()->id, $data['motivo'] ?? null, auth()->user()), 'Aprobada: el monto quedó comprometido.')),
            Action::make('recibir')->label(fn (): string => $conformidad() ? 'Dar conformidad' : 'Registrar recepción')->icon('heroicon-o-inbox-arrow-down')->color('warning')
                ->visible($en(ComprasService::PERMISO_COMPRAR, 'aprobada', 'recibida_parcial'))->slideOver()
                ->fillForm(fn (): array => ['fecha' => Calendario::hoy(), 'lugar' => 'obra'] + $this->orden()->lineas->mapWithKeys(fn (OrdenLinea $l): array => ["linea_{$l->id}" => bcsub((string) $l->cantidad, (string) $l->cantidad_recibida, 3)])->all())
                ->schema(fn (): array => [
                    DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                    TextInput::make('guia')->label('Guía de remisión')->maxLength(60),
                    Select::make('lugar')->label('Dónde')->options(['obra' => 'En obra', 'almacen' => 'En el Almacén Central'])->required()->live(),
                    ...$this->orden()->lineas->map(fn (OrdenLinea $l) => TextInput::make("linea_{$l->id}")->label("Recibido · {$l->descripcion} (pedido ".rtrim(rtrim((string) $l->cantidad, '0'), '.').', ya recibido '.rtrim(rtrim((string) $l->cantidad_recibida, '0'), '.').')')->numeric()->minValue(0))->values()->all(),
                    // MV-230: una línea escrita a mano entra al stock si se dice qué producto es (o se crea aquí).
                    ...($conformidad() ? [] : $this->orden()->lineas->filter(fn (OrdenLinea $l): bool => $l->producto_id === null && bccomp((string) $l->cantidad_recibida, (string) $l->cantidad, 3) < 0)
                        ->map(fn (OrdenLinea $l) => self::selectorProducto("producto_{$l->id}", $l->descripcion)->label("Qué producto es · {$l->descripcion}")->live()
                            ->helperText('Se escribió a mano en la orden. Con su producto entra al stock; sin él, solo se registra la recepción.')
                            ->visible(fn (Get $get): bool => $get('lugar') === 'almacen'))->values()->all()),
                    // Observación 10.1: en el almacén, los ítems con serie piden una serie por unidad (escrita, escaneada o pegada en lista).
                    ...$this->orden()->lineas->filter(fn (OrdenLinea $l): bool => $l->producto_id === null ? ! $conformidad() : (bool) DB::table('productos')->where('id', $l->producto_id)->value('requiere_serie'))
                        ->map(fn (OrdenLinea $l) => Textarea::make("series_{$l->id}")->label("Series · {$l->descripcion}")->rows(3)->placeholder('Una por línea (o separadas por comas)')
                            ->visible(fn (Get $get): bool => $get('lugar') === 'almacen' && ($l->producto_id !== null || (bool) DB::table('productos')->where('id', $get("producto_{$l->id}") ?? 0)->value('requiere_serie'))))->values()->all(),
                    Textarea::make('observacion')->label('Observación')->rows(2),
                    // MV-163: el problema, si lo hubo; con él, la orden pregunta «¿Qué aprendimos?».
                    Select::make('problema')->label('¿Llegó con algún problema?')->placeholder('Sin problema')->options(['atrasada' => 'Llegó atrasada', 'incompleta' => 'Llegó incompleta', 'calidad' => 'Mala calidad']),
                ])
                ->action(function (array $data) use ($s): void {
                    $cantidades = [];
                    $series = [];
                    $productos = [];

                    foreach ($data as $k => $v) {
                        if (str_starts_with($k, 'linea_') && filled($v)) {
                            $cantidades[(int) substr($k, 6)] = (string) $v;
                        }

                        if (str_starts_with($k, 'producto_') && is_numeric($v)) {
                            $productos[(int) substr($k, 9)] = (int) $v;
                        }

                        if (str_starts_with($k, 'series_') && filled($v)) {
                            $series[(int) substr($k, 7)] = preg_split('/[\s,;]+/', trim((string) $v)) ?: [];
                        }
                    }

                    $this->hacer(fn () => $s()->recibir($this->orden()->id, $cantidades, CarbonImmutable::parse($data['fecha']), $data['guia'] ?? null, $data['lugar'], $data['observacion'] ?? null, $series, $data['problema'] ?? null, $productos), filled($data['problema'] ?? null) ? 'Recepción registrada con su problema: arriba puedes anotar lo aprendido.' : 'Recepción registrada: el costo pasó a ejecutado.');
                }),
            Action::make('seguimiento')->label('Seguimiento')->icon('heroicon-o-chat-bubble-left-ellipsis')->color('gray')->visible($en(ComprasService::PERMISO_COMPRAR, 'aprobada', 'recibida_parcial'))
                ->fillForm(fn (): array => ['seguimiento' => $this->orden()->seguimiento])
                ->schema([Textarea::make('seguimiento')->label('Seguimiento')->rows(2)->placeholder('Faltan 130 m · el proveedor confirmó para el 19/09')])
                ->action(fn (array $data) => $this->hacer(fn () => $this->orden()->update(['seguimiento' => $data['seguimiento']]), 'Anotado.')),
            // Observación 10.2: «Llamar al proveedor» registra la llamada; «Nueva fecha» exige motivo y cuenta para su calificación.
            Action::make('llamar')->label('Llamar al proveedor')->icon('heroicon-o-phone')->color('gray')->visible($en(ComprasService::PERMISO_COMPRAR, 'aprobada', 'recibida_parcial'))
                ->modalDescription(fn (): string => 'Teléfono del proveedor: '.(DB::table('party_contactos')->where('party_id', $this->orden()->proveedor_party_id ?? 0)->whereNotNull('telefono')->orderByDesc('es_principal')->value(DB::raw("nombres || ' ' || apellidos || ' · ' || telefono")) ?? 'sin teléfono en su ficha').'. Anota lo que dijo.')
                ->schema([Textarea::make('nota')->label('Qué dijo')->required()->rows(2)->placeholder('Confirma despacho el jueves; el NVR está en aduana.')])
                ->action(fn (array $data) => $this->hacer(fn () => app(AbastecerService::class)->llamar($this->orden()->id, $data['nota']), 'Llamada anotada.')),
            Action::make('nuevaFecha')->label('Nueva fecha')->icon('heroicon-o-calendar')->color('gray')->visible($en(ComprasService::PERMISO_COMPRAR, 'aprobada', 'recibida_parcial'))
                ->modalDescription('La fecha original se guarda: el atraso cuenta para la calificación del proveedor.')
                ->fillForm(fn (): array => ['fecha' => $this->orden()->entrega_pactada?->addDays(3)->toDateString()])
                ->schema([DatePicker::make('fecha')->label('Nueva fecha de entrega')->required()->format('Y-m-d'), Textarea::make('motivo')->label('Motivo')->required()->rows(2)])
                ->action(fn (array $data) => $this->hacer(fn () => app(AbastecerService::class)->nuevaFecha($this->orden()->id, CarbonImmutable::parse($data['fecha']), $data['motivo']), 'Nueva fecha registrada.')),
            Action::make('pagar')->label('Marcar pagada')->icon('heroicon-o-banknotes')->color('gray')->visible($en(ComprasService::PERMISO_COMPRAR, 'recibida', 'recibida_parcial'))
                ->requiresConfirmation()
                ->action(fn () => $this->hacer(fn () => $s()->pagar($this->orden()->id), 'Pagada.')),
        ];
    }

    /**
     * MV-205: Modificar (crea la versión siguiente), corregir y enviar a aprobar la versión en borrador, Observar y
     * Aprobar versión N, y Enviar al proveedor la vigente.
     *
     * @return list<Action>
     */
    private function accionesDeVersion(\Closure $vista): array
    {
        $s = fn (): VersionesOrdenService => $this->versiones();

        return [
            Action::make('modificar')->label('Modificar')->icon('heroicon-o-pencil-square')->color('gray')->slideOver()->modalWidth('5xl')
                ->visible(fn (): bool => $this->vista()->estado === 'vigente' && in_array($this->orden()->estado, ['aprobada', 'recibida_parcial'], true)
                    && $s()->enCurso($this->orden()) === null && Compras::puede(VersionesOrdenService::PERMISO_MODIFICAR))
                ->modalHeading(fn (): string => "Modificar {$this->orden()->codigo}: nace la versión ".((int) $this->orden()->versiones()->max('numero') + 1))
                ->modalDescription(fn (): string => "La versión {$this->orden()->version} sigue vigente (recepciones, comprometido y lo que tiene el proveedor) hasta que la nueva se apruebe. Ninguna línea baja de lo ya recibido.")
                ->modalSubmitActionLabel('Crear la versión')
                ->fillForm(fn (): array => ['entrega_pactada' => $this->orden()->entrega_pactada?->toDateString()] + $s()->formulario($this->orden()))
                ->schema(fn (): array => $this->formularioVersion())
                ->action(function (array $data, Action $action) use ($s): void {
                    try {
                        $v = $s()->modificar($this->orden()->id, $data);
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title("Versión {$v->numero} creada en borrador: revísala y envíala a aprobar.")->send();
                    $this->redirect(self::getUrl(['record' => $this->record, 'version' => $v->numero]));
                }),
            Action::make('corregir')->label('Corregir')->icon('heroicon-o-pencil-square')->color('gray')->slideOver()->modalWidth('5xl')
                ->visible($vista(VersionesOrdenService::PERMISO_MODIFICAR, 'borrador'))
                ->modalHeading(fn (): string => "Corregir la versión {$this->vista()->numero}")
                ->fillForm(fn (): array => $s()->formulario($this->orden(), $this->vista()))
                ->schema(fn (): array => $this->formularioVersion())
                ->action(fn (array $data) => $this->hacer(fn () => $s()->corregir($this->vista()->id, $data), 'Versión corregida.')),
            Action::make('enviarAprobar')->label('Enviar a aprobar')->icon('heroicon-o-paper-airplane')
                ->visible($vista(VersionesOrdenService::PERMISO_MODIFICAR, 'borrador'))
                ->requiresConfirmation()->modalDescription('Pasa por la misma aprobación que la orden, con sus firmas, aunque solo cambie la fecha.')
                ->action(fn () => $this->hacer(fn () => $s()->enviarAAprobar($this->vista()->id), 'Enviada a aprobar.')),
            Action::make('observar')->label('Observar')->color('gray')
                ->visible($vista(ComprasService::PERMISO_APROBAR, 'por_aprobar'))
                ->schema([Textarea::make('comentario')->label('Qué hay que corregir')->required()->rows(3)])
                ->action(fn (array $data) => $this->hacer(fn () => $s()->observar($this->vista()->id, $data['comentario']), 'Observada: vuelve a borrador.')),
            Action::make('aprobarVersion')->label(fn (): string => "Aprobar versión {$this->vista()->numero}")->icon('heroicon-o-check')->color('primary')
                ->visible(fn (): bool => $this->vista()->estado === 'por_aprobar' && $this->vista()->numero > 1 && Compras::puede(ComprasService::PERMISO_APROBAR))
                ->modalDescription(fn (): string => ($ex = $s()->excesos($this->vista())) === []
                    ? "Al aprobarse, la versión {$this->vista()->numero} queda vigente, la anterior reemplazada y el comprometido de cada partida pasa al monto nuevo."
                    : implode(', ', array_map(fn (string $c, string $m): string => "Excede {$c} en S/ ".number_format((float) $m, 2), array_keys($ex), $ex)).': la aprobación exige motivo.')
                ->schema([Textarea::make('motivo')->label('Motivo del exceso (si lo hay)')->rows(2)])
                ->action(fn (array $data) => $this->hacer(fn () => $s()->aprobar($this->vista()->id, $data['motivo'] ?? null, auth()->user()), 'Aprobada: es la vigente y el comprometido se ajustó.')),
            Action::make('enviarProveedor')->label('Enviar al proveedor')->icon('heroicon-o-envelope')->color('gray')
                ->visible(fn (): bool => $this->vista()->estado === 'vigente' && $this->orden()->estado !== 'anulada' && Compras::puede(VersionesOrdenService::PERMISO_ENVIAR))
                ->modalDescription(fn (): string => 'Se abre tu correo con el asunto y el enlace de la versión '.$this->vista()->numero.' para '.($s()->correoProveedor($this->orden()) ?? 'el proveedor (sin correo en su ficha: escríbelo)').'. Queda anotado en la historia.')
                ->modalSubmitActionLabel('Abrir el correo')
                ->action(function () use ($s): void {
                    $correo = $s()->enviarAlProveedor($this->vista()->id);
                    Notification::make()->success()->title('Anotado: versión '.$this->vista()->numero.' enviada al proveedor.')->send();
                    $this->js('window.location.href = '.json_encode($correo));
                }),
        ];
    }

    /** MV-230: los productos del catálogo, con «+ Nuevo producto» en el mismo campo. */
    private static function selectorProducto(string $campo, ?string $nombre = null): Select
    {
        return NuevoProducto::en(Select::make($campo)->searchable()
            ->getOptionLabelUsing(fn ($value): ?string => is_numeric($value) ? (($p = app(CatalogoService::class)->resumen((int) $value))->codigo.' · '.$p->nombre) : null)
            ->getSearchResultsUsing(fn (string $search): array => collect(app(CatalogoService::class)->buscar($search))->mapWithKeys(fn ($p): array => [$p->id => "{$p->codigo} · {$p->nombre}"])->all()), $nombre);
    }

    /** MV-205: el formulario de una versión: motivo, entrega, pago, lugar y las líneas (las nuevas, con su partida). */
    private function formularioVersion(): array
    {
        $proyecto = $this->orden()->proyecto_id;
        $recibido = $this->orden()->lineas->mapWithKeys(fn (OrdenLinea $l): array => [$l->id => (string) $l->cantidad_recibida])->all();

        return [
            Textarea::make('motivo')->label('Motivo del cambio')->required()->rows(2)->placeholder('Cambio de alcance: se suman cuatro cámaras'),
            Grid::make(3)->schema([
                DatePicker::make('entrega_pactada')->label('Entrega comprometida')->format('Y-m-d'),
                TextInput::make('forma_pago')->label('Forma de pago')->maxLength(80),
                TextInput::make('lugar_entrega')->label('Lugar de entrega')->maxLength(150),
            ]),
            Repeater::make('lineas')->label('Líneas')->required()->minItems(1)->columns(12)->addActionLabel('Agregar línea')->reorderable(false)
                ->deleteAction(fn (Action $action) => $action->hidden(fn (array $arguments, Repeater $component): bool => bccomp($recibido[(int) ($component->getRawItemState($arguments['item'])['orden_linea_id'] ?? 0)] ?? '0', '0', 3) > 0))
                ->schema([
                    Hidden::make('orden_linea_id'), Hidden::make('requerimiento_linea_id'),
                    // MV-230: la línea nueva elige su producto (o lo crea aquí mismo); las que ya están conservan el suyo.
                    self::selectorProducto('producto_id')->label('Producto del catálogo')->placeholder('Elige uno, o escribe abajo la descripción')->columnSpanFull()->live()
                        ->visible(fn (Get $get): bool => blank($get('orden_linea_id')))
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if (is_numeric($state)) {
                                $p = app(CatalogoService::class)->resumen((int) $state);
                                $set('descripcion', $p->nombre);
                                $set('unidad_medida_id', $p->unidadMedidaId);
                            }
                        }),
                    TextInput::make('descripcion')->label('Descripción')->required()->maxLength(250)->columnSpan(4)
                        ->helperText(fn (Get $get): ?string => filled($get('orden_linea_id')) && bccomp($recibido[(int) $get('orden_linea_id')] ?? '0', '0', 3) > 0 ? 'Ya recibido: '.VersionesOrdenService::numero($recibido[(int) $get('orden_linea_id')]).' (no baja de ahí)' : null),
                    Select::make('unidad_medida_id')->label('Und')->required()->columnSpan(1)->options(fn (): array => DB::table('unidades_medida')->orderBy('codigo')->pluck('codigo', 'id')->all())
                        ->disabled(fn (Get $get): bool => filled($get('orden_linea_id')))->dehydrated(),
                    TextInput::make('cantidad')->label('Cantidad')->numeric()->required()->minValue(0.001)->columnSpan(2),
                    TextInput::make('precio_unitario')->label('Precio unit. (sin IGV)')->numeric()->required()->minValue(0)->columnSpan(2),
                    Select::make('partida_control_id')->label('Partida')->columnSpan(3)->options(fn (): array => Compras::partidasDe($proyecto))
                        ->visible($proyecto !== null)->disabled(fn (Get $get): bool => filled($get('orden_linea_id')))->dehydrated(),
                    Select::make('centro_costo_id')->label('Centro de costo')->columnSpan(3)->options(fn (): array => DB::table('centros_costo')->orderBy('nombre')->pluck('nombre', 'id')->all())
                        ->visible($proyecto === null)->disabled(fn (Get $get): bool => filled($get('orden_linea_id')))->dehydrated(),
                ]),
        ];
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
        $this->redirect(self::getUrl(['record' => $this->record] + ($this->version === null ? [] : ['version' => $this->version])));
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Órdenes', url('/ordenes')];
    }
}
