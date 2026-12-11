<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Services;

use App\Modules\Erp\Finanzas\Filament\Pages\Fondos;
use App\Modules\Nucleo\Cifras\Desglose;

/**
 * Observación 19.3: de dónde sale cada cifra de Fondos y rendiciones. El mismo cálculo que las cifras
 * (`TesoreriaService::cifrasFondos`): cómo se calcula, los fondos que la forman (cada uno abre su panel) y, si hay chip
 * equivalente, «Ver en la lista».
 */
final readonly class DesgloseCifrasFondos
{
    /** @return array<string, mixed>|null */
    public function de(string $clave): ?array
    {
        $t = app(TesoreriaService::class);
        $cifras = $t->cifrasFondos($t->fondos());
        if (! isset($cifras[$clave])) {
            return null;
        }
        $c = $cifras[$clave];
        [$titulo, $valor, $como, $chip] = match ($clave) {
            'abierto' => ['Entregado y abierto', 'S/ '.Desglose::n($c['monto']), 'Suma de lo entregado en los fondos que aún no se rinden (abiertos y por rendir).', null],
            'por_rendir' => ['Por rendir', (string) $c['n'], 'Los fondos sin rendir que tienen gastos registrados esperando aprobación; debajo, cuántos gastos son.', 'por_rendir'],
            'tarde' => ['Abiertos hace más de '.TesoreriaService::DIAS_FONDO.' días', (string) $c['n'], 'Los fondos sin rendir cuya entrega fue hace más de '.TesoreriaService::DIAS_FONDO.' días.', null],
            default => ['Rendido este mes', 'S/ '.Desglose::n($c['monto']), 'Suma de lo gastado (sin gastos observados) en los fondos que se rindieron este mes.', null],
        };

        $filas = [];
        $total = '0';
        foreach ($c['fondos'] as $f) {
            $monto = $clave === 'rendido' ? $f['gastado'] : $f['monto'];
            $total = bcadd($total, (string) $monto, 2);
            $filas[] = ['url' => Fondos::getUrl(['fondo' => $f['id']]), 'accion' => 'Ver fondo', 'tono' => $f['tarde'] ? 'coral' : '',
                'celdas' => [$f['responsable'].' · '.$f['codigo'], $f['proyecto'],
                    $clave === 'por_rendir' ? $f['por_aprobar'].' por aprobar' : ($f['estado'] === 'rendido' ? 'rendido en '.$f['dias'].' d' : 'hace '.$f['dias'].' d'),
                    Desglose::n($monto)]];
        }
        $n = count($filas);
        $d = Desglose::de($titulo, $valor)
            ->cuenta($n.' '.($n === 1 ? 'fondo' : 'fondos').' · Σ '.($clave === 'rendido' ? 'gastado' : 'entregado').' = S/ '.Desglose::n($total)
                .($clave === 'por_rendir' ? ' · '.$c['gastos'].' '.($c['gastos'] === 1 ? 'gasto' : 'gastos').' por aprobar' : ''))
            ->porque($como)
            ->filas(['Responsable · fondo', 'Proyecto', $clave === 'por_rendir' ? 'Gastos' : 'Días', $clave === 'rendido' ? 'Gastado' : 'Entregado'], $filas, ['Total', '', '', 'S/ '.Desglose::n($total)])
            ->alcance('fondos por rendir y cajas chicas', 'montos en soles');
        if ($chip !== null) {
            $d->enLista(Fondos::getUrl(['filtro' => $chip]));
        }

        return $d->arreglo();
    }
}
