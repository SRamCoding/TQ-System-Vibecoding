<?php

declare(strict_types=1);

namespace App\Modules\Erp\Compras\Services;

use App\Modules\Erp\Compras\Models\Herramienta;
use App\Modules\Nucleo\Models\User;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * MV-028: el control de las herramientas propias: qué herramienta está en qué obra, quién la tiene y cuándo debe volver.
 * Solo se controla dónde está; si su uso cuesta al proyecto queda pendiente de Sebastián.
 *
 * Observación 23.4 (MV-203): viven en Almacén › Herramientas. «Dónde está» usa los almacenes reales: la disponible
 * descansa en un almacén (el Central o uno de obra); la que está en obra, en el almacén de obra de su proyecto (o en la
 * obra, si el proyecto no tiene almacén); la que está en mantenimiento, en el taller del proveedor. Cada una puede
 * llevar su foto y la fecha en que vence su calibración o inspección.
 */
final class HerramientasService
{
    /** Las fotos de las herramientas, en el disco privado de adjuntos (se sirven por `/almacen/herramientas/fotos/{id}`). */
    public const string DISCO_FOTOS = 'adjuntos';

    /** Una calibración que vence en estos días o menos ya avisa (ámbar); vencida, en rojo. */
    public const int DIAS_AVISO_CALIBRACION = 30;

    public const array ESTADOS = ['en_almacen' => 'Disponible', 'en_obra' => 'En obra', 'en_mantenimiento' => 'En mantenimiento', 'baja' => 'De baja'];

    /** Una herramienta nueva entra a un almacén (el Central si no se dice). Su categoría, de la lista (MV-204). */
    public function registrar(string $nombre, int $categoriaId, ?string $marcaModelo, ?string $serie, ?int $almacenId = null, ?CarbonImmutable $calibracionVence = null): Herramienta
    {
        if (! DB::table('categorias_herramienta')->where('id', $categoriaId)->exists()) {
            throw new RuntimeException('Elige la categoría de la herramienta.');
        }

        $almacenId ??= $this->central();

        return DB::transaction(function () use ($nombre, $categoriaId, $marcaModelo, $serie, $almacenId, $calibracionVence): Herramienta {
            $n = (int) Herramienta::query()->count() + 1;

            return Herramienta::query()->create(['codigo' => sprintf('HER-%03d', $n), 'nombre' => trim($nombre), 'categoria_id' => $categoriaId, 'marca_modelo' => $marcaModelo,
                'serie' => $serie, 'almacen_id' => $almacenId, 'calibracion_vence' => $calibracionVence]);
        });
    }

    public function enviarAObra(int $herramientaId, int $proyectoId, int $colaboradorId, CarbonImmutable $fecha, CarbonImmutable $debeVolver, ?User $quien, ?string $nota = null): void
    {
        DB::transaction(function () use ($herramientaId, $proyectoId, $colaboradorId, $fecha, $debeVolver, $quien, $nota): void {
            $h = Herramienta::query()->lockForUpdate()->findOrFail($herramientaId);

            if ($h->estado !== 'en_almacen') {
                throw new RuntimeException('La herramienta no está disponible: primero que vuelva.');
            }

            if ($debeVolver->lt($fecha)) {
                throw new RuntimeException('La fecha de vuelta no puede ser antes de la salida.');
            }

            $h->update(['estado' => 'en_obra', 'almacen_id' => null, 'proyecto_id' => $proyectoId, 'colaborador_id' => $colaboradorId, 'salio' => $fecha, 'debe_volver' => $debeVolver]);
            $h->movimientos()->create(['tipo' => 'salida', 'fecha' => $fecha, 'proyecto_id' => $proyectoId, 'colaborador_id' => $colaboradorId, 'debe_volver' => $debeVolver, 'nota' => $nota, 'user_id' => $quien?->id]);
        });
    }

    /** Vuelve a un almacén (el Central si no se dice) o pasa al taller del proveedor si va a mantenimiento. */
    public function devolver(int $herramientaId, CarbonImmutable $fecha, bool $aMantenimiento, ?User $quien, ?string $nota = null, ?int $almacenId = null): void
    {
        $almacenId = $aMantenimiento ? null : ($almacenId ?? $this->central());

        DB::transaction(function () use ($herramientaId, $fecha, $aMantenimiento, $quien, $nota, $almacenId): void {
            $h = Herramienta::query()->lockForUpdate()->findOrFail($herramientaId);

            if (! in_array($h->estado, ['en_obra', 'en_mantenimiento'], true)) {
                throw new RuntimeException('La herramienta ya está disponible en un almacén.');
            }

            $h->movimientos()->create(['tipo' => $aMantenimiento ? 'mantenimiento' : 'devolucion', 'fecha' => $fecha, 'proyecto_id' => $h->proyecto_id, 'colaborador_id' => $h->colaborador_id, 'nota' => $nota, 'user_id' => $quien?->id]);
            $h->update(['estado' => $aMantenimiento ? 'en_mantenimiento' : 'en_almacen', 'almacen_id' => $almacenId, 'proyecto_id' => null, 'colaborador_id' => null, 'salio' => null, 'debe_volver' => null]);
        });
    }

