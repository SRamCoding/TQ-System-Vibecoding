<?php

declare(strict_types=1);

namespace App\Modules\Erp\Tableros\Services;

use App\Modules\Crm\Oportunidades\Enums\EtapaAbierta;
use App\Modules\Crm\Oportunidades\Services\PortadaOportunidades;
use App\Modules\Erp\Compras\Services\ComprasService;
use App\Modules\Erp\Contratos\Models\Contrato;
use App\Modules\Erp\Contratos\Services\ContratosService;
use App\Modules\Erp\Finanzas\Services\MargenDelProyecto;
use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use App\Modules\Erp\Presupuestos\Services\DineroDelProyecto;
use App\Modules\Erp\Presupuestos\Services\PresupuestoEmpresaService;
use App\Modules\Erp\Valorizaciones\Services\SubcontratosService;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 14.1 (MV-126): «Cómo va lo tuyo» y «A vigilar» de Mien. Cuatro cifras por rol (Jefatura, Almacén,
 * Tesorería, Comercial, Gerencia), cada una con su tendencia o su nota y su panel «De dónde sale»: la fórmula en
 * palabras, la cuenta con los números de hoy y las filas que la forman, cada una con su enlace.
 *
 * Una cifra: {clave, titulo, valor, nota, tono (''|verde|ambar|coral), serie (?list<float>), panel: {titulo, sub,
 * formula, cuenta, cuenta2?, cab: list<string>, filas: list<{celdas: list<string>, url: ?string, tono?: string}>,
 * pie?: list<string>}}.
 */
