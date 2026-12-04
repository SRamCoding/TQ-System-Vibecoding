<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Pages;

use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Erp\Tableros\Services\AsiVaTechquk;
use App\Modules\Nucleo\Cifras\Desglose;
use App\Modules\Nucleo\Filament\Concerns\TieneDeDondeSale;
use BackedEnum;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * La pregunta del sistema: ¿cuánto se ganó realmente en cada proyecto? (t5-finanzas; observación 16.2.2, MV-140, con
 * el margen en dos tiempos de MV-141). Arriba las cifras del año; chips de vista (por proyecto, tipo de negocio,
 * entidad o año) y de filtro (van a perder, bajo o sobre la meta, en ejecución, cerrados); tarjetas de proyecto con su
 * margen «hoy → al terminar»; clic: el panel «Del margen presupuestado al real».
 */
final class Resultados extends Base
{
    use TieneDeDondeSale;

    protected static ?string $slug = 'resultados';

    protected static ?string $title = '¿Cuánto se ganó?';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected string $view = 'finanzas::resultados.pantalla';

    #[Url(except: 'proyecto')]
    public string $vista = 'proyecto';

    #[Url(except: '')]
    public string $filtro = '';

    /** Clic en una barra de grupo: «tipo:Software», «entidad:Privado», «anio:2025». */
    #[Url(except: '')]
    public string $grupo = '';

    /** @var list<array<string, mixed>>|null */
    private ?array $proyectos = null;

    /** @return list<array<string, mixed>> */
    private function proyectos(): array
    {
        return $this->proyectos ??= app(ResultadosGerencia::class)->proyectos();
    }

    public function verVista(string $vista): void
    {
        $this->vista = in_array($vista, ['proyecto', 'tipo', 'entidad', 'anio'], true) ? $vista : 'proyecto';
    }

    public function filtrar(string $filtro): void
    {
        $this->filtro = $this->filtro === $filtro ? '' : $filtro;
    }

    public function elegirGrupo(string $campo, string $valor): void
    {
        $this->grupo = $campo.':'.$valor;
        $this->vista = 'proyecto';
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $s = app(ResultadosGerencia::class);
        $anio = ResultadosGerencia::anio();
        $todos = $this->proyectos();
        $meta = $s->metaMargen($anio);
        $filtros = ['pierden' => fn (array $p): bool => $p['pierde'], 'bajo' => fn (array $p): bool => $p['bajo'], 'sobre' => fn (array $p): bool => $p['sobre'],
            'marcha' => fn (array $p): bool => $p['estado'] === 'en_marcha', 'cerrados' => fn (array $p): bool => $p['estado'] === 'terminado'];
        $visibles = $todos;
        if ($this->grupo !== '' && str_contains($this->grupo, ':')) {
            [$campo, $valor] = explode(':', $this->grupo, 2);
            $visibles = array_values(array_filter($visibles, fn (array $p): bool => (string) ($p[$campo] ?? '') === $valor));
        }
        $cuentas = array_map(fn (\Closure $f): int => count(array_filter($visibles, $f)), $filtros);
        if (isset($filtros[$this->filtro])) {
            $visibles = array_values(array_filter($visibles, $filtros[$this->filtro]));
        }

        return [
            'anio' => $anio, 'meta' => $meta, 'delAnio' => $s->delAnio($anio, $todos), 'proyectos' => $visibles, 'cuentas' => $cuentas,
            'grupos' => in_array($this->vista, ['tipo', 'entidad', 'anio'], true) ? $s->porGrupo($todos, $this->vista, $meta) : [],
        ];
    }

