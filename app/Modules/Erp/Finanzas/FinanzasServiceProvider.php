<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas;

use App\Modules\Erp\Finanzas\Buscador\BuscablesFinanzas;
use App\Modules\Erp\Finanzas\Filament\Pages\Resultados;
use App\Modules\Erp\Finanzas\Mien\PendientesFinanzas;
use App\Modules\Erp\Finanzas\Reglas\ReglasFinanzas;
use App\Modules\Erp\Finanzas\Resumen\TarjetaResultado;
use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Proyectos\Resumen\RegistroTarjetasResumen;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Enums\TipoParametro;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\RegistroParametros\DefinicionParametro;
use App\Modules\Nucleo\RegistroParametros\RegistroParametros;
use App\Modules\Nucleo\Reglas\RegistroReglas;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use App\Modules\Nucleo\Services\EmpresaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t5-finanzas): el ciclo del dinero (flujos 4 a 7). */
final class FinanzasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Filament\Pages\FacturasEmitidas::class, Filament\Pages\Cobranzas::class, Filament\Pages\FichaFactura::class, Filament\Pages\FichaCliente::class, Filament\Pages\Conciliacion::class, Filament\Pages\PorPagar::class, Filament\Pages\CajaBancos::class, Filament\Pages\Fondos::class, Resultados::class, Filament\Pages\ExportarContador::class, Filament\Pages\ServiciosRecurrentes::class]);
    }

    public function boot(): void
    {
        // Observación 16.2.6 (MV-145): sus reglas en frases, para «Reglas del negocio».
        ReglasFinanzas::declarar($this->app->make(RegistroReglas::class));
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesFinanzas::declarar($this->app->make(RegistroBuscador::class));
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesFinanzas::declarar($this->app->make(RegistroPendientesMien::class));
        Relation::morphMap(['fondo_gasto' => Models\FondoGasto::class, 'comprobante' => Models\Comprobante::class, 'fondo' => Models\Fondo::class, 'factoring' => Models\Factoring::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        // MV-154: la foto de la proyección de caja, el primer día de cada mes.
        if ($this->app->runningInConsole()) {
            $this->commands([Console\FotoDeCaja::class]);
        }
        $this->callAfterResolving(Schedule::class, function (Schedule $programa): void {
            $programa->command(Console\FotoDeCaja::class)->monthlyOn(1, '00:30')->timezone('America/Lima')->withoutOverlapping()->onOneServer();
        });
        $this->loadViewsFrom(__DIR__.'/resources/views', 'finanzas');
        // MV-125: las direcciones de las cajas de antes llevan a las nuevas.
        foreach (['facturas-proveedor' => 'por-pagar', 'tablero-pagos' => 'por-pagar', 'flujo-caja' => 'caja-bancos', 'rendiciones' => 'fondos', 'servicios-vigencia' => 'servicios-recurrentes'] as $antes => $ahora) {
            Route::middleware(['web', 'auth'])->get($antes, fn () => redirect('/'.$ahora));
        }
        // MV-125: la foto de la nota de un gasto de fondo, solo con sesión y permiso de ver Finanzas.
        Route::middleware(['web', 'auth'])->get('finanzas/gastos/{gasto}/foto', function (int $gasto) {
            abort_unless(auth()->user()?->can(FinanzasService::PERMISO_VER), 403);
            $ruta = DB::table('fondo_gastos')->where('id', $gasto)->value('foto_ruta');
            abort_if($ruta === null || ! Storage::disk('adjuntos')->exists($ruta), 404);

            return Storage::disk('adjuntos')->response($ruta, null, ['Cache-Control' => 'private, max-age=86400']);
        })->whereNumber('gasto');
        // Observación 26.4: el PDF (representación impresa) y el XML de una factura de venta, desde su ficha.
        Route::middleware(['web', 'auth'])->get('finanzas/factura/{comprobante}/pdf', function (int $comprobante) {
            abort_unless(auth()->user()?->can(FinanzasService::PERMISO_VER), 403);
            $c = Models\Comprobante::query()->where('clase', 'venta')->findOrFail($comprobante);
            $pdf = Pdf::loadView('finanzas::pdf.factura', ['c' => $c, 'empresa' => app(EmpresaService::class)->datos(),
                'notas' => DB::table('comprobantes')->where('referencia_id', $c->id)->get()])->setPaper('a4');

            return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$c->serie_numero.'.pdf"']);
        })->whereNumber('comprobante')->name('finanzas.factura.pdf');
        Route::middleware(['web', 'auth'])->get('finanzas/factura/{comprobante}/xml', function (int $comprobante) {
            abort_unless(auth()->user()?->can(FinanzasService::PERMISO_VER), 403);
            $c = Models\Comprobante::query()->where('clase', 'venta')->findOrFail($comprobante);

            return response(app(Services\FacturasEmitidasService::class)->xmlDe($c), 200, ['Content-Type' => 'application/xml',
                'Content-Disposition' => 'attachment; filename="'.$c->serie_numero.'.xml"']);
        })->whereNumber('comprobante')->name('finanzas.factura.xml');
        $this->app->make(RegistroTarjetasResumen::class)->registrar(new TarjetaResultado);
        $p = $this->app->make(RegistroPermisos::class);
        $p->declarar(FinanzasService::PERMISO_VER, 'Ver comprobantes, pagos, caja y resultados');
        $p->declarar(FinanzasService::PERMISO_FACTURAR, 'Facturar y cobrar');
        $p->declarar(FinanzasService::PERMISO_PAGAR, 'Registrar facturas de proveedor, programar y pagar');
        $p->declarar(FinanzasService::PERMISO_REGISTRAR_GASTO, 'Registrar gastos sueltos de la empresa (alquiler, servicios, honorarios)');
        // Observación 10.3 (MV-110): los números de la cobranza.
        $par = $this->app->make(RegistroParametros::class);
        $par->declarar(new DefinicionParametro('cobranza', 'meta_dias', TipoParametro::Entero, 45, 'Meta de días promedio de cobro (de la emisión al cobro) que muestra Cobranzas.'));
        $par->declarar(new DefinicionParametro('cobranza', 'recordatorio_dias', TipoParametro::Entero, 5, 'Días antes del vencimiento en que Mien recuerda gestionar el cobro de una factura.'));
        // Observación 16.2 (MV-138): el colchón de caja; la portada de Techquk marca el mes en que el saldo proyectado queda debajo.
        $par->declarar(new DefinicionParametro('finanzas', 'colchon_caja', TipoParametro::Decimal, '50000.00', 'Saldo mínimo de caja (S/): avisar cuando el saldo proyectado de un mes baje de este monto.'));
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
        }, 'Facturación y cobranza', 'Quien factura y cobra (erp.finanzas.facturar)', 'heroicon-o-hand-raised');

        $m = $this->app->make(RegistroModulos::class);
        foreach ([
            // MV-162: «¿Cuánto se ganó?» ya no es caja: es la sección «Margen por proyecto» de «Así va Techquk».
            // MV-021: Comprobantes se parte en emitidas y cobranzas (Facturación y cobranza) y de proveedor (Finanzas).
            ['facturas-emitidas', 'Facturas emitidas', '/facturas-emitidas', 'heroicon-o-document-text', 'Las facturas que emite Techquk, desde sus valorizaciones aprobadas', ['¿Qué falta facturar?']],
            ['cobranzas', 'Cobranzas', '/cobranzas', 'heroicon-o-hand-raised', 'Lo que deben los clientes, lo vencido primero, y lo cobrado', ['¿Quién nos debe y desde cuándo?']],
            ['conciliacion', 'Conciliación bancaria', '/conciliacion', 'heroicon-o-scale', 'Se sube el estado de cuenta del banco y cada abono se une con su factura', ['¿Qué abonos no sé de quién son?']],
            // MV-125: Finanzas en cinco cajas: el camino del dinero que sale.
            ['por-pagar', 'Por pagar', '/por-pagar', 'heroicon-o-document-arrow-down', 'Las facturas de proveedor: llegan, se programan y se pagan, con su cruce de tres vías', ['¿Qué pagamos este viernes?', '¿Qué está vencido?']],
            ['caja-bancos', 'Caja y bancos', '/caja-bancos', 'heroicon-o-building-library', 'El saldo de cada cuenta, el flujo por mes y lo que falta conciliar', ['¿Nos alcanza la caja el próximo mes?', '¿Qué falta conciliar?']],
            ['fondos', 'Fondos y rendiciones', '/fondos', 'heroicon-o-wallet', 'Los fondos entregados por proyecto y su rendición con comprobantes', ['¿Quién tiene fondos sin rendir?']],
            ['servicios-recurrentes', 'Servicios recurrentes', '/servicios-recurrentes', 'heroicon-o-arrow-path', 'Alquileres, seguros, SCTR e internet: su próximo pago y su vencimiento', ['¿Qué contrato vence este mes?']],
            ['exportar-contador', 'Para el contador', '/exportar-contador', 'heroicon-o-arrow-down-tray', 'Ventas, compras y movimientos de cada mes, listos para el contador', ['¿Qué le mando al contador este mes?']],
        ] as [$clave, $nombre, $url, $icono, $desc, $preguntas]) {
            $m->registrar(new CajaModulo($clave, $nombre, $url, permiso: FinanzasService::PERMISO_VER, area: AreaModulo::Erp, icono: $icono, descripcion: $desc, preguntas: $preguntas));
        }
    }
}
