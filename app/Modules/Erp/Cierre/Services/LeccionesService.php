<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Services;

use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 16.2.5 (MV-144): lo aprendido como lecciones con causa, qué hacer y su proyecto; y lo importante: que
 * aparezcan cuando hacen falta. Al abrir una cotización o un presupuesto, `parecidas()` da las lecciones de obras
 * parecidas (mismo tipo de negocio y tipo de entidad, o partidas parecidas): primero las que sugirió la IA, luego las
 * del parecido; la persona decide («Ver» sube su «usada N veces»; «No aplica» se guarda para mejorar la sugerencia).
 */
final class LeccionesService
{
    public const array CAUSAS = ['metrado' => 'Metrado', 'plazo' => 'Plazo', 'compras' => 'Compras', 'subcontrato' => 'Subcontrato', 'cliente' => 'Cliente', 'cobranza' => 'Cobranza', 'otro' => 'Otro'];

    /** El tipo de negocio y el tipo de entidad de un proyecto (los que la lección copia). */
    public function contextoDeProyecto(int $proyectoId): array
    {
        $p = DB::table('proyectos as pr')->leftJoin('oportunidades as o', 'o.id', '=', 'pr.oportunidad_id')->leftJoin('cuentas as c', 'c.party_id', '=', 'pr.party_id')
            ->leftJoin('niveles_gobierno as n', 'n.id', '=', 'c.nivel_gobierno_id')->where('pr.id', $proyectoId)->first(['o.linea_solucion_id', 'n.nombre as nivel']);

        return ['linea' => $p?->linea_solucion_id, 'entidad' => $p === null ? null : ($p->nivel ?? 'Privado')];
    }

