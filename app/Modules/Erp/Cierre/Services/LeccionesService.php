<?php

declare(strict_types=1);

namespace App\Modules\Erp\Cierre\Services;

use App\Modules\Nucleo\Models\Motivo;
use App\Modules\Nucleo\Models\TipoMotivo;
use App\Modules\Nucleo\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Observación 16.2.5 (MV-144): lo aprendido como lecciones con causa y qué hacer; y lo importante: que aparezcan cuando
 * hacen falta. Observación 18.7 (MV-163): cubre todo el ciclo de la empresa. Cada lección tiene un origen (proyecto,
 * oportunidad ganada o perdida, licitación perdida, compras y proveedores, postventa), el registro del que nació y la
 * ficha a la que se refiere (cliente, entidad o proveedor); sus causas salen del catálogo de su origen (Listas, una
 * familia de motivos por origen, todas con «Otro» con texto).
 *
 * El aviso «Lo aprendido en N casos parecidos» sale al abrir una cotización o un presupuesto, una oportunidad, una
 * licitación, una orden de compra o un ticket: `parecidas()` da las lecciones de casos parecidos (mismo cliente, entidad
 * o proveedor; mismo tipo de negocio y tipo de entidad; algo parecido en las partidas, los ítems o el equipo): primero
 * las que sugirió la IA, luego las del parecido; la persona decide («Ver» sube su «usada N veces»; «No aplica» se
 * guarda para mejorar la sugerencia).
 */
final class LeccionesService
{
    /** Los orígenes, con su nombre para los chips («Proyectos · Oportunidades · …») y el de una sola lección. */
    public const array ORIGENES = [
        'proyecto' => ['chip' => 'Proyectos', 'nombre' => 'Proyecto'],
        'oportunidad' => ['chip' => 'Oportunidades', 'nombre' => 'Oportunidad'],
        'licitacion' => ['chip' => 'Licitaciones', 'nombre' => 'Licitación'],
        'compras' => ['chip' => 'Compras', 'nombre' => 'Compras y proveedores'],
        'postventa' => ['chip' => 'Postventa', 'nombre' => 'Postventa'],
    ];

    /**
     * Observación 21.14 (MV-191): con «Todo el ciclo», las causas se agrupan por tipo, cada fila con su etiqueta:
     * Obra (proyectos), Comercial (oportunidades y licitaciones), Compras y Postventa.
     */
    public const array GRUPOS = [
        'obra' => ['nombre' => 'Obra', 'origenes' => ['proyecto']],
        'comercial' => ['nombre' => 'Comercial', 'origenes' => ['oportunidad', 'licitacion']],
        'compras' => ['nombre' => 'Compras', 'origenes' => ['compras']],
        'postventa' => ['nombre' => 'Postventa', 'origenes' => ['postventa']],
    ];

    /** Las causas con las que nace el catálogo de cada origen (Listas las cambia). «Otro» pide texto. */
    public const array CAUSAS_INICIALES = [
        'proyecto' => ['metrado' => 'Metrado', 'plazo' => 'Plazo', 'compras' => 'Compras', 'subcontrato' => 'Subcontrato', 'cliente' => 'Cliente', 'cobranza' => 'Cobranza'],
        'oportunidad' => ['precio' => 'Precio', 'propuesta_tecnica' => 'Propuesta técnica', 'requisitos_bases' => 'Requisitos de las bases', 'tiempo_propuesta' => 'Tiempo para preparar la propuesta', 'relacion_cliente' => 'Relación con el cliente', 'competencia' => 'Competencia'],
        'licitacion' => ['precio' => 'Precio', 'propuesta_tecnica' => 'Propuesta técnica', 'requisitos_bases' => 'Requisitos de las bases', 'tiempo_propuesta' => 'Tiempo para preparar la propuesta', 'relacion_cliente' => 'Relación con el cliente', 'competencia' => 'Competencia'],
        'compras' => ['proveedor_incumplio' => 'Proveedor incumplió', 'calidad_material' => 'Calidad del material', 'precio_mal_estimado' => 'Precio de compra mal estimado', 'entrega_atrasada' => 'Entrega atrasada'],
        'postventa' => ['falla_equipo' => 'Falla del equipo', 'instalacion' => 'Instalación', 'uso_cliente' => 'Uso del cliente'],
    ];

