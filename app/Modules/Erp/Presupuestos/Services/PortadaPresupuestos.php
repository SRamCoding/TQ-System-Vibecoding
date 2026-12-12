<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

use App\Modules\Crm\Cotizaciones\Services\PortadaCotizaciones;
use App\Modules\Crm\Cuentas\Services\CuentasService;
use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Erp\Presupuestos\Estados\DefinicionPresupuesto;
use App\Modules\Erp\Presupuestos\Models\Insumo;
use App\Modules\Erp\Presupuestos\Models\LineaApu;
use App\Modules\Erp\Presupuestos\Models\PartidaDePresupuesto;
use App\Modules\Erp\Presupuestos\Models\Presupuesto;
use App\Modules\Erp\Proyectos\Services\ProyectosService;
use App\Modules\Nucleo\Models\AuditoriaCambio;
use App\Modules\Nucleo\Models\Moneda;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Portada\Facetas;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * La portada de Presupuestos (observación 20.4), con el patrón de la portada de Proyectos: una tarjeta por presupuesto
 * (por número) con su versión vigente; a la izquierda las casillas con su cantidad («Solo los míos», Revisar, Estado,
 * Vínculo, Cliente o entidad, Elaborado por); arriba el buscador, «Agrupar» y «Ordenar»; al tocar una tarjeta, el panel
 * con cómo se forma el total y sus versiones. Reemplaza las pestañas por estado de la 2.10.
 *
 * La versión vigente de un número: la que manda en su proyecto (`es_vigente`); si no hay, la más reciente que no esté
 * anulada ni reemplazada; si no, la más reciente. Su estado: Borrador, Ofertado, Vigente (aprobado y vigente),
 * Reemplazado (o aprobado que ya no manda) y Anulado.
 */