    public function crear(User $u, int $proyectoId, string $titulo, string $causa, ?string $causaOtro, string $queHacer, ?string $sobre = null): int
    {
        if (! isset(self::CAUSAS[$causa])) {
            throw new RuntimeException('Elige la causa.');
        }
        if ($causa === 'otro' && trim((string) $causaOtro) === '') {
            throw new RuntimeException('Escribe cuál es la otra causa.');
        }
        $ctx = $this->contextoDeProyecto($proyectoId);

        return DB::table('lecciones')->insertGetId(['titulo' => trim($titulo), 'causa' => $causa, 'causa_otro' => $causa === 'otro' ? trim((string) $causaOtro) : null, 'que_hacer' => trim($queHacer),
            'proyecto_id' => $proyectoId, 'linea_solucion_id' => $ctx['linea'], 'tipo_entidad' => $ctx['entidad'], 'sobre' => $sobre, 'created_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Abrirla (desde la pantalla o desde un aviso) cuenta como usarla. */
    public function usar(int $leccionId): void
    {
        DB::table('lecciones')->where('id', $leccionId)->increment('usada');
    }

    /**
     * Las lecciones, buscando sin tildes ni mayúsculas en título, qué hacer, causa, proyecto y tipo de negocio.
     *
     * @return list<array<string, mixed>>
     */
    public function lista(string $buscar = '', ?string $causa = null): array
    {
        $q = $this->base($buscar)->when($causa !== null && $causa !== '', fn ($q) => $q->where('le.causa', $causa));

        return $q->orderByDesc('le.usada')->orderByDesc('le.id')->get(['le.*', 'pr.codigo', 'pr.nombre as proyecto', 'l.nombre as linea'])
            ->map(fn ($x): array => $this->fila($x))->all();
    }

    /** @return array<string, int> causa => cuántas (con la búsqueda puesta) */
    public function porCausa(string $buscar = ''): array
    {
        return $this->base($buscar)->selectRaw('le.causa, count(*) as n')->groupBy('le.causa')->pluck('n', 'causa')->map(fn ($n): int => (int) $n)->all();
    }

    private function base(string $buscar)
    {
        $q = DB::table('lecciones as le')->join('proyectos as pr', 'pr.id', '=', 'le.proyecto_id')->leftJoin('lineas_solucion as l', 'l.id', '=', 'le.linea_solucion_id');
        foreach (preg_split('/\s+/u', trim($buscar)) ?: [] as $w) {
            if ($w !== '') {
                $p = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $w).'%';
                $q->whereRaw("unaccent(lower(le.titulo || ' ' || le.que_hacer || ' ' || le.causa || ' ' || coalesce(le.causa_otro, '') || ' ' || pr.codigo || ' ' || pr.nombre || ' ' || coalesce(l.nombre, ''))) like unaccent(lower(?))", [$p]);
            }
        }

        return $q;
    }

    /** @return array<string, mixed> */
    private function fila(object $x): array
    {
        return ['id' => (int) $x->id, 'titulo' => (string) $x->titulo, 'causa' => (string) $x->causa, 'causa_nombre' => $x->causa === 'otro' && $x->causa_otro ? (string) $x->causa_otro : (self::CAUSAS[$x->causa] ?? $x->causa),
            'que_hacer' => (string) $x->que_hacer, 'proyecto_id' => (int) $x->proyecto_id, 'codigo' => (string) $x->codigo, 'proyecto' => (string) $x->proyecto,
            'linea' => $x->linea, 'entidad' => $x->tipo_entidad, 'usada' => (int) $x->usada, 'sobre' => $x->sobre];
    }

    /**
     * El contexto de una cotización o un presupuesto: su tipo de negocio, su tipo de entidad, su proyecto (para no
     * sugerirle sus propias lecciones) y los nombres de sus partidas.
     *
     * @return array{linea: ?int, entidad: ?string, proyecto: ?int, partidas: list<string>}|null
     */
    public function contexto(string $tipo, int $id): ?array
    {
        $fila = $tipo === 'cotizacion'
            ? DB::table('cotizaciones as x')->leftJoin('oportunidades as o', 'o.id', '=', 'x.oportunidad_id')->leftJoin('cuentas as c', 'c.id', '=', 'o.cuenta_id')->leftJoin('niveles_gobierno as n', 'n.id', '=', 'c.nivel_gobierno_id')
                ->where('x.id', $id)->first(['o.linea_solucion_id', 'n.nombre as nivel', 'x.presupuesto_id', 'o.id as oportunidad_id'])
            : DB::table('presupuestos as x')->leftJoin('oportunidades as o', 'o.id', '=', 'x.oportunidad_id')->leftJoin('cuentas as c', 'c.id', '=', 'o.cuenta_id')->leftJoin('niveles_gobierno as n', 'n.id', '=', 'c.nivel_gobierno_id')
                ->where('x.id', $id)->first(['o.linea_solucion_id', 'n.nombre as nivel', 'x.id as presupuesto_id', 'o.id as oportunidad_id', 'x.proyecto_id']);
        if ($fila === null) {
            return null;
        }
        $presupuesto = $fila->presupuesto_id ?? null;
        $partidas = $presupuesto === null ? [] : DB::table('presupuesto_partidas')->where('presupuesto_id', $presupuesto)->pluck('descripcion')->map(fn ($d): string => (string) $d)->all();
        $proyecto = $fila->proyecto_id ?? DB::table('proyectos')->where('oportunidad_id', $fila->oportunidad_id)->value('id');

        return ['linea' => $fila->linea_solucion_id, 'entidad' => $fila->oportunidad_id === null ? null : ($fila->nivel ?? 'Privado'), 'proyecto' => $proyecto === null ? null : (int) $proyecto, 'partidas' => $partidas];
    }

    /**
     * Las lecciones de obras parecidas para una cotización o un presupuesto, sin las que la persona dijo «No aplica».
     * Si todavía no hay sugerencias guardadas, las propone por parecido (mismo tipo de negocio y tipo de entidad, o
     * partidas parecidas) y las guarda; las que dejó la IA se respetan y van primero.
     *
     * @return list<array<string, mixed>>
     */
    public function parecidas(string $tipo, int $id): array
    {
        $ctx = $this->contexto($tipo, $id);
        if ($ctx === null) {
            return [];
        }
        $existentes = DB::table('leccion_sugerencias')->where('contexto_tipo', $tipo)->where('contexto_id', $id)->pluck('leccion_id')->all();
        foreach (DB::table('lecciones')->when($ctx['proyecto'] !== null, fn ($q) => $q->where('proyecto_id', '!=', $ctx['proyecto']))->whereNotIn('id', $existentes)->get() as $le) {
            $puntos = 0.0;
            $motivos = [];
            if ($ctx['linea'] !== null && (int) $le->linea_solucion_id === (int) $ctx['linea']) {
                $puntos += 2;
                $motivos[] = 'mismo tipo de negocio';
            }
            if ($ctx['entidad'] !== null && $le->tipo_entidad === $ctx['entidad']) {
                $puntos += 1.5;
                $motivos[] = 'mismo tipo de entidad';
            }
            if ($le->sobre !== null && $ctx['partidas'] !== [] && collect($ctx['partidas'])->contains(fn (string $p): bool => similar_text(Str::lower(Str::ascii($p)), Str::lower(Str::ascii((string) $le->sobre))) / max(1, mb_strlen((string) $le->sobre)) > 0.6)) {
                $puntos += 2;
                $motivos[] = 'una partida parecida';
            }
            if ($puntos >= 3.5) {
                DB::table('leccion_sugerencias')->insert(['leccion_id' => $le->id, 'contexto_tipo' => $tipo, 'contexto_id' => $id, 'origen' => 'parecido', 'motivo' => ucfirst(implode(' y ', $motivos)), 'puntaje' => $puntos, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        return DB::table('leccion_sugerencias as s')->join('lecciones as le', 'le.id', '=', 's.leccion_id')->join('proyectos as pr', 'pr.id', '=', 'le.proyecto_id')->leftJoin('lineas_solucion as l', 'l.id', '=', 'le.linea_solucion_id')
            ->where('s.contexto_tipo', $tipo)->where('s.contexto_id', $id)->where('s.estado', '!=', 'no_aplica')
            ->orderByRaw("s.origen = 'ia' desc")->orderByDesc('s.puntaje')->orderByDesc('le.usada')
            ->get(['le.*', 'pr.codigo', 'pr.nombre as proyecto', 'l.nombre as linea', 's.id as sugerencia_id', 's.origen', 's.motivo', 's.estado'])
            ->map(fn ($x): array => [...$this->fila($x), 'sugerencia_id' => (int) $x->sugerencia_id, 'origen' => (string) $x->origen, 'motivo' => (string) $x->motivo, 'estado' => (string) $x->estado])->all();
    }

    /** La persona la vio: sube su «usada». */
    public function ver(int $sugerenciaId, User $u): void
    {
        $s = DB::table('leccion_sugerencias')->find($sugerenciaId);
        if ($s !== null) {
            DB::table('leccion_sugerencias')->where('id', $sugerenciaId)->update(['estado' => 'vista', 'resuelta_por' => $u->id, 'updated_at' => now()]);
            $this->usar((int) $s->leccion_id);
        }
    }

    /** «No aplica»: no vuelve a aparecer en esa cotización o presupuesto; se guarda para mejorar la sugerencia. */
    public function noAplica(int $sugerenciaId, User $u): void
    {
        DB::table('leccion_sugerencias')->where('id', $sugerenciaId)->update(['estado' => 'no_aplica', 'resuelta_por' => $u->id, 'updated_at' => now()]);
    }
}