    /** Guarda la foto de la herramienta y borra la anterior. */
    public function cambiarFoto(int $herramientaId, string $contenido, string $extension): void
    {
        $ruta = 'herramientas/'.$herramientaId.'-'.bin2hex(random_bytes(4)).'.'.$extension;
        Storage::disk(self::DISCO_FOTOS)->put($ruta, $contenido);
        $anterior = Herramienta::query()->whereKey($herramientaId)->value('foto_ruta');
        Herramienta::query()->whereKey($herramientaId)->update(['foto_ruta' => $ruta]);

        if ($anterior !== null && $anterior !== $ruta) {
            Storage::disk(self::DISCO_FOTOS)->delete($anterior);
        }
    }

    public function quitarFoto(int $herramientaId): void
    {
        $anterior = Herramienta::query()->whereKey($herramientaId)->value('foto_ruta');
        Herramienta::query()->whereKey($herramientaId)->update(['foto_ruta' => null]);

        if ($anterior !== null) {
            Storage::disk(self::DISCO_FOTOS)->delete($anterior);
        }
    }

    /** Cuántas herramientas hay (para la pestaña de Almacén). */
    public function cuantas(): int
    {
        return Herramienta::query()->count();
    }

    /** @return array<int, string> los almacenes donde puede descansar una herramienta: el Central primero */
    public function almacenes(): array
    {
        return DB::table('almacenes')->whereIn('tipo', ['central', 'obra'])->orderByRaw("tipo <> 'central'")->orderBy('id')->pluck('nombre', 'id')->all();
    }

