<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Models\Orden;
use App\Modules\Erp\Compras\Models\OrdenLinea;
use App\Modules\Erp\Compras\Models\OrdenVersion;
use App\Modules\Erp\Compras\Models\OrdenVersionLinea;
use App\Modules\Erp\Compras\Models\RequerimientoLinea;
use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Observación 23.6 (MV-205): las versiones de una orden de compra. Modificar una orden aprobada crea la versión
 * siguiente en borrador (mismo número), con los datos de la vigente; la vigente no se edita y sigue mandando
 * (recepciones, comprometido, lo que tiene el proveedor) hasta que la nueva se apruebe. Toda versión pasa por la misma
 * aprobación (la regla de firmas de MV-145), aunque solo cambie la fecha. Ninguna versión deja una línea por debajo de
 * lo ya recibido ni quita una línea con recepciones. Al aprobarse, la nueva queda vigente, la anterior «reemplazada» y
 * el comprometido de cada partida pasa al monto de la nueva. La aprobada se envía al proveedor con un botón (correo
 * armado, nada automático) y queda en su historia.
 */
final class VersionesOrdenService
{
    public const string PERMISO_MODIFICAR = 'erp.compras.modificar-orden';

    public const string PERMISO_ENVIAR = 'erp.compras.enviar-orden';

    public const array ESTADOS = ['borrador' => 'Borrador', 'por_aprobar' => 'Por aprobar', 'vigente' => 'Vigente', 'reemplazada' => 'Reemplazada'];

    /** El tono de la etiqueta del estado de la orden (ficha y portadas). */
    public const array TONO_ORDEN = ['borrador' => 'ambar', 'aprobada' => 'acento', 'recibida_parcial' => 'acento', 'recibida' => 'verde', 'anulada' => 'gris'];

    public const string IGV = '0.18';

    /** La versión que manda hoy (la crea, copia de la orden, si la orden nunca tuvo versiones). */
    public function vigente(Orden $orden): OrdenVersion
    {
        $v = $orden->versiones()->where('numero', $orden->version)->first() ?? $this->primera($orden);

        // La versión 1 que nació por aprobar queda vigente cuando la orden se aprueba (como siempre, en Compras).
        if ($v->estado === 'por_aprobar' && $orden->estado !== 'borrador') {
            $v->update(['estado' => 'vigente', 'aprobado_por' => $orden->aprobado_por, 'aprobado_at' => $orden->aprobado_at]);
        }

        return $v;
    }

    /** La versión en curso (borrador o por aprobar), si hay. */
    public function enCurso(Orden $orden): ?OrdenVersion
    {
        return $orden->versiones()->whereIn('estado', ['borrador', 'por_aprobar'])->reorder('numero', 'desc')->first();
    }

    /** Todas, de la última a la primera (con la 1 creada si faltaba). */
    public function todas(Orden $orden): array
    {
        $this->vigente($orden);

        return $orden->versiones()->with('lineas')->reorder('numero', 'desc')->get()->all();
    }

    /**
     * Modificar una orden aprobada: nace la versión siguiente en borrador con los cambios.
     *
     * @param  array{motivo: string, entrega_pactada: ?string, lugar_entrega: ?string, forma_pago: ?string, lineas: list<array<string, mixed>>}  $datos
     */
    public function modificar(int $ordenId, array $datos): OrdenVersion
    {
        return DB::transaction(function () use ($ordenId, $datos): OrdenVersion {
            $orden = Orden::query()->with('lineas')->lockForUpdate()->findOrFail($ordenId);

            if (! in_array($orden->estado, ['aprobada', 'recibida_parcial'], true)) {
                throw new RuntimeException("La orden {$orden->codigo} está ".mb_strtolower(ComprasService::ESTADOS_ORDEN[$orden->estado]).': solo se modifica una orden aprobada que no se recibió completa.');
            }

            if ($this->enCurso($orden) !== null) {
                throw new RuntimeException("La orden {$orden->codigo} ya tiene una versión en curso: corrígela o apruébala antes de abrir otra.");
            }

            $vigente = $this->vigente($orden);
            $v = OrdenVersion::query()->create(['orden_id' => $orden->id, 'numero' => (int) $orden->versiones()->max('numero') + 1, 'estado' => 'borrador']);
            $this->guardar($orden, $v, $datos);

            if ($this->comparar($v, $vigente)['n'] === 0) {
                throw new RuntimeException('La versión nueva no cambia nada frente a la vigente.');
            }

            return $v;
        });
    }

