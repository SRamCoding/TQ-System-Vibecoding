<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Models\Comprobante;
use App\Modules\Nucleo\Services\PartiesService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Observación 25.9 (lienzos `cobranzas/Cobranzas.dc.html` y `cobranzas/FichaCliente.dc.html`): la cartera por cliente,
 * no por factura. Cada factura por cobrar dice dónde va su pago (las 5 fases de la entidad), el siguiente paso en una
 * frase con su tono y en qué etapa está; el cliente toma lo de su factura más antigua. Reutiliza lo que ya había en
 * CobranzaService: fases del SIAF, requisitos, gestiones y promesas, desglose y días de cobro.
 *
 * Tonos del siguiente paso: verde (el dinero ya viene), ámbar (atención: se está demorando), coral (trabado o promesa
 * incumplida), turquesa (promesa o paso al día) y gris (todavía no vence).
 */
final class CarteraClientesService
{
    /** Los cuatro tramos de antigüedad, por días desde la emisión. */
    public const array TRAMOS = ['0_30' => '0–30 días', '31_60' => '31–60 días', '61_90' => '61–90 días', 'mas_90' => 'Más de 90'];

    public const array TIPOS = ['publico' => 'Entidad pública', 'privado' => 'Privado', 'consorcio' => 'Consorcio'];

    public const array GESTION = ['sin_gestion' => 'Sin gestionar', 'promesa' => 'Con promesa de pago', 'incumplida' => 'Promesa incumplida', 'trabado' => 'Trabado por un requisito'];

    public const array ETAPAS = ['Por entregar la factura', 'En trámite en la entidad', 'Por vencer', 'Con promesa', 'Vencido o trabado'];

    /** Cuántos días se tolera en cada fase antes de que el paso pase a ámbar («se está demorando»). */
    public const array TOLERANCIA = ['sin_conformidad' => 15, 'conformidad' => 5, 'entregada' => 20, 'devengado' => 5];

    private const array FALTA = ['conformidad' => 'falta la conformidad', 'entregada' => 'por entregar', 'devengado' => 'por devengar', 'girado' => 'por girar', 'pagado' => 'giradas'];

    private function hoy(): CarbonImmutable
    {
        return CarbonImmutable::parse(Calendario::hoy())->locale('es');
    }

    private static function dia(CarbonImmutable $f): string
    {
        return $f->locale('es')->translatedFormat('l j');
    }

    private static function fecha(CarbonImmutable $f): string
    {
        return $f->locale('es')->translatedFormat('j \d\e F');
    }

    private function hace(CarbonImmutable $f): string
    {
        $d = (int) $f->diffInDays($this->hoy());

        return $d === 0 ? 'hoy' : ($d === 1 ? 'ayer' : "hace {$d} días");
    }

    // ── Las facturas por cobrar ─────────────────────────────────────────────────────────────────────────────────

    /** @return Collection<int, object> */
    private function abiertas(?string $clave = null): Collection
    {
        return DB::table('comprobantes as c')->leftJoin('contratos as k', 'k.id', '=', 'c.contrato_id')
            ->where('c.clase', 'venta')->where('c.estado', 'por_cobrar')->where('c.tipo', '!=', 'nota_credito')
            ->orderBy('c.emision')->orderBy('c.id')
            ->get(['c.*', 'k.codigo as contrato', 'k.es_publico', 'k.consorcio', 'k.participacion_pct', 'k.cliente_party_id'])
            ->filter(fn (object $c): bool => $clave === null || self::claveDe($c) === $clave)->values();
    }

    /** Observación 26.4: la tira de fases y el siguiente paso de una sola factura por cobrar (para su ficha); null si no está por cobrar. */
    public function deFactura(int $id): ?array
    {
        $c = DB::table('comprobantes as c')->leftJoin('contratos as k', 'k.id', '=', 'c.contrato_id')->where('c.id', $id)
            ->first(['c.*', 'k.codigo as contrato', 'k.es_publico', 'k.consorcio', 'k.participacion_pct', 'k.cliente_party_id']);

        return $c === null || $c->estado !== 'por_cobrar' || $c->tipo === 'nota_credito' ? null : $this->factura($c);
    }

