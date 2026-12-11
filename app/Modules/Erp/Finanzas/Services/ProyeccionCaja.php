<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 17.2 (MV-154): la caja como una curva, mes a mes, con una sola proyección para toda la app (la portada
 * Techquk, Caja y bancos, la regla del colchón y Mien).
 *
 * - **Real:** el saldo al cierre de cada mes pasado se cuenta hacia atrás desde el saldo de hoy en los bancos (hoy menos
 *   lo que entró y salió después de ese cierre), así que siempre cuadra con los movimientos.
 * - **Proyectado:** desde el saldo de hoy, mes a mes: las facturas por cobrar y por pagar (lo vencido cae en este mes),
 *   lo que todavía no tiene factura («proyectado»): las valorizaciones que faltan de cada contrato vigente (lo que falta
 *   valorizar repartido por igual hasta su fin) cobradas con el plazo habitual de su entidad (o 30 días), las
 *   valorizaciones aprobadas por facturar, las órdenes de compra recibidas o aprobadas sin factura (30 días después de su
 *   entrega) y, en los meses que vienen, los servicios recurrentes y la planilla.
 * - **Esperado:** al empezar cada mes se guarda una foto de la proyección (`caja_proyecciones`); lo esperado de un mes es
 *   lo que decía la foto de ese mes.
 */
final class ProyeccionCaja
{
    public const int MESES_ADELANTE = 12;

    public const int MESES_ATRAS = 12;

    public const int DIAS_PAGO_POR_DEFECTO = 30;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $cache = null;

    public static function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    public function colchon(): string
    {
        return bcadd((string) app(ParametrosService::class)->decimal('finanzas.colchon_caja'), '0', 2);
    }

    /** Lo que hay hoy en todas las cuentas. */
    public function banco(): string
    {
        $q = DB::table('movimientos_caja')->where('fecha', '<=', self::hoy()->toDateString());

        return bcsub((string) ((clone $q)->where('tipo', 'ingreso')->sum('monto') ?: '0'), (string) ((clone $q)->where('tipo', 'egreso')->sum('monto') ?: '0'), 2);
    }

    /**
     * La línea de tiempo completa: desde el primer mes con datos (la primera foto guardada, o 12 meses atrás) hasta 12
     * meses adelante. Cada mes: mes (Y-m), corto («dic»), anio, tipo (pasado | actual | futuro), real (cierre, en los
     * pasados), hoy (en el actual), proyectado (cierre proyectado, en el actual y los que vienen), esperado (de la foto),
     * entra, sale, inicio (al empezar el mes) y bajo (si el saldo del mes queda bajo el colchón).
     *
     * @return list<array<string, mixed>>
     */
    public function serie(): array
    {
        $hoy = self::hoy();
        $actual = $hoy->format('Y-m');
        $primeraFoto = DB::table('caja_proyecciones')->min('foto');
        $desde = $primeraFoto !== null ? CarbonImmutable::parse($primeraFoto.'-01') : $hoy->startOfMonth()->subMonths(self::MESES_ATRAS);
        $desde = $desde->max($hoy->startOfMonth()->subMonths(24));
        $banco = $this->banco();
        $colchon = (float) $this->colchon();
        $esperados = $this->esperados();
        $proy = $this->proyeccion();
        $netoDespues = function (CarbonImmutable $fin): string {
            $q = DB::table('movimientos_caja')->where('fecha', '>', $fin->toDateString())->where('fecha', '<=', self::hoy()->toDateString());

            return bcsub((string) ((clone $q)->where('tipo', 'ingreso')->sum('monto') ?: '0'), (string) ((clone $q)->where('tipo', 'egreso')->sum('monto') ?: '0'), 2);
        };
        $serie = [];
        $saldo = null;
        for ($m = $desde; $m->format('Y-m') <= $hoy->startOfMonth()->addMonths(self::MESES_ADELANTE)->format('Y-m'); $m = $m->addMonth()) {
            $clave = $m->format('Y-m');
            $tipo = $clave < $actual ? 'pasado' : ($clave === $actual ? 'actual' : 'futuro');
            $fila = ['mes' => $clave, 'corto' => mb_substr(mb_strtolower($m->locale('es')->isoFormat('MMM')), 0, 3), 'nombre' => $m->locale('es')->isoFormat('MMMM'), 'anio' => (int) $m->year, 'tipo' => $tipo,
                'real' => null, 'hoy' => null, 'proyectado' => null, 'esperado' => $esperados[$clave] ?? null];
            if ($tipo === 'pasado') {
                $cierre = bcsub($banco, $netoDespues($m->endOfMonth()), 2);
                $mov = $this->movimientos($m);
                $fila += ['entra' => $mov['entra'], 'sale' => $mov['sale'], 'inicio' => bcadd(bcsub($cierre, $mov['entra'], 2), $mov['sale'], 2)];
                $fila['real'] = $cierre;
                $saldo = $cierre;
            } else {
                $p = $proy[$clave];
                $inicio = $tipo === 'actual' ? bcsub($banco, bcsub($p['entra_real'], $p['sale_real'], 2), 2) : (string) $saldo;
                $saldo = bcsub(bcadd($inicio, $p['entra'], 2), $p['sale'], 2);
                $fila += ['entra' => $p['entra'], 'sale' => $p['sale'], 'inicio' => $inicio];
                $fila['proyectado'] = $saldo;
                if ($tipo === 'actual') {
                    $fila['hoy'] = $banco;
                }
            }
            $valor = (float) ($fila['real'] ?? $fila['proyectado']);
            $fila['bajo'] = $valor < $colchon;
            $serie[] = $fila;
        }

        return $serie;
    }

