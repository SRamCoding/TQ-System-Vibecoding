<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actividades\Services;

use App\Modules\Crm\Actividades\Models\Actividad;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * MVP rápido (ficha t1-agenda): registrar una gestión y pedir la siguiente (v4: «la próxima acción es el mecanismo
 * central del CRM, con la opción explícita de no programar ninguna»). Registrar una actividad de una oportunidad
 * cierra la próxima acción pendiente de esa oportunidad (se cumplió) y deja la nueva.
 */
final readonly class ActividadesService
{
    public const string PERMISO_VER = 'crm.actividades.ver';

    public const string PERMISO_REGISTRAR = 'crm.actividades.registrar';

    /** Los atajos de la próxima acción, en días. */
    public const array PROXIMA = ['manana' => 1, 'tres_dias' => 3, 'semana' => 7];

    /**
     * @param  ?string  $proxima  'manana', 'tres_dias', 'semana' o null (ninguna)
     */
    public function registrar(string $tipo, int $cuentaId, ?int $oportunidadId, string $asunto, CarbonImmutable $fecha, ?string $resultado, ?string $proxima, ?string $asuntoProxima, User $quien): Actividad
    {
        if (! isset(Actividad::TIPOS[$tipo])) {
            throw new RuntimeException('Elige el tipo: visita, llamada, correo o reunión.');
        }

        if (trim($asunto) === '') {
            throw new RuntimeException('Escribe el asunto.');
        }

        if ($proxima !== null && ! isset(self::PROXIMA[$proxima])) {
            throw new RuntimeException('La próxima acción es mañana, en 3 días, en una semana o ninguna.');
        }

        return DB::transaction(function () use ($tipo, $cuentaId, $oportunidadId, $asunto, $fecha, $resultado, $proxima, $asuntoProxima, $quien): Actividad {
            $realizada = $fecha->lte(Calendario::ahora());

            // Al registrar lo hecho, la próxima acción pendiente de la misma oportunidad (o cuenta) queda cumplida.
            if ($realizada) {
                Actividad::query()->where('es_realizada', false)->where('cuenta_id', $cuentaId)
                    ->where(fn ($q) => $oportunidadId === null ? $q->whereNull('oportunidad_id') : $q->where('oportunidad_id', $oportunidadId))
                    ->where('fecha', '<=', Calendario::ahora()->endOfDay())
                    ->update(['es_realizada' => true, 'resultado' => DB::raw("COALESCE(resultado, 'Cumplida al registrar la gestión siguiente.')")]);
            }

            $actividad = Actividad::query()->create([
                'tipo' => $tipo, 'cuenta_id' => $cuentaId, 'oportunidad_id' => $oportunidadId, 'asunto' => trim($asunto),
                'fecha' => $fecha, 'resultado' => $resultado === null || trim($resultado) === '' ? null : trim($resultado),
                'es_realizada' => $realizada, 'responsable_user_id' => $quien->id,
            ]);

            if ($proxima !== null) {
                Actividad::query()->create([
                    'tipo' => $tipo === 'correo' ? 'llamada' : $tipo, 'cuenta_id' => $cuentaId, 'oportunidad_id' => $oportunidadId,
                    'asunto' => trim((string) $asuntoProxima) !== '' ? trim((string) $asuntoProxima) : "Seguimiento: {$actividad->asunto}",
                    'fecha' => CarbonImmutable::parse(Calendario::hoy(), 'America/Lima')->addDays(self::PROXIMA[$proxima])->setTime(10, 0),
                    'es_realizada' => false, 'responsable_user_id' => $quien->id,
                ]);
            }

            return $actividad;
        });
    }

    /**
     * MV-022: la actividad de una cuenta para la ficha de su persona o empresa: las pendientes primero y lo último hecho.
     *
     * @return list<array{tipo: string, asunto: string, fecha: CarbonImmutable, hecha: bool, resultado: ?string, quien: string, oportunidad: ?string}>
     */
    public function deCuenta(int $cuentaId, int $limite = 8): array
    {
        return Actividad::query()->where('actividades.cuenta_id', $cuentaId)
            ->leftJoin('users', 'users.id', '=', 'actividades.responsable_user_id')
            ->leftJoin('oportunidades', 'oportunidades.id', '=', 'actividades.oportunidad_id')
            ->orderBy('actividades.es_realizada')->orderByDesc('actividades.fecha')->limit($limite)
            ->get(['actividades.tipo', 'actividades.asunto', 'actividades.fecha', 'actividades.es_realizada', 'actividades.resultado', 'users.name as quien', 'oportunidades.numero as oportunidad'])
            ->map(fn (Actividad $a): array => [
                'tipo' => Actividad::TIPOS[$a->tipo] ?? $a->tipo, 'asunto' => $a->asunto, 'fecha' => CarbonImmutable::parse($a->fecha),
                'hecha' => (bool) $a->es_realizada, 'resultado' => $a->resultado, 'quien' => (string) $a->getAttribute('quien'), 'oportunidad' => $a->getAttribute('oportunidad'),
            ])->all();
    }

    /** Días hacia adelante en que una pendiente está «por vencer» (MV-025). */
    public const int DIAS_POR_VENCER = 3;

    /** vencida | por_vencer | programada | hecha (MV-025), de una actividad. */
    public static function estadoDe(bool $hecha, CarbonImmutable $fecha): string
    {
        $ahora = Calendario::ahora();

        return match (true) {
            $hecha => 'hecha',
            $fecha->lt($ahora) => 'vencida',
            $fecha->lte($ahora->endOfDay()->addDays(self::DIAS_POR_VENCER)) => 'por_vencer',
            default => 'programada',
        };
    }

    /**
     * MV-025: el color de cada día del año en la agenda del muelle: el estado más urgente de sus actividades (vencida,
     * por vencer, programada, hecha), solo las de la persona.
     *
     * @return array<string, string> 'Y-m-d' => estado
     */
    public function diasDelAnio(int $userId, int $anio): array
    {
        $orden = ['vencida' => 0, 'por_vencer' => 1, 'programada' => 2, 'hecha' => 3];
        $dias = [];

        foreach (Actividad::query()->where('responsable_user_id', $userId)->whereYear('fecha', $anio)->get(['fecha', 'es_realizada']) as $a) {
            $fecha = CarbonImmutable::parse($a->fecha)->setTimezone('America/Lima');
            $dia = $fecha->toDateString();
            $estado = self::estadoDe((bool) $a->es_realizada, $fecha);

            if (! isset($dias[$dia]) || $orden[$estado] < $orden[$dias[$dia]]) {
                $dias[$dia] = $estado;
            }
        }

        return $dias;
    }

    /**
     * Observación 8.8: las actividades de un mes de la persona, por día, como pastillas (hora, asunto y estado).
     *
     * @return array<string, list<array{hora: string, asunto: string, estado: string}>>
     */
    public function delMes(int $userId, int $anio, int $mes): array
    {
        $desde = CarbonImmutable::create($anio, $mes, 1, 0, 0, 0, 'America/Lima');
        $dias = [];

        foreach (Actividad::query()->where('responsable_user_id', $userId)->whereBetween('fecha', [$desde, $desde->endOfMonth()])->orderBy('fecha')->get(['fecha', 'asunto', 'es_realizada']) as $a) {
            $fecha = CarbonImmutable::parse($a->fecha)->setTimezone('America/Lima');
            $dias[$fecha->toDateString()][] = ['hora' => $fecha->format('H:i'), 'asunto' => $a->asunto, 'estado' => self::estadoDe((bool) $a->es_realizada, $fecha)];
        }

        return $dias;
    }

    /** Observación 8.8: cuántas actividades sin hacer quedan de días anteriores al dado. */
    public function vencidasAntesDe(int $userId, string $dia): int
    {
        return Actividad::query()->where('responsable_user_id', $userId)->where('es_realizada', false)
            ->where('fecha', '<', CarbonImmutable::parse($dia, 'America/Lima')->startOfDay())->count();
    }

    /**
     * MV-025: las actividades de un día de la persona, con quién, de qué cliente u oportunidad y su estado.
     *
     * @return list<array{id: int, tipo: string, asunto: string, hora: string, cuenta: ?string, oportunidad: ?string, estado: string, resultado: ?string, quien: string}>
     */
    public function delDia(int $userId, string $dia): array
    {
        $desde = CarbonImmutable::parse($dia, 'America/Lima')->startOfDay();

        return Actividad::query()->where('actividades.responsable_user_id', $userId)
            ->whereBetween('actividades.fecha', [$desde, $desde->endOfDay()])
            ->leftJoin('cuentas', 'cuentas.id', '=', 'actividades.cuenta_id')
            ->leftJoin('parties', 'parties.id', '=', 'cuentas.party_id')
            ->leftJoin('oportunidades', 'oportunidades.id', '=', 'actividades.oportunidad_id')
            ->leftJoin('users', 'users.id', '=', 'actividades.responsable_user_id')
            ->orderBy('actividades.fecha')
            ->get(['actividades.id', 'actividades.tipo', 'actividades.asunto', 'actividades.fecha', 'actividades.es_realizada', 'actividades.resultado', 'parties.razon_social as cuenta', 'oportunidades.numero as oportunidad', 'oportunidades.nombre as oportunidad_nombre', 'users.name as quien'])
            ->map(function (Actividad $a): array {
                $fecha = CarbonImmutable::parse($a->fecha)->setTimezone('America/Lima');

                return [
                    'id' => (int) $a->id, 'tipo' => Actividad::TIPOS[$a->tipo] ?? $a->tipo, 'asunto' => $a->asunto, 'hora' => $fecha->format('H:i'),
                    'cuenta' => $a->getAttribute('cuenta'), 'oportunidad' => $a->getAttribute('oportunidad') === null ? null : $a->getAttribute('oportunidad').' · '.$a->getAttribute('oportunidad_nombre'),
                    'estado' => self::estadoDe((bool) $a->es_realizada, $fecha), 'resultado' => $a->resultado, 'quien' => (string) $a->getAttribute('quien'),
                ];
            })->all();
    }

    /**
     * MV-025: la tarjeta «Mi agenda» de Mien: lo de hoy, lo vencido y lo que vence en los próximos días.
     *
     * @return array{hoy: list<array{asunto: string, cuando: string, cuenta: ?string}>, vencidas: list<array{asunto: string, cuando: string, cuenta: ?string}>, por_vencer: list<array{asunto: string, cuando: string, cuenta: ?string}>}
     */
    public function miAgenda(int $userId): array
    {
        $ahora = Calendario::ahora();
        $grupos = ['hoy' => [], 'vencidas' => [], 'por_vencer' => []];

        foreach (Actividad::query()->where('actividades.responsable_user_id', $userId)->where('actividades.es_realizada', false)
            ->where('actividades.fecha', '<=', $ahora->endOfDay()->addDays(self::DIAS_POR_VENCER))
            ->leftJoin('cuentas', 'cuentas.id', '=', 'actividades.cuenta_id')->leftJoin('parties', 'parties.id', '=', 'cuentas.party_id')
            ->orderBy('actividades.fecha')->get(['actividades.asunto', 'actividades.fecha', 'actividades.tipo', 'actividades.oportunidad_id', 'cuentas.party_id', 'parties.razon_social as cuenta']) as $a) {
            $fecha = CarbonImmutable::parse($a->fecha)->setTimezone('America/Lima');
            $grupo = $fecha->lt($ahora) ? 'vencidas' : ($fecha->isSameDay($ahora) ? 'hoy' : 'por_vencer');
            $grupos[$grupo][] = ['asunto' => (Actividad::TIPOS[$a->tipo] ?? $a->tipo).' · '.$a->asunto, 'cuando' => $fecha->format($grupo === 'hoy' ? 'H:i' : 'd/m H:i'), 'cuenta' => $a->getAttribute('cuenta'),
                // MV-052: adónde lleva desde el globo de Mien: la oportunidad o, si no tiene, la ficha del cliente.
                'url' => $a->oportunidad_id !== null ? '/oportunidades/'.$a->oportunidad_id : ($a->getAttribute('party_id') !== null ? '/personas/'.$a->getAttribute('party_id') : '/agenda')];
        }

        return $grupos;
    }

    /** Las vistas de «Mi agenda» (observación 15.2, MV-133), en el orden de sus chips. */
    public const array VISTAS = ['pendientes' => 'Pendientes', 'vencidas' => 'Vencidas', 'hoy' => 'Hoy', 'hechas' => 'Lo hecho', 'todas' => 'Todo'];

    /**
     * MV-133: busca mientras se escribe, sin que importen tildes ni mayúsculas, en el asunto, lo que pasó, la
     * oportunidad (número y nombre) y la empresa o entidad relacionada. Cada palabra tiene que aparecer en alguno.
     *
     * @param  Builder<Actividad>  $consulta
     * @return Builder<Actividad>
     */
    public static function buscar(Builder $consulta, string $texto): Builder
    {
        foreach (preg_split('/\s+/u', trim($texto)) ?: [] as $palabra) {
            if ($palabra === '') {
                continue;
            }
            $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $palabra).'%';
            $consulta->where(fn (Builder $q) => $q
                ->whereRaw('unaccent(lower(actividades.asunto)) like unaccent(lower(?))', [$patron])
                ->orWhereRaw("unaccent(lower(coalesce(actividades.resultado, ''))) like unaccent(lower(?))", [$patron])
                ->orWhereExists(fn ($s) => $s->from('oportunidades')->whereColumn('oportunidades.id', 'actividades.oportunidad_id')
                    ->whereRaw("unaccent(lower(oportunidades.nombre || ' ' || oportunidades.numero)) like unaccent(lower(?))", [$patron]))
                ->orWhereExists(fn ($s) => $s->from('cuentas')->join('parties', 'parties.id', '=', 'cuentas.party_id')->whereColumn('cuentas.id', 'actividades.cuenta_id')
                    ->whereRaw("unaccent(lower(coalesce(parties.razon_social, '') || ' ' || coalesce(parties.nombres, '') || ' ' || coalesce(parties.apellidos, ''))) like unaccent(lower(?))", [$patron])));
        }

        return $consulta;
    }

    /**
     * @param  Builder<Actividad>  $consulta
     * @return Builder<Actividad>
     */
    public static function deVista(Builder $consulta, string $vista): Builder
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy(), 'America/Lima');

        return match ($vista) {
            'vencidas' => $consulta->where('actividades.es_realizada', false)->where('actividades.fecha', '<', $hoy),
            'hoy' => $consulta->whereBetween('actividades.fecha', [$hoy, $hoy->endOfDay()]),
            'hechas' => $consulta->where('actividades.es_realizada', true),
            'todas' => $consulta,
            default => $consulta->where('actividades.es_realizada', false),
        };
    }

    /**
     * Cuántas hay en cada chip con la búsqueda puesta: las vistas (con el tipo elegido) y los tipos (con la vista).
     *
     * @return array{vistas: array<string, int>, tipos: array<string, int>}
     */
    public function contarAgenda(int $userId, string $texto, string $vista, ?string $tipo): array
    {
        $base = fn (): Builder => self::buscar(Actividad::query()->where('actividades.responsable_user_id', $userId), $texto);
        $vistas = [];
        foreach (array_keys(self::VISTAS) as $v) {
            $vistas[$v] = self::deVista($base(), $v)->when($tipo !== null, fn (Builder $q) => $q->where('actividades.tipo', $tipo))->count();
        }
        $tipos = self::deVista($base(), $vista)->selectRaw('actividades.tipo, count(*) as n')->groupBy('actividades.tipo')->pluck('n', 'tipo')->map(fn ($n): int => (int) $n)->all();

        return ['vistas' => $vistas, 'tipos' => $tipos];
    }

    /**
     * El buscador del calendario del muelle (MV-133): las actividades de la persona que coinciden, las más cercanas a
     * hoy primero, con su día para saltar a él.
     *
     * @return list<array{id: int, dia: string, cuando: string, tipo: string, asunto: string, relacion: ?string, hecha: bool}>
     */
    public function buscarMias(int $userId, string $texto, int $limite = 30): array
    {
        if (mb_strlen(trim($texto)) < 2) {
            return [];
        }
        $hoy = CarbonImmutable::parse(Calendario::hoy(), 'America/Lima');

        return self::buscar(Actividad::query()->with(['cuenta.party', 'oportunidad'])->where('actividades.responsable_user_id', $userId), $texto)
            ->orderByRaw('abs(extract(epoch from (actividades.fecha - ?::timestamptz)))', [$hoy->toIso8601String()])->limit($limite)->get()
            ->map(function (Actividad $a): array {
                $f = $a->fecha->setTimezone('America/Lima');

                return ['id' => (int) $a->id, 'dia' => $f->toDateString(), 'cuando' => $f->translatedFormat('D d/m').' · '.$f->format('H:i'), 'tipo' => Actividad::TIPOS[$a->tipo] ?? $a->tipo,
                    'asunto' => (string) $a->asunto, 'relacion' => $a->oportunidad?->nombre ?? $a->cuenta?->party?->razon_social, 'hecha' => (bool) $a->es_realizada];
            })->all();
    }

    /** Marca hecha una pendiente, con lo que pasó. */
    public function cumplir(int $actividadId, ?string $resultado): Actividad
    {
        $a = Actividad::query()->findOrFail($actividadId);
        $a->update(['es_realizada' => true, 'resultado' => $resultado]);

        return $a;
    }

    /**
     * La próxima acción de cada oportunidad, en lote: «Llamar a … · 21/11».
     *
     * @param  list<int>  $oportunidadIds
     * @return array<int, array{texto: string, vencida: bool}>
     */
    public function proximasDeOportunidades(array $oportunidadIds): array
    {
        if ($oportunidadIds === []) {
            return [];
        }

        $hoy = Calendario::hoy();
        $resultado = [];

        foreach (Actividad::query()->where('es_realizada', false)->whereIn('oportunidad_id', $oportunidadIds)->orderBy('fecha')->get() as $a) {
            $resultado[$a->oportunidad_id] ??= [
                'texto' => "{$a->asunto} · {$a->fecha->setTimezone('America/Lima')->format('d/m')}",
                'vencida' => $a->fecha->setTimezone('America/Lima')->toDateString() < $hoy,
            ];
        }

        return $resultado;
    }

    /**
     * Observación 9.5 (6): cuándo se registró la última actividad de cada oportunidad (cualquier tipo, hecha o no).
     *
     * @param  list<int>  $oportunidadIds
     * @return array<int, CarbonImmutable>
     */
    public function ultimaRegistrada(array $oportunidadIds): array
    {
        if ($oportunidadIds === []) {
            return [];
        }

        return Actividad::query()->whereIn('oportunidad_id', $oportunidadIds)->groupBy('oportunidad_id')->selectRaw('oportunidad_id, max(created_at) as ultima')
            ->pluck('ultima', 'oportunidad_id')->map(fn (mixed $f): CarbonImmutable => CarbonImmutable::parse((string) $f))->all();
    }

    /**
     * Observación 9.9: deja anotado algo en el historial de actividades de una oportunidad (ya hecho, sin tocar las
     * pendientes), p. ej. que el contacto llegó también por otra campaña.
     */
    public function anotar(int $cuentaId, ?int $oportunidadId, string $asunto, ?string $resultado = null): Actividad
    {
        return Actividad::query()->create(['tipo' => 'correo', 'cuenta_id' => $cuentaId, 'oportunidad_id' => $oportunidadId, 'asunto' => mb_substr(trim($asunto), 0, 200),
            'fecha' => Calendario::ahora(), 'resultado' => $resultado === null || trim($resultado) === '' ? null : mb_substr(trim($resultado), 0, 1000), 'es_realizada' => true,
            'responsable_user_id' => (int) (DB::table('oportunidades')->where('id', $oportunidadId ?? 0)->value('ejecutivo_user_id') ?? auth()->id() ?? 1)]);
    }
}