    /** El cliente es su RUC; lo que se factura por un consorcio es una cartera aparte («vía el consorcio»). */
    public static function claveDe(object $c): string
    {
        $base = (string) ($c->ruc ?: 'sin-ruc-'.$c->id);

        return $c->consorcio ? $base.'-c'.$c->contrato_id : $base;
    }

    /** @return array<string, mixed> Lo que se sabe de una factura por cobrar para la cartera. */
    private function factura(object $c): array
    {
        $hoy = $this->hoy();
        $publico = (bool) $c->es_publico;
        $soles = $c->moneda === 'PEN' ? bcadd((string) $c->saldo, '0', 2) : bcmul((string) $c->saldo, (string) $c->tipo_cambio, 2);
        $fechas = DB::table('siaf_fases')->where('comprobante_id', $c->id)->pluck('fecha', 'fase')->all();
        $orden = array_keys(CobranzaService::FASES);
        $hecho = -1;

        foreach ($orden as $i => $f) {
            $hecho = isset($fechas[$f]) ? $i : $hecho;
        }

        $faltan = DB::table('factura_requisitos')->where('comprobante_id', $c->id)->where('estado', 'falta')->orderBy('orden')->pluck('nombre')->all();
        $gestiones = DB::table('cobranza_gestiones')->where('comprobante_id', $c->id)->orderByDesc('fecha')->orderByDesc('id')->get();
        $promesa = $gestiones->first(fn (object $g): bool => $g->compromiso_estado === 'pendiente' && $g->compromiso_fecha >= $hoy->toDateString());
        $incumplida = $promesa === null ? $gestiones->first(fn (object $g): bool => $g->compromiso_estado === 'incumplido'
            || ($g->compromiso_estado === 'pendiente' && $g->compromiso_fecha < $hoy->toDateString())) : null;
        $ultima = $gestiones->first(fn (object $g): bool => $g->tipo !== 'recordatorio');
        $emision = CarbonImmutable::parse($c->emision);
        $vence = CarbonImmutable::parse($c->vencimiento);
        $edad = (int) $emision->diffInDays($hoy);
        $vencida = $vence->lt($hoy);
        $fase = fn (string $f): CarbonImmutable => CarbonImmutable::parse($fechas[$f]);
        $nombres = app(CobranzaService::class)->tiposDeGestion();

        // El siguiente paso, en una frase y con su tono.
        [$paso, $tono] = match (true) {
            $publico && $faltan !== [] && $hecho < 3 => ['Trabada: falta '.mb_strtolower($faltan[0]).(count($faltan) > 1 ? ' y '.(count($faltan) - 1).' más' : ''), 'coral'],
            $incumplida !== null => ['Promesa incumplida: dijo que pagaba el '.self::dia(CarbonImmutable::parse($incumplida->compromiso_fecha)), 'coral'],
            $publico && $hecho === 4 => ['Pagado '.$this->hace($fase('pagado')).' · falta registrar el cobro', 'verde'],
            $publico && $hecho === 3 => ['Girado '.$this->hace($fase('girado')).': el depósito llega en 1 a 3 días', 'verde'],
            $promesa !== null => ['Prometió pagar el '.self::dia(CarbonImmutable::parse($promesa->compromiso_fecha)), 'turquesa'],
            $publico && $hecho === -1 => ['Falta la conformidad del área usuaria', $edad > self::TOLERANCIA['sin_conformidad'] ? 'ambar' : 'turquesa'],
            $publico && $hecho === 0 => ['Conformidad registrada · falta entregar la factura en mesa de partes', $fase('conformidad')->diffInDays($hoy) > self::TOLERANCIA['conformidad'] ? 'ambar' : 'turquesa'],
            $publico && $hecho === 1 => ['Entregada '.$this->hace($fase('entregada')).' · falta devengar', $fase('entregada')->diffInDays($hoy) > self::TOLERANCIA['entregada'] ? 'ambar' : 'turquesa'],
            $publico => ['Devengado '.$this->hace($fase('devengado')).' · falta girar', $fase('devengado')->diffInDays($hoy) > self::TOLERANCIA['devengado'] ? 'ambar' : 'turquesa'],
            $vencida => ['Venció '.$this->hace($vence).' · '.($ultima ? 'última gestión: '.mb_strtolower($nombres[$ultima->tipo] ?? $ultima->tipo).' el '.self::fecha(CarbonImmutable::parse($ultima->fecha)) : 'sin gestión'), 'ambar'],
            default => ['Todavía no vence · '.($ultima ? 'última gestión: '.mb_strtolower($nombres[$ultima->tipo] ?? $ultima->tipo) : 'sin gestión'), 'gris'],
        };

        $etapa = match (true) {
            $tono === 'coral' => 4,
            $promesa !== null => 3,
            $publico => $hecho < 1 ? 0 : 1,
            $vencida => 4,
            default => 2,
        };

        return [
            'id' => (int) $c->id, 'serie' => (string) $c->serie_numero, 'clave' => self::claveDe($c), 'razon_social' => (string) $c->razon_social, 'ruc' => $c->ruc,
            'publico' => $publico, 'tipo' => $c->consorcio ? 'consorcio' : ($publico ? 'publico' : 'privado'), 'consorcio' => $c->consorcio, 'participacion' => $c->participacion_pct,
            'contrato' => $c->contrato, 'contrato_id' => $c->contrato_id, 'valorizacion_id' => $c->valorizacion_id, 'moneda' => $c->moneda, 'saldo' => (string) $c->saldo, 'soles' => $soles,
            'emision' => $emision, 'vence' => $vence, 'credito' => (int) $emision->diffInDays($vence), 'edad' => $edad, 'vencida' => $vencida,
            'tramo' => $edad <= 30 ? '0_30' : ($edad <= 60 ? '31_60' : ($edad <= 90 ? '61_90' : 'mas_90')),
            'hecho' => $hecho, 'fechas' => array_map(fn ($f) => CarbonImmutable::parse($f), $fechas), 'expediente' => $c->expediente_siaf, 'faltan' => $faltan,
            'promesa' => $promesa, 'incumplida' => $incumplida !== null, 'gestiones' => $gestiones->count(), 'paso' => $paso, 'tono' => $tono, 'etapa' => $etapa,
        ];
    }

