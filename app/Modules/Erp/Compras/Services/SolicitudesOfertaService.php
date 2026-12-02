<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Models\CuadroComparativo;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 10.2 (ficha t3-compras, MV-109): la solicitud de oferta. Cada proveedor elegido recibe un enlace único,
 * sin cuenta, que vence con el plazo; ve los ítems del cuadro y llena precio, plazo, condiciones y un PDF opcional. Lo
 * enviado entra solo al cuadro como su oferta (y la reemplaza si la vuelve a enviar, hasta el límite de envíos). En el
 * MVP el enlace se copia a mano para mandarlo por correo o WhatsApp: el envío automático es un punto de extensión.
 */
final class SolicitudesOfertaService
{
    public const PARAMETRO_ENVIOS = 'compras.envios_por_enlace';

    /**
     * @param  list<int>  $proveedores
     * @return list<string> los enlaces creados
     */
    public function pedir(int $cuadroId, array $proveedores, CarbonImmutable $vence): array
    {
        $cuadro = CuadroComparativo::query()->findOrFail($cuadroId);

        if ($cuadro->estado !== 'abierto') {
            throw new RuntimeException('El cuadro ya se adjudicó.');
        }

        if ($vence->lte(Calendario::ahora())) {
            throw new RuntimeException('El plazo para responder tiene que ser futuro.');
        }

        $enlaces = [];

        foreach (array_unique($proveedores) as $p) {
            if (DB::table('solicitudes_oferta')->where('cuadro_id', $cuadroId)->where('proveedor_party_id', $p)->exists()) {
                continue;
            }

            $token = Str::random(40);
            DB::table('solicitudes_oferta')->insert(['cuadro_id' => $cuadroId, 'proveedor_party_id' => $p, 'token' => $token, 'enviada_at' => Calendario::ahora(), 'vence_at' => $vence,
                'created_by' => auth()->id(), 'created_at' => now()]);
            $enlaces[] = self::enlace($token);
        }

        return $enlaces;
    }

    public static function enlace(string $token): string
    {
        return url('/oferta/'.$token);
    }

    /**
     * El estado de cada solicitud del cuadro.
     *
     * @return list<array<string, mixed>>
     */
    public function delCuadro(int $cuadroId): array
    {
        return DB::table('solicitudes_oferta as s')->join('parties as p', 'p.id', '=', 's.proveedor_party_id')->where('s.cuadro_id', $cuadroId)->orderBy('s.id')
            ->get(['s.*', 'p.razon_social'])->map(fn (object $s): array => (array) $s + ['enlace' => self::enlace($s->token),
                'vencida' => $s->respondida_at === null && CarbonImmutable::parse($s->vence_at)->lt(Calendario::ahora())])->all();
    }

    /** «Recordar»: queda anotado; el mensaje se manda a mano con el mismo enlace. */
    public function recordar(int $solicitudId): string
    {
        $s = DB::table('solicitudes_oferta')->where('id', $solicitudId)->first() ?? throw new RuntimeException('La solicitud no existe.');
        DB::table('solicitudes_oferta')->where('id', $solicitudId)->update(['recordada_at' => Calendario::ahora()]);

        return self::enlace($s->token);
    }

    /**
     * Lo que ve el proveedor: los ítems del cuadro agrupados (el mismo ítem de varias obras va en una fila con la cantidad
     * sumada) y su oferta anterior si ya respondió.
     *
     * @return array<string, mixed>
     */
    public function formulario(string $token): array
    {
        $s = DB::table('solicitudes_oferta as s')->join('parties as p', 'p.id', '=', 's.proveedor_party_id')->join('cuadros_comparativos as c', 'c.id', '=', 's.cuadro_id')
            ->where('s.token', $token)->first(['s.*', 'p.razon_social', 'c.estado as cuadro_estado', 'c.codigo as cuadro_codigo']);

        if ($s === null) {
            throw new RuntimeException('El enlace no existe.');
        }

        $previos = [];
        $cot = $s->cotizacion_id === null ? null : DB::table('cuadro_cotizaciones')->where('id', $s->cotizacion_id)->first();

        if ($cot !== null) {
            foreach (DB::table('cuadro_precios')->where('cotizacion_id', $cot->id)->get() as $p) {
                $previos[$p->requerimiento_linea_id] = $p->precio_unitario;
            }
        }

        $items = [];

        foreach ($this->grupos($s->cuadro_id) as $clave => $g) {
            $items[] = $g + ['clave' => $clave, 'precio' => isset($previos[$g['lineas'][0]]) ? bcadd((string) $previos[$g['lineas'][0]], '0', 2) : null];
        }

        $limite = app(ParametrosService::class)->entero(self::PARAMETRO_ENVIOS);

        return ['solicitud' => $s, 'items' => $items, 'cotizacion' => $cot, 'limite' => $limite,
            'abierta' => $s->cuadro_estado === 'abierto' && CarbonImmutable::parse($s->vence_at)->gte(Calendario::ahora()) && $s->envios < $limite];
    }