    /** @return array{entra: string, sale: string} lo que entró y salió de verdad en un mes */
    private function movimientos(CarbonImmutable $m): array
    {
        $q = DB::table('movimientos_caja')->whereBetween('fecha', [$m->startOfMonth()->toDateString(), $m->endOfMonth()->toDateString()]);

        return ['entra' => bcadd((string) ((clone $q)->where('tipo', 'ingreso')->sum('monto') ?: '0'), '0', 2), 'sale' => bcadd((string) ((clone $q)->where('tipo', 'egreso')->sum('monto') ?: '0'), '0', 2)];
    }

    /** @return array<string, string> mes => saldo esperado (de la foto tomada al empezar ese mes; para los que vienen, la última) */
    public function esperados(): array
    {
        $fotos = DB::table('caja_proyecciones')->orderBy('foto')->get(['foto', 'mes', 'saldo']);
        $ultima = $fotos->max('foto');
        $r = [];
        foreach ($fotos as $f) {
            if ($f->foto === $f->mes || ($f->foto === $ultima && $f->mes > $ultima)) {
                $r[$f->mes] = (string) $f->saldo;
            }
        }

        return $r;
    }

    /**
     * La proyección del mes actual y los que vienen: entra y sale de cada mes (con lo real ya pasado del mes actual) y
     * sus renglones.
     *
     * @return array<string, array{entra: string, sale: string, entra_real: string, sale_real: string, filas: list<array<string, mixed>>}>
     */
    public function proyeccion(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $hoy = self::hoy();
        $actual = $hoy->format('Y-m');
        $ultimo = $hoy->startOfMonth()->addMonths(self::MESES_ADELANTE)->format('Y-m');
        $meses = [];
        for ($m = $hoy->startOfMonth(); $m->format('Y-m') <= $ultimo; $m = $m->addMonth()) {
            $meses[$m->format('Y-m')] = [];
        }
        $poner = function (string $mes, string $lado, array $fila) use (&$meses, $actual, $ultimo): void {
            $mes = max($mes, $actual);
            if ($mes <= $ultimo) {
                $meses[$mes][] = [...$fila, 'lado' => $lado];
            }
        };
        // Lo real del mes actual (ya está en el saldo de hoy).
        foreach (DB::table('movimientos_caja')->whereBetween('fecha', [$hoy->startOfMonth()->toDateString(), $hoy->toDateString()])->orderBy('fecha')->get() as $mv) {
            $poner($actual, $mv->tipo === 'ingreso' ? 'entra' : 'sale', ['quien' => (string) $mv->cuenta, 'que' => (string) $mv->concepto, 'fecha' => CarbonImmutable::parse($mv->fecha)->format('d/m'), 'monto' => (string) $mv->monto, 'proyectado' => false, 'real' => true, 'tipo' => 'Ya en el banco']);
        }
        // Facturas por cobrar y por pagar (lo vencido, en este mes).
        foreach (DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->get() as $c) {
            $poner(substr((string) $c->vencimiento, 0, 7), 'entra', ['quien' => (string) $c->razon_social, 'que' => 'Factura '.$c->serie_numero, 'fecha' => CarbonImmutable::parse($c->vencimiento)->format('d/m/Y'), 'monto' => (string) $c->saldo, 'proyectado' => false, 'tipo' => 'Facturas por cobrar', 'url' => '/cobranzas']);
        }
        foreach (DB::table('comprobantes')->where('clase', 'compra')->whereIn('estado', ['por_programar', 'programado'])->get() as $c) {
            $f = $c->pago_programado ?? $c->vencimiento;
            $poner(substr((string) $f, 0, 7), 'sale', ['quien' => (string) $c->razon_social, 'que' => 'Factura '.$c->serie_numero.($c->estado === 'programado' ? ' · programada' : ''), 'fecha' => CarbonImmutable::parse($f)->format('d/m/Y'), 'monto' => (string) $c->saldo, 'proyectado' => false, 'tipo' => 'Facturas por pagar', 'url' => '/por-pagar']);
        }
        // Lo que se espera cobrar sin factura todavía: valorizaciones aprobadas por facturar y las que faltan.
        $cs = app(ContratosService::class);
        $cobranza = app(CobranzaService::class);
        foreach (Contrato::query()->where('estado', 'vigente')->get() as $c) {
            $ruc = (string) DB::table('parties')->where('id', $c->cliente_party_id)->value('numero_documento');
            $entidad = (string) (DB::table('parties')->where('id', $c->cliente_party_id)->value(DB::raw('coalesce(nombre_comercial, razon_social)')) ?? $c->codigo);
            $dias = $cobranza->diasPromedio($ruc !== '' ? $ruc : null) ?? self::DIAS_PAGO_POR_DEFECTO;
            $igv = bcadd('1', bcdiv((string) $c->igv_pct, '100', 6), 6);
            // Lo valorizado (aprobado o facturado) que todavía no tiene factura de venta: se cobra a su plazo habitual.
            $valorizadoNeto = (string) (DB::table('valorizaciones')->where('contrato_id', $c->id)->whereIn('estado', ['aprobada', 'facturada'])->sum('neto') ?: '0');
            $facturadoVenta = (string) (DB::table('comprobantes')->where('clase', 'venta')->where('estado', '!=', 'anulado')->where(fn ($q) => $q->where('contrato_id', $c->id)->orWhere(fn ($w) => $w->whereNull('contrato_id')->where('proyecto_id', $c->proyecto_id)))->sum('total') ?: '0');
            $porFacturar = bcsub($valorizadoNeto, $facturadoVenta, 2);
            if (bccomp($porFacturar, '1', 2) > 0) {
                $ultimaAprobada = (string) (DB::table('valorizaciones')->where('contrato_id', $c->id)->where('estado', 'aprobada')->max('periodo') ?? $actual);
                $cobro = CarbonImmutable::parse($ultimaAprobada.'-01')->endOfMonth()->addDays($dias);
                $poner($cobro->format('Y-m'), 'entra', ['quien' => $entidad, 'que' => "Valorizaciones aprobadas de {$c->codigo} por facturar (se cobran a {$dias} días)", 'fecha' => $cobro->format('d/m/Y'), 'monto' => $porFacturar, 'proyectado' => true, 'tipo' => 'Valorizaciones por cobrar', 'url' => "/contratos/{$c->id}"]);
            }
            $sinIgv = bcdiv($cs->montoVigente($c), $igv, 2);
            $hecho = bcadd((string) (DB::table('valorizaciones')->where('contrato_id', $c->id)->sum('avance') ?: '0'), '0', 2);
            $falta = bcsub($sinIgv, $hecho, 2);
            if (bccomp($falta, '1', 2) <= 0) {
                continue;
            }
            $ya = DB::table('valorizaciones')->where('contrato_id', $c->id)->max('periodo');
            $primero = $ya !== null && $ya >= $actual ? $hoy->startOfMonth()->addMonth() : $hoy->startOfMonth();
            $fin = CarbonImmutable::parse((string) $c->fecha_inicio)->addDays((int) $c->plazo_dias)->startOfMonth()->max($primero);
            $n = $primero->diffInMonths($fin) + 1;
            $cuota = bcmul(bcdiv($falta, (string) (int) $n, 2), $igv, 2);
            for ($k = 0; $k < $n; $k++) {
                $periodo = $primero->addMonths($k);
                $cobro = $periodo->endOfMonth()->addDays($dias);
                $poner($cobro->format('Y-m'), 'entra', ['quien' => $entidad, 'que' => "Valorización de {$c->codigo} de ".$periodo->locale('es')->isoFormat('MMMM YYYY')." (lo que falta, repartido hasta su fin; se cobra a {$dias} días)", 'fecha' => $cobro->format('d/m/Y'), 'monto' => $cuota, 'proyectado' => true, 'tipo' => 'Valorizaciones por cobrar', 'url' => "/contratos/{$c->id}"]);
            }
        }
        // Órdenes de compra recibidas o aprobadas sin factura (de los últimos 120 días): se pagan 30 días después de su entrega.
        foreach (DB::table('ordenes')->whereIn('estado', ['aprobada', 'recibida_parcial', 'recibida'])->where('fecha', '>=', $hoy->subDays(120)->toDateString())->get() as $o) {
            $total = bcmul((string) (DB::table('orden_lineas')->where('orden_id', $o->id)->sum('subtotal') ?: '0'), '1.18', 2);
            $facturado = (string) (DB::table('comprobantes')->where('orden_id', $o->id)->where('clase', 'compra')->where('estado', '!=', 'anulado')->sum('total') ?: '0');
            $pend = bcsub($total, $facturado, 2);
            if (bccomp($pend, '1', 2) > 0) {
                $pago = CarbonImmutable::parse((string) ($o->entrega_pactada ?? $o->fecha))->max($hoy)->addDays(self::DIAS_PAGO_POR_DEFECTO);
                $poner($pago->format('Y-m'), 'sale', ['quien' => (string) $o->proveedor_nombre, 'que' => "Orden {$o->codigo} sin factura todavía", 'fecha' => $pago->format('d/m/Y'), 'monto' => $pend, 'proyectado' => true, 'tipo' => 'Órdenes sin factura', 'url' => '/ordenes']);
            }
        }
        // En los meses que vienen: servicios recurrentes y la planilla.
        $planilla = bcadd((string) (DB::table('planilla_lineas')->where('planilla_id', DB::table('planillas')->orderByDesc('periodo')->value('id'))->sum('costo_empresa') ?: '0'), '0', 2);
        foreach (array_keys($meses) as $clave) {
            if ($clave === $actual) {
                continue;
            }
            $mes = CarbonImmutable::parse($clave.'-01');
            foreach (DB::table('servicios_vigencia')->where('desde', '<=', $mes->endOfMonth()->toDateString())->where('hasta', '>=', $mes->toDateString())->get() as $sv) {
                if ($sv->periodicidad === 'mensual' || ($sv->periodicidad === 'anual' && CarbonImmutable::parse($sv->desde)->month === $mes->month)) {
                    $poner($clave, 'sale', ['quien' => (string) ($sv->proveedor ?? 'Servicio'), 'que' => 'Servicio: '.($sv->descripcion ?? $sv->tipo ?? ''), 'fecha' => $mes->format('m/Y'), 'monto' => bcadd((string) $sv->monto_periodo, '0', 2), 'proyectado' => true, 'tipo' => 'Servicios', 'url' => '/servicios-recurrentes']);
                }
            }
            if (bccomp($planilla, '0', 2) > 0) {
                $poner($clave, 'sale', ['quien' => 'Planilla', 'que' => 'Costo empresa de la última planilla', 'fecha' => $mes->format('m/Y'), 'monto' => $planilla, 'proyectado' => true, 'tipo' => 'Planilla', 'url' => '/remuneraciones']);
            }
        }
        $r = [];
        foreach ($meses as $clave => $filas) {
            usort($filas, fn (array $a, array $b): int => (float) $b['monto'] <=> (float) $a['monto']);
            $suma = fn (string $lado, ?bool $real = null): string => array_reduce(array_filter($filas, fn (array $f): bool => $f['lado'] === $lado && ($real === null || (! empty($f['real'])) === $real)), fn (string $a, array $f): string => bcadd($a, $f['monto'], 2), '0');
            $r[$clave] = ['entra' => $suma('entra'), 'sale' => $suma('sale'), 'entra_real' => $suma('entra', true), 'sale_real' => $suma('sale', true), 'filas' => $filas];
        }

        return $this->cache = $r;
    }