    /** Observación 25.9: las facturas por cobrar ya leídas (para el «De dónde sale» de la franja: el mismo cálculo). */
    public function facturasAbiertas(): array
    {
        return array_merge(...array_values(array_map(fn (array $c): array => $c['facturas'], $this->clientes($this->abiertas()))) ?: [[]]);
    }

    /** Los abonos de facturas de venta de este mes (la cifra «Cobrado este mes»). */
    public function cobrosDelMes(): array
    {
        $hoy = $this->hoy();

        return DB::table('movimientos_caja as m')->join('comprobantes as c', 'c.id', '=', 'm.comprobante_id')->where('m.tipo', 'ingreso')->where('c.clase', 'venta')
            ->whereBetween('m.fecha', [$hoy->startOfMonth()->toDateString(), $hoy->toDateString()])->orderByDesc('m.fecha')
            ->get(['c.id', 'c.razon_social', 'c.serie_numero', 'm.fecha', 'm.monto'])->map(fn (object $r): array => (array) $r)->all();
    }

    /** Agrupa las facturas por cliente; el cliente toma el paso, la fase y la etapa de su factura más antigua. */
    private function clientes(Collection $abiertas): array
    {
        $porCliente = [];

        foreach ($abiertas as $c) {
            $f = $this->factura($c);
            $porCliente[$f['clave']][] = $f;
        }

        $clientes = [];

        foreach ($porCliente as $clave => $fs) {
            $p = $fs[0]; // la más antigua (vienen por emisión)
            $n = count($fs);
            $usd = array_filter($fs, fn (array $f): bool => $f['moneda'] !== 'PEN');
            $sub = match (true) {
                $p['tipo'] === 'consorcio' => 'vía '.$p['consorcio'].' · Techquk '.rtrim(rtrim((string) $p['participacion'], '0'), '.').' %',
                $usd !== [] && $n === 1 => '1 factura en dólares · US$ '.number_format((float) $p['saldo'], 2),
                $n > 1 => $n.' facturas · la más antigua de '.$p['emision']->locale('es')->translatedFormat('F'),
                $p['publico'] => '1 factura · contrato '.$p['contrato'],
                default => '1 factura · crédito a '.$p['credito'].' días',
            };
            $otras = array_slice($fs, 1);
            $resumen = [];

            foreach ($otras as $o) {
                $siguiente = array_keys(CobranzaService::FASES)[$o['hecho'] + 1] ?? 'pagado';
                $resumen[self::FALTA[$siguiente]] = ($resumen[self::FALTA[$siguiente]] ?? 0) + 1;
            }

            $clientes[$clave] = [
                'clave' => $clave, 'nombre' => $p['razon_social'], 'ruc' => $p['ruc'], 'tipo' => $p['tipo'], 'publico' => $p['publico'], 'sub' => $sub, 'n' => $n,
                'debe' => array_reduce($fs, fn (string $t, array $f): string => bcadd($t, $f['soles'], 2), '0.00'),
                'vencido' => array_reduce($fs, fn (string $t, array $f): string => $f['vencida'] ? bcadd($t, $f['soles'], 2) : $t, '0.00'),
                'edad' => $p['edad'], 'vencida' => $p['vencida'],
                'dias' => $p['vencida'] ? $p['edad'].' días · vencida' : ($p['publico'] ? $p['edad'].' días' : 'vence el '.self::dia($p['vence'])),
                'hecho' => $p['hecho'], 'paso' => $p['paso'], 'tono' => $p['tono'], 'etapa' => $p['etapa'],
                'otras' => $p['publico'] && $otras !== [] ? '+ '.count($otras).' '.(count($otras) === 1 ? 'factura' : 'facturas').': '.implode(' · ', array_map(fn ($k, $v) => $v.' '.($k === 'giradas' && $v === 1 ? 'girada' : $k), array_keys($resumen), $resumen)) : null,
                'tramos' => array_values(array_unique(array_column($fs, 'tramo'))), 'monedas' => array_values(array_unique(array_column($fs, 'moneda'))),
                'gestion' => array_values(array_filter([
                    array_sum(array_column($fs, 'gestiones')) === 0 ? 'sin_gestion' : null,
                    array_filter($fs, fn ($f) => $f['promesa'] !== null) !== [] ? 'promesa' : null,
                    array_filter($fs, fn ($f) => $f['incumplida']) !== [] ? 'incumplida' : null,
                    array_filter($fs, fn ($f) => $f['faltan'] !== []) !== [] ? 'trabado' : null,
                ])),
                'buscable' => mb_strtolower($p['razon_social'].' '.$p['ruc'].' '.implode(' ', array_column($fs, 'serie')).' '.implode(' ', array_filter(array_column($fs, 'expediente')))),
                'facturas' => $fs,
            ];
        }

        // El que más debe, primero.
        uasort($clientes, fn (array $a, array $b): int => bccomp($b['debe'], $a['debe'], 2));

        return $clientes;
    }