    /**
     * Todas las herramientas listas para la portada de tarjetas: estado, dónde está (clave y nombre), quién la tiene,
     * días fuera, si está atrasada, el aviso de calibración, su categoría con ícono y su foto.
     *
     * @return list<array<string, mixed>>
     */
    public function portada(): array
    {
        $hoy = CarbonImmutable::parse(Calendario::hoy());
        $almacenes = DB::table('almacenes')->get(['id', 'nombre', 'tipo', 'proyecto_id']);
        $deObra = $almacenes->whereNotNull('proyecto_id')->keyBy('proyecto_id');
        $categorias = app(CategoriasHerramientaService::class)->todas();
        $ultimo = DB::table('herramienta_movimientos')->groupBy('herramienta_id')->selectRaw('herramienta_id, max(fecha) f')->pluck('f', 'herramienta_id');

        return Herramienta::query()
            ->leftJoin('proyectos as p', 'p.id', '=', 'herramientas.proyecto_id')
            ->leftJoin('colaboradores as c', 'c.id', '=', 'herramientas.colaborador_id')
            ->orderBy('herramientas.nombre')
            ->get(['herramientas.*', 'p.codigo as proyecto_codigo', 'p.nombre as proyecto_nombre', 'c.nombres as quien'])
            ->map(function (Herramienta $h) use ($hoy, $almacenes, $deObra, $categorias, $ultimo): array {
                [$clave, $lugar] = match ($h->estado) {
                    'en_mantenimiento' => ['taller', 'Taller del proveedor'],
                    'baja' => [null, 'Dado de baja'.($h->getAttribute('baja_el') ? ' el '.CarbonImmutable::parse($h->getAttribute('baja_el'))->format('d/m/Y') : '')],
                    'en_obra' => isset($deObra[$h->proyecto_id])
                        ? ['a:'.$deObra[$h->proyecto_id]->id, $deObra[$h->proyecto_id]->nombre]
                        : ['p:'.$h->proyecto_id, 'Obra · '.$h->getAttribute('proyecto_codigo')],
                    default => ['a:'.($h->getAttribute('almacen_id') ?? $this->central()), (string) ($almacenes->firstWhere('id', $h->getAttribute('almacen_id') ?? $this->central())->nombre ?? 'Almacén')],
                };

                $diasFuera = $h->estado === 'en_obra' && $h->salio !== null ? (int) $h->salio->diffInDays($hoy) : null;
                $atrasada = $h->estado === 'en_obra' && $h->debe_volver !== null && $h->debe_volver->lt($hoy);
                $calibracion = null;
                $vence = $h->getAttribute('calibracion_vence');

                if ($vence !== null && $h->estado !== 'baja') {
                    $d = (int) $hoy->diffInDays(CarbonImmutable::parse($vence), false);
                    $calibracion = match (true) {
                        $d < 0 => ['texto' => 'Calibración vencida hace '.(-$d).' '.(-$d === 1 ? 'día' : 'días'), 'tono' => 'vencida'],
                        $d === 0 => ['texto' => 'Calibración vence hoy', 'tono' => 'vencida'],
                        $d <= self::DIAS_AVISO_CALIBRACION => ['texto' => 'Calibración vence en '.$d.' '.($d === 1 ? 'día' : 'días'), 'tono' => 'por_vencer'],
                        default => null,
                    };
                }

                $nombres = preg_split('/\s+/', trim((string) $h->getAttribute('quien'))) ?: [];
                $foto = $h->getAttribute('foto_ruta');

                return [
                    'id' => (int) $h->id, 'codigo' => $h->codigo, 'nombre' => $h->nombre, 'marca' => $h->marca_modelo, 'serie' => $h->serie,
                    'estado' => $h->estado, 'estadoNombre' => self::ESTADOS[$h->estado] ?? $h->estado,
                    'categoriaId' => $h->getAttribute('categoria_id') === null ? null : (int) $h->getAttribute('categoria_id'),
                    'categoria' => $categorias[$h->getAttribute('categoria_id')]['nombre'] ?? '—', 'svg' => $categorias[$h->getAttribute('categoria_id')]['svg'] ?? null,
                    'lugarClave' => $clave, 'lugar' => $lugar,
                    'proyecto' => $h->estado === 'en_obra' ? $h->getAttribute('proyecto_codigo').' · '.$h->getAttribute('proyecto_nombre') : null,
                    'quien' => $h->getAttribute('quien') === null ? null : implode(' ', array_slice($nombres, 0, 2)),
                    'quienCompleto' => $h->getAttribute('quien'),
                    'iniciales' => mb_strtoupper(implode('', array_map(fn (string $n): string => mb_substr($n, 0, 1), array_slice($nombres, 0, 2)))),
                    'colorPersona' => ['#7C3AED', '#0E7490', '#B45309', '#BE185D', '#15803D', '#1D4ED8'][((int) $h->colaborador_id) % 6],
                    'diasFuera' => $diasFuera, 'atrasada' => $atrasada,
                    'diasAtraso' => $atrasada ? (int) $h->debe_volver->diffInDays($hoy) : 0,
                    'salio' => $h->salio?->format('d/m/Y'), 'debeVolver' => $h->debe_volver?->format('d/m/Y'),
                    'calibracion' => $calibracion, 'calibracionVence' => $vence === null ? null : CarbonImmutable::parse($vence)->format('d/m/Y'),
                    'foto' => $foto === null ? null : '/almacen/herramientas/fotos/'.$h->id.'?v='.substr(md5((string) $foto), 0, 8),
                    'movida' => (string) ($ultimo[$h->id] ?? $h->created_at?->toDateString() ?? ''),
                ];
            })->all();
    }

    /** @return list<array{fecha: string, tipo: string, detalle: string, nota: ?string}> lo que le pasó a una herramienta, lo último primero */
    public function movimientos(int $herramientaId): array
    {
        return DB::table('herramienta_movimientos as m')
            ->leftJoin('proyectos as p', 'p.id', '=', 'm.proyecto_id')
            ->leftJoin('colaboradores as c', 'c.id', '=', 'm.colaborador_id')
            ->where('m.herramienta_id', $herramientaId)->orderByDesc('m.fecha')->orderByDesc('m.id')
            ->get(['m.fecha', 'm.tipo', 'm.nota', 'm.debe_volver', 'p.codigo', 'c.nombres'])
            ->map(fn (object $m): array => [
                'fecha' => CarbonImmutable::parse($m->fecha)->format('d/m/Y'),
                'tipo' => ['salida' => 'Salió a obra', 'devolucion' => 'Volvió', 'mantenimiento' => 'Volvió y pasó a mantenimiento'][$m->tipo] ?? $m->tipo,
                'detalle' => implode(' · ', array_filter([$m->codigo, $m->nombres, $m->tipo === 'salida' && $m->debe_volver ? 'debía volver el '.CarbonImmutable::parse($m->debe_volver)->format('d/m/Y') : null])),
                'nota' => $m->nota,
            ])->all();
    }

    private function central(): int
    {
        return (int) DB::table('almacenes')->where('tipo', 'central')->value('id');
    }
}