    /** Corrige la versión en borrador (también después de observada). */
    public function corregir(int $versionId, array $datos): OrdenVersion
    {
        return DB::transaction(function () use ($versionId, $datos): OrdenVersion {
            $v = OrdenVersion::query()->lockForUpdate()->findOrFail($versionId);

            if ($v->estado !== 'borrador') {
                throw new RuntimeException("La versión {$v->numero} ya no está en borrador.");
            }

            $orden = Orden::query()->with('lineas')->findOrFail($v->orden_id);
            $v->lineas()->delete();
            $this->guardar($orden, $v, $datos);

            return $v->refresh();
        });
    }

    public function enviarAAprobar(int $versionId): OrdenVersion
    {
        $v = OrdenVersion::query()->findOrFail($versionId);

        if ($v->estado !== 'borrador') {
            throw new RuntimeException("La versión {$v->numero} ya no está en borrador.");
        }

        $v->update(['estado' => 'por_aprobar', 'enviada_aprobar_at' => Calendario::ahora(), 'observacion' => null]);

        return $v;
    }

    /** «Observar»: vuelve a borrador con lo que hay que corregir. */
    public function observar(int $versionId, string $comentario): OrdenVersion
    {
        if (trim($comentario) === '') {
            throw new RuntimeException('Observar exige decir qué corregir.');
        }

        $v = OrdenVersion::query()->findOrFail($versionId);

        if ($v->estado !== 'por_aprobar') {
            throw new RuntimeException("La versión {$v->numero} no está por aprobar.");
        }

        $v->update(['estado' => 'borrador', 'observacion' => trim($comentario)]);

        return $v;
    }

    /** Lo que excede cada partida con lo que sube esta versión: [código => exceso]. */
    public function excesos(OrdenVersion $v): array
    {
        $orden = Orden::query()->with('lineas')->findOrFail($v->orden_id);
        $sube = [];

        foreach ($v->lineas as $l) {
            if ($l->partida_control_id === null) {
                continue;
            }

            $antes = $l->orden_linea_id === null ? '0' : (string) ($orden->lineas->firstWhere('id', $l->orden_linea_id)?->subtotal ?? '0');
            $sube[$l->partida_control_id] = bcadd($sube[$l->partida_control_id] ?? '0', bcsub((string) $l->subtotal, $antes, 2), 2);
        }

        $excesos = [];

        foreach ($sube as $partidaId => $monto) {
            $p = DB::table('partidas_control')->where('id', $partidaId)->first(['codigo', 'es_no_presupuestado']);
            $disponible = app(PartidasService::class)->saldo($partidaId)->disponible;

            if (bccomp($monto, '0', 2) > 0 && ! $p->es_no_presupuestado && bccomp($monto, $disponible, 2) > 0) {
                $excesos[$p->codigo] = bcsub($monto, $disponible, 2);
            }
        }

        return $excesos;
    }