    // ── La portada ──────────────────────────────────────────────────────────────────────────────────────────────

    /**
     * @param  array{tipo?: ?string, tramo?: ?string, gestion?: list<string>, moneda?: list<string>, buscar?: string}  $f
     * @return array<string, mixed>
     */
    public function portada(array $f = []): array
    {
        $todos = $this->clientes($this->abiertas());
        $tramo = $f['tramo'] ?? null;
        $q = mb_strtolower(trim((string) ($f['buscar'] ?? '')));
        $visibles = array_filter($todos, fn (array $c): bool => (($f['tipo'] ?? null) === null || $c['tipo'] === $f['tipo'])
            && ($tramo === null || ($tramo === 'vencido' ? bccomp($c['vencido'], '0', 2) > 0 : in_array($tramo, $c['tramos'], true)))
            && (($f['gestion'] ?? []) === [] || array_intersect($f['gestion'], $c['gestion']) !== [])
            && (($f['moneda'] ?? []) === [] || array_intersect($f['moneda'], $c['monedas']) !== [])
            && ($q === '' || str_contains($c['buscable'], $q)));
        $facturas = array_merge(...array_values(array_map(fn (array $c): array => $c['facturas'], $todos)) ?: [[]]);
        $suma = fn (array $fs): string => array_reduce($fs, fn (string $t, array $x): string => bcadd($t, $x['soles'], 2), '0.00');
        $cuenta = fn (callable $si): int => count(array_filter($todos, $si));

        return [
            'franja' => $this->franja($facturas),
            'tramos' => array_map(fn (string $k): array => ['nombre' => self::TRAMOS[$k], 'monto' => $suma(array_filter($facturas, fn ($x) => $x['tramo'] === $k)),
                'n' => $cuenta(fn ($c) => in_array($k, $c['tramos'], true))], array_combine(array_keys(self::TRAMOS), array_keys(self::TRAMOS))),
            'tipos' => array_map(fn (string $k): int => $cuenta(fn ($c) => $c['tipo'] === $k), array_combine(array_keys(self::TIPOS), array_keys(self::TIPOS))),
            'gestion' => array_map(fn (string $k): int => $cuenta(fn ($c) => in_array($k, $c['gestion'], true)), array_combine(array_keys(self::GESTION), array_keys(self::GESTION))),
            'monedas' => ['PEN' => $cuenta(fn ($c) => in_array('PEN', $c['monedas'], true)), 'USD' => $cuenta(fn ($c) => in_array('USD', $c['monedas'], true))],
            'total' => count($todos),
            'clientes' => array_values($visibles),
            'columnas' => array_map(function (string $nombre, int $k) use ($visibles): array {
                $en = array_values(array_filter($visibles, fn ($c) => $c['etapa'] === $k));

                return ['nombre' => $nombre, 'clientes' => $en, 'total' => array_reduce($en, fn (string $t, array $c): string => bcadd($t, $c['debe'], 2), '0.00')];
            }, self::ETAPAS, array_keys(self::ETAPAS)),
        ];
    }

