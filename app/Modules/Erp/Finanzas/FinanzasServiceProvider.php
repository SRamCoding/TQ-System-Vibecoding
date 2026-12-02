<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas;

use App\Modules\Erp\Finanzas\Filament\Pages\FlujoCaja;
use App\Modules\Erp\Finanzas\Filament\Pages\Rendiciones;
use App\Modules\Erp\Finanzas\Filament\Pages\Resultados;
use App\Modules\Erp\Finanzas\Filament\Pages\TableroPagos;
use App\Modules\Erp\Finanzas\Resumen\TarjetaResultado;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Proyectos\Resumen\RegistroTarjetasResumen;
use App\Modules\Nucleo\Enums\TipoParametro;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\RegistroParametros\DefinicionParametro;
use App\Modules\Nucleo\RegistroParametros\RegistroParametros;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t5-finanzas): el ciclo del dinero (flujos 4 a 7). */
final class FinanzasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Filament\Pages\FacturasEmitidas::class, Filament\Pages\Cobranzas::class, Filament\Pages\FichaFactura::class, Filament\Pages\Conciliacion::class, Filament\Pages\FacturasProveedor::class, TableroPagos::class, FlujoCaja::class, Rendiciones::class, Resultados::class, Filament\Pages\ExportarContador::class, Filament\Pages\ServiciosVigencia::class]);
    }

    public function boot(): void
    {
        Relation::morphMap(['fondo_gasto' => Models\FondoGasto::class, 'comprobante' => Models\Comprobante::class, 'fondo' => Models\Fondo::class, 'factoring' => Models\Factoring::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'finanzas');
        $this->app->make(RegistroTarjetasResumen::class)->registrar(new TarjetaResultado);
        $p = $this->app->make(RegistroPermisos::class);
        $p->declarar(FinanzasService::PERMISO_VER, 'Ver comprobantes, pagos, caja y resultados');
        $p->declarar(FinanzasService::PERMISO_FACTURAR, 'Facturar y cobrar');
        $p->declarar(FinanzasService::PERMISO_PAGAR, 'Registrar facturas de proveedor, programar y pagar');
        // Observación 10.3 (MV-110): los números de la cobranza.
        $par = $this->app->make(RegistroParametros::class);
        $par->declarar(new DefinicionParametro('cobranza', 'meta_dias', TipoParametro::Entero, 45, 'Meta de días promedio de cobro (de la emisión al cobro) que muestra Cobranzas.'));
        $par->declarar(new DefinicionParametro('cobranza', 'recordatorio_dias', TipoParametro::Entero, 5, 'Días antes del vencimiento en que Mien recuerda gestionar el cobro de una factura.'));
        $par->declarar(new DefinicionParametro('cobranza', 'cuenta_cobro', TipoParametro::Texto, 'Banco Norte · cta. cte. soles 305-0012345-0-21 · CCI 008-305-000123450210-77',
            'La cuenta y el CCI para depósito que van al pie del estado de cuenta del cliente.'));

        // Mien: facturas giradas, compromisos vencidos, requisitos que faltan, facturas por vencer y garantías por reclamar.
        $this->app->make(RegistroPendientesMien::class)->registrar('cobranza', function (User $u): array {
            if (! $u->can(FinanzasService::PERMISO_FACTURAR)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $c = app(Services\CobranzaService::class);
            $url = fn (int $id): string => Filament\Pages\FichaFactura::getUrl(['comprobante' => $id]);
            $s = fn ($m): string => 'S/ '.number_format((float) $m, 2);
            $grupos = array_values(array_filter([
                ['titulo' => 'Giradas: el pago está en camino', 'items' => array_map(fn (array $r): array => ['texto' => "{$r['serie_numero']} · {$r['razon_social']} se giró el ".CarbonImmutable::parse($r['fecha'])->format('d/m'), 'nota' => $s($r['saldo']).': confirma el abono', 'url' => $url((int) $r['id']), 'tono' => 'success'], $c->giradas())],
                ['titulo' => 'Compromisos de pago vencidos', 'items' => array_map(fn (array $r): array => ['texto' => "{$r['serie_numero']} · {$r['razon_social']} prometió pagar ".$s($r['compromiso_monto']).' el '.CarbonImmutable::parse($r['compromiso_fecha'])->format('d/m'), 'nota' => 'no llegó: vuelve a llamar', 'url' => $url((int) $r['id']), 'tono' => 'danger'], $c->compromisosVencidos())],
                ['titulo' => 'Requisitos para cobrar que faltan', 'items' => array_map(fn (array $r): array => ['texto' => "{$r['serie_numero']} · {$r['razon_social']}", 'nota' => 'falta: '.$r['faltan'], 'url' => $url((int) $r['id']), 'tono' => 'warning'], $c->requisitosFaltantes($u->id))],
                ['titulo' => 'Por vencer: recordar el cobro', 'items' => array_map(fn (array $r): array => ['texto' => "{$r['serie_numero']} · {$r['razon_social']} vence el ".CarbonImmutable::parse($r['vencimiento'])->format('d/m'), 'nota' => $s($r['saldo']), 'url' => $url((int) $r['id']), 'tono' => 'info'], $c->porVencer())],
                ['titulo' => 'Garantías retenidas por reclamar', 'items' => array_map(fn (array $r): array => ['texto' => "Contrato {$r['codigo']} · {$r['razon_social']} culminó", 'nota' => 'reclamar '.$s($r['monto']), 'url' => $url((int) $r['comprobante_id']), 'tono' => 'warning'], $c->garantiasPorReclamar())],
            ], fn (array $g): bool => $g['items'] !== []));
            $n = array_sum(array_map(fn (array $g): int => count($g['items']), $grupos));

            return ['cantidad' => $n, 'texto' => $n === 1 ? 'pendiente de cobranza' : 'pendientes de cobranza', 'grupos' => $grupos];
        });

        $m = $this->app->make(RegistroModulos::class);
        foreach ([
            ['resultados', '¿Cuánto se ganó?', '/resultados', 'heroicon-o-trophy', 'Por proyecto: vendido, facturado, costo real y margen real', ['¿Cuánto se ganó realmente en cada proyecto?', '¿Qué proyecto pierde dinero?']],
            // MV-021: Comprobantes se parte en emitidas y cobranzas (Facturación y cobranza) y de proveedor (Finanzas).
            ['facturas-emitidas', 'Facturas emitidas', '/facturas-emitidas', 'heroicon-o-document-text', 'Las facturas que emite Techquk, desde sus valorizaciones aprobadas', ['¿Qué falta facturar?']],
            ['cobranzas', 'Cobranzas', '/cobranzas', 'heroicon-o-hand-raised', 'Lo que deben los clientes, lo vencido primero, y lo cobrado', ['¿Quién nos debe y desde cuándo?']],
            ['conciliacion', 'Conciliación bancaria', '/conciliacion', 'heroicon-o-scale', 'Se sube el estado de cuenta del banco y cada abono se une con su factura', ['¿Qué abonos no sé de quién son?']],
            ['facturas-proveedor', 'Facturas de proveedor', '/facturas-proveedor', 'heroicon-o-document-arrow-down', 'Las facturas de proveedor con su cruce de tres vías: orden, recepción y factura', ['¿Qué facturas tienen diferencia con lo recibido?']],
            ['tablero-pagos', 'Tablero de pagos', '/tablero-pagos', 'heroicon-o-view-columns', 'Tesorería ordena y paga las facturas de proveedores', ['¿Qué pagamos este viernes?', '¿Qué está vencido?']],
            ['flujo-caja', 'Flujo de caja', '/flujo-caja', 'heroicon-o-arrows-up-down', 'Lo que entra y sale por mes, real y proyectado, y la conciliación', ['¿Nos alcanza la caja el próximo mes?', '¿Qué falta conciliar?']],
            ['exportar-contador', 'Para el contador', '/exportar-contador', 'heroicon-o-arrow-down-tray', 'Registros de ventas y compras y caja y bancos del mes, para Excel', ['¿Qué le mando al contador este mes?']],
            ['servicios-vigencia', 'Servicios con vigencia', '/servicios-vigencia', 'heroicon-o-shield-check', 'SCTR, pólizas, alquileres y licencias con su vencimiento', ['¿Qué póliza vence este mes?']],
            ['rendiciones', 'Rendiciones', '/rendiciones', 'heroicon-o-receipt-percent', 'Fondos por proyecto y su rendición con comprobantes', ['¿Quién tiene fondos sin rendir?']],
        ] as [$clave, $nombre, $url, $icono, $desc, $preguntas]) {
            $m->registrar(new CajaModulo($clave, $nombre, $url, permiso: FinanzasService::PERMISO_VER, area: AreaModulo::Erp, icono: $icono, descripcion: $desc, preguntas: $preguntas));
        }
    }
}