    /**
     * Qué entra y qué sale en un mes: en los pasados, los movimientos reales; en el actual y los que vienen, la proyección.
     *
     * @return list<array<string, mixed>>
     */
    public function filasDelMes(string $mes): array
    {
        if ($mes >= self::hoy()->format('Y-m')) {
            return $this->proyeccion()[$mes]['filas'] ?? [];
        }
        $m = CarbonImmutable::parse($mes.'-01');

        return DB::table('movimientos_caja')->whereBetween('fecha', [$m->toDateString(), $m->endOfMonth()->toDateString()])->orderByDesc('monto')->get()
            ->map(fn ($mv): array => ['lado' => $mv->tipo === 'ingreso' ? 'entra' : 'sale', 'quien' => (string) $mv->cuenta, 'que' => (string) $mv->concepto, 'fecha' => CarbonImmutable::parse($mv->fecha)->format('d/m'), 'monto' => (string) $mv->monto, 'proyectado' => false, 'tipo' => $mv->tipo === 'ingreso' ? 'Cobros' : 'Pagos', 'url' => '/caja-bancos'])->all();
    }

    /**
     * Lo que dibuja la curva (portada Techquk y Caja y bancos): cada mes con su saldo, lo esperado, la diferencia, entra y
     * sale, su frase; el colchón, el saldo de hoy, el mes actual y la frase de alerta si algún mes que viene queda corto.
     *
     * @return array<string, mixed>
     */
    public function curva(): array
    {
        $serie = $this->serie();
        $colchon = (float) $this->colchon();
        $hoy = self::hoy();
        $c = fn ($v): string => Desglose::corto((float) $v);
        $meses = [];
        foreach ($serie as $m) {
            $saldo = (float) ($m['real'] ?? $m['proyectado']);
            $esp = $m['esperado'] === null ? null : (float) $m['esperado'];
            $dif = $esp === null ? null : $saldo - $esp;
            $comoSeEsperaba = $dif === null ? '' : (abs($dif) < 500 ? ', lo que se esperaba' : ', '.$c($dif).' '.($dif > 0 ? 'más' : 'menos').' de lo que se esperaba');
            $colchonTxt = $saldo < $colchon && $m['tipo'] !== 'pasado' ? '; '.($saldo < 0 ? 'te faltarían '.$c(-$saldo) : $c($colchon - $saldo).' menos que el colchón') : '';
            $frase = match ($m['tipo']) {
                'pasado' => "En {$m['nombre']} terminaste con {$c($saldo)}{$comoSeEsperaba}.",
                'actual' => "Hoy tienes {$c($m['hoy'])}. Si todo sigue como va, al cierre de {$m['nombre']} tendrías {$c($saldo)}{$comoSeEsperaba}{$colchonTxt}.",
                default => "Si todo sigue como va, en {$m['nombre']} tendrías ".($saldo < 0 ? 'un faltante de '.$c(-$saldo) : $c($saldo))."{$comoSeEsperaba}{$colchonTxt}.",
            };
            $meses[] = [...$m, 'saldo' => $saldo, 'esp' => $esp, 'dif' => $dif, 'frase' => $frase, 'entraN' => (float) $m['entra'], 'saleN' => (float) $m['sale'], 'hoyN' => $m['hoy'] === null ? null : (float) $m['hoy']];
        }
        $iHoy = (int) array_search('actual', array_column($meses, 'tipo'), true);
        $corto = collect($meses)->first(fn (array $m): bool => $m['tipo'] !== 'pasado' && $m['bajo']);
        $alerta = null;
        if ($corto !== null) {
            $tendra = (float) $corto['inicio'] + (float) $corto['entra'];
            $alerta = $corto['saldo'] < 0
                ? "En {$corto['nombre']} te faltan {$c(-$corto['saldo'])}: tienes que pagar {$c($corto['sale'])} y vas a tener {$c($tendra)}. Para no bajar del colchón, consigue {$c($colchon - $corto['saldo'])} antes."
                : "En {$corto['nombre']} te quedarías con {$c($corto['saldo'])}, {$c($colchon - $corto['saldo'])} menos que el colchón.";
        }

        return ['meses' => $meses, 'colchon' => $colchon, 'banco' => (float) $this->banco(), 'iHoy' => $iHoy, 'diaFraccion' => round($hoy->day / $hoy->daysInMonth, 3), 'alerta' => $alerta,
            'alertaMes' => $corto['mes'] ?? null, 'alertaNegativa' => $corto !== null && $corto['saldo'] < 0];
    }