    /** La franja del dinero: cuánto nos deben, cuánto venció, lo que entra esta semana, lo cobrado en el mes y los días que tardan. */
    private function franja(array $facturas): array
    {
        $hoy = $this->hoy();
        $finSemana = $hoy->endOfWeek()->toDateString();
        $giros = array_filter($facturas, fn ($x) => $x['publico'] && $x['hecho'] === 3);
        $promesas = array_filter($facturas, fn ($x) => $x['promesa'] !== null && $x['promesa']->compromiso_fecha <= $finSemana && ! ($x['publico'] && $x['hecho'] === 3));
        $semana = bcadd(array_reduce($giros, fn (string $t, array $x): string => bcadd($t, $x['soles'], 2), '0.00'),
            array_reduce($promesas, fn (string $t, array $x): string => bcadd($t, (string) ($x['promesa']->compromiso_monto ?? $x['soles']), 2), '0.00'), 2);
        $cobrado = $this->cobrados($hoy->startOfMonth(), $hoy);
        $cob = app(CobranzaService::class);

        return [
            'debe' => array_reduce($facturas, fn (string $t, array $x): string => bcadd($t, $x['soles'], 2), '0.00'),
            'vencido' => array_reduce($facturas, fn (string $t, array $x): string => $x['vencida'] ? bcadd($t, $x['soles'], 2) : $t, '0.00'),
            'semana' => $semana, 'giros' => count($giros), 'promesas' => count($promesas),
            'cobrado' => $cobrado['monto'], 'cobros' => $cobrado['n'],
            'dias' => $cob->diasPromedio(), 'diasEstado' => $cob->diasPromedio(publico: true), 'diasPrivados' => $cob->diasPromedio(publico: false),
        ];
    }

