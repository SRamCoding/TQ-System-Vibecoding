<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Models\MovimientoCaja;
use App\Modules\Erp\Finanzas\Services\DesgloseCifrasCaja;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\ProyeccionCaja;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use BackedEnum;
use Livewire\Attributes\Url;

/**
 * Observación 13.7 (MV-125): Caja y bancos (une Flujo de caja y Conciliación). Una tarjeta por cuenta con su saldo de
 * hoy y lo que falta conciliar; el gráfico de barras del flujo por mes (lo proyectado en tono suave, la línea del saldo
 * acumulado, el mes en que se vuelve negativo en coral), con zoom para acercar y alejar; y los movimientos de la cuenta
 * elegida con «Por conciliar» y «Conciliados»: conciliar es un clic en la fila.
 */
final class CajaBancos extends Base
{
    use TieneDeDondeSale;

    protected static ?string $slug = 'caja-bancos';

    protected static ?string $title = 'Caja y bancos';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected string $view = 'finanzas::tesoreria.caja-bancos';

    /** La cuenta elegida (en la dirección: «Ver sus movimientos» del «De dónde sale» de una cuenta la pone). */
    #[Url]
    public string $cuenta = FinanzasService::CUENTAS[0];

    public bool $conciliados = false;

    /** Observación 19.3: tocar una cuenta la elige (sus movimientos, abajo) y abre el «De dónde sale» de su saldo. */
    public function elegirCuenta(string $cuenta): void
    {
        $i = array_search($cuenta, FinanzasService::CUENTAS, true);
        if ($i !== false) {
            $this->cuenta = $cuenta;
            $this->mountAction('deDondeSale', ['clave' => 'cuenta-'.$i]);
        }
    }

    /** Clic en una fila: la concilia (o, en «Conciliados», la devuelve a por conciliar). */
    public function alternar(int $id): void
    {
        if (! self::puede(FinanzasService::PERMISO_PAGAR)) {
            return;
        }
        app(FinanzasService::class)->conciliar($id, ! $this->conciliados);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $t = app(TesoreriaService::class);
        $cuentas = $t->cuentas();
        $actual = collect($cuentas)->firstWhere('cuenta', $this->cuenta);

        return ['cuentas' => $cuentas, 'curva' => app(ProyeccionCaja::class)->curva(), 'movimientos' => $t->movimientos($this->cuenta, $this->conciliados),
            'porConciliar' => $actual['por_conciliar'] ?? 0, 'conciliadosN' => MovimientoCaja::query()->where('cuenta', $this->cuenta)->where('conciliado', true)->count(),
            'puede' => self::puede(FinanzasService::PERMISO_PAGAR)];
    }

    /** MV-154: la nube de un mes de la curva (la misma de la portada Techquk). */
    protected function desglose(array $arguments): ?array
    {
        $clave = (string) ($arguments['clave'] ?? '');

        return match (true) {
            str_starts_with($clave, 'mes-') => app(ProyeccionCaja::class)->desgloseMes(substr($clave, 4)),
            str_starts_with($clave, 'cuenta-') => app(DesgloseCifrasCaja::class)->de((int) substr($clave, 7)), // Observación 19.3
            default => null,
        };
    }
}