    /**
     * «Aprobar versión N»: la misma regla de firmas; la nueva queda vigente, la anterior reemplazada y el comprometido de
     * cada partida pasa al monto de la nueva (línea por línea, por el servicio de imputaciones).
     */
    public function aprobar(int $versionId, ?string $motivoExceso, User $quien): OrdenVersion
    {
        return DB::transaction(function () use ($versionId, $motivoExceso, $quien): OrdenVersion {
            $v = OrdenVersion::query()->with('lineas')->lockForUpdate()->findOrFail($versionId);
            $orden = Orden::query()->with('lineas')->lockForUpdate()->findOrFail($v->orden_id);

            if ($v->estado !== 'por_aprobar') {
                throw new RuntimeException("La versión {$v->numero} no está por aprobar.");
            }

            $this->revisarRecibido($orden, array_map(fn (OrdenVersionLinea $l): array => ['orden_linea_id' => $l->orden_linea_id, 'cantidad' => (string) $l->cantidad, 'descripcion' => $l->descripcion], $v->lineas->all()));
            app(ComprasService::class)->revisarAprobador("{$orden->codigo} (versión {$v->numero})", $this->total($v), $orden->proyecto_id, $quien);
            $excesos = $this->excesos($v);

            if ($excesos !== [] && trim((string) $motivoExceso) === '') {
                throw new RuntimeException(implode(', ', array_map(fn (string $c, string $m): string => "excede {$c} en S/ ".number_format((float) $m, 2), array_keys($excesos), $excesos)).': la aprobación exige motivo.');
            }

            $imputaciones = app(ImputacionService::class);
            $quedan = [];

            foreach ($v->lineas as $vl) {
                $ol = $vl->orden_linea_id === null ? null : $orden->lineas->firstWhere('id', $vl->orden_linea_id);

                if ($ol === null) {
                    $ol = $orden->lineas()->create(['requerimiento_linea_id' => $vl->requerimiento_linea_id, 'producto_id' => $vl->producto_id, 'descripcion' => $vl->descripcion,
                        'unidad_medida_id' => $vl->unidad_medida_id, 'cantidad' => $vl->cantidad, 'precio_unitario' => $vl->precio_unitario, 'subtotal' => $vl->subtotal,
                        'partida_control_id' => $vl->partida_control_id, 'centro_costo_id' => $vl->centro_costo_id, 'comentario' => "Versión {$v->numero}"]);
                    $vl->update(['orden_linea_id' => $ol->id]);

                    if ($ol->partida_control_id !== null || $ol->centro_costo_id !== null) {
                        app(ComprasService::class)->comprometer($ol, (string) $ol->subtotal);
                    }

                    if ($vl->requerimiento_linea_id !== null) {
                        RequerimientoLinea::query()->where('id', $vl->requerimiento_linea_id)->whereIn('estado', ['pendiente', 'en_cuadro'])->update(['estado' => 'ordenada', 'atencion' => 'compra']);
                    }
                } else {
                    $delta = bcsub((string) $vl->subtotal, (string) $ol->subtotal, 2);

                    if (bccomp($delta, '0', 2) !== 0 && $imputaciones->de($ol) !== null) {
                        $imp = $imputaciones->de($ol);

                        if (bccomp((string) $vl->subtotal, (string) $imp->monto_ejecutado, 2) < 0) {
                            throw new RuntimeException("{$ol->descripcion}: el nuevo total (S/ ".number_format((float) $vl->subtotal, 2).') queda por debajo de lo ya ejecutado (S/ '.number_format((float) $imp->monto_ejecutado, 2).').');
                        }

                        $imputaciones->mover($ol, MomentoImputacion::Comprometido, $delta);
                    }

                    $ol->update(['descripcion' => $vl->descripcion, 'cantidad' => $vl->cantidad, 'precio_unitario' => $vl->precio_unitario, 'subtotal' => $vl->subtotal]);
                }

                $quedan[] = (int) $ol->id;
            }

            // Las líneas que la versión quita (nunca con recepciones): se libera su comprometido.
            foreach ($orden->lineas->whereNotIn('id', $quedan) as $ol) {
                if (($imp = $imputaciones->de($ol)) !== null) {
                    $imp->delete();
                }

                if ($ol->requerimiento_linea_id !== null && ! OrdenLinea::query()->where('requerimiento_linea_id', $ol->requerimiento_linea_id)->where('id', '!=', $ol->id)->exists()) {
                    RequerimientoLinea::query()->where('id', $ol->requerimiento_linea_id)->update(['estado' => 'pendiente']);
                }

                DB::table('orden_version_lineas')->where('orden_linea_id', $ol->id)->update(['orden_linea_id' => null]);
                $ol->delete();
            }

            OrdenVersion::query()->where('orden_id', $orden->id)->where('estado', 'vigente')->update(['estado' => 'reemplazada', 'reemplazada_at' => Calendario::ahora()]);
            $v->update(['estado' => 'vigente', 'aprobado_por' => $quien->id, 'aprobado_at' => Calendario::ahora(), 'motivo_exceso' => $excesos === [] ? null : $motivoExceso]);

            $lineas = $orden->lineas()->get();
            $completa = $lineas->every(fn (OrdenLinea $l): bool => bccomp((string) $l->cantidad_recibida, (string) $l->cantidad, 3) >= 0);
            $alguna = $lineas->contains(fn (OrdenLinea $l): bool => bccomp((string) $l->cantidad_recibida, '0', 3) > 0);
            $orden->update(['version' => $v->numero, 'entrega_pactada' => $v->entrega_pactada?->toDateString(), 'lugar_entrega' => $v->lugar_entrega, 'forma_pago' => $v->forma_pago,
                'estado' => $completa ? 'recibida' : ($alguna ? 'recibida_parcial' : 'aprobada'), 'aprobado_por' => $quien->id, 'aprobado_at' => Calendario::ahora()]);

            return $v->refresh();
        });
    }

