<?php

declare(strict_types=1);

namespace App\Modules\Erp\Presupuestos\Services;

use App\Modules\Nucleo\Iconos\Icono;
use App\Modules\Nucleo\Iconos\SugerenciaDeIcono;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Observación 21.10 (MV-187): las partidas de control de un proyecto en las tarjetas de saldo del núcleo (21.8). Una
 * tarjeta por partida del primer nivel: presupuestado (la suma de sus hojas, como el árbol), gastado (lo comprometido
 * imputado a ella o a sus hijas) y su ícono por tipo; y su panel: el mes a mes del año (el presupuesto repartido parejo
 * en los meses del plazo del proyecto), sus imputaciones con su origen y sus hijas.
 */
final readonly class TarjetasDePartidas
{
    /** El nombre del origen de una imputación, como chip. */
    public const array ORIGENES = ['orden_linea' => 'Compra', 'fondo_gasto' => 'Fondo', 'tareo_linea' => 'Tareo', 'subcontrato_alcance' => 'Subcontrato',
        'gasto_demo' => 'Gasto', 'visita_tecnica' => 'Postventa', 'comprobante' => 'Finanzas', 'salida_almacen_linea' => 'Almacén'];

    public function icono(string $nombre, bool $esGastosGenerales, bool $esNoPresupuestado): string
    {
        $t = Str::lower(Str::ascii($nombre));

        return match (true) {
            $esGastosGenerales || str_contains($t, 'gastos generales') => Icono::Billetera->value,
            $esNoPresupuestado => Icono::Paquete->value,
            str_contains($t, 'mano de obra') || str_contains($t, 'personal') || str_contains($t, 'instalacion') => Icono::Casco->value,
            str_contains($t, 'subcontrat') => Icono::Contrato->value,
            str_contains($t, 'material') || str_contains($t, 'equipo') || str_contains($t, 'suministro') => Icono::Caja->value,
            default => ($i = app(SugerenciaDeIcono::class)->porPalabras($nombre)) === Icono::POR_DEFECTO ? Icono::Paquete->value : $i->value,
        };
    }

    /**
     * @return array{anio: int, hasta: int, en_curso: ?int, cerrado: bool, partidas: list<array<string, mixed>>}
     */
    public function de(int $proyectoId, int $arbolId): array
    {
        $filas = app(ConsultaArbol::class)->filas($arbolId);
        $proyecto = DB::table('proyectos')->where('id', $proyectoId)->first(['fecha_inicio', 'fecha_fin_prevista']);
        $hoy = Calendario::ahora();
        $inicio = CarbonImmutable::parse((string) ($proyecto->fecha_inicio ?? $hoy))->startOfMonth();
        $fin = CarbonImmutable::parse((string) ($proyecto->fecha_fin_prevista ?? $hoy))->startOfMonth();
        $anio = $fin->year < $hoy->year ? $fin->year : ($inicio->year > $hoy->year ? $inicio->year : $hoy->year);
        $cerrado = $anio < $hoy->year;
        $hasta = $cerrado ? 12 : ($anio > $hoy->year ? 0 : $hoy->month);
        $plazo = max(1, ($fin->year - $inicio->year) * 12 + $fin->month - $inicio->month + 1);

        $imputaciones = DB::table('imputaciones as i')->join('partidas_control as p', 'p.id', '=', 'i.partida_control_id')->where('p.proyecto_id', $proyectoId)
            ->get(['i.id', 'i.origen_type', 'i.origen_id', 'i.fecha', 'i.monto_comprometido', 'p.codigo']);

        $partidas = [];
        foreach ($filas as $f) {
            if ($f->nivel !== 0 || ! $f->esActiva) {
                continue;
            }
            $suyas = $imputaciones->filter(fn (object $i): bool => $i->codigo === $f->codigo || str_starts_with((string) $i->codigo, $f->codigo.'.'));
            $meses = [];
            for ($m = 1; $m <= 12; $m++) {
                $mes = CarbonImmutable::create($anio, $m, 1);
                $enPlazo = $mes->greaterThanOrEqualTo($inicio) && $mes->lessThanOrEqualTo($fin);
                $meses[] = ['mes' => $m, 'presupuestado' => $enPlazo ? bcdiv($f->presupuestado, (string) $plazo, 2) : '0.00',
                    'gastado' => bcadd((string) $suyas->filter(fn (object $i): bool => str_starts_with((string) $i->fecha, sprintf('%d-%02d', $anio, $m)))->sum('monto_comprometido'), '0', 2)];
            }
            $hijas = array_values(array_filter($filas, fn ($h): bool => $h->nivel === 1 && $h->esActiva && str_starts_with($h->codigo, $f->codigo.'.')));

            $partidas[] = [
                'id' => $f->id, 'codigo' => $f->codigo, 'nombre' => $f->nombre, 'responsable' => $f->responsable,
                'icono' => $this->icono($f->nombre, $f->esGastosGenerales, $f->esNoPresupuestado),
                'presupuestado' => $f->presupuestado, 'gastado' => bcadd((string) $suyas->sum('monto_comprometido'), '0', 2), 'meses' => $meses,
                'mensual' => bcdiv($f->presupuestado, (string) $plazo, 2), 'plazo' => $plazo, 'imputaciones' => $suyas->count(),
                'hijas' => array_map(fn ($h): array => ['codigo' => $h->codigo, 'nombre' => $h->nombre, 'presupuestado' => $h->presupuestado,
                    'gastado' => bcadd((string) $imputaciones->filter(fn (object $i): bool => $i->codigo === $h->codigo || str_starts_with((string) $i->codigo, $h->codigo.'.'))->sum('monto_comprometido'), '0', 2)], $hijas),
                'ids' => $suyas->pluck('id')->all(),
            ];
        }

        return ['anio' => $anio, 'hasta' => $hasta, 'en_curso' => $cerrado || $hasta === 0 ? null : $hasta, 'cerrado' => $cerrado, 'partidas' => $partidas];
    }

    /**
     * Las imputaciones de una partida (y sus hijas), de la más reciente a la más antigua, con su origen y su documento.
     *
     * @param  list<int>  $ids
     * @return list<array<string, mixed>>
     */
    public function imputaciones(array $ids): array
    {
        return DB::table('imputaciones as i')->join('partidas_control as p', 'p.id', '=', 'i.partida_control_id')->whereIn('i.id', $ids)
            ->orderByDesc('i.fecha')->orderByDesc('i.id')->get(['i.*', 'p.codigo'])
            ->map(function (object $i): array {
                [$descripcion, $documento, $url] = $this->documento((string) $i->origen_type, (int) $i->origen_id);

                $origen = self::ORIGENES[$i->origen_type] ?? Str::headline((string) $i->origen_type);

                return ['descripcion' => $descripcion ?? $origen.' · '.$i->codigo, 'origen_nombre' => $origen,
                    'dia' => CarbonImmutable::parse((string) $i->fecha)->format('d/m'), 'documento' => trim(($documento ?? '').' · '.$i->codigo, ' ·'), 'url' => $url,
                    'monto' => bcadd((string) $i->monto_comprometido, '0', 2)];
            })->all();
    }

    /**
     * Atajo (MV-187): lee el documento de origen directo de las tablas de cada módulo para el texto del panel.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string} descripción, código y dirección
     */
    private function documento(string $tipo, int $id): array
    {
        return match ($tipo) {
            'orden_linea' => ($l = DB::table('orden_lineas as l')->join('ordenes as o', 'o.id', '=', 'l.orden_id')->where('l.id', $id)->first(['l.descripcion', 'o.codigo', 'o.id'])) === null
                ? [null, null, null] : [Str::limit((string) $l->descripcion, 70), $l->codigo, '/ordenes/'.$l->id],
            'fondo_gasto' => ($g = DB::table('fondo_gastos as g')->join('fondos as f', 'f.id', '=', 'g.fondo_id')->where('g.id', $id)->first(['g.descripcion', 'f.codigo', 'f.id', 'f.tipo'])) === null
                ? [null, null, null] : [(string) $g->descripcion, ($g->tipo === 'caja_chica' ? 'caja chica ' : 'fondo ').$g->codigo, '/fondos?fondo='.$g->id],
            'gasto_demo' => ($g = DB::table('gastos_demo')->where('id', $id)->first(['descripcion', 'numero'])) === null ? [null, null, null] : [(string) $g->descripcion, $g->numero, null],
            default => [null, null, null],
        };
    }
}
