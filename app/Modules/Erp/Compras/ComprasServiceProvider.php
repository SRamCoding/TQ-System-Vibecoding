<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras;

use App\Modules\Erp\Compras\Buscador\BuscablesCompras;
use App\Modules\Erp\Compras\Filament\Resources\Ordenes\OrdenResource;
use App\Modules\Erp\Compras\Filament\Resources\Requerimientos\RequerimientoResource;
use App\Modules\Erp\Compras\Mien\PendientesCompras;
use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Models\OrdenLinea;
use App\Modules\Erp\Compras\Models\Requerimiento;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use App\Modules\Erp\Compras\Reglas\ReglasCompras;
use App\Modules\Erp\Compras\Services\AbastecerService;
use App\Modules\Erp\Compras\Services\CategoriasHerramientaService;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Compras\Services\PreciosService;
use App\Modules\Nucleo\Buscador\RegistroBuscador;
use App\Modules\Nucleo\Enums\GrupoCatalogo;
use App\Modules\Nucleo\Enums\TipoParametro;
use App\Modules\Nucleo\Listas\RegistroListas;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Navegacion\AreaModulo;
use App\Modules\Nucleo\Navegacion\CajaModulo;
use App\Modules\Nucleo\Navegacion\RegistroModulos;
use App\Modules\Nucleo\Navegacion\RegistroPantallas;
use App\Modules\Nucleo\Parties\PestanaFicha;
use App\Modules\Nucleo\Parties\RegistroPestanasFicha;
use App\Modules\Nucleo\RegistroParametros\DefinicionParametro;
use App\Modules\Nucleo\RegistroParametros\RegistroParametros;
use App\Modules\Nucleo\Reglas\RegistroReglas;
use App\Modules\Nucleo\Seguridad\RegistroPermisos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