    /** «Enviar al proveedor»: queda en la historia y devuelve el correo armado (`mailto:`) con el asunto y el enlace. */
    public function enviarAlProveedor(int $versionId): string
    {
        $v = OrdenVersion::query()->findOrFail($versionId);
        $orden = Orden::query()->findOrFail($v->orden_id);

        if ($v->estado !== 'vigente') {
            throw new RuntimeException('Solo se envía al proveedor la versión vigente (aprobada).');
        }

        $v->update(['enviada_proveedor_at' => Calendario::ahora()]);
        $correo = $this->correoProveedor($orden) ?? '';
        $asunto = "Orden de compra {$orden->codigo} · versión {$v->numero}";
        $cuerpo = "Estimados {$orden->proveedor_nombre}:\n\nLes enviamos la orden {$orden->codigo}, versión {$v->numero}"
            .($v->numero > 1 ? ', que reemplaza a la versión anterior' : '').'. Total S/ '.number_format((float) $this->totalConIgv($v), 2).' (con IGV)'
            .($v->entrega_pactada === null ? '' : ', entrega el '.$v->entrega_pactada->format('d/m/Y')).".\n\nLa orden: ".url('/ordenes/'.$orden->id.'?version='.$v->numero)."\n\nSaludos,\nTechquk";

        return 'mailto:'.rawurlencode($correo).'?subject='.rawurlencode($asunto).'&body='.rawurlencode($cuerpo);
    }

    public function correoProveedor(Orden $orden): ?string
    {
        if ($orden->proveedor_party_id === null) {
            return null;
        }

        return DB::table('party_contactos')->where('party_id', $orden->proveedor_party_id)->whereNotNull('email')->orderByDesc('es_principal')->value('email')
            ?? DB::table('parties')->where('id', $orden->proveedor_party_id)->value('email');
    }

    public function total(OrdenVersion $v): string
    {
        return array_reduce($v->lineas->all(), fn (string $t, OrdenVersionLinea $l): string => bcadd($t, (string) $l->subtotal, 2), '0.00');
    }

    public function totalConIgv(OrdenVersion $v): string
    {
        return bcadd($this->total($v), $this->igv($this->total($v)), 2);
    }

    public function igv(string $subtotal): string
    {
        return bcadd(bcmul($subtotal, self::IGV, 4), '0.005', 2);
    }

