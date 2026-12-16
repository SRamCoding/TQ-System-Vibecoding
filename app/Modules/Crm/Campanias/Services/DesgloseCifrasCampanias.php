<?php

declare(strict_types=1);

namespace App\Modules\Crm\Campanias\Services;

use App\Modules\Crm\Campanias\Filament\Resources\Campanias\Pages\VerCampania;
use App\Modules\Crm\Campanias\Models\Campania;
use App\Modules\Nucleo\Cifras\Desglose;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de Campañas: las cinco del año, las cuatro de Canales y las seis de
 * la ficha de una campaña. Salen del mismo cálculo que las tarjetas (`CampaniasService::retorno`, `canales`, `tarjeta`
 * y sus listas): cómo se calcula en palabras simples y lo que la forma (cada campaña u oportunidad abre su ficha).
 */
final readonly class DesgloseCifrasCampanias
{
    public function __construct(private CampaniasService $campanias) {}

    /** @return array<string, mixed>|null */
    public function delPeriodo(string $clave, string $periodo): ?array
    {
        // Observación 24.1 (MV-207): el total de Volver a vender, con el estimado de cada cliente de los tres grupos.
        if ($clave === 'volver') {
            $grupos = $this->campanias->grupos();
            $total = array_reduce($grupos, fn (string $t, array $g): string => bcadd($t, (string) $g['estimado'], 2), '0.00');
            $filas = [];
            foreach ($grupos as $g) {
                foreach ($g['clientes'] as $cl) {
                    $filas[] = ['n' => (float) $cl['estimado'], 'celdas' => [$cl['cliente'], $g['titulo'], Desglose::n($cl['estimado'])]];
                }
            }

            return Desglose::de('Volver a vender', 'S/ '.Desglose::n($total))
                ->cuenta('Σ estimado de '.count($filas).' clientes = S/ '.Desglose::n($total))
                ->porque('Lo que podría comprar de nuevo cada cliente: mantenimiento = 10 % de lo vendido en su proyecto; renovación = 60 % de lo vendido; otra línea = S/ 40,000.00 por cliente.')
                ->filas(['Cliente', 'Grupo', 'Estimado'], $this->orden($filas), ['Total', '', Desglose::n($total)])
                ->alcance('Marketing › Volver a vender', 'los clientes de hoy (no depende del periodo; un cliente en dos grupos cuenta dos veces)', 'montos en soles')->arreglo();
        }

        // Observación 23.3 (MV-202): las cinco cifras son del periodo común (este mes, el trimestre o el año).
        $r = $this->campanias->retorno($periodo);
        $texto = CampaniasService::TEXTO_PERIODO[$periodo] ?? '';
        $c = $r['cifras'];
        $t = $r['tarjetas'];
        $url = fn (array $x): string => VerCampania::getUrl(['record' => $x['id']]);
        $s = fn (string|float|null $v): string => 'S/ '.Desglose::n($v);

        $d = match ($clave) {
            'invertido' => Desglose::de('Invertido '.$texto, $s($c['gastado']))
                ->cuenta('Σ gastos de '.count($t).' campañas = '.$s($c['gastado']).' · presupuestado '.$s($c['presupuesto']))
                ->porque('La suma de los gastos registrados en cada campaña (cada uno con su centro de costo), contra la suma de sus presupuestos.')
                ->filas(['Campaña', 'Gastado', 'Presupuesto'], $this->orden(array_map(fn (array $x): array => ['n' => (float) $x['gastado'], 'url' => $url($x), 'accion' => 'Ver ficha',
                    'tono' => $x['sePaso'] ? 'coral' : '', 'celdas' => [$x['nombre'], Desglose::n($x['gastado']), Desglose::n($x['presupuesto'])]], $t)), ['Total', Desglose::n($c['gastado']), Desglose::n($c['presupuesto'])]),
            'contactos' => Desglose::de('Contactos', (string) $c['contactos'])
                ->cuenta($c['porContacto'] === null ? $c['contactos'].' contactos' : $s($c['gastado']).' ÷ '.$c['contactos'].' contactos = '.$s($c['porContacto']).' por contacto')
                ->porque('Las personas que llegaron por cada campaña (formulario, QR o anotadas a mano), nuevas o que ya estaban registradas. El costo por contacto es lo invertido entre los contactos.')
                ->filas(['Campaña', 'Contactos', 'Nuevos', 'Ya registrados'], $this->orden(array_map(fn (array $x): array => ['n' => (float) $x['contactos'], 'url' => $url($x), 'accion' => 'Ver ficha',
                    'celdas' => [$x['nombre'], (string) $x['contactos'], (string) $x['nuevos'], (string) $x['yaRegistrados']]], $t)), ['Total', (string) $c['contactos'], '', '']),
            'oportunidades' => $this->deOportunidades('Oportunidades', (string) $c['oportunidades'], $t, false)
                ->cuenta($c['oportunidades'].' de '.$c['contactos'].' contactos = '.$c['tasa'].' %')
                ->porque('Los contactos de las campañas que pasaron a ser oportunidad, en cualquier etapa (abiertas, ganadas o perdidas).'),
            'ganado' => $this->deOportunidades('Ganado', $s($c['ganado']), $t, true)
                ->cuenta($c['proyectos'].' ganadas · Σ monto = '.$s($c['ganado']))
                ->porque('La suma del monto de las oportunidades de las campañas que se ganaron (cada una es un proyecto). El margen es el real si el proyecto ya cerró; si no, el previsto.'),
            'retorno' => Desglose::de('Retorno', $c['retorno'] === null ? 'sin gasto' : $c['retorno'].'×')
                ->cuenta($c['retorno'] === null ? 'Sin gasto todavía' : $s($c['margen']).' de margen ÷ '.$s($c['gastado']).' invertido = '.$c['retorno'].'×'.($c['esperado'] === null ? '' : ' · esperado + '.$c['esperado'].'×'))
                ->porque('Cuántas veces vuelve lo invertido: el margen de lo ganado entre lo gastado. El esperado suma el margen previsto de las abiertas por la probabilidad de su etapa, también entre lo gastado.')
                ->filas(['Campaña', 'Margen', 'Gastado', 'Retorno'], $this->orden(array_map(fn (array $x): array => ['n' => (float) $x['margen'], 'url' => $url($x), 'accion' => 'Ver ficha',
                    'celdas' => [$x['nombre'], Desglose::n($x['margen']), Desglose::n($x['gastado']), $x['retorno'] === null ? 'sin gasto' : $x['retorno'].'×']], $t)), ['Total', Desglose::n($c['margen']), Desglose::n($c['gastado']), $c['retorno'] === null ? '' : $c['retorno'].'×']),
            default => null,
        };

        return $d?->alcance('Marketing › Campañas', 'las campañas '.$texto.' (vivas desde su inicio, las planificadas incluidas)', 'montos en soles')->arreglo();
    }

    /** @return array<string, mixed>|null */
    public function deCanales(string $clave, string $periodo, string $textoPeriodo): ?array
    {
        $r = $this->campanias->canales($periodo, 'leads');
        $c = $r['cifras'];
        $filas = fn (string $orden): array => $this->orden(array_map(fn (array $x): array => ['n' => (float) match ($orden) {
            'retorno' => $x['retorno'] ?? -1, 'calificados' => $x['calificados'], default => $x['leads']
        },
            'tono' => ($orden === 'leads' && $x['id'] === ($c['masLeads']['id'] ?? null)) || ($orden === 'retorno' && $x['id'] === ($c['rinde']['id'] ?? null)) ? 'ambar' : '',
            'celdas' => [$x['nombre'], (string) $x['contactos'], (string) $x['calificados'], (string) $x['ganadas'], Desglose::n($x['gastado']), $x['retorno'] === null ? 'sin gasto' : $x['retorno'].'×']], $r['tarjetas']));
        $cab = ['Canal', 'Contactos', 'Calificados', 'Ganados', 'Gastado', 'Retorno'];

        $d = match ($clave) {
            'leads' => Desglose::de('Contactos '.$textoPeriodo, (string) $c['contactos'])->cuenta('Σ contactos de '.$c['canales'].' canales = '.$c['contactos'])
                ->porque('Las personas que entraron por cada canal desde el inicio del periodo hasta hoy, nuevas o que ya estaban registradas.')->filas($cab, $filas('leads')),
            'calificados' => Desglose::de('Calificados', (string) $c['calificados'])->cuenta($c['calificados'].' de '.$c['contactos'].' contactos = '.$c['tasa'].' %')
                ->porque('Los contactos del periodo que pasaron a ser oportunidad.')->filas($cab, $filas('calificados')),
            'mas-leads' => Desglose::de('El que trae más', $c['masLeads']['nombre'] ?? '—')->cuenta($c['masLeads'] === null ? 'Sin contactos en el periodo' : $c['masLeads']['nombre'].' · '.$c['masLeads']['contactos'].' de '.$c['contactos'].' contactos · '.$c['masLeads']['ganadas'].' ganados')
                ->porque('El canal por el que entró más gente en el periodo.')->filas($cab, $filas('leads')),
            'rinde' => Desglose::de('El que rinde más', $c['rinde']['nombre'] ?? '—')->cuenta($c['rinde'] === null ? 'Ningún canal con gasto' : $c['rinde']['nombre'].' · '.$c['rinde']['retorno'].'× de retorno')
                ->porque('El canal con más retorno: margen de lo ganado entre lo gastado. Lo gastado de un canal es el costo por contacto de la campaña de cada lead.')->filas($cab, $filas('retorno')),
            default => null,
        };

        return $d?->alcance('Marketing › Canales', 'solo canales con contactos en el periodo')->arreglo();
    }

    /** @return array<string, mixed>|null */
    public function deCampania(int $id, string $clave): ?array
    {
        $campania = Campania::query()->find($id);
        if ($campania === null) {
            return null;
        }
        $t = $this->campanias->tarjeta($campania);
        $s = fn (string|float|null $v): string => 'S/ '.Desglose::n($v);
        $gastos = fn (): array => array_map(fn (array $g): array => ['celdas' => [$g['fecha'].' · '.$g['concepto'], $g['proveedor'] ?? '—', Desglose::n($g['monto'])]], $this->campanias->gastosLista($id)['gastos']);
        $ops = fn (bool $ganadas): array => array_map(fn (array $o): array => ['url' => $o['url'], 'accion' => 'Ver ficha', 'proyectado' => $o['codigo'] === 'ganada' && $o['margenPrevisto'],
            'celdas' => [$o['nombre'], $o['etapa'], Desglose::n($o['monto']), $o['margen'] === null ? '—' : Desglose::n($o['margen'])]], $this->campanias->oportunidadesLista($id, $ganadas));

        $d = match ($clave) {
            'invertido' => Desglose::de('Invertido / presupuesto', $s($t['gastado']))->cuenta('Σ gastos = '.$s($t['gastado']).' de '.$s($t['presupuesto']).' presupuestado')
                ->porque('La suma de los gastos registrados en la campaña, contra su presupuesto.'.($t['sePaso'] ? ' Ya se pasó del presupuesto.' : ''))
                ->filas(['Gasto', 'Proveedor', 'Monto'], $gastos(), ['Total', '', Desglose::n($t['gastado'])]),
            'contactos' => Desglose::de('Contactos', (string) $t['contactos'])->cuenta($t['nuevos'].' nuevos + '.$t['yaRegistrados'].' ya registrados = '.$t['contactos'])
                ->porque('Las personas que llegaron por la campaña: nuevas o que ya estaban registradas (estas se unen sin duplicarse).')
                ->filas(['Contacto', 'Llegó', 'Quedó'], array_map(fn (array $x): array => ['url' => $x['url'], 'accion' => 'Abrir',
                    'celdas' => [$x['nombre'].($x['organizacion'] ? ' · '.$x['organizacion'] : ''), $x['fecha'], $x['quedo']]], $this->campanias->contactosLista($id))),
            'oportunidades' => Desglose::de('Oportunidades', (string) $t['oportunidades'])->cuenta($t['oportunidades'].' de '.$t['contactos'].' contactos')
                ->porque('Los contactos de la campaña que pasaron a ser oportunidad, en cualquier etapa.')->filas(['Oportunidad', 'Etapa', 'Monto', 'Margen'], $ops(false)),
            'ganadas' => Desglose::de('Ganadas', (string) $t['ganadas'])->cuenta($t['ganadas'].' ganadas · Σ monto = '.$s($t['ganado']))
                ->porque('Las oportunidades de la campaña que se ganaron y la suma de su monto.')->filas(['Oportunidad', 'Etapa', 'Monto', 'Margen'], $ops(true)),
            'margen' => Desglose::de('Margen de lo ganado', $s($t['margen']))->cuenta('Σ margen de '.$t['ganadas'].' ganadas = '.$s($t['margen']))
                ->porque('El margen de cada ganada: el real si su proyecto ya cerró; si no, el previsto del proyecto (venta menos lo presupuestado).')->filas(['Oportunidad', 'Etapa', 'Monto', 'Margen'], $ops(true)),
            'por-contacto' => Desglose::de('Costo por contacto', $t['contactos'] > 0 && (float) $t['gastado'] > 0 ? $s(bcdiv($t['gastado'], (string) $t['contactos'], 2)) : '—')
                ->cuenta($t['contactos'] > 0 ? $s($t['gastado']).' ÷ '.$t['contactos'].' contactos'.($t['porContactoNuevo'] === null ? '' : ' · ÷ '.$t['nuevos'].' nuevos = '.$s($t['porContactoNuevo'])) : 'Sin contactos todavía')
                ->porque('Lo invertido en la campaña entre los contactos que llegaron; aparte, entre solo los nuevos.')
                ->filas(['Gasto', 'Proveedor', 'Monto'], $gastos(), ['Total', '', Desglose::n($t['gastado'])]),
            default => null,
        };

        return $d?->alcance('Marketing › Campañas', $campania->nombre, 'montos en soles')->arreglo();
    }

    /** @param  list<array<string, mixed>>  $tarjetas */
    private function deOportunidades(string $titulo, string $valor, array $tarjetas, bool $ganadas): Desglose
    {
        $filas = [];
        foreach ($tarjetas as $x) {
            foreach ($this->campanias->oportunidadesLista((int) $x['id'], $ganadas) as $o) {
                $filas[] = ['n' => (float) $o['monto'], 'url' => $o['url'], 'accion' => 'Ver ficha', 'proyectado' => $o['codigo'] === 'ganada' && $o['margenPrevisto'],
                    'celdas' => [$o['nombre'], $x['nombre'], $o['etapa'], Desglose::n($o['monto'])]];
            }
        }

        return Desglose::de($titulo, $valor)->filas(['Oportunidad', 'Campaña', 'Etapa', 'Monto'], $this->orden($filas));
    }

    /**
     * Los más grandes primero, sin la clave de orden.
     *
     * @param  list<array<string, mixed>>  $filas
     * @return list<array<string, mixed>>
     */
    private function orden(array $filas): array
    {
        usort($filas, fn (array $a, array $b): int => $b['n'] <=> $a['n']);

        return array_map(fn (array $f): array => array_diff_key($f, ['n' => 0]), $filas);
    }
}
