<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): la calificación del proveedor sale sola de lo registrado en 12 meses:
 * entregas a tiempo (última recepción contra la fecha pactada original: una nueva fecha no borra el atraso), atraso
 * promedio, devoluciones por fallas, precio contra el promedio de los demás y lo comprado. Se resume en estrellas.
 */
final class ProveedoresService
{
    /** @var array<int, array<string, mixed>> */
    private array $cache = [];

    /**
     * @return array{ordenes: int, entregadas: int, a_tiempo: ?int, atraso_promedio: ?string, devoluciones: int, precio_vs_promedio: ?string, comprado: string, estrellas: ?float, comentarios: list<array<string, mixed>>}
     */
    public function calificacion(int $partyId): array
    {
        if (isset($this->cache[$partyId])) {
            return $this->cache[$partyId];
        }

        $desde = CarbonImmutable::parse(Calendario::hoy())->subYear()->toDateString();
        $ordenes = DB::table('ordenes')->where('proveedor_party_id', $partyId)->where('estado', '!=', 'anulada')->where('estado', '!=', 'borrador')->where('fecha', '>=', $desde)->get(['id', 'estado', 'entrega_original', 'entrega_pactada']);
        $entregadas = 0;
        $aTiempo = 0;
        $atrasos = '0';

        foreach ($ordenes->where('estado', 'recibida') as $o) {
            $pactada = $o->entrega_original ?? $o->entrega_pactada;
            $recibida = DB::table('recepciones')->where('orden_id', $o->id)->max('fecha');

            if ($pactada === null || $recibida === null) {
                continue;
            }

            $entregadas++;
            $dias = max(0, (int) CarbonImmutable::parse($pactada)->diffInDays(CarbonImmutable::parse($recibida), false));
            $aTiempo += $dias === 0 ? 1 : 0;
            $atrasos = bcadd($atrasos, (string) $dias, 0);
        }

        $devoluciones = (int) DB::table('devoluciones_proveedor as d')->join('ordenes as o', 'o.id', '=', 'd.orden_id')
            ->where('o.proveedor_party_id', $partyId)->where('d.fecha', '>=', $desde)->count();
        $comprado = (string) (DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->where('o.proveedor_party_id', $partyId)
            ->whereNotIn('o.estado', ['anulada', 'borrador'])->where('o.fecha', '>=', $desde)->sum('l.subtotal') ?: '0');

        $r = [
            'ordenes' => $ordenes->count(),
            'entregadas' => $entregadas,
            'a_tiempo' => $entregadas === 0 ? null : (int) round($aTiempo * 100 / $entregadas),
            'atraso_promedio' => $entregadas === 0 ? null : bcdiv($atrasos, (string) $entregadas, 1),
            'devoluciones' => $devoluciones,
            'precio_vs_promedio' => $this->precioContraPromedio($partyId, $desde),
            'comprado' => bcadd($comprado, '0', 2),
            'comentarios' => DB::table('proveedor_comentarios as c')->leftJoin('users as u', 'u.id', '=', 'c.created_by')->where('c.party_id', $partyId)->orderByDesc('c.id')->limit(5)
                ->get(['c.comentario', 'c.created_at', 'u.name'])->map(fn (object $c): array => (array) $c)->all(),
        ];
        $r['estrellas'] = $this->estrellas($r);

        return $this->cache[$partyId] = $r;
    }

    /**
     * Supuesto (ficha): parte de las entregas a tiempo (1 a 5 estrellas), media estrella menos por cada devolución por
     * fallas (hasta 1.5) y media menos si su precio está más de 5 % sobre el promedio de los demás. Sin entregas medidas, 3.
     */
    private function estrellas(array $r): ?float
    {
        if ($r['ordenes'] === 0) {
            return null;
        }

        $base = $r['a_tiempo'] === null ? 3.0 : 1 + 4 * $r['a_tiempo'] / 100;
        $base -= min(1.5, 0.5 * $r['devoluciones']);
        $base -= $r['precio_vs_promedio'] !== null && (float) $r['precio_vs_promedio'] > 5 ? 0.5 : 0;

        return max(1.0, min(5.0, round($base * 2) / 2));
    }

    /** Su precio contra el promedio de lo pagado a los demás por los mismos ítems, en % (positivo: más caro). */
    private function precioContraPromedio(int $partyId, string $desde): ?string
    {
        $suyos = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->where('o.proveedor_party_id', $partyId)->whereNotNull('l.producto_id')
            ->whereNotIn('o.estado', ['anulada', 'borrador'])->where('o.fecha', '>=', $desde)->groupBy('l.producto_id')->selectRaw('l.producto_id, avg(l.precio_unitario) as p')->get();
        $suma = 0.0;
        $n = 0;

        foreach ($suyos as $s) {
            $otros = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->where('l.producto_id', $s->producto_id)->where('o.proveedor_party_id', '!=', $partyId)
                ->whereNotIn('o.estado', ['anulada', 'borrador'])->avg('l.precio_unitario');
            $ofertas = DB::table('cuadro_precios as cp')->join('cuadro_cotizaciones as c', 'c.id', '=', 'cp.cotizacion_id')->join('requerimiento_lineas as rl', 'rl.id', '=', 'cp.requerimiento_linea_id')
                ->where('rl.producto_id', $s->producto_id)->where('c.proveedor_party_id', '!=', $partyId)->avg('cp.precio_unitario');
            $promedio = $otros ?? $ofertas;

            if ($promedio !== null && (float) $promedio > 0) {
                $suma += ((float) $s->p - (float) $promedio) / (float) $promedio * 100;
                $n++;
            }
        }

        return $n === 0 ? null : number_format($suma / $n, 1, '.', '');
    }

    public function comentar(int $partyId, string $comentario): void
    {
        if (trim($comentario) === '') {
            throw new RuntimeException('Escribe el comentario.');
        }

        DB::table('proveedor_comentarios')->insert(['party_id' => $partyId, 'comentario' => trim($comentario), 'created_by' => auth()->id(), 'created_at' => now()]);
        unset($this->cache[$partyId]);
    }

    /** «★★★★☆» con media estrella como «½». */
    public static function dibujo(?float $estrellas): string
    {
        if ($estrellas === null) {
            return '—';
        }

        $llenas = (int) floor($estrellas);

        return str_repeat('★', $llenas).($estrellas - $llenas >= 0.5 ? '½' : '').str_repeat('☆', 5 - $llenas - ($estrellas - $llenas >= 0.5 ? 1 : 0));
    }
}
