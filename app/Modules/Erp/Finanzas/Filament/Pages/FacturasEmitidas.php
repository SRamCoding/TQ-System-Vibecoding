<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\FacturasEmitidasService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Filament\Concerns\FilaDeArranque;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use RuntimeException;

/**
 * Observación 26.3 (MV-242, lienzos `cobranzas/FacturasEmitidas.dc.html` y `cobranzas/SubirXml.dc.html`): las facturas
 * que emite Techquk. Filtros a la izquierda (estado en SUNAT, de dónde sale, cobranza, emitida en), arriba el buscador,
 * «Nota de crédito» y «Subir XML» (el principal); el aviso en coral de cada rechazada, «Listo para facturar», cuatro
 * cifras y la lista en filas (20 por página), cada fila abre la ficha de la factura. Reemplaza la tabla con «Facturar
 * valorización» (MV-021): ahora la factura nace en el facturador y llega por su XML.
 */
final class FacturasEmitidas extends Base
{
    use FilaDeArranque;
    use PaginaDeTarjetas;

    protected static ?string $slug = 'facturas-emitidas';

    protected static ?string $title = 'Facturas emitidas';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'finanzas::facturas-emitidas';

    #[Url]
    public ?string $sunat = null;

    /** @var list<string> */
    #[Url]
    public array $origenes = [];

    /** @var list<string> */
    #[Url]
    public array $cobranza = [];

    #[Url(except: 'tres')]
    public string $emitida = 'tres';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    /** Subir XML: los archivos elegidos y lo leído de cada uno. */
    public array $archivos = [];

    /** @var list<array<string, mixed>> */
    public array $leidos = [];

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function elegir(string $filtro, ?string $valor): void
    {
        match ($filtro) {
            'sunat' => $this->sunat = $valor,
            'emitida' => $this->emitida = $valor ?? 'tres',
            default => null,
        };
        $this->volverAPagina1();
    }

    public function limpiar(): void
    {
        $this->sunat = null;
        $this->origenes = $this->cobranza = [];
        $this->emitida = 'tres';
        $this->buscar = '';
        $this->volverAPagina1();
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(FacturasEmitidasService::class);
        $d = $s->portada(['sunat' => $this->sunat, 'origenes' => $this->origenes, 'cobranza' => $this->cobranza, 'emitida' => $this->emitida, 'buscar' => $this->buscar]);

        return $d + ['pagina' => $this->paginarFilas($d['filas'], 'facturas'), 'resumen' => $s->resumenListos($d['listos']),
            'conFiltros' => $this->sunat !== null || $this->origenes !== [] || $this->cobranza !== [] || $this->emitida !== 'tres' || $this->buscar !== ''];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('subirXml')->label('Subir XML')->icon('heroicon-o-arrow-up-tray')->visible(fn (): bool => self::puede(FinanzasService::PERMISO_FACTURAR))
                ->action(fn () => $this->abrirSubir()),
            $this->notaAction(),
        ];
    }

    /** «Nota de crédito»: elige la factura y registra la nota (el mismo formulario de la ficha de la factura). */
    private function notaAction(): Action
    {
        return Action::make('nota')->label('Nota de crédito')->color('gray')->outlined()->visible(fn (): bool => self::puede(FinanzasService::PERMISO_FACTURAR))
            ->modalHeading('Nota de crédito o débito')
            ->modalDescription('Sube el XML de la nota emitida en el facturador, o regístrala a mano. La de crédito baja lo por cobrar y el ingreso del proyecto.')
            ->fillForm(fn (): array => ['tipo' => 'nota_credito', 'motivo' => 'descuento', 'emision' => Calendario::hoy()])
            ->schema([
                Select::make('factura')->label('Factura')->required()->searchable()
                    ->options(fn (): array => DB::table('comprobantes')->where('clase', 'venta')->where('tipo', 'factura')->where('estado', 'por_cobrar')->where('estado_sunat', 'aceptada')
                        ->orderByDesc('emision')->get(['id', 'serie_numero', 'razon_social', 'saldo'])
                        ->mapWithKeys(fn (object $c): array => [$c->id => "{$c->serie_numero} · {$c->razon_social} · S/ ".number_format((float) $c->saldo, 2)])->all()),
                ...FichaFactura::esquemaNota(),
            ])
            ->action(fn (array $data) => $this->hacer(fn () => FichaFactura::registrarNota((int) $data['factura'], $data), 'Nota registrada.'));
    }

    // ── Subir XML ───────────────────────────────────────────────────────────────────────────────────────────────

    public function abrirSubir(): void
    {
        $this->archivos = $this->leidos = [];
        $this->dispatch('open-modal', id: 'subir-xml');
    }

    /** Al elegir o arrastrar archivos: se lee cada XML (los que no se pueden leer, avisan y se saltan). */
    public function updatedArchivos(): void
    {
        $listas = [];

        foreach ($this->archivos as $a) {
            $listas[] = [$a->getClientOriginalName(), (string) file_get_contents($a->getRealPath())];
        }

        $this->archivos = [];
        $this->leerVarios($listas);
    }

    /** Para probar sin el facturador: dos XML armados con lo que está listo para facturar. */
    public function usarEjemplo(): void
    {
        $this->leerVarios(app(FacturasEmitidasService::class)->xmlDeEjemplo());
    }

    /** @param  list<array{0: string, 1: string}>  $archivos */
    private function leerVarios(array $archivos): void
    {
        $s = app(FacturasEmitidasService::class);
        $ya = array_column(array_column($this->leidos, 'xml'), 'serie_numero');

        foreach ($archivos as [$nombre, $contenido]) {
            try {
                $b = $s->leer($contenido, $nombre);

                if (! in_array($b['xml']['serie_numero'], $ya, true)) {
                    $this->leidos[] = $b;
                    $ya[] = $b['xml']['serie_numero'];
                }
            } catch (RuntimeException $e) {
                Notification::make()->warning()->title($e->getMessage())->send();
            }
        }
    }

    public function quitar(int $i): void
    {
        unset($this->leidos[$i]);
        $this->leidos = array_values($this->leidos);
    }

    public function confirmar(): void
    {
        if ($this->leidos === []) {
            return;
        }

        try {
            $n = app(FacturasEmitidasService::class)->confirmar($this->leidos);
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        $this->leidos = [];
        $this->dispatch('close-modal', id: 'subir-xml');
        Notification::make()->success()->title($n === 1 ? 'Factura registrada: ya está en Cobranzas.' : "{$n} facturas registradas: ya están en Cobranzas.")->send();
    }
}
