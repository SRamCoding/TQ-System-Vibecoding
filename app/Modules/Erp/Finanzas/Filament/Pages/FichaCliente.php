<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\CarteraClientesService;
use App\Modules\Erp\Finanzas\Services\CobranzaService;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Nucleo\Tiempo\Calendario;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use RuntimeException;

/**
 * Observación 25.9 (lienzo `cobranzas/FichaCliente.dc.html`): la ficha del cliente en Cobranzas, desde su nombre en la
 * tarjeta. Cifras (nos debe, llegará a la cuenta, cobrado este año, paga en promedio), sus facturas por cobrar
 * desplegables (fases con su fecha, expediente SIAF con «Consultar en el MEF», requisitos y «De lo facturado a lo que
 * llega») y, a la derecha, «Registrar gestión» con las dos listas de Cobranza (cada una con su «+ Otra») y la línea de
 * tiempo de gestiones con los cambios de fase. Lo que se hace a una sola factura (marcar fase, requisitos, notas,
 * factoring) sigue en la ficha de la factura.
 */
final class FichaCliente extends Page
{
    protected static ?string $slug = 'cobranzas/cliente/{clave}';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'finanzas::ficha-cliente';

    public string $clave;

    /** La factura desplegada (la más antigua al entrar). */
    public ?int $abierta = null;

    public ?int $gFactura = null;

    public string $gTipo = 'llamada';

    public ?int $gMotivo = null;

    public string $gNota = '';

    public ?string $gFecha = null;

    public string $nuevo = '';

    public static function canAccess(): bool
    {
        return Base::puede(FinanzasService::PERMISO_VER);
    }

    public function mount(string $clave): void
    {
        $this->clave = $clave;
        $c = $this->datos() ?? abort(404);
        $this->abierta = $c['facturas'][0]['id'];
        $this->gFactura = $this->abierta;
        $this->gFecha = CarbonImmutable::parse(Calendario::hoy())->addDays(2)->toDateString();
    }

    /** @return array<string, mixed>|null */
    public function datos(): ?array
    {
        return app(CarteraClientesService::class)->cliente($this->clave);
    }

    public function getTitle(): string
    {
        return (string) ($this->datos()['nombre'] ?? 'Cliente');
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function abrir(int $id): void
    {
        $this->abierta = $this->abierta === $id ? null : $id;
        $this->gFactura = $this->abierta ?? $this->gFactura;
    }

    public function hacer(\Closure $paso, string $exito): bool
    {
        try {
            $paso();
        } catch (RuntimeException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return false;
        }

        Notification::make()->success()->title($exito)->send();

        return true;
    }

    /** «+ Otra» / «+ Otro motivo»: agrega a la lista de Cobranza sin salir y la deja elegida. */
    public function agregar(string $lista): void
    {
        abort_unless(Base::puede(FinanzasService::PERMISO_FACTURAR), 403);
        $ok = $this->hacer(function () use ($lista): void {
            $v = app(CobranzaService::class)->agregarALista($lista, $this->nuevo);
            $lista === 'tipos' ? $this->gTipo = $v : $this->gMotivo = (int) $v;
        }, $lista === 'tipos' ? 'Tipo de gestión agregado a la lista.' : 'Motivo agregado a la lista.');

        if ($ok) {
            $this->nuevo = '';
        }
    }

    public function guardarGestion(): void
    {
        abort_unless(Base::puede(FinanzasService::PERMISO_FACTURAR), 403);
        $c = $this->datos();
        $f = collect($c['facturas'] ?? [])->firstWhere('id', $this->gFactura);

        if ($f === null) {
            Notification::make()->danger()->title('Elige la factura.')->send();

            return;
        }

        $fecha = filled($this->gFecha) ? CarbonImmutable::parse($this->gFecha) : null;
        $promesa = $this->gTipo === 'compromiso';

        if ($promesa && $fecha === null) {
            Notification::make()->danger()->title('Pon la fecha en que prometió pagar.')->send();

            return;
        }

        $ok = $this->hacer(fn () => app(CobranzaService::class)->gestionar($f['id'], $this->gTipo, $this->gNota, CarbonImmutable::parse(Calendario::hoy()),
            $promesa ? $fecha : null, $promesa ? $f['saldo'] : null, $this->gMotivo, $promesa ? null : $fecha), 'Gestión registrada.');

        if ($ok) {
            $this->gNota = '';
            $this->gMotivo = null;
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function cobroAction(): Action
    {
        return Cobranzas::accionCobro('cobro', $this->clave);
    }

    /** Observación 25.11 (MV-238): «‹ Volver a …» arriba a la izquierda, a la portada como estaba. */
    public function volverA(): ?array
    {
        return ['Cobranzas', url('/cobranzas')];
    }
}
