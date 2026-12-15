<?php

declare(strict_types=1);

namespace App\Modules\Erp\Valorizaciones\Services;

use App\Modules\Erp\Presupuestos\Services\PartidasService;
use App\Modules\Erp\Valorizaciones\Excepciones\SubcontratoRechazado;
use App\Modules\Erp\Valorizaciones\Models\Subcontrato;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoAdenda;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoAlcance;
use App\Modules\Erp\Valorizaciones\Models\SubcontratoValorizacion;
use App\Modules\Nucleo\Imputacion\MomentoImputacion;
use App\Modules\Nucleo\Services\ImputacionService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 22.5 (MV-197): corregir, adenda, anular y culminar un subcontrato, con la misma lógica que el contrato: un
 * documento con valorizaciones no se edita, cambia con una operación que queda en su historia. Lo comprometido de cada
 * partida se mueve con el servicio de imputaciones (la partida de destino la da Presupuestos).
 */
final readonly class CambiosDeSubcontratoService
{
    public const string PERMISO_EDITAR = 'erp.valorizaciones.editar-subcontrato';

    public const string PERMISO_ADENDA = 'erp.valorizaciones.adenda-subcontrato';

    public const string PERMISO_ANULAR = 'erp.valorizaciones.anular-subcontrato';

    public const string PERMISO_CULMINAR = 'erp.valorizaciones.culminar-subcontrato';

    /**
     * Corrige el subcontrato mientras no tenga ninguna valorización: sus datos y su alcance. `$lineas` es la lista
     * completa del alcance (`id` de la línea si ya existía, `partida`, `descripcion`, `monto`); la que no viene se quita.
     *
     * @param  array{subcontratista: string, ruc?: ?string, contacto?: ?string, objeto: string, adelanto: string, retencion: string, fecha_firma?: ?string, plazo_hasta?: ?string}  $datos
     * @param  list<array{id?: ?int, partida: int, descripcion?: ?string, monto: string}>  $lineas
     */
    public function editar(int $id, array $datos, array $lineas): Subcontrato
    {
        return DB::transaction(function () use ($id, $datos, $lineas): Subcontrato {
            $sc = $this->vigente($id);

            if (SubcontratoValorizacion::query()->where('subcontrato_id', $sc->id)->exists()) {
                throw SubcontratoRechazado::conMotivo("{$sc->codigo} ya tiene valorizaciones: se cambia con una adenda.");
            }

            if ($lineas === []) {
                throw SubcontratoRechazado::conMotivo('El alcance necesita al menos una partida.');
            }

            foreach (['adelanto', 'retencion'] as $c) {
                if (bccomp((string) $datos[$c], '0', 2) < 0 || bccomp((string) $datos[$c], '100', 2) > 0) {
                    throw SubcontratoRechazado::conMotivo('El adelanto y la retención van de 0 a 100 %.');
                }
            }

            $imputaciones = app(ImputacionService::class);
            $actuales = SubcontratoAlcance::query()->where('subcontrato_id', $sc->id)->get()->keyBy('id');
            $quedan = [];

            foreach ($lineas as $l) {
                $monto = $this->monto((string) $l['monto']);
                $a = isset($l['id']) ? $actuales->get((int) $l['id']) : null;

                if ($a === null) {
                    $this->partidaDelProyecto($sc, (int) $l['partida']);
                    $quedan[] = app(ValorizacionesService::class)->comprometerLinea($sc, (int) $l['partida'], $monto, $l['descripcion'] ?? null)->id;

                    continue;
                }

                $quedan[] = $a->id;

                if ((int) $a->partida_control_id !== (int) $l['partida']) {
                    $this->partidaDelProyecto($sc, (int) $l['partida']);
                    $imputaciones->mover($a, MomentoImputacion::Comprometido, bcmul((string) $a->monto, '-1', 2));
                    $imputaciones->destinar($a, app(PartidasService::class)->destino((int) $l['partida']), Calendario::ahora(), 'PEN');
                    $imputaciones->mover($a, MomentoImputacion::Comprometido, $monto);
                } elseif (bccomp($monto, (string) $a->monto, 2) !== 0) {
                    $imputaciones->mover($a, MomentoImputacion::Comprometido, bcsub($monto, (string) $a->monto, 2));
                }

                $a->update(['partida_control_id' => (int) $l['partida'], 'monto' => $monto, 'descripcion' => $this->texto($l['descripcion'] ?? null, 200)]);
            }

            foreach ($actuales as $a) {
                if (! in_array($a->id, $quedan, true)) {
                    $imputaciones->mover($a, MomentoImputacion::Comprometido, bcmul((string) $a->monto, '-1', 2));
                    // MVP rápido: la imputación en cero de la línea que se quita se borra aquí (en el original, el servicio de imputaciones).
                    DB::table('imputaciones')->where('origen_type', 'subcontrato_alcance')->where('origen_id', $a->id)->delete();
                    $a->delete();
                }
            }

            $total = (string) (SubcontratoAlcance::query()->where('subcontrato_id', $sc->id)->sum('monto') ?: '0');
            $sc->update(['subcontratista' => $this->texto($datos['subcontratista'], 200) ?? $sc->subcontratista, 'objeto' => $this->texto($datos['objeto'], 250) ?? $sc->objeto,
                'ruc' => $this->texto($datos['ruc'] ?? null, 11), 'contacto' => $this->texto($datos['contacto'] ?? null, 150),
                'adelanto_pct' => (string) $datos['adelanto'], 'retencion_pct' => (string) $datos['retencion'], 'monto' => bcadd($total, '0', 2),
                'fecha_firma' => $datos['fecha_firma'] ?? $sc->fecha_firma, 'plazo_hasta' => $datos['plazo_hasta'] ?? null]);

            return $sc->refresh();
        });
    }

    /**
     * Una adenda: por línea del alcance suma o quita monto, o agrega una partida nueva del árbol del proyecto. Ninguna
     * línea queda por debajo de lo ya valorizado en ella. Cambia el monto vigente y lo comprometido de cada partida.
     *
     * @param  list<array{alcance?: ?int, partida?: ?int, descripcion?: ?string, monto: string}>  $cambios  `monto` con signo
     */
    public function registrarAdenda(int $id, CarbonImmutable $fecha, string $motivo, ?string $detalle, array $cambios): SubcontratoAdenda
    {
        return DB::transaction(function () use ($id, $fecha, $motivo, $detalle, $cambios): SubcontratoAdenda {
            $sc = $this->vigente($id);

            if (! SubcontratoValorizacion::query()->where('subcontrato_id', $sc->id)->exists()) {
                throw SubcontratoRechazado::conMotivo("{$sc->codigo} aún no tiene valorizaciones: se corrige con «Editar».");
            }

            $detalle = $this->motivoValido($motivo, $detalle, SubcontratosService::MOTIVOS_ADENDA);
            $cambios = array_values(array_filter($cambios, fn (array $c): bool => bccomp($this->monto((string) $c['monto'], true), '0', 2) !== 0));

            if ($cambios === []) {
                throw SubcontratoRechazado::conMotivo('La adenda necesita al menos una partida que sume o quite monto.');
            }

            $valorizado = $this->valorizadoPorLinea($sc);
            $imputaciones = app(ImputacionService::class);
            $adenda = $sc->adendas()->create(['numero' => (int) $sc->adendas()->max('numero') + 1, 'fecha' => $fecha->toDateString(), 'motivo' => $motivo, 'motivo_detalle' => $detalle, 'monto' => '0']);
            $total = '0.00';

            foreach ($cambios as $c) {
                $delta = $this->monto((string) $c['monto'], true);

                if (empty($c['alcance'])) {
                    if (bccomp($delta, '0', 2) <= 0) {
                        throw SubcontratoRechazado::conMotivo('Una partida nueva entra con un monto mayor que cero.');
                    }

                    $this->partidaDelProyecto($sc, (int) ($c['partida'] ?? 0));
                    $a = app(ValorizacionesService::class)->comprometerLinea($sc, (int) $c['partida'], $delta, $c['descripcion'] ?? null);
                    $adenda->lineas()->create(['alcance_id' => $a->id, 'monto' => $delta, 'nueva' => true]);
                } else {
                    $a = SubcontratoAlcance::query()->where('subcontrato_id', $sc->id)->lockForUpdate()->find((int) $c['alcance'])
                        ?? throw SubcontratoRechazado::conMotivo('Esa partida no es del alcance del subcontrato.');
                    $nuevo = bcadd((string) $a->monto, $delta, 2);
                    $ya = $valorizado[$a->id] ?? '0.00';

                    if (bccomp($nuevo, $ya, 2) < 0) {
                        throw SubcontratoRechazado::conMotivo('«'.($a->descripcion ?? 'La partida').'» quedaría en S/ '.number_format((float) $nuevo, 2).', por debajo de lo ya valorizado (S/ '.number_format((float) $ya, 2).').');
                    }

                    $imputaciones->mover($a, MomentoImputacion::Comprometido, $delta);
                    $a->update(['monto' => $nuevo]);
                    $adenda->lineas()->create(['alcance_id' => $a->id, 'monto' => $delta, 'nueva' => false]);
                }

                $total = bcadd($total, $delta, 2);
            }

            $adenda->update(['monto' => $total]);
            $sc->update(['monto' => bcadd((string) $sc->monto, $total, 2)]);

            return $adenda;
        });
    }

    /** Anula un subcontrato sin valorizaciones: libera lo comprometido en sus partidas y queda «Anulado». */
    public function anular(int $id, string $motivo, ?string $detalle, CarbonImmutable $fecha): Subcontrato
    {
        return DB::transaction(function () use ($id, $motivo, $detalle, $fecha): Subcontrato {
            $sc = $this->vigente($id);

            if (SubcontratoValorizacion::query()->where('subcontrato_id', $sc->id)->exists()) {
                throw SubcontratoRechazado::conMotivo("{$sc->codigo} ya tiene valorizaciones: no se puede anular.");
            }

            $detalle = $this->motivoValido($motivo, $detalle, SubcontratosService::MOTIVOS_ANULAR);

            foreach (SubcontratoAlcance::query()->where('subcontrato_id', $sc->id)->get() as $a) {
                $comprometido = (string) (DB::table('imputaciones')->where('origen_type', 'subcontrato_alcance')->where('origen_id', $a->id)->value('monto_comprometido') ?? '0');

                if (bccomp($comprometido, '0', 2) > 0) {
                    app(ImputacionService::class)->mover($a, MomentoImputacion::Comprometido, bcmul($comprometido, '-1', 2));
                }
            }

            $sc->update(['estado' => 'anulado', 'anulacion_motivo' => $motivo, 'anulacion_detalle' => $detalle, 'anulado_el' => $fecha->toDateString()]);

            return $sc;
        });
    }

    /** Con el 100 % aprobado y nada por aprobar, el subcontrato pasa a «Terminado». La retención, si queda, se libera aparte. */
    public function culminar(int $id, CarbonImmutable $fecha): Subcontrato
    {
        return DB::transaction(function () use ($id, $fecha): Subcontrato {
            $sc = $this->vigente($id);

            if (SubcontratoValorizacion::query()->where('subcontrato_id', $sc->id)->where('estado', 'por_aprobar')->exists()) {
                throw SubcontratoRechazado::conMotivo('Primero aprueba la valorización pendiente.');
            }

            $avance = app(SubcontratosService::class)->avanceAprobado($sc);

            if (bccomp($avance, '100', 2) < 0) {
                throw SubcontratoRechazado::conMotivo("{$sc->codigo} va al ".rtrim(rtrim($avance, '0'), '.').' % aprobado: se culmina con el 100 %.');
            }

            if ($fecha->toDateString() > Calendario::hoy()) {
                throw SubcontratoRechazado::conMotivo('La fecha de culminación no puede ser futura.');
            }

            $sc->update(['estado' => 'terminado', 'culminado_el' => $fecha->toDateString()]);

            return $sc;
        });
    }

    /** @return array<int, string> línea del alcance => lo ya valorizado en ella (todas las valorizaciones) */
    public function valorizadoPorLinea(Subcontrato $sc): array
    {
        $suma = [];

        foreach (SubcontratoValorizacion::query()->where('subcontrato_id', $sc->id)->get() as $v) {
            foreach ((array) ($v->partidas ?? []) as $linea => $m) {
                $suma[(int) $linea] = bcadd($suma[(int) $linea] ?? '0.00', (string) $m, 2);
            }
        }

        return $suma;
    }

    private function vigente(int $id): Subcontrato
    {
        $sc = Subcontrato::query()->lockForUpdate()->find($id) ?? throw SubcontratoRechazado::conMotivo('Ese subcontrato no existe.');

        if ($sc->estado !== 'en_ejecucion') {
            throw SubcontratoRechazado::conMotivo("{$sc->codigo} está ".($sc->estado === 'anulado' ? 'anulado' : 'terminado').': ya no cambia.');
        }

        return $sc;
    }

    private function partidaDelProyecto(Subcontrato $sc, int $partidaId): void
    {
        if (! DB::table('partidas_control')->where('id', $partidaId)->where('proyecto_id', $sc->proyecto_id)->where('es_hoja', true)->exists()) {
            throw SubcontratoRechazado::conMotivo('La partida tiene que ser una hoja del árbol del proyecto del subcontrato.');
        }
    }

    /** @param  array<string, string>  $catalogo */
    private function motivoValido(string $motivo, ?string $detalle, array $catalogo): ?string
    {
        if (! array_key_exists($motivo, $catalogo)) {
            throw SubcontratoRechazado::conMotivo('Elige un motivo de la lista.');
        }

        $detalle = $this->texto($detalle, 300);

        if ($motivo === 'otro' && $detalle === null) {
            throw SubcontratoRechazado::conMotivo('Con «Otro», escribe el motivo.');
        }

        return $detalle;
    }

    private function monto(string $m, bool $conSigno = false): string
    {
        $m = trim(str_replace(',', '', $m));

        if (preg_match($conSigno ? '/^-?\d{1,12}(\.\d{1,2})?$/' : '/^\d{1,12}(\.\d{1,2})?$/', $m) !== 1) {
            throw SubcontratoRechazado::conMotivo('Los montos van en números, con hasta dos decimales.');
        }

        return bcadd($m, '0', 2);
    }

    private function texto(?string $t, int $max): ?string
    {
        $t = $t === null ? null : trim($t);

        return $t === null || $t === '' ? null : mb_substr($t, 0, $max);
    }
}