    /** La nube «De dónde sale» de un mes (MV-153, boleta): al empezar, lo que entra y lo que sale por grupo, y lo que queda. */
    public function desgloseMes(string $mes): ?array
    {
        $curva = $this->curva();
        $m = collect($curva['meses'])->firstWhere('mes', $mes);
        if ($m === null) {
            return null;
        }
        $filas = $this->filasDelMes($mes);
        $grupos = [];
        foreach ($filas as $f) {
            $k = $f['lado'].'|'.$f['tipo'];
            $grupos[$k] ??= ['lado' => $f['lado'], 'tipo' => $f['tipo'], 'monto' => '0', 'n' => 0, 'proyectado' => false, 'url' => $f['url'] ?? null];
            $grupos[$k]['monto'] = bcadd($grupos[$k]['monto'], (string) $f['monto'], 2);
            $grupos[$k]['n']++;
            $grupos[$k]['proyectado'] = $grupos[$k]['proyectado'] || $f['proyectado'];
        }
        uasort($grupos, fn (array $a, array $b): int => [$a['lado'] === 'entra' ? 0 : 1, -(float) $a['monto']] <=> [$b['lado'] === 'entra' ? 0 : 1, -(float) $b['monto']]);
        $lineas = [['nombre' => $m['tipo'] === 'actual' ? 'Al empezar el mes (cierre de '.CarbonImmutable::parse($mes.'-01')->subMonth()->locale('es')->isoFormat('MMMM').')' : 'Al empezar el mes', 'monto' => $m['inicio'], 'origen' => 'lo que quedó en bancos y caja el mes anterior', 'url' => '/caja-bancos']];
        foreach ($grupos as $g) {
            $lineas[] = ['nombre' => $g['tipo'], 'monto' => $g['monto'], 'signo' => $g['lado'] === 'entra' ? '+' : '−', 'origen' => $g['n'].($g['n'] === 1 ? ' renglón' : ' renglones').' · abajo, uno por uno', 'url' => $g['url'], 'proyectado' => $g['proyectado']];
        }
        $saldo = (float) $m['saldo'];
        $titulo = match ($m['tipo']) {
            'pasado' => 'Lo que pasó', 'actual' => 'Este mes · hasta hoy y lo que falta', default => 'Lo que viene · si todo sigue como va'
        };
        $n = fn ($v): string => Desglose::n($v, 0);
        $d = Desglose::de('La caja de '.$m['nombre'].' '.$m['anio'], ($saldo < 0 ? '− ' : '').Desglose::corto($saldo))
            ->boleta($titulo, $lineas, $saldo < 0 ? 'Te faltan '.Desglose::corto(-$saldo) : ($m['tipo'] === 'pasado' ? 'Terminaste con S/ '.$n($saldo) : 'Te quedan S/ '.$n($saldo)),
                $m['esp'] === null ? null : 'Se esperaba S/ '.$n($m['esp']).' · diferencia '.($m['dif'] >= 0 ? '+' : '−').' S/ '.$n(abs($m['dif'])))
            ->porque($m['tipo'] !== 'pasado' && $curva['alertaMes'] === $mes ? (string) $curva['alerta'] : $m['frase'],
                Desglose::quePesaMas(collect($grupos)->filter(fn ($g) => $g['lado'] === 'sale')->mapWithKeys(fn ($g) => [mb_strtolower($g['tipo']) => (float) $g['monto']])->all(), 'de lo que sale'))
            ->filas(['Entra o sale', 'Fecha', 'Monto'], array_map(fn (array $f): array => ['celdas' => [($f['lado'] === 'entra' ? 'Entra · ' : 'Sale · ').$f['quien'].' — '.$f['que'], $f['fecha'], ($f['lado'] === 'entra' ? '+ ' : '− ').$n($f['monto'])],
                'url' => $f['url'] ?? null, 'proyectado' => $f['proyectado'], 'tono' => $f['lado'] === 'sale' && (float) $f['monto'] > 100000 ? 'ambar' : ''], $filas))
            ->alcance('Con IGV, como entra y sale del banco', 'colchón S/ '.$n($curva['colchon']).' (regla del negocio)', '«proyectado»: todavía no tiene factura', 'lo esperado: la foto del '.($m['tipo'] === 'futuro' ? '1 de este mes' : '1 de ese mes'));

        return $d->arreglo();
    }

    /** Guarda la foto de la proyección de este mes (o la reemplaza): el «esperado» de los meses que vienen. */
    public function guardarFoto(?string $foto = null): int
    {
        $foto ??= self::hoy()->format('Y-m');
        $serie = array_filter($this->serie(), fn (array $m): bool => $m['mes'] >= $foto && $m['proyectado'] !== null);
        DB::table('caja_proyecciones')->where('foto', $foto)->delete();
        foreach ($serie as $m) {
            DB::table('caja_proyecciones')->insert(['foto' => $foto, 'mes' => $m['mes'], 'entra' => $m['entra'], 'sale' => $m['sale'], 'saldo' => $m['proyectado'], 'created_at' => now()]);
        }

        return count($serie);
    }
}