    /** Clic en una tarjeta: «Del margen presupuestado al real». */
    public function panelAction(): Action
    {
        return Action::make('panel')->slideOver()->modalWidth('xl')
            ->modalHeading(fn (array $arguments): string => (string) (collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0))['codigo'] ?? 'Proyecto'))
            ->modalDescription(fn (array $arguments): string => Str::limit((string) (collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0))['nombre'] ?? ''), 90))
            ->modalContent(function (array $arguments) {
                $p = collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0));
                if ($p === null) {
                    return new HtmlString('<p>Ese proyecto ya no está.</p>');
                }

                return view('finanzas::resultados.panel', ['p' => $p, 'c' => app(ResultadosGerencia::class)->causas($p['id'], $p['margen']), 'meta' => app(ResultadosGerencia::class)->metaMargen(ResultadosGerencia::anio())]);
            })
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar');
    }

    /**
     * MV-146: de dónde sale cada cifra de arriba, en la nube única. Vendido y margen, el mismo desglose de «Así va
     * Techquk» (el mismo cálculo); el costo real, por origen (Compras, Tareo, Subcontratos…) y por proyecto.
     */
    protected function desglose(array $arguments): ?array
    {
        $clave = (string) ($arguments['clave'] ?? '');
        $anio = ResultadosGerencia::anio();
        if (in_array($clave, ['vendido', 'margen'], true)) {
            return app(AsiVaTechquk::class)->desglose($anio, $clave);
        }
        if ($clave !== 'costo') {
            return null;
        }
        $a = app(ResultadosGerencia::class)->delAnio($anio, $this->proyectos());
        $ids = array_column($a['proyectos'], 'id');
        $nombres = ['orden_linea' => 'Compras (órdenes recibidas)', 'subcontrato_alcance' => 'Subcontratos', 'tareo_linea' => 'Tareo (mano de obra)', 'gasto_demo' => 'Gastos', 'fondo_gasto' => 'Fondos rendidos',
            'requerimiento_linea' => 'Requerimientos atendidos', 'consumo_obra' => 'Consumos de almacén', 'visita_tecnica' => 'Visitas técnicas', 'factoring' => 'Factoring'];
        $urls = ['orden_linea' => '/ordenes', 'subcontrato_alcance' => '/subcontratos', 'tareo_linea' => '/tareo', 'fondo_gasto' => '/fondos'];
        $porOrigen = DB::table('imputaciones')->whereIn('proyecto_id', $ids)->where('monto_ejecutado', '!=', 0)
            ->selectRaw('origen_type, count(*) AS n, SUM(monto_ejecutado) AS e')->groupBy('origen_type')->orderByDesc('e')->get();
        $n = fn ($v): string => Desglose::n($v, 0);
        $d = Desglose::de('Costo real', 'S/ '.$n($a['costo']))
            ->cuenta($porOrigen->map(fn ($o) => $n($o->e))->implode(' + ').' = '.$n($porOrigen->sum('e')));
        foreach ($porOrigen as $k => $o) {
            $d->termino($nombres[$o->origen_type] ?? $o->origen_type, 'S/ '.$n($o->e), ($nombres[$o->origen_type] ?? $o->origen_type).' · '.$o->n.' registros', $urls[$o->origen_type] ?? null, signo: $k === 0 ? '' : '+');
        }

        $d->porque(Desglose::quePesaMas($porOrigen->mapWithKeys(fn ($o) => [$nombres[$o->origen_type] ?? $o->origen_type => (float) $o->e])->all(), 'del costo'),
            Desglose::quePesaMas(collect($a['proyectos'])->mapWithKeys(fn ($p) => [$p['codigo'] => (float) $p['costo']])->all(), 'del costo, por proyecto'));

        return $d->filas(['Proyecto', 'Costo real'], collect($a['proyectos'])->sortByDesc(fn ($p) => (float) $p['costo'])->map(fn ($p): array => ['celdas' => [$p['codigo'].' · '.Str::limit($p['nombre'], 34), $n($p['costo'])], 'url' => "/proyectos/{$p['id']}"])->values()->all(),
            ['Total', $n($a['costo'])])
            ->alcance('Sin IGV', 'lo ejecutado (recibido, valorizado, tareado o rendido), no lo comprometido', "proyectos del año {$anio}", 'sin proyectos internos')->arreglo();
    }
}
