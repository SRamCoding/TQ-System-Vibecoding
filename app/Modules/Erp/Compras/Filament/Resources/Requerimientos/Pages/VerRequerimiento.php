<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Filament\Resources\Requerimientos\Pages;

use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Erp\Compras\Filament\Resources\Ordenes\Pages\VerOrden;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\RequerimientoResource;
use App\Modules\Erp\Compras\Models\CuadroComparativo;
use App\Modules\Erp\Compras\Models\Requerimiento;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\SolicitudesOfertaService;
use App\Modules\Erp\Compras\Services\TableroAbastecerService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (t3-compras): la ficha del requerimiento con su recorrido.
 *
 * Observación 23.7 (MV-206, lienzo `abastecer-herramientas-ordenes/RequerimientoFicha.dc.html`): cabecera con proyecto,
 * quién pidió, para cuándo, quién aprobó y cuatro cifras (ordenado %, recibido %, órdenes, estimado frente a ordenado);
 * «Despachar a obra» y «Ordenar lo que falta (N)»; Productos; Sus órdenes (una tarjeta por orden, abre la orden); a la
 * derecha «Cómo queda cada partida», los cuadros comparativos y la historia. Debajo, lo de siempre (precios, cuadro con
 * sus ofertas, juntar con otras obras).
 */
final class VerRequerimiento extends ViewRecord
{
    protected static string $resource = RequerimientoResource::class;

    protected string $view = 'compras::abastecer.requerimiento-ficha';

    /** @var array<string, mixed>|null */
    private ?array $resumen = null;

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    /** MV-206: el requerimiento con sus órdenes y su resumen por producto (el mismo cálculo que la portada). */
    public function resumen(): array
    {
        return $this->resumen ??= app(TableroAbastecerService::class)->resumen($this->req());
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $r = $this->req();
        $x = $this->resumen();
        $ordenes = app(TableroAbastecerService::class)->ordenesDe($r);
        $abierto = in_array($r->estado, ['borrador', 'por_aprobar', 'rechazado'], true);
        $partidas = [];

        foreach (app(ComprasService::class)->vistaPrevia($r) as $p) {
            // Antes de aprobarse, cómo quedaría con este requerimiento; después, cómo quedó (ya está en lo comprometido).
            $usado = $abierto ? bcadd($p['comprometido'], $p['este'], 2) : $p['comprometido'];
            $pct = bccomp($p['presupuestado'], '0', 2) > 0 ? (int) round((float) bcdiv($usado, $p['presupuestado'], 4) * 100) : null;
            $partidas[] = $p + ['pct' => $pct, 'usado' => $usado];
        }

        $cuadros = DB::table('cuadros_comparativos')->where('requerimiento_id', $r->id)->orWhereIn('id', $r->lineas->pluck('cuadro_id')->filter()->unique()->all() ?: [0])->orderBy('id')
            ->get(['id', 'codigo', 'estado'])->map(fn (object $c): array => ['codigo' => $c->codigo, 'estado' => $c->estado,
                'ofertas' => DB::table('cuadro_cotizaciones')->where('cuadro_id', $c->id)->count(),
                'que' => DB::table('requerimiento_lineas')->where('cuadro_id', $c->id)->pluck('descripcion')->take(2)->implode(', ')])->all();
        $central = app(AlmacenService::class)->central();
        $stock = fn (?int $producto): ?string => $producto === null ? null : app(ComprasService::class)->stockDisponible($producto);
        $necesita = $r->fecha_necesidad;

        return ['r' => $r, 'x' => $x, 'partidas' => $partidas, 'cuadros' => $cuadros, 'historia' => app(TableroAbastecerService::class)->historia($r, $ordenes),
            'stock' => collect($x['lineas'])->mapWithKeys(fn (array $l): array => [$l['id'] => $stock($l['producto_id'])])->all(), 'central' => $central,
            'aprobo' => $r->aprobado_por === null ? null : DB::table('users')->where('id', $r->aprobado_por)->value('name'),
            'faltan' => $necesita === null ? null : (int) CarbonImmutable::parse(Calendario::hoy())->diffInDays($necesita, false)];
    }

    /** MV-206: los productos que aún no tienen orden (o les falta ordenar una parte). */
    public function porOrdenar(): int
    {
        return $this->req()->estado === 'aprobado' ? (int) $this->resumen()['porOrdenar'] : 0;
    }