    /**
     * Las líneas del cuadro, agrupadas por ítem del catálogo (o una por línea si no tiene ítem).
     *
     * @return array<string, array{descripcion: string, especificacion: ?string, unidad: string, cantidad: string, lineas: list<int>}>
     */
    public function grupos(int $cuadroId): array
    {
        $grupos = [];

        foreach (DB::table('requerimiento_lineas as l')->leftJoin('productos as p', 'p.id', '=', 'l.producto_id')->leftJoin('unidades_medida as u', 'u.id', '=', 'l.unidad_medida_id')
            ->where('l.cuadro_id', $cuadroId)->orderBy('l.id')->get(['l.id', 'l.producto_id', 'l.descripcion', 'l.cantidad', 'p.descripcion as producto', 'p.marca', 'p.modelo', 'u.codigo as unidad']) as $l) {
            $clave = $l->producto_id === null ? 'l'.$l->id : 'p'.$l->producto_id;
            $grupos[$clave] ??= ['descripcion' => (string) ($l->producto ?? $l->descripcion), 'especificacion' => trim(((string) $l->marca).' '.((string) $l->modelo)) ?: null, 'unidad' => (string) $l->unidad, 'cantidad' => '0', 'lineas' => []];
            $grupos[$clave]['cantidad'] = bcadd($grupos[$clave]['cantidad'], (string) $l->cantidad, 3);
            $grupos[$clave]['lineas'][] = (int) $l->id;
        }

        return $grupos;
    }

    /**
     * El proveedor envía: su oferta entra sola al cuadro (o reemplaza la anterior).
     *
     * @param  array<string, string>  $precios  clave del grupo => precio unitario
     */
    public function responder(string $token, array $precios, int $plazoDias, string $condiciones, ?UploadedFile $pdf): void
    {
        DB::transaction(function () use ($token, $precios, $plazoDias, $condiciones, $pdf): void {
            $f = $this->formulario($token);
            $s = $f['solicitud'];

            if (! $f['abierta']) {
                throw new RuntimeException($s->envios >= $f['limite'] ? 'Ya se enviaron las ofertas permitidas con este enlace.' : 'La solicitud ya cerró.');
            }

            if ($plazoDias < 0 || $plazoDias > 365) {
                throw new RuntimeException('El plazo de entrega va en días, de 0 a 365.');
            }

            $porLinea = [];

            foreach ($f['items'] as $g) {
                $precio = str_replace(',', '', trim((string) ($precios[$g['clave']] ?? '')));

                if (preg_match('/^\d{1,10}(\.\d{1,4})?$/', $precio) !== 1 || bccomp($precio, '0', 4) <= 0) {
                    throw new RuntimeException("Falta el precio de «{$g['descripcion']}».");
                }

                foreach ($g['lineas'] as $lineaId) {
                    $porLinea[$lineaId] = $precio;
                }
            }

            $ruta = $pdf?->store('ofertas-proveedor', 'local');
            $formaPago = Str::limit(trim(explode('·', $condiciones)[0]) ?: 'Según condiciones', 77);

            if ($f['cotizacion'] !== null) {
                DB::table('cuadro_precios')->where('cotizacion_id', $f['cotizacion']->id)->delete();
                DB::table('cuadro_cotizaciones')->where('id', $f['cotizacion']->id)->update(['plazo_dias' => $plazoDias, 'forma_pago' => $formaPago, 'condiciones' => Str::limit($condiciones, 297),
                    'pdf_ruta' => $ruta ?? $f['cotizacion']->pdf_ruta, 'respondida_at' => Calendario::ahora()]);

                foreach ($porLinea as $lineaId => $precio) {
                    DB::table('cuadro_precios')->insert(['cotizacion_id' => $f['cotizacion']->id, 'requerimiento_linea_id' => $lineaId, 'precio_unitario' => $precio]);
                }

                $cotId = $f['cotizacion']->id;
            } else {
                $cotId = app(ComprasService::class)->agregarCotizacion($s->cuadro_id, $s->proveedor_party_id, $plazoDias, $formaPago, null, $porLinea, Str::limit($condiciones, 297), $ruta)->id;
            }

            DB::table('solicitudes_oferta')->where('id', $s->id)->update(['respondida_at' => Calendario::ahora(), 'cotizacion_id' => $cotId, 'envios' => $s->envios + 1]);
        });
    }
}