    /** Los problemas de una recepción que llevan a preguntar qué aprendimos. */
    public const array PROBLEMAS_RECEPCION = ['atrasada' => 'Llegó atrasada', 'incompleta' => 'Llegó incompleta', 'calidad' => 'Mala calidad'];

    public static function familia(string $origen): string
    {
        return 'erp.lecciones.causa.'.$origen;
    }

    /** Crea en el catálogo las familias de causas que falten, con sus causas iniciales y «Otro» (lo llama el seeder). */
    public function asegurarCausas(): void
    {
        foreach (self::CAUSAS_INICIALES as $origen => $causas) {
            $tipo = TipoMotivo::query()->firstOrCreate(['codigo' => self::familia($origen)], ['nombre' => 'Causas de lo aprendido · '.self::ORIGENES[$origen]['nombre']]);
            if ($tipo->motivos()->exists()) {
                continue;
            }
            foreach ([...$causas, 'otro' => 'Otro'] as $codigo => $nombre) {
                Motivo::query()->create(['tipo_motivo_id' => $tipo->id, 'codigo' => $codigo, 'nombre' => $nombre, 'es_otro' => $codigo === 'otro', 'es_activo' => true]);
            }
        }
    }

    /**
     * Las causas activas de un origen (código => nombre), del catálogo; si el catálogo aún no existe, las iniciales.
     *
     * @return array<string, string>
     */
    public function causas(string $origen): array
    {
        $delCatalogo = DB::table('motivos as m')->join('tipos_motivo as t', 't.id', '=', 'm.tipo_motivo_id')->where('t.codigo', self::familia($origen))
            ->where('m.es_activo', true)->orderBy('m.es_otro')->orderBy('m.id')->pluck('m.nombre', 'm.codigo')->all();

        return $delCatalogo !== [] ? $delCatalogo : [...(self::CAUSAS_INICIALES[$origen] ?? []), 'otro' => 'Otro'];
    }

    /** El nombre de una causa de cualquier origen (para lecciones viejas cuyo código ya no está activo). */
    public function nombreCausa(string $origen, string $causa): string
    {
        return $this->causas($origen)[$causa] ?? self::CAUSAS_INICIALES[$origen][$causa] ?? Str::ucfirst(str_replace('_', ' ', $causa));
    }