/** MVP rápido (ficha t3-compras): Compras y almacén (flujo 2). */
final class ComprasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(RegistroPantallas::class)->registrar('app', paginas: [Filament\Pages\Herramientas::class, Filament\Pages\CategoriasHerramienta::class, Filament\Pages\PlanCompras::class, Filament\Pages\AcuerdosPrecio::class], recursos: [RequerimientoResource::class, OrdenResource::class]);
        // MV-226: su caja en Directorio › Listas.
        $this->app->make(RegistroListas::class)->registrar(GrupoCatalogo::Abastecer, 'categorias_herramienta', 'Categorías de herramienta', 'Las familias de herramientas, cada una con su ícono', 'heroicon-o-wrench',
            fn (): string => Filament\Pages\CategoriasHerramienta::getUrl(), fn (): string => ($n = app(CategoriasHerramientaService::class)->cuentas()['activas']).' '.($n === 1 ? 'activa' : 'activas'));
    }

    public function boot(): void
    {
        // Observación 16.2.6 (MV-145): sus reglas en frases, para «Reglas del negocio».
        ReglasCompras::declarar($this->app->make(RegistroReglas::class));
        // Observación 15.7 (MV-134): lo de este módulo que encuentra el buscador de arriba.
        BuscablesCompras::declarar($this->app->make(RegistroBuscador::class));
        // Observación 14.1 (MV-126): sus tipos de pendiente en Mien.
        PendientesCompras::declarar($this->app->make(RegistroPendientesMien::class));
        Relation::morphMap(['requerimiento' => Requerimiento::class, 'requerimiento_linea' => RequerimientoLinea::class, 'orden' => Orden::class, 'orden_linea' => OrdenLinea::class,
            'cuadro_comparativo' => Models\CuadroComparativo::class, 'recepcion' => Models\Recepcion::class]);
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'compras');
        // Observación 23.4 (MV-203): Herramientas vive en Almacén › Herramientas; la dirección de antes lleva ahí. La foto de
        // una herramienta, solo con sesión y permiso de ver compras.
        Route::middleware(['web', 'auth'])->get('herramientas', fn () => redirect('/almacen/herramientas'.(request()->getQueryString() ? '?'.request()->getQueryString() : '')));
        Route::middleware(['web', 'auth'])->get('almacen/herramientas/fotos/{herramienta}', function (int $herramienta) {
            abort_unless(auth()->user()?->can(ComprasService::PERMISO_VER), 403);
            $ruta = DB::table('herramientas')->where('id', $herramienta)->value('foto_ruta');
            $disco = Storage::disk(Services\HerramientasService::DISCO_FOTOS);
            abort_if($ruta === null || ! $disco->exists($ruta), 404);

            return $disco->response($ruta, null, ['Cache-Control' => 'private, max-age=86400']);
        })->whereNumber('herramienta');

        $permisos = $this->app->make(RegistroPermisos::class);
        $permisos->declarar(ComprasService::PERMISO_VER, 'Ver requerimientos, órdenes y almacén');
        $permisos->declarar(ComprasService::PERMISO_REQUERIR, 'Hacer requerimientos');
        $permisos->declarar(ComprasService::PERMISO_APROBAR, 'Aprobar requerimientos y órdenes');
        $permisos->declarar(ComprasService::PERMISO_APROBAR_GERENCIA, 'Aprobar órdenes de compra grandes (Gerencia)');
        $permisos->declarar(ComprasService::PERMISO_COMPRAR, 'Cotizar, adjudicar, recibir y despachar');
        // Observación 23.6 (MV-205): modificar una orden aprobada (versión nueva) y enviarla al proveedor.
        $permisos->declarar(Services\VersionesOrdenService::PERMISO_MODIFICAR, 'Modificar una orden aprobada (crea su versión siguiente)');
        $permisos->declarar(Services\VersionesOrdenService::PERMISO_ENVIAR, 'Enviar al proveedor la versión aprobada de una orden');
        $permisos->declarar(PreciosService::PERMISO_ACUERDOS, 'Crear y terminar acuerdos de precio con proveedores');

        // Observación 10.2 (MV-109): los números de Abastecer.
        $parametros = $this->app->make(RegistroParametros::class);
        // Observación 16.2.6 (MV-145): quién aprueba una orden según su monto (sin IGV).
        $parametros->declarar(new DefinicionParametro('compras', 'orden_aprueba_jefe_desde', TipoParametro::Decimal, '20000.00', 'Desde este monto (S/, sin IGV), una orden de compra solo la aprueba el jefe de su proyecto (o Gerencia).'));
        $parametros->declarar(new DefinicionParametro('compras', 'orden_aprueba_gerencia_desde', TipoParametro::Decimal, '80000.00', 'Desde este monto (S/, sin IGV), una orden de compra solo la aprueba Gerencia.'));
        $parametros->declarar(new DefinicionParametro('compras', 'alerta_precio_pct', TipoParametro::Decimal, '10.0', 'Cuánto (%) puede alejarse un precio estimado u ofertado del último pagado antes de marcarse en coral.'));
        $parametros->declarar(new DefinicionParametro('compras', 'aviso_entrega_dias', TipoParametro::Entero, 2, 'Días antes de la fecha pactada en que una orden sin recibir pasa a «vence pronto» y avisa en Mien.'));
        $parametros->declarar(new DefinicionParametro('compras', 'reposicion_factor_minimo', TipoParametro::Entero, 2, 'Si un ítem no tiene máximo, la reposición automática lleva el stock a su mínimo por este número.'));
        $parametros->declarar(new DefinicionParametro('compras', 'plazo_habitual_dias', TipoParametro::Entero, 7, 'Plazo de entrega (días) que usa el plan de compras cuando el ítem nunca se compró ni se cotizó.'));
        $parametros->declarar(new DefinicionParametro('compras', 'envios_por_enlace', TipoParametro::Entero, 3, 'Cuántas veces puede enviar (o corregir) su oferta un proveedor con el mismo enlace.'));

        // La ficha del proveedor en Personas y empresas: su calificación y lo comprado.
        $this->app->make(RegistroPestanasFicha::class)->registrar(new PestanaFicha('proveedor', 'Como proveedor', ComprasService::PERMISO_VER, Filament\CalificacionDeFicha::class, 'heroicon-o-star', orden: 30));

        // Mien: entregas atrasadas o por vencer, reposiciones por enviar y acuerdos que vencen en un mes.
        $this->app->make(RegistroPendientesMien::class)->registrar('abastecer', function (User $u): array {
            if (! $u->can(ComprasService::PERMISO_COMPRAR)) {
                return ['cantidad' => 0, 'texto' => ''];
            }

            $a = app(AbastecerService::class);
            $entregas = array_map(fn (array $e): array => ['texto' => "{$e['orden']->codigo} ".($e['entrega']['estado'] === 'atrasada' ? "lleva {$e['entrega']['texto']}" : $e['entrega']['texto']).": {$e['que']} · {$e['orden']->proveedor_nombre}",
                'nota' => $e['entrega']['necesita'] === null ? null : 'la obra lo necesita el '.$e['entrega']['necesita']->format('d/m'), 'url' => Filament\Resources\Ordenes\Pages\VerOrden::getUrl(['record' => $e['orden']->id]),
                'tono' => $e['entrega']['estado'] === 'atrasada' ? 'danger' : 'warning'], $a->entregasEnRiesgo());
            $reposiciones = array_map(fn (array $r): array => ['texto' => "{$r['codigo']}: {$r['descripcion']}", 'nota' => 'revisa y envíalo a aprobación',
                'url' => Filament\Resources\Requerimientos\Pages\VerRequerimiento::getUrl(['record' => $r['id']]), 'tono' => 'warning'], $a->reposicionesEnBorrador());
            $acuerdos = array_map(fn (array $c): array => ['texto' => "Vence el acuerdo de {$c['producto']} con {$c['proveedor']}", 'nota' => 'hasta el '.CarbonImmutable::parse($c['vigente_hasta'])->format('d/m/Y'),
                'url' => Filament\Pages\AcuerdosPrecio::getUrl(), 'tono' => 'info'], array_values(array_filter(app(PreciosService::class)->acuerdos(true), fn (array $c): bool => $c['vence_pronto'])));
            $grupos = array_values(array_filter([['titulo' => 'Entregas', 'items' => $entregas], ['titulo' => 'Reposición automática', 'items' => $reposiciones], ['titulo' => 'Acuerdos de precio', 'items' => $acuerdos]], fn (array $g): bool => $g['items'] !== []));
            $n = count($entregas) + count($reposiciones) + count($acuerdos);

            return ['cantidad' => $n, 'texto' => $n === 1 ? 'pendiente de abastecimiento' : 'pendientes de abastecimiento', 'grupos' => $grupos];
        }, 'Abastecer', 'Compras (erp.compras.comprar)', 'heroicon-o-truck');

        $modulos = $this->app->make(RegistroModulos::class);
        $modulos->registrar(new CajaModulo('requerimientos', 'Requerimientos', '/requerimientos', permiso: ComprasService::PERMISO_VER, area: AreaModulo::Erp,
            icono: 'heroicon-o-clipboard-document-list', descripcion: 'Lo que el proyecto necesita, con su imputación, su aprobación y su cuadro comparativo',
            preguntas: ['¿Qué falta aprobar?', '¿Hay stock o hay que comprar?', '¿Por qué se le compró a ese proveedor?']));
        $modulos->registrar(new CajaModulo('ordenes', 'Órdenes', '/ordenes', permiso: ComprasService::PERMISO_VER, area: AreaModulo::Erp,
            icono: 'heroicon-o-shopping-cart', descripcion: 'Órdenes de compra y de servicio: lo comprometido, lo recibido y lo que falta',
            preguntas: ['¿Qué órdenes faltan recibir?', '¿Qué se aprobó excediendo su partida?', '¿Cuánto le debemos a este proveedor?']));
        // Observación 10.1: la caja Almacén la registra su propio módulo (Erp/Almacen).
        // MV-028 y observación 23.4 (MV-203): las herramientas ya no tienen caja propia; son una pestaña de Almacén.
        // MV-217: el plan de compras ya no tiene caja; se abre desde las sugerencias de Requerimientos y desde la ficha del proyecto.
        $modulos->registrar(new CajaModulo('acuerdos-precio', 'Acuerdos de precio', '/acuerdos-precio', permiso: ComprasService::PERMISO_VER, area: AreaModulo::Erp, icono: 'tq-etiqueta-check',
            descripcion: 'Precios fijos por ítem con un proveedor hasta una fecha; se aplican solos en la orden', preguntas: ['¿Qué acuerdos vencen pronto?', '¿Con quién tenemos precio fijo de cable?']));
    }
}
