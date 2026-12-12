<?php

declare(strict_types=1);

namespace App\Modules\Crm\Cotizaciones\Services;

use App\Modules\Crm\Cotizaciones\CotizacionesServiceProvider;
use App\Modules\Crm\Cotizaciones\Estados\DefinicionCotizacion;
use App\Modules\Crm\Cotizaciones\Models\Cotizacion;
use App\Modules\Crm\Cuentas\Services\CuentasService;
use App\Modules\Crm\Oportunidades\Services\OportunidadesService;
use App\Modules\Nucleo\Models\AuditoriaCambio;
use App\Modules\Nucleo\Models\HistorialEstado;
use App\Modules\Nucleo\Models\Moneda;
use App\Modules\Nucleo\Models\Motivo;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Portada\Facetas;
use App\Modules\Nucleo\Services\ParametrosService;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * La portada de Cotizaciones (observación 20.4), con el patrón de la portada de Proyectos: una tarjeta por cotización
 * (por número) con su versión vigente; a la izquierda las casillas con su cantidad («Solo mías», Revisar, Estado,
 * Cliente o entidad, Ejecutivo); arriba el buscador, «Agrupar» y «Ordenar»; al tocar una tarjeta, el panel con sus
 * versiones. Reemplaza las pestañas por estado y el árbol de carpetas de la 2.22b.
 *
 * La versión vigente de un número: la aceptada; si no hay, la más reciente que no esté anulada ni reemplazada. Su
 * estado en la tarjeta: Borrador (borrador, por aprobar o aprobada sin emitir), Enviada (emitida y en plazo), Aceptada,
 * Rechazada y Vencida (vencida, o emitida con la validez ya pasada aunque el proceso nocturno aún no la marque).
 */
