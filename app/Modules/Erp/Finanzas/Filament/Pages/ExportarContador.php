<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\TesoreriaService;
use BackedEnum;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * MVP rápido (ficha t5-finanzas v2): lo que el contador necesita cada mes, en CSV para Excel: registro de ventas,
 * registro de compras y movimientos de caja y bancos, con la cuenta contable sugerida por plantilla (atajo: plantilla
 * fija en el código, no configurable).
 *
 * Observación 13.7 (MV-125): Para el contador. Una tarjeta por mes (los últimos seis) con cuántas ventas, compras y
 * movimientos lleva, sus totales, su estado (pendiente o exportado: cuándo y quién) y los tres archivos para bajar;
 * avisa si el mes tiene algo sin conciliar o facturas de compra sin XML.
 */
final class ExportarContador extends Base
{
    protected static ?string $slug = 'exportar-contador';

    protected static ?string $title = 'Para el contador';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected string $view = 'finanzas::tesoreria.contador';

    /** Plantilla de asientos: cuenta del PCGE por libro. */
    public const array CUENTAS = ['venta' => ['12121 Facturas por cobrar', '40111 IGV', '70321 Ventas de servicios'], 'compra' => ['60xx / 63xx Compras y servicios', '40111 IGV', '42121 Facturas por pagar'], 'caja' => ['10411 Cuentas corrientes', '1013 Caja']];

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['meses' => app(TesoreriaService::class)->mesesContador()];
    }

    /** MV-125: descargar un libro de un mes desde su tarjeta; queda anotado quién y cuándo. */
    public function exportar(string $mes, string $libro): ?StreamedResponse
    {
        if (preg_match('/^\d{4}-\d{2}$/', $mes) !== 1 || ! in_array($libro, ['ventas', 'compras', 'caja'], true)) {
            return null;
        }
        app(TesoreriaService::class)->registrarExportacion($mes, $libro);

        return $this->descargar($libro, $mes);
    }

    private function descargar(string $libro, string $mes): StreamedResponse
    {
        [$y, $m] = array_map('intval', explode('-', $mes));
        [$cabecera, $filas] = match ($libro) {
            'caja' => [['Fecha', 'Cuenta', 'Tipo', 'Concepto', 'Monto', 'Conciliado', 'Cuenta contable'],
                DB::table('movimientos_caja')->whereYear('fecha', $y)->whereMonth('fecha', $m)->orderBy('fecha')->get()
                    ->map(fn ($r): array => [$r->fecha, $r->cuenta, $r->tipo, $r->concepto, $r->monto, $r->conciliado ? 'sí' : 'no', $r->cuenta === 'Caja' ? self::CUENTAS['caja'][1] : self::CUENTAS['caja'][0]])->all()],
            default => [['Emisión', 'Vencimiento', 'Comprobante', 'RUC', 'Razón social', 'Proyecto', 'Base imponible', 'IGV', 'Total', 'Detracción', 'Estado', 'Cuentas'],
                DB::table('comprobantes as c')->leftJoin('proyectos as p', 'p.id', '=', 'c.proyecto_id')->where('c.clase', $libro === 'ventas' ? 'venta' : 'compra')
                    ->whereYear('c.emision', $y)->whereMonth('c.emision', $m)->orderBy('c.emision')->get(['c.*', 'p.codigo as pry'])
                    ->map(fn ($r): array => [$r->emision, $r->vencimiento, $r->serie_numero, $r->ruc, $r->razon_social, $r->pry, $r->subtotal, $r->igv, $r->total, $r->detraccion, $r->estado,
                        implode(' / ', self::CUENTAS[$libro === 'ventas' ? 'venta' : 'compra'])])->all()],
        };

        return response()->streamDownload(function () use ($cabecera, $filas): void {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, $cabecera, ';');

            foreach ($filas as $fila) {
                fputcsv($f, $fila, ';');
            }

            fclose($f);
        }, "techquk-{$libro}-{$mes}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