    /**
     * «Comparar con la versión anterior»: cada línea con lo de antes y lo de ahora, las nuevas y las quitadas, la
     * fecha, cuántos cambios hay y cuánto sube o baja el total.
     *
     * @return array{lineas: list<array<string, mixed>>, n: int, chips: array<string, int>, fecha: ?array{antes: ?CarbonImmutable, ahora: ?CarbonImmutable}, antes: string, ahora: string, diferencia: string, pct: ?string, otros: list<string>}
     */
    public function comparar(OrdenVersion $v, ?OrdenVersion $anterior): array
    {
        $v->load('lineas');
        $anterior?->load('lineas');
        $lineas = [];
        $chips = ['cantidad' => 0, 'precio' => 0, 'nueva' => 0, 'quitada' => 0];
        $usadas = [];

        foreach ($v->lineas as $l) {
            $a = $anterior === null || $l->orden_linea_id === null ? null : $anterior->lineas->firstWhere('orden_linea_id', $l->orden_linea_id);
            $nueva = $anterior !== null && $a === null;
            $cambiaCant = $a !== null && bccomp((string) $a->cantidad, (string) $l->cantidad, 3) !== 0;
            $cambiaPu = $a !== null && bccomp((string) $a->precio_unitario, (string) $l->precio_unitario, 4) !== 0;
            $chips['cantidad'] += (int) $cambiaCant;
            $chips['precio'] += (int) $cambiaPu;
            $chips['nueva'] += (int) $nueva;

            if ($a !== null) {
                $usadas[] = $a->id;
            }

            $lineas[] = ['l' => $l, 'estado' => $nueva ? 'nueva' : 'igual', 'cantAntes' => $cambiaCant ? (string) $a->cantidad : null, 'puAntes' => $cambiaPu ? (string) $a->precio_unitario : null];
        }

        foreach ($anterior?->lineas ?? [] as $a) {
            if (! in_array($a->id, $usadas, true)) {
                $chips['quitada']++;
                $lineas[] = ['l' => $a, 'estado' => 'quitada', 'cantAntes' => null, 'puAntes' => null];
            }
        }

        $cambiaFecha = $anterior !== null && $anterior->entrega_pactada?->toDateString() !== $v->entrega_pactada?->toDateString();
        $otros = $anterior === null ? [] : array_values(array_filter([
            $anterior->forma_pago !== $v->forma_pago ? 'Forma de pago' : null,
            $anterior->lugar_entrega !== $v->lugar_entrega ? 'Lugar de entrega' : null,
        ]));
        $antes = $anterior === null ? $this->totalConIgv($v) : $this->totalConIgv($anterior);
        $ahora = $this->totalConIgv($v);
        $dif = bcsub($ahora, $antes, 2);

        return ['lineas' => $lineas, 'chips' => $chips, 'otros' => $otros, 'fecha' => $cambiaFecha ? ['antes' => $anterior->entrega_pactada, 'ahora' => $v->entrega_pactada] : null,
            'n' => array_sum($chips) + (int) $cambiaFecha + count($otros), 'antes' => $antes, 'ahora' => $ahora, 'diferencia' => $dif,
            'pct' => bccomp($antes, '0', 2) > 0 ? bcmul(bcdiv($dif, $antes, 6), '100', 1) : null];
    }