    /**
     * El contexto que la lección copia de su origen: el proyecto (si es de obra), la ficha (cliente, entidad o
     * proveedor), el tipo de negocio y el tipo de entidad.
     *
     * @return array{proyecto: ?int, party: ?int, linea: ?int, entidad: ?string}
     */
    public function contextoDeOrigen(string $origen, ?int $origenId, ?int $partyId = null): array
    {
        $nivel = fn (?int $cuentaId): ?string => $cuentaId === null ? null : (DB::table('cuentas as c')->leftJoin('niveles_gobierno as n', 'n.id', '=', 'c.nivel_gobierno_id')->where('c.id', $cuentaId)->value('n.nombre') ?? 'Privado');
        $partyDe = fn (?int $cuentaId): ?int => $cuentaId === null ? null : (int) DB::table('cuentas')->where('id', $cuentaId)->value('party_id');

        switch ($origen) {
            case 'proyecto':
                $p = DB::table('proyectos as pr')->leftJoin('oportunidades as o', 'o.id', '=', 'pr.oportunidad_id')->where('pr.id', $origenId)->first(['pr.party_id', 'o.linea_solucion_id', 'o.cuenta_id']);
                $cuenta = $p?->cuenta_id ?? DB::table('cuentas')->where('party_id', $p?->party_id)->value('id');

                return ['proyecto' => $origenId, 'party' => $p?->party_id, 'linea' => $p?->linea_solucion_id, 'entidad' => $p === null ? null : ($nivel($cuenta === null ? null : (int) $cuenta) ?? 'Privado')];
            case 'oportunidad':
                $o = DB::table('oportunidades')->find($origenId);

                return ['proyecto' => null, 'party' => $partyDe($o?->cuenta_id), 'linea' => $o?->linea_solucion_id, 'entidad' => $nivel($o?->cuenta_id)];
            case 'licitacion':
                $l = DB::table('licitaciones')->find($origenId);

                return ['proyecto' => null, 'party' => $partyDe($l?->cuenta_id), 'linea' => $l?->linea_solucion_id, 'entidad' => $nivel($l?->cuenta_id)];
            case 'compras':
                $o = $origenId === null ? null : DB::table('ordenes')->find($origenId);

                return ['proyecto' => $o?->proyecto_id, 'party' => $o?->proveedor_party_id ?? $partyId, 'linea' => null, 'entidad' => null];
            case 'postventa':
                $t = DB::table('tickets_postventa')->find($origenId);

                return ['proyecto' => $t?->proyecto_id, 'party' => $partyDe($t?->cuenta_id), 'linea' => null, 'entidad' => $nivel($t?->cuenta_id)];
        }

        return ['proyecto' => null, 'party' => $partyId, 'linea' => null, 'entidad' => null];
    }