    /** Lo cobrado (abonos de facturas de venta) en un rango; de un cliente si se da su clave. */
    private function cobrados(CarbonImmutable $desde, CarbonImmutable $hasta, ?string $clave = null): array
    {
        $filas = DB::table('movimientos_caja as m')->join('comprobantes as c', 'c.id', '=', 'm.comprobante_id')->leftJoin('contratos as k', 'k.id', '=', 'c.contrato_id')
            ->where('m.tipo', 'ingreso')->where('c.clase', 'venta')->whereBetween('m.fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['m.monto', 'c.id', 'c.ruc', 'c.contrato_id', 'k.consorcio'])->filter(fn (object $r): bool => $clave === null || self::claveDe($r) === $clave);

        return ['monto' => $filas->reduce(fn (string $t, object $r): string => bcadd($t, (string) $r->monto, 2), '0.00'), 'n' => $filas->unique('id')->count()];
    }

    // ── La ficha del cliente ────────────────────────────────────────────────────────────────────────────────────

    /** @return array<string, mixed>|null */
    public function cliente(string $clave): ?array
    {
        $c = $this->clientes($this->abiertas($clave))[$clave] ?? null;

        if ($c === null) {
            return null;
        }

        $cob = app(CobranzaService::class);
        $hoy = $this->hoy();
        $party = DB::table('parties')->where('numero_documento', $c['ruc'])->first(['id', 'es_agente_retencion']);
        $contacto = $party ? (app(PartiesService::class)->contactosVigentes((int) $party->id)[0]->etiqueta ?? null) : null;
        $llega = '0.00';

        foreach ($c['facturas'] as &$f) {
            $m = Comprobante::query()->findOrFail($f['id']);
            $d = $cob->desglose($m);
            $tc = $f['moneda'] === 'PEN' ? '1' : (string) $m->tipo_cambio;
            $llega = bcadd($llega, bcmul(bcsub($d['llega'], bcsub((string) $m->total, (string) $m->saldo, 2), 2), $tc, 2), 2);
            $val = $f['valorizacion_id'] ? DB::table('valorizaciones')->where('id', $f['valorizacion_id'])->value('numero') : null;
            $f['detalle'] = implode(' · ', array_filter([$val ? 'Valorización '.$val : null, $f['contrato'] ? 'contrato '.$f['contrato'] : null, 'emitida el '.self::fecha($f['emision'])]));
            $f['requisitos'] = $cob->requisitos($f['id']);
            $f['escalera'] = $this->escalera($d, $f['moneda']);
            $f['mef'] = $f['publico'] ? $cob->datosConsulta($m) : null;
        }

        unset($f);
        $anio = $this->cobrados($hoy->startOfYear(), $hoy, $clave);

        return $c + [
            'agente' => (bool) ($party->es_agente_retencion ?? false), 'contacto' => $contacto, 'llega' => $llega,
            'cobradoAnio' => $anio['monto'], 'cobradasAnio' => $anio['n'], 'promedio' => $cob->diasPromedio($c['ruc']),
            'linea' => $this->lineaDeTiempo(array_column($c['facturas'], 'id'), count($c['facturas']) > 1),
        ];
    }

    /** De lo facturado a lo que llega: total, lo que se descuenta y lo que llega (lo ya cobrado no cuenta). */
    private function escalera(array $d, string $moneda): array
    {
        $s = fn ($m): string => number_format((float) $m, 2);
        $filas = [['Total de la factura (con IGV)', $s($d['total']), '']];

        foreach ([['nota', 'Nota de crédito'], ['detraccion', 'Detracción (a su cuenta del Banco de la Nación)'], ['retencion', 'Retención del IGV (3 %)'],
            ['penalidad', $d['penalidad_detalle'] ?: 'Penalidad'], ['garantia', 'Garantía retenida (10 %)']] as [$k, $concepto]) {
            if (bccomp(ltrim((string) $d[$k], '-'), '0', 2) > 0) {
                $filas[] = [$concepto, '− '.$s(ltrim((string) $d[$k], '-')), 'menos'];
            }
        }

        $filas[] = ['Llega a la cuenta'.($moneda === 'PEN' ? '' : ' (US$)'), $s($d['llega']), 'llega'];

        return $filas;
    }

    /** Las gestiones de las facturas del cliente y los cambios de fase, lo último primero. */
    private function lineaDeTiempo(array $ids, bool $conFactura): array
    {
        $hoy = $this->hoy();
        $nombres = app(CobranzaService::class)->tiposDeGestion();
        $series = DB::table('comprobantes')->whereIn('id', $ids)->pluck('serie_numero', 'id');
        $items = [];

        foreach (DB::table('cobranza_gestiones as g')->leftJoin('motivos_no_pago as m', 'm.id', '=', 'g.motivo_no_pago_id')->whereIn('g.comprobante_id', $ids)->get(['g.*', 'm.nombre as motivo']) as $g) {
            $f = CarbonImmutable::parse($g->fecha);
            $prox = match (true) {
                $g->compromiso_fecha !== null => 'pagar el '.self::dia(CarbonImmutable::parse($g->compromiso_fecha)).($g->compromiso_estado === 'incumplido' ? ' (no cumplió)' : ($g->compromiso_estado === 'cumplido' ? ' (cumplió)' : '')),
                ($g->proximo_fecha ?? null) !== null => self::dia(CarbonImmutable::parse($g->proximo_fecha)),
                default => null,
            };
            $items[] = ['orden' => $g->fecha.' '.($g->created_at ?? '').' g'.$g->id, 'tipo' => $nombres[$g->tipo] ?? ucfirst((string) $g->tipo),
                'cuando' => $f->isSameDay($hoy) && $g->created_at ? 'hoy, '.CarbonImmutable::parse($g->created_at)->timezone('America/Lima')->format('H:i') : self::fecha($f),
                'texto' => ($conFactura ? $series[$g->comprobante_id].': ' : '').$g->nota, 'motivo' => $g->motivo, 'prox' => $prox,
                'tono' => $g->compromiso_estado === 'incumplido' ? 'coral' : ($g->motivo ? 'ambar' : 'turquesa')];
        }

        // De las fases, solo el último cambio de cada factura (dónde quedó): el resto se ve en su tira.
        $fases = DB::table('siaf_fases as s')->join('comprobantes as c', 'c.id', '=', 's.comprobante_id')->whereIn('s.comprobante_id', $ids)->orderBy('s.fecha')->get(['s.*', 'c.expediente_siaf', 'c.serie_numero']);

        foreach ($fases->groupBy('comprobante_id')->map(fn ($g) => $g->sortBy(fn ($s) => array_search($s->fase, array_keys(CobranzaService::FASES), true))->last()) as $s) {
            $f = CarbonImmutable::parse($s->fecha);
            $items[] = ['orden' => $s->fecha.' f'.$s->fase, 'tipo' => $s->origen === 'manual' ? 'Fase anotada' : 'Cambió en el MEF', 'cuando' => self::fecha($f),
                'texto' => ($s->expediente_siaf ? 'El expediente '.$s->expediente_siaf : 'La factura '.$s->serie_numero).' pasó a '.mb_strtolower(CobranzaService::FASES[$s->fase]).'.',
                'motivo' => null, 'prox' => null, 'tono' => 'azul'];
        }

        usort($items, fn (array $a, array $b): int => strcmp($b['orden'], $a['orden']));

        return array_slice($items, 0, 30);
    }
}