final readonly class PortadaCotizaciones
{
    /** Observación 20.4: «Por vencer en 7 días» y el ámbar de la validez. */
    public const int DIAS_POR_VENCER = 7;

    public const array ESTADOS = ['borrador' => 'Borrador', 'enviada' => 'Enviada', 'aceptada' => 'Aceptada', 'rechazada' => 'Rechazada', 'vencida' => 'Vencida'];

    /** Observación 21.2 (MV-179): al entrar se ve lo vivo; lo ganado, perdido o vencido, marcándolo en «Estado». */
    public const array ESTADOS_VIVOS = ['borrador', 'enviada'];

    public const array REVISAR = ['por-vencer' => 'Por vencer en 7 días', 'vencidas' => 'Vencidas'];

    public const array AGRUPAR = ['sin' => 'Sin agrupar', 'cliente' => 'Por cliente o entidad', 'oportunidad' => 'Por oportunidad'];

    public const array ORDENES = ['recientes' => 'Más recientes', 'monto' => 'Mayor monto', 'vencen' => 'Vencen antes'];

    /** Los valores de «Revisar» que llegan por `?aviso=` (Mien y enlaces guardados). */
    public const array AVISOS = ['por-vencer', 'vencidas'];

    /**
     * Una ficha por número, con su versión vigente.
     *
     * @return list<array<string, mixed>>
     */
    public function fichas(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $filas = Cotizacion::query()->with('estado')->orderBy('numero')->orderByDesc('numero_version')->get();
        $vigentes = [];

        foreach ($filas->groupBy('numero') as $versiones) {
            $vigente = $versiones->first(fn (Cotizacion $c): bool => $c->es_aceptada)
                ?? $versiones->first(fn (Cotizacion $c): bool => ! in_array($c->estado->codigo, [DefinicionCotizacion::ANULADA, DefinicionCotizacion::REEMPLAZADA], true))
                ?? $versiones->first(fn (Cotizacion $c): bool => $c->estado->codigo !== DefinicionCotizacion::ANULADA);

            if ($vigente !== null) {
                $vigentes[] = [$vigente, $versiones->count()];
            }
        }

        $oportunidades = app(OportunidadesService::class)->resumenesDe(array_map(fn (array $v): int => $v[0]->oportunidad_id, $vigentes));
        $cuentas = app(CuentasService::class)->resumenesDe(array_values(array_unique(array_map(fn (array $v): int => $v[0]->cuenta_id, $vigentes))));
        $ejecutivos = User::query()->whereKey(array_unique(array_map(fn ($o): int => $o->ejecutivoUserId, $oportunidades)))->pluck('name', 'id');
        $monedas = Moneda::query()->pluck('simbolo', 'id');
        $motivos = $this->motivosDeRechazo(array_map(fn (array $v): int => $v[0]->id, array_filter($vigentes, fn (array $v): bool => $v[0]->estado->codigo === DefinicionCotizacion::RECHAZADA)));
        $fichas = [];

        foreach ($vigentes as [$c, $cuantas]) {
            $op = $oportunidades[$c->oportunidad_id] ?? null;
            $estado = $this->estadoEnTarjeta($c, $hoy);
            $dias = $c->fecha_vencimiento === null ? null : (int) $hoy->diffInDays(CarbonImmutable::parse($c->fecha_vencimiento->toDateString()), false);

            $fichas[] = [
                'id' => $c->id,
                'numero' => $c->numero,
                'corto' => self::corto($c->numero),
                'version' => $c->numero_version,
                'versiones' => $cuantas,
                'oportunidadId' => $c->oportunidad_id,
                'oportunidadNumero' => $op->numero ?? '',
                'oportunidadNombre' => $op->nombre ?? 'Oportunidad',
                'cuentaId' => $c->cuenta_id,
                'cliente' => self::sinDocumento($cuentas[$c->cuenta_id]->etiqueta ?? 'Cuenta'),
                'ejecutivoId' => $op->ejecutivoUserId ?? 0,
                'ejecutivo' => (string) ($ejecutivos[$op->ejecutivoUserId ?? 0] ?? '—'),
                'total' => (string) $c->total,
                'moneda' => (string) ($monedas[$c->moneda_id] ?? 'S/'),
                'estado' => $estado,
                'estadoCodigo' => $c->estado->codigo,
                'estadoNombre' => $c->estado->nombre,
                'vence' => $c->fecha_vencimiento,
                'dias' => $dias,
                'aceptadaEl' => $c->fecha_aceptacion,
                'motivoRechazo' => $motivos[$c->id] ?? null,
                'fecha' => $c->created_at,
                'presupuestoId' => $c->presupuesto_id,
            ];
        }

        return $fichas;
    }

    /**
     * Los predicados de cada grupo de filtros, para `Facetas`.
     *
     * @return array<string, \Closure(array<string, mixed>): bool>
     */
    public function predicados(FiltrosCotizaciones $f, ?int $usuarioId): array
    {
        return [
            'texto' => fn (array $t): bool => Facetas::contiene($f->texto, $t['numero'], $t['corto'], $t['oportunidadNumero'], $t['oportunidadNombre'], $t['cliente']),
            'mias' => fn (array $t): bool => ! $f->mias || $t['ejecutivoId'] === $usuarioId,
            'revisar' => Facetas::marcadas($f->revisar, self::revisarDe(...)),
            'estados' => Facetas::marcadas($f->estados, fn (array $t): array => [$t['estado']]),
            'clientes' => Facetas::marcadas($f->clientes, fn (array $t): array => [$t['cuentaId']]),
            'ejecutivos' => Facetas::marcadas($f->ejecutivos, fn (array $t): array => [$t['ejecutivoId']]),
            'periodos' => Facetas::marcadas($f->periodos, fn (array $t): array => [self::anioDe($t)]),
        ];
    }

    /**
     * Las opciones de cada grupo con su cantidad (con los demás grupos aplicados).
     *
     * @param  list<array<string, mixed>>  $fichas
     * @return array<string, mixed>
     */
    public function opciones(array $fichas, FiltrosCotizaciones $f, ?int $usuarioId): array
    {
        $p = $this->predicados($f, $usuarioId);
        $revisar = Facetas::contar($fichas, $p, 'revisar', self::revisarDe(...));
        $estados = Facetas::contar($fichas, $p, 'estados', fn (array $t): array => [$t['estado']]);
        $clientes = Facetas::contar($fichas, $p, 'clientes', fn (array $t): array => [$t['cuentaId']]);
        $ejecutivos = Facetas::contar($fichas, $p, 'ejecutivos', fn (array $t): array => [$t['ejecutivoId']]);
        $nombresCliente = array_column($fichas, 'cliente', 'cuentaId');
        $nombresEjecutivo = array_column($fichas, 'ejecutivo', 'ejecutivoId');

        // Cliente o entidad: las de más cotizaciones (en total) arriba.
        $totalPorCliente = array_count_values(array_column($fichas, 'cuentaId'));
        arsort($totalPorCliente);
        asort($nombresEjecutivo);

        return [
            'mias' => count(Facetas::filtrar($fichas, [...$p, 'mias' => fn (array $t): bool => $t['ejecutivoId'] === $usuarioId])),
            'revisar' => [
                'por-vencer' => ['etiqueta' => self::REVISAR['por-vencer'], 'cantidad' => $revisar['por-vencer'] ?? 0, 'punto' => 'ambar'],
                'vencidas' => ['etiqueta' => self::REVISAR['vencidas'], 'cantidad' => $revisar['vencidas'] ?? 0, 'punto' => 'coral'],
            ],
            'estados' => array_map(fn (string $clave): array => ['etiqueta' => self::ESTADOS[$clave], 'cantidad' => $estados[$clave] ?? 0], array_combine(array_keys(self::ESTADOS), array_keys(self::ESTADOS))),
            'clientes' => array_map(fn (int $id): array => ['etiqueta' => $nombresCliente[$id], 'cantidad' => $clientes[$id] ?? 0], array_combine(array_keys($totalPorCliente), array_keys($totalPorCliente))),
            'ejecutivos' => array_map(fn (int $id): array => ['etiqueta' => $nombresEjecutivo[$id], 'cantidad' => $ejecutivos[$id] ?? 0], array_combine(array_keys($nombresEjecutivo), array_keys($nombresEjecutivo))),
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
        usort($fichas, match ($orden) {
            'monto' => fn (array $a, array $b): int => bccomp($b['total'], $a['total'], 2),
            // Vencen antes: las enviadas por su fecha de vencimiento; después las demás, más recientes primero.
            'vencen' => fn (array $a, array $b): int => [$a['estado'] === 'enviada' ? 0 : 1, $a['estado'] === 'enviada' ? $a['dias'] : 0, -$a['fecha']->getTimestamp()]
                <=> [$b['estado'] === 'enviada' ? 0 : 1, $b['estado'] === 'enviada' ? $b['dias'] : 0, -$b['fecha']->getTimestamp()],
            default => fn (array $a, array $b): int => [$b['fecha']->getTimestamp(), $b['id']] <=> [$a['fecha']->getTimestamp(), $a['id']],
        });

        if ($agrupar === 'sin' || ! array_key_exists($agrupar, self::AGRUPAR)) {
            return [['titulo' => null, 'fichas' => $fichas]];
        }

        $secciones = [];

        foreach ($fichas as $t) {
            $titulo = $agrupar === 'cliente' ? $t['cliente'] : "{$t['oportunidadNumero']} · {$t['oportunidadNombre']}";
            $secciones[$titulo] ??= ['titulo' => $titulo, 'fichas' => []];
            $secciones[$titulo]['fichas'][] = $t;
        }

        return array_values($secciones);
    }

    /**
     * Lo que dibuja una tarjeta: el código chico, el nombre de la oportunidad, el cliente, el total, el estado de la
     * versión como chip y la validez con su color (ámbar si vence en 7 días o menos, coral si venció, verde si se ganó,
     * gris en lo demás).
     *
     * @param  array<string, mixed>  $t
     * @return array{id: int, arriba: string, nombre: string, cliente: string, monto: string, chip: array{texto: string, tono: string}, nota: array{texto: string, tono: string}}
     */
    public static function tarjeta(array $t): array
    {
        $dias = $t['dias'];
        $nota = match ($t['estado']) {
            'enviada' => ['texto' => match (true) {
                $dias === 0 => 'vence hoy',
                $dias === 1 => 'vence mañana',
                default => "vence en {$dias} días",
            }, 'tono' => $dias !== null && $dias <= self::DIAS_POR_VENCER ? 'ambar' : 'gris'],
            'vencida' => ['texto' => $dias === null || $dias >= 0 ? 'vencida' : 'venció hace '.abs($dias).(abs($dias) === 1 ? ' día' : ' días'), 'tono' => 'coral'],
            'aceptada' => ['texto' => $t['aceptadaEl'] === null ? 'ganada' : 'ganada el '.$t['aceptadaEl']->format('d/m'), 'tono' => 'verde'],
            'rechazada' => ['texto' => $t['motivoRechazo'] === null ? 'perdida' : "perdida por {$t['motivoRechazo']}", 'tono' => 'gris'],
            default => ['texto' => $t['estadoCodigo'] === DefinicionCotizacion::POR_APROBAR ? 'sin enviar · espera aprobación' : 'sin enviar', 'tono' => 'gris'],
        };

        return [
            'id' => $t['id'],
            'arriba' => trim("{$t['corto']} · {$t['oportunidadNumero']}", ' ·'),
            'nombre' => $t['oportunidadNombre'],
            'cliente' => $t['cliente'],
            'monto' => $t['moneda'].' '.number_format((float) $t['total'], 2),
            'chip' => [
                'texto' => "v{$t['version']} · ".($t['estado'] === 'borrador' ? mb_strtolower($t['estadoNombre']) : $t['estado']),
                'tono' => match ($t['estado']) {
                    'enviada' => 'acento', 'aceptada' => 'verde', 'vencida' => 'coral', default => 'gris'
                },
            ],
            'nota' => $nota,
        ];
    }

    /**
     * Lo que muestra el panel de una cotización: su ficha y sus versiones, de la más reciente a la primera.
     *
     * @return array{ficha: array<string, mixed>, versiones: list<array<string, mixed>>, salidaVersionNueva: ?int}|null
     */
    public function panel(int $cotizacionId): ?array
    {
        $numero = Cotizacion::query()->whereKey($cotizacionId)->value('numero');

        if (! is_string($numero)) {
            return null;
        }

        $ficha = collect($this->fichas())->firstWhere('numero', $numero);

        if ($ficha === null) {
            return null;
        }

        $filas = Cotizacion::query()->with('estado')->where('numero', $numero)->orderByDesc('numero_version')->get();
        $motivos = Motivo::query()->whereKey($filas->pluck('motivo_version_id')->filter()->all())->pluck('nombre', 'id');
        $ultima = $filas->first();

        return [
            'ficha' => $ficha,
            'versiones' => $filas->map(fn (Cotizacion $c): array => [
                'id' => $c->id,
                'version' => $c->numero_version,
                'estado' => mb_strtolower($c->estado->nombre),
                'fecha' => $c->fecha_emision ?? $c->created_at,
                'total' => (string) $c->total,
                'motivo' => $c->motivo_version_detalle ?? (isset($motivos[$c->motivo_version_id]) ? mb_strtolower((string) $motivos[$c->motivo_version_id]) : null),
                'vigente' => $c->id === $ficha['id'],
            ])->values()->all(),
            // «Nueva versión» sale de la última, si ya salió al cliente (D5): la de ella, o nula si no se puede.
            'salidaVersionNueva' => $ultima !== null && in_array($ultima->estado->codigo, DefinicionCotizacion::SALE_VERSION_NUEVA, true) ? $ultima->id : null,
        ];
    }

    /**
     * Para la portada de Presupuestos: en qué cotización se ofertó cada presupuesto (la versión más reciente que lo usa).
     *
     * @param  list<int>  $presupuestoIds
     * @return array<int, array{id: int, etiqueta: string}>
     */
    public function dePresupuestos(array $presupuestoIds): array
    {
        $usos = [];

        foreach (Cotizacion::query()->whereIn('presupuesto_id', $presupuestoIds)->orderBy('numero_version')->get(['id', 'numero', 'numero_version', 'presupuesto_id']) as $c) {
            $usos[(int) $c->presupuesto_id] = ['id' => $c->id, 'etiqueta' => self::corto($c->numero)." v{$c->numero_version}"];
        }

        return $usos;
    }

    /** «Razón social · RUC» → «Razón social»: en la tarjeta va el nombre, no el documento. */
    public static function sinDocumento(string $etiqueta): string
    {
        return (string) preg_replace('/ · \d{8,11}$/', '', $etiqueta);
    }

    /** «OP-2026-0024 · COT-02» → «COT-02»; un número sin oportunidad delante queda igual. */
    public static function corto(string $numero): string
    {
        $partes = explode(' · ', $numero);

        return end($partes) ?: $numero;
    }

    /**
     * «Por vencer» del filtro de la tabla de la ficha de otras pantallas: emitidas cuya validez termina dentro de los días
     * del parámetro.
     *
     * @param  Builder<Cotizacion>  $consulta
     * @return Builder<Cotizacion>
     */
    public function enAviso(Builder $consulta, string $aviso): Builder
    {
        if ($aviso !== 'por-vencer') {
            return $consulta;
        }

        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $dias = app(ParametrosService::class)->entero(CotizacionesServiceProvider::PARAMETRO_DIAS_POR_VENCER);

        return $consulta->whereHas('estado', fn (Builder $q): Builder => $q->where('codigo', DefinicionCotizacion::EMITIDA))
            ->whereBetween('cotizaciones.fecha_vencimiento', [$hoy->toDateString(), $hoy->addDays($dias)->toDateString()]);
    }

    /**
     * Los últimos cambios de cotizaciones (encabezado y estado), de la bitácora.
     *
     * @return list<array{quien: string, accion: string, ficha: string, cotizacion_id: ?int, cuando: CarbonImmutable}>
     */
    public function ultimosCambios(int $cuantos = 10): array
    {
        $cambios = AuditoriaCambio::query()
            ->where('auditable_type', (new Cotizacion)->getMorphClass())
            ->with('usuario:id,name')
            ->orderByDesc('fecha')->orderByDesc('id')
            ->limit($cuantos)
            ->get();
        $nombres = Cotizacion::query()->whereKey($cambios->pluck('auditable_id')->unique()->values()->all())
            ->get(['id', 'numero', 'numero_version'])
            ->mapWithKeys(fn (Cotizacion $c): array => [$c->id => "{$c->numero} v{$c->numero_version}"]);

        return $cambios->map(fn (AuditoriaCambio $c): array => [
            'quien' => $c->usuario->name ?? 'Alguien',
            'accion' => $c->evento->etiqueta(),
            'ficha' => (string) ($nombres[$c->auditable_id] ?? 'una cotización'),
            'cotizacion_id' => isset($nombres[$c->auditable_id]) ? $c->auditable_id : null,
            'cuando' => $c->fecha,
        ])->values()->all();
    }

    /** MV-179: el año de una cotización para «Periodo», el de su alta. */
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
        return match (true) {
            $t['estado'] === 'enviada' && $t['dias'] !== null && $t['dias'] <= self::DIAS_POR_VENCER => ['por-vencer'],
            $t['estado'] === 'vencida' => ['vencidas'],
            default => [],
        };
    }

    private function estadoEnTarjeta(Cotizacion $c, CarbonImmutable $hoy): string
    {
        $codigo = $c->estado->codigo;

        return match (true) {
            $c->es_aceptada || $codigo === DefinicionCotizacion::ACEPTADA => 'aceptada',
            $codigo === DefinicionCotizacion::RECHAZADA => 'rechazada',
            $codigo === DefinicionCotizacion::VENCIDA, $codigo === DefinicionCotizacion::REEMPLAZADA => 'vencida',
            $codigo === DefinicionCotizacion::EMITIDA => $c->fecha_vencimiento !== null && $c->fecha_vencimiento->toDateString() < $hoy->toDateString() ? 'vencida' : 'enviada',
            default => 'borrador',
        };
    }

    /**
     * El motivo con que el cliente rechazó cada versión («precio»), del historial de estados.
     *
     * @param  array<int, int>  $ids
     * @return array<int, string>
     */
    private function motivosDeRechazo(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $historial = HistorialEstado::query()
            ->where('documentable_type', (new Cotizacion)->getMorphClass())
            ->whereIn('documentable_id', array_values($ids))
            ->whereNotNull('motivo_id')
            ->orderBy('id')
            ->get(['documentable_id', 'motivo_id']);
        $nombres = Motivo::query()->whereKey($historial->pluck('motivo_id')->unique()->all())->pluck('nombre', 'id');
        $motivos = [];

        foreach ($historial as $h) {
            $motivos[(int) $h->documentable_id] = mb_strtolower((string) ($nombres[$h->motivo_id] ?? ''));
        }

        return array_filter($motivos);
    }
}