    /**
     * Las firmas de la versión (MV-145): quién debe firmar según su monto y si ya firmó.
     *
     * @return list<array{rol: string, estado: string, nota: string}>
     */
    public function firmas(OrdenVersion $v, ?int $proyectoId): array
    {
        $f = app(ComprasService::class)->firmante($this->total($v), $proyectoId);
        $nota = $f['desde'] === null
            ? 'Hasta S/ '.number_format((float) app(ParametrosService::class)->decimal('compras.orden_aprueba_jefe_desde'), 0).' sin IGV'
            : 'La orden pasa de S/ '.number_format((float) $f['desde'], 0).' sin IGV';

        if (in_array($v->estado, ['vigente', 'reemplazada'], true)) {
            $quien = $v->aprobado_por === null ? '' : (string) DB::table('users')->where('id', $v->aprobado_por)->value('name');

            return [['rol' => $f['rol'], 'estado' => 'firmada', 'nota' => trim('Firmó '.$quien.($v->aprobado_at === null ? '' : ' · '.$v->aprobado_at->format('d/m/Y')))]];
        }

        return [['rol' => $f['rol'], 'estado' => $v->estado === 'por_aprobar' ? 'toca' : 'espera', 'nota' => ($v->estado === 'por_aprobar' ? 'Le toca firmar · ' : 'Firmará cuando se envíe a aprobar · ').$nota]];
    }

    /**
     * Las cantidades de lo ya recibido no se bajan y una línea con recepciones no se quita (MV-205).
     *
     * @param  list<array{orden_linea_id: ?int, cantidad: string, descripcion: string}>  $lineas
     */
    public function revisarRecibido(Orden $orden, array $lineas): void
    {
        $porId = [];

        foreach ($lineas as $l) {
            if ($l['orden_linea_id'] !== null) {
                $porId[(int) $l['orden_linea_id']] = $l;
            }
        }

        foreach ($orden->lineas as $ol) {
            $recibido = (string) $ol->cantidad_recibida;

            if (bccomp($recibido, '0', 3) <= 0) {
                continue;
            }

            if (! isset($porId[$ol->id])) {
                throw new RuntimeException("No se puede quitar «{$ol->descripcion}»: ya tiene recepciones (".self::numero($recibido).' recibidas).');
            }

            if (bccomp((string) $porId[$ol->id]['cantidad'], $recibido, 3) < 0) {
                throw new RuntimeException("«{$ol->descripcion}» no puede bajar a ".self::numero((string) $porId[$ol->id]['cantidad']).': ya se recibieron '.self::numero($recibido).'.');
            }
        }
    }

    public static function numero(string $n): string
    {
        return str_contains($n, '.') ? rtrim(rtrim($n, '0'), '.') : $n;
    }

    /** Los datos con que abre el formulario: los de la versión dada (o la vigente). */
    public function formulario(Orden $orden, ?OrdenVersion $v = null): array
    {
        $v ??= $this->vigente($orden);

        return ['motivo' => $v->estado === 'borrador' ? $v->motivo : null, 'entrega_pactada' => $v->entrega_pactada?->toDateString(), 'lugar_entrega' => $v->lugar_entrega, 'forma_pago' => $v->forma_pago,
            'lineas' => $v->lineas->map(fn (OrdenVersionLinea $l): array => ['orden_linea_id' => $l->orden_linea_id, 'requerimiento_linea_id' => $l->requerimiento_linea_id, 'producto_id' => $l->producto_id,
                'descripcion' => $l->descripcion, 'unidad_medida_id' => $l->unidad_medida_id, 'cantidad' => self::numero((string) $l->cantidad), 'precio_unitario' => rtrim(rtrim((string) $l->precio_unitario, '0'), '.'),
                'partida_control_id' => $l->partida_control_id, 'centro_costo_id' => $l->centro_costo_id])->values()->all()];
    }

