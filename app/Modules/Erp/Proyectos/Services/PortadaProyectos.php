<?php

declare(strict_types=1);

namespace App\Modules\Erp\Proyectos\Services;

use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Erp\Proyectos\Estados\DefinicionProyecto;
use App\Modules\Erp\Proyectos\Models\Proyecto;
use App\Modules\Erp\Proyectos\Resumen\FiltroSalud;
use App\Modules\Erp\Proyectos\Resumen\RegistroFiltrosSalud;
use App\Modules\Nucleo\Models\AuditoriaCambio;
use App\Modules\Nucleo\Models\LineaSolucion;
use App\Modules\Nucleo\Models\Party;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Lo que lee la portada de la lista de proyectos (plan 2.10, D1), con el patrón de Cuentas: pestañas por estado, el
 * aviso de lo que hay que revisar con «Ver cuáles» y los últimos cambios. Todo filtra en la base. Solo datos del propio
 * proyecto: lo del presupuesto y el árbol se ve en la ficha, por sus pestañas.
 */
final readonly class PortadaProyectos
{
    /** Pestañas, en su orden. «Todos» son de verdad todos, también los cerrados y anulados. */
    public const array PESTANAS = ['todos', 'mios', 'en-preparacion', 'en-ejecucion', 'cerrados', 'anulados'];

    /** Avisos, en su orden; cada uno es también un valor del filtro «Revisar» de la tabla. */
    public const array AVISOS = ['jefe-inactivo'];

    /** El estado de cada pestaña que filtra por estado. */
    private const array ESTADO_DE_PESTANA = [
        'en-preparacion' => DefinicionProyecto::EN_PREPARACION,
        'en-ejecucion' => DefinicionProyecto::EN_EJECUCION,
        'cerrados' => DefinicionProyecto::CERRADO,
        'anulados' => DefinicionProyecto::ANULADO,
    ];

    /**
     * Restringe la consulta a una pestaña. «Míos»: los que la persona lleva como jefe de proyecto.
     *
     * @param  Builder<Proyecto>  $consulta
     * @return Builder<Proyecto>
     */
    public function enPestana(Builder $consulta, string $pestana, ?User $usuario): Builder
    {
        if ($pestana === 'mios') {
            return $usuario === null ? $consulta->whereRaw('false') : $consulta->where('proyectos.jefe_proyecto_user_id', $usuario->id);
        }

        $estado = self::ESTADO_DE_PESTANA[$pestana] ?? null;

        return $estado === null ? $consulta : $this->enEstados($consulta, [$estado]);
    }

    /**
     * Restringe la consulta a lo que señala un aviso: los abiertos (en preparación o en ejecución) cuyo jefe ya no está
     * activo, para cambiarlo.
     *
     * @param  Builder<Proyecto>  $consulta
     * @return Builder<Proyecto>
     */
    public function enAviso(Builder $consulta, string $aviso): Builder
    {
        return match ($aviso) {
            'jefe-inactivo' => $this->enEstados($consulta, DefinicionProyecto::ACEPTAN_COSTOS)
                ->whereIn('proyectos.jefe_proyecto_user_id', User::query()->select('id')->where('es_activo', false)),
            default => $consulta,
        };
    }

    /**
     * Cuántos hay en cada aviso; solo los que tienen alguno.
     *
     * @return array<string, int>
     */
    public function avisos(): array
    {
        $avisos = [];

        foreach (self::AVISOS as $aviso) {
            $cantidad = $this->enAviso(Proyecto::query(), $aviso)->count();

            if ($cantidad > 0) {
                $avisos[$aviso] = $cantidad;
            }
        }

        return $avisos;
    }

    /**
     * La lista de la portada con tarjetas (plan 2.61, D4): todo se filtra en la base. `$salvo` deja fuera un grupo, para
     * contar sus opciones con los demás filtros puestos (la cantidad junto a cada opción). `$saludes` trae los proyectos
     * de cada opción de salud ya calculados (`saludes()`): una opción de costo recorre los proyectos abiertos, así que se
     * calcula una vez por vista y no en cada conteo.
     *
     * @param  ?array<string, list<int>>  $saludes
     * @return Builder<Proyecto>
     */
    public function filtrar(FiltrosPortada $filtros, ?User $usuario, ?string $salvo = null, ?array $saludes = null): Builder
    {
        $consulta = Proyecto::query();
        $texto = trim($filtros->texto);

        if ($texto !== '') {
            // El cliente se busca por su ficha del núcleo (`parties`), como en el buscador de la 2.10.
            $consulta->where(fn (Builder $q) => $q->whereRaw('unaccent(proyectos.nombre) ilike unaccent(?)', ["%{$texto}%"])
                ->orWhere('proyectos.codigo', 'ilike', "%{$texto}%")
                ->orWhereIn('proyectos.party_id', Party::query()->select('id')->whereRaw('unaccent(razon_social) ilike unaccent(?)', ["%{$texto}%"])));
        }

        if ($salvo !== 'estados' && $filtros->estados !== []) {
            $this->enEstados($consulta, $filtros->estados);
        }

        if ($salvo !== 'jefes' && $filtros->jefes !== []) {
            $consulta->whereIn('proyectos.jefe_proyecto_user_id', $filtros->jefes);
        }

        if ($salvo !== 'mios' && $filtros->mios) {
            $consulta->where('proyectos.jefe_proyecto_user_id', $usuario->id ?? 0);
        }

        if ($salvo !== 'lineas' && $filtros->lineas !== []) {
            // MV-175: la línea es la de su oportunidad (los internos no tienen: quedan fuera solos).
            $consulta->whereIn('proyectos.id', array_keys(array_filter($this->lineaPorProyecto(), fn (int $l): bool => in_array($l, array_map('intval', $filtros->lineas), true))));
        }

        if ($salvo !== 'origenes' && $filtros->origenes !== [] && count(array_intersect($filtros->origenes, ['contrato', 'interno'])) === 1) {
            $consulta->where('proyectos.es_interno', in_array('interno', $filtros->origenes, true));
        }

        if ($salvo !== 'periodos' && $filtros->periodos !== []) {
            $consulta->whereIn(DB::raw(FiltrosPortada::ANIO_SQL), array_map('intval', $filtros->periodos));
        }

        if ($salvo !== 'salud' && $filtros->salud !== []) {
            $saludes ??= $this->saludes($usuario);

            foreach ($filtros->salud as $clave) {
                if (isset($saludes[$clave])) {
                    $consulta->whereIn('proyectos.id', $saludes[$clave]);
                }
            }
        }

        return $consulta;
    }

    /**
     * Los proyectos de cada opción de salud que la persona puede usar.
     *
     * @return array<string, list<int>>
     */
    public function saludes(?User $usuario): array
    {
        return array_map(fn (FiltroSalud $f): array => $f->proyectos(), app(RegistroFiltrosSalud::class)->para($usuario));
    }

    /**
     * Observación 20.1 (MV-174): los avisos de cada proyecto para sus cintas, de las mismas reglas del filtro «Salud»:
     * lo que marca la cinta es exactamente lo que filtra. Un aviso nuevo registrado trae su cinta solo. Ordenados de más
     * grave a menos (los `danger` antes que los `warning`, y en el orden en que se registraron).
     *
     * @param  list<int>  $ids
     * @param  array<string, list<int>>  $saludes  de `saludes()`
     * @return array<int, list<array{texto: string, corto: string, tono: string}>>
     */
    public function avisosDe(array $ids, array $saludes, ?User $usuario): array
    {
        $filtros = app(RegistroFiltrosSalud::class)->para($usuario);
        uasort($filtros, fn (FiltroSalud $a, FiltroSalud $b): int => ($a->tono() === 'danger' ? 0 : 1) <=> ($b->tono() === 'danger' ? 0 : 1));
        $avisos = array_fill_keys($ids, []);
        foreach ($filtros as $clave => $filtro) {
            foreach (array_intersect($ids, $saludes[$clave] ?? []) as $id) {
                $avisos[$id][] = ['texto' => $filtro->cinta(), 'corto' => $filtro->cintaCorta(), 'tono' => $filtro->tono() === 'danger' ? 'coral' : 'ambar'];
            }
        }

        return $avisos;
    }

    /**
     * @param  Builder<Proyecto>  $consulta
     * @return Builder<Proyecto>
     */
    public function ordenar(Builder $consulta, string $orden): Builder
    {
        return match ($orden) {
            'fin' => $consulta->orderBy('proyectos.fecha_fin_prevista')->orderBy('proyectos.id'),
            'nombre' => $consulta->orderBy('proyectos.nombre')->orderBy('proyectos.id'),
            default => $consulta->orderByDesc('proyectos.id'),
        };
    }

    /**
     * Las opciones de cada grupo con cuántos proyectos tendrían si se marcaran, con los demás filtros puestos.
     *
     * @param  ?array<string, list<int>>  $saludes
     * @return array{estados: array<string, array{etiqueta: string, cantidad: int}>, jefes: array<int, array{etiqueta: string, cantidad: int}>, salud: array<string, array{etiqueta: string, cantidad: int, tono: string}>}
     */
    public function opciones(FiltrosPortada $filtros, ?User $usuario, ?array $saludes = null): array
    {
        $saludes ??= $this->saludes($usuario);
        $estados = [];
        $porEstado = $this->filtrar($filtros, $usuario, 'estados', $saludes)->join('estados', 'estados.id', '=', 'proyectos.estado_id')
            ->groupBy('estados.codigo')->selectRaw('estados.codigo, count(*) as n')->pluck('n', 'codigo');

        foreach ((new DefinicionProyecto)->estados() as $estado) {
            $estados[$estado->codigo] = ['etiqueta' => $estado->nombre, 'cantidad' => (int) ($porEstado[$estado->codigo] ?? 0)];
        }

        $porJefe = $this->filtrar($filtros, $usuario, 'jefes', $saludes)->groupBy('proyectos.jefe_proyecto_user_id')
            ->selectRaw('proyectos.jefe_proyecto_user_id as jefe, count(*) as n')->pluck('n', 'jefe');
        $todosLosJefes = Proyecto::query()->distinct()->pluck('jefe_proyecto_user_id')->all();
        $jefes = [];

        foreach (User::query()->whereKey($todosLosJefes)->orderBy('name')->get(['id', 'name']) as $jefe) {
            $jefes[$jefe->id] = ['etiqueta' => $jefe->name, 'cantidad' => (int) ($porJefe[$jefe->id] ?? 0)];
        }

        $base = $this->filtrar($filtros, $usuario, 'salud')->pluck('proyectos.id')->all();
        $salud = [];

        foreach (app(RegistroFiltrosSalud::class)->para($usuario) as $clave => $filtro) {
            $salud[$clave] = ['etiqueta' => $filtro->etiqueta(), 'cantidad' => count(array_intersect($base, $saludes[$clave] ?? [])), 'tono' => $filtro->tono()];
        }

        // MV-175: líneas de solución (todas las activas y las que tenga algún proyecto) y origen, con su cantidad.
        $lineaDe = $this->lineaPorProyecto();
        $conLinea = array_count_values(array_values(array_intersect_key($lineaDe, array_flip($this->filtrar($filtros, $usuario, 'lineas', $saludes)->pluck('proyectos.id')->all()))));
        $lineas = [];
        foreach (LineaSolucion::query()->where(fn (Builder $q) => $q->where('es_activa', true)->orWhereIn('id', array_unique(array_values($lineaDe))))->orderBy('nombre')->get(['id', 'nombre']) as $l) {
            $lineas[$l->id] = ['etiqueta' => $l->nombre, 'cantidad' => $conLinea[$l->id] ?? 0];
        }
        $porOrigen = $this->filtrar($filtros, $usuario, 'origenes', $saludes)->groupBy('proyectos.es_interno')->selectRaw('proyectos.es_interno as interno, count(*) as n')->pluck('n', 'interno');
        $origenes = ['contrato' => ['etiqueta' => 'De contrato', 'cantidad' => (int) ($porOrigen[0] ?? $porOrigen[''] ?? 0)], 'interno' => ['etiqueta' => 'Interno', 'cantidad' => (int) ($porOrigen[1] ?? 0)]];

        // MV-179: «Periodo», los años que tienen proyectos (del más reciente al más viejo), con su cantidad.
        $porAnio = $this->filtrar($filtros, $usuario, 'periodos', $saludes)->groupBy(DB::raw(FiltrosPortada::ANIO_SQL))
            ->selectRaw(FiltrosPortada::ANIO_SQL.' as anio, count(*) as n')->pluck('n', 'anio');
        $periodos = [];
        foreach (Periodo::opciones(Proyecto::query()->selectRaw('distinct '.FiltrosPortada::ANIO_SQL.' as anio')->pluck('anio')) as $anio => $etiqueta) {
            $periodos[$anio] = ['etiqueta' => $etiqueta, 'cantidad' => (int) ($porAnio[$anio] ?? 0)];
        }

        return ['estados' => $estados, 'jefes' => $jefes, 'salud' => $salud, 'lineas' => $lineas, 'origenes' => $origenes, 'periodos' => $periodos];
    }

    /**
     * MV-175: la línea de solución de cada proyecto, la de su oportunidad (por el servicio de Oportunidades).
     *
     * @return array<int, int> proyecto => línea
     */
    public function lineaPorProyecto(): array
    {
        $oportunidades = Proyecto::query()->whereNotNull('oportunidad_id')->pluck('oportunidad_id', 'id')->map(fn ($o): int => (int) $o)->all();
        $lineas = app(OportunidadesService::class)->lineasDeSolucion(array_values(array_unique($oportunidades)));

        return array_filter(array_map(fn (int $o): ?int => $lineas[$o] ?? null, $oportunidades), fn (?int $l): bool => $l !== null);
    }

    /**
     * Los últimos cambios de proyectos, de la bitácora: quién, qué, a cuál y cuándo.
     *
     * @return list<array{quien: string, accion: string, ficha: string, proyecto_id: ?int, cuando: CarbonImmutable}>
     */
    public function ultimosCambios(int $cuantos = 10): array
    {
        $cambios = AuditoriaCambio::query()
            ->where('auditable_type', (new Proyecto)->getMorphClass())
            ->with('usuario:id,name')
            ->orderByDesc('fecha')->orderByDesc('id')
            ->limit($cuantos)
            ->get();
        $nombres = Proyecto::query()->whereKey($cambios->pluck('auditable_id')->unique()->values()->all())
            ->get(['id', 'codigo', 'nombre'])
            ->mapWithKeys(fn (Proyecto $p): array => [$p->id => "{$p->codigo} · {$p->nombre}"]);

        return $cambios->map(fn (AuditoriaCambio $c): array => [
            'quien' => $c->usuario->name ?? 'Alguien',
            'accion' => $c->evento->etiqueta(),
            'ficha' => (string) ($nombres[$c->auditable_id] ?? 'un proyecto'),
            'proyecto_id' => isset($nombres[$c->auditable_id]) ? $c->auditable_id : null,
            'cuando' => $c->fecha,
        ])->values()->all();
    }

    /**
     * La actividad reciente de un proyecto para su Resumen (plan 2.61, D5), de la bitácora que ya existe.
     *
     * @return list<array{quien: string, accion: string, cuando: CarbonImmutable}>
     */
    public function actividadDe(int $proyectoId, int $cuantos = 8): array
    {
        return AuditoriaCambio::query()
            ->where('auditable_type', (new Proyecto)->getMorphClass())->where('auditable_id', $proyectoId)
            ->with('usuario:id,name')->orderByDesc('fecha')->orderByDesc('id')->limit($cuantos)->get()
            ->map(fn (AuditoriaCambio $c): array => ['quien' => $c->usuario->name ?? 'Alguien', 'accion' => $c->evento->etiqueta(), 'cuando' => $c->fecha])
            ->values()->all();
    }

    /**
     * @param  Builder<Proyecto>  $consulta
     * @param  list<string>  $codigos
     * @return Builder<Proyecto>
     */
    private function enEstados(Builder $consulta, array $codigos): Builder
    {
        return $consulta->whereHas('estado', fn (Builder $q): Builder => $q->whereIn('codigo', $codigos));
    }
}