    private function req(): Requerimiento
    {
        /** @var Requerimiento $r */
        $r = $this->record;

        return $r;
    }

    public function getTitle(): string
    {
        return "{$this->req()->codigo} · {$this->req()->descripcion}";
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [ListarRequerimientos::getUrl() => 'Requerimientos', '#' => $this->req()->codigo];
    }

    private function cuadro(): ?CuadroComparativo
    {
        // Observación 10.2: el cuadro abierto donde están sus líneas (puede ser uno que junta varias obras).
        $ids = $this->req()->lineas->pluck('cuadro_id')->filter()->unique()->all();

        return CuadroComparativo::query()->where(fn ($q) => $q->whereIn('id', $ids)->orWhere('requerimiento_id', $this->req()->id))->where('estado', 'abierto')->orderByDesc('id')->first();
    }

    protected function getHeaderActions(): array
    {
        $s = fn (): ComprasService => app(ComprasService::class);
        $u = fn (): User => auth()->user();
        $en = fn (string $permiso, string ...$estados): \Closure => fn (): bool => in_array($this->req()->estado, $estados, true) && Compras::puede($permiso);

        return [
            Action::make('enviar')->label('Enviar a aprobación')->icon('heroicon-o-paper-airplane')->visible($en(ComprasService::PERMISO_REQUERIR, 'borrador', 'rechazado'))
                ->action(fn () => $this->hacer(fn () => $s()->enviar($this->req()->id), 'Enviado a aprobación.')),
            Action::make('aprobar')->label('Aprobar')->icon('heroicon-o-check')->color('success')->visible($en(ComprasService::PERMISO_APROBAR, 'por_aprobar'))
                ->modalDescription(fn (): string => ($ex = array_filter($s()->vistaPrevia($this->req()), fn (array $p): bool => $p['excede'])) === []
                    ? 'Ninguna partida se excede. Lo que hay en almacén se reserva; lo demás pasa a Compras.'
                    : 'Excede '.implode(', ', array_column($ex, 'codigo')).': registra el motivo. Nadie autoriza un sobrecosto sin saberlo.')
                ->schema([Textarea::make('motivo')->label('Motivo del exceso (si lo hay)')->rows(2)])
                ->action(fn (array $data) => $this->hacer(fn () => $s()->aprobar($this->req()->id, $data['motivo'] ?? null, $u()), 'Aprobado.')),
            Action::make('rechazar')->label('Rechazar')->icon('heroicon-o-x-mark')->color('danger')->visible($en(ComprasService::PERMISO_APROBAR, 'por_aprobar'))
                ->schema([Textarea::make('comentario')->label('Comentario')->required()->rows(2)])
                ->action(fn (array $data) => $this->hacer(fn () => $s()->rechazar($this->req()->id, $data['comentario']), 'Rechazado.')),
            Action::make('despachar')->label('Despachar a obra')->icon('heroicon-o-truck')->color('gray')
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_COMPRAR) && $this->req()->lineas->contains('estado', 'reservada'))
                ->fillForm(fn (): array => ['fecha' => Calendario::hoy()])
                ->schema([
                    Select::make('linea')->label('Línea reservada')->required()->live()->options(fn (): array => $this->req()->lineas->where('estado', 'reservada')->mapWithKeys(fn (RequerimientoLinea $l): array => [$l->id => $l->descripcion])->all()),
                    // Observación 10.1: los ítems con serie dicen cuáles salen del almacén.
                    CheckboxList::make('series')->label('Series que salen')->columns(3)->searchable()
                        ->options(function (Get $get): array {
                            $l = $get('linea') ? RequerimientoLinea::query()->find($get('linea')) : null;
                            $o = $l?->producto_id ? app(AlmacenService::class)->seriesEn(app(AlmacenService::class)->central(), (int) $l->producto_id) : [];

                            return array_combine($o, $o) ?: [];
                        })
                        ->visible(fn (Get $get): bool => (bool) DB::table('requerimiento_lineas as l')->join('productos as p', 'p.id', '=', 'l.producto_id')->where('l.id', $get('linea') ?? 0)->value('p.requiere_serie')),
                    DatePicker::make('fecha')->label('Fecha')->required()->format('Y-m-d'),
                ])
                ->action(fn (array $data) => $this->hacer(fn () => $s()->despachar((int) $data['linea'], CarbonImmutable::parse($data['fecha']), array_values($data['series'] ?? [])), 'Despachado: el costo pasó a ejecutado.')),
            // MV-206: «Ordenar lo que falta (N)»: lo que no tiene orden entra a un cuadro comparativo nuevo; a lo que le falta
            // una parte y ya tiene orden se le suma con «Modificar» en su orden (versión nueva, MV-205).
            Action::make('cuadro')->label(fn (): string => 'Ordenar lo que falta ('.$this->porOrdenar().')')->icon('heroicon-o-shopping-cart')->color('primary')
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_COMPRAR) && $this->req()->estado === 'aprobado' && $this->req()->lineas->where('atencion', 'compra')->contains('estado', 'pendiente'))
                ->requiresConfirmation()->modalHeading('Ordenar lo que falta')->modalSubmitActionLabel('Abrir el cuadro comparativo')
                ->modalDescription(function (): string {
                    $sin = $this->req()->lineas->where('atencion', 'compra')->where('estado', 'pendiente')->pluck('descripcion')->implode(', ');
                    $parte = collect($this->resumen()['lineas'])->filter(fn (array $l): bool => $l['sinOrden'] && $l['ordenes'] !== [])
                        ->map(fn (array $l): string => $l['descripcion'].' (faltan '.rtrim(rtrim(bcsub($l['pedido'], $l['ordenado'], 3), '0'), '.').', en '.implode(', ', $l['ordenes']).')')->implode('; ');

                    return "Entran a un cuadro comparativo nuevo, para pedir ofertas: {$sin}.".($parte === '' ? '' : " Lo que ya tiene orden y le falta una parte se suma modificando su orden (versión nueva): {$parte}.");
                })
                ->action(fn () => $this->hacer(fn () => $s()->crearCuadro($this->req()->id), 'Cuadro abierto: agrega las ofertas de los proveedores.')),
            Action::make('cotizacion')->label('Agregar oferta de proveedor')->icon('heroicon-o-plus')->color('gray')->slideOver()
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_COMPRAR) && $this->cuadro() !== null)
                ->schema(fn (): array => [
                    Select::make('proveedor')->label('Proveedor')->required()->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => DB::table('parties')->where('razon_social', 'ilike', "%{$search}%")->limit(20)->pluck('razon_social', 'id')->all()),
                    Grid::make(3)->schema([
                        TextInput::make('plazo')->label('Plazo (días)')->numeric()->integer()->required(),
                        TextInput::make('forma_pago')->label('Forma de pago')->required()->default('30 días'),
                        TextInput::make('evaluacion')->label('Evaluación (0 a 5)')->numeric(),
                    ]),
                    ...RequerimientoLinea::query()->where('cuadro_id', $this->cuadro()?->id ?? 0)->orderBy('id')->get()->map(fn (RequerimientoLinea $l) => TextInput::make("precio_{$l->id}")->label("Precio unitario · {$l->descripcion} · ".rtrim(rtrim((string) $l->cantidad, '0'), '.'))->numeric()->required())->values()->all(),
                ])
                ->action(function (array $data) use ($s): void {
                    $precios = [];

                    foreach ($data as $clave => $valor) {
                        if (str_starts_with($clave, 'precio_')) {
                            $precios[(int) substr($clave, 7)] = (string) $valor;
                        }
                    }

                    $this->hacer(fn () => $s()->agregarCotizacion($this->cuadro()->id, (int) $data['proveedor'], (int) $data['plazo'], $data['forma_pago'], filled($data['evaluacion'] ?? null) ? (string) $data['evaluacion'] : null, $precios), 'Cotización agregada.');
                }),
            // Observación 10.2: la solicitud de oferta con enlace único (en el MVP el enlace se copia a mano).
            Action::make('pedirOfertas')->label('Pedir ofertas')->icon('heroicon-o-paper-airplane')->color('gray')->modalWidth('lg')
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_COMPRAR) && $this->cuadro() !== null)
                ->modalDescription('Cada proveedor recibe un enlace único, sin cuenta, para llenar su oferta; lo que envía entra solo al cuadro. Cópialo y mándalo por correo o WhatsApp.')
                ->fillForm(fn (): array => ['vence' => Calendario::ahora()->addDays(3)->setTime(18, 0)->format('Y-m-d H:i:s')])
                ->schema([
                    Select::make('proveedores')->label('Proveedores')->multiple()->required()->searchable()
                        ->options(fn (): array => app(AbastecerService::class)->proveedores(DB::table('solicitudes_oferta')->where('cuadro_id', $this->cuadro()?->id ?? 0)->pluck('proveedor_party_id')->all())),
                    DateTimePicker::make('vence')->label('Responder hasta')->required()->seconds(false),
                ])
                ->action(function (array $data, Action $action): void {
                    try {
                        $enlaces = app(SolicitudesOfertaService::class)->pedir($this->cuadro()->id, array_map('intval', $data['proveedores']), CarbonImmutable::parse($data['vence']));
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title(count($enlaces) === 1 ? 'Solicitud creada: copia el enlace desde su tarjeta.' : count($enlaces).' solicitudes creadas: copia cada enlace desde su tarjeta.')->send();
                    $this->redirect(self::getUrl(['record' => $this->record]));
                }),
            Action::make('juntar')->label('Juntar en un cuadro')->icon('heroicon-o-squares-plus')->color('gray')
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_COMPRAR) && $this->req()->estado === 'aprobado' && app(AbastecerService::class)->juntables($this->req()->id) !== [])
                ->requiresConfirmation()->modalDescription('Un solo cuadro y una sola orden por el total: precio por volumen. Cada parte sigue cargada a su proyecto y partida.')
                ->action(fn () => $this->hacer(fn () => app(AbastecerService::class)->juntar($this->req()->id), 'Cuadro abierto con las otras obras: pide las ofertas.')),
            Action::make('adjudicar')->label('Adjudicar')->icon('heroicon-o-trophy')->color('success')
                ->visible(fn (): bool => Compras::puede(ComprasService::PERMISO_COMPRAR) && ($this->cuadro()?->cotizaciones()->exists() ?? false))
                ->fillForm(fn (array $arguments): array => ['cotizacion' => $arguments['cotizacion'] ?? null, 'lugar' => $this->req()->lineas->whereNotNull('proyecto_id')->isEmpty() ? 'Almacén Central' : 'Obra'])
                ->modalDescription('Si no eliges la recomendada o la de mejor precio, el motivo es lo que alguien leerá dentro de seis meses.')
                ->schema([
                    Select::make('cotizacion')->label('Proveedor elegido')->required()
                        ->options(fn (): array => $this->cuadro()?->cotizaciones->mapWithKeys(fn ($c): array => [$c->id => $c->codigo.' · '.DB::table('parties')->where('id', $c->proveedor_party_id)->value('razon_social')])->all() ?? []),
                    Textarea::make('motivo')->label('Motivo · obligatorio')->required()->rows(3)->placeholder('Menor precio, crédito a 30 días y buen historial.'),
                    TextInput::make('lugar')->label('Lugar de entrega'),
                ])
                ->action(function (array $data, Action $action) use ($s, $u): void {
                    try {
                        $orden = $s()->adjudicar($this->cuadro()->id, (int) $data['cotizacion'], $data['motivo'], $data['lugar'] ?? null, null, $u());
                    } catch (RuntimeException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title("Adjudicado: nació la orden {$orden->codigo}.")->send();
                    $this->redirect(VerOrden::getUrl(['record' => $orden]));
                }),
        ];
    }

    /** Observación 10.2: «Recordar» desde la tarjeta de una solicitud pendiente (el enlace se manda a mano). */
    public function recordarAction(): Action
    {
        return Action::make('recordar')->label('Recordar')->modalWidth('2xl')->modalSubmitActionLabel('Anotar el recordatorio')
            ->modalDescription(fn (array $arguments): string => 'Manda de nuevo este enlace al proveedor: '.(DB::table('solicitudes_oferta')->where('id', $arguments['solicitud'] ?? 0)->value('token') === null ? '' : SolicitudesOfertaService::enlace((string) DB::table('solicitudes_oferta')->where('id', $arguments['solicitud'])->value('token'))))
            ->action(fn (array $arguments) => $this->hacer(fn () => app(SolicitudesOfertaService::class)->recordar((int) $arguments['solicitud']), 'Recordatorio anotado.'));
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
        $this->redirect(self::getUrl(['record' => $this->record]));
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Requerimientos', url('/requerimientos')];
    }
}
