<?php

declare(strict_types=1);

namespace App\Modules\Erp\Almacen\Filament\Pages;

use App\Modules\Erp\Almacen\Filament\Concerns\AccionesDeAlmacen;
use App\Modules\Erp\Almacen\Services\AlmacenService;
use App\Modules\Erp\Almacen\Services\MovimientosService;
use App\Modules\Erp\Compras\Filament\Compras;
use App\Modules\Nucleo\Filament\Concerns\PaginaDeTarjetas;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use App\Modules\Nucleo\Tiempo\Calendario;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Observación 24.9 (MV-215, lienzo `abastecer-herramientas-ordenes/AlmacenMovimientos.dc.html`): la tercera pestaña de
 * Almacén, la bitácora de todo lo que entra y sale. Filtros a la izquierda (periodo, tipo, almacén, proyecto, quién), la
 * franja del periodo, buscador y Exportar, y los movimientos agrupados por día con el documento que los originó.
 */
final class MovimientosAlmacen extends Page
{
    use AccionesDeAlmacen;
    use PaginaDeTarjetas;
    use TieneDeDondeSale;

    protected static ?string $slug = 'almacen/movimientos';

    protected static ?string $title = 'Movimientos del almacén';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'almacen::movimientos';

    /** El almacén de las operaciones de «Más acciones»: el central (los demás se operan desde Stock). */
    public ?int $almacen = null;

    #[Url(except: 'mes')]
    public string $periodo = 'mes';

    #[Url(except: '')]
    public string $tipo = '';

    /** @var list<string> */
    #[Url]
    public array $almacenes = [];

    #[Url(except: '')]
    public string $proyecto = '';

    #[Url(except: '')]
    public string $quien = '';

    #[Url(as: 'q', except: '')]
    public string $buscar = '';

    public static function canAccess(): bool
    {
        return Compras::puede(AlmacenService::PERMISO_VER);
    }