    /** La versión 1 de una orden de antes: copia de la orden tal como está (vigente si ya se aprobó). */
    private function primera(Orden $orden): OrdenVersion
    {
        $v = OrdenVersion::query()->create(['orden_id' => $orden->id, 'numero' => 1, 'estado' => $orden->estado === 'borrador' ? 'por_aprobar' : 'vigente',
            'entrega_pactada' => $orden->entrega_pactada?->toDateString(), 'lugar_entrega' => $orden->lugar_entrega, 'forma_pago' => $orden->forma_pago,
            'aprobado_por' => $orden->aprobado_por, 'aprobado_at' => $orden->aprobado_at, 'enviada_aprobar_at' => $orden->created_at]);

        foreach ($orden->lineas()->orderBy('id')->get() as $l) {
            $v->lineas()->create(['orden_linea_id' => $l->id, 'requerimiento_linea_id' => $l->requerimiento_linea_id, 'producto_id' => $l->producto_id, 'descripcion' => $l->descripcion,
                'unidad_medida_id' => $l->unidad_medida_id, 'cantidad' => $l->cantidad, 'precio_unitario' => $l->precio_unitario, 'subtotal' => $l->subtotal,
                'partida_control_id' => $l->partida_control_id, 'centro_costo_id' => $l->centro_costo_id]);
        }

        return $v;
    }

    private function guardar(Orden $orden, OrdenVersion $v, array $datos): void
    {
        if (trim((string) ($datos['motivo'] ?? '')) === '') {
            throw new RuntimeException('Di el motivo del cambio: es lo que leerá quien aprueba.');
        }

        $lineas = array_values($datos['lineas'] ?? []);

        if ($lineas === []) {
            throw new RuntimeException('La orden necesita al menos una línea.');
        }

        $vivas = $orden->lineas->keyBy('id');
        $normales = [];

        foreach ($lineas as $l) {
            $id = filled($l['orden_linea_id'] ?? null) ? (int) $l['orden_linea_id'] : null;
            $viva = $id === null ? null : $vivas->get($id);
            $cantidad = (string) ($l['cantidad'] ?? '0');
            $precio = (string) ($l['precio_unitario'] ?? '0');

            if (! is_numeric($cantidad) || bccomp($cantidad, '0', 3) <= 0 || ! is_numeric($precio) || bccomp($precio, '0', 4) < 0) {
                throw new RuntimeException('Cada línea lleva cantidad mayor que cero y precio.');
            }

            $partida = $viva?->partida_control_id ?? (filled($l['partida_control_id'] ?? null) ? (int) $l['partida_control_id'] : null);
            $centro = $viva?->centro_costo_id ?? (filled($l['centro_costo_id'] ?? null) ? (int) $l['centro_costo_id'] : null);

            if ($viva === null && $partida === null && $centro === null) {
                throw new RuntimeException('La línea nueva «'.trim((string) ($l['descripcion'] ?? '')).'» necesita su partida (o centro de costo).');
            }

            $normales[] = ['orden_linea_id' => $viva?->id, 'requerimiento_linea_id' => $viva?->requerimiento_linea_id ?? (filled($l['requerimiento_linea_id'] ?? null) ? (int) $l['requerimiento_linea_id'] : null),
                'producto_id' => $viva?->producto_id ?? (filled($l['producto_id'] ?? null) ? (int) $l['producto_id'] : null), 'descripcion' => trim((string) ($l['descripcion'] ?? $viva?->descripcion)),
                'unidad_medida_id' => $viva?->unidad_medida_id ?? (int) ($l['unidad_medida_id'] ?? 0), 'cantidad' => $cantidad, 'precio_unitario' => $precio,
                'subtotal' => bcadd(bcmul($cantidad, $precio, 4), '0.005', 2), 'partida_control_id' => $partida, 'centro_costo_id' => $centro];
        }

        $this->revisarRecibido($orden, $normales);

        foreach ($normales as $n) {
            if ($n['unidad_medida_id'] === 0 || $n['descripcion'] === '') {
                throw new RuntimeException('Cada línea nueva lleva descripción y unidad.');
            }

            $v->lineas()->create($n);
        }

        $v->update(['motivo' => trim((string) $datos['motivo']), 'entrega_pactada' => filled($datos['entrega_pactada'] ?? null) ? CarbonImmutable::parse($datos['entrega_pactada'])->toDateString() : null,
            'lugar_entrega' => $datos['lugar_entrega'] ?? null, 'forma_pago' => $datos['forma_pago'] ?? null]);
    }
}
