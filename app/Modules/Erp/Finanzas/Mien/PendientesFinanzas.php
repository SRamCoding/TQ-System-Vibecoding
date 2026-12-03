<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Mien;

use App\Modules\Erp\Finanzas\Services\FinanzasService;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Nucleo\Mien\AccionMien;
use App\Modules\Nucleo\Mien\RegistroPendientesMien;
use App\Modules\Nucleo\Mien\TipoPendiente;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 14.1 (MV-126): los tipos de pendiente de Finanzas en Mien. Programar un pago y aprobar un gasto de fondo
 * se hacen ahí mismo (AccionMien).
 */
final class PendientesFinanzas
{
    public static function declarar(RegistroPendientesMien $r): void
    {
        $hoy = fn (): CarbonImmutable => CarbonImmutable::parse(Calendario::hoy());
        $pagar = fn (User $u): bool => $u->can(FinanzasService::PERMISO_PAGAR);

        $r->declarar(new TipoPendiente('finanzas.por-programar', 'Finanzas', 'Facturas por programar (vencidas o que vencen esta semana)', 'Tesorería (erp.finanzas.pagar)', 'Programar',
            fn (User $u): array => ! $pagar($u) ? [] : DB::table('comprobantes')->where('clase', 'compra')->where('estado', 'por_programar')->where('vencimiento', '<=', $hoy()->addDays(TesoreriaService::DIAS_SEMANA)->toDateString())
                ->orderBy('vencimiento')->get()->map(function ($c) use ($hoy): array {
                    $d = (int) $hoy()->diffInDays(CarbonImmutable::parse($c->vencimiento), false);

                    return ['id' => "finanzas.programar:{$c->id}", 'que' => ($d < 0 ? 'Programar pago vencido · ' : 'Programar pago · ').TipoPendiente::soles($c->saldo),
                        'detalle' => "Por pagar · {$c->razon_social} · {$c->serie_numero} · ".($d < 0 ? 'venció hace '.(-$d).(-$d === 1 ? ' día' : ' días') : ($d === 0 ? 'vence hoy' : "vence en {$d} días")),
                        'url' => '/por-pagar', 'urgencia' => $d < 0 ? 'urgente' : 'semana', 'desde' => $c->vencimiento, 'grupo' => $d < 0 ? 'Pagos vencidos por programar' : 'Pagos por programar esta semana',
                        'mien' => $c->cruce === 'diferencia' ? null : ['accion' => 'finanzas.programar-pago', 'args' => ['id' => (int) $c->id]]];
                })->all(),
            'heroicon-o-document-arrow-down', 'comprobantes compra por_programar con vencimiento hasta 7 días'));

        $r->declarar(new TipoPendiente('finanzas.programado-semana', 'Finanzas', 'Pagos programados para esta semana', 'Tesorería (erp.finanzas.pagar)', 'Pagar',
            fn (User $u): array => ! $pagar($u) ? [] : DB::table('comprobantes')->where('clase', 'compra')->where('estado', 'programado')->where('pago_programado', '<=', $hoy()->endOfWeek()->toDateString())->orderBy('pago_programado')->get()
                ->map(fn ($c): array => ['id' => "finanzas.pagar:{$c->id}", 'que' => 'Pagar '.TipoPendiente::soles($c->saldo).' a '.Str::limit($c->razon_social, 32),
                    'detalle' => "Por pagar · {$c->serie_numero} · programado el ".CarbonImmutable::parse($c->pago_programado)->format('d/m'), 'url' => '/por-pagar', 'urgencia' => $c->pago_programado <= $hoy()->toDateString() ? 'urgente' : 'semana', 'desde' => $c->pago_programado])->all(),
            'heroicon-o-banknotes', 'comprobantes compra programado con pago hasta el domingo'));

        $r->declarar(new TipoPendiente('finanzas.gasto-por-aprobar', 'Finanzas', 'Gastos de fondos por aprobar', 'Tesorería (erp.finanzas.pagar)', 'Aprobar',
            fn (User $u): array => ! $pagar($u) ? [] : DB::table('fondo_gastos as g')->join('fondos as f', 'f.id', '=', 'g.fondo_id')->where('g.estado', 'por_aprobar')->orderBy('g.fecha')->get(['g.*', 'f.codigo', 'f.responsable'])
                ->map(fn ($g): array => ['id' => "finanzas.gasto:{$g->id}", 'que' => 'Aprobar gasto · '.TipoPendiente::soles($g->monto), 'detalle' => "Fondos · {$g->codigo} de {$g->responsable} · {$g->descripcion}",
                    'url' => '/fondos', 'urgencia' => 'semana', 'desde' => $g->fecha, 'grupo' => 'Gastos de fondos por aprobar', 'mien' => ['accion' => 'finanzas.aprobar-gasto', 'args' => ['id' => (int) $g->id]]])->all(),
            'heroicon-o-wallet', 'fondo_gastos.estado = por_aprobar'));

        $r->declarar(new TipoPendiente('finanzas.fondo-por-rendir', 'Finanzas', 'Fondos abiertos hace más de 15 días', 'Tesorería (erp.finanzas.pagar)', 'Ver',
            fn (User $u): array => ! $pagar($u) ? [] : DB::table('fondos')->where('estado', 'abierto')->where('entregado', '<', $hoy()->subDays(TesoreriaService::DIAS_FONDO)->toDateString())->get()
                ->map(fn ($f): array => ['id' => "finanzas.fondo:{$f->id}", 'que' => "Pedir la rendición de {$f->codigo}", 'detalle' => "Fondos · {$f->responsable} · ".TipoPendiente::soles($f->monto).' · entregado '.TipoPendiente::hace($f->entregado),
                    'url' => '/fondos', 'urgencia' => 'semana', 'desde' => $f->entregado])->all(),
            'heroicon-o-wallet', 'fondos.estado = abierto con más de 15 días'));

        $r->declarar(new TipoPendiente('finanzas.servicio-por-vencer', 'Finanzas', 'Servicios recurrentes por vencer', 'Tesorería (erp.finanzas.pagar)', 'Ver',
            fn (User $u): array => ! $pagar($u) ? [] : DB::table('servicios_vigencia')->whereBetween('hasta', [$hoy()->subDays(7)->toDateString(), $hoy()->addDays(TesoreriaService::DIAS_SERVICIO)->toDateString()])->orderBy('hasta')->get()
                ->map(fn ($s): array => ['id' => "finanzas.servicio:{$s->id}:{$s->hasta}", 'que' => "Renovar {$s->descripcion}", 'detalle' => "Servicios recurrentes · {$s->proveedor} · el contrato vence el ".CarbonImmutable::parse($s->hasta)->format('d/m/Y'),
                    'url' => '/servicios-recurrentes', 'urgencia' => $s->hasta <= $hoy()->addDays(7)->toDateString() ? 'urgente' : 'semana', 'desde' => $s->hasta])->all(),
            'heroicon-o-arrow-path', 'servicios_vigencia.hasta en 30 días'));

        $r->declarar(new TipoPendiente('finanzas.mes-sin-exportar', 'Finanzas', 'Mes sin exportar al contador', 'Quien ve Finanzas (erp.finanzas.ver)', 'Ver',
            function (User $u) use ($hoy): array {
                $mes = $hoy()->startOfMonth()->subMonth();
                if (! $u->can(FinanzasService::PERMISO_VER) || DB::table('exportaciones_contador')->where('mes', $mes->format('Y-m'))->distinct()->count('libro') >= 3) {
                    return [];
                }

                return [['id' => 'finanzas.contador:'.$mes->format('Y-m'), 'que' => 'Exportar '.$mes->locale('es')->isoFormat('MMMM').' al contador', 'detalle' => 'Para el contador · ventas, compras y movimientos del mes',
                    'url' => '/exportar-contador', 'urgencia' => $hoy()->day > 10 ? 'urgente' : 'semana', 'desde' => $hoy()->startOfMonth()->toDateString()]];
            }, 'heroicon-o-arrow-down-tray', 'el mes anterior sin sus tres libros bajados'));

        $r->declarar(new TipoPendiente('finanzas.extracto-por-revisar', 'Finanzas', 'Abonos del banco por identificar', 'Quien factura y cobra (erp.finanzas.facturar)', 'Revisar',
            fn (User $u): array => ! $u->can(FinanzasService::PERMISO_FACTURAR) ? [] : (($n = DB::table('extracto_lineas')->where('estado', 'por_revisar')->count()) === 0 ? [] : [[
                'id' => 'finanzas.extracto:'.$n, 'que' => $n === 1 ? 'Identificar 1 abono del banco' : "Identificar {$n} abonos del banco", 'detalle' => 'Conciliación bancaria · líneas del estado de cuenta por revisar', 'url' => '/conciliacion', 'urgencia' => 'semana']]),
            'heroicon-o-scale', 'extracto_lineas.estado = por_revisar'));

        $r->declarar(new TipoPendiente('finanzas.por-conciliar', 'Finanzas', 'Movimientos por conciliar', 'Tesorería (erp.finanzas.pagar)', 'Ver',
            fn (User $u): array => ! $pagar($u) ? [] : (($n = DB::table('movimientos_caja')->where('conciliado', false)->count()) === 0 ? [] : [[
                'id' => 'finanzas.conciliar:'.$n, 'que' => $n === 1 ? 'Conciliar 1 movimiento' : "Conciliar {$n} movimientos", 'detalle' => 'Caja y bancos · pagos y cobros que falta cruzar con el banco', 'url' => '/caja-bancos', 'urgencia' => 'saber']]),
            'heroicon-o-building-library', 'movimientos_caja.conciliado = false'));

        $r->registrarAccion(new AccionMien('finanzas.programar-pago', 'Programar el pago',
            fn (array $a): array => [DatePicker::make('fecha')->label('Fecha de pago')->required()->format('Y-m-d')->default(CarbonImmutable::parse(Calendario::hoy())->next(CarbonImmutable::FRIDAY)->toDateString()),
                Select::make('cuenta')->label('Cuenta')->options(array_combine(FinanzasService::CUENTAS, FinanzasService::CUENTAS))->default(FinanzasService::CUENTAS[0])->required()],
            fn (array $a, array $d) => app(TesoreriaService::class)->programar((int) $a['id'], CarbonImmutable::parse($d['fecha']), $d['cuenta']), 'Pago programado.', FinanzasService::PERMISO_PAGAR));
        $r->registrarAccion(new AccionMien('finanzas.aprobar-gasto', 'Aprobar el gasto', fn (array $a): array => [],
            fn (array $a, array $d) => app(FinanzasService::class)->aprobarGasto((int) $a['id']), 'Gasto aprobado: es costo de su partida.', FinanzasService::PERMISO_PAGAR));
    }
}