    public function crear(User $u, string $origen, ?int $origenId, string $titulo, string $causa, ?string $causaOtro, string $queHacer, ?string $sobre = null, ?int $partyId = null): int
    {
        if (! isset(self::ORIGENES[$origen])) {
            throw new RuntimeException('Elige de dónde sale la lección.');
        }
        if ($origenId === null && ! ($origen === 'compras' && $partyId !== null)) {
            throw new RuntimeException('Elige de qué '.mb_strtolower(self::ORIGENES[$origen]['nombre']).' sale la lección.');
        }
        if (! isset($this->causas($origen)[$causa])) {
            throw new RuntimeException('Elige la causa.');
        }
        if ($causa === 'otro' && trim((string) $causaOtro) === '') {
            throw new RuntimeException('Escribe cuál es la otra causa.');
        }
        $ctx = $this->contextoDeOrigen($origen, $origenId, $partyId);

        return DB::table('lecciones')->insertGetId(['origen' => $origen, 'origen_id' => $origenId, 'party_id' => $ctx['party'], 'titulo' => trim($titulo), 'causa' => $causa,
            'causa_otro' => $causa === 'otro' ? trim((string) $causaOtro) : null, 'que_hacer' => trim($queHacer), 'proyecto_id' => $ctx['proyecto'],
            'linea_solucion_id' => $ctx['linea'], 'tipo_entidad' => $ctx['entidad'], 'sobre' => $sobre, 'created_by' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
    }

    /** Abrirla (desde la pantalla o desde un aviso) cuenta como usarla. */
    public function usar(int $leccionId): void
    {
        DB::table('lecciones')->where('id', $leccionId)->increment('usada');
    }

    /**
     * Las lecciones, buscando sin tildes ni mayúsculas en título, qué hacer, causa, origen y tipo de negocio, de la
     * más usada a la menos usada. El origen puede ser uno o varios (un grupo de «Todo el ciclo»).
     *
     * @param  string|list<string>|null  $origen
     * @return list<array<string, mixed>>
     */
    public function lista(string $buscar = '', ?string $causa = null, string|array|null $origen = null): array
    {
        $q = $this->base($buscar)->when($causa !== null && $causa !== '', fn ($q) => $q->where('le.causa', $causa))
            ->when(is_array($origen), fn ($q) => $q->whereIn('le.origen', $origen))->when(is_string($origen) && $origen !== '', fn ($q) => $q->where('le.origen', $origen));

        return $q->orderByDesc('le.usada')->orderByDesc('le.id')->get(['le.*', 'l.nombre as linea', 'pa.razon_social as party'])->map(fn ($x): array => $this->fila($x))->all();
    }

    /** @return array<string, int> causa => cuántas (con la búsqueda y el origen puestos) */
    public function porCausa(string $buscar = '', ?string $origen = null): array
    {
        return $this->base($buscar)->when($origen !== null && $origen !== '', fn ($q) => $q->where('le.origen', $origen))->selectRaw('le.causa, count(*) as n')->groupBy('le.causa')->pluck('n', 'causa')->map(fn ($n): int => (int) $n)->all();
    }

    /** @return array<string, int> origen => cuántas (con la búsqueda puesta) */
    public function porOrigen(string $buscar = ''): array
    {
        return $this->base($buscar)->selectRaw('le.origen, count(*) as n')->groupBy('le.origen')->pluck('n', 'origen')->map(fn ($n): int => (int) $n)->all();
    }

    /**
     * Observación 21.14 (MV-191): cuántas lecciones hay de cada causa dentro de cada origen (con la búsqueda puesta),
     * para mostrar debajo del origen elegido solo sus causas, y con «Todo el ciclo» agrupadas por tipo.
     *
     * @return array<string, array<string, int>> origen => causa => cuántas
     */
    public function porOrigenYCausa(string $buscar = ''): array
    {
        $r = [];
        foreach ($this->base($buscar)->selectRaw('le.origen, le.causa, count(*) as n')->groupBy('le.origen', 'le.causa')->get() as $x) {
            $r[(string) $x->origen][(string) $x->causa] = (int) $x->n;
        }

        return $r;
    }

    private function base(string $buscar)
    {
        $q = DB::table('lecciones as le')->leftJoin('lineas_solucion as l', 'l.id', '=', 'le.linea_solucion_id')->leftJoin('parties as pa', 'pa.id', '=', 'le.party_id');
        foreach (preg_split('/\s+/u', trim($buscar)) ?: [] as $w) {
            if ($w !== '') {
                $p = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $w).'%';
                $q->whereRaw("unaccent(lower(le.titulo || ' ' || le.que_hacer || ' ' || le.causa || ' ' || coalesce(le.causa_otro, '') || ' ' || coalesce(le.sobre, '') || ' ' || coalesce(pa.razon_social, '') || ' ' || coalesce(l.nombre, ''))) like unaccent(lower(?))", [$p]);
            }
        }

        return $q;
    }

    /**
     * De dónde salió: su código, su nombre y su enlace («PRY-2024-0001 · Videovigilancia…», «OP-2026-0007 · …»,
     * «LP-SM-12-2026 · …», «OC-2026-0031 · proveedor», «TK-0018 · equipo», o la ficha del proveedor).
     *
     * @return array{codigo: string, nombre: string, url: ?string}
     */
    public function referencia(string $origen, ?int $origenId, ?int $partyId): array
    {
        $r = match ($origen) {
            'proyecto' => ($p = DB::table('proyectos')->find($origenId)) ? ['codigo' => (string) $p->codigo, 'nombre' => (string) $p->nombre, 'url' => "/proyectos/{$p->id}"] : null,
            'oportunidad' => ($o = DB::table('oportunidades')->find($origenId)) ? ['codigo' => (string) $o->numero, 'nombre' => (string) $o->nombre, 'url' => "/oportunidades/{$o->id}"] : null,
            'licitacion' => ($l = DB::table('licitaciones')->find($origenId)) ? ['codigo' => (string) $l->nomenclatura, 'nombre' => (string) $l->objeto, 'url' => "/licitaciones/{$l->id}"] : null,
            'compras' => $origenId !== null && ($o = DB::table('ordenes')->find($origenId)) ? ['codigo' => (string) $o->codigo, 'nombre' => (string) ($o->proveedor_nombre ?? ''), 'url' => "/ordenes/{$o->id}"] : null,
            'postventa' => ($t = DB::table('tickets_postventa')->find($origenId)) ? ['codigo' => (string) $t->codigo, 'nombre' => (string) $t->equipo, 'url' => "/postventa/ticket/{$t->id}"] : null,
            default => null,
        };
        if ($r === null && $partyId !== null && ($pa = DB::table('parties')->find($partyId))) {
            $r = ['codigo' => 'Proveedor', 'nombre' => (string) $pa->razon_social, 'url' => "/personas/{$pa->id}"];
        }

        return $r ?? ['codigo' => '—', 'nombre' => '', 'url' => null];
    }

    /** @return array<string, mixed> */
    private function fila(object $x): array
    {
        $origen = (string) ($x->origen ?? 'proyecto');
        $ref = $this->referencia($origen, $x->origen_id === null ? null : (int) $x->origen_id, $x->party_id === null ? null : (int) $x->party_id);

        return ['id' => (int) $x->id, 'titulo' => (string) $x->titulo, 'origen' => $origen, 'origen_nombre' => self::ORIGENES[$origen]['nombre'] ?? $origen, 'causa' => (string) $x->causa,
            'causa_nombre' => $x->causa === 'otro' && $x->causa_otro ? (string) $x->causa_otro : $this->nombreCausa($origen, (string) $x->causa),
            'que_hacer' => (string) $x->que_hacer, 'proyecto_id' => $x->proyecto_id === null ? null : (int) $x->proyecto_id, 'codigo' => $ref['codigo'], 'proyecto' => $ref['nombre'], 'url' => $ref['url'],
            'party' => $x->party ?? null, 'linea' => $x->linea, 'entidad' => $x->tipo_entidad, 'usada' => (int) $x->usada, 'sobre' => $x->sobre];
    }

    /**
     * El contexto de lo que se está mirando, para buscar casos parecidos: su ficha (cliente, entidad o proveedor), su
     * tipo de negocio, su tipo de entidad, lo propio que no se sugiere (su proyecto o su mismo registro) y los textos
     * con los que se compara (partidas, ítems de la orden o el equipo).
     *
     * @return array{party: ?int, linea: ?int, entidad: ?string, proyecto: ?int, propio: array{0: string, 1: int}|null, textos: list<string>, quien: string}|null
     */
    public function contexto(string $tipo, int $id): ?array
    {
        if (in_array($tipo, ['cotizacion', 'presupuesto'], true)) {
            $fila = $tipo === 'cotizacion'
                ? DB::table('cotizaciones as x')->leftJoin('oportunidades as o', 'o.id', '=', 'x.oportunidad_id')->where('x.id', $id)->first(['o.linea_solucion_id', 'o.cuenta_id', 'x.presupuesto_id', 'o.id as oportunidad_id'])
                : DB::table('presupuestos as x')->leftJoin('oportunidades as o', 'o.id', '=', 'x.oportunidad_id')->where('x.id', $id)->first(['o.linea_solucion_id', 'o.cuenta_id', 'x.id as presupuesto_id', 'o.id as oportunidad_id', 'x.proyecto_id']);
            if ($fila === null) {
                return null;
            }
            $presupuesto = $fila->presupuesto_id ?? null;
            $proyecto = $fila->proyecto_id ?? DB::table('proyectos')->where('oportunidad_id', $fila->oportunidad_id)->value('id');
            $ctx = $this->contextoDeOrigen('oportunidad', $fila->oportunidad_id === null ? null : (int) $fila->oportunidad_id);

            return [...$ctx, 'proyecto' => $proyecto === null ? null : (int) $proyecto, 'propio' => null, 'quien' => 'cliente',
                'textos' => $presupuesto === null ? [] : DB::table('presupuesto_partidas')->where('presupuesto_id', $presupuesto)->pluck('descripcion')->map(fn ($d): string => (string) $d)->all()];
        }
        $origen = ['oportunidad' => 'oportunidad', 'licitacion' => 'licitacion', 'orden' => 'compras', 'ticket' => 'postventa', 'proveedor' => 'compras'][$tipo] ?? null;
        if ($origen === null) {
            return null;
        }
        $ctx = $tipo === 'proveedor' ? ['proyecto' => null, 'party' => $id, 'linea' => null, 'entidad' => null] : $this->contextoDeOrigen($origen, $id);
        $textos = match ($tipo) {
            'orden' => DB::table('orden_lineas')->where('orden_id', $id)->pluck('descripcion')->map(fn ($d): string => (string) $d)->all(),
            'ticket' => [(string) DB::table('tickets_postventa')->where('id', $id)->value('equipo')],
            'licitacion' => [(string) DB::table('licitaciones')->where('id', $id)->value('objeto')],
            'oportunidad' => [(string) DB::table('oportunidades')->where('id', $id)->value('nombre')],
            default => [],
        };

        return [...$ctx, 'propio' => $tipo === 'proveedor' ? null : [$origen, $id], 'textos' => array_values(array_filter($textos)), 'quien' => in_array($tipo, ['orden', 'proveedor'], true) ? 'proveedor' : 'cliente'];
    }

    /**
     * Las lecciones de casos parecidos para lo que se está mirando, sin las que la persona dijo «No aplica». Si
     * todavía no hay sugerencias guardadas, las propone por parecido y las guarda; las que dejó la IA se respetan y
     * van primero. Puntos: misma ficha (cliente, entidad o proveedor) 3.5; mismo tipo de negocio 2; mismo tipo de
     * entidad 1.5; algo parecido en partidas, ítems o equipo 2. Desde 3.5, se sugiere.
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
        // En una orden o la ficha de un proveedor, solo lo aprendido de compras (de ese proveedor o de ese material).
        $candidatas = DB::table('lecciones')->whereNotIn('id', $existentes)->when(in_array($tipo, ['orden', 'proveedor'], true), fn ($q) => $q->where('origen', 'compras'))
            ->when($ctx['proyecto'] !== null, fn ($q) => $q->where(fn ($w) => $w->whereNull('proyecto_id')->orWhere('proyecto_id', '!=', $ctx['proyecto'])))
            ->when($ctx['propio'] !== null, fn ($q) => $q->whereNot(fn ($w) => $w->where('origen', $ctx['propio'][0])->where('origen_id', $ctx['propio'][1])))->get();
        $parecido = fn (string $a, string $b): bool => $a !== '' && $b !== '' && similar_text(Str::lower(Str::ascii($a)), Str::lower(Str::ascii($b))) / max(1, min(mb_strlen($a), mb_strlen($b))) > 0.6;
        foreach ($candidatas as $le) {
            $puntos = 0.0;
            $motivos = [];
            if ($ctx['party'] !== null && (int) $le->party_id === (int) $ctx['party']) {
                $puntos += 3.5;
                $motivos[] = $ctx['quien'] === 'proveedor' ? 'el mismo proveedor' : 'el mismo cliente o entidad';
            }
            if ($ctx['linea'] !== null && (int) $le->linea_solucion_id === (int) $ctx['linea']) {
                $puntos += 2;
                $motivos[] = 'mismo tipo de negocio';
            }
            if ($ctx['entidad'] !== null && $le->tipo_entidad === $ctx['entidad']) {
                $puntos += 1.5;
                $motivos[] = 'mismo tipo de entidad';
            }
            if ($le->sobre !== null && collect($ctx['textos'])->contains(fn (string $t): bool => $parecido($t, (string) $le->sobre))) {
                $puntos += 2;
                $motivos[] = $tipo === 'orden' ? 'un material parecido' : ($tipo === 'ticket' ? 'un equipo parecido' : 'una partida parecida');
            }
            if ($puntos >= 3.5) {
                DB::table('leccion_sugerencias')->insert(['leccion_id' => $le->id, 'contexto_tipo' => $tipo, 'contexto_id' => $id, 'origen' => 'parecido', 'motivo' => Str::ucfirst(implode(' y ', $motivos)), 'puntaje' => $puntos, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        return DB::table('leccion_sugerencias as s')->join('lecciones as le', 'le.id', '=', 's.leccion_id')->leftJoin('lineas_solucion as l', 'l.id', '=', 'le.linea_solucion_id')->leftJoin('parties as pa', 'pa.id', '=', 'le.party_id')
            ->where('s.contexto_tipo', $tipo)->where('s.contexto_id', $id)->where('s.estado', '!=', 'no_aplica')
            ->orderByRaw("s.origen = 'ia' desc")->orderByDesc('s.puntaje')->orderByDesc('le.usada')
            ->get(['le.*', 'l.nombre as linea', 'pa.razon_social as party', 's.id as sugerencia_id', 's.origen as sugerida_por', 's.motivo', 's.estado'])
            ->map(fn ($x): array => [...$this->fila($x), 'sugerencia_id' => (int) $x->sugerencia_id, 'sugerida_por' => (string) $x->sugerida_por, 'motivo' => (string) $x->motivo, 'estado' => (string) $x->estado])->all();
    }

    /**
     * ¿Es momento de preguntar qué aprendimos? En una oportunidad ganada o perdida, una licitación perdida, una orden con
     * una recepción con problema o un ticket resuelto o cerrado, mientras no tenga su lección. Da la pregunta o null.
     */
    public function momento(string $tipo, int $id): ?string
    {
        $origen = ['oportunidad' => 'oportunidad', 'licitacion' => 'licitacion', 'orden' => 'compras', 'ticket' => 'postventa'][$tipo] ?? null;
        if ($origen === null || DB::table('lecciones')->where('origen', $origen)->where('origen_id', $id)->exists()) {
            return null;
        }

        return match ($tipo) {
            'oportunidad' => match (DB::table('oportunidades as o')->join('estados as e', 'e.id', '=', 'o.estado_id')->where('o.id', $id)->value('e.codigo')) {
                'ganada' => 'La ganamos. ¿Qué aprendimos para la próxima?',
                'perdida' => 'La perdimos. ¿Qué aprendimos?',
                default => null,
            },
            'licitacion' => DB::table('licitaciones')->where('id', $id)->value('estado') === 'perdida' ? 'No obtuvimos la buena pro. ¿Qué aprendimos?' : null,
            'orden' => ($p = DB::table('recepciones')->where('orden_id', $id)->whereNotNull('problema')->orderByDesc('fecha')->value('problema')) !== null
                ? (['atrasada' => 'Una recepción llegó atrasada', 'incompleta' => 'Una recepción llegó incompleta', 'calidad' => 'Una recepción llegó con mala calidad'][$p] ?? 'Una recepción tuvo un problema').'. ¿Qué aprendimos?' : null,
            'ticket' => in_array(DB::table('tickets_postventa')->where('id', $id)->value('estado'), ['resuelto', 'cerrado'], true) ? 'Se cerró el reclamo. ¿Qué aprendimos?' : null,
            default => null,
        };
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

    /** «No aplica»: no vuelve a aparecer aquí; se guarda para mejorar la sugerencia. */
    public function noAplica(int $sugerenciaId, User $u): void
    {
        DB::table('leccion_sugerencias')->where('id', $sugerenciaId)->update(['estado' => 'no_aplica', 'resuelta_por' => $u->id, 'updated_at' => now()]);
    }
}
