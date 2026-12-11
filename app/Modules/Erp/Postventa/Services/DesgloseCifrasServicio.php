<?php

declare(strict_types=1);

namespace App\Modules\Erp\Postventa\Services;

use App\Modules\Erp\Postventa\Filament\Pages\FichaTicket;
use App\Modules\Erp\Postventa\Filament\Pages\Mantenimiento;
use App\Modules\Erp\Postventa\Filament\Pages\Rastreo;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Services\ParametrosService;
use Carbon\CarbonImmutable;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de «Servicio y costo» (tickets abiertos, plazo cumplido, respuesta
 * promedio, equipos que fallan seguido, costo de postventa del año). Los mismos registros que las cifras
 * (`ServicioService::baseIndicadores` e `indicadores`): cómo se calcula en palabras simples y lo que la forma; cada fila
 * abre su ticket (o la serie, o el mantenimiento).
 */
final readonly class DesgloseCifrasServicio
{
    public function __construct(private ServicioService $servicio) {}

    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $b = $this->servicio->baseIndicadores();
        $i = $this->servicio->indicadores();
        $ticket = fn (int $id): string => FichaTicket::getUrl(['ticket' => $id]);
        $nombre = fn (object|array $t): string => ((array) $t)['codigo'].' · '.mb_strimwidth((string) ((array) $t)['equipo'], 0, 38, '…');
        $fecha = fn ($f): string => CarbonImmutable::parse($f)->format('d/m H:i');

        return match ($clave) {
            'abiertos' => Desglose::de('Tickets abiertos', (string) $i['abiertos'])
                ->cuenta($i['abiertos'].' tickets sin resolver ni cerrar · '.$i['por_vencer'].' vencen su plazo en las próximas 24 horas')
                ->porque('Cuenta los tickets que todavía no se resuelven ni se cierran, de cualquier estado (sin atender, en atención, con fabricante, por cotizar). En ámbar, los que vencen su plazo en las próximas 24 horas.')
                ->filas(['Ticket', 'Estado', 'Abierto', 'Vence'], $b['abiertos']->map(fn (object $t): array => ['url' => $ticket((int) $t->id), 'accion' => 'Ver ticket',
                    'tono' => $this->servicio->porVencer($t) ? 'ambar' : '', 'celdas' => [$nombre($t), str_replace('_', ' ', (string) $t->estado), $fecha($t->abierto_at), $fecha($t->vence_at)]])->all())
                ->alcance('todos los clientes')->arreglo(),
            'cumplido' => $this->cumplido($b, $i, $ticket, $nombre, $fecha),
            'respuesta' => Desglose::de('Respuesta promedio', $i['respuesta_h'] === null ? '—' : $i['respuesta_h'].' h')
                ->cuenta(count($b['respuestas']).' tickets con visita · Σ horas hasta la primera visita ÷ '.max(1, count($b['respuestas'])).' = '.($i['respuesta_h'] ?? '—').' h · solución promedio '.($i['solucion_d'] ?? '—').' días')
                ->porque('Para cada ticket abierto en los últimos 6 meses, las horas desde que se abrió hasta su primera visita (la programada; si no, el día de la visita a las 9:00), y el promedio. La solución promedio son los días desde que se abrió hasta que se resolvió, en los resueltos.')
                ->filas(['Ticket', 'Horas a la primera visita'], array_map(fn (array $r): array => ['url' => $ticket($r['id']), 'accion' => 'Ver ticket',
                    'celdas' => [$nombre($r), number_format($r['horas'], 1).' h']], $this->ordenar($b['respuestas'])))
                ->alcance('tickets abiertos desde el '.$b['desde']->format('d/m/Y'))->arreglo(),
            'repetidos' => Desglose::de('Equipos que fallan seguido', (string) count($i['repetidos']))
                ->cuenta(count($i['repetidos']).' equipos con '.app(ParametrosService::class)->entero(ServicioService::PARAMETRO_FALLAS).' o más tickets en '.app(ParametrosService::class)->entero(ServicioService::PARAMETRO_MESES).' meses')
                ->porque('Cuenta las series de equipo que tuvieron tantos tickets o más en el periodo (los dos números son parámetros). Para cada una se decide reclamar al fabricante o cambiar el equipo.')
                ->filas(['Serie', 'Cliente', 'Fallas', 'Decidido'], array_map(fn (array $r): array => ['url' => Rastreo::getUrl(['serie' => $r['serie']]), 'accion' => 'Ver la serie', 'tono' => $r['accion'] ? '' : 'ambar',
                    'celdas' => [$r['serie'].' · '.mb_strimwidth((string) $r['descripcion'], 0, 30, '…'), (string) ($r['instalada_en'] ?? $r['razon_social']), (string) $r['fallas'], match ($r['accion']) {
                        'cambiar' => 'cambiar', 'reclamar' => 'reclamar', default => 'sin decidir'
                    }]], $i['repetidos']))->alcance('todas las series')->arreglo(),
            'costo' => Desglose::de('Costo de postventa del año', 'S/ '.Desglose::n($i['costo_anio']))
                ->cuenta($b['visitas']->count().' visitas cerradas en garantía · Σ costo = S/ '.Desglose::n($i['costo_anio']))
                ->porque('Suma el costo de las visitas técnicas cerradas este año que fueron en garantía: lo que se gasta sin cobrar. Lo que se cobra fuera de garantía es ingreso, no entra aquí.')
                ->filas(['Visita', 'Fecha', 'Técnico', 'Costo'], $b['visitas']->map(fn (object $v): array => [
                    'url' => $v->ticket_id !== null ? $ticket((int) $v->ticket_id) : Mantenimiento::getUrl(), 'accion' => $v->ticket_id !== null ? 'Ver ticket' : 'Ver mantenimiento',
                    'celdas' => [$v->ticket ?? 'Mantenimiento preventivo', CarbonImmutable::parse($v->fecha)->format('d/m/Y'), (string) $v->tecnico, Desglose::n($v->costo)]])->all(),
                    ['Total', '', '', 'S/ '.Desglose::n($i['costo_anio'])])
                ->alcance('desde el 1 de enero', 'solo en garantía', 'sin IGV')->arreglo(),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $b
     * @param  array<string, mixed>  $i
     */
    private function cumplido(array $b, array $i, callable $ticket, callable $nombre, callable $fecha): array
    {
        $a = $b['resueltos']->filter(fn (object $t): bool => $t->resuelto_at <= $t->vence_at)->count();
        $n = $b['resueltos']->count();

        return Desglose::de('Plazo cumplido', $i['cumplido'] === null ? '—' : $i['cumplido'].' %')
            ->cuenta($a.' resueltos a tiempo ÷ '.$n.' resueltos = '.($i['cumplido'] ?? '—').' % · meta '.$i['meta'].' %')
            ->porque('De los tickets abiertos en los últimos 6 meses que ya se resolvieron, cuántos se resolvieron antes de que venciera su plazo. '
                .($i['cumplido'] !== null && $i['cumplido'] < $i['meta'] ? 'Está bajo la meta: faltan '.($i['meta'] - $i['cumplido']).' puntos.' : 'Cumple la meta.'))
            ->filas(['Ticket', 'Resuelto', 'Vencía', 'A tiempo'], $b['resueltos']->map(fn (object $t): array => ['url' => $ticket((int) $t->id), 'accion' => 'Ver ticket',
                'tono' => $t->resuelto_at <= $t->vence_at ? '' : 'coral', 'celdas' => [$nombre($t), $fecha($t->resuelto_at), $fecha($t->vence_at), $t->resuelto_at <= $t->vence_at ? 'sí' : 'no']])
                ->sortBy(fn (array $f): int => $f['tono'] === 'coral' ? 0 : 1)->values()->all())
            ->alcance('tickets abiertos desde el '.$b['desde']->format('d/m/Y'), 'meta en parámetros')->arreglo();
    }

    /**
     * @param  list<array{id: int, codigo: string, equipo: string, horas: float}>  $r
     * @return list<array{id: int, codigo: string, equipo: string, horas: float}>
     */
    private function ordenar(array $r): array
    {
        usort($r, fn (array $a, array $b): int => $b['horas'] <=> $a['horas']);

        return $r;
    }
}