final readonly class CifrasMien
{
    /** Cuántas semanas atrás dibuja la tendencia. */
    public const int SEMANAS = 6;

    private static function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy());
    }

    private static function s(mixed $m): string
    {
        $v = (float) $m;

        return ($v < 0 ? '− ' : '').'S/ '.number_format(abs($v), 2);
    }

    private static function pct(mixed $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 1), '0'), '.').' %';
    }

    /** @return list<CarbonImmutable> el fin de cada una de las últimas semanas, la última es hoy */
    private static function semanas(): array
    {
        return array_map(fn (int $i): CarbonImmutable => self::hoy()->subWeeks(self::SEMANAS - 1 - $i), range(0, self::SEMANAS - 1));
    }

    /** @return array<string, string> los roles de la persona: clave => nombre */
    public function roles(User $u): array
    {
        return collect(TablerosService::ROLES)->filter(fn (array $r): bool => $u->can($r[1]))->map(fn (array $r): string => ['jefatura' => 'Jefatura', 'almacen' => 'Almacén', 'tesoreria' => 'Tesorería', 'comercial' => 'Comercial', 'gerencia' => 'Gerencia'][array_search($r, TablerosService::ROLES, true)] ?? $r[0])->all();
    }

    /** @return list<array<string, mixed>> */
    public function cifras(User $u, string $rol): array
    {
        return match ($rol) {
            'almacen' => $this->almacen(), 'tesoreria' => $this->tesoreria(), 'comercial' => $this->comercial(), 'gerencia' => $this->gerencia(), default => $this->jefatura($u),
        };
    }

    /** Los proyectos en ejecución de quien es su jefe; si no es jefe de ninguno, todos (lo mira como gerencia). */
    private function proyectosDe(User $u): Collection
    {
        $q = fn () => DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('e.codigo', 'en_ejecucion')->orderBy('p.codigo');
        $suyos = $q()->where('p.jefe_proyecto_user_id', $u->id)->get(['p.*']);

        return $suyos->isNotEmpty() ? $suyos : $q()->get(['p.*']);
    }

    /** @return list<array<string, mixed>> */
    private function jefatura(User $u): array
    {
        $hoy = self::hoy();
        $ct = app(ContratosService::class);
        $proyectos = $this->proyectosDe($u);
        $ids = $proyectos->pluck('id')->all();
        $contratos = Contrato::query()->whereIn('proyecto_id', $ids)->where('estado', 'vigente')->get();

        // 1. En ejecución
        $nuevos = $proyectos->filter(fn ($p): bool => ($p->updated_at ?? '') >= $hoy->subDays(7)->toDateString())->count();
        $ejec = ['clave' => 'ejec', 'titulo' => 'En ejecución', 'valor' => (string) $proyectos->count(), 'nota' => $nuevos > 0 ? "+{$nuevos} esta semana" : 'sin cambios esta semana', 'tono' => '',
            'serie' => array_map(fn (CarbonImmutable $f): float => (float) $contratos->filter(fn (Contrato $c): bool => $c->fecha_inicio->lte($f))->count(), self::semanas()),
            'panel' => ['titulo' => 'En ejecución', 'sub' => 'Jefatura · tus proyectos', 'formula' => 'Tus proyectos en estado «en ejecución» hoy (si no eres jefe de ninguno, todos los de la empresa).',
                'cuenta' => '<em>'.$proyectos->count().'</em> '.($proyectos->count() === 1 ? 'proyecto' : 'proyectos'), 'cab' => ['Proyecto', 'Cliente', 'Inicio del contrato'],
                'filas' => $proyectos->map(function ($p) use ($contratos): array {
                    $c = $contratos->firstWhere('proyecto_id', $p->id);

                    return ['celdas' => ["{$p->codigo} · ".Str::limit((string) $p->nombre, 38), (string) (DB::table('parties')->where('id', $c?->cliente_party_id)->value('razon_social') ?? '—'), $c?->fecha_inicio?->format('d/m/Y') ?? '—'], 'url' => "/proyectos/{$p->id}"];
                })->values()->all()]];

        // 2. Avance valorizado ponderado por monto, al lado del plazo transcurrido ponderado igual
        $filas = [];
        $base = '0';
        $valorizado = '0';
        $plazoPond = '0';
        foreach ($contratos as $c) {
            $sinIgv = bcdiv($ct->montoVigente($c), bcadd('1', bcdiv((string) $c->igv_pct, '100', 6), 6), 2);
            $val = $ct->valorizado($c);
            $av = bccomp($sinIgv, '0', 2) > 0 ? bcmul(bcdiv($val, $sinIgv, 6), '100', 1) : '0';
            $tiempo = $ct->tiempoPct($c);
            $base = bcadd($base, $sinIgv, 2);
            $valorizado = bcadd($valorizado, $val, 2);
            $plazoPond = bcadd($plazoPond, bcmul($tiempo, $sinIgv, 4), 4);
            $p = $proyectos->firstWhere('id', $c->proyecto_id);
            $filas[] = ['celdas' => [($p->codigo ?? $c->codigo).' · '.Str::limit((string) ($p->nombre ?? $c->objeto), 30), self::s($sinIgv), self::s($val), self::pct($av), self::pct($tiempo)],
                'url' => "/contratos/{$c->id}", 'tono' => self::tonoAvance((float) $av, (float) $tiempo)];
        }
        $avance = bccomp($base, '0', 2) > 0 ? bcmul(bcdiv($valorizado, $base, 6), '100', 1) : '0';
        $plazo = bccomp($base, '0', 2) > 0 ? bcdiv($plazoPond, $base, 1) : '0';
        $tono = self::tonoAvance((float) $avance, (float) $plazo);
        $diferencia = (float) $avance - (float) $plazo;
        $serieAvance = array_map(function (CarbonImmutable $f) use ($contratos, $base): float {
            $v = DB::table('valorizaciones')->whereIn('contrato_id', $contratos->pluck('id'))->whereIn('estado', ['aprobada', 'facturada'])->where('aprobada_at', '<=', $f->endOfDay())->sum('avance');

            return bccomp($base, '0', 2) > 0 ? round((float) $v / (float) $base * 100, 1) : 0.0;
        }, self::semanas());
        $avanceC = ['clave' => 'avance', 'titulo' => 'Avance valorizado', 'valor' => self::pct($avance), 'tono' => $tono,
            'nota' => $diferencia >= 0 ? self::pct($plazo).' del plazo · va '.self::pct($diferencia).' adelante' : number_format(-$diferencia, 0).' puntos detrás del plazo', 'serie' => $serieAvance,
            'panel' => ['titulo' => 'Avance valorizado', 'sub' => 'Jefatura · contratos vigentes de tus proyectos en ejecución',
                'formula' => 'Lo valorizado (aprobado o facturado) de tus contratos vigentes entre la suma de sus montos vigentes sin IGV: pesa más el contrato más grande. A su lado, el plazo transcurrido pesado igual. Verde si el avance va por delante del plazo; ámbar si va detrás.',
                'cuenta' => 'Valorizado <em>'.self::s($valorizado).'</em> ÷ montos sin IGV <em>'.self::s($base).'</em> <span style="white-space: nowrap">= <em>'.self::pct($avance).'</em></span>',
                'cuenta2' => 'Plazo transcurrido ponderado: <em>'.self::pct($plazo).'</em>', 'cab' => ['Contrato', 'Monto sin IGV', 'Valorizado', 'Avance', 'Plazo'], 'filas' => $filas,
                'pie' => ['Total ponderado', self::s($base), self::s($valorizado), self::pct($avance), self::pct($plazo)]]];

        // 3. Partidas excedidas: lo comprometido pasa lo presupuestado
        $excedidas = [];
        $exceso = '0';
        foreach ($proyectos as $p) {
            foreach (app(DineroDelProyecto::class)->de((int) $p->id)['partidas'] ?? [] as $pt) {
                if (bccomp($pt['saldo']->presupuestado, '0', 2) > 0 && bccomp($pt['saldo']->comprometido, $pt['saldo']->presupuestado, 2) > 0) {
                    $e = bcsub($pt['saldo']->comprometido, $pt['saldo']->presupuestado, 2);
                    $exceso = bcadd($exceso, $e, 2);
                    $excedidas[] = ['celdas' => ["{$pt['codigo']} {$pt['nombre']} · {$p->codigo}", self::s($pt['saldo']->presupuestado), self::s($pt['saldo']->comprometido), self::s($e)], 'url' => "/proyectos/{$p->id}?pestana=partidas-de-control::tab", 'tono' => 'coral',
                        'pct' => round((float) $pt['saldo']->comprometido / (float) $pt['saldo']->presupuestado * 100)];
                }
            }
        }
        $partidas = ['clave' => 'partidas', 'titulo' => 'Partidas excedidas', 'valor' => (string) count($excedidas), 'tono' => $excedidas === [] ? '' : 'coral',
            'nota' => $excedidas === [] ? 'ninguna pasa lo presupuestado' : 'gastan '.self::s($exceso).' más de lo presupuestado', 'serie' => null,
            'panel' => ['titulo' => 'Partidas excedidas', 'sub' => 'Jefatura · partidas de control de tus proyectos', 'formula' => 'Una partida está excedida cuando lo comprometido (órdenes aprobadas, subcontratos, planilla y gastos) pasa lo presupuestado.',
                'cuenta' => '<em>'.count($excedidas).'</em> '.(count($excedidas) === 1 ? 'partida' : 'partidas').' · exceso total <em>'.self::s($exceso).'</em>', 'cab' => ['Partida', 'Presupuestado', 'Comprometido', 'Exceso'],
                'filas' => array_map(fn (array $f): array => array_diff_key($f, ['pct' => 0]), $excedidas)]];

        // 4. Penalidad en riesgo
        $atrasados = $contratos->filter(fn (Contrato $c): bool => bccomp($ct->penalidadEnRiesgo($c), '0', 2) > 0);
        $riesgo = $atrasados->reduce(fn (string $a, Contrato $c): string => bcadd($a, $ct->penalidadEnRiesgo($c), 2), '0');
        $penalidad = ['clave' => 'penalidad', 'titulo' => 'Penalidad en riesgo', 'valor' => self::s($riesgo), 'tono' => $atrasados->isEmpty() ? '' : 'ambar',
            'nota' => $atrasados->isEmpty() ? 'ningún contrato atrasado' : $atrasados->count().($atrasados->count() === 1 ? ' contrato con atraso' : ' contratos con atraso'),
            'serie' => array_map(fn (CarbonImmutable $f): float => (float) $atrasados->reduce(fn (float $a, Contrato $c): float => $a + min((float) $ct->tope($c), max(0, (int) $ct->fin($c)->diffInDays($f, false)) * (float) $ct->penalidadDiaria($c)), 0.0), self::semanas()),
            'panel' => ['titulo' => 'Penalidad en riesgo', 'sub' => 'Jefatura · contratos vigentes pasados de su plazo',
                'formula' => 'Por cada día de atraso, la penalidad diaria del contrato: 0.10 × monto vigente ÷ (factor × plazo en días), hasta el tope del contrato menos lo ya aplicado.',
                'cuenta' => 'Acumulada hoy <em>'.self::s($riesgo).'</em>', 'cab' => ['Contrato', 'Días de atraso', 'Penalidad diaria', 'Acumulada', 'Tope'],
                'filas' => $atrasados->map(fn (Contrato $c): array => ['celdas' => ["{$c->codigo} · ".Str::limit((string) $c->objeto, 30), (string) (-$ct->diasRestantes($c)), self::s($ct->penalidadDiaria($c)), self::s($ct->penalidadEnRiesgo($c)), self::s($ct->tope($c))],
                    'url' => "/contratos/{$c->id}", 'tono' => 'coral'])->values()->all()]];

        return [$ejec, $avanceC, $partidas, $penalidad];
    }

    private static function tonoAvance(float $avance, float $plazo): string
    {
        // Observación 18.4: ir detrás del plazo no es una pérdida ni algo vencido: ámbar, nunca coral.
        return $avance >= $plazo ? '' : 'ambar';
    }

    /** @return list<array<string, mixed>> */
    private function tesoreria(): array
    {
        $t = app(TesoreriaService::class);
        $pp = $t->porPagar();
        $todas = array_merge($pp['columnas']['por_programar'], $pp['columnas']['programado']);
        $fila = fn (array $f): array => ['celdas' => ["{$f['proveedor']} · {$f['numero']}", $f['proyecto'], self::s($f['monto']), $f['vence']], 'url' => '/por-pagar', 'tono' => $f['tono'] === 'gris' ? '' : $f['tono']];
        $vencidas = array_values(array_filter($todas, fn (array $f): bool => $f['dias'] < 0));
        $semana = array_values(array_filter($todas, fn (array $f): bool => $f['dias'] >= 0 && $f['dias'] <= TesoreriaService::DIAS_SEMANA));
        $cuentas = $t->cuentas();
        $porConciliar = array_sum(array_column($cuentas, 'por_conciliar'));
        $grafico = $t->grafico();
        $futuro = array_values(array_filter($grafico, fn (array $m): bool => $m['proyectado']));
        $peor = collect($futuro)->sortBy('saldo')->first();
        $cab = ['Factura', 'Proyecto', 'Saldo', 'Vence'];

        return [
            ['clave' => 'vencido', 'titulo' => 'Por pagar vencido', 'valor' => self::s($pp['cifras']['vencido']['monto']), 'tono' => $vencidas === [] ? '' : 'coral', 'serie' => null,
                'nota' => $vencidas === [] ? 'nada vencido' : $pp['cifras']['vencido']['n'].($pp['cifras']['vencido']['n'] === 1 ? ' factura' : ' facturas'),
                'panel' => ['titulo' => 'Por pagar vencido', 'sub' => 'Tesorería · facturas de proveedor', 'formula' => 'El saldo de las facturas de proveedor por programar o programadas cuyo vencimiento ya pasó.',
                    'cuenta' => '<em>'.self::s($pp['cifras']['vencido']['monto']).'</em> en '.count($vencidas).' facturas', 'cab' => $cab, 'filas' => array_map($fila, $vencidas)]],
            ['clave' => 'semana', 'titulo' => 'Vence esta semana', 'valor' => self::s($pp['cifras']['semana']['monto']), 'tono' => $semana === [] ? '' : 'ambar', 'serie' => null, 'nota' => count($semana).(count($semana) === 1 ? ' factura' : ' facturas'),
                'panel' => ['titulo' => 'Vence esta semana', 'sub' => 'Tesorería · facturas de proveedor', 'formula' => 'El saldo de las facturas abiertas que vencen en los próximos 7 días.',
                    'cuenta' => '<em>'.self::s($pp['cifras']['semana']['monto']).'</em>', 'cab' => $cab, 'filas' => array_map($fila, $semana)]],
            ['clave' => 'conciliar', 'titulo' => 'Por conciliar', 'valor' => (string) $porConciliar, 'tono' => $porConciliar > 0 ? 'ambar' : '', 'serie' => null,
                'nota' => ($k = count(array_filter($cuentas, fn (array $c): bool => $c['por_conciliar'] > 0))) === 0 ? 'todo conciliado' : "en {$k} ".($k === 1 ? 'cuenta' : 'cuentas'),
                'panel' => ['titulo' => 'Por conciliar', 'sub' => 'Tesorería · caja y bancos', 'formula' => 'Los movimientos de cada cuenta que todavía no se cruzaron con el banco.',
                    'cuenta' => '<em>'.$porConciliar.'</em> movimientos', 'cab' => ['Cuenta', 'Saldo de hoy', 'Por conciliar'],
                    'filas' => array_map(fn (array $c): array => ['celdas' => [$c['cuenta'], self::s($c['saldo']), (string) $c['por_conciliar']], 'url' => '/caja-bancos', 'tono' => $c['por_conciliar'] > 0 ? 'ambar' : 'verde'], $cuentas)]],
            ['clave' => 'caja', 'titulo' => 'Caja proyectada más baja', 'valor' => self::s($peor['saldo'] ?? 0), 'tono' => ($peor['saldo'] ?? 0) < 0 ? 'coral' : '', 'serie' => array_map(fn (array $m): float => round($m['saldo'] / 1000, 1), array_slice($grafico, -9)),
                'nota' => $peor === null ? '' : (($peor['saldo'] ?? 0) < 0 ? 'negativo en '.$peor['etiqueta'] : 'en '.$peor['etiqueta']),
                'panel' => ['titulo' => 'Caja proyectada', 'sub' => 'Tesorería · saldo acumulado de todas las cuentas', 'formula' => 'El saldo de hoy más lo que se espera cobrar menos lo que se espera pagar, mes a mes (lo vencido cae en el mes actual; servicios y planilla en los siguientes). Es el mismo cálculo del gráfico de Caja y bancos.',
                    'cuenta' => 'Mes más bajo: <em>'.($peor['etiqueta'] ?? '—').'</em> con <em>'.self::s($peor['saldo'] ?? 0).'</em>', 'cab' => ['Mes', 'Ingresos', 'Egresos', 'Saldo'],
                    'filas' => array_map(fn (array $m): array => ['celdas' => [$m['etiqueta'], self::s($m['ingresos']), self::s($m['egresos']), self::s($m['saldo'])], 'url' => '/caja-bancos', 'tono' => $m['saldo'] < 0 ? 'coral' : ''], $futuro)]],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function almacen(): array
    {
        $hoy = self::hoy();
        $porRecibir = DB::table('ordenes')->where('clase', 'compra')->whereIn('estado', ['aprobada', 'recibida_parcial'])->orderBy('entrega_pactada')->get();
        $atrasadas = $porRecibir->filter(fn ($o): bool => $o->entrega_pactada !== null && $o->entrega_pactada < $hoy->toDateString());
        $despachos = DB::table('requerimientos as r')->where('r.estado', 'aprobado')->orderBy('r.fecha_necesidad')->get(['r.*', DB::raw(ComprasService::SQL_PROYECTOS.' AS pry')]);
        $recibidas = array_map(fn (CarbonImmutable $f): float => (float) DB::table('recepciones')->whereBetween('fecha', [$f->subDays(6)->toDateString(), $f->toDateString()])->count(), self::semanas());
        $conteos = DB::table('conteos')->where('estado', 'por_aprobar')->get();
        $valor = (string) DB::table('stock')->selectRaw('COALESCE(SUM(cantidad * costo_promedio), 0) v')->value('v');
        $orden = fn ($o): array => ['celdas' => ["{$o->codigo} · {$o->proveedor_nombre}", $o->entrega_pactada ? CarbonImmutable::parse($o->entrega_pactada)->format('d/m/Y') : 'sin fecha', str_replace('_', ' ', $o->estado)], 'url' => "/ordenes/{$o->id}",
            'tono' => $o->entrega_pactada !== null && $o->entrega_pactada < $hoy->toDateString() ? 'coral' : ''];

        return [
            ['clave' => 'recibir', 'titulo' => 'Por recibir', 'valor' => (string) $porRecibir->count(), 'tono' => $atrasadas->isNotEmpty() ? 'ambar' : '', 'serie' => null, 'nota' => $atrasadas->count().' atrasadas',
                'panel' => ['titulo' => 'Por recibir', 'sub' => 'Almacén · órdenes de compra', 'formula' => 'Órdenes aprobadas o recibidas en parte que todavía esperan entrega.', 'cuenta' => '<em>'.$porRecibir->count().'</em> órdenes · <em>'.$atrasadas->count().'</em> pasadas de su fecha',
                    'cab' => ['Orden', 'Entrega pactada', 'Estado'], 'filas' => $porRecibir->map($orden)->values()->all()]],
            ['clave' => 'despachos', 'titulo' => 'Despachos pendientes', 'valor' => (string) $despachos->count(), 'tono' => '', 'serie' => null, 'nota' => 'requerimientos aprobados',
                'panel' => ['titulo' => 'Despachos pendientes', 'sub' => 'Almacén · lo que sale a obra', 'formula' => 'Requerimientos aprobados con material por despachar.', 'cuenta' => '<em>'.$despachos->count().'</em> requerimientos',
                    'cab' => ['Requerimiento', 'Proyecto', 'Lo necesitan'], 'filas' => $despachos->map(fn ($r): array => ['celdas' => ["{$r->codigo} · ".Str::limit((string) $r->descripcion, 30), $r->pry ?? '—', $r->fecha_necesidad ? CarbonImmutable::parse($r->fecha_necesidad)->format('d/m/Y') : '—'], 'url' => "/requerimientos/{$r->id}"])->values()->all()]],
            ['clave' => 'recibidas', 'titulo' => 'Recepciones en 7 días', 'valor' => (string) (int) end($recibidas), 'tono' => '', 'serie' => $recibidas, 'nota' => 'por semana',
                'panel' => ['titulo' => 'Recepciones', 'sub' => 'Almacén · últimas semanas', 'formula' => 'Cuántas recepciones se registraron en cada una de las últimas semanas (de lunes a domingo, hasta hoy).', 'cuenta' => 'Esta semana: <em>'.(int) end($recibidas).'</em>',
                    'cab' => ['Semana hasta', 'Recepciones'], 'filas' => array_map(fn (CarbonImmutable $f, float $n): array => ['celdas' => [$f->format('d/m/Y'), (string) (int) $n], 'url' => null], self::semanas(), $recibidas)]],
            ['clave' => 'inventario', 'titulo' => 'Inventario', 'valor' => self::s($valor), 'tono' => $conteos->isNotEmpty() ? 'ambar' : '', 'serie' => null, 'nota' => $conteos->count().' conteos por aprobar',
                'panel' => ['titulo' => 'Inventario', 'sub' => 'Almacén · valor del stock', 'formula' => 'Cantidad en stock × costo promedio, de todos los almacenes.', 'cuenta' => '<em>'.self::s($valor).'</em>', 'cab' => ['Almacén', 'Valor'],
                    'filas' => DB::table('stock as s')->join('almacenes as a', 'a.id', '=', 's.almacen_id')->groupBy('a.nombre')->selectRaw('a.nombre, SUM(s.cantidad * s.costo_promedio) v')->orderByDesc('v')->get()
                        ->map(fn ($x): array => ['celdas' => [$x->nombre, self::s($x->v)], 'url' => '/almacen'])->all()]],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function comercial(): array
    {
        $hoy = self::hoy();
        $abiertas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->join('cuentas as c', 'c.id', '=', 'o.cuenta_id')->join('parties as y', 'y.id', '=', 'c.party_id')
            ->whereIn('e.codigo', ['prospecto', 'calificada', 'propuesta_enviada', 'negociacion'])->orderByDesc('o.monto_estimado')->get(['o.*', 'e.nombre as etapa', 'e.codigo as etapa_codigo', 'y.razon_social as cuenta'])
            ->map(function ($o) {
                $e = EtapaAbierta::tryFrom((string) $o->etapa_codigo);
                $o->probabilidad = $e === null ? 0 : app(PortadaOportunidades::class)->probabilidad($e);

                return $o;
            });
        $ponderado = $abiertas->reduce(fn (float $a, $o): float => $a + (float) $o->monto_estimado * (float) ($o->probabilidad ?? 0) / 100, 0.0);
        $ganadas = DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->where('e.codigo', 'ganada')->whereYear('o.fecha_cierre_real', $hoy->year)->orderByDesc('o.fecha_cierre_real')->get(['o.*']);
        $sinContacto = $abiertas->filter(fn ($o): bool => ! DB::table('actividades')->where('oportunidad_id', $o->id)->where('fecha', '>=', $hoy->subDays(30))->exists());
        $nuevas = DB::table('convocatorias_seace')->where('estado', 'nueva')->where('en_bandeja', true)->count();
        $op = fn ($o): array => ['celdas' => [Str::limit("{$o->nombre} · {$o->cuenta}", 44), $o->etapa, self::s($o->monto_estimado), ($o->probabilidad ?? 0).' %'], 'url' => "/oportunidades/{$o->id}"];

        return [
            ['clave' => 'embudo', 'titulo' => 'Embudo ponderado', 'valor' => self::s($ponderado), 'tono' => '', 'serie' => null, 'nota' => $abiertas->count().' oportunidades abiertas',
                'panel' => ['titulo' => 'Embudo ponderado', 'sub' => 'Comercial · oportunidades abiertas', 'formula' => 'Cada oportunidad abierta aporta su monto estimado por su probabilidad.', 'cuenta' => 'Σ monto × probabilidad = <em>'.self::s($ponderado).'</em>',
                    'cab' => ['Oportunidad', 'Etapa', 'Monto', 'Prob.'], 'filas' => $abiertas->map($op)->values()->all()]],
            ['clave' => 'ganado', 'titulo' => 'Ganado este año', 'valor' => self::s($ganadas->sum('monto_estimado')), 'tono' => '', 'serie' => null, 'nota' => $ganadas->count().' oportunidades',
                'panel' => ['titulo' => 'Ganado este año', 'sub' => 'Comercial · '.$hoy->year, 'formula' => 'La suma del monto de las oportunidades ganadas este año.', 'cuenta' => '<em>'.self::s($ganadas->sum('monto_estimado')).'</em>',
                    'cab' => ['Oportunidad', 'Ganada', 'Monto'], 'filas' => $ganadas->map(fn ($o): array => ['celdas' => [Str::limit((string) $o->nombre, 44), $o->fecha_cierre_real ? CarbonImmutable::parse($o->fecha_cierre_real)->format('d/m/Y') : '—', self::s($o->monto_estimado)], 'url' => "/oportunidades/{$o->id}"])->values()->all()]],
            ['clave' => 'sin-contacto', 'titulo' => 'Sin contacto en 30 días', 'valor' => (string) $sinContacto->count(), 'tono' => $sinContacto->isNotEmpty() ? 'ambar' : '', 'serie' => null, 'nota' => 'oportunidades abiertas',
                'panel' => ['titulo' => 'Sin contacto en 30 días', 'sub' => 'Comercial', 'formula' => 'Oportunidades abiertas sin ninguna actividad en los últimos 30 días.', 'cuenta' => '<em>'.$sinContacto->count().'</em> de '.$abiertas->count(),
                    'cab' => ['Oportunidad', 'Etapa', 'Monto', 'Prob.'], 'filas' => $sinContacto->map($op)->values()->all()]],
            ['clave' => 'seace', 'titulo' => 'Convocatorias por decidir', 'valor' => (string) $nuevas, 'tono' => $nuevas > 0 ? 'ambar' : '', 'serie' => null, 'nota' => 'nuevas en la bandeja',
                'panel' => ['titulo' => 'Convocatorias por decidir', 'sub' => 'Comercial · bandeja del SEACE', 'formula' => 'Convocatorias nuevas que coinciden con la búsqueda de la empresa y nadie descartó ni registró.', 'cuenta' => '<em>'.$nuevas.'</em>',
                    'cab' => ['Convocatoria', 'Entidad', 'Valor'], 'filas' => DB::table('convocatorias_seace')->where('estado', 'nueva')->where('en_bandeja', true)->orderByDesc('prioritaria')->limit(30)->get()
                        ->map(fn ($c): array => ['celdas' => [Str::limit((string) $c->objeto, 44), Str::limit((string) $c->entidad, 30), $c->valor_referencial ? self::s($c->valor_referencial) : '—'], 'url' => '/convocatorias'])->all()]],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function gerencia(): array
    {
        $ct = app(ContratosService::class);
        $contratos = Contrato::query()->where('estado', 'vigente')->get();
        $total = $contratos->reduce(fn (string $a, Contrato $c): string => bcadd($a, $ct->montoVigente($c), 2), '0');
        $filas = [];
        $vendido = '0';
        $previsto = '0';
        foreach (DB::table('proyectos as p')->join('estados as e', 'e.id', '=', 'p.estado_id')->where('e.codigo', 'en_ejecucion')->get(['p.*']) as $p) {
            $d = app(DineroDelProyecto::class)->de((int) $p->id);
            if ($d !== null && $d['venta'] !== null && bccomp($d['venta'], '0', 2) > 0) {
                $m = (string) ($d['margen_proyectado'] ?? $d['margen_previsto']);
                $vendido = bcadd($vendido, $d['venta'], 2);
                $previsto = bcadd($previsto, $m, 2);
                $pct = (float) bcmul(bcdiv($m, $d['venta'], 6), '100', 1);
                $filas[] = ['celdas' => ["{$p->codigo} · ".Str::limit((string) $p->nombre, 30), self::s($d['venta']), self::s($m), self::pct($pct)], 'url' => "/proyectos/{$p->id}", 'tono' => $pct < 0 ? 'coral' : ($pct < 10 ? 'ambar' : 'verde')];
            }
        }
        $ponderado = bccomp($vendido, '0', 2) > 0 ? bcmul(bcdiv($previsto, $vendido, 6), '100', 1) : '0';
        $riesgo = $contratos->reduce(fn (string $a, Contrato $c): string => bcadd($a, $ct->penalidadEnRiesgo($c), 2), '0');
        $viejas = DB::table('comprobantes')->where('clase', 'venta')->where('estado', 'por_cobrar')->where('emision', '<', self::hoy()->subDays(60)->toDateString())->orderBy('emision')->get();

        return [
            ['clave' => 'contratos', 'titulo' => 'Contratos en ejecución', 'valor' => self::s($total), 'tono' => '', 'serie' => null, 'nota' => $contratos->count().' contratos vigentes',
                'panel' => ['titulo' => 'Contratos en ejecución', 'sub' => 'Gerencia', 'formula' => 'La suma del monto vigente (con adendas) de los contratos vigentes.', 'cuenta' => '<em>'.self::s($total).'</em>', 'cab' => ['Contrato', 'Monto vigente', 'Avance', 'Plazo'],
                    'filas' => $contratos->map(fn (Contrato $c): array => ['celdas' => ["{$c->codigo} · ".Str::limit((string) $c->objeto, 30), self::s($ct->montoVigente($c)), self::pct($ct->avancePct($c) ?? 0), self::pct($ct->tiempoPct($c))], 'url' => "/contratos/{$c->id}"])->values()->all()]],
            // MV-141: el margen del año en dos tiempos, el mismo de «Así va Techquk» y «¿Cuánto se ganó?».
            (function (): array {
                $rg = app(ResultadosGerencia::class);
                $anio = ResultadosGerencia::anio();
                $a = $rg->delAnio($anio, $rg->proyectos());
                $meta = $rg->metaMargen($anio);
                $tono = MargenDelProyecto::tono($a['final'], $meta);

                // MV-176: hoy grande y con color, la flecha de tendencia y el proyectado chico y gris; sin barra.
                return ['clave' => 'margen', 'titulo' => 'Margen hoy → al cierre', 'valor' => self::pct($a['final'] ?? '0'), 'tono' => '', 'serie' => null,
                    'tendencia' => ['hoy' => $a['hoy'], 'final' => $a['final'], 'meta' => $meta],
                    'nota' => $meta === null ? 'al cierre, proyectado' : 'meta '.self::pct($meta),
                    // MV-153: su nube es la misma de «Así va Techquk» (las dos boletas y el porqué).
                    'panel' => ['nube' => fn (): ?array => app(AsiVaTechquk::class)->desglose($anio, 'margen'), 'titulo' => 'Margen hoy → al cierre del año', 'sub' => "Gerencia · proyectos del año {$anio}", 'formula' => 'Hoy: lo ganado a la fecha sobre lo avanzado (valorizado o facturado). Al cierre (proyectado): venta vigente − costo real − costo por gastar − penalidades proyectadas, sobre la venta. Los terminados cuentan con su margen real.',
                        'cuenta' => 'Hoy <em>'.self::s($a['hoy_margen']).'</em> ÷ <em>'.self::s($a['hoy_base']).'</em> = <em>'.self::pct($a['hoy'] ?? '0').'</em>',
                        'cuenta2' => 'Al cierre <em>'.self::s($a['final_margen']).'</em> ÷ <em>'.self::s($a['final_base']).'</em> = <em>'.self::pct($a['final'] ?? '0').'</em>',
                        'cab' => ['Proyecto', 'Estado', 'Hoy', 'Al terminar'],
                        'filas' => array_map(fn (array $p): array => ['celdas' => [$p['codigo'].' · '.Str::limit($p['nombre'], 30), $p['estado'] === 'terminado' ? 'terminado' : 'en marcha', self::pct($p['margen']['hoy'] ?? '0'), self::pct($p['margen']['final'] ?? '0')],
                            'url' => "/proyectos/{$p['id']}", 'tono' => $p['margen']['tono'] === 'coral' ? 'coral' : ($p['margen']['tono'] === 'ambar' ? 'ambar' : '')], $a['proyectos'])]];
            })(),
            ['clave' => 'penalidad-g', 'titulo' => 'Penalidad en riesgo', 'valor' => self::s($riesgo), 'tono' => bccomp($riesgo, '0', 2) > 0 ? 'ambar' : '', 'serie' => null, 'nota' => bccomp($riesgo, '0', 2) > 0 ? 'en riesgo por atrasos' : 'ningún contrato atrasado',
                'panel' => ['titulo' => 'Penalidad en riesgo', 'sub' => 'Gerencia · contratos pasados de plazo', 'formula' => 'Días de atraso × penalidad diaria, hasta el tope menos lo ya aplicado.', 'cuenta' => '<em>'.self::s($riesgo).'</em>', 'cab' => ['Contrato', 'Días', 'Acumulada'],
                    'filas' => $contratos->filter(fn (Contrato $c): bool => bccomp($ct->penalidadEnRiesgo($c), '0', 2) > 0)->map(fn (Contrato $c): array => ['celdas' => [$c->codigo, (string) (-$ct->diasRestantes($c)), self::s($ct->penalidadEnRiesgo($c))], 'url' => "/contratos/{$c->id}", 'tono' => 'coral'])->values()->all()]],
            ['clave' => 'cobrar60', 'titulo' => 'Por cobrar +60 días', 'valor' => self::s($viejas->sum('saldo')), 'tono' => $viejas->isNotEmpty() ? 'ambar' : '', 'serie' => null, 'nota' => $viejas->isNotEmpty() ? $viejas->pluck('ruc')->unique()->count().' clientes sin pagar' : 'nada atrasado',
                'panel' => ['titulo' => 'Por cobrar +60 días', 'sub' => 'Gerencia · facturas emitidas hace más de 60 días', 'formula' => 'El saldo de las facturas de venta por cobrar emitidas hace más de 60 días.', 'cuenta' => '<em>'.self::s($viejas->sum('saldo')).'</em>', 'cab' => ['Factura', 'Cliente', 'Emisión', 'Saldo'],
                    'filas' => $viejas->map(fn ($c): array => ['celdas' => [$c->serie_numero, Str::limit((string) $c->razon_social, 30), CarbonImmutable::parse($c->emision)->format('d/m/Y'), self::s($c->saldo)], 'url' => "/factura/{$c->id}", 'tono' => 'ambar'])->all()]],
        ];
    }

    /**
     * «A vigilar» (observación 15.10, MV-127): alertas que no son tareas, cada una en una frase que se entiende sola, con
     * una etiqueta de cuánto (coral si es mala, ámbar si es de cuidado) y, si lleva barras, con su rótulo adentro:
     * partidas pasadas de lo presupuestado, subcontratos que se pagan antes de cobrar y penalidad contra su tope.
     *
     * @return list<array{titulo: string, frase: string, etiqueta: string, tono: string, barras: list<array{pct: float, rotulo: string, tono: string}>, url: string, peso: float}>
     */
    public function vigilar(User $u): array
    {
        if ($this->roles($u) === []) {
            return [];
        }
        $ct = app(ContratosService::class);
        $alertas = [];
        $proyectos = $u->can('erp.contratos.ver') ? $this->proyectosDe($u) : collect();
        foreach ($proyectos as $p) {
            foreach (app(DineroDelProyecto::class)->de((int) $p->id)['partidas'] ?? [] as $pt) {
                $pres = (float) $pt['saldo']->presupuestado;
                if ($pres > 0 && (float) $pt['saldo']->comprometido > $pres) {
                    $pct = (float) $pt['saldo']->comprometido / $pres * 100;
                    $alertas[] = ['titulo' => Str::limit((string) $pt['nombre'], 34).' · '.$p->codigo, 'frase' => 'Gastó '.self::s($pt['saldo']->comprometido).' · presupuesto '.self::s($pres),
                        'etiqueta' => $pct >= 200 ? number_format($pct / 100, 1).' veces' : '+'.number_format($pct - 100, 0).' %', 'tono' => 'coral', 'barras' => [], 'url' => "/proyectos/{$p->id}?pestana=partidas-de-control::tab", 'peso' => $pct];
                }
            }
        }
        if ($u->can('erp.valorizaciones.ver')) {
            foreach (app(SubcontratosService::class)->estados() as $e) {
                if ($e['alarma']) {
                    $alertas[] = ['titulo' => "{$e['codigo']} {$e['subcontratista']}", 'frase' => 'Al subcontratista le pagas más de lo que ya le cobraste al cliente.', 'etiqueta' => 'pagas antes de cobrar', 'tono' => 'ambar',
                        'barras' => [['pct' => (float) $e['avance'], 'rotulo' => 'Le pagaste '.number_format((float) $e['avance'], 0).' %', 'tono' => 'ambar'], ['pct' => (float) $e['cliente'], 'rotulo' => 'Cobraste '.number_format((float) $e['cliente'], 0).' %', 'tono' => 'azul']],
                        'url' => '/subcontratos/'.$e['id'], 'peso' => 100 + (float) $e['avance'] - (float) $e['cliente']];
                }
            }
        }
        foreach (Contrato::query()->whereIn('proyecto_id', $proyectos->pluck('id'))->where('estado', 'vigente')->get() as $c) {
            $r = (float) $ct->penalidadEnRiesgo($c);
            if ($r > 0) {
                $tope = max(1, (float) $ct->tope($c));
                $dias = -$ct->diasRestantes($c);
                $alertas[] = ['titulo' => "Penalidad · {$c->codigo}", 'frase' => "{$dias} ".($dias === 1 ? 'día' : 'días').' de atraso · ya suma '.self::s($r).' de un tope de '.self::s($tope),
                    'etiqueta' => self::s($r), 'tono' => 'coral', 'barras' => [['pct' => min(100, $r / $tope * 100), 'rotulo' => 'Lleva '.number_format($r / $tope * 100, 0).' % del tope', 'tono' => 'coral']],
                    'url' => "/contratos/{$c->id}", 'peso' => 100 + $r / $tope * 100];
            }
        }
        // Observación 21.9.6 (MV-186): los gastos de la empresa en «Otros gastos de la empresa», por clasificar.
        if ($u->can(PresupuestoEmpresaService::PERMISO_GESTIONAR)) {
            foreach (app(PresupuestoEmpresaService::class)->porClasificar() as $g) {
                $alertas[] = ['titulo' => 'Por clasificar · '.Str::limit($g['descripcion'], 34), 'frase' => "{$g['origen']} · {$g['fecha']} · ".self::s($g['monto']).' en «Otros gastos de la empresa»: pásalo a su rubro.',
                    'etiqueta' => 'por clasificar', 'tono' => 'ambar', 'barras' => [], 'url' => '/presupuesto-empresa?clasificar='.$g['id'], 'peso' => 300];
            }
        }
        usort($alertas, fn (array $a, array $b): int => $b['peso'] <=> $a['peso']);

        return $alertas;
    }
}
