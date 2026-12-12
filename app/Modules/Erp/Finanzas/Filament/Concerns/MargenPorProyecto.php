<?php

declare(strict_types=1);

namespace App\Modules\Erp\Finanzas\Filament\Concerns;

use App\Modules\Erp\Cierre\Services\LeccionesService;
use App\Modules\Erp\Finanzas\Services\ResultadosGerencia;
use App\Modules\Nucleo\Cifras\Desglose;
use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Observación 18.6 (MV-162): «Margen por proyecto», lo que era la caja «¿Cuánto se ganó?» (MV-140, MV-141), ahora una
 * sección de «Así va Techquk». Chips de vista (por proyecto, tipo de negocio, entidad o año) y de filtro (van a perder,
 * bajo o sobre la meta, en ejecución, cerrados); tarjetas de proyecto con su margen «hoy → al terminar»; clic: el panel
 * «Del margen presupuestado al real», con «Anotar lo aprendido». La página que lo usa dibuja
 * `finanzas::resultados.seccion` con `datosMargen()` y pide `desgloseCosto()` para la nube del costo real.
 */
trait MargenPorProyecto
{
    #[Url(except: 'proyecto')]
    public string $vista = 'proyecto';

    #[Url(except: '')]
    public string $filtro = '';

    /** Clic en una barra de grupo: «tipo:Software», «entidad:Privado», «anio:2025». */
    #[Url(except: '')]
    public string $grupo = '';

    /** Observación 21.2 (MV-179): el año de la página (selector de periodo, `?anio=`); sin él, el de hoy. */
    #[Url(except: null)]
    public ?int $anio = null;

    protected function anioMargen(): int
    {
        return $this->anio ?? ResultadosGerencia::anio();
    }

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

    /** @return array<string, mixed> lo que dibuja `finanzas::resultados.seccion` */
    protected function datosMargen(): array
    {
        $s = app(ResultadosGerencia::class);
        $anio = $this->anioMargen();
        $todos = $this->proyectos();
        $meta = $s->metaMargen($anio);
        $filtros = ['pierden' => fn (array $p): bool => $p['pierde'], 'bajo' => fn (array $p): bool => $p['bajo'], 'sobre' => fn (array $p): bool => $p['sobre'],
            'marcha' => fn (array $p): bool => $p['estado'] === 'en_marcha', 'cerrados' => fn (array $p): bool => $p['estado'] === 'terminado'];
        // MV-179: con otro año elegido, las tarjetas son los proyectos de ese año.
        $visibles = $anio === ResultadosGerencia::anio() ? $todos : array_values(array_filter($todos, fn (array $p): bool => (int) $p['anio'] === $anio));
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
            'vista' => $this->vista, 'filtro' => $this->filtro, 'grupo' => $this->grupo,
            'grupos' => in_array($this->vista, ['tipo', 'entidad', 'anio'], true) ? $s->porGrupo($todos, $this->vista, $meta) : [],
        ];
    }

    /**
     * Clic en una tarjeta: el detalle del proyecto (MV-190): margen, frase, tres cifras, «Del margen presupuestado al
     * real» en puntos y lo aprendido de casos parecidos; el pie fijo con «Abrir proyecto» y «Anotar lo aprendido».
     */
    public function panelAction(): Action
    {
        $proyecto = fn (array $arguments): ?array => collect($this->proyectos())->firstWhere('id', (int) ($arguments['id'] ?? 0));

        return Action::make('panel')->slideOver()->modalWidth('xl')
            ->modalHeading(fn (array $arguments): string => (string) ($proyecto($arguments)['codigo'] ?? 'Proyecto'))
            ->modalDescription(fn (array $arguments): string => Str::limit((string) ($proyecto($arguments)['nombre'] ?? ''), 120))
            ->modalContent(function (array $arguments) use ($proyecto) {
                $p = $proyecto($arguments);
                if ($p === null) {
                    return new HtmlString('<p>Ese proyecto ya no está.</p>');
                }
                $rg = app(ResultadosGerencia::class);

                return view('finanzas::resultados.panel', ['p' => $p, 'd' => $rg->detalle($p), 'meta' => $rg->metaMargen($this->anioMargen()), 'lecciones' => $this->leccionesParecidas((int) $p['id'])]);
            })
            ->modalSubmitAction(false)->modalCancelAction(false)
            ->extraModalFooterActions(fn (array $arguments): array => [
                Action::make('abrirProyecto')->label('Abrir proyecto')->url('/proyectos/'.(int) ($arguments['id'] ?? 0), shouldOpenInNewTab: true),
                Action::make('anotarAprendido')->label('Anotar lo aprendido')->color('gray')->url($this->urlAnotar($proyecto($arguments)), shouldOpenInNewTab: true),
            ]);
    }

    /** «Anotar lo aprendido» con el proyecto y la causa más grande ya puestos. */
    private function urlAnotar(?array $p): string
    {
        if ($p === null) {
            return '/lo-aprendido';
        }
        $tipo = $p['se_fue']['tipo'] ?? null;

        return '/lo-aprendido?anotar='.$p['id'].'&causa='.match ($tipo) {
            'penalidad' => 'plazo', 'partida' => 'metrado', default => 'otro'
        }.'&sobre='.urlencode((string) ($p['se_fue']['nombre'] ?? ''));
    }

    /**
     * MV-190: las lecciones de casos parecidos que aplican al proyecto (observación 18.7), del servicio de lecciones:
     * por su oportunidad (mismo cliente, tipo de negocio o entidad; sin las del propio proyecto) o, si no sale ninguna,
     * por su presupuesto. Las cuatro primeras.
     *
     * @return list<array<string, mixed>>
     */
    private function leccionesParecidas(int $proyectoId): array
    {
        $presupuesto = DB::table('presupuestos')->where('proyecto_id', $proyectoId)->orderByDesc('id')->value('id');
        $oportunidad = DB::table('proyectos')->where('id', $proyectoId)->value('oportunidad_id');
        $s = app(LeccionesService::class);
        $lista = $oportunidad !== null ? $s->parecidas('oportunidad', (int) $oportunidad) : [];
        if ($lista === [] && $presupuesto !== null) {
            $lista = $s->parecidas('presupuesto', (int) $presupuesto);
        }

        return array_slice($lista, 0, 4);
    }

    /** MV-146: de dónde sale el costo real del año, por origen (Compras, Tareo, Subcontratos…) y por proyecto. */
    protected function desgloseCosto(): ?array
    {
        $anio = $this->anioMargen();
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