    public function mount(): void
    {
        $this->almacen = app(AlmacenService::class)->central();
        $this->periodo = isset(MovimientosService::PERIODOS[$this->periodo]) ? $this->periodo : 'mes';
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getMaxContentWidth(): Width
    {
        return Width::SevenExtraLarge;
    }

    public function updated(string $campo): void
    {
        if (in_array(strtok($campo, '.'), ['periodo', 'tipo', 'almacenes', 'proyecto', 'quien', 'buscar'], true)) {
            $this->volverAPagina1();
        }
    }

    public function limpiar(): void
    {
        $this->tipo = $this->proyecto = $this->quien = $this->buscar = '';
        $this->almacenes = [];
        $this->volverAPagina1();
    }

    /** @return list<array<string, mixed>> */
    private function filtrar(array $todos, string $sin = ''): array
    {
        $q = mb_strtolower(trim($this->buscar));

        return array_values(array_filter($todos, fn (array $m): bool => ($q === '' || str_contains($m['buscable'], $q)) && ($sin === 'tipo' || $this->tipo === '' || $m['grupo'] === $this->tipo)
            && ($sin === 'almacenes' || $this->almacenes === [] || array_intersect($m['almacenes'], array_map('intval', $this->almacenes)) !== [])
            && ($this->proyecto === '' || in_array((int) $this->proyecto, $m['proyectos'], true)) && ($this->quien === '' || $m['quien_id'] === (int) $this->quien)));
    }

    /** @return array<string, mixed> */
    public function datos(): array
    {
        $s = app(MovimientosService::class);
        $todos = $s->delPeriodo($this->periodo);
        $lista = $this->filtrar($todos);
        $porTipo = array_count_values(array_column($this->filtrar($todos, 'tipo'), 'grupo'));
        $tipos = ['' => ['etiqueta' => 'Todos', 'cantidad' => array_sum($porTipo), 'tono' => null]];

        foreach (MovimientosService::GRUPOS as $clave => $g) {
            // Los seis de siempre salen aunque estén en cero; los demás, cuando los hay.
            if (isset($porTipo[$clave]) || $this->tipo === $clave || in_array($clave, ['recepcion', 'despacho', 'devolucion', 'transferencia', 'consumo', 'ajuste'], true)) {
                $tipos[$clave] = ['etiqueta' => $g[0], 'cantidad' => $porTipo[$clave] ?? 0, 'tono' => $g[2]];
            }
        }

        $sinAlmacen = $this->filtrar($todos, 'almacenes');
        $proyectos = DB::table('proyectos')->whereIn('id', array_merge([0], ...array_column($todos, 'proyectos')))->orderByDesc('codigo')->selectRaw("id, codigo || ' · ' || nombre AS t")->pluck('t', 'id')->all();

        return ['dias' => $this->paginarSecciones(collect($lista)->groupBy('fecha')->map(fn ($l, string $f): array => ['titulo' => self::dia($f), 'tarjetas' => $l->all()])->values()->all(), 'movimientos', enFilas: true),
            // La franja es del periodo: el filtro de tipo no la mueve (si no, tres de sus cuatro cifras quedarían en cero).
            'franja' => $s->franja($this->filtrar($todos, 'tipo')), 'cuantos' => count($lista), 'tipos' => $tipos, 'proyectos' => $proyectos,
            'almacenes' => collect(app(AlmacenService::class)->almacenes())->mapWithKeys(fn (array $a): array => [$a['id'] => ['etiqueta' => $a['nombre'], 'cantidad' => count(array_filter($sinAlmacen, fn (array $m): bool => in_array($a['id'], $m['almacenes'], true)))]])->all(),
            'personas' => collect($todos)->pluck('quien', 'quien_id')->sort()->all(),
            'conFiltros' => $this->tipo !== '' || $this->almacenes !== [] || $this->proyecto !== '' || $this->quien !== '' || $this->buscar !== ''];
    }

    /** «Hoy · miércoles 16 de diciembre», «Ayer · …», «lunes 7 de diciembre». */
    private static function dia(string $fecha): string
    {
        $f = CarbonImmutable::parse($fecha);
        $dias = (int) $f->diffInDays(CarbonImmutable::parse(Calendario::hoy()));

        return ($dias === 0 ? 'Hoy · ' : ($dias === 1 ? 'Ayer · ' : '')).$f->locale('es')->translatedFormat('l j \d\e F');
    }

    protected function desglose(array $arguments): ?array
    {
        $s = app(MovimientosService::class);

        return $s->desglose((string) ($arguments['clave'] ?? ''), $this->filtrar($s->delPeriodo($this->periodo), 'tipo'), match ($this->periodo) {
            'hoy' => 'solo hoy', 'semana' => 'esta semana', default => 'este mes'
        });
    }

    /** Los movimientos filtrados, en un archivo que abre Excel. */
    public function exportar(): StreamedResponse
    {
        $lista = $this->filtrar(app(MovimientosService::class)->delPeriodo($this->periodo));

        return response()->streamDownload(function () use ($lista): void {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, ['Fecha', 'Hora', 'Movimiento', 'Código', 'Ítem', 'De dónde a dónde', 'Cantidad', 'Unidad', 'Documento', 'Proyecto', 'Quién', 'Valor (S/)', 'Series'], ';', '"', '');

            foreach ($lista as $m) {
                fputcsv($f, [CarbonImmutable::parse($m['fecha'])->format('d/m/Y'), $m['hora'], $m['nombre'], $m['codigo'], $m['item'], $m['ruta'], ($m['mas'] === '−' ? '-' : '').rtrim(rtrim($m['cantidad'], '0'), '.'), $m['und'], $m['doc'],
                    $m['proyecto'], $m['quien'], $m['valor'], implode(', ', $m['series'])], ';', '"', '');
            }

            fclose($f);
        }, 'movimientos-almacen-'.Calendario::hoy().'.csv');
    }
}