final readonly class PortadaPresupuestos
{
    public const array ESTADOS = ['borrador' => 'Borrador', 'ofertado' => 'Ofertado', 'vigente' => 'Vigente', 'reemplazado' => 'Reemplazado', 'anulado' => 'Anulado'];

    public const array VINCULOS = ['con-proyecto' => 'Con proyecto', 'solo-oportunidad' => 'Solo oportunidad', 'internos' => 'Internos'];

    public const array AGRUPAR = ['sin' => 'Sin agrupar', 'cliente' => 'Por cliente o entidad', 'oportunidad' => 'Por oportunidad', 'proyecto' => 'Por proyecto'];

    public const array ORDENES = ['recientes' => 'Más recientes', 'monto' => 'Mayor monto'];

    /** Avisos, en su orden; cada uno es también un valor de «Revisar» (y de `?aviso=`). */
    public const array AVISOS = ['sin-producto'];

    /** Observación 21.2 (MV-179): al entrar se ve lo vivo; lo reemplazado y lo anulado, marcándolo en «Estado». */
    public const array ESTADOS_VIVOS = ['borrador', 'ofertado', 'vigente'];

    public const string INTERNO = 'Techquk · interno';

    /**
     * Una ficha por número, con su versión vigente.
     *
     * @return list<array<string, mixed>>
     */
    public function fichas(): array
    {
        $filas = Presupuesto::query()->with('estado')->orderBy('numero')->orderByDesc('numero_version')->get();
        $vigentes = [];

        foreach ($filas->groupBy('numero') as $versiones) {
            $vigentes[] = [
                $versiones->first(fn (Presupuesto $p): bool => $p->es_vigente)
                    ?? $versiones->first(fn (Presupuesto $p): bool => ! in_array($p->estado->codigo, [DefinicionPresupuesto::ANULADO, DefinicionPresupuesto::REEMPLAZADO], true))
                    ?? $versiones->first(fn (Presupuesto $p): bool => $p->estado->codigo !== DefinicionPresupuesto::ANULADO)
                    ?? $versiones->first(),
                $versiones->count(),
            ];
        }

        $ids = array_map(fn (array $v): int => $v[0]->id, $vigentes);
        $proyectos = [];

        foreach (array_unique(array_filter(array_map(fn (array $v): ?int => $v[0]->proyecto_id, $vigentes))) as $proyectoId) {
            try {
                $proyectos[$proyectoId] = ['resumen' => app(ProyectosService::class)->resumen($proyectoId), 'oportunidad' => app(ProyectosService::class)->oportunidadDe($proyectoId)];
            } catch (Throwable) {
                // Un proyecto que ya no está: la tarjeta va sin él.
            }
        }

        $opIds = array_values(array_unique(array_filter([...array_map(fn (array $v): ?int => $v[0]->oportunidad_id, $vigentes), ...array_column($proyectos, 'oportunidad')])));
        $oportunidades = app(OportunidadesService::class)->resumenesDe($opIds);
        $cuentas = app(CuentasService::class)->resumenesDe(array_values(array_unique(array_map(fn ($o): int => $o->cuentaId, $oportunidades))));
        $autores = User::query()->whereKey(array_unique(array_map(fn (array $v): int => (int) $v[0]->created_by, $vigentes)))->pluck('name', 'id');
        $monedas = Moneda::query()->pluck('simbolo', 'id');
        $sinProducto = $this->materialesSinProducto($ids);
        $cotizaciones = app(PortadaCotizaciones::class)->dePresupuestos($ids);
        $fichas = [];

        foreach ($vigentes as [$p, $cuantas]) {
            $proyecto = $proyectos[$p->proyecto_id]['resumen'] ?? null;
            $opId = $p->oportunidad_id ?? ($proyectos[$p->proyecto_id]['oportunidad'] ?? null);
            $op = $opId === null ? null : ($oportunidades[$opId] ?? null);
            $cuenta = $op === null ? null : ($cuentas[$op->cuentaId] ?? null);
            $interno = $proyecto !== null ? $proyecto->esInterno : $op === null;
            [$clienteId, $cliente] = match (true) {
                $interno => [0, self::INTERNO],
                $proyecto !== null => [$proyecto->clientePartyId, PortadaCotizaciones::sinDocumento($proyecto->clienteNombre)],
                $cuenta !== null => [$cuenta->partyId, PortadaCotizaciones::sinDocumento($cuenta->etiqueta)],
                default => [0, self::INTERNO],
            };
            $estado = match ($p->estado->codigo) {
                DefinicionPresupuesto::APROBADO => $p->es_vigente ? 'vigente' : 'reemplazado',
                DefinicionPresupuesto::OFERTADO => 'ofertado',
                DefinicionPresupuesto::REEMPLAZADO => 'reemplazado',
                DefinicionPresupuesto::ANULADO => 'anulado',
                default => 'borrador',
            };

            $fichas[] = [
                'id' => $p->id,
                'numero' => $p->numero,
                'corto' => self::corto($p->numero),
                'version' => $p->numero_version,
                'versiones' => $cuantas,
                'nombre' => $p->nombre,
                'estado' => $estado,
                'estadoCodigo' => $p->estado->codigo,
                'oportunidadId' => $p->oportunidad_id,
                'proyectoId' => $proyecto?->id,
                'pertenece' => $p->proyecto_id !== null ? ($proyecto->codigo ?? '') : ($op->numero ?? ''),
                'grupoOportunidad' => $op === null ? 'Sin oportunidad' : "{$op->numero} · {$op->nombre}",
                'grupoProyecto' => $proyecto === null ? 'Sin proyecto' : "{$proyecto->codigo} · {$proyecto->nombre}",
                'oportunidadNumero' => $op->numero ?? '',
                'proyectoCodigo' => $proyecto->codigo ?? '',
                'clienteId' => $clienteId,
                'cliente' => $cliente,
                'interno' => $interno,
                'autorId' => (int) $p->created_by,
                'autor' => (string) ($autores[$p->created_by] ?? '—'),
                'total' => (string) $p->total,
                'moneda' => (string) ($monedas[$p->moneda_id] ?? 'S/'),
                'sinProducto' => in_array($estado, ['borrador', 'ofertado', 'vigente'], true) ? ($sinProducto[$p->id] ?? 0) : 0,
                'cotizacion' => $cotizaciones[$p->id] ?? null,
                'fecha' => $p->created_at,
            ];
        }

        return $fichas;
    }

    /**
     * Los predicados de cada grupo de filtros, para `Facetas`.
     *
     * @return array<string, Closure(array<string, mixed>): bool>
     */
    public function predicados(FiltrosPresupuestos $f, ?int $usuarioId): array
    {
        return [
            'texto' => fn (array $t): bool => Facetas::contiene($f->texto, $t['numero'], $t['corto'], $t['nombre'], $t['oportunidadNumero'], $t['proyectoCodigo'], $t['grupoProyecto']),
            'mios' => fn (array $t): bool => ! $f->mios || $t['autorId'] === $usuarioId,
            'revisar' => Facetas::marcadas($f->revisar, self::revisarDe(...)),
            'estados' => Facetas::marcadas($f->estados, fn (array $t): array => [$t['estado']]),
            'vinculos' => Facetas::marcadas($f->vinculos, self::vinculosDe(...)),
            'clientes' => Facetas::marcadas($f->clientes, fn (array $t): array => [$t['clienteId']]),
            'autores' => Facetas::marcadas($f->autores, fn (array $t): array => [$t['autorId']]),
            'periodos' => Facetas::marcadas($f->periodos, fn (array $t): array => [self::anioDe($t)]),
        ];
    }

    /**
     * Las opciones de cada grupo con su cantidad (con los demás grupos aplicados).
     *
     * @param  list<array<string, mixed>>  $fichas
     * @return array<string, mixed>
     */
    public function opciones(array $fichas, FiltrosPresupuestos $f, ?int $usuarioId): array
    {
        $p = $this->predicados($f, $usuarioId);
        $revisar = Facetas::contar($fichas, $p, 'revisar', self::revisarDe(...));
        $estados = Facetas::contar($fichas, $p, 'estados', fn (array $t): array => [$t['estado']]);
        $vinculos = Facetas::contar($fichas, $p, 'vinculos', self::vinculosDe(...));
        $clientes = Facetas::contar($fichas, $p, 'clientes', fn (array $t): array => [$t['clienteId']]);
        $autores = Facetas::contar($fichas, $p, 'autores', fn (array $t): array => [$t['autorId']]);
        $nombresCliente = array_column($fichas, 'cliente', 'clienteId');
        $nombresAutor = array_column($fichas, 'autor', 'autorId');
        // Cliente o entidad: las de más presupuestos (en total) arriba.
        $totalPorCliente = array_count_values(array_column($fichas, 'clienteId'));
        arsort($totalPorCliente);
        asort($nombresAutor);
        $con = fn (array $claves, array $etiquetas, array $cuentas): array => $claves === [] ? [] : array_combine($claves, array_map(fn (int|string $c): array => ['etiqueta' => $etiquetas[$c], 'cantidad' => $cuentas[$c] ?? 0], $claves));

        return [
            'mios' => count(Facetas::filtrar($fichas, [...$p, 'mios' => fn (array $t): bool => $t['autorId'] === $usuarioId])),
            'revisar' => ['sin-producto' => ['etiqueta' => 'Materiales sin producto', 'cantidad' => $revisar['sin-producto'] ?? 0, 'punto' => 'ambar']],
            'estados' => $con(array_keys(self::ESTADOS), self::ESTADOS, $estados),
            'vinculos' => $con(array_keys(self::VINCULOS), self::VINCULOS, $vinculos),
            'clientes' => $con(array_keys($totalPorCliente), $nombresCliente, $clientes),
            'autores' => $con(array_keys($nombresAutor), $nombresAutor, $autores),
            'periodos' => Facetas::periodos($fichas, $p, self::anioDe(...)),
        ];
    }

    /**
     * Ordenadas y repartidas en secciones según «Agrupar» (sin agrupar: una sola sección sin título).
     *
     * @param  list<array<string, mixed>>  $fichas
     * @return list<array{titulo: ?string, fichas: list<array<string, mixed>>}>
     */
    public function secciones(array $fichas, string $orden, string $agrupar): array
    {
        usort($fichas, $orden === 'monto'
            ? fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2)
            : fn (array $a, array $b): int => [$b['fecha']->getTimestamp(), $b['id']] <=> [$a['fecha']->getTimestamp(), $a['id']]);

        if (! array_key_exists($agrupar, self::AGRUPAR) || $agrupar === 'sin') {
            return [['titulo' => null, 'fichas' => $fichas]];
        }

        $secciones = [];

        foreach ($fichas as $t) {
            $titulo = match ($agrupar) {
                'cliente' => $t['cliente'],
                'oportunidad' => $t['grupoOportunidad'],
                default => $t['grupoProyecto'],
            };
            $secciones[$titulo] ??= ['titulo' => $titulo, 'fichas' => []];
            $secciones[$titulo]['fichas'][] = $t;
        }

        // «Sin oportunidad» y «Sin proyecto», al final.
        $sin = array_filter($secciones, fn (array $s): bool => str_starts_with($s['titulo'], 'Sin '));

        return [...array_values(array_diff_key($secciones, $sin)), ...array_values($sin)];
    }

    /**
     * Lo que dibuja una tarjeta: número y a qué pertenece, nombre, cliente, total, el estado como chip y debajo dónde
     * está (ámbar los materiales sin producto, verde la meta del proyecto, gris la cotización en que se ofertó).
     *
     * @param  array<string, mixed>  $t
     * @return array{id: int, arriba: string, nombre: string, cliente: string, monto: string, chip: array{texto: string, tono: string}, nota: array{texto: string, tono: string}}
     */
    public static function tarjeta(array $t): array
    {
        $nota = match (true) {
            $t['sinProducto'] > 0 => ['texto' => $t['sinProducto'].($t['sinProducto'] === 1 ? ' material sin producto' : ' materiales sin producto'), 'tono' => 'ambar'],
            $t['estado'] === 'vigente' && $t['proyectoId'] !== null => ['texto' => 'meta del proyecto', 'tono' => 'verde'],
            $t['cotizacion'] !== null => ['texto' => "en {$t['cotizacion']['etiqueta']}", 'tono' => 'gris'],
            $t['estado'] === 'reemplazado' => ['texto' => 'ya no manda', 'tono' => 'gris'],
            $t['estado'] === 'anulado' => ['texto' => 'anulado', 'tono' => 'gris'],
            $t['oportunidadId'] !== null => ['texto' => 'aún sin cotizar', 'tono' => 'gris'],
            default => ['texto' => $t['interno'] ? 'interno' : 'sin cotizar', 'tono' => 'gris'],
        };

        return [
            'id' => $t['id'],
            'arriba' => "{$t['corto']} v{$t['version']}".($t['pertenece'] === '' ? '' : " · {$t['pertenece']}"),
            'nombre' => $t['nombre'],
            'cliente' => $t['cliente'],
            'monto' => $t['moneda'].' '.number_format((float) $t['total'], 2),
            'chip' => [
                'texto' => "v{$t['version']} · {$t['estado']}",
                'tono' => match ($t['estado']) {
                    'ofertado' => 'acento', 'vigente' => 'verde', default => 'gris'
                },
            ],
            'nota' => $nota,
        ];
    }

    /**
     * Lo que muestra el panel de un presupuesto: su ficha, sus montos y sus versiones, de la más reciente a la primera.
     *
     * @return array{ficha: array<string, mixed>, montos: array<string, string>, versiones: list<array<string, mixed>>, salidaVersionNueva: ?int}|null
     */
    public function panel(int $presupuestoId): ?array
    {
        $numero = Presupuesto::query()->whereKey($presupuestoId)->value('numero');
        $ficha = is_string($numero) ? collect($this->fichas())->firstWhere('numero', $numero) : null;

        if ($ficha === null) {
            return null;
        }

        $filas = Presupuesto::query()->with('estado')->where('numero', $numero)->orderByDesc('numero_version')->get();
        /** @var Presupuesto $vigente */
        $vigente = $filas->firstWhere('id', $ficha['id']);
        $enCurso = $filas->contains(fn (Presupuesto $p): bool => $p->estado->codigo === DefinicionPresupuesto::BORRADOR);

        return [
            'ficha' => $ficha,
            'montos' => [
                'costo_directo' => (string) $vigente->costo_directo, 'gastos_generales' => (string) $vigente->gastos_generales,
                'gastos_generales_pct' => (string) $vigente->gastos_generales_pct, 'utilidad' => (string) $vigente->utilidad,
                'utilidad_pct' => (string) $vigente->utilidad_pct, 'igv' => (string) $vigente->igv, 'igv_pct' => (string) $vigente->igv_pct,
                'total' => (string) $vigente->total,
            ],
            'versiones' => $filas->map(fn (Presupuesto $p): array => [
                'id' => $p->id,
                'version' => $p->numero_version,
                'estado' => mb_strtolower($p->estado->nombre),
                'fecha' => $p->created_at,
                'total' => (string) $p->total,
                'vigente' => $p->id === $ficha['id'],
            ])->values()->all(),
            // La versión nueva sale de una aprobada u ofertada, con una sola en curso a la vez (ArmadoPresupuestoService).
            'salidaVersionNueva' => ! $enCurso && in_array($vigente->estado->codigo, [DefinicionPresupuesto::APROBADO, DefinicionPresupuesto::OFERTADO], true) ? $vigente->id : null,
        ];
    }

    /** «OP-2026-0024 · PRE-02» → «PRE-02»; un número sin nada delante queda igual. */
    public static function corto(string $numero): string
    {
        $partes = explode(' · ', $numero);

        return end($partes) ?: $numero;
    }

    /**
     * D13 de la 2.9: los presupuestos en curso (borrador, ofertado o vigente) con materiales sin producto, que no se
     * podrán comparar con lo comprado. Avisa; no bloquea.
     *
     * @param  Builder<Presupuesto>  $consulta
     * @return Builder<Presupuesto>
     */
    public function enAviso(Builder $consulta, string $aviso): Builder
    {
        if ($aviso !== 'sin-producto') {
            return $consulta;
        }

        $conMaterialSinProducto = PartidaDePresupuesto::query()->select('presupuesto_id')
            ->whereIn('id', LineaApu::query()->select('presupuesto_partida_id')
                ->whereIn('insumo_id', Insumo::query()->select('id')->where('tipo', Insumo::MATERIAL)->whereNull('producto_id')));

        return $consulta->whereIn('presupuestos.id', $conMaterialSinProducto)
            ->where(fn (Builder $q): Builder => $this->enEstados($q, [DefinicionPresupuesto::BORRADOR, DefinicionPresupuesto::OFERTADO])
                ->orWhere(fn (Builder $v): Builder => $this->enEstados($v, [DefinicionPresupuesto::APROBADO])->where('presupuestos.es_vigente', true)));
    }

    /**
     * @return array<string, int>
     */
    public function avisos(): array
    {
        $avisos = [];

        foreach (self::AVISOS as $aviso) {
            $cantidad = $this->enAviso(Presupuesto::query(), $aviso)->count();

            if ($cantidad > 0) {
                $avisos[$aviso] = $cantidad;
            }
        }

        return $avisos;
    }

    /**
     * Los últimos cambios de presupuestos (su encabezado y estado), de la bitácora.
     *
     * @return list<array{quien: string, accion: string, ficha: string, presupuesto_id: ?int, cuando: CarbonImmutable}>
     */
    public function ultimosCambios(int $cuantos = 10): array
    {
        $cambios = AuditoriaCambio::query()
            ->where('auditable_type', (new Presupuesto)->getMorphClass())
            ->with('usuario:id,name')
            ->orderByDesc('fecha')->orderByDesc('id')
            ->limit($cuantos)
            ->get();
        $nombres = Presupuesto::query()->whereKey($cambios->pluck('auditable_id')->unique()->values()->all())
            ->get(['id', 'numero', 'numero_version', 'nombre'])
            ->mapWithKeys(fn (Presupuesto $p): array => [$p->id => "{$p->numero} v{$p->numero_version} · {$p->nombre}"]);

        return $cambios->map(fn (AuditoriaCambio $c): array => [
            'quien' => $c->usuario->name ?? 'Alguien',
            'accion' => $c->evento->etiqueta(),
            'ficha' => (string) ($nombres[$c->auditable_id] ?? 'un presupuesto'),
            'presupuesto_id' => isset($nombres[$c->auditable_id]) ? $c->auditable_id : null,
            'cuando' => $c->fecha,
        ])->values()->all();
    }

    /** MV-179: el año de un presupuesto para «Periodo», el de su alta. */
    private static function anioDe(array $t): int
    {
        return (int) $t['fecha']->format('Y');
    }

    /**
     * @param  array<string, mixed>  $t
     * @return list<string>
     */
    private static function revisarDe(array $t): array
    {
        return $t['sinProducto'] > 0 ? ['sin-producto'] : [];
    }

    /**
     * Con proyecto; solo oportunidad (sin proyecto todavía); internos (sin cliente: proyecto interno o sin nada).
     *
     * @param  array<string, mixed>  $t
     * @return list<string>
     */
    private static function vinculosDe(array $t): array
    {
        return array_values(array_filter([
            $t['proyectoId'] !== null ? 'con-proyecto' : null,
            $t['oportunidadId'] !== null && $t['proyectoId'] === null ? 'solo-oportunidad' : null,
            $t['interno'] ? 'internos' : null,
        ]));
    }

    /**
     * Cuántos materiales distintos sin producto tiene cada presupuesto.
     *
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function materialesSinProducto(array $ids): array
    {
        return LineaApu::query()
            ->join('presupuesto_partidas', 'presupuesto_partidas.id', '=', 'apu_insumos.presupuesto_partida_id')
            ->join('insumos', 'insumos.id', '=', 'apu_insumos.insumo_id')
            ->where('insumos.tipo', Insumo::MATERIAL)->whereNull('insumos.producto_id')
            ->whereIn('presupuesto_partidas.presupuesto_id', $ids)
            ->groupBy('presupuesto_partidas.presupuesto_id')
            ->selectRaw('presupuesto_partidas.presupuesto_id as id, count(distinct insumos.id) as n')
            ->pluck('n', 'id')->map(fn (mixed $n): int => (int) $n)->all();
    }

    /**
     * @param  Builder<Presupuesto>  $consulta
     * @param  list<string>  $codigos
     * @return Builder<Presupuesto>
     */
    private function enEstados(Builder $consulta, array $codigos): Builder
    {
        return $consulta->whereHas('estado', fn (Builder $q): Builder => $q->whereIn('codigo', $codigos));
    }
}
