<?php

declare(strict_types=1);

namespace App\Modules\Erp\Personal\Services;

use App\Modules\Erp\Personal\Filament\Pages\Asignacion;
use App\Modules\Erp\Personal\Filament\Pages\Personas;
use App\Modules\Erp\Personal\Filament\Pages\Vacantes;
use App\Modules\Erp\Proyectos\Filament\Resources\Proyectos\Pages\VerProyecto;
use App\Modules\Nucleo\Cifras\Desglose;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Observación 19.3 (MV-173): de dónde sale cada cifra de Recursos humanos: Demanda y selección (faltan este mes, faltan
 * en 90 días, pedidos abiertos, libres hoy), Remuneraciones (neto, costo empresa, horas contra el estándar) y Tareo
 * (horas, costo, mano de obra gastada contra presupuestada, personas tareadas). Cada una sale del mismo cálculo que su
 * tarjeta (`DemandaService::demanda()`, `NecesidadesService::tarjetas()`, `PersonasService::resumenPagosDelMes()`,
 * `TareoService::tablero()`); las filas abren la ficha de la persona, del proyecto o del pedido.
 */
final readonly class DesgloseCifrasPersonal
{
    /** @return array<string, mixed>|null */
    public function demanda(string $clave): ?array
    {
        $d = app(DemandaService::class)->demanda();
        $proyectos = DB::table('proyectos')->pluck('codigo', 'id')->all();
        $proyecto = fn (?int $id): string => $id === null ? 'Para la empresa' : ($proyectos[$id] ?? '—');
        $urlProyecto = fn (?int $id): ?string => $id === null ? null : VerProyecto::getUrl(['record' => $id]);

        switch ($clave) {
            case 'faltan':
            case 'faltan_90':
                $filas = [];
                foreach ($d['filas'] as $f) {
                    $m = $clave === 'faltan' ? $f['meses'][0] : collect($f['meses'])->sortByDesc('brecha')->first();
                    if ($m === null || $m['brecha'] < 1) {
                        continue;
                    }
                    $filas[] = ['n' => $m['brecha'], 'url' => $urlProyecto($m['proyecto_id']), 'accion' => 'Ver proyecto', 'tono' => 'coral',
                        'celdas' => [$f['categoria'].' · '.$proyecto($m['proyecto_id']), $m['necesita'], $m['hay'], (string) $m['brecha'],
                            ucfirst(CarbonImmutable::parse($m['mes'])->locale('es')->translatedFormat('F'))]];
                }
                $total = $d['cifras'][$clave];
                $x = Desglose::de($clave === 'faltan' ? 'Faltan este mes' : 'Faltan en 90 días', (string) $total)
                    ->cuenta('Σ por categoría (personas que se necesitan − personas que hay, en horas ÷ '.PersonasService::HORAS_MES.' h) = '.$total)
                    ->porque($clave === 'faltan'
                        ? 'Lo que piden los presupuestos de los proyectos en horas de cada categoría este mes, menos lo que cubre la gente ya asignada; cada '.PersonasService::HORAS_MES.' h que faltan es una persona.'
                        : 'Lo mismo, mirando los próximos tres meses: por categoría se toma el mes que más falta.')
                    ->filas(['Categoría y proyecto', 'Necesita', 'Hay', 'Faltan', 'Mes'], $this->sinOrden($filas), ['Total', '', '', (string) $total, '']);
                break;
            case 'vacantes':
                $tarjetas = array_values(array_filter(app(NecesidadesService::class)->tarjetas()['tarjetas'], fn (array $t): bool => $t['estado'] === 'buscando'));
                $filas = array_map(fn (array $t): array => ['n' => $t['dias_abierta'], 'url' => Vacantes::getUrl(['vacante' => $t['vacante_id']]), 'accion' => 'Ver pedido', 'tono' => $t['dias_abierta'] > 30 ? 'ambar' : '',
                    'celdas' => [ucfirst($t['titulo']).' · '.$t['origen'], $t['cubiertos'].' de '.$t['necesarias'], ($t['embudo']['postulantes'] ?? 0).' postulantes', $t['dias_abierta'].' días']], $tarjetas);
                $total = $d['cifras']['vacantes'];
                $x = Desglose::de('Pedidos abiertos', (string) $total)->cuenta($total.' pedidos de personal en estado abierto')
                    ->porque('Se cuentan los pedidos de personal (vacantes) que siguen buscando gente: ni cubiertos ni cancelados.')
                    ->filas(['Pedido', 'Cubiertos', 'Candidatos', 'Abierto hace'], $this->sinOrden($filas))
                    ->enLista(Vacantes::getUrl(['filtro' => 'buscando']));
                break;
            case 'libres':
                $filas = [];
                foreach ($d['filas'] as $f) {
                    foreach ($f['libres_quienes'] as $p) {
                        $filas[] = ['n' => 0, 'url' => Personas::getUrl(['ficha' => $p['id']]), 'accion' => 'Ver ficha', 'celdas' => [$p['nombres'], $f['categoria']]];
                    }
                }
                $total = $d['cifras']['libres'];
                $x = Desglose::de('Libres hoy', (string) $total)->cuenta($total.' personas activas sin dedicación hoy')
                    ->porque('Las personas activas cuya asignación a proyectos suma 0 % hoy: están disponibles para un proyecto o una vacante.')
                    ->filas(['Persona', 'Categoría'], $this->sinOrden($filas));
                break;
            default:
                return null;
        }

        return $x->alcance('personas activas', '1 persona = '.PersonasService::HORAS_MES.' h al mes')->arreglo();
    }

    /** @return array<string, mixed>|null */
    public function remuneraciones(string $clave, ?int $planillaId, string $periodo): ?array
    {
        $r = app(PersonasService::class)->resumenPagosDelMes($planillaId);
        $lineas = DB::table('planilla_lineas as l')->join('colaboradores as c', 'c.id', '=', 'l.colaborador_id')->where('l.planilla_id', $planillaId ?? 0)
            ->get(['l.colaborador_id', 'c.nombres', 'l.remuneracion', 'l.aporte', 'l.neto', 'l.essalud', 'l.costo_empresa', 'l.horas_tareadas']);
        $url = fn (object $l): string => Personas::getUrl(['ficha' => $l->colaborador_id]);
        $h = fn (string $n): string => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');

        switch ($clave) {
            case 'neto':
                $filas = $lineas->map(fn (object $l): array => ['n' => (float) $l->neto, 'url' => $url($l), 'accion' => 'Ver ficha',
                    'celdas' => [$l->nombres, Desglose::n($l->remuneracion), '− '.Desglose::n($l->aporte), Desglose::n($l->neto)]])->all();
                $x = Desglose::de('Neto a pagar · '.$periodo, 'S/ '.Desglose::n($r['neto']))
                    ->cuenta($r['trabajadores'].' trabajadores · Σ (remuneración − aporte de pensiones) = S/ '.Desglose::n($r['neto']))
                    ->porque('Lo que se deposita a cada trabajador: su remuneración del mes menos el aporte a su sistema de pensiones (AFP u ONP).')
                    ->filas(['Trabajador', 'Remuneración', 'Aporte', 'Neto'], $this->sinOrden($filas), ['Total', '', '', Desglose::n($r['neto'])]);
                break;
            case 'costo':
                $filas = $lineas->map(fn (object $l): array => ['n' => (float) $l->costo_empresa, 'url' => $url($l), 'accion' => 'Ver ficha',
                    'celdas' => [$l->nombres, Desglose::n($l->remuneracion), '+ '.Desglose::n($l->essalud), Desglose::n($l->costo_empresa)]])->all();
                $x = Desglose::de('Costo empresa · '.$periodo, 'S/ '.Desglose::n($r['costo']))
                    ->cuenta($r['trabajadores'].' trabajadores · Σ (remuneración + EsSalud 9 %) = S/ '.Desglose::n($r['costo']))
                    ->porque('Lo que le cuesta a Techquk cada trabajador en el mes: su remuneración más el 9 % de EsSalud que paga la empresa.')
                    ->filas(['Trabajador', 'Remuneración', 'EsSalud', 'Costo empresa'], $this->sinOrden($filas), ['Total', '', '', Desglose::n($r['costo'])]);
                break;
            case 'horas':
                $filas = $lineas->map(fn (object $l): array => ['n' => (float) $l->horas_tareadas, 'url' => $url($l), 'accion' => 'Ver ficha', 'tono' => (float) $l->horas_tareadas < PersonasService::HORAS_MES ? 'ambar' : '',
                    'celdas' => [$l->nombres, $h((string) $l->horas_tareadas).' h', PersonasService::HORAS_MES.' h', $h(bcsub((string) $l->horas_tareadas, (string) PersonasService::HORAS_MES, 1)).' h']])->all();
                $x = Desglose::de('Horas contra el estándar · '.$periodo, $h($r['horas']).' h de '.$h($r['estandar']).' h')
                    ->cuenta('Σ horas tareadas = '.$h($r['horas']).' h · estándar '.$r['trabajadores'].' × '.PersonasService::HORAS_MES.' h = '.$h($r['estandar']).' h · diferencia '.$h($r['diferencia']).' h')
                    ->porque('Las horas que cada trabajador tiene en el tareo del mes contra las '.PersonasService::HORAS_MES.' h estándar de un mes completo.')
                    ->filas(['Trabajador', 'Tareadas', 'Estándar', 'Diferencia'], $this->sinOrden($filas), ['Total', $h($r['horas']).' h', $h($r['estandar']).' h', $h($r['diferencia']).' h']);
                break;
            default:
                return null;
        }

        return $x->alcance('planilla de '.$periodo, 'montos en soles')->arreglo();
    }

    /** @return array<string, mixed>|null */
    public function tareo(string $clave, ?int $proyectoId, CarbonImmutable $lunes): ?array
    {
        if ($proyectoId === null) {
            return null;
        }
        $t = app(TareoService::class)->tablero($proyectoId, $lunes, $clave === 'mano' ? 'partida' : 'persona');
        $codigo = (string) DB::table('proyectos')->where('id', $proyectoId)->value('codigo');
        $semana = 'semana del '.$lunes->format('d/m');
        $porPersona = [];
        foreach ($t['filas'] as $f) {
            $p = &$porPersona[$f['persona']['id']];
            $p ??= ['nombres' => $f['persona']['nombres'], 'categoria' => $f['persona']['categoria'], 'horas' => '0', 'costo' => '0.00', 'partidas' => []];
            $p['horas'] = bcadd($p['horas'], (string) $f['horas'], 1);
            $p['costo'] = bcadd($p['costo'], (string) $f['costo'], 2);
            $p['partidas'][] = $f['partida']['codigo'] ?? 'sin partida';
            unset($p);
        }
        $url = fn (int $id): string => Personas::getUrl(['ficha' => $id]);

        switch ($clave) {
            case 'horas':
            case 'costo':
                $filas = [];
                foreach ($porPersona as $id => $p) {
                    $filas[] = ['n' => (float) $p[$clave], 'url' => $url($id), 'accion' => 'Ver ficha',
                        'celdas' => [$p['nombres'], implode(', ', array_unique($p['partidas'])), $p['horas'].' h', Desglose::n($p['costo'])]];
                }
                $x = Desglose::de(($clave === 'horas' ? 'Horas de la semana' : 'Costo de la semana').' · '.$codigo, $clave === 'horas' ? $t['horas'].' h' : 'S/ '.Desglose::n($t['costo']))
                    ->cuenta(count($porPersona).' personas · Σ horas = '.$t['horas'].' h · Σ (horas × costo hora) = S/ '.Desglose::n($t['costo']))
                    ->porque($clave === 'horas' ? 'Suma de las horas que cada persona tiene en el tareo de este proyecto en la '.$semana.', en todas sus partidas.'
                        : 'Cada hora tareada por el costo hora de esa persona (su costo empresa del mes ÷ '.PersonasService::HORAS_MES.' h), sumado para la '.$semana.'.')
                    ->filas(['Persona', 'Partidas', 'Horas', 'Costo'], $this->sinOrden($filas), ['Total', '', $t['horas'].' h', Desglose::n($t['costo'])]);
                break;
            case 'mano':
                $m = $t['manoDeObra'];
                $filas = array_map(fn (array $p): array => ['n' => (float) $p['gastado'], 'url' => VerProyecto::getUrl(['record' => $proyectoId]), 'accion' => 'Ver proyecto', 'tono' => $p['porcentaje'] > 100 ? 'coral' : '',
                    'celdas' => [$p['codigo'].' · '.mb_strimwidth((string) $p['nombre'], 0, 34, '…'), Desglose::n($p['gastado']), Desglose::n($p['presupuestado']), $p['porcentaje'].' %']],
                    array_values(array_filter($t['porPartida'], fn (array $p): bool => $p['id'] !== 0)));
                $x = Desglose::de('Mano de obra gastada / presupuestada · '.$codigo, $m['porcentaje'].' %')
                    ->cuenta('S/ '.Desglose::n($m['gastado']).' gastado ÷ S/ '.Desglose::n($m['presupuestado']).' presupuestado = '.$m['porcentaje'].' %')
                    ->porque('Lo gastado es el costo del tareo del proyecto desde su inicio hasta esta semana; lo presupuestado, el presupuesto vigente de las partidas donde se tarea.')
                    ->filas(['Partida', 'Gastado', 'Presupuestado', 'Usado'], $this->sinOrden($filas), ['Total', Desglose::n($m['gastado']), Desglose::n($m['presupuestado']), $m['porcentaje'].' %'])
                    ->enLista(Asignacion::getUrl(['vista' => 'tareo', 'proyecto' => $proyectoId, 'semana' => $lunes->toDateString(), 'agrupar' => 'partida']), 'Ver por partida');
                break;
            case 'personas':
                $asignados = app(TareoService::class)->asignados($proyectoId, $lunes);
                $ids = array_values(array_unique([...array_keys($asignados), ...array_keys($porPersona)]));
                $nombres = DB::table('colaboradores')->whereIn('id', $ids ?: [0])->pluck('nombres', 'id');
                $filas = array_map(function (int $id) use ($asignados, $porPersona, $nombres, $url): array {
                    $horas = $porPersona[$id]['horas'] ?? '0';
                    $tareada = bccomp($horas, '0', 1) > 0;

                    return ['n' => $tareada ? 0 : 1, 'url' => $url($id), 'accion' => 'Ver ficha', 'tono' => $tareada ? '' : 'ambar',
                        'celdas' => [(string) ($nombres[$id] ?? '—'), isset($asignados[$id]) ? $asignados[$id].' %' : 'sin asignar', $horas.' h', $tareada ? 'tareada' : 'sin horas']];
                }, $ids);
                $x = Desglose::de('Personas tareadas · '.$codigo, $t['tareadas'].' de '.$t['asignadas'])
                    ->cuenta($t['tareadas'].' personas con horas en la '.$semana.' · '.$t['asignadas'].' asignadas al proyecto esa semana')
                    ->porque('Arriba: quienes tienen al menos una hora en el tareo de la semana. Abajo: quienes están asignados al proyecto en algún día de esa semana.')
                    ->filas(['Persona', 'Dedicación', 'Horas', 'Tareo'], $this->sinOrden($filas));
                break;
            default:
                return null;
        }

        return $x->alcance($codigo, $semana, 'montos en soles')->arreglo();
    }

    /**
     * Observación 22.7 (MV-199): las cuatro cifras de la cabecera de Personal en proyectos (el proyecto elegido o todos).
     *
     * @param  array<string, mixed>  $v  lo de `PersonalEnProyectosService::vista()`
     */
    public function personalEnProyectos(string $clave, array $v): ?array
    {
        $c = $v['cabecera'];
        $alcance = $c['todos'] ? 'todos los proyectos en ejecución y por empezar' : $c['codigo'];
        $semana = 'semana del '.$v['lunes']->format('d/m');
        $ficha = fn (int $id): string => Personas::getUrl(['ficha' => $id]);
        $proyecto = fn (int $id): string => Asignacion::getUrl(['proyecto' => $id, 'semana' => $v['lunes']->toDateString()]);

        switch ($clave) {
            case 'personas':
            case 'horas':
                $filas = array_map(fn (array $p): array => ['n' => $p['pct'], 'url' => $ficha($p['id']), 'accion' => 'Ver ficha', 'tono' => $p['pct'] === 0 ? 'ambar' : '',
                    'celdas' => [$p['nombres'], $p['categoria'], $p['pct'].' %', $p['jornada'].' h', TareoService::limpio(bcdiv(bcmul($p['jornada'], (string) $p['pct'], 2), '100', 1)).' h']],
                    array_values(array_filter($v['personasBase'], fn (array $p): bool => $p['pct'] > 0 || ! $c['todos'])));
                $x = $clave === 'personas'
                    ? Desglose::de('Personas esta semana', (string) $c['personas'])->cuenta($c['personas'].' personas con dedicación mayor a 0 % en la '.$semana)
                        ->porque('Quienes tienen una asignación vigente en algún día de la semana elegida. Las que salen en ámbar están en el proyecto otras semanas, no en esta.')
                    : Desglose::de('Horas asignadas', $c['horas'].' h')->cuenta('Σ (jornada semanal × dedicación) = '.$c['horas'].' h')
                        ->porque('Para cada persona, las horas de su jornada de la semana por el porcentaje que dedica al proyecto (con «Todos», a todos sus proyectos).');
                $x->filas(['Persona', 'Categoría', 'Dedicación', 'Jornada', 'Horas asignadas'], $this->sinOrden($filas));
                break;
            case 'tareado':
                $filas = array_map(fn (array $d): array => ['n' => (float) $d['asig_pasada'], 'url' => $proyecto($d['id']), 'accion' => 'Ver proyecto',
                    'celdas' => [$d['codigo'].' · '.mb_strimwidth((string) $d['nombre'], 0, 34, '…'), TareoService::limpio($d['tareado_pasada']).' h', TareoService::limpio(bcadd($d['asig_pasada'], '0', 1)).' h']], $c['detalle']);
                $x = Desglose::de('Tareado la semana pasada', $c['pasada_pct'] === null ? '—' : $c['pasada_pct'].' %')
                    ->cuenta($c['pasada_texto'].' = '.($c['pasada_pct'] ?? 0).' %')
                    ->porque('Las horas tareadas en la semana del '.$c['semana_pasada']->format('d/m').' contra las asignadas esa semana (jornada × dedicación).',
                        'Una persona «no cuadra» si lo que tareó se aparta '.PersonalService::DESVIO_TAREO.' puntos o más de lo asignado.')
                    ->filas(['Proyecto', 'Tareado', 'Asignado'], $this->sinOrden($filas));
                break;
            case 'mano':
                $filas = array_map(fn (array $d): array => ['n' => (float) $d['gastado'], 'url' => VerProyecto::getUrl(['record' => $d['id']]), 'accion' => 'Ver proyecto',
                    'celdas' => [$d['codigo'].' · '.mb_strimwidth((string) $d['nombre'], 0, 34, '…'), Desglose::n($d['mes']), Desglose::n($d['gastado']), Desglose::n($d['presupuestado'])]], $c['detalle']);
                $x = Desglose::de('Mano de obra', 'S/ '.Desglose::n($c['gastado']))
                    ->cuenta('S/ '.Desglose::n($c['gastado']).' gastado de S/ '.Desglose::n($c['presupuestado']).' presupuestado · S/ '.Desglose::n($c['mes']).' este mes')
                    ->porque('Lo gastado es el costo del tareo desde el inicio hasta la semana elegida (horas × costo hora); lo presupuestado, el presupuesto vigente de las partidas donde se tarea; «este mes», las semanas del mes hasta la elegida.')
                    ->filas(['Proyecto', 'Este mes', 'Gastado', 'Presupuestado'], $this->sinOrden($filas), ['Total', Desglose::n($c['mes']), Desglose::n($c['gastado']), Desglose::n($c['presupuestado'])]);
                break;
            default:
                return null;
        }

        return $x->alcance($alcance, $semana, 'montos en soles')->arreglo();
    }

    /**
     * Ordena (las de más peso primero) y quita la llave de orden.
     *
     * @param  list<array<string, mixed>>  $filas
     * @return list<array<string, mixed>>
     */
    private function sinOrden(array $filas): array
    {
        usort($filas, fn (array $a, array $b): int => $b['n'] <=> $a['n']);

        return array_map(fn (array $f): array => array_diff_key($f, ['n' => 0]), $filas);
    }
}
